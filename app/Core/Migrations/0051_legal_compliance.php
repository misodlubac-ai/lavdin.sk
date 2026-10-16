<?php

/**
 * Migration 0051: Legal Compliance & DSA Reporting
 *
 * Sequence: 0051
 * Target Tables: `user_legal_acceptances`, `dsa_reports`
 *
 * Architectural Role:
 * Implements legal consent acceptance tracking and statutory Digital Services Act (DSA) notice-and-action reporting.
 *
 * Schema Modifications:
 * - Table `user_legal_acceptances`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NULL, `company_id` INT NULL
 *   - `document` VARCHAR(100) NOT NULL, `version_hash` VARCHAR(255) NOT NULL, `context` VARCHAR(100) NOT NULL
 *   - `accepted_at` DATETIME NOT NULL, `ip_address` VARCHAR(45) NULL, `user_agent` VARCHAR(255) NULL
 * - Table `dsa_reports`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `target_type` VARCHAR(100) NOT NULL, `target_id` INT NOT NULL
 *   - `reporter_user_id` INT NULL, `reporter_name` VARCHAR(255) NULL, `reporter_email` VARCHAR(255) NULL
 *   - `reason_category` VARCHAR(100) NOT NULL, `details` TEXT NOT NULL
 *   - `status` VARCHAR(50) DEFAULT 'received', `created_at` DATETIME NOT NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE dsa_reports; DROP TABLE user_legal_acceptances;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

return function ($db, $exec) {
    $exec("CREATE TABLE IF NOT EXISTS `user_legal_acceptances` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NULL,
        `company_id` INT NULL,
        `document` VARCHAR(100) NOT NULL,
        `version_hash` VARCHAR(255) NOT NULL,
        `context` VARCHAR(100) NOT NULL,
        `accepted_at` DATETIME NOT NULL,
        `ip_address` VARCHAR(45) NULL,
        `user_agent` VARCHAR(255) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $exec("CREATE TABLE IF NOT EXISTS `dsa_reports` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `target_type` VARCHAR(100) NOT NULL,
        `target_id` INT NOT NULL,
        `reporter_user_id` INT NULL,
        `reporter_name` VARCHAR(255) NULL,
        `reporter_email` VARCHAR(255) NULL,
        `reason_category` VARCHAR(100) NOT NULL,
        `details` TEXT NOT NULL,
        `status` VARCHAR(50) DEFAULT 'received',
        `created_at` DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
};
