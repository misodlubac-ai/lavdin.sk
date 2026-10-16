<?php

/**
 * Migration 0010: Companies and Campaigns
 *
 * Sequence: 0010
 * Target Tables: `company_notices`, `campaign_stats`, `campaign_definitions`
 *
 * Architectural Role:
 * Establishes company internal broadcast notices and promotional marketing campaign tracking infrastructure.
 *
 * Schema Modifications:
 * - Table `company_notices`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX
 *   - `author_id` INT NOT NULL, INDEX
 *   - `title` VARCHAR(255) NOT NULL
 *   - `content` TEXT NOT NULL
 *   - `type` VARCHAR(20) DEFAULT 'info'
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Table `campaign_stats`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `campaign_token` VARCHAR(255) NOT NULL, INDEX
 *   - `ip_address` VARCHAR(45), INDEX
 *   - `user_agent` TEXT
 *   - `metadata` JSON
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Table `campaign_definitions`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `token` VARCHAR(255) NOT NULL UNIQUE, INDEX
 *   - `name` VARCHAR(255)
 *   - `is_active` TINYINT DEFAULT 1, INDEX
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `expires_at` TIMESTAMP NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires dropping `company_notices`, `campaign_stats`, and `campaign_definitions`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0010: Companies and Campaigns
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS company_notices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            author_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            type VARCHAR(20) DEFAULT 'info',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (company_id), INDEX (author_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS campaign_stats (
            id INT AUTO_INCREMENT PRIMARY KEY,
            campaign_token VARCHAR(255) NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            metadata JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (campaign_token), INDEX (ip_address)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS campaign_definitions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            token VARCHAR(255) NOT NULL UNIQUE,
            name VARCHAR(255),
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            expires_at TIMESTAMP NULL,
            INDEX (token), INDEX (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
