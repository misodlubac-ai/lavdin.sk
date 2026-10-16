<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Classes\BaseController;
use App\Core\Exceptions\HttpResponseException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Middleware\CsrfMiddleware;
use App\Core\Middleware\MiddlewareInterface;
use App\Core\Middleware\MiddlewarePipeline;
use App\Core\Middleware\RoleMiddleware;
use ReflectionFunction;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionNamedType;

use function array_key_exists;
use function call_user_func_array;
use function count;
use function is_array;
use function is_string;

/**
 * Modern HTTP Request Router and Dispatcher
 *
 * Provides expressive route registration (GET, POST, PUT, DELETE, ANY), route groups
 * with shared URL prefixes and middleware stacks, URI parameter extraction ({param}),
 * reflection-based controller dependency injection, and middleware pipeline execution.
 *
 * Architectural Role: HTTP dispatch and routing subsystem.
 * Upstream Callers:
 *   - Bootstrap App (App::run) via dispatch().
 *   - Route definition files (app/Core/routes.php).
 * Downstream Dependencies:
 *   - MiddlewarePipeline: executes interceptors (Auth, CSRF, Role).
 *   - Controllers: instantiates controllers and executes target actions.
 *   - Request / Response: parses request and emits response.
 */
class Router
{
    /** @var array<int, array{method: string, path: string, handler: mixed, middleware: array}> Registered route definitions */
    private array $routes = [];
    /** @var array<int, array{prefix?: string, middleware?: string|array}> Active group attribute stack */
    private array $groupStack = [];
    /** @var array<int, int> Indices of most recently added routes for middleware chaining */
    private array $lastAddedIndices = [];

    /**
     * Initializes the router with an optional dependency injection container.
     *
     * @param mixed $container Service container instance (e.g. SimpleContainer/App)
     */
    public function __construct(private mixed $container = null)
    {
    }

    /**
     * Creates a route group sharing common attributes such as path prefix and middleware.
     *
     * @param array{prefix?: string, middleware?: string|array} $attributes Group configuration attributes
     * @param callable $callback Callback receiving this Router instance
     * @return void
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    /**
     * Registers a GET route.
     *
     * @param string $path Route path pattern
     * @param mixed $handler Controller callable or [Controller::class, 'method']
     * @return self
     */
    public function get(string $path, mixed $handler): self
    {
        $this->lastAddedIndices = [];
        return $this->addRoute('GET', $path, $handler);
    }

    /**
     * Registers a POST route.
     *
     * @param string $path Route path pattern
     * @param mixed $handler Controller callable or [Controller::class, 'method']
     * @return self
     */
    public function post(string $path, mixed $handler): self
    {
        $this->lastAddedIndices = [];
        return $this->addRoute('POST', $path, $handler);
    }

    /**
     * Registers a PUT route.
     *
     * @param string $path Route path pattern
     * @param mixed $handler Controller callable or [Controller::class, 'method']
     * @return self
     */
    public function put(string $path, mixed $handler): self
    {
        $this->lastAddedIndices = [];
        return $this->addRoute('PUT', $path, $handler);
    }

    /**
     * Registers a DELETE route.
     *
     * @param string $path Route path pattern
     * @param mixed $handler Controller callable or [Controller::class, 'method']
     * @return self
     */
    public function delete(string $path, mixed $handler): self
    {
        $this->lastAddedIndices = [];
        return $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Registers a route responding to GET, POST, PUT, and DELETE methods.
     *
     * @param string $path Route path pattern
     * @param mixed $handler Controller callable or [Controller::class, 'method']
     * @return self
     */
    public function any(string $path, mixed $handler): self
    {
        $this->lastAddedIndices = [];
        $this->addRoute('GET', $path, $handler);
        $this->addRoute('POST', $path, $handler);
        $this->addRoute('PUT', $path, $handler);
        return $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Attaches middleware to the most recently registered route(s).
     *
     * @param string|array $middleware Middleware identifier or array of middleware
     * @return self
     */
    public function middleware(string|array $middleware): self
    {
        $middleware = (array) $middleware;
        foreach ($this->lastAddedIndices as $idx) {
            if (isset($this->routes[$idx])) {
                $this->routes[$idx]['middleware'] = [
                    ...$this->routes[$idx]['middleware'] ?? [],
                    ...$middleware
                ];
            }
        }
        return $this;
    }

    /**
     * Compiles route configuration with active group attributes and appends to route table.
     *
     * @param string $method HTTP method
     * @param string $path Relative route path
     * @param mixed $handler Route handler
     * @return self
     */
    private function addRoute(string $method, string $path, mixed $handler): self
    {
        $prefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $group) {
            $prefix .= $group['prefix'] ?? '';
            if (isset($group['middleware'])) {
                $groupMiddleware = [...$groupMiddleware, ...(array) $group['middleware']];
            }
        }

        $fullPath = "$prefix$path";
        $fullPath = rtrim($fullPath, '/');
        if ($fullPath === '') {
            $fullPath = '/';
        }

        $this->routes[] = [
            'method' => $method,
            'path' => $fullPath,
            'handler' => $handler,
            'middleware' => $groupMiddleware
        ];

        $this->lastAddedIndices[] = count($this->routes) - 1;

        return $this;
    }

    /**
     * Matches the incoming HTTP request against registered routes and dispatches execution.
     *
     * Evaluates exact and parameterized URI patterns ({param}), extracts path variables,
     * sets request attributes, and executes the matched route handler pipeline.
     *
     * @param Request $request Inbound HTTP request
     * @return bool True if a route was matched and dispatched, false otherwise
     */
    public function dispatch(Request $request): bool
    {
        $uri = $request->uri();
        $method = $request->method();

        $path = parse_url($uri, PHP_URL_PATH) ?? '/';
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }

        $handler = null;
        $params = [];
        $middlewares = [];

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $routePath = $route['path'];

            if ($routePath === $path) {
                $handler = $route['handler'];
                $middlewares = $route['middleware'] ?? [];
                break;
            }

            if (str_contains($routePath, '{')) {
                $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<\1>[^/]+)', $routePath);
                $pattern = "#^$pattern\$#";

                if (preg_match($pattern, $path, $matches)) {
                    $handler = $route['handler'];
                    $middlewares = $route['middleware'] ?? [];
                    foreach ($matches as $key => $value) {
                        if (is_string($key)) {
                            $params[$key] = $value;
                            $request->setAttribute($key, $value);
                        }
                    }
                    break;
                }
            }
        }

        if ($handler) {
            return $this->executeHandler($handler, $params, $middlewares, $request);
        }

        return false;
    }

    /**
     * Executes the matched route handler wrapped in middleware pipeline and output buffering.
     *
     * Resolves controller instances from container, binds reflection-based arguments,
     * captures HttpResponseException or echoed string buffers, and emits final response.
     *
     * @param mixed $handler Controller callable or [Controller::class, 'method']
     * @param array<string, mixed> $params Extracted URI path parameters
     * @param array<int, string|MiddlewareInterface> $middlewares Attached route middlewares
     * @param Request $request Inbound HTTP request
     * @return bool True if handler completed, false if handler signature invalid
     */
    private function executeHandler(mixed $handler, array $params, array $middlewares, Request $request): bool
    {
        $container = $this->container ?? $GLOBALS['app'] ?? null;

        if (!class_exists(MiddlewarePipeline::class, false)) {
            $mpFile = dirname(__DIR__) . '/Middleware/MiddlewarePipeline.php';
            if (file_exists($mpFile)) {
                require_once $mpFile;
            }
        }

        $pipeline = new MiddlewarePipeline();
        $legacyStopped = false;

        // Execute middleware pipeline
        foreach ($middlewares as $mw) {
            $middlewareInstance = null;
            if (is_string($mw)) {
                // Parse middleware string: 'auth', 'role:admin', 'role:admin,superadmin', 'csrf'
                $mwParts = explode(':', $mw, 2);
                $mwName = $mwParts[0];
                $mwParams = isset($mwParts[1]) ? explode(',', $mwParts[1]) : [];

                $middlewareInstance = match ($mwName) {
                    'auth' => new AuthMiddleware(),
                    'role' => new RoleMiddleware(...$mwParams),
                    'csrf' => new CsrfMiddleware(),
                    default => null,
                };
            } elseif ($mw instanceof MiddlewareInterface) {
                $middlewareInstance = $mw;
            }

            if ($middlewareInstance) {
                if ($middlewareInstance instanceof MiddlewareInterface) {
                    $pipeline->pipe($middlewareInstance);
                }
            }
        }

        $destination = function (Request $request) use ($handler, $params, $container) {
            $result = null;
            if (is_array($handler) && count($handler) === 2) {
                [$controllerClass, $action] = $handler;

                // Ensure BaseController and SimpleContainer are loaded (global classes needed by namespaced controllers)
                if (!class_exists('BaseController', false)) {
                    $bcFile = dirname(__DIR__) . '/Classes/BaseController.php';
                    if (file_exists($bcFile)) {
                        require_once $bcFile;
                    }
                }
                if (!class_exists('SimpleContainer', false)) {
                    $scFile = dirname(__DIR__) . '/Classes/SimpleContainer.php';
                    if (file_exists($scFile)) {
                        require_once $scFile;
                    }
                }

                $controller = new $controllerClass($container);

                if (method_exists($controller, $action)) {
                    $reflection = new ReflectionMethod($controller, $action);
                    $resolvedArgs = $this->resolveArgs($reflection, $params, $request);

                    ob_start();
                    try {
                        $result = $controller->$action(...$resolvedArgs);
                    } catch (HttpResponseException $e) {
                        $result = $e->getResponse();
                    }
                    $buffered = ob_get_clean();

                    if (!$result instanceof Response && $buffered !== '') {
                        $result = new Response($buffered . (is_string($result) ? $result : ''));
                    }
                }
            } elseif (is_callable($handler)) {
                $reflection = new ReflectionFunction($handler);
                $resolvedArgs = $this->resolveArgs($reflection, $params, $request);

                ob_start();
                try {
                    $result = call_user_func_array($handler, $resolvedArgs);
                } catch (HttpResponseException $e) {
                    $result = $e->getResponse();
                }
                $buffered = ob_get_clean();

                if (!$result instanceof Response && $buffered !== '') {
                    $result = new Response($buffered . (is_string($result) ? $result : ''));
                }
            } else {
                return false;
            }
            return $result ?? true;
        };

        $result = $pipeline->run($request, $destination);

        if ($result === false) {
            return false;
        }

        if ($result instanceof Response) {
            $result->send();
        } elseif (is_string($result)) {
            new Response($result)->send();
        } elseif (is_array($result)) {
            Response::json($result)->send();
        } elseif ($result === true) {
            if (!headers_sent() && class_exists(Response::class)) {
                $durationMs = Response::calculateDuration();
                header("Server-Timing: total;dur={$durationMs}");
                Response::logSlowRequest($durationMs);
            }
        }

        return true;
    }

    /**
     * Resolves parameter arguments for a controller action or closure using reflection.
     *
     * Supports named route parameters with automatic scalar type coercion,
     * Request object injection, and container-based service dependency injection.
     *
     * @param ReflectionFunctionAbstract $reflection Target function or method reflection
     * @param array<string, mixed> $params Extracted URI route parameters
     * @param Request $request Inbound HTTP request
     * @return array<int, mixed> Resolved arguments ready for invocation
     */
    private function resolveArgs(ReflectionFunctionAbstract $reflection, array $params, Request $request): array
    {
        $args = [];
        $positionalParams = array_values($params);
        $paramIndex = 0;
        $container = $this->container ?? $GLOBALS['app'] ?? null;

        foreach ($reflection->getParameters() as $param) {
            $name = $param->getName();
            $type = $param->getType();

            if (array_key_exists($name, $params)) {
                $value = $params[$name];
                if ($type instanceof ReflectionNamedType && $type->isBuiltin()) {
                    $typeName = $type->getName();
                    if ($typeName === 'int') {
                        $value = (int) $value;
                    } elseif ($typeName === 'float') {
                        $value = (float) $value;
                    } elseif ($typeName === 'bool') {
                        $value = (bool) $value;
                    }
                }
                $args[] = $value;
                // Also advance the positional index if we matched by name, just in case
                $paramIndex++;
            } elseif ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $className = ltrim($type->getName(), '\\');
                if ($className === Request::class) {
                    $args[] = $request;
                } else {
                    $resolvedService = null;
                    if ($container !== null && method_exists($container, 'get')) {
                        try {
                            $resolvedService = $container->get($className);
                        } catch (\Throwable) {
                            $resolvedService = null;
                        }
                    }
                    $args[] = $resolvedService ?? ($param->isDefaultValueAvailable() ? $param->getDefaultValue() : null);
                }
            } elseif (array_key_exists($paramIndex, $positionalParams)) {
                // Fallback to positional arguments for legacy controllers
                $value = $positionalParams[$paramIndex];
                if ($type instanceof ReflectionNamedType && $type->isBuiltin()) {
                    $typeName = $type->getName();
                    if ($typeName === 'int') {
                        $value = (int) $value;
                    } elseif ($typeName === 'float') {
                        $value = (float) $value;
                    } elseif ($typeName === 'bool') {
                        $value = (bool) $value;
                    }
                }
                $args[] = $value;
                $paramIndex++;
            } else {
                $args[] = $param->isDefaultValueAvailable() ? $param->getDefaultValue() : null;
            }
        }
        return $args;
    }
}
