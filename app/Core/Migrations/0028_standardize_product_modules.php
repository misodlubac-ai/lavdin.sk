<?php

/**
 * Migration 0028: Standardize Product Modules
 *
 * Sequence: 0028
 * Target Tables: `companies`
 *
 * Architectural Role:
 * Decouples platform modular feature flags into a standardized JSON configuration store on each tenant company record.
 *
 * Schema Modifications:
 * - Alters `companies` (try/catch protected):
 *   - Adds `active_modules` JSON NULL
 * - Data backfill:
 *   - Sets default module activation map (`catalog_listing`, `booking`, `website`) to true for existing tenants.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Idempotent via try/catch and scoped UPDATE statement. Rollback requires dropping `active_modules`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0028: Standardize Product Modules
return function (\Database $db, callable $exec): void {
    // 1. Ensure active_modules column exists in companies
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN active_modules JSON NULL;");
    } catch (\Throwable $e) {
        // Column may already exist
    }

    // 2. Backfill existing companies with the 3 core products enabled for backward compatibility
    try {
        $defaultModules = json_encode([
            'catalog_listing' => true,
            'booking' => true,
            'website' => true,
            'pos' => false,
            'ecommerce' => false,
            'courses' => false,
            'marketing' => false,
        ], JSON_UNESCAPED_UNICODE);

        $db->execute("UPDATE companies SET active_modules = ? WHERE active_modules IS NULL OR active_modules = '' OR active_modules = '[]' OR active_modules = '{}';", [$defaultModules]);
    } catch (\Throwable $e) {
    }
};
