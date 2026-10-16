<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Classes\SessionContext;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Middleware\MiddlewareInterface;

use function class_exists;

/**
 * Authentication Guard Middleware
 *
 * Enforces authenticated session requirements for protected routes and API endpoints.
 * Validates session state via SessionContext container service with fallback to raw $_SESSION.
 *
 * Architectural Role: Inbound HTTP security and session verification.
 * Upstream Callers:
 *   - Router (via route group or route middleware declarations).
 *   - MiddlewarePipeline.
 * Downstream Dependencies:
 *   - SessionContext: object-oriented session representation.
 *   - Response::json(): early rejection response emission.
 */
class AuthMiddleware implements MiddlewareInterface
{
    /**
     * Executes the middleware against the inbound request.
     *
     * Short-circuits with a 401/403 JSON Response if unauthenticated;
     * otherwise delegates execution to the next handler in the pipeline.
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
     * Evaluates whether the current request is authenticated.
     *
     * @param Request $request Inbound HTTP request
     * @return array{status: int, message: string}|null Rejection descriptor or null if authenticated
     */
    public function handle(Request $request): ?array
    {
        $isLoggedIn = false;
        if (isset($GLOBALS['app']) && class_exists(SessionContext::class, false)) {
            $sc = $GLOBALS['app']->get(SessionContext::class);
            if ($sc !== null) {
                $isLoggedIn = $sc->isLoggedIn;
            }
        }
        if (!$isLoggedIn) {
            $isLoggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['logged_in']);
        }

        if (!$isLoggedIn) {
            return ['status' => 401, 'message' => 'Pre túto akciu sa musíte prihlásiť.'];
        }
        return null;
    }
}
