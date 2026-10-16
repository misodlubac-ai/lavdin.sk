<?php

namespace App\Controllers\Superadmin;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Services\SuperAdmin\SuperAdminDebug;
use App\Core\Classes\View;

/**
 * Superadmin diagnostic and debugging tools controller.
 *
 * Provides database query inspection, system state diagnostics,
 * and test action executions for platform engineers.
 *
 * HTTP Endpoints:
 * - ANY /superadmin/debug
 *
 * Authorization:
 * - Requires authenticated session with real 'superadmin' role (even during role simulation).
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - SuperAdminDebug service (diagnostic action handler)
 * - JsLoader & View::renderPage()
 */
class SuperadminDebugController
{
    /**
     * Renders debug console and executes submitted diagnostic actions.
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

        $is_real_superadmin = ($role === 'superadmin');
        if (!$is_real_superadmin && !empty($_SESSION['simulated_role'])) {
            $db = Database::getInstance();
            $real_user = $db->fetchRow("SELECT role FROM users WHERE id = ?", [$_SESSION['user_id']]);
            if ($real_user && $real_user['role'] === 'superadmin') {
                $is_real_superadmin = true;
            }
        }

        if (!isset($_SESSION['user_id']) || !$is_real_superadmin) {
            header('Location: /login');
            exit;
        }

        $page_title = 'Nástroje (Debug) - Lavdin';
        $current_page = 'superadmin/debug';
        $has_dashboard_layout = true;

        $messages = [];
        $errors = [];
        $sql_result = null;
        $smtp_status = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            if (request()->hasPost('action')) {
                $result = SuperAdminDebug::handleAction(Database::getInstance(), request()->getPostArray());
                $messages = $result['messages'] ?? [];
                $errors = $result['errors'] ?? [];
                $sql_result = $result['sql_result'] ?? null;
            } elseif (request()->hasPost('tester_action')) {
                $result = SuperAdminDebug::handleTesterAction(request()->getPostArray());
                $messages = $result['messages'] ?? [];
                $errors = $result['errors'] ?? [];
                $smtp_status = $result['smtp_status'] ?? null;
            }
        }

        JsLoader::addScript('/assets/js/modules/pages/page_superadmin_debug.js');
        View::renderPage('Superadmin/debug', get_defined_vars());
    }
}
