<?php

/**
 * Migration 0031: Central log for ALL automated emails (reminders, follow-ups, win-back, birthday, etc.)
 *
 * Sequence: 0031
 * Target Tables: `email_automation_log`
 *
 * Architectural Role:
 * Centralized audit trail recording all automated customer lifecycle emails dispatched by background cron workers.
 *
 * Schema Modifications:
 * - Table `email_automation_log`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `campaign_type` ENUM('reminder', 'followup', 'winback', 'birthday', 'activation', 'custom') NOT NULL, INDEX
 *   - `reference_id` INT NULL COMMENT 'order_id, user_id, etc.', INDEX
 *   - `company_id` INT NULL, INDEX
 *   - `recipient_email` VARCHAR(255) NOT NULL, INDEX
 *   - `recipient_name` VARCHAR(255) NULL
 *   - `subject` VARCHAR(500) NOT NULL
 *   - `status` ENUM('sent', 'failed', 'skipped') DEFAULT 'sent'
 *   - `error_message` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE email_automation_log;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0031: Central log for ALL automated emails (reminders, follow-ups, win-back, birthday, etc.)
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS email_automation_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            campaign_type ENUM('reminder', 'followup', 'winback', 'birthday', 'activation', 'custom') NOT NULL,
            reference_id INT NULL COMMENT 'order_id, user_id, etc.',
            company_id INT NULL,
            recipient_email VARCHAR(255) NOT NULL,
            recipient_name VARCHAR(255) NULL,
            subject VARCHAR(500) NOT NULL,
            status ENUM('sent', 'failed', 'skipped') DEFAULT 'sent',
            error_message TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (campaign_type),
            INDEX (reference_id),
            INDEX (company_id),
            INDEX (recipient_email),
            INDEX (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
