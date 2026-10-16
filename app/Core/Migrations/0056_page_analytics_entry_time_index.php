<?php

/**
 * Migration 0056: Index page_analytics.entry_time
 *
 * Sequence: 0056
 * Target Tables: `page_analytics`
 *
 * Architectural Role:
 * The superadmin analytics dashboard (`SuperadminAnalyticsController::index`) runs about nine aggregate queries that
 * all filter on `entry_time >= ...`. Migration 0023 indexed `created_at` but not `entry_time`, so every query was a
 * full table scan (the top offender in storage/logs/slow_requests.log).
 *
 * Schema Modifications:
 * - Alters `page_analytics` (try/catch protected):
 *   - Adds `INDEX idx_page_analytics_entry_time (entry_time)`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch for safe replayability (a duplicate index is ignored).
 * Rollback requires `ALTER TABLE page_analytics DROP INDEX idx_page_analytics_entry_time;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

declare(strict_types=1);

return function ($db, $exec): void {
    // Range filters on entry_time (today / 7 / 30 days) need this index to avoid full scans
    try {
        $exec("ALTER TABLE `page_analytics` ADD INDEX `idx_page_analytics_entry_time` (`entry_time`);");
    } catch (\Throwable $e) {
        // Index may already exist
    }
};

