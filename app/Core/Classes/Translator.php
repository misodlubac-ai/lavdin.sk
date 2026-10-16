<?php

declare(strict_types=1);

namespace App\Core\Classes;

use function is_array;
use function is_string;

/**
 * Localization and internationalization translation manager.
 *
 * Implements a singleton pattern, supporting session/cookie locale persistence,
 * JSON and PHP translation dictionaries, and parameterized message string interpolation.
 */
class Translator
{
    private static ?Translator $instance = null;
    private string $defaultLocale = 'sk';
    private string $currentLocale = 'sk';
    private array $loadedTranslations = [];

    /**
     * Initializes the translator instance with the active session or cookie locale.
     */
    private function __construct()
    {
        $rawLocale = $_SESSION['locale'] ?? $_COOKIE['locale'] ?? $this->defaultLocale;
        $this->currentLocale = $this->sanitizeLocale(is_string($rawLocale) ? $rawLocale : $this->defaultLocale);
    }

    /**
     * Returns the singleton instance of the Translator.
     *
     * @return self Singleton instance
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Validates and sanitizes a locale string, falling back to default if unsupported.
     *
     * @param string|null $locale Target locale identifier (e.g. 'sk', 'en')
     * @return string Sanitized valid locale code
     */
    private function sanitizeLocale(?string $locale): string
    {
        if (!is_string($locale) || !preg_match('/^[a-z]{2}(?:_[A-Z]{2})?$/', $locale)) {
            return $this->defaultLocale;
        }
        $langDir = dirname(__DIR__, 2) . '/Lang';
        $jsonPath = "{$langDir}/{$locale}.json";
        $phpPath = "{$langDir}/{$locale}.php";
        if (!is_file($jsonPath) && !is_file($phpPath)) {
            return $this->defaultLocale;
        }
        return $locale;
    }

    /**
     * Updates the current active locale and persists it in session and cookie storage.
     *
     * @param string $locale New locale identifier
     * @return void
     */
    public function setLocale(string $locale): void
    {
        $safeLocale = $this->sanitizeLocale($locale);
        $this->currentLocale = $safeLocale;
        $_SESSION['locale'] = $safeLocale;
        if (!headers_sent()) {
            $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
                || isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
            setcookie('locale', $safeLocale, [
                'expires'  => time() + 86400 * 30,
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /**
     * Retrieves the current active locale identifier.
     *
     * @return string Active locale code
     */
    public function getLocale(): string
    {
        return $this->currentLocale;
    }

    /**
     * Translates a message key into the localized text with placeholder replacement.
     *
     * @param string $key Translation dictionary key
     * @param array<string, mixed> $replace Associative map of :placeholder => replacement pairs
     * @param string|null $locale Optional specific locale override
     * @return string Localized and formatted translation string
     */
    public function translate(string $key, array $replace = [], ?string $locale = null): string
    {
        $locale = $this->sanitizeLocale($locale ?? $this->currentLocale);

        if (!isset($this->loadedTranslations[$locale])) {
            $this->loadTranslations($locale);
        }

        $translation = $this->loadedTranslations[$locale][$key] ?? $key;

        if (empty($replace)) {
            return $translation;
        }

        foreach ($replace as $placeholder => $value) {
            $translation = str_replace(":$placeholder", (string)$value, $translation);
        }

        return $translation;
    }

    /**
     * Loads translation definitions from JSON and PHP dictionary files for a given locale.
     *
     * @param string $locale Locale identifier to load
     * @return void
     */
    private function loadTranslations(string $locale): void
    {
        $locale = $this->sanitizeLocale($locale);
        $langDir = realpath(dirname(__DIR__, 2) . '/Lang') ?: (dirname(__DIR__, 2) . '/Lang');
        $jsonPath = "{$langDir}/{$locale}.json";
        $phpPath = "{$langDir}/{$locale}.php";

        $translations = [];

        if (is_file($jsonPath)) {
            $content = file_get_contents($jsonPath);
            $decoded = is_string($content) ? json_decode($content, true) : null;
            if (is_array($decoded)) {
                $translations = [...$translations, ...$decoded];
            }
        }

        if (is_file($phpPath)) {
            $phpTrans = require $phpPath;
            if (is_array($phpTrans)) {
                $translations = [...$translations, ...$phpTrans];
            }
        }

        $this->loadedTranslations[$locale] = $translations;
    }

    /**
     * Returns the complete dictionary of loaded translations for a locale.
     *
     * @param string|null $locale Optional specific locale override
     * @return array<string, string> Complete translation key-value map
     */
    public function getAllTranslations(?string $locale = null): array
    {
        $locale = $this->sanitizeLocale($locale ?? $this->currentLocale);
        if (!isset($this->loadedTranslations[$locale])) {
            $this->loadTranslations($locale);
        }
        return $this->loadedTranslations[$locale];
    }
}
