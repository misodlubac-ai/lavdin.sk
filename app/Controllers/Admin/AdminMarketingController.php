<?php

namespace App\Controllers\Admin;

use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Tenant admin marketing automations and campaign tools controller.
 *
 * Configures automated appointment reminders, review solicitations,
 * winback emails, birthday greetings, and marketing popup promotions.
 *
 * HTTP Endpoints:
 * - GET /admin/marketing
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires 'view_marketing' permission.
 *
 * Dependencies:
 * - JsLoader & View::renderPage()
 */
class AdminMarketingController
{
    /**
     * Renders tenant marketing automations management dashboard.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'marketing';
        /** @var bool $is_admin */
        $has_dashboard_layout = true;

        // Authentication
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin) {
            header("Location: /login");
            exit;
        }

        if (!has_permission((int)$user_id, 'view_marketing')) {
            header('Location: /admin');
            exit;
        }

        $page_title = 'Marketing Automations (Pro)';
        JsLoader::addScript('/assets/js/modules/pages/page_admin_marketing.js');
        JsLoader::addScript('/assets/js/modules/admin/admin_marketing.js');
        View::renderPage('Admin/marketing', get_defined_vars());

    }
}
