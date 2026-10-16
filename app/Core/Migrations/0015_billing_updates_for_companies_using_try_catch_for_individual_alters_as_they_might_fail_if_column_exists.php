<?php

/**
 * Migration 0015: Billing Updates for Companies
 *
 * Sequence: 0015
 * Target Tables: `companies`
 *
 * Architectural Role:
 * Extends `companies` table with Stripe billing integration columns, subscription plan tiers, trial expiry dates,
 * corporate registration details (ICO, legal address), and onboarding wizard completion flags.
 *
 * Schema Modifications:
 * - Alters `companies` (try/catch protected):
 *   - Adds `stripe_customer_id` VARCHAR(255) NULL AFTER `subscription_status`
 *   - Adds `stripe_subscription_id` VARCHAR(255) NULL AFTER `stripe_customer_id`
 *   - Adds `billing_plan` VARCHAR(100) NULL AFTER `stripe_subscription_id`
 *   - Adds `trial_ends_at` DATETIME NULL AFTER `billing_plan`
 *   - Adds `street` VARCHAR(255) NULL, `city` VARCHAR(100) NULL, `zip` VARCHAR(20) NULL, `ico` VARCHAR(50) NULL
 *   - Adds `onboarding_completed` TINYINT(1) DEFAULT 0
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Each ALTER TABLE statement is wrapped in an independent try/catch block for safe re-execution. Rollback requires dropping added columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0015: Billing Updates for Companies (Using TRY-CATCH for individual ALTERS as they might fail if column exists)
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN stripe_customer_id VARCHAR(255) NULL AFTER subscription_status;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN stripe_subscription_id VARCHAR(255) NULL AFTER stripe_customer_id;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN billing_plan VARCHAR(100) NULL AFTER stripe_subscription_id;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN trial_ends_at DATETIME NULL AFTER billing_plan;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN street VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN city VARCHAR(100) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN zip VARCHAR(20) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN ico VARCHAR(50) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE companies ADD COLUMN onboarding_completed TINYINT(1) DEFAULT 0;");
    } catch (Throwable $e) {
    }

};
