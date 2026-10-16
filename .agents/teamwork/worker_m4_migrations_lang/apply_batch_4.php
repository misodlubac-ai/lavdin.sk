<?php

$docs = [
    'app/Core/Migrations/0039_multi_device_session_tracking.php' => <<<'DOC'
/**
 * Migration 0039: Multi-Device Session Tracking
 *
 * Sequence: 0039
 * Target Tables: `user_sessions`, `user_devices`, `login_challenges`
 *
 * Architectural Role:
 * Establishes concurrent multi-device session tracking, persistent device authentication tokens,
 * and step-up login verification challenges for untrusted client logins.
 *
 * Schema Modifications:
 * - Table `user_sessions`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NOT NULL, INDEX idx_us_user
 *   - `session_id` VARCHAR(128) NOT NULL, INDEX idx_us_session
 *   - `ip_address` VARCHAR(45) NOT NULL, `user_agent` TEXT NULL
 *   - `device_type` VARCHAR(20) DEFAULT 'desktop', `browser` VARCHAR(100) NULL, `os` VARCHAR(100) NULL
 *   - `last_active` DATETIME NULL, `is_notified` TINYINT(1) DEFAULT 0, `created_at` DATETIME NULL
 * - Table `user_devices`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NOT NULL, INDEX idx_user_id
 *   - `device_token` VARCHAR(128) NOT NULL, INDEX idx_device_token
 *   - `ip_address` VARCHAR(45) NULL, `user_agent` TEXT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `last_used_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `login_challenges`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NOT NULL, INDEX idx_user_id
 *   - `token` VARCHAR(128) NOT NULL, INDEX idx_token
 *   - `code` VARCHAR(10) NOT NULL, `ip_address` VARCHAR(45) NULL, `user_agent` TEXT NULL
 *   - `status` VARCHAR(20) DEFAULT 'pending', `expires_at` DATETIME NOT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE login_challenges; DROP TABLE user_devices; DROP TABLE user_sessions;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0040_yellow_pages_pivot_authenticity_ranking.php' => <<<'DOC'
/**
 * Migration 0040: Yellow Pages Pivot: Authenticity & Ranking
 *
 * Sequence: 0040
 * Target Tables: `routine_questions`, `company_answers`, `companies`
 *
 * Architectural Role:
 * Implements the authenticity ranking algorithm for the business directory, storing interview questions,
 * tenant responses, and overall listing quality scores.
 *
 * Schema Modifications:
 * - Table `routine_questions`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `category` VARCHAR(255) NULL, INDEX idx_category
 *   - `question_text` TEXT NOT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Table `company_answers`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX idx_company_id, FK to `companies(id)` ON DELETE CASCADE
 *   - `question_id` INT NOT NULL, INDEX idx_question_id, FK to `routine_questions(id)` ON DELETE CASCADE
 *   - `answer_text` TEXT NOT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Alters `companies` (try/catch protected):
 *   - Adds `ranking_score` DECIMAL(5,2) DEFAULT 0.00
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch. Rollback requires `DROP TABLE company_answers; DROP TABLE routine_questions;` and dropping `ranking_score`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0041_product_sprava_produktov_v_pro_states.php' => <<<'DOC'
/**
 * Migration 0041: Product Lifecycle States in Pro Dashboard
 *
 * Sequence: 0041
 * Target Tables: `products`
 *
 * Architectural Role:
 * Introduces granular product catalog lifecycle statuses ('active', 'paused', 'concept') in the tenant inventory manager.
 *
 * Schema Modifications:
 * - Alters `products` (try/catch protected):
 *   - Adds `status` ENUM('active', 'paused', 'concept') DEFAULT 'active' AFTER `is_active`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch for safe replayability. Rollback requires dropping column `status`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0042_products_commerce.php' => <<<'DOC'
/**
 * Migration 0042: Products & Commerce
 *
 * Sequence: 0042
 * Target Tables: `products`, `product_orders`, `product_order_items`
 *
 * Architectural Role:
 * Core e-commerce schema enabling salon merchandise inventory, physical goods, digital assets, and shopping cart order processing.
 *
 * Schema Modifications:
 * - Table `products`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX idx_company_id, FK to `companies(id)` ON DELETE CASCADE
 *   - `name` VARCHAR(255) NOT NULL, `description` TEXT NULL, `price` DECIMAL(10,2) DEFAULT 0.00
 *   - `stock` INT DEFAULT -1, `product_type` ENUM('physical', 'digital') DEFAULT 'physical'
 *   - `file_url` VARCHAR(255) NULL, `image_path` VARCHAR(255) NULL, `is_active` TINYINT DEFAULT 1
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `product_orders`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX idx_company_id, FK to `companies(id)` ON DELETE CASCADE
 *   - `customer_name` VARCHAR(255) NOT NULL, `customer_email` VARCHAR(255) NULL, `customer_phone` VARCHAR(50) NULL
 *   - `total_price` DECIMAL(10,2) DEFAULT 0.00, `status` ENUM('pending', 'paid', 'shipped', 'completed', 'cancelled') DEFAULT 'pending'
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Table `product_order_items`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `order_id` INT NOT NULL, INDEX idx_order_id, FK to `product_orders(id)` ON DELETE CASCADE
 *   - `product_id` INT NOT NULL, INDEX idx_product_id, FK to `products(id)` ON DELETE CASCADE
 *   - `quantity` INT DEFAULT 1, `unit_price` DECIMAL(10,2) NOT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE product_order_items; DROP TABLE product_orders; DROP TABLE products;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0043_knowledges_courses_educational_content.php' => <<<'DOC'
/**
 * Migration 0043: Knowledges (Courses / Educational Content)
 *
 * Sequence: 0043
 * Target Tables: `knowledges`, `practice_lections`, `knowledge_enrollments`
 *
 * Architectural Role:
 * Establishes digital educational masterclasses, course curricula with multimedia lectures, and student course access enrollments.
 *
 * Schema Modifications:
 * - Table `knowledges`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX idx_company_id, FK to `companies(id)` ON DELETE CASCADE
 *   - `title` VARCHAR(255) NOT NULL, `description` TEXT NULL, `price` DECIMAL(10,2) DEFAULT 0.00
 *   - `cover_image` VARCHAR(255) NULL, `is_active` TINYINT DEFAULT 1
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `practice_lections`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `knowledge_id` INT NOT NULL, INDEX idx_knowledge_id, FK to `knowledges(id)` ON DELETE CASCADE
 *   - `title` VARCHAR(255) NOT NULL, `content_html` LONGTEXT NULL, `video_url` VARCHAR(500) NULL
 *   - `order_num` INT DEFAULT 0, `duration_minutes` INT DEFAULT 0
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `knowledge_enrollments`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `knowledge_id` INT NOT NULL, INDEX idx_knowledge_id, FK to `knowledges(id)` ON DELETE CASCADE
 *   - `customer_email` VARCHAR(255) NOT NULL, INDEX idx_customer_email
 *   - `access_granted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `status` ENUM('active', 'revoked') DEFAULT 'active'
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE knowledge_enrollments; DROP TABLE practice_lections; DROP TABLE knowledges;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0044_google_ads_integration.php' => <<<'DOC'
/**
 * Migration 0044: Google Ads Integration
 *
 * Sequence: 0044
 * Target Tables: `google_ads_accounts`, `google_ads_campaigns`, `google_ads_metrics`, `google_ads_conversions`
 *
 * Architectural Role:
 * Powers the Google Ads API synchronization layer, tracking ad accounts, campaign budgets, performance telemetry, and conversion events.
 *
 * Schema Modifications:
 * - Table `google_ads_accounts`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NULL UNIQUE, FK to `companies(id)` ON DELETE CASCADE
 *   - `google_customer_id` VARCHAR(50) NOT NULL, INDEX idx_google_customer_id
 *   - `currency_code` VARCHAR(10) DEFAULT 'EUR', `timezone` VARCHAR(50) DEFAULT 'Europe/Bratislava', `is_active` TINYINT DEFAULT 1
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `google_ads_campaigns`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NULL, INDEX idx_company_id, FK to `companies(id)` ON DELETE CASCADE
 *   - `account_id` INT NOT NULL, FK to `google_ads_accounts(id)` ON DELETE CASCADE
 *   - `campaign_id` VARCHAR(50) NOT NULL, INDEX idx_campaign_id
 *   - `name` VARCHAR(255) NOT NULL, `status` VARCHAR(50) DEFAULT 'ENABLED', `daily_budget_micros` BIGINT NOT NULL DEFAULT 5000000
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `google_ads_metrics`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `campaign_id` VARCHAR(50) NOT NULL, `date` DATE NOT NULL
 *   - `clicks` INT DEFAULT 0, `impressions` INT DEFAULT 0, `cost_micros` BIGINT DEFAULT 0, `conversions` DECIMAL(10,2) DEFAULT 0.00
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY unique_campaign_date (campaign_id, date)
 * - Table `google_ads_conversions`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY, `company_id` INT NOT NULL
 *   - `gclid` VARCHAR(255) NULL, `wbraid` VARCHAR(255) NULL, `gbraid` VARCHAR(255) NULL
 *   - `conversion_name` VARCHAR(100) NOT NULL, `conversion_time` DATETIME NOT NULL, `conversion_value` DECIMAL(10,2) DEFAULT 0.00
 *   - `currency_code` VARCHAR(10) DEFAULT 'EUR', `order_id` VARCHAR(100) NULL, `status` ENUM('pending', 'synced', 'failed') DEFAULT 'pending'
 *   - `error_message` TEXT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires dropping the 4 Google Ads tables.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0045_gift_cards_upgrades.php' => <<<'DOC'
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
DOC
,
    'app/Core/Migrations/0046_loyalty_points_system.php' => <<<'DOC'
/**
 * Migration 0046: Loyalty Points System & Ecosystem Integrations
 *
 * Sequence: 0046
 * Target Tables: `loyalty_settings`, `user_loyalty_balances`, `loyalty_points_history`, `company_locations`, `employee_gcal_integrations`, `gcal_event_mappings`, `legal_acceptances`
 *
 * Architectural Role:
 * Multi-subsystem foundation establishing the customer loyalty rewards program, salon multi-branch locations, Google Calendar 2-way sync, and legal consent logging.
 *
 * Schema Modifications:
 * - Table `loyalty_settings`: `company_id` PK (FK to `companies(id)` ON DELETE CASCADE), `points_per_euro`, `min_points_to_redeem`, `discount_per_point`, `is_active`, `points_expiration_days`
 * - Table `user_loyalty_balances`: PRIMARY KEY (user_id, company_id), `balance`, FKs to users and companies
 * - Table `loyalty_points_history`: `id` INT PK AI, `user_id`, `company_id`, `order_id`, `points_changed`, `reason`, `created_at`, INDEX idx_user_company
 * - Table `company_locations`: `id` INT PK AI, `company_id` (INDEX), `name`, `address`, `city`, `zip`, `is_primary`, `created_at`, `updated_at`
 * - Table `employee_gcal_integrations`: `id` INT PK AI, `employee_id` (INDEX), `access_token`, `refresh_token`, `expires_at`, `calendar_id`, `sync_token`
 * - Table `gcal_event_mappings`: `id` INT PK AI, `reservation_id` (INDEX), `google_event_id` (INDEX), `employee_id`
 * - Table `legal_acceptances`: `id` INT PK AI, `user_id`, `company_id`, `order_id`, `document`, `version`, `context`, `ip_address`, `user_agent`, `accepted_at`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch alters. Rollback requires dropping the 7 created tables.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0047_update_digital_products.php' => <<<'DOC'
/**
 * Migration 0047: UPDATE: Digital Products & Content Reporting
 *
 * Sequence: 0047
 * Target Tables: `products`, `reports`
 *
 * Architectural Role:
 * Extends product inventory with downloadable digital file URLs and establishes the user content moderation/reporting queue.
 *
 * Schema Modifications:
 * - Alters `products` (try/catch protected):
 *   - Adds `product_type` ENUM('physical', 'digital') DEFAULT 'physical' AFTER `stock`
 *   - Adds `file_url` VARCHAR(255) NULL AFTER `product_type`
 * - Table `reports`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `reporter_id` INT NOT NULL, INDEX idx_reporter
 *   - `content_type` VARCHAR(50) NOT NULL, `content_id` INT NOT NULL, INDEX idx_content (content_type, content_id)
 *   - `content_url` VARCHAR(255) NULL, `reason_category` VARCHAR(50) NOT NULL, `details` TEXT NULL
 *   - `status` ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending', INDEX idx_status
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch. Rollback requires `DROP TABLE reports;` and dropping added product columns.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0048_update_knowledge_progress.php' => <<<'DOC'
/**
 * Migration 0048: UPDATE: Knowledge Progress
 *
 * Sequence: 0048
 * Target Tables: `knowledge_progress`
 *
 * Architectural Role:
 * Tracks customer completion of individual online course lessons and practice lectures.
 *
 * Schema Modifications:
 * - Table `knowledge_progress`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `customer_email` VARCHAR(255) NOT NULL
 *   - `lection_id` INT NOT NULL, FK to `practice_lections(id)` ON DELETE CASCADE
 *   - `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - UNIQUE KEY uq_progress (customer_email, lection_id)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE knowledge_progress;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0049_registration_fields.php' => <<<'DOC'
/**
 * Migration 0049: Registration Fields Enhancement
 *
 * Sequence: 0049
 * Target Tables: `users`, `companies`, `company_profile`
 *
 * Architectural Role:
 * Expands onboarding and registration data capture with user contact phone, tenant marketing referral source, and custom business categories.
 *
 * Schema Modifications:
 * - Alters `users`: adds `phone` VARCHAR(50) NULL AFTER `email`
 * - Alters `companies`: adds `marketing_source` VARCHAR(100) NULL
 * - Alters `company_profile`: adds `other_category` VARCHAR(100) NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Protected by try/catch blocks on all ALTER statements. Rollback requires dropping the 3 added columns.
 *
 * @param \App\Core\Classes\Database $db   Active database instance
 * @param callable                   $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0050_cron_and_jobs.php' => <<<'DOC'
/**
 * Migration 0050: Cron & Background Jobs Infrastructure
 *
 * Sequence: 0050
 * Target Tables: `email_queue`, `jobs`, `cron_jobs`
 *
 * Architectural Role:
 * Core automation engine provisioning async job queues (`jobs`), cron automation schedule registry (`cron_jobs`),
 * and safety check persistence for `email_queue`.
 *
 * Schema Modifications:
 * - Table `email_queue`: `id` INT PK AI, `to_email`, `subject`, `body`, `is_html`, `attachments`, `status`, `attempts`, `last_attempt`, `created_at`
 * - Table `jobs`: `id` INT PK AI, `queue` VARCHAR(255), `payload` LONGTEXT, `status` VARCHAR(50) DEFAULT 'pending', `attempts` INT DEFAULT 0, `last_attempt` DATETIME NULL, `created_at` DATETIME
 * - Table `cron_jobs`: `id` INT PK AI, `name` VARCHAR(255) UNIQUE, `script_path` VARCHAR(500), `interval_minutes` INT DEFAULT 60, `next_run_at` DATETIME, `last_run_at` DATETIME NULL, `status` ENUM('active', 'inactive') DEFAULT 'active'
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE cron_jobs; DROP TABLE jobs;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0051_legal_compliance.php' => <<<'DOC'
/**
 * Migration 0051: Legal Compliance & DSA Reporting
 *
 * Sequence: 0051
 * Target Tables: `user_legal_acceptances`, `dsa_reports`
 *
 * Architectural Role:
 * Implements legal consent acceptance tracking and statutory Digital Services Act (DSA) notice-and-action reporting.
 *
 * Schema Modifications:
 * - Table `user_legal_acceptances`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `user_id` INT NULL, `company_id` INT NULL
 *   - `document` VARCHAR(100) NOT NULL, `version_hash` VARCHAR(255) NOT NULL, `context` VARCHAR(100) NOT NULL
 *   - `accepted_at` DATETIME NOT NULL, `ip_address` VARCHAR(45) NULL, `user_agent` VARCHAR(255) NULL
 * - Table `dsa_reports`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `target_type` VARCHAR(100) NOT NULL, `target_id` INT NOT NULL
 *   - `reporter_user_id` INT NULL, `reporter_name` VARCHAR(255) NULL, `reporter_email` VARCHAR(255) NULL
 *   - `reason_category` VARCHAR(100) NOT NULL, `details` TEXT NOT NULL
 *   - `status` VARCHAR(50) DEFAULT 'received', `created_at` DATETIME NOT NULL
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE dsa_reports; DROP TABLE user_legal_acceptances;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0052_phase_4_2_customer_booking_features.php' => <<<'DOC'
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
DOC
,
    'app/Core/Migrations/0053_tenant_page_views.php' => <<<'DOC'
/**
 * Migration 0053: Tenant Page Views
 *
 * Sequence: 0053
 * Target Tables: `tenant_page_views`
 *
 * Architectural Role:
 * High-performance counter recording tenant storefront impressions and calendar booking slot interactions for landlord analytics.
 *
 * Schema Modifications:
 * - Table `tenant_page_views`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX (company_id)
 *   - `type` ENUM('view', 'slot') NOT NULL, INDEX (type)
 *   - `session_id` VARCHAR(64) NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE tenant_page_views;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0054_phase_b_compliance_and_seo.php' => <<<'DOC'
/**
 * Migration 0054: Phase B Compliance and SEO
 *
 * Sequence: 0054
 * Target Tables: `user_legal_acceptances`, `dsa_reports`
 *
 * Architectural Role:
 * Enhances legal consent auditing with order associations, explicit confirmation modes, performance lookup indices, and DSA target URLs.
 *
 * Schema Modifications:
 * - Alters `user_legal_acceptances` (try/catch protected):
 *   - Adds `order_id` INT NULL AFTER `company_id`
 *   - Adds `confirmation_mode` VARCHAR(50) NULL AFTER `context`
 *   - Adds index `idx_ula_lookup` on (`user_id`, `document`, `version_hash`)
 *   - Adds index `idx_ula_order` on (`order_id`)
 * - Alters `dsa_reports` (try/catch protected):
 *   - Adds `target_url` TEXT NULL AFTER `target_id`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch protected alters. Rollback requires dropping added columns and indices.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */
DOC
,
    'app/Core/Migrations/0055_add_user_agent_to_login_challenges.php' => <<<'DOC'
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
DOC
];

foreach ($docs as $filePath => $docblock) {
    $content = file_get_contents($filePath);
    // Find where the original non-doc content begins
    // Notice: if declare(strict_types=1); is present, it must be captured as part of $body!
    if (preg_match('/(declare\(strict_types=1\);|\/\/\s*Migration.*|return\s+function.*)/s', $content, $m, PREG_OFFSET_CAPTURE)) {
        $body = substr($content, $m[0][1]);
        $newContent = "<?php\n\n" . $docblock . "\n\n" . $body;
        file_put_contents($filePath, $newContent);
        echo "Updated $filePath\n";
    } else {
        echo "Error: could not find body in $filePath\n";
        exit(1);
    }
}

echo "Batch 4 successfully applied with nowdoc.\n";
