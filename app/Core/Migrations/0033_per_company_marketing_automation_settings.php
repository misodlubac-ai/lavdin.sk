<?php

/**
 * Migration 0033: Per-company marketing automation settings
 *
 * Sequence: 0033
 * Target Tables: `marketing_settings`
 *
 * Architectural Role:
 * Configures per-salon automation policies for timing thresholds, coupon incentives, and campaign enablement.
 *
 * Schema Modifications:
 * - Table `marketing_settings`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL UNIQUE, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `reminder_enabled` TINYINT DEFAULT 1, `reminder_hours_before` INT DEFAULT 24
 *   - `followup_enabled` TINYINT DEFAULT 1, `followup_hours_after` INT DEFAULT 24, `followup_coupon_code` VARCHAR(50) NULL
 *   - `winback_enabled` TINYINT DEFAULT 0, `winback_days_threshold` INT DEFAULT 60, `winback_coupon_code` VARCHAR(50) NULL
 *   - `birthday_enabled` TINYINT DEFAULT 0, `birthday_coupon_code` VARCHAR(50) NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE marketing_settings;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0033: Per-company marketing automation settings
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS marketing_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL UNIQUE,
            reminder_enabled TINYINT DEFAULT 1,
            reminder_hours_before INT DEFAULT 24,
            followup_enabled TINYINT DEFAULT 1,
            followup_hours_after INT DEFAULT 24,
            followup_coupon_code VARCHAR(50) NULL,
            winback_enabled TINYINT DEFAULT 0,
            winback_days_threshold INT DEFAULT 60,
            winback_coupon_code VARCHAR(50) NULL,
            birthday_enabled TINYINT DEFAULT 0,
            birthday_coupon_code VARCHAR(50) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (company_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
