<?php

declare(strict_types=1);

const LAVDIN_ROOT_INDEX = true;

// Use IIFE to keep the global scope clean
(
    function (): void {
        // Early Panic Mode via .env in the project root
        $envFile = __DIR__ . '/.env';
        if (file_exists(filename: $envFile) && is_readable(filename: $envFile)) {
            // Suppress warnings in case of malformed .env
            $env = @parse_ini_file(filename: $envFile, process_sections: false, scanner_mode: INI_SCANNER_RAW);
            if (is_array(value: $env) && isset($env['APP_PANIC']) && $env['APP_PANIC'] === 'true') {
                error_reporting(error_level: E_ALL);
                ini_set(option: 'display_errors', value: '1');
                ini_set(option: 'display_startup_errors', value: '1');
            }
        }
    }
)();

if (!file_exists(__DIR__ .'/app/Core/init.php')): ?>
<h1 style="font-family: sans-serif; text-align: center; margin-top: 50px;">
    500 Initializator File Missing / 500 Chýba Súbor Inicializácie
</h1>
<?php endif; ?>

<?php try {
    require_once __DIR__ . '/app/Core/init.php';
} catch (\Throwable $e) {
    http_response_code(response_code: 500);
    $debug = ini_get(option: 'display_errors') === '1';
    if ($debug): ?>
<div style="font-family: sans-serif; padding: 2rem; border: 1px solid #dc3545; background: #f8d7da; color: #721c24;">
    <h2 style="margin-top: 0;">Startup Error</h2>
    <p><strong><?= htmlspecialchars(string: $e->getMessage()); ?>
        </strong></p>
    <pre style="background: rgba(255,255,255,0.7); padding: 1rem; overflow-x: auto; color: #333;">
        <?= htmlspecialchars(string: $e->getTraceAsString()); ?></pre>
</div>
<?php else: ?>
<h1 style="font-family: sans-serif; text-align: center; margin-top: 50px;">
    500 Internal Server Error / 500 Interná chyba servera
</h1>
<p style="font-family: sans-serif; text-align: center;">
    A critical error occurred during application startup. / Počas spúšťania aplikácie došlo ku kritickej chybe.
</p>
<?php endif;
    error_log(message: (string) $e);
    exit;
} ?>