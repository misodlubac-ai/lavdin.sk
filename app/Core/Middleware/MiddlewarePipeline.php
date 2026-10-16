<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Http\Request;

/**
 * Inbound HTTP Middleware Pipeline
 *
 * Implements the Onion/Pipeline design pattern for chaining and executing
 * intermediate HTTP request interceptors before invoking the final destination handler.
 *
 * Architectural Role: Middleware pipeline execution engine.
 * Upstream Callers:
 *   - Router (route execution), Bootstrap App.
 * Downstream Dependencies:
 *   - MiddlewareInterface: contract for pipeline participants.
 */
class MiddlewarePipeline
{
    /** @var array<int, MiddlewareInterface> Ordered stack of pipeline middlewares */
    private array $middlewares = [];

    /**
     * Appends a middleware instance to the pipeline queue.
     *
     * @param MiddlewareInterface $middleware Middleware instance
     * @return self
     */
    public function pipe(MiddlewareInterface $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    /**
     * Executes the queued middleware pipeline in FIFO order.
     *
     * Composes downstream handlers using array_reduce and invokes the outermost middleware.
     *
     * @param Request $request Inbound HTTP request
     * @param callable $destination Final destination handler (e.g. controller action)
     * @return mixed Response or result of pipeline execution
     */
    public function run(Request $request, callable $destination): mixed
    {
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            fn (callable $next, MiddlewareInterface $middleware) =>
            fn (Request $request) => $middleware->process($request, $next),
            $destination
        );
        return $pipeline($request);
    }
}
