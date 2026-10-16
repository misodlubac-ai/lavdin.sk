<?php

/**
 * Migration 0023: Robust Page Analytics Table
 *
 * Sequence: 0023
 * Target Tables: `page_analytics`
 *
 * Architectural Role:
 * Implements first-party privacy-focused visitor telemetry recording page views, sessions, session duration,
 * exit links, referrer traffic, and interactive click heatmaps.
 *
 * Schema Modifications:
 * - Table `page_analytics`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `page_view_id` VARCHAR(64) NOT NULL UNIQUE
 *   - `session_id` VARCHAR(64) NOT NULL, INDEX
 *   - `company_id` INT NULL, INDEX
 *   - `user_id` INT NULL, INDEX
 *   - `page_url` VARCHAR(512) NOT NULL, INDEX
 *   - `page_title` VARCHAR(255) NULL
 *   - `referrer` VARCHAR(512) NULL
 *   - `entry_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `exit_time` TIMESTAMP NULL
 *   - `duration` INT DEFAULT 0
 *   - `exit_destination` VARCHAR(512) NULL
 *   - `clicks_data` JSON NULL
 *   - `ip_address` VARCHAR(45) NULL, `user_agent` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE page_analytics;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0023: Robust Page Analytics Table
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS page_analytics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            page_view_id VARCHAR(64) NOT NULL UNIQUE,
            session_id VARCHAR(64) NOT NULL,
            company_id INT NULL,
            user_id INT NULL,
            page_url VARCHAR(512) NOT NULL,
            page_title VARCHAR(255) NULL,
            referrer VARCHAR(512) NULL,
            entry_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            exit_time TIMESTAMP NULL,
            duration INT DEFAULT 0,
            exit_destination VARCHAR(512) NULL,
            clicks_data JSON NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (session_id),
            INDEX (company_id),
            INDEX (user_id),
            INDEX (page_url),
            INDEX (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
