<?php

namespace App\Controllers\Superadmin;

use App\Models\Media;
use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Superadmin profile view controller.
 *
 * Displays the logged-in superadmin account profile information, security settings,
 * avatar, and personal details.
 *
 * HTTP Endpoints:
 * - GET /superadmin/profile
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Media model (avatar image URL resolution)
 * - View::renderPage()
 */
class SuperadminProfileController
{
    /**
     * Renders superadmin personal profile view.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/profile';

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;


        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header('Location: /login');
            exit;
        }

        $user_id = $_SESSION['user_id'];
        $user_row = Database::getInstance()->fetchRow("SELECT firstname, lastname, email, phone, user_profile, login_confirmation_enabled FROM users WHERE id = ?", [$user_id]);

        if (!$user_row) {
            die("Užívateľský profil nenájdený.");
        }

        $f_name = $user_row['firstname'] ?? '';
        $l_name = $user_row['lastname'] ?? '';
        $u_email = $user_row['email'] ?? '';
        $u_phone = $user_row['phone'] ?? '';
        $pos = 'Administrátor';

        $initials = mb_strtoupper(mb_substr($f_name, 0, 1) . mb_substr($l_name, 0, 1));
        if (empty(trim($initials))) {
            $initials = '?';
        }
        $avatar_path = Media::getUrl($user_row['user_profile'] ?? '');

        $completeness_pct = 100;
        $completeness_fields = [
            'Základné údaje' => true
        ];

        $has_dashboard_layout = true;
        $active_view = 'personal';

        View::renderPage('Superadmin/profile', get_defined_vars());
    }
}
