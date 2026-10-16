<?php

/**
 * Migration 0041: Product Lifecycle States in Pro Dashboard
 *
 * Sequence: 0041
 * Target Tables: `products`
 *
 * Architectural Role:
 * Introduces granular product catalog lifecycle statuses ('active', 'paused', 'concept') in the tenant inventory manager.
 *
 * Schema Modifications:
 * - Alters `products` (try/catch protected):
 *   - Adds `status` ENUM('active', 'paused', 'concept') DEFAULT 'active' AFTER `is_active`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch for safe replayability. Rollback requires dropping column `status`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0041: product:sprava-produktov-v-pro states
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE products ADD COLUMN status ENUM('active', 'paused', 'concept') DEFAULT 'active' AFTER is_active;");
    } catch (Throwable $e) {
    }

};
