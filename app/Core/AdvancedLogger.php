<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Classes\Database;

use function defined;
use function is_array;
use function is_object;

if (!defined(constant_name: 'IN_LAVDIN')) {
    exit;
}

/**
 * AdvancedLogger Service
 *
 * Core logging utility handling dual-destination audit and error logging:
 * 1. Flat-file stream logging to `storage/logs/app.log` (with sanitized whitespace and context serialization).
 * 2. Database audit logging into MySQL `action_logs` table for user activity tracking.
 *
 * Architectural Role: Kernel Logging & Audit Subsystem
 * Upstream Callers:
 *   - ExceptionHandler, Security filters, TrafficFilter, Auth services, Admin/Api Controllers, and Cron scripts.
 *   - Procedural helper `log_action()`.
 * Downstream Dependencies:
 *   - App\Core\Classes\Database: PDO singleton for database persistence.
 *   - Filesystem: `storage/logs/app.log` and fallback `storage/logs/actions.log`.
 * Database Tables:
 *   - `action_logs`: Audit logs with columns `user_id`, `action`, `details`, `ip_address`, `user_agent`.
 */
class AdvancedLogger
{
    /**
     * Log an event message with a specified severity level and optional context.
     *
     * Resolves the current user ID (falling back to $_SESSION['user_id'] if available),
     * client IP address, and User-Agent header. Encodes complex context structures
     * to JSON and writes to storage/logs/app.log. If the level is 'action', also records
     * the entry into the database action_logs table.
     *
     * @param string $message The log message or action name describing the event
     * @param string $level Log severity level (info, warning, error, security, critical, debug, action)
     * @param ?int $userId User ID associated with the action, or null to auto-detect from session
     * @param mixed $context Extra contextual details, arrays, objects, or payload data
     * @return void
     */
    public static function log(string $message, string $level = 'info', ?int $userId = null, mixed $context = null): void
    {
        $level = strtolower($level);

        // Fall back to active session user if not explicitly supplied
        $userId ??= isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        // Resolve client IP address and user agent with safe defaults
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        // Normalize context to array or string
        $detailsJson = null;
        if (is_array($context) || is_object($context)) {
            $detailsJson = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif ($context !== null && $context !== '') {
            $detailsJson = (string)$context;
        }

        $timestamp = date('Y-m-d H:i:s');

        // 1. Write to flat file storage/logs/app.log
        self::logToFile($timestamp, $level, $message, $userId, $ip, $detailsJson);

        // 3. Write to MySQL (action_logs table) if it's an action log
        if ($level === 'action') {
            self::logToDatabase($message, $userId, $detailsJson, $ip, $ua);
        }
    }

    /**
     * Write formatted log entry to the application flat-file log.
     *
     * Ensures log directory exists, strips CRLF carriage returns from messages
     * to prevent log forging/injection attacks, formats the line with ISO timestamp,
     * severity level, IP, User ID, and context, then appends to storage/logs/app.log.
     *
     * @param string $timestamp Formatted datetime string (Y-m-d H:i:s)
     * @param string $level Normalized severity level
     * @param string $message Raw message string
     * @param ?int $userId User identifier or null for guest
     * @param string $ip Client IP address
     * @param ?string $detailsJson Encoded JSON or string context details
     * @return void
     */
    private static function logToFile(string $timestamp, string $level, string $message, ?int $userId, string $ip, ?string $detailsJson): void
    {
        try {
            $logDir = dirname(__DIR__, 2) . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $contextStr = $detailsJson ? " | Context: $detailsJson" : "";
            $userIdStr = $userId ?? 'Guest';
            $levelUpper = strtoupper($level);

            // Sanitize carriage returns and line feeds to prevent log injection
            $sanitizedMessage = str_replace(["\r", "\n"], ' ', $message);
            $sanitizedContext = str_replace(["\r", "\n"], ' ', $contextStr);
            $sanitizedIp = str_replace(["\r", "\n"], ' ', $ip);

            $logLine = "[$timestamp] [$levelUpper] [IP: $sanitizedIp] [User: $userIdStr] - $sanitizedMessage$sanitizedContext\n";
            @file_put_contents("$logDir/app.log", $logLine, FILE_APPEND);
        } catch (\Throwable $e) {
            // Suppress filesystem exceptions
        }
    }


    /**
     * Write user action audit entry to MySQL database action_logs table.
     *
     * Connects via Database singleton and executes an INSERT into action_logs.
     * If the database is unreachable or throws a PDO exception, falls back to
     * appending the event into storage/logs/actions.log to avoid losing audit data.
     *
     * @param string $action Action descriptor or event key
     * @param ?int $userId Authenticated user ID or null
     * @param ?string $detailsJson JSON encoded action payload
     * @param string $ip Client IP address
     * @param string $ua HTTP user agent header
     * @return void
     */
    private static function logToDatabase(string $action, ?int $userId, ?string $detailsJson, string $ip, string $ua): void
    {
        try {
            // Obtain database singleton and record action audit trail
            $db = Database::getInstance();
            $db->execute(
                "INSERT INTO action_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)",
                [$userId, $action, $detailsJson, $ip, $ua]
            );
        } catch (\Throwable $e) {
            // Fallback to local action log file if DB goes down
            try {
                $logDir = dirname(__DIR__, 2) . '/storage/logs';
                if (!is_dir($logDir)) {
                    @mkdir($logDir, 0755, true);
                }
                $timestamp = date('Y-m-d H:i:s');
                @file_put_contents(
                    "$logDir/actions.log",
                    "[$timestamp] DB Log Fallback: $action | User: $userId | Details: $detailsJson | IP: $ip\n",
                    FILE_APPEND
                );
            } catch (\Throwable $fileError) {
                // Completely suppress fallback failures
            }
        }
    }
}
