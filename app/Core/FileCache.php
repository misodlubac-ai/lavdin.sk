<?php

declare(strict_types=1);

/**
 * Hybrid Caching Engine (APCu & File-Based Storage)
 *
 * Provides a high-performance key-value caching layer with automatic tier fallback:
 * 1. Tier 1 (In-Memory APCu): If the APCu extension is available and enabled in php.ini,
 *    values are cached in shared memory for sub-millisecond retrieval.
 * 2. Tier 2 (Hashed Flat-File Cache): If APCu is unavailable, keys are MD5-hashed and stored
 *    in partitioned 2-level directory trees (`storage/cache/data/xx/yy/<hash>.cache`) to prevent
 *    filesystem performance degradation with large key volumes.
 *
 * All file writes utilize temporary unique files followed by atomic renames to prevent
 * partial reads or race conditions during concurrent access.
 *
 * Architectural Role: Core Caching Subsystem
 * Upstream Callers:
 *   - `RequestContext`: Fast-path HTML page cache.
 *   - Services: Search engine caches, tenant configurations, localization strings.
 * Downstream Dependencies:
 *   - APCu PHP extension (optional accelerator).
 *   - Filesystem: `storage/cache/data/` directory.
 */
namespace App\Core;

use RecursiveDirectoryIterator;

use RecursiveIteratorIterator;
use function dirname;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function filter_var;
use function function_exists;
use function ini_get;
use function is_array;
use function is_dir;
use function json_decode;
use function json_encode;
use function md5;
use function mkdir;
use function rename;
use function substr;
use function time;
use function uniqid;
use function unlink;

/**
 * High-performance hybrid caching implementation with TTL expiration and atomic persistence.
 */
class FileCache
{
    /**
     * Cached absolute path to the data storage cache directory.
     *
     * @var ?string
     */
    private static ?string $cacheDir = null;

    /**
     * Memoized detection flag indicating whether APCu is loaded and active.
     *
     * @var ?bool
     */
    private static ?bool $hasApcu = null;

    /**
     * Inspect PHP runtime environment for operational APCu availability.
     *
     * Checks for function existence and verifies `apc.enabled` php.ini directive.
     * Caches the boolean result in memory to avoid repeated ini checks.
     *
     * @return bool True if APCu is ready for storage and retrieval operations
     */
    private static function checkApcu(): bool
    {
        if (self::$hasApcu === null) {
            self::$hasApcu = function_exists(function: 'apcu_store') &&
                function_exists(function: 'apcu_fetch') &&
                function_exists(function: 'apcu_delete') &&
                function_exists(function: 'apcu_clear_cache') &&
                filter_var(ini_get(option: 'apc.enabled'), FILTER_VALIDATE_BOOLEAN);
        }
        return self::$hasApcu;
    }

    /**
     * Resolve and ensure existence of the base file-cache directory.
     *
     * Automatically provisions directory structure with 0755 permissions if missing.
     *
     * @return string Absolute filesystem path to cache storage root
     */
    private static function getCacheDir(): string
    {
        if (self::$cacheDir === null) {
            $dir = dirname(path: __DIR__, levels: 2) . '/storage/cache/data';
            if (!is_dir(filename: $dir)) {
                @mkdir(directory: $dir, permissions: 0755, recursive: true);
            }
            self::$cacheDir = $dir;
        }
        return self::$cacheDir;
    }

    /**
     * Compute a partitioned 2-tier filesystem path for a cache key.
     *
     * Derives an MD5 hash of the key and distributes files into two-character
     * prefix directories (e.g. `storage/cache/data/ab/cd/abcdef...cache`)
     * to avoid directory inode limits.
     *
     * @param string $key Plaintext cache key identifier
     * @return string Fully-qualified absolute path to the cache file
     */
    private static function getFilePath(string $key): string
    {
        $hash = md5(string: $key);
        $dir = self::getCacheDir() . '/' . substr(string: $hash, offset: 0, length: 2) . '/' .
        substr(string: $hash, offset: 2, length: 2);
        if (!is_dir(filename: $dir)) {
            @mkdir(directory: $dir, permissions: 0755, recursive: true);
        }
        return "$dir/$hash.cache";
    }

    /**
     * Retrieve a value from the cache by its key.
     *
     * Checks APCu first. On file fallback, reads serialized payload, verifies
     * TTL expiration timestamp, and automatically purges expired entries.
     *
     * @param string $key Unique cache key
     * @param bool &$success Output flag indicating whether cache hit occurred
     * @return mixed Unserialized cached value on hit, or null on cache miss or expiration
     */
    public static function get(string $key, ?bool &$success = null): mixed
    {
        if (self::checkApcu() && function_exists(function: 'apcu_fetch')) {
            $success = false;
            $data = \apcu_fetch($key, $success);
            return $success ? $data : null;
        }

        $file = self::getFilePath(key: $key);
        if (!file_exists(filename: $file)) {
            $success = false;
            return null;
        }

        $content = @file_get_contents(filename: $file);
        if ($content === false) {
            $success = false;
            return null;
        }

        $data = @json_decode(json: $content, associative: true);
        if ($data === null || !is_array(value: $data)) {
            self::delete(key: $key);
            $success = false;
            return null;
        }

        if (isset($data['expiry']) && $data['expiry'] !== 0 && time() > $data['expiry']) {
            self::delete(key: $key);
            $success = false;
            return null;
        }

        $success = true;
        return $data['value'] ?? null;
    }

    /**
     * Store a value in the cache with a specified time-to-live (TTL).
     *
     * Stores in APCu if available. Otherwise, writes serialized JSON payload
     * with expiry timestamp to an atomic temporary file before renaming to target path.
     *
     * @param string $key Cache key identifier
     * @param mixed $value Value to cache (must be JSON serializable for file cache)
     * @param int $ttl Lifetime in seconds (default 3600; 0 for persistent)
     * @return void
     */
    public static function set(string $key, mixed $value, int $ttl = 3600): void
    {
        if (self::checkApcu() && function_exists(function: 'apcu_store')) {
            \apcu_store($key, $value, $ttl);
            return;
        }

        $file = self::getFilePath(key: $key);
        $data = [
            'expiry' => $ttl > 0 ? time() + $ttl : 0,
            'value' => $value
        ];

        // Use a temporary file for atomic writes
        $tmpFile = "$file." . uniqid(prefix: '', more_entropy: true) . '.tmp';
        if (@file_put_contents(filename: $tmpFile, data: json_encode(value: $data, flags: JSON_UNESCAPED_UNICODE)) !== false) {
            @rename(from: $tmpFile, to: $file);
        }
    }

    /**
     * Invalidate and remove a specific key from the cache.
     *
     * Removes from APCu memory or deletes the underlying cache file on disk.
     *
     * @param string $key Cache key to evict
     * @return void
     */
    public static function delete(string $key): void
    {
        if (self::checkApcu() && function_exists(function: 'apcu_delete')) {
            \apcu_delete($key);
            return;
        }

        $file = self::getFilePath(key: $key);
        if (file_exists(filename: $file)) {
            @unlink(filename: $file);
        }
    }

    /**
     * Completely flush all stored keys from memory and filesystem storage.
     *
     * Clears APCu user cache and recursively deletes all files and subdirectories
     * within the cache directory tree.
     *
     * @return void
     */
    public static function flush(): void
    {
        if (self::checkApcu() && function_exists(function: 'apcu_clear_cache')) {
            \apcu_clear_cache();
        }

        $dir = self::getCacheDir();
        if (is_dir(filename: $dir)) {
            $files = new RecursiveIteratorIterator(
                iterator: new RecursiveDirectoryIterator(directory: $dir, flags: RecursiveDirectoryIterator::SKIP_DOTS),
                mode: RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                @$todo($fileinfo->getRealPath());
            }
        }
    }
}
