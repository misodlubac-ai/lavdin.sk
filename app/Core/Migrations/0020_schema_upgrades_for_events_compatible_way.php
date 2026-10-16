<?php

/**
 * Migration 0020: Schema Upgrades for Events (Compatible way)
 *
 * Sequence: 0020
 * Target Tables: `company_events`, `event_reservations`
 *
 * Architectural Role:
 * Establishes customer event reservation booking schema and ensures capacity constraint columns on event records.
 *
 * Schema Modifications:
 * - Alters `company_events`: probes and adds `allow_reservations` TINYINT DEFAULT 0 and `max_capacity` INT DEFAULT 0.
 * - Table `event_reservations`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `event_id` INT NOT NULL, INDEX, FK to `company_events(id)` ON DELETE CASCADE
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `customer_name` VARCHAR(255) NOT NULL
 *   - `customer_email` VARCHAR(255) NOT NULL
 *   - `customer_phone` VARCHAR(50) NULL
 *   - `status` VARCHAR(20) DEFAULT 'confirmed'
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses column existence reflection probes and `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE event_reservations;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0020: Schema Upgrades for Events (Compatible way)
return function (\Database $db, callable $exec): void {
    $columns = $db->execute("SHOW COLUMNS FROM company_events LIKE 'allow_reservations'");
    if ($columns && $columns->rowCount() == 0) {
        $exec("ALTER TABLE company_events ADD COLUMN allow_reservations TINYINT DEFAULT 0 AFTER end_date");
    }
    $columns = $db->execute("SHOW COLUMNS FROM company_events LIKE 'max_capacity'");
    if ($columns && $columns->rowCount() == 0) {
        $exec("ALTER TABLE company_events ADD COLUMN max_capacity INT DEFAULT 0 AFTER allow_reservations");
    }

    $exec("CREATE TABLE IF NOT EXISTS event_reservations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_id INT NOT NULL,
            company_id INT NOT NULL,
            customer_name VARCHAR(255) NOT NULL,
            customer_email VARCHAR(255) NOT NULL,
            customer_phone VARCHAR(50) NULL,
            status VARCHAR(20) DEFAULT 'confirmed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (event_id), INDEX (company_id),
            FOREIGN KEY (event_id) REFERENCES company_events(id) ON DELETE CASCADE,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");


};
