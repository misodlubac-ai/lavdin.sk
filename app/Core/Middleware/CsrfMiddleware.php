<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Classes\Security;
use App\Core\Http\Request;
use App\Core\Http\Response;

/**
 * Cross-Site Request Forgery (CSRF) Protection Middleware
 *
 * Enforces cryptographic anti-CSRF token verification on state-mutating HTTP methods
 * (POST, PUT, DELETE, PATCH). Resolves tokens across multiple channels:
 * form field ('csrf_token'), JSON body ('csrf_token'), and HTTP header ('X-CSRF-Token').
 *
 * Architectural Role: HTTP mutation security filter.
 * Upstream Callers:
 *   - Router (via route middleware declarations).
 *   - MiddlewarePipeline.
 * Downstream Dependencies:
 *   - Security::verifyCsrfToken(): token verification logic.
 *   - Response::json(): 403 Forbidden emission on token failure.
 */
class CsrfMiddleware implements MiddlewareInterface
{
    /**
     * Processes request through CSRF verification.
     *
     * Returns a 403 JSON Response on verification failure;
     * otherwise delegates to the downstream handler.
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
     * Evaluates anti-CSRF token for state-mutating requests.
     *
     * @param Request $request Inbound HTTP request
     * @return array{status: int, message: string}|null Rejection descriptor or null if verified/safe
     */
    public function handle(Request $request): ?array
    {
        $method = strtoupper($request->method());

        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            $token = $request->post('csrf_token')
                ?? $request->json('csrf_token')
                ?? $request->header('X-CSRF-Token')
                ?? $_SERVER['HTTP_X_CSRF_TOKEN']
                ?? ($GLOBALS['JSON_INPUT']['csrf_token'] ?? '');

            if (!is_string($token) || !Security::verifyCsrfToken($token)) {
                return ['status' => 403, 'message' => 'CSRF verification failed.'];
            }
        }

        return null;
    }
}
