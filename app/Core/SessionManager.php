<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Classes\Database;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * SessionManager — Multi-Device Session Tracking & Security Subsystem
 *
 * Tracks, inspects, and manages concurrent authenticated sessions per user account:
 * 1. Device Identification: Parses User-Agent header using pure regex (no external dependencies)
 *    to categorize device type (mobile, tablet, desktop), operating system, and browser vendor.
 * 2. Activity Telemetry: Records and updates `last_active` timestamps, client IP addresses,
 *    and creation timestamps in `user_sessions`.
 * 3. Remote Revocation: Allows users to remotely terminate specific active devices or
 *    destroy all other sessions (`revokeAllOtherSessions`) by removing rows from both
 *    `user_sessions` and `php_sessions`.
 * 4. Masking & Online Status: Masks sensitive raw session IDs before delivering records to
 *    frontend views, and calculates real-time presence indicators (active within 2 minutes).
 * 5. Slovak Relative Timestamps: Formats human-friendly relative elapsed time strings.
 *
 * Architectural Role: Kernel Session Management & Account Security
 * Upstream Callers:
 *   - `Auth::loginSessionInit()`: Registers session on successful login.
 *   - `init.php`: Updates activity timestamp on incoming authenticated requests.
 *   - Controllers: `AdminSettingsController`, `SuperadminUsersController`, `ApiUserController`.
 * Downstream Dependencies:
 *   - `App\Core\Classes\Database`: PDO connection.
 *   - `App\Core\Classes\DatabaseSessionHandler`: Manages underlying `php_sessions` records.
 * Database Tables:
 *   - `user_sessions`: Device metadata, IP addresses, and activity timestamps.
 *   - `php_sessions`: Active serialized PHP session storage.
 */
class SessionManager
{
    /**
     * Register or update the current session for a user.
     * Called after successful login in Auth::loginSessionInit().
     */
    public static function registerSession(int $userId): void
    {
        $db = Database::getInstance();
        $sid = session_id();
        if (empty($sid)) {
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $parsed = self::parseUserAgent($ua);

        $exists = $db->fetchValue("SELECT 1 FROM user_sessions WHERE session_id = ? AND user_id = ?", [$sid, $userId]);

        if ($exists) {
            $db->execute(
                "UPDATE user_sessions SET ip_address = ?, user_agent = ?, device_type = ?, browser = ?, os = ?, last_active = NOW() WHERE session_id = ? AND user_id = ?",
                [$ip, $ua, $parsed['device_type'], $parsed['browser'], $parsed['os'], $sid, $userId]
            );
        } else {
            $db->execute(
                "INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, device_type, browser, os, last_active, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())",
                [$userId, $sid, $ip, $ua, $parsed['device_type'], $parsed['browser'], $parsed['os']]
            );
        }
    }


    /**
     * Update the last_active timestamp for the currently active session.
     *
     * Invoked during early bootstrap on authenticated requests. If the session tracking
     * row does not exist yet (e.g. legacy session), automatically provisions it.
     *
     * @param int $userId Authenticated user primary key
     * @return void
     */
    public static function updateActivity(int $userId): void
    {
        $sid = session_id();
        if (empty($sid)) {
            return;
        }

        $db = Database::getInstance();
        $stmt = $db->execute(
            "UPDATE user_sessions SET last_active = NOW() WHERE user_id = ? AND session_id = ?",
            [$userId, $sid]
        );

        // If no rows were affected, the session tracking row doesn't exist yet
        // (e.g., the user was logged in before this feature was deployed).
        // Register it now to ensure ALL users are properly tracked.
        if ($stmt && $stmt->rowCount() === 0) {
            self::registerSession($userId);
        }
    }

    /**
     * Retrieve all active sessions for a user, enriched with device metadata and status flags.
     *
     * Automatically deduplicates conflicting records, ensures current session is present,
     * formats relative elapsed time, flags online presence, and strips raw session IDs
     * to prevent session leakage to client views.
     *
     * @param int $userId Target user ID
     * @return array<int, array<string, mixed>> List of session records with device, browser, OS, relative time, and flags
     */
    public static function getUserSessions(int $userId): array
    {
        $db = Database::getInstance();
        $currentSid = session_id();

        // Deduplicate in DB to clean up any existing duplicates safely
        $db->execute("
            DELETE t1 FROM user_sessions t1
            INNER JOIN user_sessions t2
            WHERE t1.id < t2.id AND t1.session_id = t2.session_id AND t1.user_id = ?
        ", [$userId]);

        $sessions = $db->fetchAll(
            "SELECT id, session_id, ip_address, device_type, browser, os, last_active, created_at FROM user_sessions WHERE user_id = ? ORDER BY last_active DESC",
            [$userId]
        );

        $hasCurrent = false;
        foreach ($sessions as $s) {
            if ($s['session_id'] === $currentSid) {
                $hasCurrent = true;
                break;
            }
        }

        if (!$hasCurrent && !empty($currentSid)) {
            self::registerSession($userId);
            $sessions = $db->fetchAll(
                "SELECT id, session_id, ip_address, device_type,
                browser, os, last_active, created_at FROM
                user_sessions WHERE user_id = ? ORDER BY
                last_active DESC",
                [$userId]
            );
        }
        foreach ($sessions as &$s) {
            $s['is_current_session'] = $s['session_id'] === $currentSid;
            $s['is_current'] = $s['session_id'] === $currentSid; // Keep for backward compatibility

            $lastActiveStr = $s['last_active'] ?? '';
            $lastActiveTs = strtotime($lastActiveStr) ?: 0;

            $s['last_active_relative'] = self::relativeTime($lastActiveStr);

            $createdAtTs = strtotime($s['created_at'] ?? '') ?: time();
            $s['created_at_formatted'] = date('d.m.Y H:i', $createdAtTs);

            // Determine if session is actively online (last active within 2 minutes)
            $s['is_online'] = $lastActiveTs > 0 && time() - $lastActiveTs < 120;

            // Mask session_id for security — don't expose raw value
            unset($s['session_id']);
        }

        return $sessions;
    }

    /**
     * Count sessions active in the last 15 minutes.
     */
    public static function getActiveSessionCount(int $userId): int
    {
        $db = Database::getInstance();
        return (int) $db->fetchValue(
            "SELECT COUNT(*) FROM user_sessions WHERE user_id = ? AND last_active > DATE_SUB(NOW(), INTERVAL 15 MINUTE)",
            [$userId]
        );
    }

    /**
     * Revoke a specific session by its row ID (must belong to the user).
     * Destroys the PHP session and removes the tracking row.
     */
    public static function revokeSession(int $userId, int $sessionRowId): bool
    {
        $db = Database::getInstance();

        // Fetch the session_id to destroy the PHP session
        $row = $db->fetchRow(
            "SELECT session_id FROM user_sessions WHERE id = ? AND user_id = ?",
            [$sessionRowId, $userId]
        );

        if (!$row) {
            return false;
        }

        $targetSid = $row['session_id'];

        // Don't allow revoking your own current session via this method
        if ($targetSid === session_id()) {
            return false;
        }

        // Delete from php_sessions (kills the actual session)
        $db->execute("DELETE FROM php_sessions WHERE id = ?", [$targetSid]);

        // Delete tracking row
        $db->execute("DELETE FROM user_sessions WHERE id = ? AND user_id = ?", [$sessionRowId, $userId]);

        return true;
    }

    /**
     * Revoke all sessions except the current one.
     */
    public static function revokeAllOtherSessions(int $userId): int
    {
        $db = Database::getInstance();
        $currentSid = session_id();

        // Get all other session IDs
        $others = $db->fetchAll(
            "SELECT id, session_id FROM user_sessions WHERE user_id = ? AND session_id != ?",
            [$userId, $currentSid]
        );

        $count = 0;
        foreach ($others as $row) {
            // Destroy the PHP session
            $db->execute("DELETE FROM php_sessions WHERE id = ?", [$row['session_id']]);
            // Delete tracking row
            $db->execute("DELETE FROM user_sessions WHERE id = ?", [$row['id']]);
            $count++;
        }

        return $count;
    }

    /**
     * Remove the current session's tracking row (called on logout).
     */
    public static function removeCurrentSession(int $userId): void
    {
        $sid = session_id();
        if (empty($sid)) {
            return;
        }

        $db = Database::getInstance();
        $db->execute(
            "DELETE FROM user_sessions WHERE user_id = ? AND session_id = ?",
            [$userId, $sid]
        );
    }

    /**
     * Parse an HTTP User-Agent string into device type, browser family, and operating system.
     *
     * Pure regex pattern analyzer detecting mobile/tablet/desktop form factors,
     * major operating systems (iOS, Android, Windows, macOS, Linux), and browser engines
     * (Edge, Chrome, Safari, Firefox, Opera, etc.) without external dependencies.
     *
     * @param string $ua Raw HTTP User-Agent header string
     * @return array{device_type: string, browser: string, os: string} Normalized device classification tuple
     */
    public static function parseUserAgent(string $ua): array
    {
        $result = [
            'device_type' => 'desktop',
            'browser' => 'Neznámy',
            'os' => 'Neznámy',
        ];

        if (empty($ua)) {
            return $result;
        }

        // ── Device Type ──
        if (preg_match('/Mobile|Android.*Mobile|iPhone|iPod|Windows Phone|BlackBerry|Opera Mini|IEMobile/i', $ua)) {
            $result['device_type'] = 'mobile';
        } elseif (preg_match('/iPad|Android(?!.*Mobile)|Tablet/i', $ua)) {
            $result['device_type'] = 'tablet';
        }

        // ── Browser ──
        if (preg_match('/Edg(?:e|A|iOS)?\/(\d+)/i', $ua, $m)) {
            $result['browser'] = "Edge $m[1]";
        } elseif (preg_match('/OPR\/(\d+)|Opera\/(\d+)/i', $ua, $m)) {
            $result['browser'] = 'Opera ' . ($m[1] ?: $m[2]);
        } elseif (preg_match('/SamsungBrowser\/(\d+)/i', $ua, $m)) {
            $result['browser'] = "Samsung $m[1]";
        } elseif (preg_match('/(?:Brave|brave)\/(\d+)/i', $ua, $m)) {
            $result['browser'] = 'Brave';
        } elseif (preg_match('/Vivaldi\/(\d+)/i', $ua, $m)) {
            $result['browser'] = "Vivaldi $m[1]";
        } elseif (preg_match('/Firefox\/(\d+)/i', $ua, $m)) {
            $result['browser'] = "Firefox $m[1]";
        } elseif (preg_match('/CriOS\/(\d+)/i', $ua, $m)) {
            $result['browser'] = "Chrome $m[1]";
        } elseif (preg_match('/Chrome\/(\d+)/i', $ua, $m)) {
            $result['browser'] = "Chrome $m[1]";
        } elseif (preg_match('/Safari\/(\d+)/i', $ua) && preg_match('/Version\/(\d+)/i', $ua, $m)) {
            $result['browser'] = "Safari $m[1]";
        } elseif (preg_match('/MSIE (\d+)|Trident.*rv:(\d+)/i', $ua, $m)) {
            $result['browser'] = 'IE ' . ($m[1] ?: $m[2]);
        }

        // ── Operating System ──
        if (preg_match('/iPhone|iPad|iPod/i', $ua)) {
            $result['os'] = (preg_match('/OS (\d+)[_\.](\d+)/i', $ua, $m)) ? "iOS $m[1].$m[2]" : 'iOS';
        } elseif (preg_match('/Android (\d+[\.\d]*)/i', $ua, $m)) {
            $result['os'] = "Android $m[1]";
        } elseif (preg_match('/Windows NT 10\.0/i', $ua)) {
            $result['os'] = 'Windows 10/11';
        } elseif (preg_match('/Windows NT 6\.3/i', $ua)) {
            $result['os'] = 'Windows 8.1';
        } elseif (preg_match('/Windows NT 6\.1/i', $ua)) {
            $result['os'] = 'Windows 7';
        } elseif (preg_match('/Windows/i', $ua)) {
            $result['os'] = 'Windows';
        } elseif (preg_match('/Mac OS X (\d+)[_\.](\d+)/i', $ua, $m)) {
            $result['os'] = "macOS $m[1].$m[2]";
        } elseif (preg_match('/Macintosh|Mac OS/i', $ua)) {
            $result['os'] = 'macOS';
        } elseif (preg_match('/CrOS/i', $ua)) {
            $result['os'] = 'Chrome OS';
        } elseif (preg_match('/Linux/i', $ua)) {
            $result['os'] = 'Linux';
        }

        return $result;
    }

    /**
     * Format a MySQL or ISO datetime string into human-friendly Slovak relative elapsed time.
     *
     * Computes difference from current Unix epoch time and formats into Slovak expressions:
     * - `< 60s`: "práve teraz"
     * - `< 1h`: "pred X min"
     * - `< 24h`: "pred X hodinou/hodinami"
     * - `< 7d`: "pred X dňom/dňami"
     * - `>= 7d`: Calendar date "d.m.Y"
     *
     * @param string $datetime Datetime string parsable by strtotime()
     * @return string Localized Slovak relative duration string
     */
    private static function relativeTime(string $datetime): string
    {
        if (empty($datetime)) {
            return 'nikdy';
        }
        $ts = strtotime($datetime);
        if (!$ts) {
            return 'nikdy';
        }

        $diff = time() - $ts;

        if ($diff < 60) {
            return 'práve teraz';
        }
        if ($diff < 3600) {
            return 'pred ' . floor($diff / 60) . ' min';
        }
        if ($diff < 86400) {
            $hours = floor($diff / 3600);
            return "pred $hours " . ($hours === 1.0 ? 'hodinou' : 'hodinami');
        }
        if ($diff < 604800) {
            $days = floor($diff / 86400);
            return "pred $days " . ($days === 1.0 ? 'dňom' : 'dňami');
        }

        return date('d.m.Y', strtotime($datetime));
    }
}
