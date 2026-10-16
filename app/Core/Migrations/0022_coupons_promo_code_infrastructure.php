<?php

/**
 * Migration 0022: Coupons & Promo Code Infrastructure
 *
 * Sequence: 0022
 * Target Tables: `company_coupons`, `orders`
 *
 * Architectural Role:
 * Establishes tenant promotional discounts and coupon validation infrastructure integrated with checkout and order billing.
 *
 * Schema Modifications:
 * - Table `company_coupons`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `code` VARCHAR(50) NOT NULL
 *   - `discount_type` ENUM('percent', 'fixed') DEFAULT 'percent'
 *   - `discount_value` DECIMAL(10,2) NOT NULL
 *   - `starts_at` DATETIME NULL, `expires_at` DATETIME NULL
 *   - `max_uses` INT DEFAULT 0, `uses_count` INT DEFAULT 0, `is_active` TINYINT DEFAULT 1
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - UNIQUE KEY unique_code_per_company (company_id, code)
 * - Alters `orders` (try/catch protected):
 *   - Adds `coupon_code` VARCHAR(50) NULL AFTER `note`
 *   - Adds `discount_amount` DECIMAL(10,2) DEFAULT 0.00 AFTER `coupon_code`
 *   - Adds `final_price` DECIMAL(10,2) DEFAULT 0.00 AFTER `discount_amount`
 * - Seeds default 'VITAJ10' promo code for existing companies if unseeded.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch. Rollback requires `DROP TABLE company_coupons;` and dropping added columns in `orders`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0022: ─── Coupons & Promo Code Infrastructure ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS company_coupons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            code VARCHAR(50) NOT NULL,
            discount_type ENUM('percent', 'fixed') DEFAULT 'percent',
            discount_value DECIMAL(10,2) NOT NULL,
            starts_at DATETIME NULL,
            expires_at DATETIME NULL,
            max_uses INT DEFAULT 0,
            uses_count INT DEFAULT 0,
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_code_per_company (company_id, code),
            INDEX (company_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    try {
        $db->execute("ALTER TABLE orders ADD COLUMN coupon_code VARCHAR(50) NULL AFTER note;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER coupon_code;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE orders ADD COLUMN final_price DECIMAL(10,2) DEFAULT 0.00 AFTER discount_amount;");
    } catch (Throwable $e) {
    }

    $res_coupon = $db->execute("SELECT COUNT(*) as cnt FROM company_coupons");
    if ($res_coupon && $res_coupon->fetch(PDO::FETCH_ASSOC)['cnt'] == 0) {
        $companies = $db->execute("SELECT id FROM companies LIMIT 10");
        if ($companies) {
            while ($c = $companies->fetch(PDO::FETCH_ASSOC)) {
                $cid = (int) $c['id'];
                $db->execute("INSERT INTO company_coupons (company_id, code, discount_type, discount_value, max_uses, uses_count, is_active) VALUES 
                        ($cid, 'LAVDIN10', 'percent', 10.00, 100, 0, 1),
                        ($cid, 'WELCOME5', 'fixed', 5.00, 50, 0, 1)");
            }
        }
    }
};
