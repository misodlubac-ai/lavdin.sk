<?php

declare(strict_types=1);

namespace App\Core\Classes;

use function array_filter;
use function array_key_exists;
use function array_keys;
use function array_push;
use function array_unique;
use function array_values;
use function basename;
use function chmod;
use function copy;
use function defined;
use function dirname;
use function error_log;
use function escapeshellarg;
use function exec;
use function explode;
use function fclose;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function filemtime;
use function filesize;
use function flock;
use function fopen;
use function function_exists;
use function glob;
use function htmlspecialchars;
use function implode;
use function in_array;
use function is_dir;
use function is_executable;
use function is_file;
use function is_string;
use function json_encode;
use function ltrim;
use function md5;
use function mkdir;
use function preg_replace;
use function rename;
use function serialize;
use function shell_exec;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strpos;
use function strtolower;
use function substr;
use function tempnam;
use function time;
use function trim;
use function unlink;

use const ENT_QUOTES;
use const JSON_HEX_AMP;
use const JSON_HEX_APOS;
use const JSON_HEX_QUOT;
use const JSON_HEX_TAG;
use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const LOCK_EX;
use const LOCK_UN;

/**
 * JavaScript integration helper (JsLoader)
 */
class JsLoader
{
    private static array $globalVars = [];
    private static array $dynamicScripts = [];
    private static array $delayedScripts = [];
    private static array $renderedScripts = [];
    private static array $renderedVars = [];
    private static array $resolvedBundles = [];
    private static array $resolvedConfig = [];
    private static array $relativePathCache = [];

    public const array BOOKING_SCRIPTS = [
        'smart_calendar.js',
        'booking_v2.js',
        'booking_summary.js',
        'booking_widget.js',
    ];
    public const array BOOKING = self::BOOKING_SCRIPTS;
    public const array BOOKING_PAGE = self::BOOKING_SCRIPTS;
    public const array BOOKING_PAGE_SCRIPTS = self::BOOKING_SCRIPTS;

    public const array PUBLIC_SCRIPTS = [
        'public_landing_init.js',
        'landing_faq_quickfix.js',
        'landing_animations.js',
        'page_public_marketing_unsubscribe.js',
        'page_modals_public_lead_magnet_modals.js',
    ];
    public const array PUBLIC = self::PUBLIC_SCRIPTS;
    public const array PUBLIC_PAGE = self::PUBLIC_SCRIPTS;
    public const array PUBLIC_PAGE_SCRIPTS = self::PUBLIC_SCRIPTS;

    public const array TENANT_SCRIPTS = [
        'core/core.js',
        'lavdin_reviews.js',
        'custom_landing.js',
        'tenant_theme_master.js',
        'tenant_gallery.js',
        'knowledges.js',
        'products.js',
        'company_event_modal.js',
    ];
    public const array TENANT = self::TENANT_SCRIPTS;
    public const array TENANT_PAGE = self::TENANT_SCRIPTS;
    public const array TENANT_PAGE_SCRIPTS = self::TENANT_SCRIPTS;

    /**
     * Map of module file basenames to their categorized relative path inside assets/js/modules/
     */
    private const array MODULE_CATEGORY_MAP = [
        // core
        'capacitor_bridge.js' => 'core/capacitor_bridge.js',
        'cookies.js' => 'core/cookies.js',
        'core.js' => 'core/core.js',
        'graphics-manager.js' => 'core/graphics-manager.js',
        'inline_ui.js' => 'core/inline_ui.js',
        'lavdin-config.js' => 'core/lavdin-config.js',
        'lavdin.js' => 'core/lavdin.js',
        'lavdin_ajax.js' => 'core/lavdin_ajax.js',
        'lavdin_analytics.js' => 'core/lavdin_analytics.js',
        'lavdin_auth.js' => 'core/lavdin_auth.js',
        'lavdin_chat_engine.js' => 'core/lavdin_chat_engine.js',
        'lavdin_chat_notifications.js' => 'core/lavdin_chat_notifications.js',
        'lavdin_csrf.js' => 'core/lavdin_csrf.js',
        'lavdin_global_cropper.js' => 'core/lavdin_global_cropper.js',
        'lavdin_global_events.js' => 'core/lavdin_global_events.js',
        'lavdin_login_confirmation.js' => 'core/lavdin_login_confirmation.js',
        'lavdin_skeletons.js' => 'core/lavdin_skeletons.js',
        'lavdin_social.js' => 'core/lavdin_social.js',
        'lavdin_theme.js' => 'core/lavdin_theme.js',
        'lavdin_toast.js' => 'core/lavdin_toast.js',
        'lavdin_tracking.js' => 'core/lavdin_tracking.js',
        'lavdin_transitions.js' => 'core/lavdin_transitions.js',
        'lavdin_ui_core.js' => 'core/lavdin_ui_core.js',
        'layout_init.js' => 'core/layout_init.js',
        'lazy-css.js' => 'core/lazy-css.js',
        'search_engine.js' => 'core/search_engine.js',
        'security_alerts.js' => 'core/security_alerts.js',
        'sidebar_accordions.js' => 'core/sidebar_accordions.js',
        'sidebar_navigation.js' => 'core/sidebar_navigation.js',

        // admin
        'admin-dashboard.js' => 'admin/admin-dashboard.js',
        'admin_book_manual.js' => 'admin/admin_book_manual.js',
        'admin_chat.js' => 'admin/admin_chat.js',
        'admin_clients.js' => 'admin/admin_clients.js',
        'admin_dashboard_events.js' => 'admin/admin_dashboard_events.js',
        'admin_dashboard_skeletons.js' => 'admin/admin_dashboard_skeletons.js',
        'admin_fast_setup_events.js' => 'admin/admin_fast_setup_events.js',
        'admin_general.js' => 'admin/admin_general.js',
        'admin_index.js' => 'admin/admin_index.js',
        'admin_knowledges.js' => 'admin/admin_knowledges.js',
        'admin_lections.js' => 'admin/admin_lections.js',
        'admin_marketing.js' => 'admin/admin_marketing.js',
        'admin_personal_profile.js' => 'admin/admin_personal_profile.js',
        'admin_products.js' => 'admin/admin_products.js',
        'admin_reservations.js' => 'admin/admin_reservations.js',
        'admin_sessions.js' => 'admin/admin_sessions.js',
        'admin_settings.js' => 'admin/admin_settings.js',
        'admin_settings_custom_sections.js' => 'admin/admin_settings_custom_sections.js',
        'admin_settings_gallery.js' => 'admin/admin_settings_gallery.js',
        'admin_settings_services.js' => 'admin/admin_settings_services.js',
        'admin_settings_team.js' => 'admin/admin_settings_team.js',
        'admin_subscription.js' => 'admin/admin_subscription.js',
        'dashboard_enhancements.js' => 'admin/dashboard_enhancements.js',
        'fast_setup_wizard.js' => 'admin/fast_setup_wizard.js',
        'subdomain_onboarding.js' => 'admin/subdomain_onboarding.js',
        'tutorial.js' => 'admin/tutorial.js',
        'tutorial_trigger.js' => 'admin/tutorial_trigger.js',
        'admin_settings_modules.js' => 'admin/admin_settings_modules.js',

        // superadmin
        'ads_google.js' => 'superadmin/ads_google.js',
        'superadmin-dashboard.js' => 'superadmin/superadmin-dashboard.js',
        'superadmin_analytics.js' => 'superadmin/superadmin_analytics.js',
        'superadmin_campaigns.js' => 'superadmin/superadmin_campaigns.js',
        'superadmin_categories.js' => 'superadmin/superadmin_categories.js',
        'superadmin_companies.js' => 'superadmin/superadmin_companies.js',
        'superadmin_dashboard.js' => 'superadmin/superadmin_dashboard.js',
        'superadmin_dashboard_events.js' => 'superadmin/superadmin_dashboard_events.js',
        'superadmin_personal.js' => 'superadmin/superadmin_personal.js',
        'superadmin_profile.js' => 'superadmin/superadmin_profile.js',
        'superadmin_roles.js' => 'superadmin/superadmin_roles.js',
        'superadmin_settings.js' => 'superadmin/superadmin_settings.js',
        'superadmin_tiermulator.js' => 'superadmin/superadmin_tiermulator.js',
        'superadmin_users.js' => 'superadmin/superadmin_users.js',

        // employee
        'employee-dashboard.js' => 'employee/employee-dashboard.js',
        'employee_clients_events.js' => 'employee/employee_clients_events.js',
        'employee_dashboard_events.js' => 'employee/employee_dashboard_events.js',
        'employee_profile_events.js' => 'employee/employee_profile_events.js',

        // user
        'user_dashboard_events.js' => 'user/user_dashboard_events.js',
        'user_favorites.js' => 'user/user_favorites.js',
        'user_profile.js' => 'user/user_profile.js',

        // booking
        'booking_mobile_mirror.js' => 'booking/booking_mobile_mirror.js',
        'booking_summary.js' => 'booking/booking_summary.js',
        'booking_v2.js' => 'booking/booking_v2.js',
        'booking_widget.js' => 'booking/booking_widget.js',
        'lavdin_reservations_notifications.js' => 'booking/lavdin_reservations_notifications.js',
        'smart_calendar.js' => 'booking/smart_calendar.js',

        // auth
        'google_setup.js' => 'auth/google_setup.js',
        'impersonation_alert.js' => 'auth/impersonation_alert.js',
        'join.js' => 'auth/join.js',
        'login.js' => 'auth/login.js',
        'onboarding_wizard.js' => 'auth/onboarding_wizard.js',
        'recovery.js' => 'auth/recovery.js',
        'register_init.js' => 'auth/register_init.js',
        'registration_wizard.js' => 'auth/registration_wizard.js',

        // tenant
        'company_event_modal.js' => 'tenant/company_event_modal.js',
        'company_opening_hours.js' => 'tenant/company_opening_hours.js',
        'company_profile.js' => 'tenant/company_profile.js',
        'custom_landing.js' => 'tenant/custom_landing.js',
        'tenant_eshop.js' => 'tenant/tenant_eshop.js',
        'tenant_gallery.js' => 'tenant/tenant_gallery.js',
        'tenant_theme_master.js' => 'tenant/tenant_theme_master.js',

        // public
        'course_view.js' => 'public/course_view.js',
        'katalog.js' => 'public/katalog.js',
        'katalog_icons.js' => 'public/katalog_icons.js',
        'knowledges.js' => 'public/knowledges.js',
        'landing.js' => 'public/landing.js',
        'landing_animations.js' => 'public/landing_animations.js',
        'landing_faq_quickfix.js' => 'public/landing_faq_quickfix.js',
        'lavdin_forum.js' => 'public/lavdin_forum.js',
        'lavdin_reviews.js' => 'public/lavdin_reviews.js',
        'products.js' => 'public/products.js',
        'public_landing_init.js' => 'public/public_landing_init.js',
        'public_profile.js' => 'public/public_profile.js',
        'support_chat_widget.js' => 'public/support_chat_widget.js',

        // pages
        'page_admin_dashboard_reviews.js' => 'pages/page_admin_dashboard_reviews.js',
        'page_admin_dashboard_tutorial.js' => 'pages/page_admin_dashboard_tutorial.js',
        'page_admin_dashboard_upcoming.js' => 'pages/page_admin_dashboard_upcoming.js',
        'page_admin_gift_cards.js' => 'pages/page_admin_gift_cards.js',
        'page_admin_marketing.js' => 'pages/page_admin_marketing.js',
        'page_admin_packages.js' => 'pages/page_admin_packages.js',
        'page_admin_pos.js' => 'pages/page_admin_pos.js',
        'page_admin_reservations.js' => 'pages/page_admin_reservations.js',
        'page_admin_roles.js' => 'pages/page_admin_roles.js',
        'page_admin_settings.js' => 'pages/page_admin_settings.js',
        'page_admin_settings_modules_booking_rules.js' => 'pages/page_admin_settings_modules_booking_rules.js',
        'page_admin_settings_modules_general.js' => 'pages/page_admin_settings_modules_general.js',
        'page_admin_settings_modules_locations.js' => 'pages/page_admin_settings_modules_locations.js',
        'page_admin_settings_modules_modules.js' => 'pages/page_admin_settings_modules_modules.js',
        'page_admin_settings_modules_page_services.js' => 'pages/page_admin_settings_modules_page_services.js',
        'page_admin_settings_modules_subscription.js' => 'pages/page_admin_settings_modules_subscription.js',
        'page_employee_calendar.js' => 'pages/page_employee_calendar.js',
        'page_layout_navbar_superadmin_modals.js' => 'pages/page_layout_navbar_superadmin_modals.js',
        'page_layout_sidebars_admin.js' => 'pages/page_layout_sidebars_admin.js',
        'page_modals_global_community_rules_modal.js' => 'pages/page_modals_global_community_rules_modal.js',
        'page_modals_global_community_rules_modal_v2.js' => 'pages/page_modals_global_community_rules_modal_v2.js',
        'page_modals_global_report_modal.js' => 'pages/page_modals_global_report_modal.js',
        'page_modals_public_lead_magnet_modals.js' => 'pages/page_modals_public_lead_magnet_modals.js',
        'page_public_ecommerce_gift_cards.js' => 'pages/page_public_ecommerce_gift_cards.js',
        'page_public_ecommerce_packages.js' => 'pages/page_public_ecommerce_packages.js',
        'page_public_ecommerce_service_detail.js' => 'pages/page_public_ecommerce_service_detail.js',
        'page_public_marketing_unsubscribe.js' => 'pages/page_public_marketing_unsubscribe.js',
        'page_public_miscellaneous_profile.js' => 'pages/page_public_miscellaneous_profile.js',
        'page_superadmin_activity-logs.js' => 'pages/page_superadmin_activity-logs.js',
        'page_superadmin_campaigns.js' => 'pages/page_superadmin_campaigns.js',
        'page_superadmin_debug.js' => 'pages/page_superadmin_debug.js',
        'page_superadmin_roles.js' => 'pages/page_superadmin_roles.js',
        'page_superadmin_settings.js' => 'pages/page_superadmin_settings.js',
        'page_superadmin_support-inbox.js' => 'pages/page_superadmin_support-inbox.js',
        'page_user_dashboard_knowledges_tab.js' => 'pages/page_user_dashboard_knowledges_tab.js',
        'page_user_dashboard_products_tab.js' => 'pages/page_user_dashboard_products_tab.js',
    ];

    /**
     * Resets internal script, bundle, variable, and cache states for persistent runtimes.
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$globalVars = [];
        self::$dynamicScripts = [];
        self::$delayedScripts = [];
        self::$renderedScripts = [];
        self::$renderedVars = [];
        self::$resolvedBundles = [];
        self::$resolvedConfig = [];
        self::$relativePathCache = [];
    }

    /**
     * Registers a key-value pair into the global JavaScript variable scope.
     *
     * @param string $key Variable name
     * @param mixed $value JSON-serializable variable value
     * @return void
     */
    public static function addVar(string $key, mixed $value): void
    {
        self::$globalVars[$key] = $value;
    }

    /**
     * Registers multiple variables into the global JavaScript variable scope.
     *
     * @param array<string, mixed> $vars Map of variable names and values
     * @return void
     */
    public static function addVars(array $vars): void
    {
        foreach ($vars as $key => $value) {
            self::$globalVars[(string) $key] = $value;
        }
    }

    /**
     * Retrieves a registered global JavaScript variable value by key.
     *
     * @param string $key Variable name
     * @param mixed $default Fallback value if not found
     * @return mixed Variable value or default
     */
    public static function getVar(string $key, mixed $default = null): mixed
    {
        return self::$globalVars[$key] ?? $default;
    }

    /**
     * Checks if a global JavaScript variable has been registered.
     *
     * @param string $key Variable name
     * @return bool True if variable exists
     */
    public static function hasVar(string $key): bool
    {
        return array_key_exists($key, self::$globalVars);
    }

    /**
     * Unregisters a global JavaScript variable by key.
     *
     * @param string $key Variable name to remove
     * @return void
     */
    public static function removeVar(string $key): void
    {
        unset(self::$globalVars[$key]);
        unset(self::$renderedVars[$key]);
    }

    /**
     * Returns all registered global JavaScript variables.
     *
     * @return array<string, mixed> Map of variable names and values
     */
    public static function getGlobalVars(): array
    {
        return self::$globalVars;
    }

    /**
     * Returns the list of script URLs/names that have already been rendered.
     *
     * @return array<int, string> List of rendered script identifiers
     */
    public static function getRenderedScripts(): array
    {
        return array_keys(self::$renderedScripts);
    }

    /**
     * Returns the predefined list of public landing and marketing script names.
     *
     * @return array<int, string> Public script filenames
     */
    public static function getPublicScripts(): array
    {
        return self::PUBLIC_SCRIPTS;
    }

    /**
     * Alias for getPublicScripts().
     *
     * @return array<int, string> Public page script filenames
     */
    public static function getPublicPageScripts(): array
    {
        return self::PUBLIC_SCRIPTS;
    }

    /**
     * Returns the predefined list of booking workflow script names.
     *
     * @return array<int, string> Booking script filenames
     */
    public static function getBookingScripts(): array
    {
        return self::BOOKING_SCRIPTS;
    }

    /**
     * Alias for getBookingScripts().
     *
     * @return array<int, string> Booking page script filenames
     */
    public static function getBookingPageScripts(): array
    {
        return self::BOOKING_SCRIPTS;
    }

    /**
     * Returns the predefined list of tenant profile page script names.
     *
     * @return array<int, string> Tenant script filenames
     */
    public static function getTenantScripts(): array
    {
        return self::TENANT_SCRIPTS;
    }

    /**
     * Alias for getTenantScripts().
     *
     * @return array<int, string> Tenant page script filenames
     */
    public static function getTenantPageScripts(): array
    {
        return self::TENANT_SCRIPTS;
    }

    /**
     * Registers all standard public marketing and landing scripts into the queue.
     *
     * @return void
     */
    public static function addPublicScripts(): void
    {
        foreach (self::PUBLIC_SCRIPTS as $script) {
            self::addScript($script);
        }
    }

    /**
     * Alias for addPublicScripts().
     *
     * @return void
     */
    public static function addPublicPageScripts(): void
    {
        self::addPublicScripts();
    }

    /**
     * Registers all standard booking workflow scripts into the queue.
     *
     * @return void
     */
    public static function addBookingScripts(): void
    {
        foreach (self::BOOKING_SCRIPTS as $script) {
            self::addScript($script);
        }
    }

    /**
     * Alias for addBookingScripts().
     *
     * @return void
     */
    public static function addBookingPageScripts(): void
    {
        self::addBookingScripts();
    }

    /**
     * Registers all tenant business profile page scripts into the queue.
     *
     * @return void
     */
    public static function addTenantScripts(): void
    {
        foreach (self::TENANT_SCRIPTS as $script) {
            self::addScript($script);
        }
    }

    /**
     * Alias for addTenantScripts().
     *
     * @return void
     */
    public static function addTenantPageScripts(): void
    {
        self::addTenantScripts();
    }

    /**
     * Returns all registered dynamic script identifiers.
     *
     * @return array<int, string> List of dynamic script names/URLs
     */
    public static function getDynamicScripts(): array
    {
        return array_keys(self::$dynamicScripts);
    }

    /**
     * Returns all registered delayed script identifiers.
     *
     * @return array<int, string> List of delayed script names/URLs
     */
    public static function getDelayedScripts(): array
    {
        return array_keys(self::$delayedScripts);
    }

    /**
     * Resolves a script name to its relative path under assets/js/ (e.g. "modules/core/cookies.js")
     */
    public static function resolveScriptRelativePath(string $script, ?string $baseDir = null): ?string
    {
        $script = trim($script);
        if ($script === '') {
            return null;
        }

        if (str_starts_with($script, 'http://') || str_starts_with($script, 'https://') || str_starts_with($script, '//')) {
            return null;
        }

        $baseDir ??= dirname(__DIR__, 3) . '/assets/js';
        $cacheKey = "$script|$baseDir";
        if (isset(self::$relativePathCache[$cacheKey])) {
            return self::$relativePathCache[$cacheKey];
        }

        // Extract query string or fragment if present
        $query = '';
        if (($qPos = strpos($script, '?')) !== false) {
            $query = substr($script, $qPos);
            $script = substr($script, 0, $qPos);
        } elseif (($hPos = strpos($script, '#')) !== false) {
            $query = substr($script, $hPos);
            $script = substr($script, 0, $hPos);
        }

        // Strip leading slash and assets/js/ prefix if present
        $clean = (string) preg_replace('#^/?(assets/js/)?#', '', $script);
        if ($clean === '') {
            return self::$relativePathCache[$cacheKey] = null;
        }

        // 1. Direct match for debloat scripts located in core/
        if (in_array($clean, [
            'core/defer-load.min.js', 'core/defer-load.js', 'core/defer-load.min', 'core/defer-load',
            'defer-load.min.js', 'defer-load.js', 'defer-load.min', 'defer-load'
        ], true)) {
            return self::$relativePathCache[$cacheKey] = "core/defer-load.min.js$query";
        }
        if (in_array($clean, [
            'core/delay-load.min.js', 'core/delay-load.js', 'core/delay-load.min', 'core/delay-load',
            'delay-load.min.js', 'delay-load.js', 'delay-load.min', 'delay-load'
        ], true)) {
            return self::$relativePathCache[$cacheKey] = "core/delay-load.min.js$query";
        }

        // 2. Explicit modules/ prefix
        if (str_starts_with($clean, 'modules/')) {
            $sub = substr($clean, 8);
            $subBase = basename($sub);
            $subJsBase = str_ends_with(strtolower($subBase), '.js') ? $subBase : "$subBase.js";
            if (!str_contains($sub, '/') && (isset(self::MODULE_CATEGORY_MAP[$subBase]) || isset(self::MODULE_CATEGORY_MAP[$subJsBase]))) {
                $mapped = self::MODULE_CATEGORY_MAP[$subBase] ?? self::MODULE_CATEGORY_MAP[$subJsBase];
                return self::$relativePathCache[$cacheKey] = "modules/$mapped$query";
            }
            $file = str_ends_with(strtolower($clean), '.js') ? $clean : "$clean.js";
            return self::$relativePathCache[$cacheKey] = "$file$query";
        }

        // 3. Known module category directory prefixes (instant resolution without disk syscalls)
        $categoryPrefixes = [
            'admin/', 'auth/', 'booking/', 'core/', 'employee/',
            'pages/', 'public/', 'superadmin/', 'tenant/', 'user/'
        ];
        foreach ($categoryPrefixes as $cat) {
            if (str_starts_with($clean, $cat)) {
                $file = str_ends_with(strtolower($clean), '.js') ? $clean : "$clean.js";
                return self::$relativePathCache[$cacheKey] = "modules/$file$query";
            }
        }

        // 4. Check category map for bare filename (e.g. "cookies.js" or "cookies" -> "core/cookies.js")
        $baseName = basename($clean);
        $jsBaseName = str_ends_with(strtolower($baseName), '.js') ? $baseName : "$baseName.js";
        if (isset(self::MODULE_CATEGORY_MAP[$baseName])) {
            $mapped = self::MODULE_CATEGORY_MAP[$baseName];
            return self::$relativePathCache[$cacheKey] = "modules/$mapped$query";
        }
        if (isset(self::MODULE_CATEGORY_MAP[$jsBaseName])) {
            $mapped = self::MODULE_CATEGORY_MAP[$jsBaseName];
            return self::$relativePathCache[$cacheKey] = "modules/$mapped$query";
        }

        // 5. Explicit minified/ prefix or known vendor minified files
        if (str_starts_with($clean, 'minified/')) {
            $file = str_ends_with(strtolower($clean), '.js') ? $clean : "$clean.js";
            return self::$relativePathCache[$cacheKey] = "$file$query";
        }
        if ($clean === 'chart' || $clean === 'chart.js') {
            return self::$relativePathCache[$cacheKey] = "minified/chart.js$query";
        }
        if ($clean === 'chart.min' || $clean === 'chart.min.js') {
            return self::$relativePathCache[$cacheKey] = "minified/chart.min.js$query";
        }
        if ($clean === 'cropper' || $clean === 'cropper.min' || $clean === 'cropper.min.js' || $clean === 'cropper.js') {
            return self::$relativePathCache[$cacheKey] = "minified/cropper.min.js$query";
        }
        if ($clean === 'bootstrap.bundle' || $clean === 'bootstrap.bundle.min' || $clean === 'bootstrap.bundle.min.js' || $clean === 'bootstrap.bundle.js') {
            return self::$relativePathCache[$cacheKey] = "minified/bootstrap.bundle.min.js$query";
        }
        if (str_ends_with($clean, '.min.js')) {
            return self::$relativePathCache[$cacheKey] = "minified/$clean$query";
        }

        // 6. Direct check if path exists directly under baseDir (handles vendor/, cache/, or custom root assets)
        $cleanWithJs = str_ends_with(strtolower($clean), '.js') ? $clean : "$clean.js";
        if (file_exists("$baseDir/$clean") && !is_dir("$baseDir/$clean")) {
            return self::$relativePathCache[$cacheKey] = "$clean$query";
        }
        if (file_exists("$baseDir/$cleanWithJs") && !is_dir("$baseDir/$cleanWithJs")) {
            return self::$relativePathCache[$cacheKey] = "$cleanWithJs$query";
        }

        // 7. Direct check under modules/ (e.g. custom or unmapped subfolders)
        if (file_exists("$baseDir/modules/$clean") && !is_dir("$baseDir/modules/$clean")) {
            return self::$relativePathCache[$cacheKey] = "modules/$clean$query";
        }
        if (file_exists("$baseDir/modules/$cleanWithJs") && !is_dir("$baseDir/modules/$cleanWithJs")) {
            return self::$relativePathCache[$cacheKey] = "modules/$cleanWithJs$query";
        }

        // 8. Direct check under minified/
        if (file_exists("$baseDir/minified/$clean") && !is_dir("$baseDir/minified/$clean")) {
            return self::$relativePathCache[$cacheKey] = "minified/$clean$query";
        }
        if (file_exists("$baseDir/minified/$cleanWithJs") && !is_dir("$baseDir/minified/$cleanWithJs")) {
            return self::$relativePathCache[$cacheKey] = "minified/$cleanWithJs$query";
        }

        // 9. Fallback search across subdirectories in modules/
        $cleanBaseWithJs = str_ends_with(strtolower($baseName), '.js') ? $baseName : "$baseName.js";
        $matches = glob("$baseDir/modules/*/$cleanBaseWithJs");
        if (!empty($matches)) {
            $found = str_replace("$baseDir/", '', $matches[0]) . $query;
            return self::$relativePathCache[$cacheKey] = $found;
        }

        $file = str_ends_with(strtolower($clean), '.js') ? $clean : "$clean.js";
        $dir = str_contains($file, '.min.js') ? 'minified' : 'modules';
        return self::$relativePathCache[$cacheKey] = "$dir/$file$query";
    }

    /**
     * Resolves a script name to its absolute filesystem path
     */
    public static function resolveScriptFullPath(string $script, ?string $baseDir = null): ?string
    {
        $baseDir ??= dirname(__DIR__, 3) . '/assets/js';
        $rel = self::resolveScriptRelativePath($script, $baseDir);
        if ($rel === null) {
            return null;
        }
        if (($qPos = strpos($rel, '?')) !== false) {
            $rel = substr($rel, 0, $qPos);
        } elseif (($hPos = strpos($rel, '#')) !== false) {
            $rel = substr($rel, 0, $hPos);
        }
        return "$baseDir/$rel";
    }

    /**
     * Formats a script path or relative identifier into a fully qualified web asset URL with cache-busting.
     */
    public static function formatScriptUrl(string $script, ?string $version = null): string
    {
        $script = trim($script);
        if ($script === '') {
            return '';
        }

        if (str_starts_with($script, 'http://') || str_starts_with($script, 'https://') || str_starts_with($script, '//')) {
            return $script;
        }

        $version ??= (string) (defined('APP_VERSION') ? APP_VERSION : time());

        // Extract query string or fragment if present
        $query = '';
        if (($qPos = strpos($script, '?')) !== false) {
            $query = substr($script, $qPos);
            $bareScript = substr($script, 0, $qPos);
        } elseif (($hPos = strpos($script, '#')) !== false) {
            $query = substr($script, $hPos);
            $bareScript = substr($script, 0, $hPos);
        } else {
            $bareScript = $script;
        }

        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $rel = self::resolveScriptRelativePath($bareScript, $baseDir);

        if ($rel !== null) {
            $cleanRel = explode('?', $rel, 2)[0];
            $path = "/assets/js/$cleanRel";
        } else {
            $clean = (string) preg_replace('#^/?(assets/js/)?#', '', $bareScript);
            $path = str_starts_with($bareScript, '/') ? $bareScript : "/assets/js/$clean";
        }

        if ($query !== '') {
            $glue = str_contains($path, '?') ? '&' : (str_starts_with($query, '?') || str_starts_with($query, '#') ? '' : '?');
            $path .= "$glue$query";
        }

        if (!str_contains($path, 'v=')) {
            $glue = str_contains($path, '?') ? '&' : '?';
            $path .= "{$glue}v=$version";
        }

        return $path;
    }

    /**
     * Registers a JavaScript asset or external URL to be loaded in the dynamic scripts queue.
     *
     * @param string $scriptUrl Relative script path or full URL
     * @return void
     */
    public static function addScript(string $scriptUrl): void
    {
        $scriptUrl = trim($scriptUrl);
        if ($scriptUrl === '') {
            return;
        }

        if (str_starts_with($scriptUrl, 'http://') || str_starts_with($scriptUrl, 'https://') || str_starts_with($scriptUrl, '//')) {
            self::$dynamicScripts[$scriptUrl] = true;
            return;
        }

        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $rel = self::resolveScriptRelativePath($scriptUrl, $baseDir);
        self::$dynamicScripts[$rel ?? $scriptUrl] = true;
    }

    /**
     * Registers an array of script URLs or paths to the dynamic scripts queue.
     *
     * @param array<int, string> $scripts List of script paths/URLs
     * @return void
     */
    public static function addScripts(array $scripts): void
    {
        foreach ($scripts as $script) {
            if (is_string($script)) {
                self::addScript($script);
            }
        }
    }

    /**
     * Registers a script to be debloated and loaded asynchronously on user interaction.
     *
     * @param string $scriptUrl Relative script path or external URL
     * @return void
     */
    public static function addDelayedScript(string $scriptUrl): void
    {
        $scriptUrl = trim($scriptUrl);
        if ($scriptUrl === '') {
            return;
        }

        if (str_starts_with($scriptUrl, 'http://') || str_starts_with($scriptUrl, 'https://') || str_starts_with($scriptUrl, '//')) {
            self::$delayedScripts[$scriptUrl] = true;
            return;
        }

        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $rel = self::resolveScriptRelativePath($scriptUrl, $baseDir);
        self::$delayedScripts[$rel ?? $scriptUrl] = true;
    }

    /**
     * Registers multiple scripts to be deferred and debloated until user interaction.
     *
     * @param array<int, string> $scripts List of script paths/URLs
     * @return void
     */
    public static function addDelayedScripts(array $scripts): void
    {
        foreach ($scripts as $script) {
            if (is_string($script)) {
                self::addDelayedScript($script);
            }
        }
    }

    /**
     * Checks if a script is present in the dynamic scripts queue.
     *
     * @param string $script Script path or name
     * @return bool True if registered
     */
    public static function hasDynamicScript(string $script): bool
    {
        $script = trim($script);
        if ($script === '') {
            return false;
        }

        if (isset(self::$dynamicScripts[$script])) {
            return true;
        }

        $clean = explode('?', $script, 2)[0];
        $base = basename($clean);
        if (isset(self::$dynamicScripts[$clean]) || isset(self::$dynamicScripts[$base])) {
            return true;
        }

        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $rel = self::resolveScriptRelativePath($script, $baseDir);
        if ($rel !== null) {
            $cleanRel = explode('?', $rel, 2)[0];
            $baseRel = basename($cleanRel);
            if (isset(self::$dynamicScripts[$rel]) || isset(self::$dynamicScripts[$cleanRel]) || isset(self::$dynamicScripts[$baseRel])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if a script is present in the delayed/debloated scripts queue.
     *
     * @param string $script Script path or name
     * @return bool True if registered
     */
    public static function hasDelayedScript(string $script): bool
    {
        $script = trim($script);
        if ($script === '') {
            return false;
        }

        if (isset(self::$delayedScripts[$script])) {
            return true;
        }

        $clean = explode('?', $script, 2)[0];
        $base = basename($clean);
        if (isset(self::$delayedScripts[$clean]) || isset(self::$delayedScripts[$base])) {
            return true;
        }

        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $rel = self::resolveScriptRelativePath($script, $baseDir);
        if ($rel !== null) {
            $cleanRel = explode('?', $rel, 2)[0];
            $baseRel = basename($cleanRel);
            if (isset(self::$delayedScripts[$rel]) || isset(self::$delayedScripts[$cleanRel]) || isset(self::$delayedScripts[$baseRel])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks whether a script exists in either dynamic or delayed queues.
     *
     * @param string $script Script path or identifier
     * @return bool True if present in either queue
     */
    public static function hasScript(string $script): bool
    {
        return self::hasDynamicScript($script) || self::hasDelayedScript($script);
    }

    /**
     * Checks whether a script or bundle has already been emitted to HTML output.
     *
     * @param string $script Script path, base filename, or bundle key
     * @return bool True if already rendered
     */
    public static function isScriptRendered(string $script): bool
    {
        $script = trim($script);
        if ($script === '') {
            return false;
        }

        if (isset(self::$renderedScripts[$script])) {
            return true;
        }

        $clean = explode('?', $script, 2)[0];
        $base = basename($clean);
        if (isset(self::$renderedScripts[$clean]) || isset(self::$renderedScripts[$base])) {
            return true;
        }

        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $rel = self::resolveScriptRelativePath($script, $baseDir);
        if ($rel !== null) {
            $cleanRel = explode('?', $rel, 2)[0];
            $baseRel = basename($cleanRel);
            if (isset(self::$renderedScripts[$rel])
                || isset(self::$renderedScripts[$cleanRel])
                || isset(self::$renderedScripts[$baseRel])
                || isset(self::$renderedScripts["/assets/js/$cleanRel"])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Formats the nonce and data-nonce security armor attribute string.
     *
     * @param string $armor Raw armor attributes
     * @return string Formatted attribute string with leading space
     */
    private static function formatArmor(string $armor): string
    {
        $trimmed = trim($armor);
        return $trimmed !== '' ? " $trimmed" : '';
    }

    /**
     * Renders deferred, dynamic, and debloated script tags prior to closing </body> tag.
     *
     * @return string Rendered HTML script elements
     */
    public static function renderLateScripts(): string
    {
        $html = '';
        $armor = defined('APP_ARMOR') ? (string) APP_ARMOR : '';
        $armorAttr = self::formatArmor($armor);
        $version = (string) (defined('APP_VERSION') ? APP_VERSION : time());

        $html .= self::getGlobalVarsHtml($armor);

        foreach (self::$dynamicScripts as $script => $true) {
            $cleanScript = explode('?', (string) $script, 2)[0];
            $baseName = basename($cleanScript);
            if (!isset(self::$renderedScripts[$script]) && !isset(self::$renderedScripts[$cleanScript]) && !isset(self::$renderedScripts[$baseName])) {
                $url = self::formatScriptUrl((string) $script, $version);
                $escapedUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
                $html .= "<script data-cfasync=\"false\" defer src=\"$escapedUrl\"$armorAttr></script>\n";

                self::$renderedScripts[$script] = true;
                self::$renderedScripts[$cleanScript] = true;
                self::$renderedScripts[$baseName] = true;
                self::$renderedScripts[$url] = true;
            }
        }

        $hasDelayed = false;
        foreach (self::$delayedScripts as $script => $true) {
            $cleanScript = explode('?', (string) $script, 2)[0];
            $baseName = basename($cleanScript);
            if (!isset(self::$renderedScripts[$script]) && !isset(self::$renderedScripts[$cleanScript]) && !isset(self::$renderedScripts[$baseName])) {
                $hasDelayed = true;
                $url = self::formatScriptUrl((string) $script, $version);
                $escapedUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
                $html .= "<script type=\"text/debloat-script\" data-debloat-delay=\"true\" data-src=\"$escapedUrl\"$armorAttr></script>\n";

                self::$renderedScripts[$script] = true;
                self::$renderedScripts[$cleanScript] = true;
                self::$renderedScripts[$baseName] = true;
                self::$renderedScripts[$url] = true;
            }
        }

        if ($hasDelayed && !isset(self::$renderedScripts['__debloat_runtime__'])) {
            $html .= "<script data-cfasync=\"false\"$armorAttr>var debloatConfig = {\"cssDelayType\":\"onload\",\"jsDelayType\":\"interact\"};</script>\n";
            $html .= "<script data-cfasync=\"false\" defer src=\"/assets/js/core/defer-load.min.js?v=$version\"$armorAttr></script>\n";
            $html .= "<script data-cfasync=\"false\" defer src=\"/assets/js/core/delay-load.min.js?v=$version\"$armorAttr></script>\n";
            self::$renderedScripts['__debloat_runtime__'] = true;
            self::$renderedScripts['defer-load.min.js'] = true;
            self::$renderedScripts['delay-load.min.js'] = true;
        }

        return $html;
    }

    /**
     * Emits <link rel="preload"> tags for high-priority vendor scripts and core bundles.
     *
     * @return string Rendered HTML preload tags
     */
    public static function renderPreloads(): string
    {
        $config = self::resolveScriptConfig();
        $version = (string) (defined('APP_VERSION') ? APP_VERSION : time());
        $armor = defined('APP_ARMOR') ? (string) APP_ARMOR : '';
        $armorAttr = self::formatArmor($armor);
        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $cacheDir = "$baseDir/cache";
        $html = '';

        foreach ($config['vendorScripts'] as $script) {
            $escaped = htmlspecialchars((string) $script, ENT_QUOTES, 'UTF-8');
            $html .= "<link rel=\"preload\" href=\"$escaped\" as=\"script\"$armorAttr>\n";
        }

        $bundleKeys = ['vendor', 'core', 'state_booking', 'state_tenant'];
        foreach ($bundleKeys as $bKey) {
            if (empty($config['bundles'][$bKey])) {
                continue;
            }
            $bundleInfo = self::getBundleUrl($bKey, $config['bundles'][$bKey], $baseDir, $cacheDir, $version);
            if (!$bundleInfo['fallback'] && !empty($bundleInfo['url'])) {
                $escaped = htmlspecialchars((string) $bundleInfo['url'], ENT_QUOTES, 'UTF-8');
                $html .= "<link rel=\"preload\" href=\"$escaped\" as=\"script\"$armorAttr>\n";
            } elseif ($bKey === 'core') {
                foreach ($config['bundles']['core'] as $script) {
                    $rel = self::resolveScriptRelativePath($script, $baseDir);
                    $url = self::formatScriptUrl($rel ?? $script, $version);
                    $escaped = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
                    $html .= "<link rel=\"preload\" href=\"$escaped\" as=\"script\"$armorAttr>\n";
                }
            }
        }

        return $html;
    }

    /**
     * Renders JavaScript tags for a specified entrypoint ('main' or template-specific entry).
     *
     * @param string $entry Entrypoint name (e.g. 'main', 'booking', 'admin')
     * @return string Rendered HTML script tags
     */
    public static function render(string $entry): string
    {
        $armor = defined('APP_ARMOR') ? (string) APP_ARMOR : '';

        if ($entry === 'main') {
            return self::renderMain($armor);
        }

        return self::renderEntry($entry, $armor);
    }

    /**
     * Renders main global variables, vendor external scripts, and compiled bundles.
     *
     * @param string $armor Nonce security attribute string
     * @return string Rendered HTML script tags
     */
    private static function renderMain(string $armor): string
    {
        $config = self::resolveScriptConfig();
        $html = self::getGlobalVarsHtml($armor);
        $armorAttr = self::formatArmor($armor);
        $version = (string) (defined('APP_VERSION') ? APP_VERSION : time());
        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $cacheDir = "$baseDir/cache";

        // Add Pusher Beams SDK dynamically if Pusher Channels is included
        $hasPusher = false;
        foreach ($config['vendorScripts'] as $vs) {
            if (str_contains($vs, 'pusher.min.js')) {
                $hasPusher = true;
                break;
            }
        }
        if ($hasPusher && !in_array('https://js.pusher.com/beams/2.1.0/push-notifications-cdn.js', $config['vendorScripts'], true)) {
            $config['vendorScripts'][] = 'https://js.pusher.com/beams/2.1.0/push-notifications-cdn.js';
        }

        foreach ($config['vendorScripts'] as $script) {
            if (isset(self::$renderedScripts[$script])) {
                continue;
            }
            $escaped = htmlspecialchars((string) $script, ENT_QUOTES, 'UTF-8');
            $html .= "<script data-cfasync=\"false\" defer src=\"$escaped\"$armorAttr></script>\n";
            self::$renderedScripts[$script] = true;
        }

        $html .= self::buildBundlesHtml($config['bundles'], $baseDir, $cacheDir, $armor, $version);
        return $html;
    }

    /**
     * Renders compiled script bundle tags without global variable definitions or vendor tags.
     *
     * @return string Rendered HTML bundle script tags
     */
    public static function renderBundlesOnly(): string
    {
        $config = self::resolveScriptConfig();
        $version = (string) (defined('APP_VERSION') ? APP_VERSION : time());
        $armor = defined('APP_ARMOR') ? (string) APP_ARMOR : '';
        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $cacheDir = "$baseDir/cache";

        return self::buildBundlesHtml($config['bundles'], $baseDir, $cacheDir, $armor, $version);
    }

    /**
     * Resolves active user session, page context flags, and maps them to appropriate script bundles.
     *
     * @return array{vendorScripts: array, bundles: array<string, array>} Resolved bundle configurations
     */
    private static function resolveScriptConfig(): array
    {
        if (!empty(self::$resolvedConfig)) {
            return self::$resolvedConfig;
        }

        $is_logged_in = !empty($GLOBALS['is_logged_in']) || !empty($_SESSION['user_id']) || !empty($_SESSION['logged_in']);
        $is_tenant_page = !empty($GLOBALS['is_tenant_page']);
        $is_auth_page = !empty($GLOBALS['is_auth_page']);
        $is_root_index = !empty($GLOBALS['is_root_index']);
        $is_booking_page = !empty($GLOBALS['is_booking_page']);
        $role = (string) ($GLOBALS['role'] ?? $_SESSION['role'] ?? 'guest');
        $is_fast_setup_page = !empty($GLOBALS['is_fast_setup_page']);
        $is_register_page = !empty($GLOBALS['is_register_page']);
        $is_forum_page = !empty($GLOBALS['is_forum_page']);
        $is_landing_page = !empty($GLOBALS['is_landing_page']);
        $is_android_app = !empty($GLOBALS['is_android_app']);
        $is_google_campaign = !empty($GLOBALS['is_google_campaign']);
        $show_impersonation_modal = !empty($GLOBALS['show_impersonation_modal']);
        $is_katalog_page = !empty($GLOBALS['is_katalog_page']);
        $is_campaign_page = !empty($GLOBALS['is_campaign_page']);

        $externalScripts = [];

        $externalScripts[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';

        if ($is_logged_in) {
            $externalScripts[] = 'https://js.pusher.com/8.2.0/pusher.min.js';
            $externalScripts[] = 'https://js.pusher.com/beams/2.1.0/push-notifications-cdn.js';
        }

        $coreScripts = [
            'core/cookies.js',
            'core/lazy-css.js',
            'core/lavdin_toast.js',
            'core/lavdin_csrf.js',
            'core/lavdin_ui_core.js',
            'core/lavdin_skeletons.js',
            'core/graphics-manager.js',
            'core/lavdin_auth.js',
            'core/lavdin_ajax.js',
            'core/lavdin_transitions.js',
            'core/layout_init.js',
            'core/lavdin_global_events.js',
            'core/lavdin_analytics.js',
            'core/lavdin_tracking.js',
            'core/capacitor_bridge.js',
            'core/lavdin_login_confirmation.js',
        ];
        if ($is_logged_in && !$is_tenant_page) {
            $coreScripts[] = 'core/lavdin_theme.js';
        }

        $bundles = [
            'vendor' => [
                'bootstrap.bundle.min.js',
                'sweetalert2@11.js',
            ],
            'core' => $coreScripts,
            'state_root' => [],
            'state_auth' => [],
            'state_tenant' => [],
            'state_landing' => [],
            'state_booking' => [],
            'state_katalog' => [],
            'state_forum' => [],
            'lazy_components' => [],
            'role_company_admin' => [],
            'role_superadmin' => [],
            'role_employee' => [],
            'role_user' => []
        ];

        if ($is_katalog_page) {
            $bundles['state_katalog'][] = 'public/katalog.js';
        }
        if ($is_tenant_page) {
            array_push($bundles['state_tenant'], ...self::TENANT_SCRIPTS);
        }

        if ($is_root_index && !$is_tenant_page && !$is_android_app || $is_campaign_page) {
            $bundles['state_root'][] = 'support_chat_widget.js';
        }

        if ($is_register_page) {
            $bundles['state_auth'][] = 'auth/registration_wizard.js';
        }

        if ($is_forum_page) {
            $bundles['state_forum'][] = 'public/lavdin_forum.js';
        }

        $is_real_superadmin = isset($_SESSION['role']) && $_SESSION['role'] === 'superadmin' || !empty($_SESSION['simulated_role']) || !empty($_SESSION['impersonator_id']);
        if (in_array($role, ['company_admin', 'admin', 'superadmin'], true) || $is_real_superadmin) {
            $bundles['vendor'][] = 'chart.min.js';
            $bundles['vendor'][] = 'superadmin/superadmin_tiermulator.js';
        }

        if (in_array($role, ['company_admin', 'admin', 'superadmin', 'employee'], true)) {
            $bundles['core'][] = 'booking/lavdin_reservations_notifications.js';
        }

        if ($is_logged_in) {
            if ($show_impersonation_modal) {
                $bundles['lazy_components'][] = 'auth/impersonation_alert.js';
            }

            if (!$is_auth_page) {
                array_push(
                    $bundles['core'],
                    'core/lavdin_social.js',
                    'core/lavdin_chat_notifications.js',
                    'core/lavdin_chat_engine.js'
                );

                array_push(
                    $bundles['lazy_components'],
                    'core/sidebar_accordions.js',
                    'core/sidebar_navigation.js',
                    'core/search_engine.js',
                    'core/security_alerts.js',
                    'core/inline_ui.js'
                );

                if (in_array($role, ['company_admin', 'admin'], true) && empty($is_fast_setup_page)) {
                    $bundles['role_company_admin'][] = 'booking/smart_calendar.js';
                }

                if (in_array($role, ['company_admin', 'admin'], true)) {
                    array_push(
                        $bundles['role_company_admin'],
                        'admin/tutorial.js',
                        'admin/dashboard_enhancements.js',
                        'admin/admin_index.js',
                        'admin/fast_setup_wizard.js',
                        'admin/admin_book_manual.js',
                        'admin/admin_reservations.js',
                        'admin/admin_clients.js',
                        'admin/admin_chat.js',
                        'admin/admin_marketing.js',
                        'admin/admin_settings.js',
                        'admin/admin_settings_team.js',
                        'admin/admin_settings_services.js',
                        'admin/admin_settings_gallery.js',
                        'admin/admin_settings_custom_sections.js',
                        'admin/admin_knowledges.js',
                        'admin/admin_lections.js',
                        'admin/admin_products.js',
                        'admin/subdomain_onboarding.js',
                        'user/user_profile.js',
                        'admin/admin_sessions.js'
                    );
                } elseif (in_array($role, ['employee', 'user'], true)) {
                    if ($role === 'employee') {
                        array_push(
                            $bundles['role_employee'],
                            'admin/admin_chat.js',
                            'employee/employee_profile_events.js',
                            'employee/employee_clients_events.js',
                            'employee/employee_dashboard_events.js',
                            'admin/admin_sessions.js'
                        );
                    } else {
                        array_push(
                            $bundles['role_user'],
                            'admin/admin_chat.js',
                            'user/user_dashboard_events.js',
                            'user/user_profile.js',
                            'user/user_favorites.js',
                            'admin/admin_sessions.js'
                        );
                    }
                }

                if ($role === 'superadmin') {
                    array_push(
                        $bundles['role_superadmin'],
                        'admin/admin_index.js',
                        'admin/fast_setup_wizard.js',
                        'admin/admin_book_manual.js',
                        'admin/admin_reservations.js',
                        'admin/admin_clients.js',
                        'admin/admin_chat.js',
                        'admin/admin_marketing.js',
                        'admin/admin_settings.js',
                        'admin/admin_settings_team.js',
                        'admin/admin_settings_services.js',
                        'admin/admin_settings_gallery.js',
                        'admin/admin_settings_custom_sections.js',
                        'admin/admin_knowledges.js',
                        'admin/admin_lections.js',
                        'admin/admin_products.js',
                        'superadmin/superadmin_users.js',
                        'superadmin/superadmin_companies.js',
                        'superadmin/ads_google.js',
                        'superadmin/superadmin_profile.js',
                        'superadmin/superadmin_dashboard.js',
                        'superadmin/superadmin_dashboard_events.js',
                        'superadmin/superadmin_personal.js',
                        'superadmin/superadmin_settings.js',
                        'superadmin/superadmin_categories.js',
                        'superadmin/superadmin_analytics.js',
                        'superadmin/superadmin_campaigns.js',
                        'superadmin/superadmin_roles.js',
                        'admin/admin_sessions.js'
                    );
                }
            }
        }

        if ($is_booking_page) {
            $bundles['state_booking'] = self::BOOKING_SCRIPTS;
        }

        if ($is_landing_page) {
            $bundles['state_landing'] = self::PUBLIC_SCRIPTS;
        }

        if ($is_google_campaign) {
            $bundles['state_campaign'] = ['core/lavdin-config.js', 'core/lavdin.js'];
        }

        if ($is_logged_in) {
            $bundles['vendor'][] = 'cropper.min.js';
            $bundles['core'][] = 'core/lavdin_global_cropper.js';
        }

        self::$resolvedConfig = [
            'vendorScripts' => $externalScripts,
            'bundles' => $bundles
        ];

        $bundledScriptsList = [];
        foreach ($bundles as $bundleScripts) {
            foreach ($bundleScripts as $s) {
                if ($s !== '') {
                    $cleanName = basename(explode('?', (string) $s, 2)[0]);
                    if (str_ends_with(strtolower($cleanName), '.js')) {
                        $cleanName = substr($cleanName, 0, -3);
                    }
                    if ($cleanName !== '') {
                        $bundledScriptsList[] = $cleanName;
                    }
                }
            }
        }
        self::addVar('bundled_scripts', array_values(array_unique($bundledScriptsList)));

        return self::$resolvedConfig;
    }

    /**
     * Compiles, caches, and returns the public URL for a specific named bundle of scripts.
     *
     * @param string $bundleName Bundle identifier
     * @param array<int, string> $scripts List of script paths
     * @param string $baseDir Assets base filesystem directory
     * @param string $cacheDir Cache storage directory
     * @param string $version Cache-busting version token
     * @return array{url: string|null, fallback: bool} Bundle URL or fallback flag
     */
    private static function getBundleUrl(string $bundleName, array $scripts, string $baseDir, string $cacheDir, string $version): array
    {
        $scripts = array_values(array_filter($scripts, fn ($s) => !empty(trim((string) $s))));
        if (empty($scripts)) {
            return ['url' => null, 'fallback' => false];
        }

        $signatureHash = md5(implode('|', $scripts));
        if (isset(self::$resolvedBundles[$signatureHash])) {
            return self::$resolvedBundles[$signatureHash];
        }

        $isProduction = (function_exists('env') ? env('APP_ENV') : ($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? null)) === 'production';
        $filePaths = [];
        $maxMtime = 0;

        if ($isProduction) {
            $mtimeHash = substr(md5((string) $version), 0, 10);
            $bundleFilename = "bundle_{$bundleName}_{$signatureHash}_{$mtimeHash}.js";
            $bundlePath = "$cacheDir/$bundleFilename";

            if (file_exists($bundlePath)) {
                $result = ['url' => "/assets/js/cache/$bundleFilename?v=$version", 'fallback' => false];
                self::$resolvedBundles[$signatureHash] = $result;
                return $result;
            }
        }

        $missing = false;
        foreach ($scripts as $script) {
            $path = self::resolveScriptFullPath($script, $baseDir);
            if (!$path || !file_exists($path) || is_dir($path)) {
                $missing = true;
                break;
            }
            $filePaths[] = $path;

            if (!$isProduction) {
                $mtime = filemtime($path);
                if ($mtime > $maxMtime) {
                    $maxMtime = $mtime;
                }
            }
        }

        if ($missing) {
            $result = ['url' => null, 'fallback' => true];
            self::$resolvedBundles[$signatureHash] = $result;
            return $result;
        }

        $mtimeHash = (!$isProduction) ? substr(md5((string) $maxMtime), 0, 10) : substr(md5((string) $version), 0, 10);

        $bundleFilename = "bundle_{$bundleName}_{$signatureHash}_{$mtimeHash}.js";
        $bundlePath = "$cacheDir/$bundleFilename";

        if (!file_exists($bundlePath)) {
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }

            $lockFile = "$cacheDir/bundle_{$bundleName}_{$signatureHash}.lock";
            $lockFp = @fopen($lockFile, 'c+');

            if ($lockFp && flock($lockFp, LOCK_EX)) {
                if (!file_exists($bundlePath)) {
                    $oldBundles = glob("$cacheDir/bundle_{$bundleName}_{$signatureHash}_*.js");

                    $tempFile = tempnam($cacheDir, 'lavdin_js_');
                    if ($tempFile !== false) {
                        $bundleContent = "/* Bundled by JsLoader ($bundleName) */\n\n";

                        foreach ($filePaths as $path) {
                            $content = file_get_contents($path);
                            if ($content !== false) {
                                $bundleContent .= "/* --- " . basename($path) . " --- */\n" . $content . "\n;\n\n";
                            }
                        }

                        if (file_put_contents($tempFile, $bundleContent) !== false) {
                            self::minifyBundleFile($tempFile);
                            @chmod($tempFile, 0664);
                            $renamed = @rename($tempFile, $bundlePath);
                            if (!$renamed && file_exists($tempFile)) {
                                $renamed = @copy($tempFile, $bundlePath);
                                @unlink($tempFile);
                            }
                            if ($renamed) {
                                if ($oldBundles) {
                                    foreach ($oldBundles as $oldBundle) {
                                        if (is_file($oldBundle) && $oldBundle !== $bundlePath) {
                                            @unlink($oldBundle);
                                        }
                                    }
                                }
                            } else {
                                @unlink($tempFile);
                            }
                        } else {
                            @unlink($tempFile);
                        }
                    }
                }

                flock($lockFp, LOCK_UN);
                fclose($lockFp);
            } elseif ($lockFp) {
                fclose($lockFp);
            }
        }

        $result = file_exists($bundlePath)
            ? ['url' => "/assets/js/cache/$bundleFilename?v=$version", 'fallback' => false]
            : ['url' => null, 'fallback' => true];

        self::$resolvedBundles[$signatureHash] = $result;
        return $result;
    }

    /**
     * Iterates over resolved bundles and generates corresponding <script> tags or fallback scripts.
     *
     * @param array<string, array> $bundles Map of bundle names to file lists
     * @param string $baseDir Assets base directory
     * @param string $cacheDir Cache directory
     * @param string $armor Nonce attribute string
     * @param string $version Version query string
     * @return string Rendered HTML script tags
     */
    private static function buildBundlesHtml(array $bundles, string $baseDir, string $cacheDir, string $armor, string $version): string
    {
        $bundlesHtml = '';
        $armorAttr = self::formatArmor($armor);

        foreach ($bundles as $bundleName => $scripts) {
            if (empty($scripts)) {
                continue;
            }

            $bundleKey = "bundle_$bundleName";
            if (isset(self::$renderedScripts[$bundleKey])) {
                continue;
            }

            $bundleInfo = self::getBundleUrl($bundleName, $scripts, $baseDir, $cacheDir, $version);

            if ($bundleInfo['fallback']) {
                $bundlesHtml .= self::renderIndividualScripts($scripts, $armor, $version);
            } else {
                foreach ($scripts as $script) {
                    self::$renderedScripts[$script] = true;
                    self::$renderedScripts[basename((string) $script)] = true;
                    $rel = self::resolveScriptRelativePath((string) $script, $baseDir);
                    if ($rel !== null) {
                        $cleanRel = explode('?', $rel, 2)[0];
                        self::$renderedScripts[$rel] = true;
                        self::$renderedScripts[$cleanRel] = true;
                        self::$renderedScripts["/assets/js/$cleanRel"] = true;
                    }
                }
                $url = (string) $bundleInfo['url'];
                $escapedUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
                $bundlesHtml .= "<script defer src=\"$escapedUrl\"$armorAttr></script>\n";
            }
            self::$renderedScripts[$bundleKey] = true;
        }

        return $bundlesHtml;
    }

    /**
     * Renders individual non-bundled <script> tags when bundling is bypassed or in fallback mode.
     *
     * @param array<int, string> $scripts List of script paths
     * @param string $armor Nonce attribute string
     * @param string $version Version query string
     * @return string Rendered HTML script tags
     */
    private static function renderIndividualScripts(array $scripts, string $armor, string $version): string
    {
        $html = '';
        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $armorAttr = self::formatArmor($armor);

        foreach ($scripts as $script) {
            $baseName = basename((string) $script);
            if (isset(self::$renderedScripts[$script]) || isset(self::$renderedScripts[$baseName])) {
                continue;
            }
            $rel = self::resolveScriptRelativePath((string) $script, $baseDir);
            $url = self::formatScriptUrl($rel ?? (string) $script, $version);
            $escapedUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            $html .= "<script defer src=\"$escapedUrl\"$armorAttr></script>\n";
            self::$renderedScripts[$script] = true;
            self::$renderedScripts[$baseName] = true;
            if ($rel !== null) {
                self::$renderedScripts[$rel] = true;
            }
        }
        return $html;
    }

    /**
     * Serializes registered global variables into a protected window.LAVDIN initialization script.
     *
     * @param string $armor Nonce attribute string
     * @return string Rendered HTML script block
     */
    private static function getGlobalVarsHtml(string $armor): string
    {
        if (empty(self::$globalVars)) {
            return '';
        }

        $varsToRender = [];
        foreach (self::$globalVars as $key => $value) {
            $trimmedKey = trim((string) $key);
            $lowerKey = strtolower($trimmedKey);

            // Guard against prototype pollution and empty keys
            if ($lowerKey === '' || $lowerKey === '__proto__' || $lowerKey === 'constructor' || $lowerKey === 'prototype') {
                continue;
            }

            try {
                $serialized = serialize($value);
            } catch (\Throwable) {
                try {
                    $serialized = json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE);
                } catch (\Throwable) {
                    $serialized = null;
                }
            }

            if (!isset(self::$renderedVars[$trimmedKey]) || self::$renderedVars[$trimmedKey] !== $serialized) {
                $varsToRender[$trimmedKey] = $value;
                self::$renderedVars[$trimmedKey] = $serialized;
            }
        }

        if (empty($varsToRender)) {
            return '';
        }

        $jsonVars = json_encode(
            $varsToRender,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($jsonVars === false) {
            $jsonVars = '{}';
        }

        $windowAssignments = '';
        foreach ($varsToRender as $key => $value) {
            $keyJson = json_encode((string) $key, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            $windowAssignments .= "window[$keyJson] = window.LAVDIN[$keyJson];\n";
        }

        $armorAttr = self::formatArmor($armor);
        return "<script$armorAttr>\nwindow.LAVDIN = Object.assign(window.LAVDIN || {}, $jsonVars);\n$windowAssignments</script>\n";
    }

    /**
     * Resolves and renders an individual script entrypoint with version query strings.
     *
     * @param string $entry Script entry filename or path
     * @param string $armor Nonce attribute string
     * @return string Rendered HTML script tag
     */
    private static function renderEntry(string $entry, string $armor): string
    {
        $entry = trim($entry);
        if ($entry === '') {
            return '';
        }

        $armorAttr = self::formatArmor($armor);

        // Support external URLs in renderEntry
        if (str_starts_with($entry, 'http://') || str_starts_with($entry, 'https://') || str_starts_with($entry, '//')) {
            if (isset(self::$renderedScripts[$entry])) {
                return '';
            }
            self::$renderedScripts[$entry] = true;
            $escapedScriptUrl = htmlspecialchars($entry, ENT_QUOTES, 'UTF-8');
            return "<script defer src=\"$escapedScriptUrl\"$armorAttr></script>\n";
        }

        // Split off query string and fragment
        $query = '';
        if (($qPos = strpos($entry, '?')) !== false) {
            $query = substr($entry, $qPos + 1);
            $entryPath = substr($entry, 0, $qPos);
        } elseif (($hPos = strpos($entry, '#')) !== false) {
            $query = substr($entry, $hPos + 1);
            $entryPath = substr($entry, 0, $hPos);
        } else {
            $entryPath = $entry;
        }

        $baseName = basename($entryPath);
        if (str_ends_with(strtolower($baseName), '.js')) {
            $entryFile = $baseName;
            $entryName = substr($baseName, 0, -3);
        } else {
            $entryFile = "$baseName.js";
            $entryName = $baseName;
        }

        if (isset(self::$renderedScripts[$entryFile]) || isset(self::$renderedScripts[$entryName])) {
            return '';
        }

        $baseDir = dirname(__DIR__, 3) . '/assets/js';
        $entryPathWithJs = str_ends_with(strtolower($entryPath), '.js') ? $entryPath : "$entryPath.js";
        $rel = self::resolveScriptRelativePath($entryPathWithJs, $baseDir);
        if ($rel === null) {
            $rel = self::resolveScriptRelativePath($entryFile, $baseDir);
        }

        if ($rel === null) {
            return '';
        }

        $cleanRel = explode('?', $rel, 2)[0];
        if (!file_exists("$baseDir/$cleanRel")) {
            return '';
        }

        if (isset(self::$renderedScripts[$cleanRel]) || isset(self::$renderedScripts[$rel])) {
            return '';
        }

        $version = (string) (defined('APP_VERSION') ? APP_VERSION : time());
        $cleanQuery = ltrim($query, '&');
        $scriptToFormat = $cleanQuery !== '' ? "$cleanRel?$cleanQuery" : $cleanRel;
        $scriptUrl = self::formatScriptUrl($scriptToFormat, $version);

        self::$renderedScripts[$entryFile] = true;
        self::$renderedScripts[$entryName] = true;
        self::$renderedScripts[$rel] = true;
        self::$renderedScripts[$cleanRel] = true;
        self::$renderedScripts["/assets/js/$cleanRel"] = true;
        self::$renderedScripts[$scriptUrl] = true;

        $escapedScriptUrl = htmlspecialchars($scriptUrl, ENT_QUOTES, 'UTF-8');
        return "<script defer src=\"$escapedScriptUrl\"$armorAttr></script>\n";
    }

    /**
     * Minifies a bundled JS file using Terser if available, falling back to pure PHP JsMinifier.
     */
    public static function minifyBundleFile(string $filePath): bool
    {
        if (!file_exists($filePath)) {
            return false;
        }

        static $terserPath = null;
        if ($terserPath === null) {
            if (@is_executable('/usr/bin/terser')) {
                $terserPath = '/usr/bin/terser';
            } elseif (@is_executable('/usr/local/bin/terser')) {
                $terserPath = '/usr/local/bin/terser';
            } elseif (function_exists('shell_exec')) {
                $terserBin = trim((string) @shell_exec('which terser 2>/dev/null'));
                $terserPath = ($terserBin !== '' && @is_executable($terserBin)) ? $terserBin : false;
            } else {
                $terserPath = false;
            }
        }

        // 1. Try system Terser if available (e.g. local build / environments with Node)
        if ($terserPath !== false && function_exists('exec')) {
            $minifiedTemp = "$filePath.min";
            $cmd = escapeshellarg($terserPath) . ' ' . escapeshellarg($filePath) . ' --compress --mangle -o ' . escapeshellarg($minifiedTemp) . ' 2>&1';
            $output = [];
            $exitCode = 0;
            @exec($cmd, $output, $exitCode);

            if ($exitCode === 0 && file_exists($minifiedTemp) && filesize($minifiedTemp) > 0) {
                @chmod($minifiedTemp, 0664);
                @rename($minifiedTemp, $filePath);
                return true;
            }

            if (file_exists($minifiedTemp)) {
                @unlink($minifiedTemp);
            }
        }

        // 2. Pure PHP minification fallback (requires zero external binaries, works on remote servers without Node/apt)
        try {
            $rawContent = @file_get_contents($filePath);
            if ($rawContent !== false && $rawContent !== '') {
                require_once __DIR__ . '/JsMinifier.php';
                $minified = JsMinifier::minify($rawContent, ['flaggedComments' => false]);
                if ($minified !== '' && strlen($minified) < strlen($rawContent)) {
                    $minTemp = "$filePath.min";
                    if (@file_put_contents($minTemp, $minified) !== false) {
                        @chmod($minTemp, 0664);
                        @rename($minTemp, $filePath);
                        return true;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('JsLoader: Pure PHP minification fallback failed for ' . basename($filePath) . ': ' . $e->getMessage());
        }

        return false;
    }
}

if (!class_exists('JsLoader', false)) {
    class_alias(JsLoader::class, 'JsLoader');
}
