<?php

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

// Migration 0009: Dynamically add missing user_id column to company_reviews for backwards compatibility
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE company_reviews ADD COLUMN user_id INT NULL AFTER company_id;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_reviews ADD INDEX idx_user_id (user_id);");
    } catch (Throwable $e) {
    }

    $exec("CREATE TABLE IF NOT EXISTS php_sessions (
            id VARCHAR(128) NOT NULL PRIMARY KEY,
            access INT(10) UNSIGNED NOT NULL,
            data TEXT NOT NULL,
            INDEX (access)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS action_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            action VARCHAR(255) NOT NULL,
            details JSON NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (user_id), INDEX (action)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS login_attempts (
            ip_address VARCHAR(45) NOT NULL,
            username VARCHAR(255) NOT NULL,
            attempts INT DEFAULT 1,
            last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (ip_address, username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS login_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            username_attempt VARCHAR(255),
            role_attempt VARCHAR(50),
            status ENUM('success', 'failed') NOT NULL,
            fail_reason VARCHAR(255),
            ip_address VARCHAR(45),
            user_agent TEXT,
            is_notified TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (user_id), INDEX (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS user_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            role VARCHAR(50) NOT NULL,
            selector VARCHAR(255) NOT NULL,
            hashed_validator VARCHAR(255) NOT NULL,
            expires DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (selector), INDEX (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
