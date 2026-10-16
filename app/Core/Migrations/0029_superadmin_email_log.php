<?php

/**
 * Migration 0029: Superadmin Email Log
 *
 * Sequence: 0029
 * Target Tables: `superadmin_emails`
 *
 * Architectural Role:
 * Maintains administrative email delivery audit history for broadcast announcements and support emails dispatched by superadmins.
 *
 * Schema Modifications:
 * - Table `superadmin_emails`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `sender_id` INT NOT NULL, INDEX
 *   - `sender_username` VARCHAR(255) NOT NULL
 *   - `recipient_email` VARCHAR(255) NOT NULL, INDEX
 *   - `recipient_name` VARCHAR(255) NULL
 *   - `subject` VARCHAR(500) NOT NULL
 *   - `body` TEXT NOT NULL
 *   - `status` ENUM('sent', 'failed', 'draft') DEFAULT 'sent', INDEX
 *   - `error_message` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE superadmin_emails;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0029: ─── Superadmin Email Log ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS superadmin_emails (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sender_id INT NOT NULL,
            sender_username VARCHAR(255) NOT NULL,
            recipient_email VARCHAR(255) NOT NULL,
            recipient_name VARCHAR(255) NULL,
            subject VARCHAR(500) NOT NULL,
            body TEXT NOT NULL,
            status ENUM('sent', 'failed', 'draft') DEFAULT 'sent',
            error_message TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (sender_id),
            INDEX (recipient_email),
            INDEX (status),
            INDEX (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
