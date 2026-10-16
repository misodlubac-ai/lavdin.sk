<?php

/**
 * Migration 0053: Tenant Page Views
 *
 * Sequence: 0053
 * Target Tables: `tenant_page_views`
 *
 * Architectural Role:
 * High-performance counter recording tenant storefront impressions and calendar booking slot interactions for landlord analytics.
 *
 * Schema Modifications:
 * - Table `tenant_page_views`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX (company_id)
 *   - `type` ENUM('view', 'slot') NOT NULL, INDEX (type)
 *   - `session_id` VARCHAR(64) NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE tenant_page_views;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS tenant_page_views (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            type ENUM('view', 'slot') NOT NULL,
            session_id VARCHAR(64) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (company_id),
            INDEX (type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
};
