<?php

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

// Migration 0039: ─── Multi-Device Session Tracking ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS user_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            session_id VARCHAR(128) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT NULL,
            device_type VARCHAR(20) DEFAULT 'desktop',
            browser VARCHAR(100) NULL,
            os VARCHAR(100) NULL,
            last_active DATETIME NULL,
            is_notified TINYINT(1) DEFAULT 0,
            created_at DATETIME NULL,
            INDEX idx_us_user (user_id),
            INDEX idx_us_session (session_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS user_devices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            device_token VARCHAR(128) NOT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_device_token (device_token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS login_challenges (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(128) NOT NULL,
            code VARCHAR(10) NOT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            status VARCHAR(20) DEFAULT 'pending',
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_token (token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
