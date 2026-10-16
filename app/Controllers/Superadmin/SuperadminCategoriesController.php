<?php

namespace App\Controllers\Superadmin;

use App\Services\SuperAdmin\SuperAdminCategories;
use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Superadmin business categories management controller.
 *
 * Provides category hierarchy tree viewing and management across platform businesses.
 *
 * HTTP Endpoints:
 * - GET /superadmin/categories
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - SuperAdminCategories service
 * - View::renderPage()
 */
class SuperadminCategoriesController
{
    /**
     * Renders business category management view with hierarchical tree and flat listings.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/categories';
        $page_title = 'Správa Kategórií Prevádzok';

        if (!isset($_SESSION['user_id']) || ($role ?? false) !== 'superadmin') {
            header("Location: /login");
            exit;
        }

        $has_dashboard_layout = true;

        $service = new SuperAdminCategories();
        $categoriesTree = $service->getTree();
        $flatCategories = $service->getAll();

        View::renderPage('Superadmin/categories', get_defined_vars());
    }
}
