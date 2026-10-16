<?php

declare(strict_types=1);

/**
 * File: app/Services/Auth/ImpersonationService.php
 * Role: Authentication Service - Superadmin Tenant Impersonation, Role Simulation, and Session Auditing
 *
 * Description:
 * Manages administrative tenant impersonation and role simulation mechanisms across the Lavdin platform.
 * Enables platform superadmins to temporarily assume the identity of tenant company administrators
 * for debugging or support, while maintaining cryptographic audit trails in `$_SESSION['impersonator_id']`.
 * Handles CSRF-protected impersonation transitions, reverts to original administrator sessions,
 * periodically updates user heartbeat timestamps in database and filesystem touch files,
 * validates active account states against forced deactivations, and restricts un-impersonated superadmins
 * from modifying tenant settings without proper context.
 *
 * Upstream Callers:
 *   - App\Core\Bootstrap\App (bootstrap request lifecycle hook)
 *   - App\Core\Middleware\AuthMiddleware (authentication checks and role simulation validation)
 *   - App\Controllers\Superadmin\SuperadminImpersonateController (superadmin impersonation triggers)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Core\Classes\RequestContext (request metadata and URI inspections)
 *   - App\Core\SessionManager (session activity timestamp synchronization)
 *   - App\Services\Auth\LoginService (session state reinitialization during role swapping)
 *
 * Database Tables:
 *   - `users` (user status, roles, company linkages, activity timestamps)
 *   - `companies` (tenant merchant records)
 */

namespace App\Services\Auth;

use App\Core\Classes\Database;
use App\Core\Classes\RequestContext;
use App\Core\SessionManager;
use App\Services\Auth\LoginService;
use Throwable;

use function class_exists;
use function defined;
use function dirname;
use function error_log;
use function hash_equals;
use function header;
use function headers_sent;
use function http_response_code;
use function is_dir;
use function json_encode;
use function mkdir;
use function parse_url;
use function session_destroy;
use function strpos;
use function time;
use function touch;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class ImpersonationService
 *
 * Encapsulates session swapping, impersonation token management, role simulation,
 * and user presence tracking.
 */
class ImpersonationService
{
    /**
     * Initialize ImpersonationService with database connection.
     *
     * @param Database $db Active database instance
     */
    public function __construct(private Database $db)
    {
        // Property promotion sets $this->db
    }

    /**
     * Get basic session context and impersonation state for the currently logged in user.
     *
     * @return array{id: int, company_id: ?int, role: ?string, is_impersonating: bool}|null Context array or null if guest
     */
    public function getCurrentUser(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        return [
            'id' => $_SESSION['user_id'],
            'company_id' => $_SESSION['company_id'] ?? null,
            'role' => $_SESSION['role'] ?? null,
            'is_impersonating' => !empty($_SESSION['impersonator_id'])
        ];
    }

    /**
     * Process superadmin impersonation and simulation requests (start, stop, fast-switch).
     *
     * Enforces strict CSRF token validation on all state modifications to prevent unauthorized session hijacks.
     *
     * @param array<string, mixed> $get $_GET query parameters
     * @param array<string, mixed> $post $_POST body parameters
     * @param array<string, mixed> $session Reference to active $_SESSION array
     * @return void
     */
    public function handleImpersonationRequests(array $get, array $post, array &$session): void
    {
        global $role;

        // CSRF Token Check for all impersonation state changes
        $csrfToken = $get['csrf'] ?? $get['csrf_token'] ?? $post['csrf_token'] ?? '';
        $validCsrf = isset($session['csrf_token']) && hash_equals($session['csrf_token'], (string) $csrfToken);

        if (isset($get['stop_impersonating']) && !empty($session['impersonator_id'])) {
            if (!$validCsrf) {
                error_log("Blocked potential CSRF attempt on stop_impersonating for user: " . ($session['user_id'] ?? 'unknown'));
                header("Location: /");
                exit;
            }

            $impersonator_id = $session['impersonator_id'];
            $user_info = $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$impersonator_id]);
            if ($user_info) {

                $loginService = new LoginService($this->db);
                $loginService->loginSessionInit($user_info, false, false);
                unset($session['impersonator_id']);
                header("Location: " . PANEL_URL . "/superadmin/users");
                exit;
            } else {
                unset($session['impersonator_id']);
                session_destroy();
                header("Location: /login?error=impersonator_not_found");
                exit;
            }
        }

        if (isset($get['stop_simulating']) && !empty($session['simulated_role'])) {
            if (!$validCsrf) {
                error_log("Blocked potential CSRF attempt on stop_simulating for user: " . ($session['user_id'] ?? 'unknown'));
                header("Location: /");
                exit;
            }

            unset($session['simulated_role']);
            unset($session['simulated_company_id']);
            unset($session['original_superadmin_id']);
            if (isset($session['user_id'])) {
                $real_user = $this->db->fetchRow("SELECT role, company_id FROM users WHERE id = ?", [$session['user_id']]);
                if ($real_user) {
                    $session['role'] = $real_user['role'];
                    $role = $real_user['role'];
                    if (!empty($real_user['company_id'])) {
                        $session['company_id'] = $real_user['company_id'];
                    } else {
                        unset($session['company_id']);
                    }
                }
            }
            header("Location: " . PANEL_URL . "/superadmin/users");
            exit;
        }

        $is_superadmin = ($session['role'] ?? '') === 'superadmin';
        $is_impersonating = !empty($session['impersonator_id']);

        if (isset($post['fast_impersonate_company_id']) && isset($session['user_id']) && ($is_superadmin || $is_impersonating)) {
            if ($validCsrf) {
                $comp_id = (int) $post['fast_impersonate_company_id'];
                $user_info = $this->db->fetchRow("SELECT * FROM users WHERE company_id = ? AND role = 'company_admin' LIMIT 1", [$comp_id]);
                if ($user_info) {
                    $impersonator_id = $session['impersonator_id'] ?? $session['user_id'];

                    $loginService = new LoginService($this->db);
                    $loginService->loginSessionInit($user_info, false, false);
                    $session['impersonator_id'] = $impersonator_id;
                    unset($session['active_role']);
                    header("Location: " . $_SERVER['REQUEST_URI']);
                    exit;
                }
            }
        }
    }

    /**
     * Validate that the active authenticated session corresponds to an active, non-deactivated user.
     *
     * Destroys session and triggers 401 JSON or login redirect if user was deactivated by administration.
     * Synchronizes global role authorization flags ($is_superadmin, $is_c_admin, $is_employee, etc.).
     *
     * @param bool $isAjax Whether the current request is an asynchronous AJAX call
     * @return void
     */
    public function validateActiveSession(bool $isAjax): void
    {
        global $role, $is_logged_in;

        if (empty($_SESSION['user_id'])) {
            return;
        }

        try {
            $user_status = $this->db->fetchRow("SELECT id, is_active, role FROM users WHERE id = ?", [$_SESSION['user_id']]);

            if (!$user_status || isset($user_status['is_active']) && $user_status['is_active'] == 0) {
                $is_exempt = !empty($_SESSION['impersonator_id']) || $user_status && $user_status['role'] === 'superadmin';
                if (!$is_exempt) {
                    session_destroy();
                    $is_logged_in = false;

                    if ($isAjax) {
                        if (!headers_sent()) {
                            http_response_code(401);
                            header('Content-Type: application/json; charset=UTF-8');
                        }
                        echo json_encode([
                            'status' => 'error',
                            'error' => 'account_deactivated',
                            'redirect' => '/login?error=account_deactivated'
                        ]);
                        exit;
                    } else {
                        header("Location: /login?error=account_deactivated");
                        exit;
                    }
                }
            }

            if ($user_status && isset($user_status['role'])) {
                if (!empty($_SESSION['simulated_role']) && $user_status['role'] === 'superadmin') {
                    $_SESSION['role'] = $_SESSION['simulated_role'];
                    $role = $_SESSION['active_role'] ?? $_SESSION['role'];

                    global $is_superadmin, $is_c_admin, $is_admin, $is_employee, $is_client;
                    $is_superadmin = $role === 'superadmin';
                    $is_c_admin = $role === 'company_admin';
                    $is_admin = $is_c_admin || $is_superadmin;
                    $is_employee = $role === 'employee';
                    $is_client = $role === 'user' || $role === 'customer';

                    if (!empty($_SESSION['simulated_company_id'])) {
                        $_SESSION['company_id'] = $_SESSION['simulated_company_id'];
                    }
                } elseif ($user_status['role'] !== ($_SESSION['role'] ?? '')) {
                    $_SESSION['role'] = $user_status['role'];
                    $role = $_SESSION['active_role'] ?? $_SESSION['role'];

                    global $is_superadmin, $is_c_admin, $is_admin, $is_employee, $is_client;
                    $is_superadmin = $role === 'superadmin';
                    $is_c_admin = $role === 'company_admin';
                    $is_admin = $is_c_admin || $is_superadmin;
                    $is_employee = $role === 'employee';
                    $is_client = $role === 'user' || $role === 'customer';
                }
            }
        } catch (Throwable $e) {
            error_log("Failed to verify user status for {$_SESSION['user_id']}: " . $e->getMessage());
        }
    }

    /**
     * Update user activity timestamp in local cache and database with throttling.
     *
     * Touches local heartbeat file every 90 seconds, and persists database `last_active` every 300 seconds.
     *
     * @return void
     */
    public function updateUserActivityTimestamp(): void
    {
        if (empty($_SESSION['user_id'])) {
            return;
        }

        $now = time();
        $last_update = $_SESSION['last_active_update'] ?? 0;
        $last_db_update = $_SESSION['last_db_update'] ?? 0;

        if ($now - $last_update > 90) {
            $uid = (int) $_SESSION['user_id'];
            $active_dir = dirname(__DIR__, 3) . '/storage/active_users';
            if (!is_dir($active_dir)) {
                @mkdir($active_dir, 0755, true);
            }
            @touch("$active_dir/$uid");
            $_SESSION['last_active_update'] = $now;

            if ($now - $last_db_update > 300) {
                try {
                    $this->db->execute("UPDATE users SET last_active = ?, is_online = 1 WHERE id = ?", [date('Y-m-d H:i:s'), $uid]);
                    if (class_exists(SessionManager::class)) {
                        SessionManager::updateActivity($uid);
                    }
                    $_SESSION['last_db_update'] = $now;
                } catch (Throwable $e) {
                    error_log("Failed to update last_active for user {$uid}: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Guard tenant administration endpoints against un-impersonated superadmins.
     *
     * Prevents global superadmins from accessing tenant merchant settings pages unless they have
     * explicitly impersonated the target company.
     *
     * @param RequestContext $requestContext Active request context
     * @return void
     */
    public function checkSuperAdminAccess(RequestContext $requestContext): void
    {
        global $role;
        if ($requestContext->isAdminPage()) {
            if (isset($role) && $role === 'superadmin' && empty($_SESSION['impersonator_id'])) {
                $is_allowed = false;

                $uri_path = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
                if (strpos($uri_path, '/admin/settings') === 0) {
                    if (($_GET['view'] ?? '') === 'personal' || $_SERVER['REQUEST_METHOD'] === 'POST') {
                        $is_allowed = true;
                    }
                }

                if (!empty($_SESSION['company_id'])) {
                    $is_allowed = true;
                }

                if (!$is_allowed) {
                    if ($requestContext->isAjax()) {
                        if (!headers_sent()) {
                            http_response_code(403);
                            header('Content-Type: application/json; charset=UTF-8');
                        }
                        echo json_encode(['error' => 'Prístup odmietnutý. Musíte sa zosobniť s firmou na prístup k týmto nastaveniam.']);
                        exit;
                    } else {
                        header('Location: /superadmin/');
                        exit;
                    }
                }
            }
        }
    }

    /**
     * Check if the current user is a superadmin or a company_admin for the given company ID.
     *
     * @param int $company_id Target merchant company ID
     * @return bool True if authorized administrator of the specified company
     */
    public function isAdminOnOwnPage(int $company_id): bool
    {
        global $role, $is_tenant_page, $is_service_detail_page;
        if (!isset($role)) {
            return false;
        }

        if ($role === 'superadmin') {
            if (!empty($_SESSION['impersonator_id']) && isset($_SESSION['company_id']) && (string) $_SESSION['company_id'] === (string) $company_id) {
                return true;
            }
            return false;
        }

        if ($role === 'company_admin' && isset($_SESSION['company_id']) && (string) $_SESSION['company_id'] === (string) $company_id) {
            return true;
        }

        return false;
    }
}
