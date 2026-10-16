<?php

/**
 * Migration 0038: Async Email Queue
 *
 * Sequence: 0038
 * Target Tables: `email_queue`
 *
 * Architectural Role:
 * Establishes background email queue table for asynchronous transactional and marketing email delivery via cron worker.
 *
 * Schema Modifications:
 * - Table `email_queue`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `to_email` VARCHAR(255) NOT NULL
 *   - `subject` VARCHAR(500) NOT NULL
 *   - `body` LONGTEXT NOT NULL
 *   - `is_html` TINYINT(1) DEFAULT 1
 *   - `attachments` JSON NULL
 *   - `status` ENUM('pending', 'processing', 'failed') DEFAULT 'pending', INDEX idx_status
 *   - `attempts` INT DEFAULT 0
 *   - `last_attempt` DATETIME NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_created
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE email_queue;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0038: ─── Async Email Queue ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS email_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            to_email VARCHAR(255) NOT NULL,
            subject VARCHAR(500) NOT NULL,
            body LONGTEXT NOT NULL,
            is_html TINYINT(1) DEFAULT 1,
            attachments JSON NULL,
            status ENUM('pending', 'processing', 'failed') DEFAULT 'pending',
            attempts INT DEFAULT 0,
            last_attempt DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
