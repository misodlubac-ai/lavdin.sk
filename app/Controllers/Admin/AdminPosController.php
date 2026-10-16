<?php

namespace App\Controllers\Admin;

use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Tenant admin and employee Point of Sale (POS) checkout terminal controller.
 *
 * Provides in-store billing interface for processing walk-in payments,
 * adding items/services to order cart, applying discounts, and printing receipts.
 *
 * HTTP Endpoints:
 * - GET /admin/pos
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin', 'employee', or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - JsLoader & View::renderPage()
 */
class AdminPosController
{
    /**
     * Renders in-store point-of-sale checkout terminal interface.
     *
     * @return void
     */
    public function index(): void
    {
        extract($GLOBALS, EXTR_SKIP);

        global $is_admin, $is_c_admin, $is_employee, $is_logged_in;

        if (!$is_logged_in || (!$is_c_admin && !$is_employee && !$is_admin)) {
            header('Location: /login');
            exit;
        }

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /login');
            exit;
        }

        $page_title = 'POS - Lavdin';
        $current_page = 'pos';
        $has_dashboard_layout = true;

        JsLoader::addScript('/assets/js/modules/pages/page_admin_pos.js');
        View::renderPage('Admin/pos', get_defined_vars());
    }
}
