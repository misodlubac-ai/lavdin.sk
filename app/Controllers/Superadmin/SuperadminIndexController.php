<?php

namespace App\Controllers\Superadmin;

use App\Services\SuperAdmin\SuperAdminStats;
use App\Core\Classes\View;

/**
 * Superadmin dashboard controller.
 *
 * Provides central platform metrics, registration trends, recent activity logs,
 * and system health monitoring for platform operators.
 *
 * HTTP Endpoints:
 * - GET /superadmin
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - SuperAdminStats (platform metrics aggregator)
 * - JsLoader & View::renderPage()
 */
class SuperadminIndexController
{
    /**
     * Renders main superadmin overview dashboard.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        /**
         * @var string $role
         */

        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header('Location: /login');
            exit;
        }

        $page_title = 'Superadmin Dashboard - Lavdin';
        $current_page = 'superadmin/index';
        $has_dashboard_layout = true;

        $stats = SuperAdminStats::getPlatformStats();
        $trends = SuperAdminStats::getRegistrationTrends(14);
        $recent_activity = SuperAdminStats::getRecentActivityLogs(10);
        $system_health = SuperAdminStats::getSystemHealth();

        \JsLoader::addVar('SUPERADMIN_TRENDS', $trends);

        View::addStyle('/assets/css/dashboard/superadmin_index.css', 'role_superadmin');

        View::renderPage('Superadmin/index', get_defined_vars());
    }
}
