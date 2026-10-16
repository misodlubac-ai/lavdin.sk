<?php

$docs = [
    'app/Core/Migrations/0001_core_infrastructure_options_store.php' => <<<'DOC'
/**
 * Migration 0001: Core Infrastructure — Options Store
 *
 * Sequence: 0001
 * Target Tables: `lavdin_options`
 *
 * Architectural Role:
 * Creates persistent key-value configuration table for system settings, feature flags,
 * and autoloadable runtime environment parameters.
 *
 * Schema Modifications:
 * - Table `lavdin_options`:
 *   - `option_name` VARCHAR(191) NOT NULL PRIMARY KEY
 *   - `option_value` LONGTEXT NULL
 *   - `autoload` VARCHAR(20) DEFAULT 'yes'
 *   - INDEX (autoload)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` for safe replayability. Rollback requires `DROP TABLE lavdin_options;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0002_core_infrastructure_security_rate_limiting.php' => <<<'DOC'
/**
 * Migration 0002: Core Infrastructure — Security & Rate Limiting
 *
 * Sequence: 0002
 * Target Tables: `traffic_filter_rules`, `rate_limits`
 *
 * Architectural Role:
 * Establishes firewall rule persistence and API/endpoint rate-limiting tables supporting
 * the `TrafficFilter` and `RateLimiter` kernel security layers.
 *
 * Schema Modifications:
 * - Table `traffic_filter_rules`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `ip_address` VARCHAR(45) NOT NULL, INDEX
 *   - `reason` VARCHAR(255) NULL
 *   - `expires_at` DATETIME NULL, INDEX
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Table `rate_limits`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `ip_address` VARCHAR(45) NOT NULL, INDEX
 *   - `endpoint` VARCHAR(255) NOT NULL, INDEX
 *   - `hits` INT DEFAULT 1
 *   - `last_hit` DATETIME NOT NULL
 *   - `locked_until` DATETIME NULL, INDEX
 *   - UNIQUE KEY unique_ip_endpoint (ip_address, endpoint)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` with InnoDB engine. Rollback requires `DROP TABLE traffic_filter_rules; DROP TABLE rate_limits;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0003_core_infrastructure_chat_system.php' => <<<'DOC'
/**
 * Migration 0003: Core Infrastructure — Chat System
 *
 * Sequence: 0003
 * Target Tables: `users_chat`
 *
 * Architectural Role:
 * Creates real-time messaging storage between platform clients and service providers/salons.
 *
 * Schema Modifications:
 * - Table `users_chat`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `sender_username` VARCHAR(255) NOT NULL
 *   - `reciever_username` VARCHAR(255) NOT NULL
 *   - `msg_content` TEXT NOT NULL
 *   - `msg_status` ENUM('unread','read') DEFAULT 'unread'
 *   - `msg_date` DATETIME DEFAULT CURRENT_TIMESTAMP
 *   - INDEX idx_sender (sender_username)
 *   - INDEX idx_receiver (reciever_username)
 *   - INDEX idx_msg_date (msg_date)
 *   - INDEX idx_unread (reciever_username, msg_status)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE users_chat;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0004_ensure_users_chat_has_correct_id_column_legacy_might_have_msg_id.php' => <<<'DOC'
/**
 * Migration 0004: Ensure users_chat has correct id column (legacy might have msg_id)
 *
 * Sequence: 0004
 * Target Tables: `users_chat`
 *
 * Architectural Role:
 * Defensive schema migration standardizing primary key column naming across legacy database
 * installs by converting legacy `msg_id` to standard `id` with auto-increment.
 *
 * Schema Modifications:
 * - Probes `users_chat` for existence of `id` and `msg_id` columns:
 *   - If `msg_id` exists, renames to `id` via `ALTER TABLE users_chat CHANGE msg_id id INT AUTO_INCREMENT PRIMARY KEY`.
 *   - If neither exists, adds `id` via `ALTER TABLE users_chat ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST`.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Fully idempotent with runtime column reflection probes (`SHOW COLUMNS`) and exception handling.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0005_rename_msg_id_to_id_while_preserving_auto_increment.php' => <<<'DOC'
/**
 * Migration 0005: Rename msg_id to id while preserving auto_increment (Historical No-Op)
 *
 * Sequence: 0005
 * Target Tables: None
 *
 * Architectural Role:
 * Historical migration sequence placeholder. The column rename logic originally scheduled
 * here was consolidated into migration 0004 for atomic legacy compatibility.
 *
 * Schema Modifications:
 * - None (intentional no-op closure to preserve migration sequence continuity).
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
    'app/Core/Migrations/0006_standardize_columns_and_add_missing_indices.php' => <<<'DOC'
/**
 * Migration 0006: Standardize columns and add missing indices
 *
 * Sequence: 0006
 * Target Tables: `users_chat`
 *
 * Architectural Role:
 * Enforces strict typing constraints and creates performance indices on chat messaging tables.
 *
 * Schema Modifications:
 * - Alters `users_chat`:
 *   - Modifies `sender_username` VARCHAR(255) NOT NULL
 *   - Modifies `reciever_username` VARCHAR(255) NOT NULL
 *   - Modifies `msg_status` ENUM('unread','read') DEFAULT 'unread'
 *   - Adds index `idx_sender` on (`sender_username`)
 *   - Adds index `idx_receiver` on (`reciever_username`)
 *   - Adds index `idx_msg_date` on (`msg_date`)
 *   - Adds index `idx_unread` on (`reciever_username`, `msg_status`)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * All individual DDL statements are wrapped in independent try/catch blocks for safe replayability.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0007_core_infrastructure_user_contacts.php' => <<<'DOC'
/**
 * Migration 0007: Core Infrastructure — User Contacts
 *
 * Sequence: 0007
 * Target Tables: `user_contacts`
 *
 * Architectural Role:
 * Creates user-to-company contact relationships table powering customer address books and salon client rosters.
 *
 * Schema Modifications:
 * - Table `user_contacts`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NOT NULL, INDEX
 *   - `company_id` INT NOT NULL, INDEX
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - UNIQUE KEY unique_user_company (user_id, company_id)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE user_contacts;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0008_core_infrastructure_company_reviews.php' => <<<'DOC'
/**
 * Migration 0008: Core Infrastructure — Company Reviews
 *
 * Sequence: 0008
 * Target Tables: `company_reviews`
 *
 * Architectural Role:
 * Implements tenant customer review and rating store supporting authenticated clients and verified guest feedback.
 *
 * Schema Modifications:
 * - Table `company_reviews`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX
 *   - `user_id` INT NULL, INDEX
 *   - `user_name` VARCHAR(255) NULL
 *   - `guest_name` VARCHAR(255) NULL
 *   - `rating` TINYINT NOT NULL DEFAULT 5
 *   - `comment` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE company_reviews;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0009_dynamically_add_missing_user_id_column_to_company_reviews_for_backwards_compatibility.php' => <<<'DOC'
/**
 * Migration 0009: Dynamically add missing user_id column to company_reviews for backwards compatibility
 *
 * Sequence: 0009
 * Target Tables: `company_reviews`, `php_sessions`, `action_logs`, `login_attempts`, `login_history`, `user_tokens`
 *
 * Architectural Role:
 * Crucial core migration adding session handler storage (`php_sessions`), security audit trails (`action_logs`),
 * brute-force throttling (`login_attempts`), compliance login history (`login_history`), and remember-me tokens (`user_tokens`).
 *
 * Schema Modifications:
 * - Alters `company_reviews`: adds `user_id` INT NULL AFTER `company_id`, index `idx_user_id`.
 * - Table `php_sessions`: `id` VARCHAR(128) PRIMARY KEY, `access` INT UNSIGNED (INDEX), `data` TEXT.
 * - Table `action_logs`: `id` INT PK AI, `user_id` (INDEX), `action` (INDEX), `details` JSON, `ip_address`, `user_agent`, `created_at`.
 * - Table `login_attempts`: `ip_address`, `username`, `attempts`, `last_attempt`, PRIMARY KEY (ip_address, username).
 * - Table `login_history`: `id` INT PK AI, `user_id` (INDEX), `username_attempt`, `role_attempt`, `status` (INDEX), `fail_reason`, `ip_address`, `user_agent`, `is_notified`, `created_at`.
 * - Table `user_tokens`: `id` INT PK AI, `user_id` (INDEX), `role`, `selector` (INDEX), `hashed_validator`, `expires`, `created_at`.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch wrapped column additions for complete idempotency.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0010_companies_and_campaigns.php' => <<<'DOC'
/**
 * Migration 0010: Companies and Campaigns
 *
 * Sequence: 0010
 * Target Tables: `company_notices`, `campaign_stats`, `campaign_definitions`
 *
 * Architectural Role:
 * Establishes company internal broadcast notices and promotional marketing campaign tracking infrastructure.
 *
 * Schema Modifications:
 * - Table `company_notices`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX
 *   - `author_id` INT NOT NULL, INDEX
 *   - `title` VARCHAR(255) NOT NULL
 *   - `content` TEXT NOT NULL
 *   - `type` VARCHAR(20) DEFAULT 'info'
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Table `campaign_stats`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `campaign_token` VARCHAR(255) NOT NULL, INDEX
 *   - `ip_address` VARCHAR(45), INDEX
 *   - `user_agent` TEXT
 *   - `metadata` JSON
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Table `campaign_definitions`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `token` VARCHAR(255) NOT NULL UNIQUE, INDEX
 *   - `name` VARCHAR(255)
 *   - `is_active` TINYINT DEFAULT 1, INDEX
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `expires_at` TIMESTAMP NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires dropping `company_notices`, `campaign_stats`, and `campaign_definitions`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0011_forum.php' => <<<'DOC'
/**
 * Migration 0011: Forum
 *
 * Sequence: 0011
 * Target Tables: `forum_categories`, `forum_topics`, `forum_posts`
 *
 * Architectural Role:
 * Implements public community forum schema, including discussion categories, user/guest topics, and threaded posts.
 *
 * Schema Modifications:
 * - Table `forum_categories`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `name` VARCHAR(255) NOT NULL
 *   - `description` TEXT NULL
 *   - `icon_class` VARCHAR(50) DEFAULT 'fas fa-folder-open'
 *   - `color` VARCHAR(7) DEFAULT '#3b82f6'
 *   - `order_num` INT DEFAULT 0
 * - Table `forum_topics`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `category_id` INT NOT NULL, INDEX
 *   - `user_id` INT NULL, INDEX
 *   - `guest_name` VARCHAR(100) NULL
 *   - `title` VARCHAR(255) NOT NULL
 *   - `views` INT DEFAULT 0
 *   - `is_pinned` TINYINT(1) DEFAULT 0
 *   - `is_locked` TINYINT(1) DEFAULT 0
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `forum_posts`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `topic_id` INT NOT NULL, INDEX
 *   - `user_id` INT NULL, INDEX
 *   - `guest_name` VARCHAR(100) NULL
 *   - `content` TEXT NOT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires dropping `forum_posts`, `forum_topics`, and `forum_categories`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0012_seed_forum_categories.php' => <<<'DOC'
/**
 * Migration 0012: Seed Forum Categories
 *
 * Sequence: 0012
 * Target Tables: `forum_categories`
 *
 * Architectural Role:
 * Seeds baseline default forum categories ('Všeobecná diskusia', 'Otázky a Odpovede', 'Recenzie a Skúsenosti', 'Novinky a Zľavy')
 * into `forum_categories` if the table is unpopulated.
 *
 * Schema Modifications:
 * - Checks `SELECT COUNT(*) FROM forum_categories`; if 0, inserts 4 standard platform categories with FontAwesome icons.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Guarded by count check (`$res == 0`) ensuring idempotency. Rollback requires `DELETE FROM forum_categories;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0013_company_profile_table.php' => <<<'DOC'
/**
 * Migration 0013: Company Profile Table
 *
 * Sequence: 0013
 * Target Tables: `company_profile`, `company_gallery`
 *
 * Architectural Role:
 * Creates rich tenant storefront profile customization fields, hero sections, about text blocks, social media handles,
 * theme layout selector, and photo gallery storage.
 *
 * Schema Modifications:
 * - Table `company_profile`:
 *   - `company_id` INT PRIMARY KEY, FK to `companies(id)` ON DELETE CASCADE
 *   - Hero sections: `hero_title`, `hero_badge`, `hero_description`, `hero_rating`, `hero_reviews_count`
 *   - About narrative blocks: `about_title`, `about_subtitle`, `about_label`, `about_text` 1-4, `about_highlight`, `about_logo`, `about_image_primary`, `about_image_secondary`
 *   - Contact information: `contact_phone`, `contact_email`, `contact_address`, `contact_hours`
 *   - Social media links: `social_instagram`, `social_facebook`, `social_tiktok`, `social_web`
 *   - Styling & Theme: `banner_image`, `theme_layout` DEFAULT 'theme_compact.php'
 *   - Service detail configuration: `sd_hero_title`, `sd_hero_subtitle`, `sd_show_related`, `sd_show_reviews`, `sd_show_addons`, `sd_show_showcase`
 * - Table `company_gallery`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `image_path` VARCHAR(255) NOT NULL
 *   - `title` VARCHAR(255) NULL
 *   - `order_num` INT DEFAULT 0
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` with foreign keys. Rollback requires `DROP TABLE company_gallery; DROP TABLE company_profile;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0014_gallery_categories.php' => <<<'DOC'
/**
 * Migration 0014: Gallery Categories
 *
 * Sequence: 0014
 * Target Tables: `gallery_categories`, `company_gallery`
 *
 * Architectural Role:
 * Adds gallery photo album categorization for salons to organize portfolio images by service category.
 *
 * Schema Modifications:
 * - Table `gallery_categories`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `name` VARCHAR(255) NOT NULL
 *   - `order_num` INT DEFAULT 0
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - UNIQUE KEY unique_gallery_cat (company_id, name)
 * - Alters `company_gallery`:
 *   - Adds `category_id` INT NULL AFTER `title`
 *   - Adds index `idx_gallery_category` on (`category_id`)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch protected ALTER TABLE statements. Rollback requires `DROP TABLE gallery_categories;` and dropping column `category_id`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0015_billing_updates_for_companies_using_try_catch_for_individual_alters_as_they_might_fail_if_column_exists.php' => <<<'DOC'
/**
 * Migration 0015: Billing Updates for Companies
 *
 * Sequence: 0015
 * Target Tables: `companies`
 *
 * Architectural Role:
 * Extends `companies` table with Stripe billing integration columns, subscription plan tiers, trial expiry dates,
 * corporate registration details (ICO, legal address), and onboarding wizard completion flags.
 *
 * Schema Modifications:
 * - Alters `companies` (try/catch protected):
 *   - Adds `stripe_customer_id` VARCHAR(255) NULL AFTER `subscription_status`
 *   - Adds `stripe_subscription_id` VARCHAR(255) NULL AFTER `stripe_customer_id`
 *   - Adds `billing_plan` VARCHAR(100) NULL AFTER `stripe_subscription_id`
 *   - Adds `trial_ends_at` DATETIME NULL AFTER `billing_plan`
 *   - Adds `street` VARCHAR(255) NULL, `city` VARCHAR(100) NULL, `zip` VARCHAR(20) NULL, `ico` VARCHAR(50) NULL
 *   - Adds `onboarding_completed` TINYINT(1) DEFAULT 0
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Each ALTER TABLE statement is wrapped in an independent try/catch block for safe re-execution. Rollback requires dropping added columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0016_v16_8_3_pending_deletion.php' => <<<'DOC'
/**
 * Migration 0016: v16:8-3 Pending Deletion & Legal Holds
 *
 * Sequence: 0016
 * Target Tables: `companies`, `users`, `legal_holds`
 *
 * Architectural Role:
 * Implements GDPR right-to-erasure lifecycle states (pending deletion, termination grace period) and statutory legal hold overrides.
 *
 * Schema Modifications:
 * - Alters `companies` (try/catch protected):
 *   - Adds `account_status` VARCHAR(50) DEFAULT 'active'
 *   - Adds `deletion_requested_at` DATETIME NULL
 *   - Adds `termination_at` DATETIME NULL
 * - Alters `users` (try/catch protected):
 *   - Adds `account_status` VARCHAR(50) DEFAULT 'active'
 *   - Adds `deletion_requested_at` DATETIME NULL
 *   - Adds `termination_at` DATETIME NULL
 * - Table `legal_holds`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `record_type` VARCHAR(100) NOT NULL
 *   - `record_id` INT NOT NULL
 *   - `reason` TEXT NULL
 *   - `hold_created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `hold_until` DATETIME NULL
 *   - `resolved_at` DATETIME NULL
 *   - INDEX idx_record (record_type, record_id)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch alters. Rollback requires `DROP TABLE legal_holds;` and dropping lifecycle columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0017_profile_table_upgrades.php' => <<<'DOC'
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
DOC
,
    'app/Core/Migrations/0018_employee_table_upgrades.php' => <<<'DOC'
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
DOC
,
    'app/Core/Migrations/0019_performance_indices_constraints.php' => <<<'DOC'
/**
 * Migration 0019: Performance Indices & Constraints
 *
 * Sequence: 0019
 * Target Tables: `opening_hours`, `categories`, `services`, `employees`, `appointments`, `orders`, `company_events`
 *
 * Architectural Role:
 * Comprehensive database optimization establishing unique constraints against duplicates, adding query indices for calendar
 * and appointment lookup, and creating the promotional events table.
 *
 * Schema Modifications:
 * - Alters `opening_hours`: adds `break_start` TIME NULL, `break_end` TIME NULL, UNIQUE INDEX `unique_day_per_company` (company_id, day_of_week).
 * - Alters `categories`: adds UNIQUE INDEX `unique_category_per_company` (company_id, name).
 * - Alters `services`: adds `max_capacity` INT DEFAULT 1, INDEX `idx_service_name` (name).
 * - Alters `employees`: adds INDEX `idx_employee_name` (lastname, firstname).
 * - Alters `appointments`: adds INDEX `idx_apt_time` (start_time, end_time).
 * - Alters `orders`: adds INDEX `idx_order_status` (status).
 * - Table `company_events`: `id` INT PK AI, `company_id` (INDEX, FK to `companies(id)` ON DELETE CASCADE), `title`, `description`, `image_path`, `start_date`, `end_date`, `allow_reservations`, `max_capacity`, `is_active` (INDEX), `created_at`.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch guarded alters. Rollback requires `DROP TABLE company_events;` and dropping added indices.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0020_schema_upgrades_for_events_compatible_way.php' => <<<'DOC'
/**
 * Migration 0020: Schema Upgrades for Events (Compatible way)
 *
 * Sequence: 0020
 * Target Tables: `company_events`, `event_reservations`
 *
 * Architectural Role:
 * Establishes customer event reservation booking schema and ensures capacity constraint columns on event records.
 *
 * Schema Modifications:
 * - Alters `company_events`: probes and adds `allow_reservations` TINYINT DEFAULT 0 and `max_capacity` INT DEFAULT 0.
 * - Table `event_reservations`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `event_id` INT NOT NULL, INDEX, FK to `company_events(id)` ON DELETE CASCADE
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `customer_name` VARCHAR(255) NOT NULL
 *   - `customer_email` VARCHAR(255) NOT NULL
 *   - `customer_phone` VARCHAR(50) NULL
 *   - `status` VARCHAR(20) DEFAULT 'confirmed'
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses column existence reflection probes and `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE event_reservations;`.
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

echo "Batch 2 successfully applied with nowdoc.\n";
