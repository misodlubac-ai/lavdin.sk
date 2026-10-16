<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Controllers\Public\PublicForumController;
use App\Core\Auth;
use App\Core\Classes\TenantDataProvider;
use App\Core\Classes\View;
use App\Core\Http\Request;
use App\Core\Routing\Router;
use App\Services\Routing;

use function defined;
use function in_array;

/**
 * Main Application Router
 * Unifies the routing logic previously found in index.php
 */
class AppDispatcher
{
    /**
     * Main entry point for routing logic.
     * What it does: Decides whether the current request is for a tenant subdomain, a main domain, or needs redirection.
     * How it does it: Examines the host and URI. If the user is on the main domain but logged in, it redirects them.
     * Otherwise, it splits the routing flow between `dispatchTenantSubdomain()` and `dispatchMainDomain()`.
     */
    public static function dispatch(bool $is_subdomain, ?string $current_subdomain, bool $is_utility_subdomain, bool $is_logged_in): void
    {
        define('MAIN_ROUTING', true);
        // 1. Determine Subdomain Context
        $subdomain = ($is_subdomain && !$is_utility_subdomain) ? $current_subdomain : null;

        $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: ''), '/');
        if (!$subdomain && $current_subdomain !== 'forum' && $is_logged_in) {
            if ($path === '' || $path === '/index.php' || $path === '/index' || $path === '/login' || $path === '/login.php') {
                $GLOBALS["app"]->get(Auth::class)->redirectLoggedInUser();
            }
        }
        if ($subdomain) {
            self::dispatchTenantSubdomain($subdomain);
        } else {
            self::dispatchMainDomain($current_subdomain);
        }
    }
    /**
     * Handle routing for tenant-specific subdomains (e.g., salon.lavdin.sk).
     * What it does: Loads the correct tenant profile, checks their subscription status, and renders their custom theme.
     * How it does it:
     * 1. First allows standard API or specific page routes to bypass normal tenant rendering.
     * 2. Fetches tenant data using the `Routing` service. Redirects to an error page if the tenant doesn't exist.
     * 3. Validates subscription status (active, trial, suspended). Blocks access if the subscription is invalid.
     * 4. Resolves the tenant's chosen theme and renders the tenant page view, injecting state (like whether the admin is viewing their own page).
     */
    private static function dispatchTenantSubdomain(string $subdomain): void
    {
        // Allow specific routes on tenant subdomains (e.g., service detail loaded via AJAX)
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = rtrim((string) (parse_url($uri, PHP_URL_PATH) ?: ''), '/');

        $is_api_route = str_starts_with($path, '/api/');
        $is_allowed_page =
            str_starts_with($path, '/sluzba/') ||
            $path === '/profile' ||
            $path === '/booking' ||
            str_starts_with($path, '/booking/') ||
            $path === '/book' ||
            str_starts_with($path, '/book/') ||
            $path === '/rezervacia' ||
            str_starts_with($path, '/rezervacia/') ||
            $path === '/cancel-reservation' ||
            $path === '/user/cancel_reservation' ||
            $path === '/nahlasit-obsah' ||
            $path === '/gift-cards' ||
            $path === '/eshop' ||
            $path === '/kurzy' ||
            str_starts_with($path, '/checkout/');

        if ($is_api_route || $is_allowed_page) {
            $router = new Router($GLOBALS['app']);
            require dirname(__DIR__) . '/routes.php';
            $is_tenant_page = true;
            $GLOBALS['is_tenant_page'] = true;

            $request = new Request();
            $GLOBALS['app']->set(Request::class, $request);
            if ($router->dispatch($request)) {
                exit;
            }
        }

        $routing = $GLOBALS['app']->get(Routing::class);
        $company_data = $routing->getTenantData($subdomain);

        if (!$company_data) {
            $_SESSION['response_error_type'] = 'default';
            $_SESSION['response_error_subdomain'] = $subdomain;
            header("Location: " . APP_PROTOCOL . APP_DOMAIN . "/response_code");
            exit;
        }

        $company_id = (int) $company_data['company_id'];
        $status = $company_data['subscription_status'] ?? 'active';
        $trial_ends = $company_data['trial_ends_at'] ?? null;

        $is_trial = $status === 'trial';
        $trial_expired = false;

        if ($is_trial && $trial_ends) {
            if (strtotime($trial_ends) <= time()) {
                $trial_expired = true;
            }
        }

        if (in_array($status, ['suspended', 'canceled', 'past_due', 'unpaid']) || $is_trial && $trial_expired) {
            $_SESSION['response_error_type'] = 'suspended';
            $_SESSION['response_error_subdomain'] = $subdomain;
            header('Location: ' . APP_PROTOCOL . APP_DOMAIN . '/response_code');
            exit;
        }

        // Subdomain Permission Gate: Custom subdomain website requires at least Starter tier purchased
        $comp_plan = $company_data['billing_plan'] ?? null;
        if (empty($comp_plan)) {
            try {
                $comp_plan = Database::getInstance()->fetchValue("SELECT billing_plan FROM companies WHERE id = ?", [$company_id]);
            } catch (\Throwable $e) {
                $comp_plan = 'free';
            }
        }
        $comp_plan = (string) ($comp_plan ?: 'free');
        if (function_exists('lavdin_active_simulated_tier') && $sim = lavdin_active_simulated_tier()) {
            $comp_plan = $sim;
        }

        $has_subdomain_feature = function_exists('company_is_premium')
            ? company_is_premium($company_id)
            : (function_exists('plan_has_feature')
                ? (plan_has_feature($comp_plan, 'subdomain') || plan_has_feature($comp_plan, 'own_subdomain') || plan_has_feature($comp_plan, 'website'))
                : ($comp_plan !== 'free'));

        // Decoupled Features: If tenant does not have 'website' active or lacks permission, redirect to their Marketplace Profile, Booking, or Katalog
        if (function_exists('company_has_module') && !company_has_module($company_id, 'website')) {
            $mainDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
            $protocol = defined('APP_PROTOCOL') ? APP_PROTOCOL : 'https://';
            if (company_has_module($company_id, 'catalog_listing')) {
                header("Location: {$protocol}{$mainDomain}/podnik/" . urlencode($subdomain), true, 302);
                exit;
            }
            if (company_has_module($company_id, 'booking')) {
                header("Location: {$protocol}{$mainDomain}/book/" . urlencode($subdomain), true, 302);
                exit;
            }
            header("Location: {$protocol}{$mainDomain}/katalog", true, 302);
            exit;
        }

        if (!$has_subdomain_feature) {
            $mainDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
            $protocol = defined('APP_PROTOCOL') ? APP_PROTOCOL : 'https://';
            if (company_has_module($company_id, 'catalog_listing')) {
                header("Location: {$protocol}{$mainDomain}/podnik/" . urlencode($subdomain), true, 302);
                exit;
            }
            if (company_has_module($company_id, 'booking')) {
                header("Location: {$protocol}{$mainDomain}/book/" . urlencode($subdomain), true, 302);
                exit;
            }
            header("Location: {$protocol}{$mainDomain}/katalog", true, 302);
            exit;
        }

        // Resolve and load theme
        $theme_result = $routing->resolveTheme($company_id);
        $theme_path = $theme_result['theme_path'];
        $active_theme = $theme_result['active_theme'];


        $is_tenant_page = true;
        $GLOBALS['is_tenant_page'] = true;

        // Determine Admin Status using Auth helper
        global $is_admin_on_own_page;
        $is_admin_on_own_page = $GLOBALS["app"]->get(Auth::class)->isAdminOnOwnPage($company_id);
        $GLOBALS['is_admin_on_own_page'] = $is_admin_on_own_page;


        require_once __DIR__ . '/TenantDataProvider.php';
        $tenantData = TenantDataProvider::getTenantData($company_id, !empty($GLOBALS['is_preview']));
        $viewData = [...get_defined_vars(), ...$tenantData];

        View::renderPage($theme_path, $viewData);
        exit;
    }

    /**
     * Handle routing for the main domain (e.g., www.lavdin.sk, forum.lavdin.sk).
     * What it does: Routes requests for the main application pages, marketing pages, API endpoints, and the forum.
     * How it does it:
     * 1. Initializes the declarative router (`\App\Core\Routing\Router`) which loads routes from `routes.php`.
     * 2. If no declarative route matches, it falls back to hardcoded paths (like the forum index).
     * 3. Returns a 404 JSON response for unmatched API routes.
     * 4. Renders the main marketing landing page for the root URI.
     * 5. Finally, returns a standard 404 HTML error page if nothing matches.
     */
    private static function dispatchMainDomain(?string $current_subdomain): void
    {
        // Inject required global variables explicitly to prevent scope pollution
        $is_logged_in = $GLOBALS['is_logged_in'] ?? false;
        $role = $GLOBALS['role'] ?? null;

        $nonce = $GLOBALS['nonce'] ?? '';
        $is_ajax = $GLOBALS['is_ajax'] ?? false;

        // 1. New Declarative Routing (App\Core\Routing\Router)
        $router = new Router($GLOBALS['app']);
        require dirname(__DIR__) . '/routes.php';

        $request = new Request();
        $GLOBALS['app']->set(Request::class, $request);

        if ($router->dispatch($request)) {
            exit;
        }

        // Forum Root / Fallback
        $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: ''), '/');
        $cleanPath = trim($path, '/');

        if ($current_subdomain === 'forum') {
            if ($cleanPath === '' || $cleanPath === 'index.php') {
                global $is_forum_page, $is_landing_page;
                $is_forum_page = true;
                $is_landing_page = true;
                $controller = new PublicForumController();
                $controller->forumView();
                exit;
            }
        }

        // API 404 JSON Fallback
        if (str_starts_with($cleanPath, 'api/') || str_starts_with($cleanPath, 'app/api/') || str_starts_with($cleanPath, 'app/client/admin/api/')) {
            json_response(false, [], 'Endpoint not found', 404);
            exit;
        }

        // Default Landing Page (Only on Root)
        if (
            $cleanPath === '' ||
            $cleanPath === 'index.php' ||
            $cleanPath === 'index'
        ) {
            global
                $is_root_index,
            $is_landing_page,
            $is_katalog_page;

            $is_root_index = true;
            $is_landing_page = true;
            $is_katalog_page = true;

            $landingRequest = new Request($_GET, $_POST, [...$_SERVER, 'REQUEST_URI' => '/landing']);
            $GLOBALS['app']->set(Request::class, $landingRequest);
            if ($router->dispatch($landingRequest)) {
                exit;
            }
        }

        // 404 Not Found HTML Fallback (for ALL unmatched non-API routes)
        @session_write_close();
        http_response_code(404);
        $code = 404;
        $title = "404 Nenájdené";
        $message = "Stránka, ktorú hľadáte, neexistuje.";
        $errorFile = dirname(__DIR__, 2) . '/Views/errors/error.php';
        if (file_exists($errorFile)) {
            require_once $errorFile;
        } else {
            echo "404 Not Found";
        }
        exit;
    }
}
