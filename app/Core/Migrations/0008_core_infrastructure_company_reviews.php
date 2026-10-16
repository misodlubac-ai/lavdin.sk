<?php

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

// Migration 0008: Core Infrastructure — Company Reviews
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS company_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            user_id INT NULL,
            user_name VARCHAR(255) NULL,
            guest_name VARCHAR(255) NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            comment TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (company_id),
            INDEX (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
