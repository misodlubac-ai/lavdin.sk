<?php

$docs = [
    'app/Core/Migrations/0021_add_manual_tier_ends_at_to_companies.php' => <<<'DOC'
/**
 * Migration 0021: Add manual_tier_ends_at to companies and reconcile legacy ghost accounts
 *
 * Sequence: 0021
 * Target Tables: `companies`
 *
 * Architectural Role:
 * Adds administrative tier expiration override column and performs data reconciliation to downgrade
 * orphaned legacy tenant accounts with expired trials or missing Stripe subscriptions back to the free plan.
 *
 * Schema Modifications:
 * - Alters `companies` (try/catch protected):
 *   - Adds `manual_tier_ends_at` DATETIME NULL AFTER `trial_ends_at`
 * - Data Reconciliation:
 *   - Updates expired companies without valid Stripe subscription to `billing_plan = 'free'`
 *   - Preserves superadmin-owned demo and test companies
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Fully idempotent with try/catch protected column addition and deterministic UPDATE query. Rollback requires dropping `manual_tier_ends_at`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0021_user_favorites.php' => <<<'DOC'
/**
 * Migration 0021: User Favorites
 *
 * Sequence: 0021
 * Target Tables: `user_favorites`
 *
 * Architectural Role:
 * Implements client bookmarking infrastructure enabling registered customers to save favorite salons and service providers.
 *
 * Schema Modifications:
 * - Table `user_favorites`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NOT NULL, INDEX
 *   - `company_id` INT NOT NULL, INDEX
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - UNIQUE KEY unique_user_favorite (user_id, company_id)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE user_favorites;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0022_coupons_promo_code_infrastructure.php' => <<<'DOC'
/**
 * Migration 0022: Coupons & Promo Code Infrastructure
 *
 * Sequence: 0022
 * Target Tables: `company_coupons`, `orders`
 *
 * Architectural Role:
 * Establishes tenant promotional discounts and coupon validation infrastructure integrated with checkout and order billing.
 *
 * Schema Modifications:
 * - Table `company_coupons`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `code` VARCHAR(50) NOT NULL
 *   - `discount_type` ENUM('percent', 'fixed') DEFAULT 'percent'
 *   - `discount_value` DECIMAL(10,2) NOT NULL
 *   - `starts_at` DATETIME NULL, `expires_at` DATETIME NULL
 *   - `max_uses` INT DEFAULT 0, `uses_count` INT DEFAULT 0, `is_active` TINYINT DEFAULT 1
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - UNIQUE KEY unique_code_per_company (company_id, code)
 * - Alters `orders` (try/catch protected):
 *   - Adds `coupon_code` VARCHAR(50) NULL AFTER `note`
 *   - Adds `discount_amount` DECIMAL(10,2) DEFAULT 0.00 AFTER `coupon_code`
 *   - Adds `final_price` DECIMAL(10,2) DEFAULT 0.00 AFTER `discount_amount`
 * - Seeds default 'VITAJ10' promo code for existing companies if unseeded.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch. Rollback requires `DROP TABLE company_coupons;` and dropping added columns in `orders`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0023_robust_page_analytics_table.php' => <<<'DOC'
/**
 * Migration 0023: Robust Page Analytics Table
 *
 * Sequence: 0023
 * Target Tables: `page_analytics`
 *
 * Architectural Role:
 * Implements first-party privacy-focused visitor telemetry recording page views, sessions, session duration,
 * exit links, referrer traffic, and interactive click heatmaps.
 *
 * Schema Modifications:
 * - Table `page_analytics`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `page_view_id` VARCHAR(64) NOT NULL UNIQUE
 *   - `session_id` VARCHAR(64) NOT NULL, INDEX
 *   - `company_id` INT NULL, INDEX
 *   - `user_id` INT NULL, INDEX
 *   - `page_url` VARCHAR(512) NOT NULL, INDEX
 *   - `page_title` VARCHAR(255) NULL
 *   - `referrer` VARCHAR(512) NULL
 *   - `entry_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `exit_time` TIMESTAMP NULL
 *   - `duration` INT DEFAULT 0
 *   - `exit_destination` VARCHAR(512) NULL
 *   - `clicks_data` JSON NULL
 *   - `ip_address` VARCHAR(45) NULL, `user_agent` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE page_analytics;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0024_utm_tracking_columns_for_page_analytics.php' => <<<'DOC'
/**
 * Migration 0024: UTM Tracking Columns for Page Analytics
 *
 * Sequence: 0024
 * Target Tables: `page_analytics`
 *
 * Architectural Role:
 * Extends the analytics schema with digital marketing campaign attribution parameters for tracking traffic acquisition channels.
 *
 * Schema Modifications:
 * - Alters `page_analytics` (try/catch protected):
 *   - Adds `utm_source` VARCHAR(255) NULL AFTER `user_agent`
 *   - Adds `utm_medium` VARCHAR(255) NULL AFTER `utm_source`
 *   - Adds `utm_campaign` VARCHAR(255) NULL AFTER `utm_medium`
 *   - Adds index `idx_utm_source` on (`utm_source`)
 *   - Adds index `idx_utm_campaign` on (`utm_campaign`)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Safe for replayability via try/catch blocks on all DDL statements. Rollback requires dropping UTM columns and indices.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0025_custom_analytics_events_counters_table.php' => <<<'DOC'
/**
 * Migration 0025: Custom Analytics Events / Counters Table
 *
 * Sequence: 0025
 * Target Tables: `analytics_events`
 *
 * Architectural Role:
 * Provides structured event-bus telemetry logging user interactions, conversions, button taps, and custom event metrics.
 *
 * Schema Modifications:
 * - Table `analytics_events`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `session_id` VARCHAR(64) NOT NULL, INDEX
 *   - `company_id` INT NULL, INDEX
 *   - `user_id` INT NULL
 *   - `event_category` VARCHAR(100) NOT NULL, INDEX
 *   - `event_action` VARCHAR(100) NOT NULL, INDEX
 *   - `event_label` VARCHAR(255) NULL
 *   - `event_value` INT DEFAULT 1
 *   - `page_url` VARCHAR(512) NULL
 *   - `ip_address` VARCHAR(45) NULL, `user_agent` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE analytics_events;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0026_email_verification_additions.php' => <<<'DOC'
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
DOC
,
    'app/Core/Migrations/0027_mark_all_existing_users_as_verified_so_they_don_t_get_locked_out.php' => <<<'DOC'
/**
 * Migration 0027: Mark all existing users as verified so they don't get locked out!
 *
 * Sequence: 0027
 * Target Tables: `users`, `email_verifications`
 *
 * Architectural Role:
 * Backward compatibility migration ensuring established users remain active, adding user onboarding state flags,
 * and creating email verification token persistence.
 *
 * Schema Modifications:
 * - Data backfill: Sets `email_verified_at = NOW()` where NULL.
 * - Alters `users` (try/catch protected):
 *   - Adds `is_active` TINYINT DEFAULT 1 AFTER `email_verified_at`
 *   - Adds `tutorial_completed` TINYINT(1) DEFAULT 0 AFTER `is_active`
 *   - Adds `popup_shown` TINYINT(1) DEFAULT 0 AFTER `tutorial_completed`
 * - Table `email_verifications`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NOT NULL, INDEX
 *   - `token` VARCHAR(64) NOT NULL, INDEX
 *   - `expires_at` DATETIME NOT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch alters. Rollback requires `DROP TABLE email_verifications;` and dropping added columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0028_employee_invite_tokens.php' => <<<'DOC'
/**
 * Migration 0028: Employee Invite Tokens
 *
 * Sequence: 0028
 * Target Tables: `employee_invites`
 *
 * Architectural Role:
 * Establishes cryptographic invite token storage for onboarding salon employees and staff members.
 *
 * Schema Modifications:
 * - Table `employee_invites`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `token` VARCHAR(64) NOT NULL UNIQUE, INDEX
 *   - `email` VARCHAR(255) NULL
 *   - `expires_at` DATETIME NOT NULL
 *   - `used_at` DATETIME NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE employee_invites;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0028_standardize_product_modules.php' => <<<'DOC'
/**
 * Migration 0028: Standardize Product Modules
 *
 * Sequence: 0028
 * Target Tables: `companies`
 *
 * Architectural Role:
 * Decouples platform modular feature flags into a standardized JSON configuration store on each tenant company record.
 *
 * Schema Modifications:
 * - Alters `companies` (try/catch protected):
 *   - Adds `active_modules` JSON NULL
 * - Data backfill:
 *   - Sets default module activation map (`catalog_listing`, `booking`, `website`) to true for existing tenants.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Idempotent via try/catch and scoped UPDATE statement. Rollback requires dropping `active_modules`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0029_superadmin_email_log.php' => <<<'DOC'
/**
 * Migration 0029: Superadmin Email Log
 *
 * Sequence: 0029
 * Target Tables: `superadmin_emails`
 *
 * Architectural Role:
 * Maintains administrative email delivery audit history for broadcast announcements and support emails dispatched by superadmins.
 *
 * Schema Modifications:
 * - Table `superadmin_emails`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `sender_id` INT NOT NULL, INDEX
 *   - `sender_username` VARCHAR(255) NOT NULL
 *   - `recipient_email` VARCHAR(255) NOT NULL, INDEX
 *   - `recipient_name` VARCHAR(255) NULL
 *   - `subject` VARCHAR(500) NOT NULL
 *   - `body` TEXT NOT NULL
 *   - `status` ENUM('sent', 'failed', 'draft') DEFAULT 'sent', INDEX
 *   - `error_message` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE superadmin_emails;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0030_marketing_automation_engine.php' => <<<'DOC'
/**
 * Migration 0030: Marketing Automation Engine (Subsystem Milestone Anchor)
 *
 * Sequence: 0030
 * Target Tables: None
 *
 * Architectural Role:
 * Boundary migration anchor initiating the marketing automation subsystem track (migrations 0031 to 0036).
 *
 * Schema Modifications:
 * - None (intentional empty closure serving as architectural sequence milestone).
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Inherently idempotent no-op; no rollback actions necessary.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0031_central_log_for_all_automated_emails_reminders_follow_ups_win_back_birthday_etc.php' => <<<'DOC'
/**
 * Migration 0031: Central log for ALL automated emails (reminders, follow-ups, win-back, birthday, etc.)
 *
 * Sequence: 0031
 * Target Tables: `email_automation_log`
 *
 * Architectural Role:
 * Centralized audit trail recording all automated customer lifecycle emails dispatched by background cron workers.
 *
 * Schema Modifications:
 * - Table `email_automation_log`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `campaign_type` ENUM('reminder', 'followup', 'winback', 'birthday', 'activation', 'custom') NOT NULL, INDEX
 *   - `reference_id` INT NULL COMMENT 'order_id, user_id, etc.', INDEX
 *   - `company_id` INT NULL, INDEX
 *   - `recipient_email` VARCHAR(255) NOT NULL, INDEX
 *   - `recipient_name` VARCHAR(255) NULL
 *   - `subject` VARCHAR(500) NOT NULL
 *   - `status` ENUM('sent', 'failed', 'skipped') DEFAULT 'sent'
 *   - `error_message` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE email_automation_log;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0032_email_marketing_preferences_unsubscribe_management_gdpr.php' => <<<'DOC'
/**
 * Migration 0032: Email marketing preferences & unsubscribe management (GDPR)
 *
 * Sequence: 0032
 * Target Tables: `email_preferences`
 *
 * Architectural Role:
 * Provides GDPR/ePrivacy compliant email preference management and tokenized one-click unsubscribe tracking.
 *
 * Schema Modifications:
 * - Table `email_preferences`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `email` VARCHAR(255) NOT NULL, INDEX
 *   - `company_id` INT NULL COMMENT 'NULL = global, specific = per-company'
 *   - `pref_reminders` TINYINT DEFAULT 1, `pref_followups` TINYINT DEFAULT 1
 *   - `pref_winback` TINYINT DEFAULT 1, `pref_birthday` TINYINT DEFAULT 1, `pref_marketing` TINYINT DEFAULT 1
 *   - `unsubscribed_all` TINYINT DEFAULT 0
 *   - `unsubscribe_token` VARCHAR(64) NOT NULL, INDEX
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *   - UNIQUE KEY unique_email_company (email, company_id)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE email_preferences;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0033_per_company_marketing_automation_settings.php' => <<<'DOC'
/**
 * Migration 0033: Per-company marketing automation settings
 *
 * Sequence: 0033
 * Target Tables: `marketing_settings`
 *
 * Architectural Role:
 * Configures per-salon automation policies for timing thresholds, coupon incentives, and campaign enablement.
 *
 * Schema Modifications:
 * - Table `marketing_settings`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL UNIQUE, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `reminder_enabled` TINYINT DEFAULT 1, `reminder_hours_before` INT DEFAULT 24
 *   - `followup_enabled` TINYINT DEFAULT 1, `followup_hours_after` INT DEFAULT 24, `followup_coupon_code` VARCHAR(50) NULL
 *   - `winback_enabled` TINYINT DEFAULT 0, `winback_days_threshold` INT DEFAULT 60, `winback_coupon_code` VARCHAR(50) NULL
 *   - `birthday_enabled` TINYINT DEFAULT 0, `birthday_coupon_code` VARCHAR(50) NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE marketing_settings;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0034_add_date_of_birth_to_users_for_birthday_campaigns.php' => <<<'DOC'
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
DOC
,
    'app/Core/Migrations/0035_global_marketing_automation_settings_superadmin_level_defaults.php' => <<<'DOC'
/**
 * Migration 0035: Global marketing automation settings (superadmin-level defaults)
 *
 * Sequence: 0035
 * Target Tables: `marketing_global_settings`
 *
 * Architectural Role:
 * Establishes superadmin-level fallback parameters and default operational thresholds for the platform-wide automation engine.
 *
 * Schema Modifications:
 * - Table `marketing_global_settings`:
 *   - `id` INT DEFAULT 1 PRIMARY KEY
 *   - `json_campaign_enabled` TINYINT DEFAULT 1
 *   - `json_campaign_batch_size` INT DEFAULT 10
 *   - `json_campaign_body` TEXT NULL
 *   - `reminder_enabled` TINYINT DEFAULT 1, `reminder_hours_before` INT DEFAULT 24
 *   - `followup_enabled` TINYINT DEFAULT 1, `followup_hours_after` INT DEFAULT 24
 *   - `winback_enabled` TINYINT DEFAULT 0, `winback_days_threshold` INT DEFAULT 60
 *   - `birthday_enabled` TINYINT DEFAULT 0
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE marketing_global_settings;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0036_seed_default_row_if_empty.php' => <<<'DOC'
/**
 * Migration 0036: Seed default row if empty
 *
 * Sequence: 0036
 * Target Tables: `marketing_global_settings`
 *
 * Architectural Role:
 * Seeds singleton record (id = 1) in `marketing_global_settings` if the configuration table contains no rows.
 *
 * Schema Modifications:
 * - Checks `SELECT COUNT(*) FROM marketing_global_settings`; if 0, inserts row with `id = 1`.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Fully idempotent with existence count check. Rollback requires `DELETE FROM marketing_global_settings WHERE id = 1;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0037_support_chat_floating_widget_for_visitors.php' => <<<'DOC'
/**
 * Migration 0037: Support Chat (Floating Widget for Visitors)
 *
 * Sequence: 0037
 * Target Tables: `support_messages`
 *
 * Architectural Role:
 * Powers the floating public customer support widget allowing visitors and guests to converse with platform administrators.
 *
 * Schema Modifications:
 * - Table `support_messages`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `session_id` VARCHAR(64) NOT NULL, INDEX idx_session
 *   - `visitor_name` VARCHAR(100) NULL, `visitor_email` VARCHAR(255) NULL, `visitor_ip` VARCHAR(45) NULL
 *   - `page_url` VARCHAR(500) NULL, `company_id` INT NULL, INDEX idx_company
 *   - `message` TEXT NOT NULL
 *   - `sender_type` ENUM('visitor','admin') NOT NULL DEFAULT 'visitor'
 *   - `admin_user_id` INT NULL
 *   - `is_read` TINYINT(1) DEFAULT 0, INDEX idx_unread (is_read, sender_type)
 *   - `status` ENUM('open','closed') DEFAULT 'open', INDEX idx_status
 *   - `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_created
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE support_messages;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0038_async_email_queue.php' => <<<'DOC'
/**
 * Migration 0038: Async Email Queue
 *
 * Sequence: 0038
 * Target Tables: `email_queue`
 *
 * Architectural Role:
 * Establishes background email queue table for asynchronous transactional and marketing email delivery via cron worker.
 *
 * Schema Modifications:
 * - Table `email_queue`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `to_email` VARCHAR(255) NOT NULL
 *   - `subject` VARCHAR(500) NOT NULL
 *   - `body` LONGTEXT NOT NULL
 *   - `is_html` TINYINT(1) DEFAULT 1
 *   - `attachments` JSON NULL
 *   - `status` ENUM('pending', 'processing', 'failed') DEFAULT 'pending', INDEX idx_status
 *   - `attempts` INT DEFAULT 0
 *   - `last_attempt` DATETIME NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_created
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE email_queue;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
];

foreach ($docs as $filePath => $docblock) {
    $content = file_get_contents($filePath);
    // Find where the original non-doc content begins (either // Migration or return function)
    if (preg_match('/(\/\/\s*Migration.*|return\s+function.*)/s', $content, $m, PREG_OFFSET_CAPTURE)) {
        $body = substr($content, $m[0][1]);
        $newContent = "<?php\n\n" . $docblock . "\n\n" . $body;
        file_put_contents($filePath, $newContent);
        echo "Updated $filePath\n";
    } else {
        echo "Error: could not find body in $filePath\n";
        exit(1);
    }
}

echo "Batch 3 successfully applied with nowdoc.\n";
