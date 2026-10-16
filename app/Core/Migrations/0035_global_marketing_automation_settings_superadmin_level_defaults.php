<?php

/**
 * Migration 0035: Global marketing automation settings (superadmin-level defaults)
 *
 * Sequence: 0035
 * Target Tables: `marketing_global_settings`
 *
 * Architectural Role:
 * Establishes superadmin-level fallback parameters and default operational thresholds for the platform-wide automation engine.
 *
 * Schema Modifications:
 * - Table `marketing_global_settings`:
 *   - `id` INT DEFAULT 1 PRIMARY KEY
 *   - `json_campaign_enabled` TINYINT DEFAULT 1
 *   - `json_campaign_batch_size` INT DEFAULT 10
 *   - `json_campaign_body` TEXT NULL
 *   - `reminder_enabled` TINYINT DEFAULT 1, `reminder_hours_before` INT DEFAULT 24
 *   - `followup_enabled` TINYINT DEFAULT 1, `followup_hours_after` INT DEFAULT 24
 *   - `winback_enabled` TINYINT DEFAULT 0, `winback_days_threshold` INT DEFAULT 60
 *   - `birthday_enabled` TINYINT DEFAULT 0
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE marketing_global_settings;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0035: Global marketing automation settings (superadmin-level defaults)
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS marketing_global_settings (
            id INT DEFAULT 1,
            json_campaign_enabled TINYINT DEFAULT 1,
            json_campaign_batch_size INT DEFAULT 10,
            json_campaign_body TEXT NULL,
            reminder_enabled TINYINT DEFAULT 1,
            reminder_hours_before INT DEFAULT 24,
            followup_enabled TINYINT DEFAULT 1,
            followup_hours_after INT DEFAULT 24,
            winback_enabled TINYINT DEFAULT 0,
            winback_days_threshold INT DEFAULT 60,
            birthday_enabled TINYINT DEFAULT 0,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
