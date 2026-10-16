<?php

namespace App\Controllers\Superadmin;

use Exception;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

use function intval;

/**
 * Superadmin activity logs controller.
 *
 * Displays platform audit trail and action logs, supporting pagination
 * and log table truncation.
 *
 * HTTP Endpoints:
 * - ANY /superadmin/activity_logs
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 * - POST actions verify CSRF token.
 *
 * Dependencies:
 * - Database (PDO wrapper for querying action_logs)
 * - JsLoader & View::renderPage()
 */
class SuperadminActivityLogsController
{
    /**
     * Renders paginated audit logs or processes clear_logs AJAX request.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/activity_logs';

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        $has_dashboard_layout = true;
        $db = Database::getInstance();

        if (!isset($_SESSION['user_id']) || !isset($role) || $role !== 'superadmin') {
            header("location: /login");
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && request()->hasPost('action') && request()->post('action') === 'clear_logs') {
            try {
                header('Content-Type: application/json');
                if (!request()->hasPost('csrf_token') || !verify_csrf_token(request()->post('csrf_token'))) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'CSRF validation failed.']);
                    exit;
                }
                try {
                    $db = Database::getInstance();
                    $db->execute("TRUNCATE TABLE action_logs");
                    echo json_encode(['success' => true]);
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (\Throwable $e) {
                    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                }
                exit;
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (\Throwable $e) {
                error_log("activity_logs POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                error_log($e->getTraceAsString());
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Vyskytla sa interná chyba.']);
                exit;
            }
        }

        $page = intval(request()->get('page') ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $logs = [];
        $total_pages = 1;

        $db = Database::getInstance();
        $total_count = $db->fetchValue("SELECT COUNT(*) FROM action_logs");
        $total_pages = max(1, ceil($total_count / $limit));

        // Safely fetch logs
        $logs = $db->fetchAll("SELECT l.*, u.username FROM action_logs l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT ? OFFSET ?", [$limit, $offset]);

        $page_title = 'Systémové logy - Aktivita';
        JsLoader::addScript('/assets/js/modules/pages/page_superadmin_activity-logs.js');
        View::renderPage('Superadmin/activity-logs', get_defined_vars());
    }
}
