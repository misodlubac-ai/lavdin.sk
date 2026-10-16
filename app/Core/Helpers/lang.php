<?php

declare(strict_types=1);

use App\Core\Classes\Translator;

if (!function_exists('__')) {
    /**
     * Summary of __
     * @param string $key
     * @param array $replace
     * @param mixed $locale
     * @return string
     */
    function __(string $key, array $replace = [], ?string $locale = null): string
    {
        return Translator::getInstance()->translate($key, $replace, $locale);
    }
}
