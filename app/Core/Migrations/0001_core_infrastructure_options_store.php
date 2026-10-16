<?php

/**
 * Migration 0001: Core Infrastructure — Options Store
 *
 * Sequence: 0001
 * Target Tables: `lavdin_options`
 *
 * Architectural Role:
 * Creates persistent key-value configuration table for system settings, feature flags,
 * and autoloadable runtime environment parameters.
 *
 * Schema Modifications:
 * - Table `lavdin_options`:
 *   - `option_name` VARCHAR(191) NOT NULL PRIMARY KEY
 *   - `option_value` LONGTEXT NULL
 *   - `autoload` VARCHAR(20) DEFAULT 'yes'
 *   - INDEX (autoload)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` for safe replayability. Rollback requires `DROP TABLE lavdin_options;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0001: Core Infrastructure — Options Store
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS lavdin_options (
            option_name VARCHAR(191) NOT NULL PRIMARY KEY,
            option_value LONGTEXT,
            autoload VARCHAR(20) DEFAULT 'yes',
            INDEX (autoload)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
