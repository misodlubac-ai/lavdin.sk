<?php

namespace App\Controllers\User;

/**
 * Customer / Business Multi-Role Switching Controller
 *
 * Allows users with dual or elevated roles (e.g. company admin or employee who also
 * acts as a retail booking customer) to toggle their active session context between
 * the public/customer portal ('user') and their merchant administration interface ('company').
 *
 * HTTP Routing Paths:
 * - POST /switch-role
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session with authenticated role
 * - Enforces HTTP POST method and strict CSRF token validation via Security::verifyCsrfToken()
 * - Protects against unauthorized role privilege elevation
 *
 * Downstream Dependencies:
 * - Security: Static CSRF verification helper
 * - Session state: $_SESSION['active_role'], $_SESSION['role'], $_SESSION['simulated_role']
 */
class SwitchRoleController
{
    /**
     * Toggles the user's active session role between customer and business mode.
     *
     * Validates CSRF token from POST payload. When target mode is 'user', sets
     * active_role to 'user' and redirects to /user. When target is 'company',
     * unsets active_role and redirects to the appropriate staff or admin panel.
     *
     * HTTP Method: POST
     * Upstream Route: /switch-role
     *
     * @return void
     */
    public function index()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['role'])) {
            header('Location: /login');
            exit;
        }

        // Security: Require POST + CSRF token for state-changing role switch
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Method Not Allowed. Use POST.']);
            exit;
        }

        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !\Security::verifyCsrfToken($token)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'CSRF verification failed.']);
            exit;
        }

        $target = $_POST['mode'] ?? '';

        if ($target === 'user') {
            $_SESSION['active_role'] = 'user';
            header('Location: /user');
            exit;
        } elseif ($target === 'company') {
            unset($_SESSION['active_role']);
            $effectiveRole = $_SESSION['simulated_role'] ?? $_SESSION['role'] ?? '';

            if ($effectiveRole === 'superadmin') {
                header('Location: /superadmin/');
            } elseif ($effectiveRole === 'company_admin') {
                header('Location: /admin');
            } elseif ($effectiveRole === 'employee') {
                header('Location: /employee');
            } else {
                header('Location: /user');
            }
            exit;
        }

        header('Location: /');
        exit;
    }
}
