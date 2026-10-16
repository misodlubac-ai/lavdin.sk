<?php

/**
 * LAVDIN - Primary Application Kernel Bootstrap (init.php)
 *
 * Master initialization sequence orchestrating the boot pipeline for both web requests
 * (invoked via `public/index.php`) and background CLI automation scripts (`app/Cron/*`):
 *
 * 1. Perimeter Guards & Timing: Declares `IN_LAVDIN` execution constant, captures `APP_START`
 *    microtime benchmark, and opens output buffering.
 * 2. Reverse Proxy IP Restoration: Loads `Helpers/cloudflare.php` to securely reconstruct
 *    `$_SERVER['REMOTE_ADDR']` using trusted Cloudflare IP ranges.
 * 3. Configuration & Environment: Loads and boots `Config` (`.env` parser, error reporting,
 *    and system-wide constants).
 * 4. Dependency Autoloading & Aliasing: Loads Composer autoloader and registers class aliases
 *    (`aliases.php`) for global compatibility.
 * 5. Procedural Helper Suite: Iterates and requires all procedural helper libraries in `Helpers/*.php`.
 * 6. Application Kernel Boot: Executes `App::boot()` (host validation, traffic filtering,
 *    DI container initialization, rate limiting, session binding, and gatekeepers).
 * 7. Garbage Collection: Performs cycle cleanup.
 *
 * Architectural Role: Kernel Bootstrap Entry Point
 * Upstream Callers:
 *   - Web Entry: `public/index.php`
 *   - Background CLI: `app/Cron/*.php`, `cron_worker.php`, `app/Core/migrate.php`
 * Downstream Dependencies:
 *   - `app/Core/Helpers/cloudflare.php`
 *   - `app/Core/Config.php`
 *   - `vendor/autoload.php`
 *   - `app/Core/aliases.php`
 *   - `app/Core/Helpers/*.php`
 *   - `App\Core\Bootstrap\App`
 */

declare(strict_types=1);

use App\Core\Bootstrap\App;

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', value: true);
    define('APP_START', microtime(true));
    if (ob_get_level() === 0) {
        ob_start();
    }
}

// ─── 0. Restore Real Client IP (Cloudflare/Proxies) ──────────
require_once __DIR__ . '/Helpers/cloudflare.php';

// ─── 1. Config ──────────────────────────────────────────────
if (!file_exists(__DIR__ . '/Config.php')) {
    throw new RuntimeException('Configuration file is missing. Please contact support.');
}
require_once __DIR__ . '/Config.php';
\Config::boot();

// ─── 2. Composer Autoloader ─────────────────────────────
$autoloadPath = file_exists(dirname(__DIR__, 2) . '/vendor/autoload.php')
    ? dirname(__DIR__, 2) . '/vendor/autoload.php'
    : dirname(__DIR__, 3) . '/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    throw new RuntimeException('Composer autoloader is missing. Please contact support.');
}
require_once $autoloadPath;
require_once __DIR__ . '/aliases.php';

// ─── 2.5 Helpers ─────────────────────────────────────────────
$help_dir = __DIR__ . '/Helpers';
if (!is_dir($help_dir) || !is_readable($help_dir)) {
    throw new RuntimeException('Helpers directory is not readable.');
}
foreach (glob("$help_dir/*.php") as $helperFile) {
    require_once $helperFile;
}

$app = App::boot();

gc_collect_cycles();
