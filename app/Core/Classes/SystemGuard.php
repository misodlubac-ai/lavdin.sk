<?php

declare(strict_types=1);

namespace App\Core\Classes;

/**
 * SystemGuard
 * What it does: Protects the application by enforcing global system states, like Maintenance Mode.
 * How it does it: Intercepts requests early in the application lifecycle to check if access should be temporarily suspended.
 */

class SystemGuard
{
    /**
     * Enforce system maintenance mode if enabled.
     * What it does: Blocks regular users from accessing the site when maintenance is active, returning a 503 Service Unavailable response.
     * How it does it: Checks the `maintenance_mode` option in the database. If active, it allows superadmins or impersonating admins to bypass it.
     * It also allows access to the authentication page (so admins can log in). For everyone else, it returns a 503 JSON error (if AJAX) or a 503 HTML page.
     */
    public static function checkMaintenanceMode(?array $currentUser, bool $isAuthPage, bool $isAjax): void
    {
        if ((int) get_option('maintenance_mode', '0') === 1) {
            $isSuperadmin = ($currentUser['role'] ?? '') === 'superadmin';
            $isImpersonating = !empty($currentUser['is_impersonating']);

            if (!$isSuperadmin && !$isAuthPage && !$isImpersonating) {
                if ($isAjax) {
                    if (!headers_sent()) {
                        http_response_code(503);
                        header('Content-Type: application/json; charset=UTF-8');
                    }
                    echo json_encode([
                        'status' => 'error',
                        'error' => 'maintenance_mode',
                        'message' => 'Na systéme momentálne prebieha údržba. Skúste to prosím neskôr.'
                    ]);
                    exit;
                } elseif (file_exists(dirname(__DIR__, 2) . '/Views/errors/503.php')) {
                    http_response_code(503);
                    header('Retry-After: 3600');
                    require_once dirname(__DIR__, 2) . '/Views/errors/503.php';
                    exit;
                } else {
                    http_response_code(503);
                    echo 'System Maintenance';
                    exit;
                }
            }
        }
    }

    /**
     * Enforces mandatory onboarding completion redirect for newly registered company accounts.
     *
     * @param array|null $currentUser Current authenticated user payload or null
     * @return void
     */
    public static function checkOnboardingCompletion(?array $currentUser): void
    {
        if (php_sapi_name() === 'cli' || empty($currentUser) || !in_array($currentUser['role'] ?? '', ['company_admin', 'admin'], true)) {
            return;
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = rtrim(parse_url($uri, PHP_URL_PATH) ?: '', '/');

        // Only enforce on admin routes, but not API or the onboarding page itself
        if (!str_starts_with($path, '/admin') || str_starts_with($path, '/admin/api') || str_starts_with($path, '/api')) {
            return;
        }

        if (
            $path === '/admin/onboarding' ||
            $path === '/admin/fast-setup' ||
            $path === '/admin/fast_setup' ||
            $path === '/admin/settings_post_handler' ||
            $path === '/admin/settings_post'
        ) {
            return;
        }

        $company_id = $currentUser['company_id'] ?? null;
        if (!$company_id) {
            return;
        }

        $companyData = \Database::getInstance()->fetchRow("SELECT onboarding_completed, created_at FROM companies WHERE id = ?", [$company_id]);
        $onboardingCompleted = $companyData['onboarding_completed'] ?? 0;
        $createdAt = $companyData['created_at'];

        // If created_at is null, assume it's a new company (after 2026-07-31)
        if (empty($createdAt)) {
            $createdAt = date('Y-m-d H:i:s');
        }

        if (($onboardingCompleted === 0 || $onboardingCompleted === '0') && strtotime($createdAt) >= strtotime('2026-07-31 00:00:00')) {
            header('Location: /admin/onboarding');
            exit;
        }
    }
}
