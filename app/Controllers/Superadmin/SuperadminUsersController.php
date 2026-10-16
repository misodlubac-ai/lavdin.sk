<?php

namespace App\Controllers\Superadmin;

use App\Core\Classes\View;
use App\Services\SuperAdmin\SuperAdminStats;

/**
 * Superadmin user directory and account management controller.
 *
 * Provides platform user overview, account statuses, role distributions,
 * and user metrics.
 *
 * HTTP Endpoints:
 * - GET /superadmin/users
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - SuperAdminStats (platform user statistics)
 * - View::renderPage()
 */
class SuperadminUsersController
{
    /**
     * Renders superadmin user directory and account statistics.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        /**
         * @var string $role
         */

        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header('Location: /login');
            exit;
        }

        $page_title = 'Správa užívateľov - Lavdin';
        $current_page = 'superadmin/users';
        $has_dashboard_layout = true;

        $user_stats = SuperAdminStats::getUserStats();

        View::renderPage('Superadmin/users', get_defined_vars());
    }
}
