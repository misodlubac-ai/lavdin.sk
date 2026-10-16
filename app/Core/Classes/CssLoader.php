<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\AssetBuilder;

use function defined;
use function in_array;
use function sprintf;

/**
 * Dynamic CSS stylesheet manager, bundle compiler, and asset injector.
 *
 * Coordinates core styles, route-specific stylesheets, component lazily-loaded CSS,
 * asset bundling via AssetBuilder, relative URL rebasing, and preload link tags.
 */
class CssLoader
{
    private array $preloads = [];
    private array $styles = [];
    private array $lazyStyles = [];
    private array $vendorStyles = [];
    private bool $isDashboardContext = false;
    private array $bundleCache = [];
    private string $webRoot;

    private const array CORE = [
        '/assets/css/bootstrap.min.css',
        '/assets/css/base/variables.css',
        '/assets/css/base/fontsawesome.min.css',
        '/assets/css/core/tokens.css',
        '/assets/css/core/utilities.css',
        '/assets/css/core/animations.css',
        '/assets/css/core/modern_core.css',
        '/assets/css/core/main.css',
        '/assets/css/core/portal_ui.css',
        '/assets/css/design-system.css',
        '/assets/css/micro-animations.css'
    ];

    private const array COMPONENTS = [
        '/assets/css/components/loader.css',
        '/assets/css/components/sidebar.css',
        '/assets/css/components/navbar.css',
        '/assets/css/components/header.css',
        '/assets/css/components/forms.css'
    ];

    private const array LAZY_COMPONENTS = [
        '/assets/css/components/modals.css',
        '/assets/css/components/tables.css'
    ];

    public const array BOOKING = [
        '/assets/css/booking/booking_theme.css',
        '/assets/css/booking/booking_layout.css',
        '/assets/css/booking/booking_components.css',
        '/assets/css/booking/booking_animations.css'
    ];

    public const array BOOKING_STYLES = self::BOOKING;

    /**
     * Initializes the CSS loader with asset versioning and registers default core stylesheets.
     *
     * @param string $version Cache-busting asset version string
     * @param bool $loadCore Whether to automatically load base core stylesheets (defaults to true)
     */
    public function __construct(private string $version, bool $loadCore = true)
    {
        $this->webRoot = dirname(__DIR__, 3);

        if ($loadCore) {
            foreach (self::CORE as $file) {
                $this->addPreload($file);
                $this->addStyle($file, 'core');
            }

            $this->addPreload('/assets/css/components/loader.css');
            foreach (self::COMPONENTS as $file) {
                if ($file === '/assets/css/components/sidebar.css' && !empty($GLOBALS['is_android_app'])) {
                    $this->addStyle('/assets/css/components/sidebar-android.css', 'core_components');
                } else {
                    $this->addStyle($file, 'core_components');
                }
            }

            foreach (self::LAZY_COMPONENTS as $file) {
                $this->addLazyStyle($file, 'lazy_components');
            }

            $this->addLazyStyle('/assets/css/components/footer.css', 'lazy_components');
        }
    }

    /**
     * Registers a third-party vendor stylesheet and automatically schedules high-priority preload.
     *
     * @param string $path Path or CDN URL of the vendor stylesheet
     * @return void
     */
    public function addVendorStyle(string $path): void
    {
        if (!in_array($path, $this->vendorStyles, true)) {
            $this->vendorStyles[] = $path;
            $this->addPreload($path);
        }
    }

    /**
     * Adds an asset path to the HTML head preload queue.
     *
     * @param string $path Asset URI or path
     * @param string $as Preload target resource type (defaults to 'style')
     * @return void
     */
    public function addPreload(string $path, string $as = 'style'): void
    {
        if (!isset($this->preloads[$path])) {
            $this->preloads[$path] = $as;
        }
    }

    /**
     * Registers a synchronous stylesheet file into a specific asset bundle.
     *
     * @param string $path Relative path to CSS stylesheet
     * @param string $bundle Bundle identifier (defaults to 'general')
     * @return void
     */
    public function addStyle(string $path, string $bundle = 'general'): void
    {
        if (!isset($this->styles[$bundle])) {
            $this->styles[$bundle] = [];
        }
        if (!in_array($path, $this->styles[$bundle], true)) {
            $this->styles[$bundle][] = $path;
        }
    }

    /**
     * Registers an asynchronously/deferred loaded stylesheet into a lazy bundle.
     *
     * @param string $path Relative path to CSS stylesheet
     * @param string $bundle Lazy bundle identifier (defaults to 'general_lazy')
     * @return void
     */
    public function addLazyStyle(string $path, string $bundle = 'general_lazy'): void
    {
        if (!isset($this->lazyStyles[$bundle])) {
            $this->lazyStyles[$bundle] = [];
        }
        if (!in_array($path, $this->lazyStyles[$bundle], true)) {
            $this->lazyStyles[$bundle][] = $path;
        }
    }

    /**
     * Registers all specialized booking calendar and workflow stylesheets into a bundle.
     *
     * @param string $bundle Target bundle identifier (defaults to 'state_booking')
     * @return void
     */
    public function addBookingStyles(string $bundle = 'state_booking'): void
    {
        foreach (self::BOOKING as $file) {
            $this->addStyle($file, $bundle);
        }
    }

    /**
     * Returns the complete list of default booking subsystem stylesheet paths.
     *
     * @return array<int, string> List of booking CSS stylesheet paths
     */
    public static function getBookingStyles(): array
    {
        return self::BOOKING;
    }

    /**
     * Inspects route context flags and registers corresponding page and role stylesheets.
     *
     * @param array<string, mixed> $context Page routing, user role, and session flags map
     * @return void
     */
    public function route(array $context): void
    {
        $role = $context['role'] ?? 'guest';

        $is_logged_in = !empty($context['is_logged_in']);
        $is_tenant_page = !empty($context['is_tenant_page']);
        $is_forum_page = !empty($context['is_forum_page']);
        $is_katalog_page = !empty($context['is_katalog_page']);

        $this->isDashboardContext = $is_logged_in || !empty($context['is_auth_page']);
        $is_dashboard_ui = empty($context['is_tenant_page']) || !empty($context['is_admin_on_own_page']);

        if ($is_logged_in) {
            $this->addPreload('/assets/css/dashboard/dashboard.css');
            $this->addStyle('/assets/css/dashboard/dashboard.css', 'dashboard_core');
        }

        if (!empty($context['is_root_index'])) {
            $this->addPreload('/assets/images/kampan/web-schema.webp', 'image');
        }

        if (!empty($context['is_service_detail_page'])) {
            $this->addPreload('/assets/css/pages/service_detail.css');
            $this->addVendorStyle('/assets/css/pages/service_detail.css');
        }

        if (!empty($context['is_profile_page'])) {
            $this->addLazyStyle('/assets/css/components/profile.css', 'profile');
        }

        if (!empty($context['is_chat_page'])) {
            $this->addLazyStyle('/assets/css/dashboard/chat_reborn.css', 'chat');
        }

        if (!empty($context['is_superadmin_settings'])) {
            $this->addLazyStyle('/assets/css/dashboard/superadmin_settings.css', 'superadmin');
        }

        if (strpos($_SERVER['REQUEST_URI'] ?? '', 'analytics') !== false && !empty($context['is_logged_in'])) {
            $this->addLazyStyle('/assets/css/dashboard/analytics.css', 'analytics');
        }

        if (!empty($context['is_landing_page']) || !empty($context['is_gdpr_page'])) {
            $this->addStyle('/assets/css/lavdin.css', 'state_landing');
            $this->addStyle('/assets/css/pages/landing.css', 'state_landing');
            $this->addStyle('/assets/css/pages/landing_extra.css', 'state_landing');
            $this->addStyle('/assets/css/pages/landing_modern.css', 'state_landing');
        }

        if (!empty($context['is_special_deals_page'])) {
            $this->addStyle('/assets/css/pages/web_offer.css', 'state_specialoffers');
        }

        if (!empty($context['is_gdpr_page'])) {
            $this->addStyle('/assets/css/pages/gdpr_pages.css', 'state_gdpr');
        }

        if (!empty($context['is_katalog_page'])) {
            $this->addVendorStyle('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
            $this->addStyle('/assets/css/pages/lavdin_katalog.css', 'state_landing');
        }

        if (!empty($context['is_google_campaign'])) {
            $this->addStyle('/assets/css/lavdin.css', 'state_campaign');
        }

        if ($this->isDashboardContext && $is_logged_in && $is_dashboard_ui) {
            $this->addStyle('/assets/css/dashboard/dashboard_core.css', 'dashboard_core');

            switch ($role) {
                case 'company_admin':
                case 'admin':
                case 'superadmin':
                    if ($role === 'superadmin') {
                        $this->addStyle('/assets/css/dashboard/superadmin-dashboard.css', 'role_superadmin');
                    }
                    $this->addStyle('/assets/css/dashboard/admin_index.css', 'role_company_admin');
                    $this->addLazyStyle('/assets/css/dashboard/dashboard_enhancements.css', 'role_company_admin');
                    $this->addLazyStyle('/assets/css/dashboard/admin_settings.css', 'role_company_admin');
                    $this->addLazyStyle('/assets/css/dashboard/admin_hours.css', 'role_company_admin');
                    $this->addLazyStyle('/assets/css/dashboard/reservations.css', 'role_company_admin');
                    $this->addLazyStyle('/assets/css/dashboard/fast_setup.css', 'role_company_admin');
                    $this->addStyle('/assets/css/dashboard/personal_profile.css', 'role_company_admin');
                    break;

                case 'employee':
                    $this->addStyle('/assets/css/dashboard/employee-dashboard.css', 'role_employee');
                    $this->addStyle('/assets/css/dashboard/employee_profile.css', 'role_employee');
                    $this->addLazyStyle('/assets/css/dashboard/reservations.css', 'role_employee');
                    break;

                case 'user':
                    $this->addStyle('/assets/css/dashboard/client_dashboard.css', 'role_user');
                    $this->addStyle('/assets/css/dashboard/user_index.css', 'role_user');
                    $this->addLazyStyle('/assets/css/dashboard/favorites.css', 'role_user');
                    break;
            }
        }

        if (!empty($context['is_users_manager_page'])) {
            $this->addLazyStyle('/assets/css/dashboard/superadmin_users.css', 'role_superadmin');
        }

        if (!empty($context['is_superadmin_categories'])) {
            $this->addStyle('/assets/css/dashboard/superadmin_categories.css', 'role_superadmin');
        }

        if (!empty($context['is_superadmin_roles'])) {
            $this->addStyle('/assets/css/dashboard/superadmin_roles.css', 'role_superadmin');
        }

        if (!empty($context['is_booking_page'])) {
            $this->addBookingStyles('state_booking');
        }

        if (!empty($context['is_tenant_page'])) {
            // We now have a unified theme architecture
            $this->addStyle('/assets/css/components/theme-unified.css', 'theme_unified');
            $this->addLazyStyle('/assets/css/components/gallery.css', 'theme_unified');
        }



        if (!empty($context['is_auth_page'])) {
            $this->addStyle('/assets/css/pages/auth_reborn.css', 'state_auth');
        }

        if (!empty($context['is_register_page'])) {
            $this->addStyle('/assets/css/pages/auth_register.css', 'state_auth');
        }

        if (!empty($context['is_forum_page'])) {
            $this->addVendorStyle('/assets/css/pages/forum_reborn.css');
        }

        if ($is_logged_in && ($is_tenant_page === false || !empty($context['is_admin_on_own_page']))) {
            $this->addLazyStyle('/assets/css/tutorial.css', 'dashboard_core');
        }

        if (!empty($context['is_admin_on_own_page'])) {
            $this->addStyle('/assets/css/core/inline_ui.css', 'inline_ui');
        }

        if (
            (!($context['is_fast_setup_page'] ?? false)) &&
            (!($context['is_booking_page'] ?? false)) &&
            ($is_logged_in ?? false)
        ) {
            $this->addVendorStyle('/assets/css/base/cropper.min.css');
        }

        // Global styles
        $this->addLazyStyle('/assets/css/cookies.css', 'general_lazy');

        // External styles
        // Google fonts are now loaded directly in head.php for better performance

        if (!($context['is_logged_in'] ?? false) && !empty($context['is_root_index']) && empty($context['is_tenant_page'])) {
            $this->addLazyStyle('/assets/css/components/support_chat_widget.css', 'state_landing');
        }

        if (!empty($context['is_support_inbox_page'])) {
            $this->addLazyStyle('/assets/css/dashboard/support_inbox.css', 'support_inbox');
        }
    }

    /**
     * Combines, purges, and minifies a list of CSS files into a cached disk bundle.
     *
     * @param array<int, string> $files List of relative stylesheet file paths
     * @param string $prefix Bundle file cache prefix
     * @return string|false Public URL of the bundled file, or false on error/empty
     */
    private function bundleAndMinify(array $files, string $prefix)
    {
        if (empty($files)) {
            return false;
        }

        $signatureHash = md5(implode('|', $files));
        $cacheKey = "{$prefix}_$signatureHash";

        if (isset($this->bundleCache[$cacheKey])) {
            return $this->bundleCache[$cacheKey];
        }

        $cacheDir = $this->webRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'cache';
        $isProduction = env('APP_ENV') === 'production';

        if ($isProduction) {
            $mtimeHash = substr(md5(defined('APP_VERSION') ? APP_VERSION : '1.0'), 0, 10);
            $bundleName = "{$prefix}_{$signatureHash}_{$mtimeHash}.css";
            $bundlePath = $cacheDir . DIRECTORY_SEPARATOR . $bundleName;

            if (file_exists($bundlePath)) {
                $bundleUrl = "/assets/css/cache/$bundleName";
                $this->bundleCache[$cacheKey] = $bundleUrl;
                return $bundleUrl;
            }
        }

        $maxMtime = 0;
        $filePaths = [];

        foreach ($files as $file) {
            $filePath = $this->webRoot . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $file), DIRECTORY_SEPARATOR);
            if (!file_exists($filePath)) {
                continue;
            }

            $filePaths[$filePath] = $file;

            if (!$isProduction) {
                $mtime = filemtime($filePath);
                if ($mtime > $maxMtime) {
                    $maxMtime = $mtime;
                }
            }
        }

        if (empty($filePaths)) {
            $this->bundleCache[$cacheKey] = false;
            return false;
        }

        if (!$isProduction) {
            require_once __DIR__ . '/AssetBuilder.php';
            $usedClasses = AssetBuilder::getUsedClasses($this->webRoot);
            $classHash = substr(md5(implode(',', $usedClasses)), 0, 8);
            $mtimeHash = substr(md5((string) $maxMtime), 0, 10) . '_' . $classHash;
        } else {
            $mtimeHash = substr(md5(defined('APP_VERSION') ? APP_VERSION : '1.0'), 0, 10);
        }

        $bundleName = "{$prefix}_{$signatureHash}_{$mtimeHash}.css";
        $bundlePath = $cacheDir . DIRECTORY_SEPARATOR . $bundleName;
        $bundleUrl = "/assets/css/cache/$bundleName";

        if (!file_exists($bundlePath)) {
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }

            $lockFile = $cacheDir . DIRECTORY_SEPARATOR . "{$prefix}_{$signatureHash}.lock";
            $lockFp = fopen($lockFile, 'w');

            if ($lockFp && flock($lockFp, LOCK_EX)) {
                if (!file_exists($bundlePath)) {
                    $oldBundles = glob($cacheDir . DIRECTORY_SEPARATOR . "{$prefix}_{$signatureHash}_*.css");
                    if ($oldBundles) {
                        foreach ($oldBundles as $oldBundle) {
                            if (is_file($oldBundle)) {
                                @unlink($oldBundle);
                            }
                        }
                    }

                    $bundledCss = '';
                    foreach ($filePaths as $filePath => $webFile) {
                        $bundledCss .= self::rebaseRelativeUrls((string) file_get_contents($filePath), $webFile) . PHP_EOL;
                    }

                    require_once __DIR__ . '/AssetBuilder.php';
                    $bundledCss = AssetBuilder::purgeAndMinifyCss($bundledCss, $this->webRoot);

                    $tempFile = tempnam($cacheDir, 'lavdin_css_');
                    if ($tempFile !== false && file_put_contents($tempFile, $bundledCss) !== false) {
                        @chmod($tempFile, 0664);
                        if (!@rename($tempFile, $bundlePath)) {
                            @unlink($tempFile);
                        }
                    } elseif ($tempFile !== false) {
                        @unlink($tempFile);
                    }
                }

                flock($lockFp, LOCK_UN);
                fclose($lockFp);
                @unlink($lockFile);
            } elseif ($lockFp) {
                fclose($lockFp);
            }
        }

        $this->bundleCache[$cacheKey] = file_exists($bundlePath) ? $bundleUrl : false;
        return $this->bundleCache[$cacheKey];
    }

    /**
     * Rebases relative url(...) paths in CSS content to be relative to web root.
     *
     * @param string $css Raw CSS content
     * @param string $webFile Origin web path of the CSS file
     * @return string CSS content with rebased URL paths
     */
    private static function rebaseRelativeUrls(string $css, string $webFile): string
    {
        $baseDir = rtrim(str_replace('\\', '/', dirname($webFile)), '/');

        return (string) preg_replace_callback(
            '/url\(\s*([\'"]?)(?![\'"]?(?:data:|https?:|\/\/|\/|#))([^\'")]+)\1\s*\)/i',
            static fn (array $m): string => "url($m[1]$baseDir/$m[2]$m[1])",
            $css
        );
    }

    /**
     * Generates HTML <link rel="preload"> tags for preloaded assets and main bundles.
     *
     * @return string Rendered HTML preload tags
     */
    public function renderPreloads(): string
    {
        $html = '';
        foreach ($this->preloads as $file => $as) {
            if ($as !== 'style') {
                $html .= sprintf("<link rel=\"preload\" href=\"%s?v=%s\" as=\"%s\" fetchpriority=\"high\">\n", $file, $this->version, $as);
            }
        }

        foreach ($this->vendorStyles as $file) {
            $versionSuffix = strpos($file, 'http') === 0 ? '' : (strpos($file, '?') !== false ? '&' : '?') . 'v=' . $this->version;
            $html .= sprintf("<link rel=\"preload\" href=\"%s%s\" as=\"style\" fetchpriority=\"high\">\n", $file, $versionSuffix);
        }

        $mainBundles = $this->styles;
        foreach ($mainBundles as $bundleName => $files) {
            $bundleUrl = $this->bundleAndMinify(files: $files, prefix: "main_$bundleName");
            if ($bundleUrl) {
                $html .= sprintf("<link rel=\"preload\" href=\"%s?v=%s\" as=\"style\" fetchpriority=\"high\">\n", $bundleUrl, $this->version);
            } else {
                foreach ($files as $file) {
                    $html .= sprintf("<link rel=\"preload\" href=\"%s?v=%s\" as=\"style\">\n", $file, $this->version);
                }
            }
        }

        return $html;
    }

    /**
     * Generates HTML <link rel="stylesheet"> tags for vendor styles, main bundles, and lazy bundles.
     *
     * @return string Rendered HTML stylesheet tags
     */
    public function renderStyles(): string
    {
        $html = '';

        foreach ($this->vendorStyles as $file) {
            $versionSuffix = strpos($file, 'http') === 0 ? '' : (strpos($file, '?') !== false ? '&' : '?') . 'v=' . $this->version;
            $html .= sprintf("<link rel=\"stylesheet\" href=\"%s%s\">\n", $file, $versionSuffix);
            $html .= sprintf("<noscript><link rel=\"stylesheet\" href=\"%s%s\"></noscript>\n", $file, $versionSuffix);
        }

        $mainBundles = $this->styles;
        foreach ($mainBundles as $bundleName => $files) {
            $bundleUrl = $this->bundleAndMinify($files, "main_$bundleName");
            if ($bundleUrl) {
                $html .= sprintf("<link rel=\"stylesheet\" href=\"%s?v=%s\">\n", $bundleUrl, $this->version);
            } else {
                foreach ($files as $file) {
                    $html .= sprintf("<link rel=\"stylesheet\" href=\"%s?v=%s\">\n", $file, $this->version);
                }
            }
        }

        $lazyBundles = $this->lazyStyles;
        foreach ($lazyBundles as $bundleName => $files) {
            $bundleUrl = $this->bundleAndMinify($files, "lazy_$bundleName");
            if ($bundleUrl) {
                $html .= sprintf("<link class=\"lazy-css\" rel=\"stylesheet\" href=\"%s?v=%s\">\n", $bundleUrl, $this->version);
                $html .= sprintf("<noscript><link rel=\"stylesheet\" href=\"%s?v=%s\"></noscript>\n", $bundleUrl, $this->version);
            } else {
                foreach ($files as $file) {
                    $html .= sprintf("<link class=\"lazy-css\" rel=\"stylesheet\" href=\"%s?v=%s\">\n", $file, $this->version);
                    $html .= sprintf("<noscript><link rel=\"stylesheet\" href=\"%s?v=%s\"></noscript>\n", $file, $this->version);
                }
            }
        }

        return $html;
    }
}
