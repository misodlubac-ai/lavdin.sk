<?php

/**
 * Migration 0049: Registration Fields Enhancement
 *
 * Sequence: 0049
 * Target Tables: `users`, `companies`, `company_profile`
 *
 * Architectural Role:
 * Expands onboarding and registration data capture with user contact phone, tenant marketing referral source, and custom business categories.
 *
 * Schema Modifications:
 * - Alters `users`: adds `phone` VARCHAR(50) NULL AFTER `email`
 * - Alters `companies`: adds `marketing_source` VARCHAR(100) NULL
 * - Alters `company_profile`: adds `other_category` VARCHAR(100) NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch blocks on all ALTER statements. Rollback requires dropping the 3 added columns.
 *
 * @param \App\Core\Classes\Database $db   Active database instance
 * @param callable                   $exec SQL execution callback for schema alterations
 * @return void
 */

declare(strict_types=1);

return function (\App\Core\Classes\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE users ADD COLUMN phone VARCHAR(50) NULL AFTER email");
    } catch (\Exception $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN marketing_source VARCHAR(100) NULL");
    } catch (\Exception $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN other_category VARCHAR(100) NULL");
    } catch (\Exception $e) {
    }
};
