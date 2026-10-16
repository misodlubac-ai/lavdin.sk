<?php

/**
 * Migration 0017: Profile Table Upgrades
 *
 * Sequence: 0017
 * Target Tables: `company_profile`
 *
 * Architectural Role:
 * Extends tenant profile schema with additional section headers, secondary narrative blocks, social links,
 * and service display configuration options.
 *
 * Schema Modifications:
 * - Alters `company_profile` (all wrapped in try/catch):
 *   - Adds `about_label` VARCHAR(255) NULL AFTER `about_subtitle`
 *   - Adds `about_title_2` VARCHAR(255) NULL AFTER `about_text_2`
 *   - Adds `reviews_label` VARCHAR(255) NULL AFTER `reviews_title`
 *   - Adds social links: `social_instagram`, `social_facebook`, `social_tiktok`, `social_web`
 *   - Adds section labels: `contact_title`, `contact_subtitle`, `location_subtitle`, `services_title`, `services_label`, `reviews_title`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Safe for re-execution via try/catch blocks on all DDL statements.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0017: Profile Table Upgrades
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN about_label VARCHAR(255) NULL AFTER about_subtitle;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN about_title_2 VARCHAR(255) NULL AFTER about_text_2;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN reviews_label VARCHAR(255) NULL AFTER reviews_title;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN social_instagram VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN social_facebook VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN social_tiktok VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN social_web VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN contact_title VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN contact_subtitle VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN location_subtitle VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN services_title VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN services_label VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN reviews_title VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN reviews_label VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN hero_badge VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN category VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN sd_hero_title VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN sd_hero_subtitle VARCHAR(255) NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN sd_show_related TINYINT DEFAULT 1;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN sd_show_reviews TINYINT DEFAULT 1;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN sd_show_addons TINYINT DEFAULT 1;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile ADD COLUMN sd_show_showcase TINYINT DEFAULT 1;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_profile MODIFY COLUMN contact_hours TEXT;");
    } catch (Throwable $e) {
    }

};
