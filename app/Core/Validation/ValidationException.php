<?php

namespace App\Core\Validation;

use Exception;

/**
 * Validation Failure Exception
 *
 * Thrown when incoming request or entity data fails validation constraints.
 * Encapsulates field-level validation errors and sets HTTP status code 422 (Unprocessable Entity).
 *
 * Architectural Role: Validation exception transport.
 * Upstream Callers:
 *   - Validator::validate(), Controllers, Services.
 * Downstream Dependencies:
 *   - ExceptionHandler (renders 422 JSON response).
 */
class ValidationException extends Exception
{
    /** @var array<string, array<int, string>> Field-level validation error messages */
    protected array $errors;

    /**
     * Initializes validation exception with descriptive message and field error mapping.
     *
     * @param string $message Exception summary message
     * @param array<string, array<int, string>> $errors Field-keyed error arrays
     */
    public function __construct(string $message, array $errors)
    {
        parent::__construct($message, 422);
        $this->errors = $errors;
    }

    /**
     * Returns the array of validation errors keyed by field.
     *
     * @return array<string, array<int, string>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
