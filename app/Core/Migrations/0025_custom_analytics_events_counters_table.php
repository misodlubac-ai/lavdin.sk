<?php

/**
 * Migration 0025: Custom Analytics Events / Counters Table
 *
 * Sequence: 0025
 * Target Tables: `analytics_events`
 *
 * Architectural Role:
 * Provides structured event-bus telemetry logging user interactions, conversions, button taps, and custom event metrics.
 *
 * Schema Modifications:
 * - Table `analytics_events`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `session_id` VARCHAR(64) NOT NULL, INDEX
 *   - `company_id` INT NULL, INDEX
 *   - `user_id` INT NULL
 *   - `event_category` VARCHAR(100) NOT NULL, INDEX
 *   - `event_action` VARCHAR(100) NOT NULL, INDEX
 *   - `event_label` VARCHAR(255) NULL
 *   - `event_value` INT DEFAULT 1
 *   - `page_url` VARCHAR(512) NULL
 *   - `ip_address` VARCHAR(45) NULL, `user_agent` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE analytics_events;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0025: Custom analytics events / counters table
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS analytics_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(64) NOT NULL,
            company_id INT NULL,
            user_id INT NULL,
            event_category VARCHAR(100) NOT NULL,
            event_action VARCHAR(100) NOT NULL,
            event_label VARCHAR(255) NULL,
            event_value INT DEFAULT 1,
            page_url VARCHAR(512) NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (session_id),
            INDEX (company_id),
            INDEX (event_category),
            INDEX (event_action),
            INDEX (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
