<?php

/**
 * Lavdin Platform - System Health & Hardware Telemetry Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\SuperAdmin\DebugController (diagnostic dashboard health widgets)
 *   - App\Controllers\Api\HealthController (automated uptime monitors and status probes)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: Probes critical database table availability
 *   - Linux procfs & system commands (/proc/cpuinfo, free -m, du -sm)
 *   - PHP runtime functions: sys_getloadavg, memory_get_usage, disk_free_space, disk_total_space
 * - Database Tables:
 *   - users, company_profile, orders, services, employees, company_notices, action_logs, company_events: Table presence checks
 */

namespace App\Services;

use App\Core\Classes\Database;
use Exception;

/**
 * Class HealthCheckService
 * Provides system health metrics and checks for the debug dashboard.
 *
 * Inspects critical database tables, filesystem path permissions, SSL encryption,
 * PHP display_errors directives, CPU load averages, RAM consumption, and storage quotas.
 */
class HealthCheckService
{
    /**
     * Get system health metrics and checks.
     *
     * Validates database table readability, storage directory write permissions,
     * HTTPS transport encryption, and debug output configuration.
     *
     * @param Database $db Injected database handle
     * @return array Multi-dimensional array with checks for tables, paths, and security
     */
    public static function getSystemHealth(Database $db): array
    {
        $checks = [];
        $required_tables = ['users', 'company_profile', 'orders', 'services', 'employees', 'company_notices', 'action_logs', 'company_events'];
        foreach ($required_tables as $table) {
            try {
                $res = $db->execute("SELECT 1 FROM $table LIMIT 1");
                $checks['tables'][$table] = $res !== false;
            } catch (Exception $e) {
                $checks['tables'][$table] = false;
            }
        }

        $paths_to_check = [
            'app/Core/init.php' => ['type' => 'file', 'label' => 'Core Engine'],
            'storage/logs' => ['type' => 'dir', 'label' => 'Logy systému'],
            'storage/uploads' => ['type' => 'dir', 'label' => 'Úložisko súborov']
        ];
        foreach ($paths_to_check as $path => $info) {
            $full_path = dirname(__DIR__, 2) . '/' . $path;
            $exists = file_exists($full_path);
            $writable = $exists && is_writable($full_path);

            if ($info['type'] === 'file') {
                $checks['paths'][$path] = $exists ? ['status' => 'ok', 'text' => 'Pripravený', 'class' => 'bg-success'] : ['status' => 'error', 'text' => 'Chýba', 'class' => 'bg-danger'];
            } else {
                if (!$exists) {
                    $checks['paths'][$path] = ['status' => 'error', 'text' => 'Chýba', 'class' => 'bg-danger'];
                } elseif ($writable) {
                    $checks['paths'][$path] = ['status' => 'ok', 'text' => 'Zápis povolený', 'class' => 'bg-success'];
                } else {
                    $checks['paths'][$path] = ['status' => 'warning', 'text' => 'Iba čítanie', 'class' => 'bg-warning text-dark'];
                }
            }
        }

        $checks['security']['https'] = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $checks['security']['debug_mode'] = ini_get('display_errors') == 1;

        return $checks;
    }

    /**
     * Get system performance metrics (CPU, RAM, Disk).
     *
     * Calculates percentage utilization across CPU processor cores, host server RAM,
     * PHP script memory limit allocation, root disk drive, and tenant application storage quota.
     *
     * @return array Performance metric percentages and formatted text strings
     */
    public static function getPerformanceMetrics(): array
    {
        $metrics = [];

        // CPU
        $cores = function_exists('shell_exec') ? (int) @shell_exec('grep -c ^processor /proc/cpuinfo') : 1;
        if ($cores <= 0) {
            $cores = 1;
        }
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : [0, 0, 0];
        $metrics['cpu_percent'] = min(100, round(($load[0] / $cores) * 100));

        // Server RAM
        $metrics['server_ram_percent'] = 0;
        $metrics['server_ram_text'] = "Neznáme";
        if (function_exists('shell_exec')) {
            $free_output = @shell_exec('free -m');
            if ($free_output && preg_match('/Mem:\s+(\d+)\s+(\d+)/', $free_output, $matches)) {
                $total_ram = (float) $matches[1];
                $used_ram = (float) $matches[2];
                if ($total_ram > 0) {
                    $metrics['server_ram_percent'] = min(100, round(($used_ram / $total_ram) * 100));
                    $metrics['server_ram_text'] = round($used_ram / 1024, 2) . " GB / " . round($total_ram / 1024, 2) . " GB";
                }
            }
        }

        // App Memory
        $memory_usage = memory_get_usage(true);
        $memory_limit_val = ini_get('memory_limit');
        $memory_limit = 128 * 1024 * 1024;
        if (preg_match('/^(\d+)(.)$/', trim($memory_limit_val), $matches)) {
            $val = (int) $matches[1];
            switch (strtolower($matches[2])) {
                case 'g': $val *= 1024;
                    // no break
                case 'm': $val *= 1024;
                    // no break
                case 'k': $val *= 1024;
            }
            $memory_limit = $val;
        } elseif (is_numeric($memory_limit_val) && $memory_limit_val > 0) {
            $memory_limit = (int) $memory_limit_val;
        }
        $metrics['app_memory_percent'] = min(100, round(($memory_usage / $memory_limit) * 100));

        // Disk
        $disk_path = dirname(__DIR__, 2);
        $disk_free = disk_free_space($disk_path) ?: 0;
        $disk_total = disk_total_space($disk_path) ?: 0;
        $metrics['disk_percent'] = $disk_total > 0 ? round((($disk_total - $disk_free) / $disk_total) * 100) : 0;
        $metrics['server_disk_text'] = $disk_total > 0 ? round($disk_total / 1024 / 1024 / 1024, 2) . ' GB' : 'Neznáma';

        // App Disk Quota
        $app_disk_mb = function_exists('shell_exec') ? (int) @shell_exec('du -sm ' . escapeshellarg(dirname(__DIR__, 2))) : 0;
        $app_disk_quota_gb = 20;
        $app_disk_quota_mb = $app_disk_quota_gb * 1024;
        $metrics['app_disk_percent'] = min(100, round(($app_disk_mb / $app_disk_quota_mb) * 100));
        $metrics['app_disk_text'] = $app_disk_mb > 0 ? "$app_disk_mb MB / $app_disk_quota_gb GB" : "Neznáme";

        return $metrics;
    }
}
