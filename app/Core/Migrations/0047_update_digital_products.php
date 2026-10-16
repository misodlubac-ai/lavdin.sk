<?php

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

// Migration 0047: UPDATE: Digital Products
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE products ADD COLUMN product_type ENUM('physical', 'digital') DEFAULT 'physical' AFTER stock;");
        $db->execute("ALTER TABLE products ADD COLUMN file_url VARCHAR(255) NULL AFTER product_type;");
    } catch (Throwable $e) {
    }

    $exec("CREATE TABLE IF NOT EXISTS reports (
                id INT AUTO_INCREMENT PRIMARY KEY,
                reporter_id INT NOT NULL,
                content_type VARCHAR(50) NOT NULL,
                content_id INT NOT NULL,
                content_url VARCHAR(255) NULL,
                reason_category VARCHAR(50) NOT NULL,
                details TEXT NULL,
                status ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_reporter (reporter_id),
                INDEX idx_content (content_type, content_id),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
