<?php

/**
 * Migration 0028: Employee Invite Tokens
 *
 * Sequence: 0028
 * Target Tables: `employee_invites`
 *
 * Architectural Role:
 * Establishes cryptographic invite token storage for onboarding salon employees and staff members.
 *
 * Schema Modifications:
 * - Table `employee_invites`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `token` VARCHAR(64) NOT NULL UNIQUE, INDEX
 *   - `email` VARCHAR(255) NULL
 *   - `expires_at` DATETIME NOT NULL
 *   - `used_at` DATETIME NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE employee_invites;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0028: ─── Employee Invite Tokens ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS employee_invites (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            token VARCHAR(64) NOT NULL UNIQUE,
            email VARCHAR(255) NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (token),
            INDEX (company_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
