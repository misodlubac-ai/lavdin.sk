<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\JsLoader;

use function defined;
use function in_array;
use function is_array;
use function is_string;

/**
 * Class Security
 * Handles application security, including Nonce generation, CSP, CORS, and CSRF protection.
 */

class Security
{
    private static ?string $nonce = null;
    private static ?string $armor = null;
    private static ?string $csrfToken = null;

    private static array $csrfExceptions = [
        'toggleFavorite.php',
        'newsletter_subscribe.php',
        'newsletter_unsubscribe.php',
        'isFavorite.php',
        'get_company_profile.php',
        'webhook.php',
        'stripe_webhook.php',
        'mark_event_seen.php',
        'analytics.php',
        // Extensionless versions for routing
        'analytics',
        'mark-event-seen',
        'toggle-favorite',
        'is-favorite',
        'get-company-profile',
        'newsletter-subscribe',
        'newsletter-unsubscribe',
        'csp-report',
        // Modern API paths
        'api/app/analytics',
        'api/analytics',
        'api/app/mark-event-seen',
        'api/webhooks',
        'api/csp-report',
        'api/enterprise/reservation',
        'app/Core/Plugins/stripe-billing/webhook.php'
    ];

    /**
     * Initializes all security layers
     * What it does: Bootstraps all security components when the application starts.
     * How it does it: Sequentially calls internal initialization methods to generate nonces, set CSP headers, configure CORS, and enforce CSRF protection.
     */

    public static function init(): void
    {
        self::initNonce();
        self::setHeaders();
        self::handleCors();
        self::initCsrfToken();
        self::handleCsrfMiddleware();
    }

    /**
     * 1. Security Nonce (Armor)
     * What it does: Generates a unique cryptographic nonce per request to protect inline scripts from XSS.
     * How it does it: Uses `random_bytes()` to create a random string, hashes it to hex,
     *  and stores it in global constants (`APP_NONCE`, `APP_ARMOR`).
     */
    public static function initNonce(): void
    {
        if (!defined('APP_NONCE')) {
            $nonce = bin2hex(random_bytes(16));
            define('APP_NONCE', $nonce);
            define('APP_ARMOR', 'nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '" data-nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"');
        }
        self::$nonce = APP_NONCE;
        self::$armor = APP_ARMOR;
    }

    /**
     * Returns the active CSP nonce string for the current request.
     *
     * @return string|null Cryptographic nonce hex string
     */
    public static function getNonce(): ?string
    {
        return self::$nonce;
    }

    /**
     * 2. Security Headers & CSP
     * What it does: Hardens the HTTP response by setting Content-Security-Policy (CSP) and other protective headers.
     * How it does it: Compiles a strict list of allowed domains for scripts, styles, images, and frames.
     * It outputs headers like X-Frame-Options, Strict-Transport-Security (HSTS), X-Content-Type-Options, and sets up a CSP violation reporting endpoint.
     */
    public static function setHeaders(): void
    {
        $base_domain = defined('APP_DOMAIN') ? APP_DOMAIN : ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $nonce = self::$nonce;

        if (!headers_sent()) {
            header("X-Frame-Options: SAMEORIGIN");

            $allowed_domains = "*.$base_domain $base_domain cdn.jsdelivr.net cdnjs.cloudflare.com fonts.googleapis.com fonts.gstatic.com www.googletagmanager.com googletagmanager.com www.google-analytics.com ssl.google-analytics.com stats.g.doubleclick.net static.cloudflareinsights.com images.unsplash.com i.pravatar.cc nominatim.openstreetmap.org js.stripe.com checkout.stripe.com m.stripe.com q.stripe.com api.stripe.com merchant-ui-api.stripe.com";
            $frame_ancestors = "'self' *.$base_domain $base_domain";

            // Build script domains by prefixing allowed domains with https:// (except wildcard/local considerations are handled)
            // But we just replace the hardcoded ones dynamically for safety.
            $script_hashes = "'sha256-PyGq3dqGCIIlz+/GjGc+1XGao4qnpAO7SHYDLhRGycg=' 'sha256-ZsyIm2F18+dRqHyD6JsbCyT2Jeh4vLHp3uUa1x+2UT8=' 'sha256-UNRdrODVKKbnQIIIdnLSaSGDahX6VHG1gcr7hLeffAI=' 'sha256-WpklraWxGP8i3s5lp/ON0m7VbtKcKZiiEUoabEuVtX0=' 'sha256-7H7Io+sm5yNCyGdPkVJP/slSEDfMuFIUpEoi48M6DbQ=' 'sha256-bRJNXXoC1oI4b8+B6tLUsqtOkVE8f/1DLaeIBI54uFA=' 'sha256-Y2jpUASz1DeGWSpeKilMWcdZ7LWFuVqQqO9F1P154No=' 'sha256-GHtdffbmTuNiMVJRomY/xtzhgRlZICvKXLEd0QoB8d8=' 'sha256-SiG3zrpB0Ff1aZqAcMbfJXQmu0DlGFJ3cNMBcnfxF2g=' 'sha256-sz49SWTsvDhClZAMouWgy1003XpMxEfNSAzSuoDpRYI=' 'sha256-BpRDST32G1l088gzUQu89gQ9OHIS1VhZhynVFRK7qq4=' 'sha256-fQF/B11eeeBYB958uXo1XyUA8DUbeeRpeqgx+vpWN+8=' 'sha256-n8EGvd+f0qUCWGy8Y7UVeKDrBiP6td4UjWKroJeastE=' 'sha256-el6iR5NlPEtOaP5v7Zpu0nwrgtV02KREfjWW4ftp4do=' 'sha256-9YmLrLBBDJnzRdEvpsIJycruBqEMQvqvk6iHeAyAorc=' 'sha256-j5SoGIFQW8dvUkYAeoO50Me1Uh4A9jn5LAdBesz0AHM=' 'sha256-/nDN+7GqWH/7LrRfKATtQTIGYgbEC88xztF+OdjDNuQ=' 'sha256-76supFcBQp6fDYEck/ynjKF4hHrTqEFyZ4OX+JIWU2Y=' 'sha256-mVjOFzVtLPDrECvzxQ0XyPLt9xXazseXp+fMvGoTmAw=' 'sha256-U8wlvgw0OvxSJXpCTzuHalTGhjwlyQ56mLf5bBL3mQU=' 'sha256-eUSsXIzUT+4e3V/MOEFkSIuabPsFPDuT2uYCICM8oLI=' 'sha256-dHKxWFkSAzyyEUmwATuXxdA6EsFEX0QK74EfbYWFGBg=' 'sha256-zXzBEdXA6xEPg2EFSoNS/sxcAJBiqOGdrOkW9W3g39Y='";

            $script_domains = "https://*.$base_domain https://$base_domain https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com https://fonts.gstatic.com https://www.googletagmanager.com https://googletagmanager.com https://www.google-analytics.com https://ssl.google-analytics.com https://stats.g.doubleclick.net https://static.cloudflareinsights.com https://images.unsplash.com https://i.pravatar.cc https://nominatim.openstreetmap.org https://js.stripe.com https://checkout.stripe.com https://m.stripe.com https://q.stripe.com https://api.stripe.com https://merchant-ui-api.stripe.com https://connect.facebook.net https://js.pusher.com";

            $csp_clauses = [
                "default-src 'self' https: data:",
                "base-uri 'self'",
                "script-src 'self' 'unsafe-eval' blob: 'nonce-$nonce' $script_hashes $script_domains",
                "script-src-attr 'unsafe-hashes' 'sha256-NiqfAKv44LarZF8gEGu+eOCn7ZTIMGdvlXNsqW/zUtU=' 'sha256-WiJH2pYkU2skU1mTGpI2uCCNzPDOoF66WtMrgmpaqYg=' 'sha256-OHNPFutlQeNPYPfL64lYhpdJIs8w0AeX98COlwVVXgs=' 'sha256-DcQlp+DWvyIaT9ZU7QDClodnLNEBeq6bRo/e3BCLrws=' 'sha256-SgcR3HUCanoFTMDuNfkX2MoCms8TjlKiMqTIaCQswWk=' 'sha256-lkYHCdoJZjk8jqxWfKd0HhYsStuAMVCEVXmICizGIOg=' 'sha256-xNo308YDuc9W/sV1jA8IXQlGJ1gjHdYcHvE/Ipf90wI=' 'sha256-KC2G0Eh/kM9/0k7Yp5WjRrMit3fRCQVWrTVOihfRqXk=' 'sha256-1CK/LLGmnPt9FAlEjfylGNOqhDup5d4TgUe5s7h2UAQ=' 'sha256-dcl2PakqwYLtCsADzizxa5vX2QHJ7mygsggPVum2tS8=' 'sha256-UPdyBIPKsNMheDaeW2FhEuaz5H09tm+1E9/BJBJReHI='",
                "style-src 'self' https: 'unsafe-inline' $allowed_domains",
                "img-src 'self' data: blob: https: $allowed_domains",
                "font-src 'self' https: data: $allowed_domains",
                "connect-src 'self' https: wss: $allowed_domains",
                "frame-src 'self' https: $allowed_domains",
                "frame-ancestors $frame_ancestors",
                "worker-src 'self' blob: https://*.$base_domain https://$base_domain",
                "object-src 'none'",
                "report-uri https://*.$base_domain/api/security/csp-report https://$base_domain/api/security/csp-report",
                "report-to csp-endpoint",
                "manifest-src 'self' https: data:",
            ];

            $reportTo = json_encode([
                'group' => 'csp-endpoint',
                'max_age' => 10886400,
                'endpoints' => [
                    ['url' => "https://panel.$base_domain/api/security/csp-report"],
                    ['url' => "https://www.$base_domain/api/security/csp-report"],
                    ['url' => "https://$base_domain/api/security/csp-report"]
                ]
            ]);

            header("Report-To: $reportTo");
            header("Content-Security-Policy-Report-Only: " . implode('; ', $csp_clauses) . ';', true);
            header("Permissions-Policy: accelerometer=(), geolocation=(), microphone=(), camera=(), payment=() ");
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
            header("Cache-Control: private, no-cache, must-revalidate");
            header("Referrer-Policy: strict-origin-when-cross-origin");
            header("X-Content-Type-Options: nosniff");
        }
    }

    /**
     * 3. CORS
     * What it does: Configures Cross-Origin Resource Sharing (CORS) rules to control which external sites can make requests to this application.
     * How it does it: Inspects the incoming `HTTP_ORIGIN` header. If it matches the base domain or is a local development environment,
     * it echoes it back in the `Access-Control-Allow-Origin` header along with allowed HTTP methods and headers. Exits early on OPTIONS preflight requests.
     */
    public static function handleCors(): void
    {
        // CORS is now handled globally in .htaccess to ensure headers are present on 3xx/4xx/5xx responses as well.
        // We only intercept OPTIONS preflight requests here to return 204 No Content early.
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            header("HTTP/1.1 204 No Content");
            exit;
        }
    }

    /**
     * Generates a new 32-byte hexadecimal CSRF token and persists it in the session.
     *
     * @return string Generated CSRF token
     */
    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        self::$csrfToken = $_SESSION['csrf_token'];
        return self::$csrfToken;
    }

    /**
     * Initializes the CSRF token for the current request.
     * Checks if a session is active; if so, generates/loads the token, otherwise creates a dummy token.
     */
    public static function initCsrfToken(): void
    {
        self::$csrfToken = (session_status() === PHP_SESSION_ACTIVE) ? self::generateCsrfToken() : bin2hex(random_bytes(32));
    }

    /**
     * Retrieves the current CSRF token, initializing it if not already generated.
     *
     * @return string|null Hexadecimal CSRF token
     */
    public static function getCsrfToken(): ?string
    {
        if (!self::$csrfToken) {
            self::initCsrfToken();
        }
        return self::$csrfToken;
    }

    /**
     * Validates a given CSRF token against the one stored in the session.
     * Uses `hash_equals()` for timing-attack safe comparison.
     */
    public static function verifyCsrfToken(mixed $token): bool
    {
        if (!is_string($token)) {
            return false;
        }
        return (isset($_SESSION['csrf_token']) && !empty($token) && hash_equals($_SESSION['csrf_token'], $token));
    }

    /**
     * Generates an HTML hidden input tag containing the active CSRF token.
     *
     * @param string|null $field Form field name (defaults to 'csrf_token')
     * @return string Safe HTML hidden input tag
     */
    public static function csrfField(?string $field = 'csrf_token'): string
    {
        $fieldName = htmlspecialchars($field ?: 'csrf_token', ENT_QUOTES, 'UTF-8');
        $token = htmlspecialchars(self::generateCsrfToken(), ENT_QUOTES, 'UTF-8');
        return "<input type=\"hidden\" name=\"$fieldName\" value=\"$token\">";
    }

    /**
     * 5. CSRF Middleware
     * What it does: Intercepts all state-changing HTTP requests (POST, PUT, DELETE) to enforce CSRF token validation globally.
     * How it does it:
     * 1. Extracts the current URI and checks against a whitelist of exceptions (`self::$csrfExceptions`).
     * 2. Attempts to find the CSRF token in POST data, HTTP headers, or parsed JSON payload.
     * 3. Calls `verifyCsrfToken()`. If validation fails, it logs the failure and terminates the request with a 403 Forbidden error (JSON for AJAX, HTML otherwise).
     */
    public static function handleCsrfMiddleware(): void
    {
        if (isset($_SERVER['REQUEST_METHOD']) && in_array(strtoupper($_SERVER['REQUEST_METHOD']), ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            $path = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');

            $is_exempt = false;
            foreach (self::$csrfExceptions as $exception) {
                if ($path === $exception || $path === "/$exception") {
                    $is_exempt = true;
                    break;
                }
                if (!str_contains($exception, '/') && str_ends_with($exception, '.php') && basename($path) === $exception) {
                    $is_exempt = true;
                    break;
                }
                // If it's meant to be a prefix path like api/webhooks, match subpaths
                if (str_starts_with($exception, 'api/') && str_starts_with(ltrim($path, '/'), "$exception/")) {
                    $is_exempt = true;
                    break;
                }
            }

            if (!$is_exempt) {
                $token = $_POST['csrf_token'] ?? '';
                if (empty($token)) {
                    $headers = function_exists('getallheaders') ? getallheaders() : [];
                    $token = $headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
                }
                if (strpos($_SERVER["CONTENT_TYPE"] ?? '', 'application/json') !== false) {
                    $raw_input = file_get_contents('php://input');
                    $decoded_input = json_decode($raw_input, true);
                    if (is_array($decoded_input)) {
                        $GLOBALS['RAW_INPUT'] = $raw_input;
                        $GLOBALS['JSON_INPUT'] = $decoded_input;
                        if (empty($token)) {
                            $token = $decoded_input['csrf_token'] ?? '';
                        }
                    }
                }

                if (!is_string($token)) {
                    $token = '';
                }

                $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';

                $token_valid = self::verifyCsrfToken($token);

                if (!$token_valid) {
                    if (function_exists('dashboard_log')) {
                        $uri = $_SERVER['REQUEST_METHOD'] . ' ' . ($_SERVER['REQUEST_URI'] ?? 'unknown');
                        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                        $user_id = $_SESSION['user_id'] ?? 'guest';
                        dashboard_log("CSRF Failure: [URI: $uri] [IP: $ip] [Origin: $origin] [UID: $user_id]", "security");
                    }

                    http_response_code(403);

                    $is_ajax = (!empty($_SERVER['HTTP_X_LAVDIN_AJAX']) ||
                        (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
                        strpos($_SERVER["HTTP_ACCEPT"] ?? '', 'application/json') !== false ||
                        strpos($_SERVER["CONTENT_TYPE"] ?? '', 'application/json') !== false ||
                        (!empty($_SERVER['HTTP_SEC_FETCH_MODE']) && $_SERVER['HTTP_SEC_FETCH_MODE'] === 'cors'));

                    if ($is_ajax) {
                        echo json_encode(['success' => false, 'error' => "CSRF verification failed. Session might have expired."]);
                    } else {
                        die('CSRF token mismatch or missing. [Error 403]');
                    }
                    exit;
                }
            }
        }
    }

    /**
     * 6. JS Global Injection
     * What it does: Passes critical security tokens and user state to the frontend JavaScript environment.
     * How it does it: If it's a standard page load (not AJAX), it uses the `JsLoader` utility class to inject variables
     * like `LAVDIN_NONCE`, `LAVDIN_CSRF`, and user-specific data (`IS_LOGGED_IN`, `USER_ROLE`) into the global JS scope.
     */
    public static function getGlobalJsInjection(?string $role = null): string
    {
        $csrfToken = self::getCsrfToken();
        $nonce = self::$nonce;

        if ($csrfToken) {
            if (!headers_sent()) {
                header("X-CSRF-Token: $csrfToken");
            }

            $is_ajax_req = (!empty($_SERVER['HTTP_X_LAVDIN_AJAX']) && $_SERVER['HTTP_X_LAVDIN_AJAX'] === 'true') ||
                (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
                (strpos($_SERVER["HTTP_ACCEPT"] ?? '', 'application/json') !== false) ||
                (!empty($_SERVER['HTTP_SEC_FETCH_MODE']) && $_SERVER['HTTP_SEC_FETCH_MODE'] === 'cors');

            if (!$is_ajax_req) {
                // Ensure JsLoader class exists before using it
                if (class_exists(JsLoader::class)) {
                    JsLoader::addVar('LAVDIN_NONCE', $nonce);
                    JsLoader::addVar('LAVDIN_CSRF', $csrfToken);


                    if (isset($_SESSION['user_id'])) {
                        $sync_uid = (string) $_SESSION['user_id'];
                        $sync_name = $_SESSION['username'] ?? ($_SESSION['firstname'] ?? 'Používateľ');
                        $sync_role = $role ?? 'user';

                        JsLoader::addVar('IS_LOGGED_IN', true);
                        JsLoader::addVar('LOGGED_USER_ID', $sync_uid);
                        JsLoader::addVar('LOGGED_USER_NAME', $sync_name);
                        JsLoader::addVar('USER_ROLE', $sync_role);
                    } else {
                        JsLoader::addVar('IS_LOGGED_IN', false);
                        JsLoader::addVar('USER_ROLE', 'guest');
                    }
                }
            }
        }

        return "";
    }
}
