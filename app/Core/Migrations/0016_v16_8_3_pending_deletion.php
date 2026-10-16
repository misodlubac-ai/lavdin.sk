<?php

/**
 * Migration 0016: v16:8-3 Pending Deletion & Legal Holds
 *
 * Sequence: 0016
 * Target Tables: `companies`, `users`, `legal_holds`
 *
 * Architectural Role:
 * Implements GDPR right-to-erasure lifecycle states (pending deletion, termination grace period) and statutory legal hold overrides.
 *
 * Schema Modifications:
 * - Alters `companies` (try/catch protected):
 *   - Adds `account_status` VARCHAR(50) DEFAULT 'active'
 *   - Adds `deletion_requested_at` DATETIME NULL
 *   - Adds `termination_at` DATETIME NULL
 * - Alters `users` (try/catch protected):
 *   - Adds `account_status` VARCHAR(50) DEFAULT 'active'
 *   - Adds `deletion_requested_at` DATETIME NULL
 *   - Adds `termination_at` DATETIME NULL
 * - Table `legal_holds`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `record_type` VARCHAR(100) NOT NULL
 *   - `record_id` INT NOT NULL
 *   - `reason` TEXT NULL
 *   - `hold_created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `hold_until` DATETIME NULL
 *   - `resolved_at` DATETIME NULL
 *   - INDEX idx_record (record_type, record_id)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch alters. Rollback requires `DROP TABLE legal_holds;` and dropping lifecycle columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0016: v16:8-3 pending_deletion
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN account_status VARCHAR(50) DEFAULT 'active';");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN deletion_requested_at DATETIME NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN termination_at DATETIME NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users ADD COLUMN account_status VARCHAR(50) DEFAULT 'active';");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users ADD COLUMN deletion_requested_at DATETIME NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users ADD COLUMN termination_at DATETIME NULL;");
    } catch (Throwable $e) {
    }
    $exec("CREATE TABLE IF NOT EXISTS legal_holds (
                id INT AUTO_INCREMENT PRIMARY KEY,
                record_type VARCHAR(100) NOT NULL,
                record_id INT NOT NULL,
                reason TEXT,
                hold_created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                hold_until DATETIME NULL,
                resolved_at DATETIME NULL,
                INDEX idx_record (record_type, record_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
