<?php

declare(strict_types=1);

/**
 * CLI Migration Runner Script
 *
 * Standalone command-line utility for executing database schema migrations.
 * Verifies that execution is restricted to the PHP CLI SAPI (exiting with 403 Forbidden
 * if accessed via web HTTP), boots the application environment via `init.php`,
 * and invokes `App\Core\Classes\MigrationRunner::checkAndRun()`.
 *
 * Architectural Role: CLI Infrastructure Script
 * Upstream Callers:
 *   - Platform administrators / deployment pipelines via shell (`php app/Core/migrate.php`).
 * Downstream Dependencies:
 *   - `app/Core/init.php`: Bootstrap kernel.
 *   - `App\Core\Classes\Database`: PDO connection.
 *   - `App\Core\Classes\MigrationRunner`: Migration execution engine.
 *   - `app/Core/Migrations/*.php`: SQL migration schema definitions.
 */
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Tajomná komnata sa otvorí len tým, čo ovládajú hadiu reč !');
}

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

require_once __DIR__ . '/app/Core/init.php';

use App\Core\Classes\Database;
use App\Core\Classes\MigrationRunner;

echo "==> Serverus tabulkus migrus aktivus\n";
try {
    $db = Database::getInstance();
    MigrationRunner::checkAndRun($db);
    echo "==> Migrations complete.\n";
} catch (\Throwable $e) {
    echo "==> Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
