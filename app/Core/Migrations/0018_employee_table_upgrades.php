<?php

/**
 * Migration 0018: Employee Table Upgrades
 *
 * Sequence: 0018
 * Target Tables: `employees`
 *
 * Architectural Role:
 * Enhances employee staff records with direct phone contact, bio description, avatar profile image, and employment active status.
 *
 * Schema Modifications:
 * - Alters `employees` (try/catch protected):
 *   - Adds `phone` VARCHAR(50) NULL AFTER `email`
 *   - Adds `description` TEXT NULL AFTER `position`
 *   - Adds `profile_image` VARCHAR(255) NULL AFTER `description`
 *   - Adds `is_active` TINYINT DEFAULT 1 AFTER `profile_image`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch blocks on each ALTER statement. Rollback requires dropping the 4 employee columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0018: Employee Table Upgrades
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE employees ADD COLUMN phone VARCHAR(50) NULL AFTER email;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE employees ADD COLUMN description TEXT NULL AFTER position;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE employees ADD COLUMN profile_image VARCHAR(255) NULL AFTER description;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE employees ADD COLUMN is_active TINYINT DEFAULT 1 AFTER profile_image;");
    } catch (Throwable $e) {
    }

};
