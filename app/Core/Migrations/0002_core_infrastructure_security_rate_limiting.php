<?php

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

// Migration 0002: Core Infrastructure — Security & Rate Limiting
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS traffic_filter_rules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            reason VARCHAR(255) NULL,
            expires_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (ip_address),
            INDEX (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS rate_limits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            endpoint VARCHAR(255) NOT NULL,
            hits INT DEFAULT 1,
            last_hit DATETIME NOT NULL,
            locked_until DATETIME NULL,
            UNIQUE KEY unique_ip_endpoint (ip_address, endpoint),
            INDEX (ip_address),
            INDEX (endpoint),
            INDEX (locked_until)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
