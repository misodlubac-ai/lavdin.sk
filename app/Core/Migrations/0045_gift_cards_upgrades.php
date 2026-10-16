<?php

/**
 * Migration 0045: Gift Cards Upgrades
 *
 * Sequence: 0045
 * Target Tables: `gift_cards`, `user_packages`
 *
 * Architectural Role:
 * Enhances gift vouchers with buyer association, recipient email delivery, and personalized messaging, and adds package expirations.
 *
 * Schema Modifications:
 * - Alters `gift_cards` (try/catch protected):
 *   - Adds `buyer_user_id` INT NULL AFTER `company_id`, index `idx_buyer`
 *   - Adds `recipient_email` VARCHAR(255) NULL AFTER `remaining_balance`
 *   - Adds `recipient_message` TEXT NULL AFTER `recipient_email`
 * - Alters `user_packages` (try/catch protected):
 *   - Adds `expires_at` DATETIME NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch blocks on all DDL statements. Rollback requires dropping added columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0045: ─── Gift Cards Upgrades ───
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE gift_cards ADD COLUMN buyer_user_id INT NULL AFTER company_id;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE gift_cards ADD COLUMN recipient_email VARCHAR(255) NULL AFTER remaining_balance;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE gift_cards ADD COLUMN recipient_message TEXT NULL AFTER recipient_email;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE gift_cards ADD INDEX idx_buyer (buyer_user_id);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE user_packages ADD COLUMN expires_at DATETIME NULL;");
    } catch (Throwable $e) {
    }
};
