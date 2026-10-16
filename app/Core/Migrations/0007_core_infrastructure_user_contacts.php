<?php

/**
 * Migration 0007: Core Infrastructure — User Contacts
 *
 * Sequence: 0007
 * Target Tables: `user_contacts`
 *
 * Architectural Role:
 * Creates user-to-company contact relationships table powering customer address books and salon client rosters.
 *
 * Schema Modifications:
 * - Table `user_contacts`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NOT NULL, INDEX
 *   - `company_id` INT NOT NULL, INDEX
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - UNIQUE KEY unique_user_company (user_id, company_id)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE user_contacts;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0007: Core Infrastructure — User Contacts
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS user_contacts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            company_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_company (user_id, company_id),
            INDEX (user_id),
            INDEX (company_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
