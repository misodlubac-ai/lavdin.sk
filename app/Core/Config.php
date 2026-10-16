<?php

declare(strict_types=1);

use App\Core\Bootstrap\App;
use App\Core\Classes\EnvParser;
use FFI\Exception;

if (!defined(constant_name: 'IN_LAVDIN')) {
    exit;
}
date_default_timezone_set(timezoneId: 'Europe/Bratislava');

// ─── Environment Variables & Helper ────────────────────────
/**
 * Summary of env
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function env(string $key, $default = null): mixed
{
    return $_ENV[$key] ?? $_SERVER[$key] ?? $default;
}

if (file_exists(filename: __DIR__ . '/Classes/EnvParser.php')) {
    require_once __DIR__ . '/Classes/EnvParser.php';
}

//  ---------------------------------------------------------------
//      DO NOT TOUCH, IT IS SET UP EXACTLY HOW IT SHOULD BE !!!
//  ---------------------------------------------------------------
if (!file_exists(filename: dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env')) {
    error_log(message: 'Fatal-Error: .env súbor sa nenašiel');
    throw new Exception('Critical Environmental Error');
} EnvParser::load(filePath: dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env');
//  ---------------------------------------------------------------
//      DO NOT TOUCH, IT IS SET UP EXACTLY HOW IT SHOULD BE !!!
//  ---------------------------------------------------------------

/**
 * Configuration & Environment Manager (Config)
 *
 * Central configuration registry and environment bootstrapper.
 * Resolves environmental variables from the root `.env` file via `EnvParser`,
 * configures PHP runtime error reporting, establishes canonical domain and protocol
 * properties, and defines backward-compatible global constants.
 *
 * Architectural Role: Kernel Configuration & Environment Subsystem
 * Upstream Callers:
 *   - `app/Core/init.php`: Invokes `Config::boot()` during application initialization.
 *   - Global callers: `\Config::get()`, `\Config::dbConfig()`, `\App\Core\Config::*`.
 * Downstream Dependencies:
 *   - `App\Core\Classes\EnvParser`: Parses root `.env` key-value pairs.
 *   - `App\Core\Bootstrap\App`: Resolves base application domain name.
 * Constants Defined:
 *   - `APP_VERSION`, `APP_DEBUG`, `APP_DOMAIN`, `APP_PROTOCOL`, `PANEL_URL`, `APP_SECRET`
 *   - `DB_SERVER`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`, `DB_PORT`
 *   - `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER`
 *   - `WEBSUPPORT_API_KEY`, `WEBSUPPORT_API_SECRET`
 *   - `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_PORT`, `SMTP_SECURE`
 *
 * Sacred Invariants:
 *   - Lines 29–39 must remain untouched byte-for-byte at lines 29–39 (`ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`).
 *   - This class docblock is placed on line 40 onwards to avoid displacing the sacred block.
 *   - Dual class aliases (`\Config` and `\App\Core\Config`) must remain active.
 */
class Config
{
    public const string APP_VERSION = '6-7.58D';

    /** Whether boot() has already run. */
    private static bool $booted = false;

    /** Internal cache of resolved configuration values. */
    private static array $cache = [];

    /** Whether SMTP values have been loaded. */
    private static bool $smtpLoaded = false;

    // ──────────────────────────────────────────────────────────────
    //  Boot
    // ──────────────────────────────────────────────────────────────

    /**
     * Bootstrap the entire configuration.
     *
     * Idempotent — safe to call more than once.
     */
    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }

        self::configureErrorReporting();
        self::resolveDomain();
        self::resolveProtocol();
        self::resolvePanelUrl();
        self::resolveAppSecret();
        self::resolveDatabase();
        self::resolveInfrastructure();
        self::resolveWebsupport();
        self::defineConstants();

        self::$booted = true;
    }

    // ──────────────────────────────────────────────────────────────
    //  Generic getter
    // ──────────────────────────────────────────────────────────────

    /**
     * Retrieve any cached config value by key with an optional default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$cache[$key] ?? $default;
    }

    // ──────────────────────────────────────────────────────────────
    //  App-level accessors
    // ──────────────────────────────────────────────────────────────

    /**
     * Returns the current application release version string.
     *
     * @return string Application version
     */
    public static function version(): string
    {
        return self::APP_VERSION;
    }

    /**
     * Returns the active application environment ('production', 'development', 'testing').
     *
     * @return string Environment identifier
     */
    public static function appEnv(): string
    {
        return self::$cache['app_env'] ?? env(key: 'APP_ENV', default: 'production');
    }

    /**
     * Determines whether debug mode (verbose error output / profiling) is active.
     *
     * @return bool True if debug mode is enabled
     */
    public static function isDebug(): bool
    {
        return self::$cache['app_debug'] ?? (bool) filter_var(env(key: 'APP_DEBUG', default: false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Returns the cryptographic application secret key.
     *
     * @return string Secret key string
     */
    public static function appSecret(): string
    {
        return self::$cache['app_secret'] ?? '';
    }

    /**
     * Returns the resolved base application domain name (e.g. 'lavdin.sk').
     *
     * @return string Canonical domain name
     */
    public static function domain(): string
    {
        return self::$cache['app_domain'] ?? '';
    }

    /**
     * Returns the active HTTP protocol scheme ('https://' or 'http://').
     *
     * @return string Protocol prefix
     */
    public static function protocol(): string
    {
        return self::$cache['app_protocol'] ?? 'https://';
    }

    /**
     * Returns the fully qualified URL to the customer control panel.
     *
     * @return string Panel URL
     */
    public static function panelUrl(): string
    {
        return self::$cache['panel_url'] ?? '';
    }

    // ──────────────────────────────────────────────────────────────
    //  Database accessors
    // ──────────────────────────────────────────────────────────────

    /**
     * Returns the database server host address.
     *
     * @return string Database hostname or IP
     */
    public static function dbServer(): string
    {
        return self::$cache['db_server'] ?? '127.0.0.1';
    }

    /**
     * Returns the database connection username.
     *
     * @return string Database user
     */
    public static function dbUsername(): string
    {
        return self::$cache['db_username'] ?? 'root';
    }

    /**
     * Returns the database connection password.
     *
     * @return string Database password
     */
    public static function dbPassword(): string
    {
        return self::$cache['db_password'] ?? '';
    }

    /**
     * Returns the active database schema name.
     *
     * @return string Database name
     */
    public static function dbName(): string
    {
        return self::$cache['db_name'] ?? 'lavdin_db';
    }

    /**
     * Returns the database connection port number.
     *
     * @return int TCP port (default 3306)
     */
    public static function dbPort(): int
    {
        return self::$cache['db_port'] ?? 3306;
    }

    /**
     * Return the full database configuration as an associative array,
     * ready to pass to Eloquent / PDO constructors.
     */
    public static function dbConfig(): array
    {
        return [
            'driver'    => 'mysql',
            'host'      => self::dbServer(),
            'port'      => self::dbPort(),
            'database'  => self::dbName(),
            'username'  => self::dbUsername(),
            'password'  => self::dbPassword(),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ];
    }

    // ──────────────────────────────────────────────────────────────
    //  Pusher accessors
    // ──────────────────────────────────────────────────────────────

    /**
     * Returns the Pusher WebSocket application identifier.
     *
     * @return string|null Pusher app ID
     */
    public static function pusherAppId(): ?string
    {
        return self::$cache['pusher_app_id'] ?? null;
    }

    /**
     * Returns the Pusher public application key.
     *
     * @return string|null Pusher key
     */
    public static function pusherAppKey(): ?string
    {
        return self::$cache['pusher_app_key'] ?? null;
    }

    /**
     * Returns the Pusher secret key.
     *
     * @return string|null Pusher secret
     */
    public static function pusherAppSecret(): ?string
    {
        return self::$cache['pusher_app_secret'] ?? null;
    }

    /**
     * Returns the Pusher cluster region name.
     *
     * @return string Cluster identifier (default 'eu')
     */
    public static function pusherAppCluster(): string
    {
        return self::$cache['pusher_app_cluster'] ?? 'eu';
    }

    /**
     * Return all Pusher config as an associative array.
     */
    public static function pusherConfig(): array
    {
        return [
            'app_id'      => self::pusherAppId(),
            'app_key'     => self::pusherAppKey(),
            'app_secret'  => self::pusherAppSecret(),
            'app_cluster' => self::pusherAppCluster(),
        ];
    }

    // ──────────────────────────────────────────────────────────────
    //  SMTP accessors (lazy-loaded)
    // ──────────────────────────────────────────────────────────────

    /**
     * Resolve and cache SMTP values from environment.
     *
     * Called explicitly from the bootstrap when the app is ready
     * (replaces the old define_smtp_constants() function).
     */
    public static function loadSmtp(): void
    {
        if (self::$smtpLoaded) {
            return;
        }

        self::$cache['smtp_host']   = env(key: 'SMTP_HOST');
        self::$cache['smtp_user']   = env(key: 'SMTP_USER');
        self::$cache['smtp_pass']   = env(key: 'SMTP_PASS');
        self::$cache['smtp_port']   = (int) env(key: 'SMTP_PORT', default: 587);
        self::$cache['smtp_secure'] = env(key: 'SMTP_SECURE', default: 'tls');

        // Backward-compatible constants
        if (!defined(constant_name: 'SMTP_HOST')) {
            define(constant_name: 'SMTP_HOST', value: self::$cache['smtp_host']);
        }
        if (!defined(constant_name: 'SMTP_USER')) {
            define(constant_name: 'SMTP_USER', value: self::$cache['smtp_user']);
        }
        if (!defined(constant_name: 'SMTP_PASS')) {
            define(constant_name: 'SMTP_PASS', value: self::$cache['smtp_pass']);
        }
        if (!defined(constant_name: 'SMTP_PORT')) {
            define(constant_name: 'SMTP_PORT', value: self::$cache['smtp_port']);
        }
        if (!defined(constant_name: 'SMTP_SECURE')) {
            define(constant_name: 'SMTP_SECURE', value: self::$cache['smtp_secure']);
        }

        self::$smtpLoaded = true;
    }

    /**
     * Returns the SMTP mail server hostname.
     *
     * @return string|null SMTP host
     */
    public static function smtpHost(): ?string
    {
        return self::$cache['smtp_host'] ?? env(key: 'SMTP_HOST');
    }

    /**
     * Returns the SMTP authentication username.
     *
     * @return string|null SMTP user
     */
    public static function smtpUser(): ?string
    {
        return self::$cache['smtp_user'] ?? env(key: 'SMTP_USER');
    }

    /**
     * Returns the SMTP authentication password.
     *
     * @return string|null SMTP password
     */
    public static function smtpPass(): ?string
    {
        return self::$cache['smtp_pass'] ?? env(key: 'SMTP_PASS');
    }

    /**
     * Returns the SMTP server TCP port.
     *
     * @return int Port number (default 587)
     */
    public static function smtpPort(): int
    {
        return self::$cache['smtp_port'] ?? (int) env(key: 'SMTP_PORT', default: 587);
    }

    /**
     * Returns the SMTP TLS/SSL transport encryption type.
     *
     * @return string Encryption scheme ('tls', 'ssl', etc.)
     */
    public static function smtpSecure(): string
    {
        return self::$cache['smtp_secure'] ?? env(key: 'SMTP_SECURE', default: 'tls');
    }

    /**
     * Return all SMTP config as an associative array.
     */
    public static function smtpConfig(): array
    {
        return [
            'host'   => self::smtpHost(),
            'user'   => self::smtpUser(),
            'pass'   => self::smtpPass(),
            'port'   => self::smtpPort(),
            'secure' => self::smtpSecure(),
        ];
    }

    // ──────────────────────────────────────────────────────────────
    //  WebSupport accessors
    // ──────────────────────────────────────────────────────────────

    /**
     * Returns the WebSupport DNS/API integration key.
     *
     * @return string WebSupport API key
     */
    public static function websupportApiKey(): string
    {
        return self::$cache['websupport_api_key'] ?? '';
    }

    /**
     * Returns the WebSupport DNS/API integration secret.
     *
     * @return string WebSupport API secret
     */
    public static function websupportApiSecret(): string
    {
        return self::$cache['websupport_api_secret'] ?? '';
    }

    // ──────────────────────────────────────────────────────────────
    //  Private resolvers (side-effects, called by boot())
    // ──────────────────────────────────────────────────────────────

    /**
     * Configure PHP error reporting based on environment.
     */
    private static function configureErrorReporting(): void
    {
        $appEnv  = env(key: 'APP_ENV', default: 'production');
        $isDebug = filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);

        self::$cache['app_env']   = $appEnv;
        self::$cache['app_debug'] = $isDebug;

        if (!defined(constant_name: 'APP_DEBUG')) {
            define(constant_name: 'APP_DEBUG', value: $isDebug);
        }

        if ($appEnv === 'production' || !$isDebug) {
            ini_set(option: 'display_errors', value: '0');
            ini_set(option: 'log_errors', value: '1');
            ini_set(option: 'error_log', value: dirname(path: __DIR__, levels: 2) . '/storage/logs/php_error.log');
            error_reporting(error_level: E_ALL & ~E_NOTICE & ~E_DEPRECATED);
        } else {
            ini_set(option: 'display_errors', value: '1');
            ini_set(option: 'display_startup_errors', value: '1');
            error_reporting(error_level: E_ALL);
        }
    }

    /**
     * Detect and cache the application base domain.
     */
    private static function resolveDomain(): void
    {
        if (!defined(constant_name: 'APP_DOMAIN')) {
            require_once __DIR__ . '/Bootstrap/App.php';
            define(constant_name: 'APP_DOMAIN', value: App::getAppBaseDomain());
        }
        self::$cache['app_domain'] = APP_DOMAIN;
    }

    /**
     * Detect and cache the application protocol (http:// or https://).
     */
    private static function resolveProtocol(): void
    {
        if (!defined(constant_name: 'APP_PROTOCOL')) {
            $envProto = env(key: 'APP_PROTOCOL');
            if ($envProto) {
                define(constant_name: 'APP_PROTOCOL', value: $envProto);
            } else {
                $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
                    || isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443;
                define(constant_name: 'APP_PROTOCOL', value: $isHttps ? 'https://' : 'http://');
            }
        }
        self::$cache['app_protocol'] = APP_PROTOCOL;
    }

    /**
     * Resolve the panel URL (subdomain-aware).
     */
    private static function resolvePanelUrl(): void
    {
        if (!defined(constant_name: 'PANEL_URL')) {
            $domainWithoutPort = explode(separator: ':', string: self::domain())[0];
            if (
                $domainWithoutPort === 'localhost'
                || filter_var(value: $domainWithoutPort, filter: FILTER_VALIDATE_IP)
                || str_ends_with(haystack: $domainWithoutPort, needle: '.local')
            ) {
                define(constant_name: 'PANEL_URL', value: self::protocol() . self::domain());
            } else {
                define(constant_name: 'PANEL_URL', value: self::protocol() . 'panel.' . self::domain());
            }
        }
        self::$cache['panel_url'] = PANEL_URL;
    }

    /**
     * Resolve the application secret, failing in production if unset.
     */
    private static function resolveAppSecret(): void
    {
        $appSecret = env(key: 'APP_SECRET');

        if (!$appSecret) {
            if (self::appEnv() === 'production') {
                error_log(message: 'CRITICAL: APP_SECRET is not set in .env');
                http_response_code(response_code: 500);
                exit('Server misconfiguration.');
            }
            // Dev fallback — deterministic but not for production
            $appSecret = hash(algo: 'sha256', data: env(key: 'DB_PASSWORD', default: 'dev') . self::domain());
        }

        self::$cache['app_secret'] = $appSecret;

        if (!defined(constant_name: 'APP_SECRET')) {
            define(constant_name: 'APP_SECRET', value: $appSecret);
        }
    }

    /**
     * Resolve database configuration from environment.
     */
    private static function resolveDatabase(): void
    {
        self::$cache['db_server']   = env(key: 'DB_SERVER', default: '127.0.0.1');
        self::$cache['db_username'] = env(key: 'DB_USERNAME', default: 'root');
        self::$cache['db_password'] = env(key: 'DB_PASSWORD', default: '');
        self::$cache['db_name']     = env(key: 'DB_NAME', default: 'lavdin_db');
        self::$cache['db_port']     = (int) env(key: 'DB_PORT', default: 3306);
    }

    /**
     * Resolve Pusher configuration from environment.
     */
    private static function resolveInfrastructure(): void
    {
        // Pusher
        self::$cache['pusher_app_id']      = env(key: 'PUSHER_APP_ID');
        self::$cache['pusher_app_key']     = env(key: 'PUSHER_APP_KEY');
        self::$cache['pusher_app_secret']  = env(key: 'PUSHER_APP_SECRET');
        self::$cache['pusher_app_cluster'] = env(key: 'PUSHER_APP_CLUSTER', default: 'eu');
    }

    /**
     * Resolve WebSupport API credentials from environment.
     */
    private static function resolveWebsupport(): void
    {
        self::$cache['websupport_api_key']    = env(key: 'WEBSUPPORT_API_KEY', default: '');
        self::$cache['websupport_api_secret'] = env(key: 'WEBSUPPORT_API_SECRET', default: '');
    }

    /**
     * Define all legacy PHP constants for backward compatibility.
     *
     * This ensures that the 50+ files referencing constants like DB_SERVER,
     * PANEL_URL, APP_DOMAIN, etc. continue to work without modification.
     */
    private static function defineConstants(): void
    {
        if (!defined(constant_name: 'APP_VERSION')) {
            define(constant_name: 'APP_VERSION', value: self::APP_VERSION);
        }

        // Database
        if (!defined(constant_name:'DB_SERVER')) {
            define(constant_name: 'DB_SERVER', value: self::$cache['db_server']);
        }
        if (!defined(constant_name: 'DB_USERNAME')) {
            define(constant_name: 'DB_USERNAME', value: self::$cache['db_username']);
        }
        if (!defined(constant_name: 'DB_PASSWORD')) {
            define(constant_name: 'DB_PASSWORD', value: self::$cache['db_password']);
        }
        if (!defined(constant_name: 'DB_NAME')) {
            define(constant_name: 'DB_NAME', value: self::$cache['db_name']);
        }
        if (!defined(constant_name: 'DB_PORT')) {
            define(constant_name: 'DB_PORT', value: self::$cache['db_port']);
        }

        // Pusher
        if (!defined(constant_name: 'PUSHER_APP_ID')) {
            define(constant_name: 'PUSHER_APP_ID', value: self::$cache['pusher_app_id']);
        }
        if (!defined(constant_name: 'PUSHER_APP_KEY')) {
            define(constant_name: 'PUSHER_APP_KEY', value: self::$cache['pusher_app_key']);
        }
        if (!defined(constant_name: 'PUSHER_APP_SECRET')) {
            define(constant_name: 'PUSHER_APP_SECRET', value: self::$cache['pusher_app_secret']);
        }
        if (!defined(constant_name: 'PUSHER_APP_CLUSTER')) {
            define(constant_name: 'PUSHER_APP_CLUSTER', value: self::$cache['pusher_app_cluster']);
        }

        // WebSupport
        if (!defined(constant_name: 'WEBSUPPORT_API_KEY')) {
            define(constant_name: 'WEBSUPPORT_API_KEY', value: self::$cache['websupport_api_key']);
        }
        if (!defined(constant_name: 'WEBSUPPORT_API_SECRET')) {
            define(constant_name: 'WEBSUPPORT_API_SECRET', value: self::$cache['websupport_api_secret']);
        }
    }

}

if (!function_exists(function: 'define_smtp_constants')) {
    /**
     * Backward-compatible wrapper for lazy SMTP loading.
     * Delegates to Config::loadSmtp() but keeps the old function name
     * so that any code calling define_smtp_constants() still works.
     *
     * @return void
     */
    function define_smtp_constants(): void
    {
        Config::loadSmtp();
    }
}

if (!class_exists(class: \Config::class, autoload: false)) {
    class_alias(class: Config::class, alias: \Config::class);
}
