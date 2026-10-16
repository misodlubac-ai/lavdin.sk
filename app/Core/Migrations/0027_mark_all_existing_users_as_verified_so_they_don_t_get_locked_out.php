<?php

/**
 * Migration 0027: Mark all existing users as verified so they don't get locked out!
 *
 * Sequence: 0027
 * Target Tables: `users`, `email_verifications`
 *
 * Architectural Role:
 * Backward compatibility migration ensuring established users remain active, adding user onboarding state flags,
 * and creating email verification token persistence.
 *
 * Schema Modifications:
 * - Data backfill: Sets `email_verified_at = NOW()` where NULL.
 * - Alters `users` (try/catch protected):
 *   - Adds `is_active` TINYINT DEFAULT 1 AFTER `email_verified_at`
 *   - Adds `tutorial_completed` TINYINT(1) DEFAULT 0 AFTER `is_active`
 *   - Adds `popup_shown` TINYINT(1) DEFAULT 0 AFTER `tutorial_completed`
 * - Table `email_verifications`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NOT NULL, INDEX
 *   - `token` VARCHAR(64) NOT NULL, INDEX
 *   - `expires_at` DATETIME NOT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch alters. Rollback requires `DROP TABLE email_verifications;` and dropping added columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0027: Mark all existing users as verified so they don't get locked out!
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("UPDATE users SET email_verified_at = NOW() WHERE email_verified_at IS NULL;");
    } catch (\Throwable $e) {
    }

    try {
        $db->execute("ALTER TABLE users ADD COLUMN is_active TINYINT DEFAULT 1 AFTER email_verified_at;");
    } catch (\Throwable $e) {
    }

    try {
        $db->execute("ALTER TABLE users ADD COLUMN tutorial_completed TINYINT(1) DEFAULT 0 AFTER is_active;");
    } catch (\Throwable $e) {
    }

    try {
        $db->execute("ALTER TABLE users ADD COLUMN popup_shown TINYINT(1) DEFAULT 0 AFTER tutorial_completed;");
    } catch (\Throwable $e) {
    }

    $exec("CREATE TABLE IF NOT EXISTS email_verifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (token),
        INDEX (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
};
