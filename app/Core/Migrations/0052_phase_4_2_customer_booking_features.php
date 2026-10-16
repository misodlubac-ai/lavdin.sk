<?php

/**
 * Migration 0052: Phase 4.2 Customer Booking Features
 *
 * Sequence: 0052
 * Target Tables: `services`, `companies`, `orders`
 *
 * Architectural Role:
 * Establishes appointment rescheduling workflows, self-service cancellation grace windows, and tenant cancellation policies.
 *
 * Schema Modifications:
 * - Alters `services`:
 *   - Adds `cancellation_policy` TEXT NULL, `cancellation_window_hours` INT DEFAULT NULL
 * - Alters `companies`:
 *   - Adds `cancellation_policy` TEXT NULL, `cancellation_window_hours` INT DEFAULT 24
 * - Alters `orders`:
 *   - Adds `reschedule_token` VARCHAR(255) NULL, `rescheduled_from_id` INT NULL, `cancellation_reason` TEXT NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Executes ALTER TABLE statements directly. Rollback requires dropping the added cancellation and rescheduling columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

return function ($db, callable $exec): void {
    $exec("ALTER TABLE services ADD COLUMN cancellation_policy TEXT NULL;");
    $exec("ALTER TABLE services ADD COLUMN cancellation_window_hours INT DEFAULT NULL;");

    $exec("ALTER TABLE companies ADD COLUMN cancellation_policy TEXT NULL;");
    $exec("ALTER TABLE companies ADD COLUMN cancellation_window_hours INT DEFAULT 24;");

    $exec("ALTER TABLE orders ADD COLUMN reschedule_token VARCHAR(255) NULL;");
    $exec("ALTER TABLE orders ADD COLUMN rescheduled_from_id INT NULL;");
    $exec("ALTER TABLE orders ADD COLUMN cancellation_reason TEXT NULL;");
};
