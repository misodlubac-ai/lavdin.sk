<?php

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

// Migration 0014: Gallery Categories
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS gallery_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            order_num INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (company_id),
            UNIQUE KEY unique_gallery_cat (company_id, name),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    try {
        $db->execute("ALTER TABLE company_gallery ADD COLUMN category_id INT NULL AFTER title;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE company_gallery ADD INDEX idx_gallery_category (category_id);");
    } catch (Throwable $e) {
    }

};
