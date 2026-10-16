<?php

namespace App\Core\Bootstrap;

use App\Core\Auth;
use App\Core\Classes\AppDispatcher;
use App\Core\Classes\AssetBuilder;
use App\Core\Classes\Database;
use App\Core\Classes\DatabaseSessionHandler;
use App\Core\Classes\JsLoader;
use App\Core\Classes\MigrationRunner;
use App\Core\Classes\PluginLoader;
use App\Core\Classes\RequestContext;
use App\Core\Classes\Security;
use App\Core\Classes\SessionContext;
use App\Core\Classes\SimpleContainer;
use App\Core\Classes\SystemGuard;
use App\Core\Exceptions\ExceptionHandler;
use App\Core\RateLimiter;
use App\Core\TrafficFilter;
use App\Services\BillingGatekeeper;
use SessionHandler;
use Throwable;

use function count;
use function defined;
use function strlen;

/**
 * Application Bootstrap Kernel & Lifecycle Orchestrator
 *
 * Controls the entire lifecycle of an incoming web request or CLI invocation:
 * 1. Host Perimeter Validation: Validates HTTP_HOST against allowed patterns (lavdin.sk, lavdin.com, localhost).
 * 2. Telemetry & Timing: Captures request timing metrics and injects Server-Timing headers.
 * 3. Dependency Injection: Instantiates `SimpleContainer` and registers core singletons
 *    (`Database`, `RequestContext`, `SessionContext`, `Auth`, `RateLimiter`).
 * 4. Perimeter Defense & Rate Limiting: Evaluates `TrafficFilter` and `RateLimiter`.
 * 5. Fast-Path Static Caching: Returns cached HTML directly if the request matches cache criteria.
 * 6. Database Session Storage: Configures MySQL-backed session handling via `DatabaseSessionHandler`.
 * 7. Security Layer: Sets CSP headers, generates per-request nonces (`APP_NONCE`, `APP_ARMOR`), and initializes CSRF tokens.
 * 8. Exception & Shutdown Handlers: Registers `ExceptionHandler` and cleanup shutdown functions.
 * 9. Subsystem Dispatch: Delegates execution to `AppDispatcher::dispatch()`.
 *
 * Architectural Role: Kernel Bootstrap & Orchestration Core
 * Upstream Callers:
 *   - `app/Core/init.php`: Invokes `App::boot()`.
 * Downstream Dependencies:
 *   - `App\Core\Classes\*`: Container, Database, Dispatcher, Session, Security, Context.
 *   - `App\Core\TrafficFilter`, `App\Core\RateLimiter`, `App\Core\Exceptions\ExceptionHandler`.
 */
class App
{
    /**
     * Bootstrap the application lifecycle, container, security, and dispatch pipeline.
     *
     * @return SimpleContainer Initialized dependency injection container
     */
    public static function boot()
    {
        if (!defined('IN_LAVDIN')) {
            define('IN_LAVDIN', true);
        }
        if (!defined('APP_START')) {
            define('APP_START', $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
        }

        // 0. Environment Reset
        if (php_sapi_name() !== 'cli') {
            $host = $_SERVER['HTTP_HOST'] ?? '';
            if ($host !== 'localhost' && !preg_match('/^(?:[a-zA-Z0-9-]+\.)*lavdin\.(sk|com)(?:\:\d+)?$/', $host) && strpos($host, '127.0.0.1') === false) {
                http_response_code(400);
                exit('Invalid Host');
            }
        }

        register_shutdown_function(function () {
            if (class_exists(JsLoader::class, false)) {
                JsLoader::reset();
            }
            if (class_exists(AssetBuilder::class, false)) {
                AssetBuilder::reset();
            }
            if (class_exists(\App\Core\Http\Response::class)) {
                $durationMs = \App\Core\Http\Response::calculateDuration();
                \App\Core\Http\Response::logSlowRequest($durationMs);
            }
        });

        if (php_sapi_name() !== 'cli' && function_exists('header_register_callback')) {
            header_register_callback(function () {
                if (!headers_sent() && class_exists(\App\Core\Http\Response::class)) {
                    $durationMs = \App\Core\Http\Response::calculateDuration();
                    $headers = headers_list();
                    $hasServerTiming = false;
                    foreach ($headers as $h) {
                        if (stripos($h, 'Server-Timing:') === 0) {
                            $hasServerTiming = true;
                            break;
                        }
                    }
                    if (!$hasServerTiming) {
                        header("Server-Timing: total;dur={$durationMs}");
                    }
                }
            });
        }

        // 1. Autoloader
        self::registerAutoloader();

        // 1.5 Early Security Fast-Path (reject bot UAs and exploit paths early before DB calls)
        if (php_sapi_name() !== 'cli') {
            TrafficFilter::checkRequest(null);
        }

        // 2. Container & Request
        $container = new SimpleContainer();
        $GLOBALS["app"] = $container;

        $requestContext = new RequestContext($_SERVER);
        $container->set(RequestContext::class, $requestContext);

        // 3. Database
        $db = Database::getInstance();
        $container->set(Database::class, $db);
        $container->set('Database', $db);

        // 4. Cache & Traffic
        self::checkTrafficAndCache($requestContext, $db);

        // 5. Global Settings
        self::initGlobalSettings();

        // 6. Session
        self::initSession();

        // 7. Security
        self::initSecurity();

        // 8. Error Handler
        self::registerErrorHandlers();

        $authService = $container->get(Auth::class);
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
        $authService->handleImpersonationRequests($_GET, $_POST, $_SESSION);
        $authService->validateActiveSession($requestContext->isAjax());

        // 9. Contexts & Globals
        $requestContext->exportGlobals();
        $sessionContext = new SessionContext($_SESSION ?? []);
        $sessionContext->exportGlobals();
        $container->set(SessionContext::class, $sessionContext);

        // 11. Subdomain Isolation
        $requestContext->handleSubdomainIsolation();

        // 12. Maintenance Mode
        SystemGuard::checkMaintenanceMode(
            $authService->getCurrentUser(),
            $requestContext->isAuthPage(),
            $requestContext->isAjax(),
        );
        // 13. Admin Access
        /** @var RequestContext $requestContext */
        $authService->checkSuperAdminAccess($requestContext);

        // 14. Admin Context (for Live Editor)
        global $is_admin_on_own_page, $dashboard_link;
        $is_admin_on_own_page = false;
        $dashboard_link = function_exists('get_dashboard_link') ? get_dashboard_link() : '#';

        // 15. Plugins
        PluginLoader::load(dirname(__DIR__) . '/Plugins/');

        // 16. Gatekeepers
        BillingGatekeeper::checkAccess();
        SystemGuard::checkOnboardingCompletion($authService->getCurrentUser());

        // 17. Migrations
        MigrationRunner::checkAndRun($db);

        // 18. SMTP Constants
        if (!$requestContext->isFastCacheable()) {
            \Config::loadSmtp();
        }

        // 19. Global Init Hook
        if (function_exists('do_action')) {
            do_action('init');
        }

        // 20. User Activity Tracker
        if (isset($sessionContext) && $sessionContext->isLoggedIn) {
            $authService->updateUserActivityTimestamp();
        }

        // 21. Dispatch Request
        if (php_sapi_name() !== 'cli') {
            if (defined('LAVDIN_ROOT_INDEX')) {
                require_once dirname(__DIR__) . '/Classes/AppDispatcher.php';

                global $is_subdomain, $current_subdomain, $is_utility_subdomain;

                AppDispatcher::dispatch(
                    $is_subdomain ?? false,
                    $current_subdomain ?? null,
                    $is_utility_subdomain ?? false,
                    isset($sessionContext) ? $sessionContext->isLoggedIn : false,
                );
            }
        }

        return $container;
    }

    /**
     * Register fallback SPL autoloader for internal App namespace classes.
     *
     * Maps `App\Core\Classes\*` directly to `app/Core/Classes/*.php` and
     * `App\*` to `app/*.php`.
     *
     * @return void
     */
    private static function registerAutoloader()
    {
        spl_autoload_register(function ($class) {
            $corePrefix = 'App\\Core\\Classes\\';
            if (strncmp($corePrefix, $class, strlen($corePrefix)) === 0) {
                $relative = substr($class, strlen($corePrefix));
                $file = dirname(__DIR__) . '/Classes/' . $relative . '.php';
                if (file_exists($file)) {
                    require_once $file;
                }
                return;
            }

            $prefix = 'App\\';
            $base_dir = dirname(__DIR__, 3) . '/app/';
            $len = strlen($prefix);

            if (strncmp($prefix, $class, $len) !== 0) {
                $global_file = dirname(__DIR__) . '/Classes/' . $class . '.php';
                if (file_exists($global_file)) {
                    require_once $global_file;
                }
                return;
            }

            $relative_class = substr($class, $len);
            $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
            if (file_exists($file)) {
                require_once $file;
            }
        });
    }

    /**
     * Run perimeter traffic filtering, rate limit checks, and fast-path page caching.
     *
     * Checks `TrafficFilter` and `RateLimiter`. If the request is fast-cacheable
     * and a valid static HTML cache file exists in `storage/cache/pages/`, serves
     * it immediately with CSP headers and terminates script execution.
     *
     * @param RequestContext $requestContext Active request contextual model
     * @param Database $db Database connection singleton
     * @return void
     */
    private static function checkTrafficAndCache(RequestContext $requestContext, Database $db)
    {
        if (php_sapi_name() !== 'cli') {
            if (class_exists(TrafficFilter::class)) {
                TrafficFilter::checkRequest($db);
            }
            if (class_exists(RateLimiter::class)) {
                RateLimiter::checkLimit($db);
            }
        }

        if (php_sapi_name() !== 'cli' && $requestContext->isFastCacheable()) {
            if (function_exists('get_option') && (int) get_option('sys_enable_cache', '0') === 1) {
                $cacheDir = dirname(__DIR__, 3) . '/storage/cache/pages';
                $cacheKey = ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/')
                . ($requestContext->isAndroidApp() ? '_android' : '');
                $cacheFile = "$cacheDir/" . md5($cacheKey) . '.html';
                if (file_exists($cacheFile) && time() - filemtime($cacheFile) < 3600) {
                    $cachedHtml = (string) file_get_contents($cacheFile);
                    if (!headers_sent()) {
                        header('X-Frame-Options: SAMEORIGIN');
                        header('X-Content-Type-Options: nosniff');
                        header('Referrer-Policy: strict-origin-when-cross-origin');
                        if (preg_match('/\bnonce="([a-zA-Z0-9+\/=_-]+)"/', $cachedHtml, $m)) {
                            $GLOBALS['nonce'] = $m[1];
                            if (!defined('APP_NONCE')) {
                                define('APP_NONCE', $m[1]);
                            }
                            if (!defined('APP_ARMOR')) {
                                define('APP_ARMOR', 'nonce="' . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '" data-nonce="' . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '"');
                            }
                            require_once dirname(__DIR__) . '/Classes/Security.php';
                            Security::initNonce();
                            Security::setHeaders();
                        }
                    }
                    echo $cachedHtml;
                    exit;
                }
                ob_start(function ($buffer) use ($cacheFile, $cacheDir) {
                    $status = http_response_code();
                    if ($buffer !== '' && ($status === 200 || $status === false)) {
                        if (!is_dir($cacheDir)) {
                            @mkdir($cacheDir, 0755, true);
                        }
                        @file_put_contents($cacheFile, $buffer);
                    }
                    return $buffer;
                });
            }
        }
    }

    /**
     * Configure runtime PHP error display and reporting according to debug configuration.
     *
     * @return void
     */
    private static function initGlobalSettings()
    {
        $isDebug = class_exists(\Config::class) && \Config::isDebug()
            || function_exists('get_option') && (int) get_option('sys_debug_mode', '0') === 1;
        if ($isDebug) {
            ini_set('display_errors', '1');
            ini_set('display_startup_errors', '1');
            error_reporting(E_ALL);
        } else {
            ini_set('display_errors', '0');
            ini_set('display_startup_errors', '0');
            ini_set('log_errors', '1');
        }
    }

    /**
     * Configure and bind MySQL session handling or fallback file session storage.
     *
     * Enforces strict cookie parameters (30-day lifetime, HttpOnly, SameSite=Lax, Secure),
     * registers `DatabaseSessionHandler` on non-cached requests, and starts session.
     *
     * @return void
     */
    private static function initSession()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $cookie_domain = '.' . ltrim(defined('APP_DOMAIN') ? APP_DOMAIN : '', '.');
            $current_host = $_SERVER['HTTP_HOST'] ?? '';

            if (
                defined('APP_DOMAIN') && strpos(APP_DOMAIN, 'localhost') !== false
                || defined('APP_DOMAIN') && filter_var(APP_DOMAIN, FILTER_VALIDATE_IP)
                || strpos($current_host, 'localhost') !== false
                || filter_var(explode(':', $current_host)[0], FILTER_VALIDATE_IP)
            ) {
                $cookie_domain = '';
            }

            $lifetime = 86400 * 30; // 30 days
            ini_set('session.gc_maxlifetime', (string) $lifetime);
            ini_set('session.cookie_domain', $cookie_domain);
            ini_set('session.name', 'LAVDIN_SESS');
            ini_set('session.cookie_path', '/');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');

            $is_secure
                = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'
                || !empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'
                || !empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on';

            if ($is_secure) {
                ini_set('session.cookie_secure', '1');
            }

            session_set_cookie_params([
                'lifetime' => $lifetime,
                'path' => '/',
                'domain' => $cookie_domain,
                'secure' => $is_secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        require_once dirname(__DIR__) . '/Classes/DatabaseSessionHandler.php';

        if (session_status() === PHP_SESSION_NONE) {
            $isCacheable = isset($GLOBALS['app'])
                && $GLOBALS['app']->get(RequestContext::class)->isFastCacheable()
                && function_exists('get_option')
                && (int) get_option('sys_enable_cache', '0') === 1;

            if (!$isCacheable) {
                try {
                    $handler = new DatabaseSessionHandler(Database::getInstance());
                    session_set_save_handler($handler, true);
                    session_start();
                } catch (Throwable $e) {
                    error_log("Database Session Handler Init Error: " . $e->getMessage());
                    session_set_save_handler(new SessionHandler(), true);
                    @session_start();
                }
            }
        }
    }

    /**
     * Initialize CSP nonces, CSRF protection token, and global inline JS armor.
     *
     * @return void
     */
    private static function initSecurity()
    {
        require_once dirname(__DIR__) . '/Classes/Security.php';
        require_once dirname(__DIR__) . '/Classes/JsLoader.php';

        Security::init();

        $nonce = Security::getNonce();
        $current_csrf_token = Security::getCsrfToken();
        $GLOBALS['current_csrf_token'] = $current_csrf_token;
        $role = $_SESSION['role'] ?? null;
        $inline_js = Security::getGlobalJsInjection($role);

        $is_ajax_req = !empty($_SERVER['HTTP_X_LAVDIN_AJAX']) && $_SERVER['HTTP_X_LAVDIN_AJAX'] === 'true'
            || !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
            || strpos($_SERVER["HTTP_ACCEPT"] ?? '', 'application/json') !== false
            || !empty($_SERVER['HTTP_SEC_FETCH_MODE']) && $_SERVER['HTTP_SEC_FETCH_MODE'] === 'cors';

        if (!$is_ajax_req && $current_csrf_token && !empty(trim($inline_js))) {
            global $extra_head;
            $extra_head = ($extra_head ?? '') . "<script " . (defined('APP_ARMOR') ? APP_ARMOR : '') . ">\n$inline_js\n</script>\n";
        }
    }

    /**
     * Register global exception and fatal error handlers.
     *
     * @return void
     */
    private static function registerErrorHandlers()
    {
        $exceptionHandler = new ExceptionHandler();
        $exceptionHandler->register();
    }

    /**
     * Resolve the canonical base application domain (e.g. lavdin.sk).
     *
     * Strips www prefixes, handles port numbers, localhost, and IP addresses.
     *
     * @return string Normalized root domain string
     */
    public static function getAppBaseDomain(): string
    {
        $host_full = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $host_no_port = explode(':', $host_full)[0];
        if (strpos($host_no_port, 'localhost') !== false || filter_var($host_no_port, FILTER_VALIDATE_IP)) {
            return $host_full;
        }

        $base = function_exists('env') ? env('BASE_DOMAIN') : null;
        if ($base) {
            return $base;
        }

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (strpos($host, ':') !== false) {
            $host = explode(':', $host)[0];
        }

        if ($host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)) {
            return $host;
        }

        $host = preg_replace('/^www\./', '', $host);

        if (str_ends_with($host, '.localhost') || str_ends_with($host, '127.0.0.1')) {
            return 'localhost';
        }

        if (str_ends_with($host, '.local')) {
            $parts = explode('.', $host);
            $count = count($parts);
            if ($count >= 2) {
                return $parts[$count - 2] . '.local';
            }
        }

        $parts = explode('.', $host);
        $count = count($parts);

        if ($count >= 2) {
            return $parts[$count - 2] . '.' . $parts[$count - 1];
        }
        return $host;
    }
}
