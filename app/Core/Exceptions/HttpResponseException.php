<?php

declare(strict_types=1);

/**
 * Early HTTP Response Interruption Exception
 *
 * Encapsulates an `App\Core\Http\Response` instance. Thrown by controllers and middleware
 * (`BaseController::jsonResponse()`, `BaseController::redirect()`) to abort further execution
 * and immediately deliver the enclosed HTTP response to the client.
 *
 * Architectural Role: Control Flow Short-Circuiting
 * Upstream Callers:
 *   - `App\Core\Classes\BaseController`: `jsonResponse()`, `redirect()`.
 *   - Controllers and API endpoints wishing to terminate execution cleanly.
 * Downstream Dependencies:
 *   - `App\Core\Http\Response`: Enclosed response object.
 *   - `App\Core\Exceptions\ExceptionHandler`: Catches and calls `$e->getResponse()->send()`.
 */
namespace App\Core\Exceptions;

use App\Core\Http\Response;
use Exception;

/**
 * Exception carrying a prepared HTTP response to immediately render and exit.
 */
class HttpResponseException extends Exception
{
    /**
     * Create a new HTTP response exception.
     *
     * @param Response $response The prepared HTTP response to emit
     */
    public function __construct(private Response $response)
    {
        parent::__construct(message: 'HTTP Response Exception');
    }

    /**
     * Get the encapsulated HTTP response object.
     *
     * @return Response
     */
    public function getResponse(): Response
    {
        return $this->response;
    }
}
