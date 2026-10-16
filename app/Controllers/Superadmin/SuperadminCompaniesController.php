<?php

namespace App\Controllers\Superadmin;

use App\Services\SuperAdmin\SuperAdminCompanies;
use App\Core\Classes\View;

/**
 * Superadmin company directory management controller.
 *
 * Provides overview and statistics for all registered tenant businesses.
 *
 * HTTP Endpoints:
 * - GET /superadmin/companies
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - SuperAdminCompanies service
 * - View::renderPage()
 */
class SuperadminCompaniesController
{
    /**
     * Renders company management directory and platform business metrics.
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

        $page_title = 'Správa spoločností - Lavdin';
        $current_page = 'superadmin/companies';
        $has_dashboard_layout = true;

        $company_stats = SuperAdminCompanies::getCompanyStats();

        View::renderPage('Superadmin/companies', get_defined_vars());
    }
}
