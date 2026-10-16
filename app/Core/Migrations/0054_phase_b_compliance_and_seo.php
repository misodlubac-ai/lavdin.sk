<?php

/**
 * Migration 0054: Phase B Compliance and SEO
 *
 * Sequence: 0054
 * Target Tables: `user_legal_acceptances`, `dsa_reports`
 *
 * Architectural Role:
 * Enhances legal consent auditing with order associations, explicit confirmation modes, performance lookup indices, and DSA target URLs.
 *
 * Schema Modifications:
 * - Alters `user_legal_acceptances` (try/catch protected):
 *   - Adds `order_id` INT NULL AFTER `company_id`
 *   - Adds `confirmation_mode` VARCHAR(50) NULL AFTER `context`
 *   - Adds index `idx_ula_lookup` on (`user_id`, `document`, `version_hash`)
 *   - Adds index `idx_ula_order` on (`order_id`)
 * - Alters `dsa_reports` (try/catch protected):
 *   - Adds `target_url` TEXT NULL AFTER `target_id`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch protected alters. Rollback requires dropping added columns and indices.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

return function ($db, $exec) {
    // 1. Ensure user_legal_acceptances table exists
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

    // Add order_id column if not exists
    try {
        $exec("ALTER TABLE `user_legal_acceptances` ADD COLUMN `order_id` INT NULL AFTER `company_id`;");
    } catch (\Throwable $e) {
        // Column may already exist
    }

    // Add confirmation_mode column if not exists
    try {
        $exec("ALTER TABLE `user_legal_acceptances` ADD COLUMN `confirmation_mode` VARCHAR(50) NULL AFTER `context`;");
    } catch (\Throwable $e) {
        // Column may already exist
    }

    // Add index for fast acceptance lookups
    try {
        $exec("ALTER TABLE `user_legal_acceptances` ADD INDEX `idx_ula_lookup` (`user_id`, `document`, `version_hash`);");
    } catch (\Throwable $e) {
    }

    try {
        $exec("ALTER TABLE `user_legal_acceptances` ADD INDEX `idx_ula_order` (`order_id`);");
    } catch (\Throwable $e) {
    }

    // 2. Ensure dsa_reports table exists
    $exec("CREATE TABLE IF NOT EXISTS `dsa_reports` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `target_type` VARCHAR(100) NOT NULL,
        `target_id` INT NOT NULL DEFAULT 0,
        `target_url` TEXT NULL,
        `reporter_user_id` INT NULL,
        `reporter_name` VARCHAR(255) NULL,
        `reporter_email` VARCHAR(255) NULL,
        `reason_category` VARCHAR(100) NOT NULL,
        `details` TEXT NOT NULL,
        `status` VARCHAR(50) DEFAULT 'received',
        `created_at` DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Add target_url column to dsa_reports if table previously existed without it
    try {
        $exec("ALTER TABLE `dsa_reports` ADD COLUMN `target_url` TEXT NULL AFTER `target_id`;");
    } catch (\Throwable $e) {
    }

    // Ensure target_id has default 0 if migrated under older schema
    try {
        $exec("ALTER TABLE `dsa_reports` MODIFY COLUMN `target_id` INT NOT NULL DEFAULT 0;");
    } catch (\Throwable $e) {
    }
};
