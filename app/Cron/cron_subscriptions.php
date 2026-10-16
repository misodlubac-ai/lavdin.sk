<?php

declare(strict_types=1);

use App\Core\Classes\Database;
use App\Core\Classes\MigrationRunner;

/**
 * Cron to manage subscriptions
 * Checks for expired trials, expired manual grants, and unbacked paid plans.
 * Transitions expired non-superadmin accounts cleanly to the active/free tier.
 */

if (!defined('IN_LAVDIN')) {
    exit;
}

try {
    $db = Database::getInstance();

    // Ensure database migrations are applied
    if (class_exists(MigrationRunner::class)) {
        MigrationRunner::checkAndRun($db);
    }

    // Find all expired/unbacked paid accounts:
    // 1. Expired trials: subscription_status = 'trial' AND trial_ends_at < NOW()
    // 2. Expired manual grants: manual_tier_ends_at IS NOT NULL AND manual_tier_ends_at < NOW()
    // 3. Unpaid/unbacked paid tiers (no active Stripe subscription):
    //    billing_plan != 'free' AND (stripe_subscription_id IS NULL OR stripe_subscription_id = '' OR stripe_subscription_id LIKE 'mock_%')
    //    AND (manual_tier_ends_at IS NULL OR manual_tier_ends_at < NOW())
    //    AND (trial_ends_at IS NULL OR trial_ends_at < NOW())
    // Superadmin-owned companies are strictly exempted.
    $sql = "SELECT id, name, billing_plan, subscription_status 
            FROM companies 
            WHERE (owner_id IS NULL OR owner_id NOT IN (SELECT id FROM users WHERE role = 'superadmin'))
              AND (
                (subscription_status = 'trial' AND trial_ends_at IS NOT NULL AND trial_ends_at < NOW())
                OR (manual_tier_ends_at IS NOT NULL AND manual_tier_ends_at < NOW())
                OR (
                    billing_plan != 'free' 
                    AND (stripe_subscription_id IS NULL OR stripe_subscription_id = '' OR stripe_subscription_id LIKE 'mock_%')
                    AND (manual_tier_ends_at IS NULL OR manual_tier_ends_at < NOW())
                    AND (trial_ends_at IS NULL OR trial_ends_at < NOW())
                )
              )";

    $expiredAccounts = $db->fetchAll($sql);

    if (!empty($expiredAccounts)) {
        $count = count($expiredAccounts);
        $ids = array_map(fn ($r) => (int)$r['id'], $expiredAccounts);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $db->execute(
            "UPDATE companies 
             SET subscription_status = CASE WHEN subscription_status = 'suspended' THEN 'suspended' ELSE 'active' END, 
                 billing_plan = 'free', 
                 trial_ends_at = NULL, 
                 manual_tier_ends_at = NULL 
             WHERE id IN ($placeholders)",
            $ids
        );

        if (isset($debugLog) && is_callable($debugLog)) {
            $debugLog("Cron Subscriptions: Downgraded $count expired/unbacked accounts to free tier (IDs: " . implode(', ', $ids) . ").");
        }
    } else {
        if (isset($debugLog) && is_callable($debugLog)) {
            $debugLog("Cron Subscriptions: No expired trials or manual grants found.");
        }
    }
} catch (\Throwable $e) {
    if (isset($debugLog) && is_callable($debugLog)) {
        $debugLog("Cron Subscriptions Error: " . $e->getMessage());
    }
    error_log("Cron Subscriptions Error: " . $e->getMessage());
}
