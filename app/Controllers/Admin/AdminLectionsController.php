<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Tenant admin practice lessons and course modules controller.
 *
 * Manages lesson curriculum and ordered content sections for specific knowledge courses.
 *
 * HTTP Endpoints:
 * - GET /admin/lections?knowledge_id={id}
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires 'manage_courses' permission.
 * - Requires active tenant company_id matching the course.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - View::renderPage()
 */
class AdminLectionsController
{
    /**
     * Renders lesson management curriculum for a specific knowledge course.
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

        $knowledge_id = (int)(request()->get('knowledge_id') ?? 0);
        if ($knowledge_id <= 0) {
            header('Location: /admin/knowledges');
            exit;
        }

        $page_title = 'Správa Lekcií';
        $current_page = 'knowledges'; // Keep sidebar active on Knowledges
        $has_dashboard_layout = true;

        $company_id = $_SESSION['company_id'] ?? null;

        $db = Database::getInstance();
        // Verify ownership
        $knowledge = $db->fetchRow("SELECT * FROM knowledges WHERE id = ? AND company_id = ?", [$knowledge_id, $company_id]);
        if (!$knowledge) {
            header('Location: /admin/knowledges');
            exit;
        }

        $lections = $db->fetchAll("SELECT * FROM practice_lections WHERE knowledge_id = ? ORDER BY order_num ASC", [$knowledge_id]);

        View::renderPage('Admin/lections', get_defined_vars());

    }
}
