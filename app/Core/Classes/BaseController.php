<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\SimpleContainer;
use App\Core\Http\Request;

use function in_array;
use function is_array;
use function is_string;

/**
 * BaseController
 * Foundation for all MVC API controllers.
 */
abstract class BaseController
{
    protected Request $request;

    /**
     * Constructor.
     * What it does: Initializes the controller with a dependency injection container.
     * How it does it: Accepts a SimpleContainer instance and stores it in the $container property.
     * This allows child controllers to access shared services (like Database, Session) easily.
     *
     * @param SimpleContainer $container The dependency injection container.
     */
    public function __construct(protected SimpleContainer $container)
    {
        $this->request = ($container->has(Request::class)) ? $container->get(Request::class) : new Request();
    }

    /**
     * Send a standardized JSON response.
     * What it does: Terminates the request and sends a formatted JSON string to the client.
     * How it does it: It wraps a global helper function `json_response()`. It passes the success
     * status, payload data, an optional message, and HTTP status code. It strictly calls `exit`
     * afterward to ensure no further PHP code execution happens.
     */
    protected function jsonResponse(bool $success, array $data = [], string $message = '', int $statusCode = 200): never
    {
        $payload = ['success' => $success, 'data' => $data, 'timestamp' => time()];
        if ($message !== '') {
            $payload['error'] = $message;
        }

        throw new \App\Core\Exceptions\HttpResponseException(
            \App\Core\Http\Response::json($payload, $statusCode)
        );
    }

    /**
     * Send a standardized HTTP redirect response.
     */
    protected function redirect(string $url, int $statusCode = 302): never
    {
        throw new \App\Core\Exceptions\HttpResponseException(
            \App\Core\Http\Response::redirect($url, $statusCode)
        );
    }

    /**
     * Ensure the request method matches the required method.
     * What it does: Protects an endpoint from being accessed with the wrong HTTP verb (e.g., stopping GET on a POST route).
     * How it does it: Compares the requested HTTP verb (`$_SERVER['REQUEST_METHOD']`) with the required one (e.g., 'POST').
     * If they don't match, it immediately triggers a 405 Method Not Allowed JSON error response.
     */
    protected function requireMethod(string $method): void
    {
        if (strtoupper($this->request->method()) !== strtoupper($method)) {
            $this->jsonResponse(false, [], 'Neplatná požiadavka (Nesprávna metóda)', 405);
        }
    }

    /**
     * Ensure the user is logged in.
     * What it does: Validates that the current user has an active session.
     * How it does it: Checks if the 'user_id' key exists in the global `$_SESSION` array.
     * If it's missing, the user is unauthenticated, and it returns a 401 Unauthorized JSON response.
     * Otherwise, it returns the logged-in user's ID.
     */
    protected function requireAuth(): int
    {
        // Check for active session ID
        if (!isset($_SESSION['user_id'])) {
            $this->jsonResponse(false, [], "Pre túto akciu sa musíte prihlásiť.", 401);
        }
        return (int) $_SESSION['user_id'];
    }

    /**
     * Ensure a valid CSRF token was provided.
     * What it does: Prevents Cross-Site Request Forgery (CSRF) attacks on state-changing requests.
     * How it does it: Attempts to retrieve a token either from the POST body (`csrf_token`) or
     * from custom HTTP headers (`HTTP_X_CSRF_TOKEN`). It then passes the token to the `verify_csrf_token()`
     * helper to check its validity. If invalid or missing, it blocks the request with a 403 Forbidden error.
     */
    protected function requireCsrf(): void
    {
        // Try to find the CSRF token in standard POST payload
        $token = $this->request->post('csrf_token') ?? null;

        if (empty($token) && isset($GLOBALS['JSON_INPUT']['csrf_token']) && is_string($GLOBALS['JSON_INPUT']['csrf_token'])) {
            $token = $GLOBALS['JSON_INPUT']['csrf_token'];
        }

        // If still empty, check headers (used by AJAX calls)
        if (empty($token)) {
            $token = $this->request->header('X-CSRF-Token') ?? $this->request->header('x-csrf-token') ?? null;
        }

        if (!is_string($token)) {
            $token = null;
        }

        if (!$token || !verify_csrf_token($token)) {
            $this->jsonResponse(false, [], "Neplatná požiadavka (CSRF).", 403);
        }
    }

    /**
     * Ensure the user has the required role. (Legacy string check)
     * What it does: Restricts access to a controller method based on a simple user role string.
     * How it does it: First calls `requireAuth()` to ensure the user is logged in. Then it checks
     * if the user's role stored in the session matches the provided $role. If it doesn't, they get a 403 error.
     */
    protected function requireRole(string|array $role): void
    {
        $this->requireAuth();

        $currentRole = $_SESSION['active_role'] ?? $_SESSION['role'] ?? '';
        if ($currentRole === 'superadmin') {
            return;
        }

        $requiredRoles = is_array($role) ? $role : [$role];
        if (in_array('admin', $requiredRoles, true) && !in_array('company_admin', $requiredRoles, true)) {
            $requiredRoles[] = 'company_admin';
        } elseif (in_array('company_admin', $requiredRoles, true) && !in_array('admin', $requiredRoles, true)) {
            $requiredRoles[] = 'admin';
        }

        if (!in_array($currentRole, $requiredRoles, true)) {
            $this->jsonResponse(false, [], "Nemáte oprávnenie na túto akciu.", 403);
        }
    }

    /**
     * Ensure the user has the required permission via RBAC.
     * What it does: Uses Role-Based Access Control (RBAC) to enforce fine-grained permissions.
     * How it does it: First ensures the user is logged in via `requireAuth()`. Then it loads
     * the `PermissionGuard` service and uses its `hasPermission()` method to check if the user
     * has the specific `$permissionKey`. Denies access with 403 if they don't.
     */
    protected function requirePermission(string $permissionKey): void
    {
        $userId = $this->requireAuth();

        $guard = $this->container->has(\App\Core\PermissionGuard::class)
            ? $this->container->get(\App\Core\PermissionGuard::class)
            : new \App\Core\PermissionGuard();
        if (!$guard->hasPermission($userId, $permissionKey)) {
            $this->jsonResponse(false, [], "Nemáte oprávnenie pre túto akciu ({$permissionKey}).", 403);
        }
    }
    /**
     * Get JSON input from the request body.
     * What it does: Safely extracts and decodes a JSON payload sent in the HTTP request body (often used in APIs).
     * How it does it: Reads the raw input stream using `php://input`. It attempts to parse it
     * using `json_decode()`. If the payload is empty or invalid JSON, it defaults to returning an empty array.
     */
    protected function getJsonInput(): array
    {
        // Read raw data from the request body
        $input = @file_get_contents('php://input');
        if ($input === false || $input === '') {
            if (!empty($GLOBALS['JSON_INPUT']) && is_array($GLOBALS['JSON_INPUT'])) {
                return $GLOBALS['JSON_INPUT'];
            }
            $input = isset($GLOBALS['RAW_INPUT']) && is_string($GLOBALS['RAW_INPUT']) ? $GLOBALS['RAW_INPUT'] : '';
        }
        if ($input === '') {
            return [];
        }

        // Convert JSON string to associative array
        $data = json_decode($input, true);
        return is_array($data) ? $data : [];
    }
}
