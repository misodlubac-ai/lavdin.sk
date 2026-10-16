<?php

declare(strict_types=1);

namespace App\Core\Classes;

/**
 * Dotenv Environment File Parser
 *
 * Lightweight parser for root `.env` configuration files. Supports quoted values,
 * escape sequence decoding, and trailing comment stripping without external dependencies.
 *
 * Architectural Role: Low-level bootstrap environment parser.
 * Upstream Callers:
 *   - Config.php (line 36 via sacred loader invariant).
 * Downstream Dependencies:
 *   - Superglobals: $_ENV, $_SERVER.
 */
class EnvParser
{
    /**
     * Parses a .env file and populates $_ENV and $_SERVER superglobals.
     *
     * @param string $filePath Absolute path to .env file
     * @return void
     */
    public static function load(string $filePath): void
    {
        if (!file_exists($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if (strpos($line, '#') === 0 || strpos($line, '=') === false) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            if (preg_match('/^"(.*)"$/', $value, $matches)) {
                $value = str_replace(['\n', '\"', '\\\\'], ["\n", '"', '\\'], $matches[1]);
            } elseif (preg_match('/^\'(.*)\'$/', $value, $matches)) {
                $value = $matches[1];
            } else {
                // Strip inline comments starting with a space then hash for unquoted values
                $hashPos = strpos($value, ' #');
                if ($hashPos !== false) {
                    $value = substr($value, 0, $hashPos);
                }
                $value = trim($value);
            }

            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}
