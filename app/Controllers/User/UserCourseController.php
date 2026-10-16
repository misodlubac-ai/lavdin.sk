<?php

namespace App\Controllers\User;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Customer Interactive Course & Knowledge Portal Controller
 *
 * Provides enrolled customers with digital course viewer interfaces, lection progress
 * tracking, sequential lesson navigation, and completion attestations.
 *
 * HTTP Routing Paths:
 * - GET /user/course
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session with role 'user'
 * - Verifies verified customer enrollment in knowledge_enrollments table
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries knowledges, practice_lections, knowledge_progress, companies
 * - App\Core\Classes\JsLoader: Enqueues course_view.js
 * - App\Core\Classes\View: Renders 'User/course_view'
 */
class UserCourseController
{
    /**
     * Renders digital course lessons and customer learning progress.
     *
     * Validates course enrollment, retrieves course syllabus and lection tree,
     * computes completed lections, resolves active lesson and adjacent navigation,
     * and dispatches the lesson viewer interface.
     *
     * HTTP Method: GET
     * Upstream Route: /user/course
     * View Template: app/Views/User/course_view.php
     *
     * @return void
     */
    public function index()
    {
        echo "<div style=\"display:flex;justify-content:center;align-items:center;height:100vh;font-family:sans-serif;\"><h2>Táto funkcia sa momentálne pripravuje (Work in Progress).</h2></div>";
        exit;
        extract($GLOBALS, EXTR_SKIP);

        $user_role = $_SESSION['active_role'] ?? $_SESSION['role'] ?? '';
        if (empty($user_role) || $user_role !== 'user') {
            header('Location: /login');
            exit;
        }

        $knowledge_id = (int)request()->get('id');
        if ($knowledge_id <= 0) {
            header('Location: /user/?view=knowledges');
            exit;
        }
        $user_email = $_SESSION['email'] ?? '';

        $db = Database::getInstance();

        // Check if user is enrolled
        $enrollment = $db->fetchRow("SELECT * FROM knowledge_enrollments WHERE customer_email = ? AND knowledge_id = ?", [$user_email, $knowledge_id]);
        if (!$enrollment) {
            header('Location: /user/?view=knowledges');
            exit;
        }

        $knowledge = $db->fetchRow("SELECT k.*, c.name as company_name FROM knowledges k JOIN companies c ON k.company_id = c.id WHERE k.id = ?", [$knowledge_id]);

        $lections = $db->fetchAll("SELECT * FROM practice_lections WHERE knowledge_id = ? ORDER BY order_num ASC", [$knowledge_id]);

        $progress_records = $db->fetchAll("
            SELECT kp.lection_id 
            FROM knowledge_progress kp 
            JOIN practice_lections pl ON kp.lection_id = pl.id 
            WHERE kp.customer_email = ? AND pl.knowledge_id = ?
        ", [$user_email, $knowledge_id]);
        $completed_lections = array_column($progress_records, 'lection_id');

        $active_lection_id = (int)request()->get('lection');
        $active_lection = null;
        $active_index = -1;
        if ($active_lection_id > 0) {
            foreach ($lections as $index => $l) {
                if ($l['id'] == $active_lection_id) {
                    $active_lection = $l;
                    $active_index = $index;
                    break;
                }
            }
        }
        if (!$active_lection && count($lections) > 0) {
            $active_lection = $lections[0];
            $active_index = 0;
        }

        $next_lection = null;
        if ($active_index >= 0 && $active_index < (count($lections) - 1)) {
            $next_lection = $lections[$active_index + 1];
        }

        $page_title = $knowledge['name'] . ' - Lavdin';
        $current_page = 'knowledges';

        JsLoader::addScript('course_view.js');
        View::renderPage('User/course_view', get_defined_vars());
    }
}
