<?php

/**
 * Migration 0021: Add manual_tier_ends_at to companies and reconcile legacy ghost accounts
 *
 * Sequence: 0021
 * Target Tables: `companies`
 *
 * Architectural Role:
 * Adds administrative tier expiration override column and performs data reconciliation to downgrade
 * orphaned legacy tenant accounts with expired trials or missing Stripe subscriptions back to the free plan.
 *
 * Schema Modifications:
 * - Alters `companies` (try/catch protected):
 *   - Adds `manual_tier_ends_at` DATETIME NULL AFTER `trial_ends_at`
 * - Data Reconciliation:
 *   - Updates expired companies without valid Stripe subscription to `billing_plan = 'free'`
 *   - Preserves superadmin-owned demo and test companies
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Fully idempotent with try/catch protected column addition and deterministic UPDATE query. Rollback requires dropping `manual_tier_ends_at`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

declare(strict_types=1);

// Migration 0021: Add manual_tier_ends_at to companies and reconcile legacy ghost accounts
return function ($db, callable $exec): void {
    // 1. Add manual_tier_ends_at column to companies table if it does not already exist
    try {
        $db->execute("ALTER TABLE `companies` ADD COLUMN `manual_tier_ends_at` DATETIME NULL AFTER `trial_ends_at`;");
    } catch (\Throwable $e) {
        // Column may already exist
    }

    // 2. Reconcile legacy ghost accounts:
    // Downgrade any company currently on a paid tier without an active Stripe subscription
    // whose trial or manual grant has expired or is missing.
    // Superadmin-owned demo/test companies are strictly exempted.
    try {
        $db->execute("UPDATE companies 
            SET billing_plan = 'free', 
                subscription_status = CASE WHEN subscription_status = 'suspended' THEN 'suspended' ELSE 'active' END, 
                trial_ends_at = NULL, 
                manual_tier_ends_at = NULL 
            WHERE billing_plan != 'free' 
              AND (stripe_subscription_id IS NULL OR stripe_subscription_id = '' OR stripe_subscription_id LIKE 'mock_%') 
              AND (trial_ends_at IS NULL OR trial_ends_at < NOW())
              AND (manual_tier_ends_at IS NULL OR manual_tier_ends_at < NOW())
              AND (owner_id IS NULL OR owner_id NOT IN (SELECT id FROM users WHERE role = 'superadmin'))");
    } catch (\Throwable $e) {
        error_log("Migration 0021 cleanup failed: " . $e->getMessage());
    }
};
