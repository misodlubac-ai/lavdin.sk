<?php

if (!defined('IN_LAVDIN')) {
    exit;
}

if (!function_exists('e')) {
    /**
     * Safely escape a string for HTML output.
     *
     * @param mixed $value The value to escape.
     * @return string The escaped string.
     */
    function e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('attr')) {
    /**
     * Safely escape a string for HTML attributes.
     *
     * @param mixed $value The value to escape.
     * @return string The escaped string.
     */
    function attr(mixed $value): string
    {
        return e($value);
    }
}
