<?php

/**
 * Migration 0004: Ensure users_chat has correct id column (legacy might have msg_id)
 *
 * Sequence: 0004
 * Target Tables: `users_chat`
 *
 * Architectural Role:
 * Defensive schema migration standardizing primary key column naming across legacy database
 * installs by converting legacy `msg_id` to standard `id` with auto-increment.
 *
 * Schema Modifications:
 * - Probes `users_chat` for existence of `id` and `msg_id` columns:
 *   - If `msg_id` exists, renames to `id` via `ALTER TABLE users_chat CHANGE msg_id id INT AUTO_INCREMENT PRIMARY KEY`.
 *   - If neither exists, adds `id` via `ALTER TABLE users_chat ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST`.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Fully idempotent with runtime column reflection probes (`SHOW COLUMNS`) and exception handling.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0004: Ensure users_chat has correct id column (legacy might have msg_id)
return function (\Database $db, callable $exec): void {
    $probe_id = $db->execute("SHOW COLUMNS FROM users_chat LIKE 'id'");
    if ($probe_id && $probe_id->rowCount() === 0) {
        $probe_msg_id = $db->execute("SHOW COLUMNS FROM users_chat LIKE 'msg_id'");
        if ($probe_msg_id && $probe_msg_id->rowCount() > 0) {
            try {
                $db->execute("ALTER TABLE users_chat CHANGE msg_id id INT AUTO_INCREMENT");
            } catch (\Throwable $e) {
                try {
                    $db->execute("ALTER TABLE users_chat CHANGE msg_id id INT AUTO_INCREMENT PRIMARY KEY");
                } catch (\Throwable $e2) {
                    error_log("Failed to rename msg_id to id");
                }
            }
        } else {
            $exec("ALTER TABLE users_chat ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
        }
    }
};
