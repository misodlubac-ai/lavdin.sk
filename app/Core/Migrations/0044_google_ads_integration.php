<?php

/**
 * Migration 0044: Google Ads Integration
 *
 * Sequence: 0044
 * Target Tables: `google_ads_accounts`, `google_ads_campaigns`, `google_ads_metrics`, `google_ads_conversions`
 *
 * Architectural Role:
 * Powers the Google Ads API synchronization layer, tracking ad accounts, campaign budgets, performance telemetry, and conversion events.
 *
 * Schema Modifications:
 * - Table `google_ads_accounts`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NULL UNIQUE, FK to `companies(id)` ON DELETE CASCADE
 *   - `google_customer_id` VARCHAR(50) NOT NULL, INDEX idx_google_customer_id
 *   - `currency_code` VARCHAR(10) DEFAULT 'EUR', `timezone` VARCHAR(50) DEFAULT 'Europe/Bratislava', `is_active` TINYINT DEFAULT 1
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `google_ads_campaigns`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NULL, INDEX idx_company_id, FK to `companies(id)` ON DELETE CASCADE
 *   - `account_id` INT NOT NULL, FK to `google_ads_accounts(id)` ON DELETE CASCADE
 *   - `campaign_id` VARCHAR(50) NOT NULL, INDEX idx_campaign_id
 *   - `name` VARCHAR(255) NOT NULL, `status` VARCHAR(50) DEFAULT 'ENABLED', `daily_budget_micros` BIGINT NOT NULL DEFAULT 5000000
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `google_ads_metrics`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `campaign_id` VARCHAR(50) NOT NULL, `date` DATE NOT NULL
 *   - `clicks` INT DEFAULT 0, `impressions` INT DEFAULT 0, `cost_micros` BIGINT DEFAULT 0, `conversions` DECIMAL(10,2) DEFAULT 0.00
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY unique_campaign_date (campaign_id, date)
 * - Table `google_ads_conversions`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY, `company_id` INT NOT NULL
 *   - `gclid` VARCHAR(255) NULL, `wbraid` VARCHAR(255) NULL, `gbraid` VARCHAR(255) NULL
 *   - `conversion_name` VARCHAR(100) NOT NULL, `conversion_time` DATETIME NOT NULL, `conversion_value` DECIMAL(10,2) DEFAULT 0.00
 *   - `currency_code` VARCHAR(10) DEFAULT 'EUR', `order_id` VARCHAR(100) NULL, `status` ENUM('pending', 'synced', 'failed') DEFAULT 'pending'
 *   - `error_message` TEXT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires dropping the 4 Google Ads tables.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0044: ─── Google Ads Integration ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS google_ads_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NULL UNIQUE,
            google_customer_id VARCHAR(50) NOT NULL,
            currency_code VARCHAR(10) DEFAULT 'EUR',
            timezone VARCHAR(50) DEFAULT 'Europe/Bratislava',
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_google_customer_id (google_customer_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS google_ads_campaigns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NULL,
            account_id INT NOT NULL,
            campaign_id VARCHAR(50) NOT NULL,
            name VARCHAR(255) NOT NULL,
            status VARCHAR(50) DEFAULT 'ENABLED',
            daily_budget_micros BIGINT NOT NULL DEFAULT 5000000,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_company_id (company_id),
            INDEX idx_campaign_id (campaign_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
            FOREIGN KEY (account_id) REFERENCES google_ads_accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS google_ads_metrics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            campaign_id VARCHAR(50) NOT NULL,
            date DATE NOT NULL,
            clicks INT DEFAULT 0,
            impressions INT DEFAULT 0,
            cost_micros BIGINT DEFAULT 0,
            conversions DECIMAL(10,2) DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_campaign_date (campaign_id, date),
            INDEX idx_campaign_date (campaign_id, date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS google_ads_conversions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            gclid VARCHAR(255) NULL,
            wbraid VARCHAR(255) NULL,
            gbraid VARCHAR(255) NULL,
            conversion_name VARCHAR(100) NOT NULL,
            conversion_time DATETIME NOT NULL,
            conversion_value DECIMAL(10,2) DEFAULT 0.00,
            currency_code VARCHAR(10) DEFAULT 'EUR',
            order_id VARCHAR(100) NULL,
            status ENUM('pending', 'synced', 'failed') DEFAULT 'pending',
            error_message TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_company_status (company_id, status),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
};
