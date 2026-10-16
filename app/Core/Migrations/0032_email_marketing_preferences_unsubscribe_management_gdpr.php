<?php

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

// Migration 0032: Email marketing preferences & unsubscribe management (GDPR)
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS email_preferences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            company_id INT NULL COMMENT 'NULL = global, specific = per-company',
            pref_reminders TINYINT DEFAULT 1,
            pref_followups TINYINT DEFAULT 1,
            pref_winback TINYINT DEFAULT 1,
            pref_birthday TINYINT DEFAULT 1,
            pref_marketing TINYINT DEFAULT 1,
            unsubscribed_all TINYINT DEFAULT 0,
            unsubscribe_token VARCHAR(64) NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_email_company (email, company_id),
            INDEX (email),
            INDEX (unsubscribe_token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
