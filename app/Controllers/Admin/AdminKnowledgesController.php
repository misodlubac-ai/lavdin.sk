<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Tenant admin educational courses and knowledge base controller.
 *
 * Manages published courses, training materials, and educational offerings.
 *
 * HTTP Endpoints:
 * - GET /admin/knowledges
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires 'manage_courses' permission.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - View::renderPage()
 */
class AdminKnowledgesController
{
    /**
     * Renders educational knowledge base management view.
     *
     * @return void
     */
    public function index()
    {
        echo "<div style=\"display:flex;justify-content:center;align-items:center;height:100vh;font-family:sans-serif;\"><h2>Táto funkcia sa momentálne pripravuje (Work in Progress).</h2></div>";
        exit;

        extract($GLOBALS, EXTR_SKIP);

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin && $role !== 'company_admin') {
            header('Location: /login');
            exit;
        }

        if (!has_permission((int)$user_id, 'manage_courses')) {
            header('Location: /admin');
            exit;
        }

        $page_title = 'Kurzy & Vzdelávanie';
        $current_page = 'knowledges';
        $has_dashboard_layout = true;

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /login');
            exit;
        }

        $db = Database::getInstance();
        $knowledges = $db->fetchAll("SELECT * FROM knowledges WHERE company_id = ? ORDER BY created_at DESC", [$company_id]);

        View::renderPage('Admin/knowledges', get_defined_vars());

    }
}
