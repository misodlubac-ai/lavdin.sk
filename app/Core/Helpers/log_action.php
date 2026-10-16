<?php

declare(strict_types=1);
use App\Core\AdvancedLogger;
use App\Core\Classes\Database;

if (!function_exists('log_action')) {
    /**
     * Log a user action to the database or a file.
     * What it does: Records important events (like logins, settings changes) for auditing purposes.
     * How it does it: First tries to use an `AdvancedLogger` if it exists. If not, it attempts to insert
     * a record into the `action_logs` database table. If the database insertion fails, it falls back to
     * appending a line to a flat text file (`actions.log`) in the storage directory.
     */
    function log_action(string $action, ?int $user_id = null, mixed $details = null): void
    {
        if (file_exists(dirname(__DIR__) . '/AdvancedLogger.php')) {
            require_once dirname(__DIR__) . '/AdvancedLogger.php';
        }
        if (class_exists(AdvancedLogger::class)) {
            AdvancedLogger::log($action, 'action', $user_id, $details);
        } else {
            if ($user_id === null && isset($_SESSION['user_id'])) {
                $user_id = (int) $_SESSION['user_id'];
            }
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $details_json = $details ? (is_array($details) || is_object($details) ? json_encode($details) : (string) $details) : null;

            try {
                // Need to reference global Database explicitly here since we're in global namespace
                $db = Database::getInstance();
                $db->execute(
                    sql: "INSERT INTO action_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)",
                    params: [$user_id, $action, $details_json, $ip, $ua]
                );
            } catch (\Throwable $e) {
                $log_dir = dirname(__DIR__, 3) . '/storage/logs';

                if (!is_dir($log_dir)) {
                    @mkdir($log_dir, 0755, true);
                }

                file_put_contents("$log_dir/actions.log", "[" . date('Y-m-d H:i:s') . "] $action | User: $user_id\n", FILE_APPEND);
            }
        }
    }
}
