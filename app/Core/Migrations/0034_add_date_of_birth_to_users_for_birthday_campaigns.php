<?php

/**
 * Migration 0034: Add date_of_birth to users for birthday campaigns
 *
 * Sequence: 0034
 * Target Tables: `users`
 *
 * Architectural Role:
 * Extends user profile schema with date of birth tracking for automated birthday greetings and promotional coupon delivery.
 *
 * Schema Modifications:
 * - Alters `users` (try/catch protected):
 *   - Adds `date_of_birth` DATE NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch for safe replayability. Rollback requires dropping column `date_of_birth`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0034: Add date_of_birth to users for birthday campaigns
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE users ADD COLUMN date_of_birth DATE NULL;");
    } catch (Throwable $e) {
    }

};
