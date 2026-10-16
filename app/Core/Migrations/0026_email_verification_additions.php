<?php

/**
 * Migration 0026: Email Verification Additions
 *
 * Sequence: 0026
 * Target Tables: `users`
 *
 * Architectural Role:
 * Enhances user accounts schema with email verification timestamp tracking.
 *
 * Schema Modifications:
 * - Alters `users` (try/catch protected):
 *   - Adds `email_verified_at` DATETIME NULL AFTER `email`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Idempotent via try/catch block. Rollback requires dropping `email_verified_at`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0026: Email verification additions
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL AFTER email;");
    } catch (\Throwable $e) {
        // Column may already exist
    }
};
