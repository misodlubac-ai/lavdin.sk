<?php

/**
 * Migration 0046: Loyalty Points System & Ecosystem Integrations
 *
 * Sequence: 0046
 * Target Tables: `loyalty_settings`, `user_loyalty_balances`, `loyalty_points_history`, `company_locations`, `employee_gcal_integrations`, `gcal_event_mappings`, `legal_acceptances`
 *
 * Architectural Role:
 * Multi-subsystem foundation establishing the customer loyalty rewards program, salon multi-branch locations, Google Calendar 2-way sync, and legal consent logging.
 *
 * Schema Modifications:
 * - Table `loyalty_settings`: `company_id` PK (FK to `companies(id)` ON DELETE CASCADE), `points_per_euro`, `min_points_to_redeem`, `discount_per_point`, `is_active`, `points_expiration_days`
 * - Table `user_loyalty_balances`: PRIMARY KEY (user_id, company_id), `balance`, FKs to users and companies
 * - Table `loyalty_points_history`: `id` INT PK AI, `user_id`, `company_id`, `order_id`, `points_changed`, `reason`, `created_at`, INDEX idx_user_company
 * - Table `company_locations`: `id` INT PK AI, `company_id` (INDEX), `name`, `address`, `city`, `zip`, `is_primary`, `created_at`, `updated_at`
 * - Table `employee_gcal_integrations`: `id` INT PK AI, `employee_id` (INDEX), `access_token`, `refresh_token`, `expires_at`, `calendar_id`, `sync_token`
 * - Table `gcal_event_mappings`: `id` INT PK AI, `reservation_id` (INDEX), `google_event_id` (INDEX), `employee_id`
 * - Table `legal_acceptances`: `id` INT PK AI, `user_id`, `company_id`, `order_id`, `document`, `version`, `context`, `ip_address`, `user_agent`, `accepted_at`
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch alters. Rollback requires dropping the 7 created tables.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0046: ─── Loyalty Points System ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS loyalty_settings (
            company_id INT PRIMARY KEY,
            points_per_euro DECIMAL(10,2) DEFAULT 1.00,
            min_points_to_redeem INT DEFAULT 100,
            discount_per_point DECIMAL(10,2) DEFAULT 0.01,
            is_active TINYINT DEFAULT 0,
            points_expiration_days INT NULL,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    try {
        $db->execute("ALTER TABLE loyalty_settings ADD COLUMN points_expiration_days INT NULL;");
    } catch (Throwable $e) {
    }

    $exec("CREATE TABLE IF NOT EXISTS user_loyalty_balances (
            user_id INT,
            company_id INT,
            balance INT DEFAULT 0,
            PRIMARY KEY (user_id, company_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS loyalty_points_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            company_id INT,
            order_id INT NULL,
            points_changed INT,
            reason VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_company (user_id, company_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS company_locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            address VARCHAR(255),
            city VARCHAR(255),
            zip VARCHAR(50),
            is_primary TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (company_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS employee_gcal_integrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            access_token TEXT NOT NULL,
            refresh_token TEXT NOT NULL,
            expires_at INT NOT NULL,
            calendar_id VARCHAR(255) NULL,
            sync_token VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_employee_id (employee_id),
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS gcal_event_mappings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            reservation_id INT NOT NULL,
            google_event_id VARCHAR(255) NOT NULL,
            employee_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_reservation_id (reservation_id),
            INDEX idx_google_event_id (google_event_id),
            FOREIGN KEY (reservation_id) REFERENCES appointments(id) ON DELETE CASCADE,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS legal_acceptances (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            company_id INT NULL,
            order_id INT NULL,
            document VARCHAR(50) NOT NULL,
            version VARCHAR(255) NOT NULL,
            context VARCHAR(100) NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            accepted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_doc (user_id, document),
            INDEX idx_company_doc (company_id, document),
            INDEX idx_order (order_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
