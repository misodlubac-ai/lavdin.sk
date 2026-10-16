<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Http\Request;

/**
 * Middleware Contract
 *
 * Defines the standard contract for HTTP interceptor middleware in the pipeline.
 *
 * Architectural Role: HTTP middleware interface for authentication, CSRF, and RBAC guards.
 * Upstream Callers:
 *   - MiddlewarePipeline.
 * Implementations:
 *   - AuthMiddleware, CsrfMiddleware, RoleMiddleware.
 */
interface MiddlewareInterface
{
    /**
     * Process the request through this middleware.
     * Return a Response to short-circuit, or call $next($request) to continue.
     */
    public function process(Request $request, callable $next): mixed;
}
