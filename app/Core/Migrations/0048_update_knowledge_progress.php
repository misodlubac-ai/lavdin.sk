<?php

/**
 * Migration 0048: UPDATE: Knowledge Progress
 *
 * Sequence: 0048
 * Target Tables: `knowledge_progress`
 *
 * Architectural Role:
 * Tracks customer completion of individual online course lessons and practice lectures.
 *
 * Schema Modifications:
 * - Table `knowledge_progress`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `customer_email` VARCHAR(255) NOT NULL
 *   - `lection_id` INT NOT NULL, FK to `practice_lections(id)` ON DELETE CASCADE
 *   - `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - UNIQUE KEY uq_progress (customer_email, lection_id)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE knowledge_progress;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0048: UPDATE: Knowledge Progress
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS knowledge_progress (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_email VARCHAR(255) NOT NULL,
            lection_id INT NOT NULL,
            completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_progress (customer_email, lection_id),
            FOREIGN KEY (lection_id) REFERENCES practice_lections(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
};
