<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Http\Request;
use App\Core\Http\Response;

use function in_array;
use function is_string;

/**
 * Role-Based Access Control (RBAC) Middleware
 *
 * Verifies that the authenticated user possesses one of the required authorization roles.
 * Normalizes role equivalence (e.g. 'company_admin' <=> 'admin') and respects
 * SessionContext simulation state ($_SESSION['simulated_role']).
 *
 * Architectural Role: HTTP authorization and role verification guard.
 * Upstream Callers:
 *   - Router (admin/merchant/customer route definitions).
 *   - MiddlewarePipeline.
 * Downstream Dependencies:
 *   - SessionContext: user session and active role context.
 *   - Response::json(): early rejection response emission.
 */
class RoleMiddleware implements MiddlewareInterface
{
    /** @var array<int, string> Permitted role identifiers */
    private array $roles;

    /**
     * Initializes the role guard with permissible role names.
     *
     * @param string ...$roles List of allowed roles (e.g. 'superadmin', 'admin', 'client')
     */
    public function __construct(string ...$roles)
    {
        $this->roles = $roles;
    }

    /**
     * Executes the role guard against the inbound request.
     *
     * Short-circuits with a 401 (unauthenticated) or 403 (unauthorized) JSON Response
     * if role requirements are not met; otherwise proceeds to the next handler.
     *
     * @param Request $request Inbound HTTP request
     * @param callable $next Downstream middleware or route handler
     * @return mixed Response instance or result of next handler
     */
    public function process(Request $request, callable $next): mixed
    {
        $result = $this->handle($request);
        if ($result !== null) {
            $statusCode = (int) ($result['status'] ?? 403);
            $message = (string) ($result['message'] ?? 'Access denied.');
            return Response::json(['success' => false, 'error' => $message], $statusCode);
        }
        return $next($request);
    }

    /**
     * Evaluates whether the current authenticated user holds a permitted role.
     *
     * @param Request $request Inbound HTTP request
     * @return array{status: int, message: string}|null Rejection descriptor or null if authorized
     */
    public function handle(Request $request): ?array
    {
        $sc = null;
        if (isset($GLOBALS['app']) && class_exists(\App\Core\Classes\SessionContext::class, false)) {
            $sc = $GLOBALS['app']->get(\App\Core\Classes\SessionContext::class);
        }

        $isLoggedIn = ($sc !== null && $sc->isLoggedIn) || !empty($_SESSION['user_id']) || !empty($_SESSION['logged_in']);
        if (!$isLoggedIn) {
            return ['status' => 401, 'message' => 'Pre túto akciu sa musíte prihlásiť.'];
        }

        $role = $sc !== null ? $sc->role : ($_SESSION['simulated_role'] ?? $_SESSION['role'] ?? null);

        $allowedRoles = $this->roles;
        if (in_array('company_admin', $allowedRoles, true) && !in_array('admin', $allowedRoles, true)) {
            $allowedRoles[] = 'admin';
        } elseif (in_array('admin', $allowedRoles, true) && !in_array('company_admin', $allowedRoles, true)) {
            $allowedRoles[] = 'company_admin';
        }

        if (!is_string($role) || !in_array($role, $allowedRoles, true)) {
            return ['status' => 403, 'message' => 'Nemáte oprávnenie na túto akciu.'];
        }

        return null;
    }
}
