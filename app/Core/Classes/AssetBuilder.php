<?php

declare(strict_types=1);

namespace App\Core\Classes;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use UnexpectedValueException;

use function defined;
use function in_array;
use function is_array;

/**
 * Native PHP Asset Builder for Minification and CSS Purging
 * Optimized for high performance and low I/O overhead.
 */
class AssetBuilder
{
    private static ?array $memoizedClasses = null;
    private static ?array $safelistMap = null;

    /**
     * Resets internal cache state to prevent memory leaks in persistent environments (Swoole/RoadRunner)
     */
    public static function reset(): void
    {
        self::$memoizedClasses = null;
    }

    /**
     * Purges unused CSS using a fast tokenizing state machine.
     */
    public static function purgeAndMinifyCss(string $css, string $webRoot): string
    {
        if (trim($css) === '') {
            return '';
        }

        $usedClasses = self::getUsedClasses($webRoot);
        $usedMap = array_flip($usedClasses);

        $purged = self::purgeBlock($css, $usedMap);

        // Basic minification: Collapse newlines, tabs, and spaces safely
        $purged = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $purged);
        $purged = preg_replace('/ {2,}/', ' ', $purged);
        $purged = str_replace(
            [' {', '{ ', ' }', '} ', ': ', ' ;', '; ', ' ,', ', '],
            ['{', '{', '}', '}', ':', ';', ';', ',', ','],
            $purged
        );

        return trim($purged);
    }

    /**
     * Recursively parses and purges rules within a CSS block or media query.
     *
     * @param string $css CSS block content to process
     * @param array<string, int> $usedClasses Map of class names identified in templates
     * @return string Purged CSS content
     */
    private static function purgeBlock(string $css, array $usedClasses): string
    {
        if (empty($css)) {
            return '';
        }

        $output = '';
        $buffer = '';
        $bracketLevel = 0;

        preg_match_all('/(\/\*.*?\*\/|"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|\{|\}|[^{}"\'\/*]+|.)/s', $css, $matches);

        foreach ($matches[0] as $token) {
            if (strpos($token, '/*') === 0) {
                continue; // Ignore CSS comments
            }

            if ($token === '{') {
                $bracketLevel++;
                $buffer .= $token;
            } elseif ($token === '}') {
                $bracketLevel--;
                $buffer .= $token;

                if ($bracketLevel === 0) {
                    $block = trim($buffer);
                    $buffer = '';

                    $firstBrace = strpos($block, '{');
                    if ($firstBrace === false) {
                        continue;
                    }

                    $selector = trim(substr($block, 0, $firstBrace));

                    if (
                        strpos($selector, '@media') === 0 ||
                        strpos($selector, '@supports') === 0 ||
                        strpos($selector, '@layer') === 0
                    ) {
                        $body = substr($block, $firstBrace + 1, -1);
                        $purgedBody = self::purgeBlock($body, $usedClasses);
                        if (trim($purgedBody) !== '') {
                            $output .= "{$selector}{" . $purgedBody . "}";
                        }
                    } elseif (strpos($selector, '@keyframes') === 0 || strpos($selector, '@font-face') === 0) {
                        $output .= $block;
                    } else {
                        if (self::isSelectorUsed($selector, $usedClasses)) {
                            $output .= $block;
                        }
                    }
                }
            } else {
                $buffer .= $token;
            }
        }

        return $output . trim($buffer);
    }

    /**
     * Determines whether any class selector in a comma-separated selector string is present in template classes.
     *
     * @param string $selectorStr CSS selector expression (e.g. '.btn, .card')
     * @param array<string, int> $usedClasses Map of active class names
     * @return bool True if selector should be kept, false if unused
     */
    private static function isSelectorUsed(string $selectorStr, array $usedClasses): bool
    {
        // Fast path: pure tag or ID selectors without class dots
        if (strpos($selectorStr, '.') === false) {
            return true;
        }

        // Strip pseudo-classes
        $selectorStr = preg_replace('/:{1,2}[a-zA-Z0-9_-]+(\([^)]*\))?/', '', $selectorStr);

        $selectors = explode(',', $selectorStr);
        foreach ($selectors as $selector) {
            if (strpos($selector, '.') === false) {
                return true;
            }

            if (preg_match_all('/\.([a-zA-Z0-9_-]+)/', $selector, $matches)) {
                $classesInSelector = $matches[1];
                if (empty($classesInSelector)) {
                    return true;
                }

                $allClassesFound = true;
                foreach ($classesInSelector as $cls) {
                    if (!isset($usedClasses[$cls])) {
                        $allClassesFound = false;
                        break;
                    }
                }

                if ($allClassesFound) {
                    return true;
                }
            } else {
                return true;
            }
        }
        return false;
    }

    /**
     * Scans project files or retrieves cached class names present in application templates and scripts.
     *
     * @param string $webRoot Absolute path to public web root
     * @return array<int, string> List of extracted CSS class names
     */
    public static function getUsedClasses(string $webRoot): array
    {
        if (self::$memoizedClasses !== null) {
            return self::$memoizedClasses;
        }

        $baseDir = rtrim($webRoot, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'cache';
        $cacheFile = $baseDir . DIRECTORY_SEPARATOR . 'used_classes_v2.json';
        $timeCacheFile = $baseDir . DIRECTORY_SEPARATOR . 'used_classes_time.txt';

        $isProduction = env('APP_ENV') === 'production';
        $isDebug = filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);

        // Production trusts the cache only for the APP_VERSION it was built with,
        // so a version bump rescans views (same lifecycle as the production bundle names).
        $versionCacheFile = $baseDir . DIRECTORY_SEPARATOR . 'used_classes_version.txt';
        $appVersion = defined('APP_VERSION') ? (string) APP_VERSION : '1.0';
        $cachedVersion = file_exists($versionCacheFile) ? trim((string) @file_get_contents($versionCacheFile)) : '';
        $versionMatches = $cachedVersion === $appVersion;

        $fileCache = [];

        if (file_exists($cacheFile)) {
            $cacheContent = @file_get_contents($cacheFile);
            if ($cacheContent !== false) {
                $fileCache = json_decode($cacheContent, true) ?: [];

                $shouldUseCache = false;
                if ($isProduction && !empty($fileCache) && $versionMatches) {
                    $shouldUseCache = true;
                } elseif (!$isProduction && file_exists($timeCacheFile) && !empty($fileCache)) {
                    $lastScan = (int) @file_get_contents($timeCacheFile);
                    $timeout = $isDebug ? 60 : 300; // Boosted debug timeout to 60s to prevent constant rescans
                    if (time() - $lastScan < $timeout) {
                        $shouldUseCache = true;
                    }
                }

                if ($shouldUseCache) {
                    $classes = [];
                    foreach ($fileCache as $fileData) {
                        if (isset($fileData['classes']) && is_array($fileData['classes'])) {
                            foreach ($fileData['classes'] as $cls) {
                                $classes[$cls] = true;
                            }
                        }
                    }
                    self::$memoizedClasses = array_keys(self::applySafelist($classes));
                    return self::$memoizedClasses;
                }
            }
        }

        $classes = [];
        $allowedDirs = ['/app', '/assets/js', '/index.php'];
        $cacheModified = false;
        $seenFiles = [];

        foreach ($allowedDirs as $dir) {
            $path = rtrim($webRoot, '/\\') . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $dir), DIRECTORY_SEPARATOR);
            if (!file_exists($path)) {
                continue;
            }

            if (is_dir($path)) {
                try {
                    $files = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
                    );

                    foreach ($files as $file) {
                        if ($file->isDir()) {
                            continue;
                        }

                        $ext = $file->getExtension();
                        if (!in_array($ext, ['php', 'js', 'html'], true) || strpos($file->getPathname(), 'node_modules') !== false || strpos($file->getPathname(), 'vendor') !== false) {
                            continue;
                        }

                        $filePath = $file->getPathname();
                        $seenFiles[$filePath] = true;
                        $mtime = $file->getMTime();

                        if (!isset($fileCache[$filePath]) || $fileCache[$filePath]['mtime'] < $mtime) {
                            $fileClassesMap = [];

                            // HIGH PERFORMANCE BULK READ (Replaces slow line-by-line fgets)
                            $content = @file_get_contents($filePath);
                            if ($content !== false && $content !== '') {
                                if (preg_match_all('/[a-zA-Z0-9_-]+/', $content, $matches)) {
                                    foreach ($matches[0] as $match) {
                                        $fileClassesMap[$match] = true;
                                    }
                                }
                            }

                            $fileCache[$filePath] = [
                                'mtime' => $mtime,
                                'classes' => array_keys($fileClassesMap)
                            ];
                            $cacheModified = true;
                        }

                        foreach ($fileCache[$filePath]['classes'] as $word) {
                            $classes[$word] = true;
                        }
                    }
                } catch (UnexpectedValueException $e) {
                    error_log("AssetBuilder: Failed to read directory $path - " . $e->getMessage());
                }
            } else {
                $filePath = $path;
                $seenFiles[$filePath] = true;
                $mtime = filemtime($filePath);

                if (!isset($fileCache[$filePath]) || $fileCache[$filePath]['mtime'] < $mtime) {
                    $fileClassesMap = [];
                    $content = @file_get_contents($filePath);
                    if ($content !== false && $content !== '') {
                        if (preg_match_all('/[a-zA-Z0-9_-]+/', $content, $matches)) {
                            foreach ($matches[0] as $match) {
                                $fileClassesMap[$match] = true;
                            }
                        }
                    }

                    $fileCache[$filePath] = [
                        'mtime' => $mtime,
                        'classes' => array_keys($fileClassesMap)
                    ];
                    $cacheModified = true;
                }

                foreach ($fileCache[$filePath]['classes'] as $word) {
                    $classes[$word] = true;
                }
            }
        }

        // Remove deleted files from cache
        foreach (array_keys($fileCache) as $cachedFile) {
            if (!isset($seenFiles[$cachedFile])) {
                unset($fileCache[$cachedFile]);
                $cacheModified = true;
            }
        }

        $result = array_keys(self::applySafelist($classes));

        if ($cacheModified) {
            if (!is_dir($baseDir)) {
                @mkdir($baseDir, 0755, true);
            }

            $tempFile = tempnam($baseDir, 'classes_');
            if ($tempFile !== false && file_put_contents($tempFile, json_encode($fileCache)) !== false) {
                @chmod($tempFile, 0664);
                if (!@rename($tempFile, $cacheFile)) {
                    @unlink($tempFile);
                }
            } elseif ($tempFile !== false) {
                @unlink($tempFile);
            }
        }

        if (is_dir($baseDir)) {
            @file_put_contents($timeCacheFile, (string) time());
            if (!$versionMatches) {
                @file_put_contents($versionCacheFile, $appVersion);
            }
        }

        self::$memoizedClasses = $result;
        return $result;
    }

    /**
     * Appends framework safelist utility and state classes to prevent premature purging.
     *
     * @param array<string, bool> $classes Associative array of class names
     * @return array<string, bool> Class map merged with safelist items
     */
    private static function applySafelist(array $classes): array
    {
        if (self::$safelistMap === null) {
            $safelist = [
                'show',
                'active',
                'open',
                'collapsed',
                'collapsing',
                'fade',
                'modal-backdrop',
                'd-none',
                'd-block',
                'd-flex',
                'dropdown-menu',
                'dropdown-menu-end',
                'dropdown-item',
                'nav-link',
                'nav-item',
                'tooltip',
                'bs-tooltip-top',
                'bs-tooltip-auto',
                'bs-tooltip-bottom',
                'was-validated',
                'is-invalid',
                'is-valid',
                'toast',
                'toast-header',
                'toast-body',
                'showing',
                'carousel-item-next',
                'carousel-item-prev',
                'carousel-item-start',
                'carousel-item-end',
                'modal-open',
                'offcanvas-backdrop',
                'popover'
            ];
            self::$safelistMap = array_fill_keys($safelist, true);
        }

        return [...$classes, ...self::$safelistMap];
    }

    /**
     * Minifies JavaScript source string using JsMinifier with regex fallback.
     *
     * @param string $js Raw JavaScript string
     * @return string Minified JavaScript code
     */
    public static function minifyJs(string $js): string
    {
        if (trim($js) === '') {
            return '';
        }

        try {
            require_once __DIR__ . '/JsMinifier.php';
            return JsMinifier::minify($js, ['flaggedComments' => false]);
        } catch (\Throwable) {
            // Remove multi-line comments safely
            $js = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $js);
            // Remove single-line comments
            $js = preg_replace('/^\s*\/\/.*$/m', '', $js);
            // Remove excess empty lines
            $js = preg_replace("/(^[\r\n]*|[\r\n]+)[\s\t]*[\r\n]+/", "\n", $js);

            return trim($js);
        }
    }
}
