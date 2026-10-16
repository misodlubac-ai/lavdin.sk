<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Tenant admin e-commerce products management controller.
 *
 * Manages physical product inventory, pricing, descriptions, and stock status.
 *
 * HTTP Endpoints:
 * - GET /admin/products
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires 'manage_products' permission.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - View::renderPage()
 */
class AdminProductsController
{
    /**
     * Renders tenant product inventory management view.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin && $role !== 'company_admin') {
            header('Location: /login');
            exit;
        }

        if (!has_permission((int)$user_id, 'manage_products')) {
            header('Location: /admin');
            exit;
        }

        $page_title = 'Produkty - E-Commerce';
        $current_page = 'products';
        $has_dashboard_layout = true;

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /login');
            exit;
        }

        $db = Database::getInstance();
        $products = $db->fetchAll("SELECT * FROM products WHERE company_id = ? ORDER BY created_at DESC", [$company_id]);

        View::renderPage('Admin/products', get_defined_vars());
    }
}
