<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Bootstrap\App;

use function count;
use function defined;
use function in_array;

/**
 * RequestContext
 * What it does: Analyzes the incoming HTTP request (`$_SERVER` and URI) to determine the context of the page load.
 * How it does it: Parses the host, path, and headers to identify if the request is an AJAX call, what subdomain it's hitting (tenant vs root), and what category of page it is (auth, admin, client, etc.).
 */

class RequestContext
{
    private string $uri;
    private string $uri_path;
    private bool $is_ajax;
    private bool $is_fast_cacheable;
    private bool $is_subdomain;
    private string $current_subdomain;
    private string $app_domain;

    // Page flags
    private bool $is_auth_page = false;
    private bool $is_tenant_page = false;
    private bool $is_chat_page = false;
    private bool $is_landing_page = false;
    private bool $is_admin_page = false;
    private bool $is_profile_page = false;
    private bool $is_booking_page = false;
    private bool $is_service_detail_page = false;
    private bool $is_recovery_page = false;
    private bool $is_root_index = false;
    private bool $is_login_page = false;
    private bool $is_register_page = false;
    private bool $is_katalog_page = false;

    private bool $is_client_page = false;
    private bool $is_utility_subdomain = false;
    private bool $is_forum_page = false;
    private bool $is_gdpr_page = false;
    private bool $is_superadmin_settings = false;
    private bool $is_superadmin_page = false;
    private bool $is_superadmin_categories = false;
    private bool $is_superadmin_roles = false;
    private bool $is_android_app = false;

    /**
     * Constructor.
     * What it does: Bootstraps the request analysis.
     * How it does it: Takes the `$_SERVER` array, parses the URI, detects AJAX requests via headers (`X-Requested-With`, `X-LAVDIN-AJAX`, `Accept: application/json`), and checks if the page is safely cacheable. Then it triggers subdomain and page evaluations.
     */
    public function __construct(private array $server)
    {
        $this->uri = $server['REQUEST_URI'] ?? '';
        $this->uri_path = parse_url($this->uri, PHP_URL_PATH) ?: '/';

        $this->is_ajax = !empty($server['HTTP_X_LAVDIN_AJAX']) && $server['HTTP_X_LAVDIN_AJAX'] === 'true' ||
            !empty($server['HTTP_X_REQUESTED_WITH']) && strtolower($server['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' ||
            !empty($server['HTTP_SEC_FETCH_MODE']) && $server['HTTP_SEC_FETCH_MODE'] === 'cors' ||
            isset($server['HTTP_ACCEPT']) && strpos($server['HTTP_ACCEPT'], 'application/json') !== false;

        $this->is_android_app =
            strpos($server['HTTP_USER_AGENT'] ?? '', 'LavdinAndroidApp') !== false ||
            strpos($server['HTTP_X_REQUESTED_WITH'] ?? '', 'com.lavdin.app') !== false ||
            strpos($server['HTTP_X_REQUESTED_WITH'] ?? '', 'sk.lavdin.app') !== false ||
            isset($_COOKIE['is_android_app']) && $_COOKIE['is_android_app'] === '1' ||
            isset($_COOKIE['mock_android_app']) && $_COOKIE['mock_android_app'] === '1' ||
            isset($_GET['mock']) && $_GET['mock'] === 'android_app';

        if ($this->is_android_app && !isset($_COOKIE['is_android_app']) && !isset($_GET['mock'])) {
            setcookie('is_android_app', '1', [
                'expires' => time() + 86400 * 30,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        if (isset($_GET['mock'])) {
            if ($_GET['mock'] === 'android_app') {
                setcookie('mock_android_app', '1', [
                    'expires' => time() + 86400 * 30,
                    'path' => '/',
                    'secure' => true,
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
                $this->is_android_app = true;
            } elseif ($_GET['mock'] === '0') {
                setcookie('mock_android_app', '', [
                    'expires' => time() - 3600,
                    'path' => '/',
                    'secure' => true,
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
                setcookie('is_android_app', '', [
                    'expires' => time() - 3600,
                    'path' => '/',
                    'secure' => true,
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
                $this->is_android_app = false;
            }
        }


        $method = strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));
        $this->is_fast_cacheable = $method === 'GET' && !$this->is_ajax && $this->uri_path === '/' && empty($_GET) && empty($_POST) && !isset($_COOKIE['LAVDIN_SESS']);

        $this->evaluateDomain();
        $this->evaluatePages();
    }

    /**
     * Evaluate Domain and Subdomain.
     * What it does: Figures out if the app is being accessed via a custom tenant subdomain.
     * How it does it: Compares the `HTTP_HOST` against the configured base `APP_DOMAIN`. If it's a sub-level domain (like `salon.lavdin.sk`), it marks `$is_subdomain` as true and extracts the prefix (`salon`).
     */
    private function evaluateDomain(): void
    {
        $this->app_domain = defined('APP_DOMAIN') ? APP_DOMAIN : (function_exists('get_app_base_domain') ? App::getAppBaseDomain() : 'lavdin.sk');
        $current_host = $this->server['HTTP_HOST'] ?? '';
        if (strpos($current_host, ':') !== false) {
            $current_host = explode(':', $current_host)[0];
        }

        $this->is_subdomain = false;
        $this->current_subdomain = '';

        if ($current_host !== $this->app_domain && $current_host !== "www.{$this->app_domain}" && !filter_var($current_host, FILTER_VALIDATE_IP) && $current_host !== 'localhost' && $current_host !== '127.0.0.1') {
            $parts = explode('.', $current_host);
            if (count($parts) > 2 || count($parts) == 2 && strpos($this->app_domain, '.') === false) {
                $this->is_subdomain = true;
                $this->current_subdomain = strtolower($parts[0]);
            }
        }
    }

    /**
     * Evaluate Page Type.
     * What it does: Sets boolean flags describing the nature of the requested route.
     * How it does it: Inspects the URI path (e.g., checking if it starts with `/admin/` or `/user/`) to populate variables like `$is_admin_page`, `$is_auth_page`, etc.
     */
    private function evaluatePages(): void
    {
        // Note: $page_title is often set globally before init, we approximate without it or allow setters later

        $this->is_chat_page = strpos($this->uri_path, '/chat') !== false || $this->current_subdomain === 'chat';
        $this->is_landing_page = $this->uri_path === '/' || $this->uri_path === '/index';
        $this->is_root_index = $this->is_landing_page;
        $this->is_admin_page = strpos($this->uri_path, '/admin/') === 0 || $this->uri_path === '/admin';
        $this->is_client_page = strpos($this->uri_path, '/user/') === 0 || $this->uri_path === '/user';

        $this->is_utility_subdomain = in_array($this->current_subdomain, ['www', 'panel', 'ftp', 'mail', 'forum', 'chat']);

        $this->is_register_page = strpos($this->uri_path, '/register') !== false;
        $this->is_login_page = strpos($this->uri_path, '/login') !== false;
        $this->is_auth_page = $this->is_login_page || $this->is_register_page || strpos($this->uri_path, '/auth/') !== false || in_array($this->uri_path, ['/verify', '/activate', '/logout', '/reset-password', '/recovery']);

        $this->is_booking_page = $this->uri_path === '/booking' || str_starts_with($this->uri_path, '/booking/');


        $this->is_forum_page = $this->current_subdomain === 'forum' && !$this->is_admin_page && !$this->is_client_page && !$this->is_auth_page;
        // UPDATE 1: include the canonical legal center/documents and Cookies page in the existing legal-page layout state.
        $this->is_gdpr_page = str_starts_with($this->uri_path, '/legal') || in_array($this->uri_path, ['/terms', '/policy', '/privacy', '/cookies'], true);
        $this->is_superadmin_settings = $this->uri_path === '/superadmin/settings' || $this->uri_path === '/superadmin/settings.php';
        $this->is_superadmin_page = strpos($this->uri_path, '/superadmin/') === 0 || $this->uri_path === '/superadmin';
        $this->is_superadmin_categories = $this->uri_path === '/superadmin/categories' || $this->uri_path === '/superadmin/categories.php';
        $this->is_superadmin_roles = $this->uri_path === '/superadmin/roles' || $this->uri_path === '/superadmin/roles.php';
    }

    /**
     * Subdomain Isolation Enforcement.
     * What it does: Prevents unauthorized routes from being accessed on special subdomains (like the forum).
     * How it does it: If on the `forum` subdomain, it checks the path against a strict whitelist of allowed routes. If not allowed, it forces a redirect back to the main app domain.
     */
    public function handleSubdomainIsolation(): void
    {
        if ($this->current_subdomain === 'forum') {
            $forum_allowed = ['/', '/index.php', '/forum.php', '/category.php', '/topic.php', '/create_topic.php', '/category', '/topic', '/create_topic'];

            $is_allowed = in_array($this->uri_path, $forum_allowed) ||
                strpos($this->uri_path, '/assets/') === 0 ||
                strpos($this->uri_path, '/app/Core/ajax/') === 0 ||
                strpos($this->uri_path, '/api/') === 0;

            if (!$is_allowed) {
                $protocol = defined('APP_PROTOCOL') ? APP_PROTOCOL : 'https://';
                $rawUri = str_replace(["\r", "\n"], '', (string) ($this->server['REQUEST_URI'] ?? '/'));
                $safeUri = '/' . ltrim($rawUri, '/\\@');
                header('Location: ' . $protocol . $this->app_domain . $safeUri);
                exit;
            }
        }
    }

    // Getters

    /**
     * Checks if current request is an asynchronous AJAX call.
     *
     * @return bool True if AJAX header or JSON accept header present
     */
    public function isAjax(): bool
    {
        return $this->is_ajax;
    }

    /**
     * Checks if request originated from the native Android application wrapper.
     *
     * @return bool True if client is Android app
     */
    public function isAndroidApp(): bool
    {
        return $this->is_android_app;
    }

    /**
     * Determines whether request qualifies for fast full-page static caching.
     *
     * @return bool True if unauthenticated GET request on root path
     */
    public function isFastCacheable(): bool
    {
        return $this->is_fast_cacheable;
    }

    /**
     * Checks if current route corresponds to an authentication endpoint.
     *
     * @return bool True if authentication route
     */
    public function isAuthPage(): bool
    {
        return $this->is_auth_page;
    }

    /**
     * Checks if current route is within the tenant admin dashboard scope.
     *
     * @return bool True if admin dashboard route
     */
    public function isAdminPage(): bool
    {
        return $this->is_admin_page;
    }

    /**
     * Returns the detected tenant or service subdomain prefix.
     *
     * @return string Subdomain slug or empty string
     */
    public function getCurrentSubdomain(): string
    {
        return $this->current_subdomain;
    }

    /**
     * Checks if request targets the application homepage / landing route.
     *
     * @return bool True if root index route
     */
    public function isRootIndex(): bool
    {
        return $this->is_root_index;
    }

    /**
     * Checks if requested route is the superadmin category management interface.
     *
     * @return bool True if superadmin categories page
     */
    public function isSuperadminCategories(): bool
    {
        return $this->is_superadmin_categories;
    }

    /**
     * Checks if requested route is the superadmin role management interface.
     *
     * @return bool True if superadmin roles page
     */
    public function isSuperadminRoles(): bool
    {
        return $this->is_superadmin_roles;
    }

    /**
     * Serializes all parsed request contextual flags and parameters into an associative array.
     *
     * @return array<string, mixed> Request context state map
     */
    public function toArray(): array
    {
        return [
            'app_domain' => $this->app_domain,
            'is_subdomain' => $this->is_subdomain,
            'current_subdomain' => $this->current_subdomain,
            'is_ajax' => $this->is_ajax,
            'is_fast_cacheable' => $this->is_fast_cacheable,
            'is_chat_page' => $this->is_chat_page,
            'is_landing_page' => $this->is_landing_page,
            'is_admin_page' => $this->is_admin_page,
            'is_client_page' => $this->is_client_page,
            'is_utility_subdomain' => $this->is_utility_subdomain,
            'is_auth_page' => $this->is_auth_page,
            'is_register_page' => $this->is_register_page,
            'is_login_page' => $this->is_login_page,
            'is_booking_page' => $this->is_booking_page,

            'is_forum_page' => $this->is_forum_page,
            'is_superadmin_settings' => $this->is_superadmin_settings,
            'is_superadmin_page' => $this->is_superadmin_page,
            'is_superadmin_categories' => $this->is_superadmin_categories,
            'is_superadmin_roles' => $this->is_superadmin_roles,
            'is_gdpr_page' => $this->is_gdpr_page,
            'is_android_app' => $this->is_android_app,
        ];
    }

    /**
     * Exports all the parsed flags as global variables for backward compatibility
     * with existing controllers and views.
     * What it does: Makes the object's properties available globally (e.g., `$is_ajax`).
     * How it does it: Loops through its own properties using `get_object_vars()` and copies them into the `$GLOBALS` array.
     */
    public function exportGlobals(): void
    {
        foreach (get_object_vars($this) as $key => $value) {
            if ($key !== 'server') {
                $GLOBALS[$key] = $value;
            }
        }

        // Ensure defaults for optional globals
        $GLOBALS['extra_head'] ??= '';
        $GLOBALS['role'] ??= null;
        $GLOBALS['user_role'] ??= '';
    }
}
