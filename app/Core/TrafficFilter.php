<?php

namespace App\Core;

use App\Core\Classes\Database;
use Throwable;

use function defined;

/**
 * Perimeter Web Application Firewall & Traffic Filter
 *
 * Provides early fast-path threat mitigation and perimeter filtering during application bootstrap:
 * 1. Malicious Bot Blocking: Detects offensive security scanners and CLI user-agents
 *    (`sqlmap`, `nikto`, `masscan`, `zgrab`, `gobuster`, etc.) before database connection.
 * 2. Exploit URI Blocking: Intercepts reconnaissance probes targeting sensitive files
 *    (`.env`, `wp-login.php`, `.git`, `phpinfo.php`, `phpunit.xml`, etc.).
 * 3. Path Traversal Neutralization: Normalizes multiple consecutive slashes and resolves
 *    relative path segments (`/../`) to prevent evasion attacks.
 * 4. Dynamic IP Firewall: Queries `traffic_filter_rules` with 2-tier caching in `FileCache`
 *    (5-minute lock cache for banned IPs, 1-minute cache for verified clean IPs).
 * 5. Automated Ban Action: Exposes `banIp()` to dynamically ban abusive clients for 24h
 *    or permanently upon repeated rate limit violations.
 * 6. Hard Rejection: Terminates execution immediately with HTTP 403 Forbidden and security logging.
 *
 * Architectural Role: Kernel Perimeter Security & Firewall
 * Upstream Callers:
 *   - `App::boot()`: Executed at the very start of every incoming request before routing.
 *   - `RateLimiter::enforceLimit()`: Calls `banIp()` when abuse thresholds are exceeded.
 * Downstream Dependencies:
 *   - `App\Core\FileCache`: Fast-path IP status cache.
 *   - `App\Core\Classes\Database`: Persistent rule storage.
 *   - Helper: `dashboard_log()` for incident reporting.
 * Database Tables:
 *   - `traffic_filter_rules`: IP ban addresses, expiration timestamps, and ban reasons.
 */

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Perimeter firewall rejecting unauthorized scanners, exploit probes, and banned IPs.
 */
class TrafficFilter
{
    /**
     * Common malicious user agents.
     */
    private const array BAD_BOTS = [
        'sqlmap',
        'nikto',
        'nmap',
        'zgrab',
        'masscan',
        'curl/',
        'wget/',
        'python-requests',
        'java/',
        'go-http-client',
        'libwww-perl',
        'dirbuster',
        'gobuster',
        'httpx'
    ];

    /**
     * Common URI exploit patterns (looking for environment files, wp-admin, etc).
     */
    private const array MALICIOUS_URIS = [
        '^/\.env',
        '^/wp-admin',
        '^/wp-login\.php',
        '^/config\.php\.bak',
        '^/xmlrpc\.php',
        '^/\.git',
        '^/\.svn',
        '^/\.idea',
        '^/phpunit',
        '^/phpunit\.xml',
        '^/phpinfo\.php',
        '^/eval-stdin\.php',
        '^/vendor/phpunit',
        '^/app/config/parameters\.yml',
        '^/phpMyAdmin',
        '^/pma',
        '^/adminer\.php',
        '^/backup',
        '^/backup\.zip',
        '^/db\.sql',
        '^/\.DS_Store',
        '^/\.vscode',
        '^/\.env\.backup'
    ];

    /**
     * Inspect the incoming HTTP request and reject unauthorized bots, exploit URIs, or banned IPs.
     *
     * Evaluates in three sequential defense rings:
     * 1. Bad Bot Inspection: Compares lowercase User-Agent against offensive tools (fast-path rejection).
     * 2. Exploit Probe Detection: Checks normalized and URL-decoded URI against known attack paths.
     * 3. IP Ban Lookup: Checks `FileCache` and `traffic_filter_rules` database table.
     *
     * @param ?Database $db Shared database instance
     * @return void
     */
    public static function checkRequest(?Database $db = null): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $rawUri = $_SERVER['REQUEST_URI'] ?? '';
        $uri = parse_url($rawUri, PHP_URL_PATH) ?? $rawUri;
        // Normalize multiple slashes to a single slash so ^/\.env works on //.env
        $uri = preg_replace('#/+#', '/', $uri);

        // 1. Check for bad bots (fast-path rejection before DB calls)
        $lowerUa = strtolower($userAgent);
        foreach (self::BAD_BOTS as $bot) {
            if (strpos($lowerUa, $bot) !== false) {
                self::blockRequest("Bad bot detected ($bot).");
            }
        }

        // 2. Check for malicious URIs (fast-path rejection before DB calls)
        $decodedUri = rawurldecode($uri);
        $normalizedUri = self::normalizePath($decodedUri);
        $candidates = array_unique([$uri, $decodedUri, $normalizedUri]);

        foreach ($candidates as $cand) {
            $lowerUri = strtolower($cand);
            foreach (self::MALICIOUS_URIS as $malUri) {
                if (preg_match("#$malUri#i", $lowerUri)) {
                    self::blockRequest("Malicious URI detected.");
                }
            }
        }

        // 3. Check IP against Cache and Database Rules
        self::checkIpBanned($db, $ip);
    }

    /**
     * Verify whether an IP address is subject to an active temporary or permanent firewall ban.
     *
     * Consults FileCache first to prevent MySQL query storms. If uncached, checks active records
     * in `traffic_filter_rules` and caches the result (5 min for banned, 1 min for clean).
     *
     * @param ?Database $db Active database instance
     * @param string $ip Client IP address
     * @return void
     */
    private static function checkIpBanned(?Database $db, string $ip): void
    {
        // Cache lookups to eliminate unnecessary database roundtrips
        $cacheKey = 'tf_banned_' . md5($ip);
        if (class_exists(\App\Core\FileCache::class)) {
            $cachedStatus = \App\Core\FileCache::get($cacheKey);
            if ($cachedStatus === true) {
                self::blockRequest("Your IP address is blocked.");
                return;
            } elseif ($cachedStatus === false) {
                return; // Clean/unbanned IP verified recently
            }
        }

        if (!$db) {
            return;
        }

        try {
            $row = $db->fetchRow("SELECT id, expires_at FROM traffic_filter_rules WHERE ip_address = ? AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1", [$ip]);
            if ($row) {
                if (class_exists(\App\Core\FileCache::class)) {
                    \App\Core\FileCache::set($cacheKey, true, 300);
                }
                $expires_str = $row['expires_at'] ? " until " . $row['expires_at'] : " permanently";
                self::blockRequest("Your IP address is blocked$expires_str.");
            } else {
                if (class_exists(\App\Core\FileCache::class)) {
                    \App\Core\FileCache::set($cacheKey, false, 60);
                }
            }
        } catch (Throwable $e) {
            // Ignore if table doesn't exist yet
        }
    }

    /**
     * Enact an immediate firewall ban against an abusive client IP.
     *
     * Caches the ban state immediately in FileCache for 24 hours and records the rule
     * into `traffic_filter_rules` with an expiration timestamp or null for permanent.
     *
     * @param Database $db Active database singleton
     * @param string $ip Offending client IP address
     * @param string $reason Audit log reason explaining the ban trigger
     * @param string $duration Expiration duration expression (e.g. '+24 hours' or 'permanent')
     * @return void
     */
    public static function banIp(Database $db, string $ip, string $reason, string $duration = '+24 hours'): void
    {
        if (class_exists(\App\Core\FileCache::class)) {
            \App\Core\FileCache::set('tf_banned_' . md5($ip), true, 86400);
        }
        try {
            $expiresAt = $duration === 'permanent' ? null : date('Y-m-d H:i:s', strtotime($duration));
            $db->execute("INSERT INTO traffic_filter_rules (ip_address, reason, expires_at) VALUES (?, ?, ?)", [$ip, $reason, $expiresAt]);
        } catch (Throwable $e) {
            // Ignore if table doesn't exist yet
        }
    }

    /**
     * Canonicalize a URL path by resolving relative directory traversals and dots.
     *
     * @param string $path Raw URL path
     * @return string Normalized path with resolved relative segments
     */
    private static function normalizePath(string $path): string
    {
        $segments = explode('/', $path);
        $resolved = [];
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($resolved);
            } else {
                $resolved[] = $segment;
            }
        }
        return '/' . implode('/', $resolved);
    }

    /**
     * Terminate the incoming request with an HTTP 403 Forbidden response.
     *
     * Logs the perimeter security incident via `dashboard_log()`, sets HTTP 403 status code,
     * emits performance telemetry headers, and halts further script execution.
     *
     * @param string $message Security rejection rationale to log and display
     * @return void
     */
    private static function blockRequest(string $message): void
    {
        if (!function_exists('dashboard_log')) {
            $utilsPath = __DIR__ . '/Helpers/utils.php';
            if (file_exists($utilsPath)) {
                require_once $utilsPath;
            }
        }
        if (function_exists('dashboard_log')) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            dashboard_log("Traffic Filter Block: [IP: $ip] $message", "security");
        }

        if (!headers_sent()) {
            http_response_code(403);
            if (class_exists(\App\Core\Http\Response::class)) {
                $durationMs = \App\Core\Http\Response::calculateDuration();
                header("Server-Timing: total;dur={$durationMs}");
                \App\Core\Http\Response::logSlowRequest($durationMs);
            }
        }
        $is_ajax = !empty($_SERVER['HTTP_X_LAVDIN_AJAX']) ||
            !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' ||
            strpos($_SERVER["HTTP_ACCEPT"] ?? '', 'application/json') !== false ||
            strpos($_SERVER["CONTENT_TYPE"] ?? '', 'application/json') !== false;

        if ($is_ajax) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            echo json_encode(['success' => false, 'error' => "Access denied. $message"]);
        } else {
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>Access denied. " . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . "</p></body></html>";
        }
        exit;
    }
}
