<?php

namespace App\Core\Validation;

use App\Core\Validation\ValidationException;

/**
 * Data and Request Input Validator
 *
 * Provides schema validation rules (required, email, numeric, min, max, in,
 * string, integer, boolean, confirmed, array, url, date, regex, nullable, same,
 * not_in, between) for form submissions, API payloads, and internal models.
 *
 * Architectural Role: Kernel validation service.
 * Upstream Callers:
 *   - Controllers, Form processing handlers, Models.
 * Downstream Dependencies:
 *   - ValidationException: thrown by validated() on failure.
 */
class Validator
{
    /** @var array<string, mixed> Data payload under validation */
    protected array $data;
    /** @var array<string, string|array<int, string>> Field validation rules */
    protected array $rules;
    /** @var array<string, array<int, string>> Collected validation errors */
    protected array $errors = [];

    /**
     * Initializes the validator instance with input data and rule specifications.
     *
     * @param array<string, mixed> $data Input data payload
     * @param array<string, string|array<int, string>> $rules Validation rule mappings
     */
    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
    }

    /**
     * Static factory creating a new Validator instance.
     *
     * @param array<string, mixed> $data Input data payload
     * @param array<string, string|array<int, string>> $rules Validation rule mappings
     * @return self
     */
    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    /**
     * Runs all validation rules across the input data.
     *
     * @return bool True if all rules passed without errors, false otherwise
     */
    public function validate(): bool
    {
        $this->errors = [];
        foreach ($this->rules as $field => $fieldRules) {
            $rulesArray = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;
            $value = $this->data[$field] ?? null;

            foreach ($rulesArray as $rule) {
                if (empty($rule)) {
                    continue;
                }

                $params = [];
                if (strpos($rule, ':') !== false) {
                    [$ruleName, $paramString] = explode(':', $rule, 2);
                    $params = explode(',', $paramString);
                } else {
                    $ruleName = $rule;
                }

                $method = 'validate' . str_replace('_', '', ucwords($ruleName, '_'));
                if ($ruleName === 'nullable' && ($value === null || $value === '')) {
                    break;
                }
                try {
                    if (method_exists($this, $method)) {
                        if (!$this->$method($field, $value, $params)) {
                            break; // Stop validating this field on first failure
                        }
                    } else {
                        throw new \InvalidArgumentException("Pravidlo validácie '{$ruleName}' neexistuje.");
                    }
                } catch (\InvalidArgumentException $e) {
                    error_log($e->getMessage());
                    break;
                }
            }
        }
        return empty($this->errors);
    }

    /**
     * Checks if the validation failed.
     *
     * @return bool True if validation failed, false if passed
     */
    public function fails(): bool
    {
        return !$this->validate();
    }

    /**
     * Returns the array of collected validation errors.
     *
     * @return array<string, array<int, string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Returns the first error message across all invalid fields, or null if valid.
     *
     * @return string|null
     */
    public function firstError(): ?string
    {
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0];
        }
        return null;
    }

    /**
     * Validates input data and returns only validated fields or throws ValidationException.
     *
     * @throws ValidationException If validation fails
     * @return array<string, mixed> Validated field data
     */
    public function validated(): array
    {
        if ($this->fails()) {
            throw new ValidationException("Chyba validácie.", $this->errors());
        }

        $validated = [];
        foreach (array_keys($this->rules) as $field) {
            if (array_key_exists($field, $this->data)) {
                $validated[$field] = $this->data[$field];
            }
        }
        return $validated;
    }

    /**
     * Adds an error message for a specific field.
     *
     * @param string $field Invalid field name
     * @param string $message Localized error description
     * @return void
     */
    protected function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    /**
     * Validates that a required field is present and non-empty.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateRequired(string $field, mixed $value): bool
    {
        if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value))) {
            $this->addError($field, 'Toto pole je povinné.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field is formatted as a valid email address.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateEmail(string $field, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, 'Neplatný formát e-mailovej adresy.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field is numeric.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateNumeric(string $field, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!is_numeric($value)) {
            $this->addError($field, 'Hodnota musí byť číslo.');
            return false;
        }
        return true;
    }

    /**
     * Checks if a field has a specific validation rule registered.
     *
     * @param string $field Field name
     * @param string $ruleName Rule name to inspect
     * @return bool
     */
    protected function hasRule(string $field, string $ruleName): bool
    {
        if (!isset($this->rules[$field])) {
            return false;
        }
        $rulesArray = is_string($this->rules[$field]) ? explode('|', $this->rules[$field]) : $this->rules[$field];
        foreach ($rulesArray as $rule) {
            $name = strpos($rule, ':') !== false ? explode(':', $rule, 2)[0] : $rule;
            if ($name === $ruleName) {
                return true;
            }
        }
        return false;
    }

    /**
     * Validates minimum numeric value or string character length.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array<int, string> $params Rule parameters [0 => min]
     * @return bool
     */
    protected function validateMin(string $field, mixed $value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        $min = (float) $params[0];
        if (($this->hasRule($field, 'numeric') || $this->hasRule($field, 'integer')) && is_numeric($value)) {
            if ($value < $min) {
                $this->addError($field, "Hodnota musí byť aspoň {$min}.");
                return false;
            }
        } elseif (is_string($value) && mb_strlen($value) < $min) {
            $this->addError($field, "Text musí obsahovať aspoň {$min} znakov.");
            return false;
        }
        return true;
    }

    /**
     * Validates maximum numeric value or string character length.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array<int, string> $params Rule parameters [0 => max]
     * @return bool
     */
    protected function validateMax(string $field, mixed $value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        $max = (float) $params[0];
        if (($this->hasRule($field, 'numeric') || $this->hasRule($field, 'integer')) && is_numeric($value)) {
            if ($value > $max) {
                $this->addError($field, "Hodnota nesmie byť väčšia ako {$max}.");
                return false;
            }
        } elseif (is_string($value) && mb_strlen($value) > $max) {
            $this->addError($field, "Text nesmie obsahovať viac ako {$max} znakov.");
            return false;
        }
        return true;
    }

    /**
     * Validates that a field value exists within an enumerated set.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array<int, string> $params Allowed values
     * @return bool
     */
    protected function validateIn(string $field, mixed $value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!in_array((string)$value, $params, true)) {
            $this->addError($field, "Vybraná hodnota je neplatná.");
            return false;
        }
        return true;
    }

    /**
     * Validates that a field is a string data type.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateString(string $field, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!is_string($value)) {
            $this->addError($field, 'Hodnota musí byť textový reťazec.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field is an integer value.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateInteger(string $field, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            $this->addError($field, 'Hodnota musí byť celé číslo.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field is a boolean or boolean-compatible scalar (0, 1, '0', '1').
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateBoolean(string $field, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!in_array($value, [true, false, 0, 1, '0', '1'], true)) {
            $this->addError($field, 'Pole musí byť pravdivá alebo nepravdivá hodnota.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field matches its confirmation field ({field}_confirmation).
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateConfirmed(string $field, mixed $value): bool
    {
        $confirmation = $this->data[$field . '_confirmation'] ?? null;
        if ($value !== $confirmation) {
            $this->addError($field, 'Potvrdenie poľa sa nezhoduje.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field is an array data structure.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateArray(string $field, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!is_array($value)) {
            $this->addError($field, 'Hodnota musí byť pole.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field is a well-formed URL.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateUrl(string $field, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            $this->addError($field, 'Neplatný formát URL adresy.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field parses as a valid date string.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    protected function validateDate(string $field, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (strtotime((string)$value) === false) {
            $this->addError($field, 'Neplatný formát dátumu.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field matches a regular expression pattern.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array<int, string> $params Regular expression pattern [0 => pattern]
     * @return bool
     */
    protected function validateRegex(string $field, mixed $value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!preg_match($params[0], (string)$value)) {
            $this->addError($field, 'Formát poľa nie je platný.');
            return false;
        }
        return true;
    }

    /**
     * Marks a field as optional, bypassing subsequent rules when null or empty string.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool Always true
     */
    protected function validateNullable(string $field, mixed $value): bool
    {
        return true;
    }

    /**
     * Validates that a field matches the value of another field.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array<int, string> $params Target field name [0 => otherField]
     * @return bool
     */
    protected function validateSame(string $field, mixed $value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        $otherValue = $this->data[$params[0]] ?? null;
        if ($value !== $otherValue) {
            $this->addError($field, 'Hodnoty polí sa nezhodujú.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a field value does not exist within a restricted set.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array<int, string> $params Disallowed values
     * @return bool
     */
    protected function validateNotIn(string $field, mixed $value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (in_array((string)$value, $params, true)) {
            $this->addError($field, 'Vybraná hodnota je neplatná.');
            return false;
        }
        return true;
    }

    /**
     * Validates that a numeric value or string length falls within a closed range [min, max].
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array<int, string> $params Range boundaries [0 => min, 1 => max]
     * @return bool
     */
    protected function validateBetween(string $field, mixed $value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        $min = (float) $params[0];
        $max = (float) $params[1];

        if (($this->hasRule($field, 'numeric') || $this->hasRule($field, 'integer')) && is_numeric($value)) {
            if ($value < $min || $value > $max) {
                $this->addError($field, "Hodnota musí byť medzi {$min} a {$max}.");
                return false;
            }
        } elseif (is_string($value)) {
            $length = mb_strlen($value);
            if ($length < $min || $length > $max) {
                $this->addError($field, "Hodnota musí byť medzi {$min} a {$max}.");
                return false;
            }
        }
        return true;
    }
}
