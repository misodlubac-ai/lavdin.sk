<?php

namespace App\Core;

use App\Core\TrafficFilter;
use App\Core\Classes\Database;
use DateTime;

use function defined;

/**
 * Core Traffic Throttling & Rate Limiting Engine
 *
 * Implements a hybrid cached sliding-window rate limiter protecting web and API endpoints
 * against Denial of Service (DoS), credential brute-forcing, and resource exhaustion:
 *
 * 1. Tiered Profiles:
 *    - `auth`: Strict limits (10 req/min, escalate to 24h ban at 30 hits) for login/registration/reset.
 *    - `api`: Balanced limits (120 req/min, escalate at 300 hits) for standard JSON endpoints.
 *    - `global`: Broad limits (300 req/min, escalate at 600 hits) for general web assets and pages.
 * 2. Whitelist Bypasses: Unconditionally permits automated external webhooks (e.g. Stripe).
 * 3. Two-Tier Storage: Employs `FileCache` for sub-millisecond evaluation, syncing state
 *    to MySQL `rate_limits` table for persistent cross-worker enforcement.
 * 4. Ban Escalation: Automatically invokes `TrafficFilter::banIp()` when request volumes
 *    exceed the escalation threshold.
 * 5. Content-Negotiated 429 Responses: Sends HTTP 429 status with `Retry-After` header,
 *    outputting JSON for AJAX/fetch callers and rendered HTML for browsers.
 *
 * Architectural Role: Kernel Defense & Request Throttling
 * Upstream Callers:
 *   - `App::boot()`: Invoked on every incoming HTTP request during early bootstrap.
 * Downstream Dependencies:
 *   - `App\Core\FileCache`: Fast-path hit tracking.
 *   - `App\Core\TrafficFilter`: Automated firewall ban execution.
 *   - `App\Core\Classes\Database`: Database persistence.
 *   - `App\Core\Http\Response`: Duration and server-timing telemetry.
 * Database Tables:
 *   - `rate_limits`: IP hit tracking, window timestamps, and lock expiration.
 *   - `traffic_filter_rules`: Dynamic IP firewall ban rules.
 */

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Request throttler enforcing sliding-window rate limits and automated IP firewall bans.
 */
class RateLimiter
{
    // Configure rate limits: array of endpoint pattern => [max_hits, time_window_seconds, ban_threshold]
    // ban_threshold: if hits exceed this amount, automatically ban the IP via TrafficFilter
    private const array LIMITS = [
        'auth' => ['max' => 10, 'window' => 60, 'escalate_at' => 30], // Login, Register, Password Reset
        'api' => ['max' => 120, 'window' => 60, 'escalate_at' => 300], // Standard API endpoints
        'global' => ['max' => 300, 'window' => 60, 'escalate_at' => 600]  // Everything else
    ];

    // Endpoints to never rate limit
    private const array WHITELIST = [
        '/webhook.php',
        '/stripe_webhook.php',
        '/api/webhooks/'
    ];

    /**
     * Inspect incoming request against rate limits and enforce restrictions.
     *
     * Identifies client IP, checks exemption whitelist, resolves endpoint profile,
     * enforces hit counters via cache and database, and probabilistically triggers
     * background cleanup of expired rate limit records.
     *
     * @param ?Database $db Shared database connection instance
     * @return void
     */
    public static function checkLimit(?Database $db = null): void
    {
        if (!$db) {
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $path = parse_url($uri, PHP_URL_PATH) ?? '';

        // Check Whitelist
        foreach (self::WHITELIST as $wl) {
            if (strpos($path, $wl) !== false) {
                return; // Allow
            }
        }

        $endpointType = self::determineEndpointType($path);
        $config = self::LIMITS[$endpointType];

        self::enforceLimit($db, $ip, $endpointType, $config);

        // Randomly cleanup old rate limits (1% chance per request to keep it fast)
        if (mt_rand(1, 100) === 1) {
            self::cleanup($db);
        }
    }

    /**
     * Categorize request path into rate limit category profiles.
     *
     * @param string $path Parsed URL path
     * @return string Category profile key ('auth', 'api', or 'global')
     */
    private static function determineEndpointType(string $path): string
    {
        $pathLower = strtolower($path);
        if (strpos($pathLower, 'login') !== false || strpos($pathLower, 'register') !== false || strpos($pathLower, 'reset') !== false) {
            return 'auth';
        }
        if (strpos($pathLower, '/api/') !== false) {
            return 'api';
        }
        return 'global';
    }

    /**
     * Apply sliding window rate limit calculations and escalation logic.
     *
     * Queries cached lock state, updates sliding-window hit counters in FileCache,
     * synchronizes with MySQL rate_limits table, and escalates to permanent or
     * 24h IP firewall bans via TrafficFilter if thresholds are breached.
     *
     * @param Database $db Active database singleton
     * @param string $ip Client IP address
     * @param string $endpoint Category slug ('auth', 'api', 'global')
     * @param array $config Rate limiting configuration tuple [max, window, escalate_at]
     * @return void
     */
    private static function enforceLimit(Database $db, string $ip, string $endpoint, array $config): void
    {
        try {
            $maxHits = $config['max'];
            $windowSeconds = $config['window'];
            $escalateAt = $config['escalate_at'];

            $lockCacheKey = 'rl_lock_' . md5($ip . '_' . $endpoint);
            $hitCacheKey = 'rl_hit_' . md5($ip . '_' . $endpoint);

            // 1. Fast-path check: Is this IP already known to be locked?
            if (class_exists(\App\Core\FileCache::class)) {
                $lockData = \App\Core\FileCache::get($lockCacheKey);
                if (is_array($lockData) && isset($lockData['locked_until']) && time() < $lockData['locked_until']) {
                    $lockHits = ($lockData['hits'] ?? $maxHits) + 1;
                    $lockData['hits'] = $lockHits;
                    if ($lockHits > $escalateAt && empty($lockData['banned'])) {
                        $lockData['banned'] = true;
                        if (class_exists(TrafficFilter::class)) {
                            TrafficFilter::banIp($db, $ip, "Rate limit escalation ($endpoint)", '+24 hours');
                        }
                    }
                    \App\Core\FileCache::set($lockCacheKey, $lockData, max(1, $lockData['locked_until'] - time()));
                    self::rejectRequest((new DateTime())->setTimestamp($lockData['locked_until']), $lockData['banned'] ?? false);
                    return;
                }
            }

            // 2. Cache lookup: Check hit counter in cache
            $cachedHits = null;
            if (class_exists(\App\Core\FileCache::class)) {
                $cached = \App\Core\FileCache::get($hitCacheKey);
                if (is_array($cached) && isset($cached['hits'], $cached['window_start'])) {
                    $elapsed = time() - $cached['window_start'];
                    if ($elapsed < $windowSeconds) {
                        $cached['hits']++;
                        $cachedHits = $cached['hits'];
                        // If still well below maxHits (normal traffic), update cache and skip DB query!
                        if ($cached['hits'] <= $maxHits) {
                            \App\Core\FileCache::set($hitCacheKey, $cached, max(1, $windowSeconds - $elapsed));
                            return;
                        }
                    }
                }
            }

            // 3. Fallback / Limit check against DB when cache miss or threshold approached
            $row = $db->fetchRow("SELECT id, hits, last_hit, locked_until FROM rate_limits WHERE ip_address = ? AND endpoint = ?", [$ip, $endpoint]);

            $now = new DateTime();

            if ($row) {
                // Check if currently locked
                if ($row['locked_until']) {
                    $lockedUntil = new DateTime($row['locked_until']);
                    if ($now < $lockedUntil) {
                        $newHits = $cachedHits !== null ? $cachedHits : ($row['hits'] + 1);

                        if (class_exists(\App\Core\FileCache::class)) {
                            \App\Core\FileCache::set($lockCacheKey, [
                                'locked_until' => $lockedUntil->getTimestamp(),
                                'banned' => ($newHits > $escalateAt)
                            ], max(1, $lockedUntil->getTimestamp() - time()));
                        }

                        if ($newHits > $escalateAt) {
                            // Escalate to TrafficFilter Ban
                            if (class_exists(TrafficFilter::class)) {
                                TrafficFilter::banIp($db, $ip, "Rate limit escalation ($endpoint)", '+24 hours');
                            }
                            self::rejectRequest(null, true);
                            return;
                        }

                        // Increment hits while locked to track escalation
                        $db->execute("UPDATE rate_limits SET hits = ? WHERE id = ?", [$newHits, $row['id']]);

                        self::rejectRequest($lockedUntil);
                        return;
                    }
                    // Lock expired, we will reset the hits below
                }

                $lastHit = new DateTime($row['last_hit']);
                $diffSeconds = $now->getTimestamp() - $lastHit->getTimestamp();

                if ($diffSeconds < $windowSeconds && empty($row['locked_until'])) {
                    // Within window and not previously locked just now
                    $newHits = $cachedHits !== null ? $cachedHits : ($row['hits'] + 1);

                    if ($newHits > $escalateAt) {
                        // Escalate to TrafficFilter Ban
                        if (class_exists(TrafficFilter::class)) {
                            TrafficFilter::banIp($db, $ip, "Rate limit escalation ($endpoint)", '+24 hours');
                        }
                        if (class_exists(\App\Core\FileCache::class)) {
                            \App\Core\FileCache::set($lockCacheKey, ['locked_until' => time() + 86400, 'banned' => true], 86400);
                        }
                        self::rejectRequest(null, true);
                        return;
                    }

                    if ($newHits > $maxHits) {
                        // Lock them out for 5 minutes
                        $lockTime = (clone $now)->modify('+5 minutes');
                        $lockStr = $lockTime->format('Y-m-d H:i:s');
                        $db->execute("UPDATE rate_limits SET hits = ?, last_hit = NOW(), locked_until = ? WHERE id = ?", [$newHits, $lockStr, $row['id']]);

                        if (class_exists(\App\Core\FileCache::class)) {
                            \App\Core\FileCache::set($lockCacheKey, ['locked_until' => $lockTime->getTimestamp(), 'banned' => false, 'hits' => $newHits], 300);
                        }

                        self::rejectRequest($lockTime);
                        return;
                    }

                    // Just increment without updating last_hit to maintain a fixed time window
                    $db->execute("UPDATE rate_limits SET hits = ? WHERE id = ?", [$newHits, $row['id']]);
                    if (class_exists(\App\Core\FileCache::class)) {
                        \App\Core\FileCache::set($hitCacheKey, ['hits' => $newHits, 'window_start' => $lastHit->getTimestamp()], max(1, $windowSeconds - $diffSeconds));
                    }

                } else {
                    // Outside window or lock expired, reset
                    $db->execute("UPDATE rate_limits SET hits = 1, last_hit = NOW(), locked_until = NULL WHERE id = ?", [$row['id']]);
                    if (class_exists(\App\Core\FileCache::class)) {
                        \App\Core\FileCache::set($hitCacheKey, ['hits' => 1, 'window_start' => time()], $windowSeconds);
                        \App\Core\FileCache::delete($lockCacheKey);
                    }
                }
            } else {
                // New record or cache reached limit without pre-existing DB row
                $newHits = $cachedHits !== null ? $cachedHits : 1;
                if ($newHits > $escalateAt) {
                    if (class_exists(TrafficFilter::class)) {
                        TrafficFilter::banIp($db, $ip, "Rate limit escalation ($endpoint)", '+24 hours');
                    }
                    if (class_exists(\App\Core\FileCache::class)) {
                        \App\Core\FileCache::set($lockCacheKey, ['locked_until' => time() + 86400, 'banned' => true, 'hits' => $newHits], 86400);
                    }
                    self::rejectRequest(null, true);
                    return;
                }

                if ($newHits > $maxHits) {
                    $lockTime = (clone $now)->modify('+5 minutes');
                    $lockStr = $lockTime->format('Y-m-d H:i:s');
                    $db->execute("INSERT INTO rate_limits (ip_address, endpoint, hits, last_hit, locked_until) VALUES (?, ?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE hits = VALUES(hits), last_hit = NOW(), locked_until = VALUES(locked_until)", [$ip, $endpoint, $newHits, $lockStr]);
                    if (class_exists(\App\Core\FileCache::class)) {
                        \App\Core\FileCache::set($lockCacheKey, ['locked_until' => $lockTime->getTimestamp(), 'banned' => false, 'hits' => $newHits], 300);
                    }
                    self::rejectRequest($lockTime);
                    return;
                }
                $db->execute("INSERT INTO rate_limits (ip_address, endpoint, hits, last_hit) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE hits = VALUES(hits), last_hit = NOW()", [$ip, $endpoint, $newHits]);
                if (class_exists(\App\Core\FileCache::class)) {
                    \App\Core\FileCache::set($hitCacheKey, ['hits' => $newHits, 'window_start' => time()], $windowSeconds);
                }
            }
        } catch (\Throwable $e) {
            // Silently ignore if table doesn't exist yet
        }
    }

    /**
     * Terminate the incoming request with an HTTP 429 Too Many Requests response.
     *
     * Dispatches HTTP 429 status code, sets `Retry-After` header, emits Server-Timing telemetry,
     * logs security event via `dashboard_log()`, and outputs content-negotiated response
     * (JSON payload for AJAX/API requests or rendered error template for browsers).
     *
     * @param ?DateTime $lockedUntil Expiration time of temporary throttle lock
     * @param bool $banned Whether the IP address was escalated to a firewall ban
     * @return void
     */
    private static function rejectRequest(?DateTime $lockedUntil = null, bool $banned = false): void
    {
        $retryAfter = 300;
        if ($lockedUntil !== null) {
            $diff = $lockedUntil->getTimestamp() - time();
            if ($diff > 0) {
                $retryAfter = $diff;
            }
        }

        if (!headers_sent()) {
            http_response_code(429);
            if (class_exists(\App\Core\Http\Response::class)) {
                $durationMs = \App\Core\Http\Response::calculateDuration();
                header("Server-Timing: total;dur={$durationMs}");
                \App\Core\Http\Response::logSlowRequest($durationMs);
            }
            header("Retry-After: $retryAfter");
        }

        $msg = $banned ? "You have been blocked due to excessive requests." : "Too Many Requests. Please try again later.";
        if ($lockedUntil !== null && !$banned) {
            $msg = "Príliš vela Requestov. Firewall vás obmedzil do " . $lockedUntil->format('H:i:s') . ".";
        }

        if (function_exists('dashboard_log')) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            dashboard_log("Rate Limit Exceeded: [IP: $ip] $msg", "security");
        }

        $is_ajax = !empty($_SERVER['HTTP_X_LAVDIN_AJAX']) ||
            !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' ||
            strpos($_SERVER["HTTP_ACCEPT"] ?? '', 'application/json') !== false ||
            strpos($_SERVER["CONTENT_TYPE"] ?? '', 'application/json') !== false;

        if ($is_ajax) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            echo json_encode(['success' => false, 'error' => $msg]);
        } else {
            $hasSessionContext = isset($GLOBALS['app'])
                && class_exists(\App\Core\Classes\SessionContext::class, false)
                && $GLOBALS['app']->has(\App\Core\Classes\SessionContext::class);

            if ($hasSessionContext && class_exists(\App\Core\Classes\View::class)) {
                \App\Core\Classes\View::render('errors/error', [
                    'code' => 429,
                    'title' => 'Error 429',
                    'message' => $msg
                ]);
            } else {
                echo "<!DOCTYPE html><html lang=\"sk\"><head><meta charset=\"UTF-8\"><title>429 Too Many Requests</title></head><body><h1>429 Too Many Requests</h1><p>" . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . "</p></body></html>";
            }
        }
        exit;
    }

    /**
     * Purge expired rate limiting records and traffic filter rules from MySQL.
     *
     * Deletes unlocked rate limit records older than 1 hour and expired traffic filter
     * temporary bans. Called probabilistically during regular requests.
     *
     * @param Database $db Active database connection instance
     * @return void
     */
    private static function cleanup(Database $db): void
    {
        try {
            // Delete records older than 1 hour and not currently locked
            $db->execute("DELETE FROM rate_limits WHERE last_hit < DATE_SUB(NOW(), INTERVAL 1 HOUR) AND (locked_until IS NULL OR locked_until < NOW())");
            // Delete expired traffic filter rules
            $db->execute("DELETE FROM traffic_filter_rules WHERE expires_at IS NOT NULL AND expires_at < NOW()");
        } catch (\Throwable) {
            // Silently ignore if cleanup fails or tables do not exist
        }
    }
}
