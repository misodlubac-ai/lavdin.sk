<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use Throwable;

use function class_exists;
use function defined;
use function sprintf;

/**
 * Global Exception and Uncaught Error Handler
 *
 * Catches unhandled Throwables throughout the request lifecycle, ensuring
 * graceful degradation and preventing raw stack trace leakage in production.
 *
 * Architectural Role: Application-wide error interception and formatting.
 * Upstream Callers:
 *   - Bootstrap (App::run) via register().
 * Downstream Dependencies:
 *   - HttpResponseException: transparently sends intentional early HTTP responses.
 *   - RequestContext: determines AJAX/API content-type requirements.
 *   - Whoops (if installed and APP_DEBUG=true): interactive debug screens.
 *   - Error views: app/Views/errors/500.php.
 */
class ExceptionHandler
{
    /**
     * Request context instance for environmental inspection.
     *
     * @var mixed
     */
    private mixed $requestContext;

    /**
     * Initializes the exception handler with optional request context.
     *
     * @param mixed $requestContext Optional RequestContext or null to resolve from $GLOBALS.
     */
    public function __construct(mixed $requestContext = null)
    {
        $this->requestContext = $requestContext ?? $GLOBALS['requestContext'] ?? null;
    }

    /**
     * Registers this handler as the default PHP uncaught exception handler.
     *
     * @return void
     */
    public function register(): void
    {
        set_exception_handler([$this, 'handle']);
    }

    /**
     * Handles an uncaught exception or fatal error.
     *
     * Dispatches responses based on exception type and runtime environment:
     * - Sends HttpResponseException payloads directly.
     * - Emits JSON for AJAX/API callers.
     * - Renders Whoops debug screens when APP_DEBUG is enabled.
     * - Displays user-friendly 500 error views in production.
     *
     * @param Throwable $e Uncaught exception or error.
     * @return void
     */
    public function handle(Throwable $e): void
    {
        // 0. Transparently send deliberate HTTP response exceptions
        if ($e instanceof HttpResponseException) {
            $e->getResponse()->send();
            exit;
        }

        // 1. Handle Fatal Errors
        http_response_code(500);

        // 2. Log the error securely
        error_log(
            sprintf(
                "[Lavdin Fatal Error] %s in %s:%d\nStack Trace:\n%s",
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getTraceAsString()
            )
        );

        // 3. Determine Context
        $isAjax = false;
        if (isset($this->requestContext) && method_exists($this->requestContext, 'isAjax')) {
            $isAjax = $this->requestContext->isAjax();
        } elseif (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
            || isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
            || isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
            $isAjax = true;
        }

        $isDebug = defined('APP_DEBUG') && APP_DEBUG;

        // 4. Whoops Integration for Debugging
        if ($isDebug && class_exists('\Whoops\Run')) {
            $whoopsClass = '\Whoops\Run';
            $whoops = new $whoopsClass();
            $whoops->allowQuit(false);
            $whoops->writeToOutput(true);

            /** @var class-string $handlerClass */
            $handlerClass = $isAjax ? '\Whoops\Handler\JsonResponseHandler' : '\Whoops\Handler\PrettyPageHandler';
            /** @var callable|object $handler */
            $handler = new $handlerClass();

            if ($isAjax && method_exists($handler, 'addTraceToOutput')) {
                $handler->addTraceToOutput(true);
            }
            $whoops->pushHandler($handler);
            $whoops->handleException($e);
            exit;
        }

        // 5. JSON Response for AJAX
        if ($isAjax || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            header('Content-Type: application/json');
            $responseData = [
                'success' => false,
                'error' => 'Celé sa to porúchalo :(',
                'message' => 'Nastala kritická chyba nezlučiteľná s chodom systému. Skúste to znova neskôr <3.'
            ];

            if ($isDebug) {
                $responseData['exception'] = $e->getMessage();
                $responseData['trace'] = $e->getTrace();
            }

            echo json_encode($responseData);
            exit;
        }

        // 6. Standard HTML Response for Web
        if (!$isDebug) {
            $errorFile = dirname(__DIR__, 2) . '/Views/errors/500.php';
            if (file_exists($errorFile)) {
                require $errorFile;
                exit;
            }
        }

        // Fallback HTML
        $output = $isDebug ?
            "<h2>Exception: " . htmlspecialchars($e->getMessage()) . "</h2>\n" .
            "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>" :
            "<div style='font-family: system-ui, sans-serif; padding: 2rem; text-align: center; color: #4b5563; background-color: #f9fafb; min-height: 100vh; display: flex; align-items: center; justify-content: center;'>
            <div>
                <h2 style='font-size: 1.5rem; font-weight: 600; margin-bottom: 1rem; color: #1f2937;'>Celé sa to porúchalo :(</h2>
                <p style='margin: 0; color: #6b7280;'>Nastala kritická chyba nezlučiteľná s chodom systému. Skúste to znova neskôr &lt;3.</p>
            </div>
        </div>";

        echo $output;
        exit;
    }
}
