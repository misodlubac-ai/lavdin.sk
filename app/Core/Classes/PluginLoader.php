<?php

declare(strict_types=1);

namespace App\Core\Classes;

use Throwable;

/**
 * Core Plugin Discovery and Initialization Subsystem
 *
 * Scans the plugins directory (app/Core/Plugins/), locates modular plugin packages,
 * and initializes their lifecycle by loading init.php within isolated error boundaries.
 *
 * Architectural Role: Plugin architecture bootstrapper.
 * Upstream Callers:
 *   - Bootstrap (App::run, init.php).
 * Downstream Dependencies:
 *   - Plugin init entrypoints (e.g. app/Core/Plugins/stripe-billing/init.php).
 */
class PluginLoader
{
    /**
     * Discovers and executes init.php for all plugin packages within the specified directory.
     *
     * @param string $pluginsDir Directory path containing plugin packages
     * @return void
     */
    public static function load(string $pluginsDir): void
    {
        if (is_dir($pluginsDir)) {
            $plugin_folders = glob("$pluginsDir*", GLOB_ONLYDIR);
            if ($plugin_folders) {
                foreach ($plugin_folders as $folder) {
                    $plugin_init = "$folder/init.php";
                    if (file_exists($plugin_init)) {
                        try {
                            require_once $plugin_init;
                        } catch (Throwable $e) {
                            error_log("Plugin load error in " . basename($folder) . ": " . $e->getMessage());
                        }
                    }
                }
            }
        }
    }
}
