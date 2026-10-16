<?php

declare(strict_types=1);

/**
 * File: app/Models/Media.php
 * Role: Domain Model and File Storage Service - Asset Ingestion, WebP Optimization, and URL Resolution
 *
 * Description:
 * Static media subsystem managing asset storage, dynamic URL generation with CDN/subdomain support,
 * automated WebP image conversion and thumbnail creation via PHP GD, secure file uploads with
 * strict MIME type inspection and malicious extension neutralization, and clean asset deletion.
 *
 * Upstream Callers:
 *   - App\Models\Employee (avatar upload, replacement, and purge on staff deletion)
 *   - App\Models\Company (hero logos, showcases, gallery photos)
 *   - App\Models\User (profile avatar uploads and rendering)
 *   - App\Models\Forum (author avatar URL resolution)
 *   - App\Controllers\Admin\AdminGalleryController (photo showcase uploads)
 *   - App\Controllers\Admin\SettingsHandlers\SettingsGalleryHandler (company gallery modifications)
 *
 * Downstream Dependencies:
 *   - PHP GD Extension (`imagecreatetruecolor`, `imagewebp`, `imagecopyresampled`, `imagejpeg`, `imagepng`)
 *   - PHP Fileinfo (`finfo_open`, `finfo_file` for robust MIME detection)
 *   - Filesystem API (`move_uploaded_file`, `mkdir`, `unlink`, `file_exists`)
 *
 * Database Tables:
 *   - None (operates as a filesystem abstraction service on the `storage/` directory)
 */

namespace App\Models;

use function defined;
use function in_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Modern Media Service Class
 *
 * Provides static utilities for resolving public asset URLs, converting raster images
 * to modern WebP formats, generating square/catalog thumbnails, and sanitizing uploaded files.
 */
class Media
{
    /**
     * Get the full URL for a media path, resolving CDN subdomains and WebP variants.
     *
     * Automatically inspects if an optimized WebP sibling file exists on disk and prefers it.
     * Handles absolute URLs, data URIs, root paths, relative storage paths, and legacy avatar filenames.
     *
     * @param string|null $path Stored asset path or filename
     * @param string|null $default Fallback URL if path is empty (default: '')
     * @return string|null Absolute URL string or default fallback
     */
    public static function getUrl(?string $path, ?string $default = ''): ?string
    {
        if (empty($path) || trim($path) === '') {
            return $default;
        }

        // If it's already an absolute URL or a data URI, return it
        if (strpos($path, 'http') === 0 || strpos($path, 'data:image') === 0) {
            return $path;
        }

        if (defined('PANEL_URL')) {
            $baseUrl = rtrim(PANEL_URL, '/');
        } else {
            $domain = defined('APP_DOMAIN') ? APP_DOMAIN : ($_SERVER['HTTP_HOST'] ?? 'lavdin.sk');
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://';
            $baseUrl = "{$protocol}panel.$domain";
        }

        // Leading slash
        if (strpos($path, '/') === 0) {
            $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
            $fullWebpPath = dirname(__DIR__, 2) . $webpPath;
            if ($path !== $webpPath && file_exists($fullWebpPath)) {
                return "$baseUrl$webpPath";
            }
            return "$baseUrl$path";
        }

        // Relative storage or assets
        if (strpos($path, 'assets/') === 0 || strpos($path, 'storage/') === 0) {
            $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
            $fullWebpPath = dirname(__DIR__, 2) . '/' . $webpPath;
            if ($path !== $webpPath && file_exists($fullWebpPath)) {
                return "$baseUrl/$webpPath";
            }
            return "$baseUrl/$path";
        }

        // Fallback for avatar filenames stored without path
        if (strpos($path, '.') !== false && strpos($path, '/') === false) {
            $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
            $fullWebpPath = dirname(__DIR__, 2) . '/storage/uploads/avatars/' . $webpPath;
            if ($path !== $webpPath && file_exists($fullWebpPath)) {
                return "$baseUrl/storage/uploads/avatars/$webpPath";
            }
            return "$baseUrl/storage/uploads/avatars/$path";
        }

        return $default;
    }

    /**
     * Specialized URL helper for company-specific media.
     *
     * Falls back to admin route prefix if base resolution is not found.
     *
     * @param string|null $path Media path
     * @param string|null $default Fallback URL (default: '')
     * @return string|null Resolved URL or admin path
     */
    public static function getCompanyUrl(?string $path, ?string $default = ''): ?string
    {
        if (empty($path) || trim($path) === '') {
            return $default;
        }

        return self::getUrl($path, null) ?? "/admin/$path";
    }

    /**
     * Get the thumbnail URL for a media path, falling back to original if thumb doesn't exist.
     *
     * Checks for the presence of a `-thumb.webp` sibling image on the local filesystem.
     *
     * @param string|null $path Original media path
     * @param string|null $default Fallback value (default: '')
     * @return string|null Thumbnail URL if found, or original media URL
     */
    public static function getThumbUrl(?string $path, ?string $default = ''): ?string
    {
        if (empty($path) || trim($path) === '') {
            return $default;
        }

        $thumbPath = preg_replace('/\.(webp|jpe?g|png)$/i', '-thumb.webp', $path);
        if ($thumbPath && $thumbPath !== $path) {
            $baseDir = dirname(__DIR__, 2);
            $checkPath = (strpos($thumbPath, 'storage/') === 0) ? "/$thumbPath" : ((strpos($thumbPath, '/') === 0) ? $thumbPath : "/storage/uploads/avatars/$thumbPath");
            if (file_exists($baseDir . $checkPath)) {
                return self::getUrl($thumbPath, $default);
            }
        }

        return self::getUrl($path, $default);
    }

    /**
     * Handle file uploads securely with MIME inspection and extension neutralization.
     *
     * Validates upload errors, inspects true binary MIME types via libmagic/finfo, enforces
     * maximum file sizes, creates target subdirectories under `storage/`, sanitizes dangerous
     * executable file extensions, moves the temp file, and triggers automatic image optimization.
     *
     * @param array<string, mixed> $file $_FILES array item
     * @param string $subfolder Destination subfolder inside storage (default: 'uploads')
     * @param array<string, mixed> $options Custom upload options (allowed_mimes, max_size)
     * @return string|false Relative web path to the uploaded file on success, or false on validation failure
     */
    public static function upload(array $file, string $subfolder = 'uploads', array $options = []): string|false
    {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $allowedMimes = $options['allowed_mimes'] ?? ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $maxSize = $options['max_size'] ?? 5 * 1024 * 1024;

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);

        if (!in_array($mime, $allowedMimes)) {
            return false;
        }

        if ($file['size'] > $maxSize) {
            return false;
        }

        $baseDir = dirname(__DIR__, 2) . '/storage/';
        $targetDir = $baseDir . trim($subfolder, '/') . '/';

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // Neutralize highly dangerous extensions to prevent arbitrary execution
        $dangerous_exts = ['php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'sh', 'cgi', 'pl', 'py', 'inc'];
        if (in_array($ext, $dangerous_exts)) {
            $ext = 'txt';
        }

        $mimeExt = match ($mime) {
            'image/png', 'image/jpeg', 'image/jpg', 'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => $ext
        };

        $filename = bin2hex(random_bytes(8)) . '_' . time() . '.' . $mimeExt;
        $targetPath = "$targetDir$filename";
        $webPath = 'storage/' . trim($subfolder, '/') . '/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            self::optimizeImage($targetPath, $mime);
            return $webPath;
        }

        return false;
    }

    /**
     * Optimize and resize an uploaded image, generating a WebP copy and thumbnail.
     *
     * Automatically scales dimensions down according to category limits (avatars: 300x300, logos: 500x500, general: 1200x1200),
     * preserves alpha transparency for PNG/WebP, encodes with quality 80, and renders a 400px thumbnail with quality 75.
     *
     * @param string $filePath Full filesystem path to image asset
     * @param string $mime Detected MIME type
     * @return void
     */
    private static function optimizeImage(string $filePath, string $mime): void
    {
        if (!function_exists('imagecreatefromjpeg')) {
            return;
        }

        $imageInfo = @getimagesize($filePath);
        if (!$imageInfo) {
            return;
        }

        [$width, $height] = $imageInfo;

        $maxWidth = 1200;
        $maxHeight = 1200;

        if (strpos($filePath, '/avatars/') !== false) {
            $maxWidth = 300;
            $maxHeight = 300;
        } elseif (strpos($filePath, '/logos/') !== false || strpos($filePath, '/companies/') !== false) {
            $maxWidth = 500;
            $maxHeight = 500;
        }

        $srcImage = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($filePath),
            'image/png' => @imagecreatefrompng($filePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
            'image/gif' => @imagecreatefromgif($filePath),
            default => false,
        };

        if (!$srcImage) {
            return;
        }

        $newWidth = $width;
        $newHeight = $height;

        if ($width > $maxWidth || $height > $maxHeight) {
            $ratio = $width / $height;
            if ($ratio > 1) {
                $newWidth = $maxWidth;
                $newHeight = (int) round($maxWidth / $ratio);
            } else {
                $newHeight = $maxHeight;
                $newWidth = (int) round($maxHeight * $ratio);
            }

            $dstImage = imagecreatetruecolor($newWidth, $newHeight);

            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($dstImage, false);
                imagesavealpha($dstImage, true);
                $transparent = imagecolorallocatealpha($dstImage, 255, 255, 255, 127);
                imagefilledrectangle($dstImage, 0, 0, $newWidth, $newHeight, $transparent);
            }

            if (@imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
                $srcImage = $dstImage;
            }
        }

        if (function_exists('imagewebp') && in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'])) {
            @imagewebp($srcImage, $filePath, 80);
        } else {
            match ($mime) {
                'image/jpeg', 'image/jpg' => @imagejpeg($srcImage, $filePath, 80),
                'image/png' => @imagepng($srcImage, $filePath, 6),
                'image/webp' => function_exists('imagewebp') ? @imagewebp($srcImage, $filePath, 80) : null,
                'image/gif' => @imagegif($srcImage, $filePath),
                default => null,
            };
        }

        // Generate catalog thumbnail
        $thumbWidth = min(400, $newWidth);
        $thumbHeight = (int) round($newHeight * ($thumbWidth / max(1, $newWidth)));
        $thumbImage = imagecreatetruecolor($thumbWidth, $thumbHeight);

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($thumbImage, false);
            imagesavealpha($thumbImage, true);
            $transparent = imagecolorallocatealpha($thumbImage, 255, 255, 255, 127);
            imagefilledrectangle($thumbImage, 0, 0, $thumbWidth, $thumbHeight, $transparent);
        }

        if (@imagecopyresampled($thumbImage, $srcImage, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $newWidth, $newHeight)) {
            $thumbPath = preg_replace('/\.(webp|jpe?g|png)$/i', '-thumb.webp', $filePath);
            if (function_exists('imagewebp')) {
                @imagewebp($thumbImage, $thumbPath, 75);
            } else {
                @imagejpeg($thumbImage, $thumbPath, 75);
            }
        }
        unset($thumbImage);

        unset($srcImage);
    }

    /**
     * Delete a media file and any associated WebP optimized sibling files.
     *
     * Validates that the path resides strictly within the `storage/` directory to prevent directory traversal.
     *
     * @param string|null $path Relative or absolute asset path
     * @return bool True if at least one file was deleted, false otherwise
     */
    public static function delete(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        // Ensure path starts correctly
        $path = ltrim($path, '/');

        if (strpos($path, 'storage/') !== 0) {
            return false;
        }

        $fullPath = dirname(__DIR__, 2) . '/' . $path;
        $deleted = false;

        if (file_exists($fullPath) && is_file($fullPath)) {
            $deleted = unlink($fullPath);
        }

        // Also ensure the webp variant is deleted to prevent orphaned files
        $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $fullPath);
        if ($fullPath !== $webpPath && file_exists($webpPath) && is_file($webpPath)) {
            $webpDeleted = unlink($webpPath);
            $deleted = $deleted || $webpDeleted;
        }

        return $deleted;
    }

    /**
     * Replace an old file with a newly uploaded file.
     *
     * First uploads and optimizes the new file; only on success does it delete the previous file.
     *
     * @param string|null $oldPath Existing file path to replace
     * @param array<string, mixed> $newFile New file item from $_FILES
     * @param string $subfolder Target storage subfolder (default: 'uploads')
     * @param array<string, mixed> $options Custom upload options
     * @return string|false New web path on success, or false on upload failure
     */
    public static function replace(?string $oldPath, array $newFile, string $subfolder = 'uploads', array $options = []): string|false
    {
        $newPath = self::upload($newFile, $subfolder, $options);
        if ($newPath) {
            if ($oldPath && $oldPath !== $newPath) {
                self::delete($oldPath);
            }
            return $newPath;
        }
        return false;
    }
}
