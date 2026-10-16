<?php

/**
 * Migration 0055: Add user_agent to login_challenges
 *
 * Sequence: 0055
 * Target Tables: `login_challenges`
 *
 * Architectural Role:
 * Enhances multi-factor login challenge auditing by recording the client HTTP User-Agent header alongside the IP address.
 *
 * Schema Modifications:
 * - Alters `login_challenges` (try/catch protected):
 *   - Adds `user_agent` TEXT NULL AFTER `ip_address`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch for safe replayability. Rollback requires dropping column `user_agent`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

declare(strict_types=1);

return function ($db, $exec): void {
    // Ensure user_agent column exists in login_challenges table
    try {
        $exec("ALTER TABLE `login_challenges` ADD COLUMN `user_agent` TEXT NULL AFTER `ip_address`;");
    } catch (\Throwable $e) {
        // Column may already exist
    }
};
