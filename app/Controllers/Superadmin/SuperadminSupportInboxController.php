<?php

namespace App\Controllers\Superadmin;

use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Superadmin support inbox and live chat management controller.
 *
 * Renders support dashboard for communicating directly with tenant administrators
 * and platform customers.
 *
 * HTTP Endpoints:
 * - GET /superadmin/support_inbox
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - JsLoader
 * - View::renderPage()
 */
class SuperadminSupportInboxController
{
    /**
     * Renders superadmin support inbox and customer chat interface.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/support-inbox';
        /** @var array $role  */
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        require_once dirname(__DIR__, 2) . '/Core/init.php';

        // Auth Check
        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header("location: /login");
            exit;
        }

        $page_title = 'Podpora (Live Chat)';
        $is_chat_page = true; // disable footer, etc.
        $is_support_inbox_page = true;

        JsLoader::addScript('/assets/js/modules/pages/page_superadmin_support-inbox.js');
        View::renderPage('Superadmin/support-inbox', get_defined_vars());
    }
}
