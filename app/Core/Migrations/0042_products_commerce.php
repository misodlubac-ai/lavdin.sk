<?php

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

// Migration 0042: ─── Products & Commerce ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) DEFAULT 0.00,
            stock INT DEFAULT -1,
            product_type ENUM('physical', 'digital') DEFAULT 'physical',
            file_url VARCHAR(255) NULL,
            image_path VARCHAR(255) NULL,
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_company_id (company_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS product_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            customer_name VARCHAR(255) NOT NULL,
            customer_email VARCHAR(255) NULL,
            customer_phone VARCHAR(50) NULL,
            total_price DECIMAL(10,2) DEFAULT 0.00,
            status ENUM('pending', 'paid', 'shipped', 'completed', 'cancelled') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_company_id (company_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS product_order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT DEFAULT 1,
            unit_price DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_order_id (order_id),
            INDEX idx_product_id (product_id),
            FOREIGN KEY (order_id) REFERENCES product_orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
