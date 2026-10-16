<?php

namespace App\Controllers\Superadmin;

use App\Services\SuperAdmin\SuperAdmin;

use function is_string;

/**
 * Superadmin user impersonation controller.
 *
 * Allows superadministrators to securely switch context into any tenant admin,
 * employee, or customer session while preserving original superadmin credentials
 * for safe revert.
 *
 * HTTP Endpoints:
 * - POST /superadmin/impersonate
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role (or active impersonator).
 * - Requires valid POST CSRF token.
 *
 * Dependencies:
 * - SuperAdmin service (retrieving impersonation target user record)
 * - Security::verifyCsrfToken()
 */
class SuperadminImpersonateController
{
    /**
     * Authenticates into target user account context and redirects to relevant portal.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/impersonate';

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;

        $is_impersonating = !empty($_SESSION['impersonator_id']);

        // 1. Auth check
        if (!($is_logged_in ?? false) || ($role ?? '') !== 'superadmin' && !$is_impersonating) {
            header('Location: /login');
            exit;
        }

        // 2. Security: Require POST + CSRF for impersonation (state-changing action)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Method Not Allowed. Impersonation requires POST.']);
            exit;
        }

        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !\App\Core\Classes\Security::verifyCsrfToken($token)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'CSRF verification failed.']);
            exit;
        }

        // 3. Superadmin Impersonation Logic
        $userId = (int) ($_POST['user_id'] ?? 0);

        if ($userId <= 0 || $userId === $_SESSION['user_id']) {
            // Can't impersonate yourself or invalid user
            header('Location: /superadmin/users');
            exit;
        }

        $user = SuperAdmin::getUserForImpersonation($userId);

        if (!$user) {
            header('Location: /superadmin/users');
            exit;
        }

        // Block impersonation of company_admin with no company
        if ($user['role'] === 'company_admin' && empty($user['company_id'])) {
            echo "<script" . APP_ARMOR . ">alert('Tento admin nemá priradenú firmu. Najprv mu vytvorte firmu.'); window.location.href='/superadmin/users';</script>";
            exit;
        }

        // Save superadmin identity BEFORE overwriting session (preserve original if already impersonating)
        $impersonatorId = $_SESSION['impersonator_id'] ?? $_SESSION['user_id'];
        $impersonatorRole = $_SESSION['impersonator_role'] ?? ($role ?? false);

        // Directly modify session in-place
        $_SESSION['impersonator_id'] = $impersonatorId;
        $_SESSION['impersonator_role'] = $impersonatorRole;

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_role'] = $user['role'];
        $GLOBALS['role'] = $user['role'];
        unset($_SESSION['active_role']);

        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['company_id'] = ($user['role'] === 'superadmin') ? null : ($user['company_id'] ?? null);

        $_SESSION['name'] = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
        $_SESSION['firstname'] = $user['firstname'] ?? '';
        $_SESSION['lastname'] = $user['lastname'] ?? '';
        $_SESSION['meno'] = $_SESSION['firstname'];
        $_SESSION['priezvisko'] = $_SESSION['lastname'];
        $_SESSION['last_active'] = date('Y-m-d H:i:s');

        unset($_SESSION['start_tutorial']);

        $redirect = match ($user['role']) {
            'company_admin' => '/admin/',
            'employee' => '/employee/',
            'user' => '/user/',
            default => '/'
        };

        header("Location: $redirect");
        exit;
    }
}
