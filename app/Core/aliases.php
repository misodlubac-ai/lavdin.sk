<?php

declare(strict_types=1);

/**
 * Global & Controller Compatibility Aliasing System
 *
 * This file establishes runtime class aliasing and dynamic autoloader bridging:
 * 1. Global Class Aliases: Maps root legacy class names (e.g., `Database`, `View`, `RateLimiter`)
 *    to their fully-qualified namespaced counterparts (`\App\Core\Classes\*`).
 * 2. Reverse Config Aliasing: Binds global `\Config` to `App\Core\Config` for modern namespace compliance.
 * 3. Dynamic Controller Autoloader: Provides transparent fallback resolution for legacy controller
 *    names (e.g., `SettingsHandlers\*` -> `App\Controllers\Admin\SettingsHandlers\*`,
 *    and flat `App\Controllers\<Prefix>*` -> `App\Controllers\<Subdir>\<Prefix>*`).
 * 4. Helper Function Bridges: Namespaced UI utility functions (`render_dash_alert`, `getInitialsAvatar`).
 *
 * Architectural Role: Kernel Compatibility & Autoloading Layer
 * Upstream Callers:
 *   - `app/Core/init.php` during application bootstrap.
 * Downstream Dependencies:
 *   - All mapped core classes (`App\Core\Classes\*`), services, and controllers.
 */
namespace {
    $aliases = [
        'AjaxRenderer'           => \App\Core\Classes\AjaxRenderer::class,
        'AppDispatcher'          => \App\Core\Classes\AppDispatcher::class,
        'AssetBuilder'           => \App\Core\Classes\AssetBuilder::class,
        'BaseController'         => \App\Core\Classes\BaseController::class,
        'CssLoader'              => \App\Core\Classes\CssLoader::class,
        'Database'               => \App\Core\Classes\Database::class,
        'DatabaseSessionHandler' => \App\Core\Classes\DatabaseSessionHandler::class,
        'EnvParser'              => \App\Core\Classes\EnvParser::class,
        'JsLoader'               => \App\Core\Classes\JsLoader::class,
        'LayoutDataProvider'     => \App\Core\Classes\LayoutDataProvider::class,
        'MigrationRunner'        => \App\Core\Classes\MigrationRunner::class,
        'PluginLoader'           => \App\Core\Classes\PluginLoader::class,
        'RankingService'         => \App\Core\Classes\RankingService::class,
        'RequestContext'         => \App\Core\Classes\RequestContext::class,
        'SearchEngine'           => \App\Core\Classes\SearchEngine::class,
        'SearchQueryBuilder'     => \App\Core\Classes\SearchQueryBuilder::class,
        'Security'               => \App\Core\Classes\Security::class,
        'SessionContext'         => \App\Core\Classes\SessionContext::class,
        'SimpleContainer'        => \App\Core\Classes\SimpleContainer::class,
        'SystemGuard'            => \App\Core\Classes\SystemGuard::class,
        'TenantDataProvider'     => \App\Core\Classes\TenantDataProvider::class,
        'View'                   => \App\Core\Classes\View::class,
        'LegalAcceptanceService' => \App\Services\LegalAcceptanceService::class,
        'SeoSchemaService'       => \App\Services\SeoSchemaService::class,
        'RateLimiter'            => \App\Core\RateLimiter::class,
        'TrafficFilter'          => \App\Core\TrafficFilter::class,
    ];

    foreach ($aliases as $alias => $class) {
        if (!class_exists($alias, false)) {
            if (class_exists($class, true) && !class_exists($alias, false)) {
                class_alias($class, $alias);
            }
        }
    }

    if (class_exists(\Config::class, false) && !class_exists('App\\Core\\Config', false)) {
        class_alias(\Config::class, 'App\\Core\\Config');
    }

    // Backward-compatible lazy autoloader for reorganized App\Controllers\* namespaces and renamed controllers
    spl_autoload_register(static function (string $class): void {
        $controllerPrefix = 'App\\Controllers\\';
        if (strncmp($controllerPrefix, $class, strlen($controllerPrefix)) !== 0) {
            return;
        }

        $relative = substr($class, strlen($controllerPrefix));

        // 1. Legacy SettingsHandlers namespace: App\Controllers\SettingsHandlers\* -> App\Controllers\Admin\SettingsHandlers\*
        $settingsPrefix = 'SettingsHandlers\\';
        if (strncmp($settingsPrefix, $relative, strlen($settingsPrefix)) === 0) {
            $target = 'App\\Controllers\\Admin\\' . $relative;
            if ((class_exists($target, true) || interface_exists($target, true)) && !class_exists($class, false)) {
                class_alias($target, $class);
            }
            return;
        }

        // 2. Explicit map for renamed or special-prefix controllers
        $explicitMap = [
            'AuthAuthController'                        => 'App\\Controllers\\Auth\\AuthController',
            'AuthController'                            => 'App\\Controllers\\Auth\\AuthController',
            'Auth\\AuthAuthController'                  => 'App\\Controllers\\Auth\\AuthController',
            'ApiGiftCardsApiController'                 => 'App\\Controllers\\Api\\ApiGiftCardsController',
            'ApiGiftCardsController'                    => 'App\\Controllers\\Api\\ApiGiftCardsController',
            'Api\\ApiGiftCardsApiController'            => 'App\\Controllers\\Api\\ApiGiftCardsController',
            'ApiPackagesApiController'                  => 'App\\Controllers\\Api\\ApiPackagesController',
            'ApiPackagesController'                     => 'App\\Controllers\\Api\\ApiPackagesController',
            'Api\\ApiPackagesApiController'             => 'App\\Controllers\\Api\\ApiPackagesController',
            'ApiPosApiController'                       => 'App\\Controllers\\Api\\ApiPosController',
            'ApiPosController'                          => 'App\\Controllers\\Api\\ApiPosController',
            'Api\\ApiPosApiController'                  => 'App\\Controllers\\Api\\ApiPosController',
            'ApiSuperadminApiController'                => 'App\\Controllers\\Api\\ApiSuperadminController',
            'ApiSuperadminController'                   => 'App\\Controllers\\Api\\ApiSuperadminController',
            'Api\\ApiSuperadminApiController'           => 'App\\Controllers\\Api\\ApiSuperadminController',
            'PublicECommercekatalogController'          => 'App\\Controllers\\Public\\PublicECommerceKatalogController',
            'PublicECommerceKatalogController'          => 'App\\Controllers\\Public\\PublicECommerceKatalogController',
            'Public\\PublicECommercekatalogController'  => 'App\\Controllers\\Public\\PublicECommerceKatalogController',
            'SwitchRoleController'                      => 'App\\Controllers\\User\\SwitchRoleController',
        ];

        if (isset($explicitMap[$relative])) {
            $target = $explicitMap[$relative];
            if ((class_exists($target, true) || interface_exists($target, true)) && !class_exists($class, false) && !interface_exists($class, false)) {
                class_alias($target, $class);
            }
            return;
        }

        // 3. Flat App\Controllers\<DomainPrefix>* -> App\Controllers\<Subdir>\<DomainPrefix>*
        if (strpos($relative, '\\') === false) {
            $prefixes = ['Superadmin', 'Integrations', 'Employee', 'Public', 'Admin', 'Auth', 'User', 'Api'];
            foreach ($prefixes as $domainPrefix) {
                if (strncmp($domainPrefix, $relative, strlen($domainPrefix)) === 0) {
                    $target = 'App\\Controllers\\' . $domainPrefix . '\\' . $relative;
                    if ((class_exists($target, true) || interface_exists($target, true)) && !class_exists($class, false) && !interface_exists($class, false)) {
                        class_alias($target, $class);
                    }
                    return;
                }
            }
        }
    });
}

namespace App\Controllers\Admin {
    if (!function_exists(__NAMESPACE__ . '\\render_dash_alert')) {
        /**
         * Render a stylized dashboard alert notification block.
         *
         * Parses formatted alert string containing an optional type prefix (e.g., 'success:Profile updated!'),
         * validates the alert type against allowed Bootstrap color classes, escapes user-facing text,
         * and constructs an animated HTML alert banner with FontAwesome status icon.
         *
         * @param mixed $raw Raw alert string or object convertible to string, optionally in "type:message" format
         * @return string Sanitized HTML markup of the alert block, or empty string if input is empty
         */
        function render_dash_alert($raw)
        {
            if (!$raw) {
                return '';
            }
            $type = 'info';
            $text = (string) $raw;
            if (strpos($text, ':') !== false) {
                [$rawType, $text] = explode(':', $text, 2);
                $allowedTypes = ['success', 'danger', 'warning', 'info', 'primary', 'secondary'];
                if (in_array($rawType, $allowedTypes, true)) {
                    $type = $rawType;
                }
            }
            $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
            $icon = $type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
            return "<div class='alert alert-{$type} d-flex align-items-center gap-2 mb-4 animate__animated animate__fadeIn' style='border-radius: 1px; border:none; box-shadow: 0 4px 12px rgba(0,0,0,0.05);'>
                        <i class='fas {$icon}'></i>
                        <span class='fw-bold'>{$safeText}</span>
                    </div>";
        }
    }
}

namespace App\Controllers\Superadmin {

    use function count;
    use function strlen;

    if (!function_exists(__NAMESPACE__ . '\\getInitialsAvatar')) {
        /**
         * Generate initials and a deterministic palette color for a domain avatar badge.
         *
         * Cleans protocol and 'www.' prefixes, extracts up to two leading characters
         * as uppercase initials, and computes a stable color selection using CRC32 hashing
         * over the curated palette of modern accent colors.
         *
         * @param ?string $domain Fully-qualified or relative domain string, or 'Priamy vstup'
         * @return array{init: string, color: string} Array containing 2-char initials ('init') and hex color ('color')
         */
        function getInitialsAvatar(?string $domain): array
        {
            if (!$domain || $domain === 'Priamy vstup') {
                return ['init' => 'PV', 'color' => '#64748b'];
            }
            $domain = str_replace(['www.', 'http://', 'https://'], '', $domain);
            $parts = explode('.', $domain);
            $name = $parts[0];
            $init = strtoupper(substr($name, 0, 1));
            if (strlen($name) > 1) {
                $init .= strtoupper(substr($name, 1, 1));
            }
            $colors = ['#ef4444', '#f97316', '#f59e0b', '#10b981', '#14b8a6', '#06b6d4', '#3b82f6', '#6366f1', '#8b5cf6', '#d946ef', '#f43f5e'];
            $hash = abs(crc32($name));
            return ['init' => substr($init, 0, 2), 'color' => $colors[$hash % count($colors)]];
        }
    }
}

namespace App\Controllers {

    use function App\Controllers\Admin\render_dash_alert as _admin_render_dash_alert;
    use function App\Controllers\Superadmin\getInitialsAvatar as _superadmin_get_initials_avatar;

    if (!function_exists(__NAMESPACE__ . '\\render_dash_alert')) {
        /**
         * Forwarding bridge for Admin render_dash_alert in parent namespace.
         *
         * @param mixed $raw Alert payload string
         * @return string Rendered alert HTML
         */
        function render_dash_alert($raw)
        {
            return _admin_render_dash_alert($raw);
        }
    }

    if (!function_exists(__NAMESPACE__ . '\\getInitialsAvatar')) {
        /**
         * Forwarding bridge for Superadmin getInitialsAvatar in parent namespace.
         *
         * @param ?string $domain Domain name string
         * @return array{init: string, color: string} Initials and hex color
         */
        function getInitialsAvatar(?string $domain): array
        {
            return _superadmin_get_initials_avatar($domain);
        }
    }
}
