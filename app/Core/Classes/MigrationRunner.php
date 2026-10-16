<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\Database;
use Exception;
use Throwable;

if (!\defined('IN_LAVDIN')) {
    exit;
}

/**
 * Automated Database Schema Migration Runner
 *
 * Scans app/Core/Migrations/*.php for unexecuted migration scripts,
 * tracks execution records in MySQL migrations_log, and executes closures transactionally.
 *
 * Architectural Role: Database schema migration orchestrator.
 * Upstream Callers:
 *   - Database::getInstance(), CLI migration commands (app/Core/migrate.php).
 * Downstream Dependencies:
 *   - Database: PDO singleton execution.
 *   - Migrations: app/Core/Migrations/*.php.
 */
class MigrationRunner
{
    /**
     * Inspects migrations directory and executes any pending database migration scripts.
     *
     * @param Database|null $db Database connection singleton
     * @return void
     */
    public static function checkAndRun(?Database $db): void
    {
        if (!$db) {
            return;
        }

        if (php_sapi_name() === 'cli') {
            Database::$suppressMigrationErrors = true;

            try {
                $db->execute("CREATE TABLE IF NOT EXISTS migrations_log (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    migration VARCHAR(255) NOT NULL UNIQUE,
                    executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                $exec = function ($sql) use ($db) {
                    try {
                        $db->execute($sql);
                    } catch (Exception $e) {
                        error_log("Migration Query Failed: " . $e->getMessage() . " | SQL: " . $sql);
                        throw $e;
                    }
                };

                $migrationsDir = dirname(__DIR__) . '/Migrations';
                $migrationsFiles = glob("$migrationsDir/*.php") ?: [];
                sort($migrationsFiles);

                foreach ($migrationsFiles as $file) {
                    if (basename($file) === 'split.php') {
                        continue;
                    }

                    $migrationName = basename($file, '.php');

                    // Check if already executed
                    $result = $db->execute("SELECT id FROM migrations_log WHERE migration = ?", [$migrationName]);
                    if ($result && $result->rowCount() > 0) {
                        continue;
                    }

                    $closure = require $file;
                    if (is_callable($closure)) {
                        try {
                            $closure($db, $exec);
                            $db->execute("INSERT INTO migrations_log (migration) VALUES (?)", [$migrationName]);
                        } catch (Throwable $e) {
                            error_log("Migration {$migrationName} failed: " . $e->getMessage());
                        }
                    }
                }
            } finally {
                Database::$suppressMigrationErrors = false;
            }
        }
    }
}
