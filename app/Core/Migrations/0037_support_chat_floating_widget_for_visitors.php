<?php

/**
 * Migration 0037: Support Chat (Floating Widget for Visitors)
 *
 * Sequence: 0037
 * Target Tables: `support_messages`
 *
 * Architectural Role:
 * Powers the floating public customer support widget allowing visitors and guests to converse with platform administrators.
 *
 * Schema Modifications:
 * - Table `support_messages`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `session_id` VARCHAR(64) NOT NULL, INDEX idx_session
 *   - `visitor_name` VARCHAR(100) NULL, `visitor_email` VARCHAR(255) NULL, `visitor_ip` VARCHAR(45) NULL
 *   - `page_url` VARCHAR(500) NULL, `company_id` INT NULL, INDEX idx_company
 *   - `message` TEXT NOT NULL
 *   - `sender_type` ENUM('visitor','admin') NOT NULL DEFAULT 'visitor'
 *   - `admin_user_id` INT NULL
 *   - `is_read` TINYINT(1) DEFAULT 0, INDEX idx_unread (is_read, sender_type)
 *   - `status` ENUM('open','closed') DEFAULT 'open', INDEX idx_status
 *   - `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_created
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE support_messages;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0037: ─── Support Chat (Floating Widget for Visitors) ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS support_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(64) NOT NULL,
            visitor_name VARCHAR(100) NULL,
            visitor_email VARCHAR(255) NULL,
            visitor_ip VARCHAR(45) NULL,
            page_url VARCHAR(500) NULL,
            company_id INT NULL,
            message TEXT NOT NULL,
            sender_type ENUM('visitor','admin') NOT NULL DEFAULT 'visitor',
            admin_user_id INT NULL,
            is_read TINYINT(1) DEFAULT 0,
            status ENUM('open','closed') DEFAULT 'open',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_session (session_id),
            INDEX idx_company (company_id),
            INDEX idx_unread (is_read, sender_type),
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
