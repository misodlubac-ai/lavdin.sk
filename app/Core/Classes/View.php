<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\CssLoader;
use App\Core\Classes\JsLoader;
use App\Core\Classes\LayoutDataProvider;
use Config;
use Throwable;

use function array_key_exists;
use function defined;

/**
 * View template engine
 */

class View
{
    private static ?CssLoader $cssLoader = null;
    private static bool $isBooted = false;

    /**
     * Registers a custom CSS stylesheet file into a specific asset bundle.
     *
     * @param string $path Public or relative path to CSS file
     * @param string $bundle Asset bundle target name (defaults to 'general')
     * @return void
     */
    public static function addStyle(string $path, string $bundle = 'general'): void
    {
        if (self::$cssLoader !== null) {
            self::$cssLoader->addStyle($path, $bundle);
        }
    }

    /**
     * Initializes the view subsystem and creates the singleton CssLoader instance.
     *
     * @return void
     */
    public static function boot(): void
    {
        if (self::$isBooted) {
            return;
        }

        self::$isBooted = true;
        self::$cssLoader = new CssLoader(defined('APP_VERSION') ? APP_VERSION : (string)time());
    }

    /**
     * Resets internal view engine state to prevent state leaking across persistent workers.
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$isBooted = false;
        self::$cssLoader = null;
    }

    /**
     * Wraps a page template in master layout templates with global view data injection.
     *
     * @param string $template Relative view template name
     * @param array $data View parameters passed to layout and page template
     * @return void
     */
    public static function renderPage(string $template, array $data = []): void
    {
        if (isset($_SERVER['HTTP_X_LAVDIN_SPA']) && $_SERVER['HTTP_X_LAVDIN_SPA'] === 'true') {
            self::render($template, $data);
            return;
        }

        $data['_main_content_template'] = $template;

        require_once __DIR__ . '/LayoutDataProvider.php';
        LayoutDataProvider::injectGlobals($data);

        $layout = !empty($data['is_ajax']) ? 'Layout/ajax_master' : 'Layout/master';
        self::render($layout, $data);
    }

    /**
     * Executes PHP view rendering, extracts data scope, and injects bundled CSS and JS tags.
     *
     * @param string $__template Relative view template file path without .php extension
     * @param array $__data Associative array of variables to extract into template scope
     * @return void
     */
    public static function render(string $__template, array $__data = []): void
    {
        self::boot();

        $__templatePath = dirname(__DIR__, 3) . "/app/Views/$__template.php";

        if (!file_exists($__templatePath)) {
            error_log("Template not found: $__templatePath");
            if (Config::isDebug()) {
                echo "Template not found: $__templatePath";
            } else {
                echo "Template not found.";
            }
            return;
        }

        // Build template context from explicit $__data + curated safe globals
        $__safeGlobalKeys = [
            'is_admin_on_own_page', 'dashboard_link',
            'current_csrf_token', 'extra_head', 'nonce',
            'is_subdomain', 'current_subdomain',
            'is_ajax', 'is_landing_page', 'is_root_index', 'is_katalog_page',
            'is_tenant_page', 'is_forum_page', 'is_booking_page', 'is_chat_page',
            'is_profile_page', 'is_register_page', 'is_login_page',
            'is_superadmin_page', 'is_admin_page', 'is_gdpr_page',
            'is_service_detail_page', 'is_android_app',
            'is_fast_cacheable', 'is_utility_subdomain', 'is_google_campaign',
        ];
        $__safeGlobals = [];
        foreach ($__safeGlobalKeys as $__key) {
            if (array_key_exists($__key, $GLOBALS)) {
                $__safeGlobals[$__key] = $GLOBALS[$__key];
            }
        }

        $__authGlobals = [];
        if (isset($GLOBALS['app'])) {
            $__sessionContext = $GLOBALS['app']->get(\App\Core\Classes\SessionContext::class);
            if ($__sessionContext) {
                $__authGlobals = [
                    'is_logged_in' => $__sessionContext->isLoggedIn,
                    'role' => $__sessionContext->role,
                    'user_id' => $__sessionContext->userId,
                    'user_role' => $__sessionContext->role,
                    'is_superadmin' => $__sessionContext->isSuperadmin,
                    'is_c_admin' => $__sessionContext->isCAdmin,
                    'is_client' => $__sessionContext->isClient,
                    'is_employee' => $__sessionContext->isEmployee,
                    'is_admin' => $__sessionContext->isAdmin,
                    'is_impersonating' => $__sessionContext->isImpersonating,
                    'is_unimpersonated_superadmin' => $__sessionContext->isUnimpersonatedSuperadmin,
                ];
            }
        }

        // Data passed explicitly by controllers takes precedence over globals
        $__context = [...$__authGlobals, ...$__safeGlobals, ...$__data];
        extract($__context, EXTR_SKIP);

        self::$cssLoader->route($__context);

        // ob_end_clean removed to preserve outer layout buffers when rendering nested views

        ob_start();
        try {
            include $__templatePath;
            $output = ob_get_clean();

            // Handle SPA rendering vs Full Page
            if (isset($_SERVER['HTTP_X_LAVDIN_SPA']) && $_SERVER['HTTP_X_LAVDIN_SPA'] === 'true') {
                $response = (isset($_SERVER['HTTP_X_LAVDIN_PARTIAL']) && $_SERVER['HTTP_X_LAVDIN_PARTIAL'] === 'true') ? [
                    'html' => $output,
                    'css' => self::$cssLoader->renderStyles(),
                    'js' => JsLoader::renderLateScripts(),
                    'title' => $__data['title'] ?? 'Lavdin',
                    'success' => true
                ] : [
                    'html' => $output,
                    'title' => $__data['title'] ?? 'Lavdin',
                    'success' => true
                ];

                header('Content-Type: application/json');
                echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return;
            }

            // Normal HTML rendering
            if (strpos($output, '</head>') !== false) {
                // Inject CSS
                $preloadHtml = self::$cssLoader->renderPreloads();
                $stylesHtml = self::$cssLoader->renderStyles();

                $headInjection = "$preloadHtml$stylesHtml";
                $output = str_replace('</head>', "$headInjection</head>", $output);
            }

            if (strpos($output, '</body>') !== false) {
                // Inject Late JS
                $lateJsHtml = JsLoader::renderLateScripts();
                $output = str_replace('</body>', "$lateJsHtml</body>", $output);
            }

            echo $output;
        } catch (Throwable $e) {
            ob_end_clean();
            error_log("Template Error ($__template): " . $e->getMessage() . "\n" . $e->getTraceAsString());

            if (isset($_SERVER['HTTP_X_LAVDIN_SPA']) && $_SERVER['HTTP_X_LAVDIN_SPA'] === 'true') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Nastala chyba pri vykresľovaní.'], JSON_UNESCAPED_UNICODE);
            } else {
                if (Config::isDebug()) {
                    echo "<h1>Template Error</h1>";
                    echo "<p><strong>File:</strong> $__templatePath</p>";
                    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
                    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
                } else {
                    echo "Nastala chyba pri vykresľovaní stránky.";
                }
            }
        }
    }
}
