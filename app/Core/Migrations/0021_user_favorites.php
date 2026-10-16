<?php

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

// Migration 0021: User Favorites
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS user_favorites (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            company_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_favorite (user_id, company_id),
            INDEX (user_id),
            INDEX (company_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
