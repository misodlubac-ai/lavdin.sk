<?php

/**
 * Migration 0019: Performance Indices & Constraints
 *
 * Sequence: 0019
 * Target Tables: `opening_hours`, `categories`, `services`, `employees`, `appointments`, `orders`, `company_events`
 *
 * Architectural Role:
 * Comprehensive database optimization establishing unique constraints against duplicates, adding query indices for calendar
 * and appointment lookup, and creating the promotional events table.
 *
 * Schema Modifications:
 * - Alters `opening_hours`: adds `break_start` TIME NULL, `break_end` TIME NULL, UNIQUE INDEX `unique_day_per_company` (company_id, day_of_week).
 * - Alters `categories`: adds UNIQUE INDEX `unique_category_per_company` (company_id, name).
 * - Alters `services`: adds `max_capacity` INT DEFAULT 1, INDEX `idx_service_name` (name).
 * - Alters `employees`: adds INDEX `idx_employee_name` (lastname, firstname).
 * - Alters `appointments`: adds INDEX `idx_apt_time` (start_time, end_time).
 * - Alters `orders`: adds INDEX `idx_order_status` (status).
 * - Table `company_events`: `id` INT PK AI, `company_id` (INDEX, FK to `companies(id)` ON DELETE CASCADE), `title`, `description`, `image_path`, `start_date`, `end_date`, `allow_reservations`, `max_capacity`, `is_active` (INDEX), `created_at`.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch guarded alters. Rollback requires `DROP TABLE company_events;` and dropping added indices.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0019: Performance Indices & Constraints
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE opening_hours ADD COLUMN break_start TIME NULL AFTER close_time;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE opening_hours ADD COLUMN break_end TIME NULL AFTER break_start;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE opening_hours ADD UNIQUE INDEX unique_day_per_company (company_id, day_of_week);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE categories ADD UNIQUE INDEX unique_category_per_company (company_id, name);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE services ADD COLUMN max_capacity INT DEFAULT 1;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE services ADD INDEX idx_service_name (name);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE employees ADD INDEX idx_employee_name (lastname, firstname);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE appointments ADD INDEX idx_apt_time (start_time, end_time);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE orders ADD INDEX idx_order_status (status);");
    } catch (Throwable $e) {
    }

    $exec("CREATE TABLE IF NOT EXISTS company_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            image_path VARCHAR(255) NULL,
            start_date DATETIME NOT NULL,
            end_date DATETIME NOT NULL,
            allow_reservations TINYINT DEFAULT 0,
            max_capacity INT DEFAULT 0,
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (company_id), INDEX (is_active),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
