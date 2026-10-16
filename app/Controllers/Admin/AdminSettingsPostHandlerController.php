<?php

namespace App\Controllers\Admin;

use App\Models\Company;
use App\Core\Classes\Database;
use Throwable;

use function array_key_exists;
use function array_slice;
use function defined;
use function in_array;
use function is_array;
use function strlen;

/**
 * Tenant admin centralized settings POST mutations dispatcher.
 *
 * Coordinates execution across 12 modular SettingsHandlers (general, custom sections,
 * gallery, locations, services, employees, hours, holidays, showcase, user profile, events, misc).
 * Enforces permission checks, tier gating, CSRF validation, search reindexing, and AJAX responses.
 *
 * HTTP Endpoints:
 * - POST /admin/settings_post_handler
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 * - Requires valid CSRF token.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Company model
 * - SettingsHandlers (modular mutation processors)
 * - QueueService / SearchIndexService (search catalog synchronization)
 */
class AdminSettingsPostHandlerController
{
    /**
     * Dispatches settings POST mutation to relevant modular handler and formats response.
     *
     * @return void
     * @throws \App\Core\Exceptions\HttpResponseException
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'settings-post-handler';


        /**
         * Settings POST Handler
         * Extracted from settings.php to improve modularity.
         */

        if (!defined('IN_LAVDIN')) {
            exit;
        }

        global $is_unimpersonated_superadmin, $company_id, $user_id, $role, $is_impersonating;
        $role = $_SESSION['role'] ?? $role ?? '';
        $is_unimpersonated_superadmin = $role === 'superadmin' && empty($_SESSION['impersonator_id']);

        if (!isset($_SESSION['company_id']) && !$is_unimpersonated_superadmin) {
            if (
                isset($_SERVER['HTTP_X_LAVDIN_AJAX']) ||
                isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest'
            ) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Spoločnosť nenájdená.']);
                exit;
            }
            exit("Spoločnosť nenájdená.");
        }
        $company_id = $_SESSION['company_id'] ?? null;
        $user_id = $_SESSION['user_id'] ?? $user_id ?? null;
        $is_impersonating = !empty($_SESSION['impersonator_id']);

        /**
         * @var int|null $company_id
         * @var bool $is_impersonating
         * @var bool $is_unimpersonated_superadmin
         * @var int $user_id
         */

        $is_spa_request = isset($_SERVER['HTTP_X_LAVDIN_AJAX']);
        // JSON AJAX is ONLY for POST operations in this handler to prevent corruption of GET navigation
        $is_json_ajax =
            $_SERVER['REQUEST_METHOD'] === 'POST' && (
                request()->has('ajax') ||
                isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest'
            );

        $is_ajax = $is_spa_request || $is_json_ajax;

        if ($is_ajax) {
            @ini_set('display_errors', 0);
            if (ob_get_level() == 0) {
                ob_start();
            }
        }

        // Handler logic for POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $company_data = $company_id ? $GLOBALS["app"]->get(Company::class)->getProfileData($company_id) : [];
                $reload_needed = false;

                // Security checks based on tier
                $plan = 'free';
                if ($company_id) {
                    $comp_row_tier = Database::getInstance()->fetchRow("SELECT billing_plan FROM companies WHERE id = ?", [$company_id]);
                    $plan = strtolower($comp_row_tier['billing_plan'] ?? 'free');
                    if ((($_SESSION['role'] ?? '') === 'superadmin' || !empty($_SESSION['impersonator_id']) || !empty($_SESSION['simulated_role'])) && !empty($_SESSION['simulated_tier'])) {
                        $plan = strtolower($_SESSION['simulated_tier']);
                    }
                }
                $has_custom_branding = has_permission((int)$user_id, 'custom_branding');
                $has_manage_employees = has_permission((int)$user_id, 'manage_employees');
                $has_module_toggling = has_permission((int)$user_id, 'module_toggling');
                $has_manage_settings = has_permission((int)$user_id, 'manage_settings');
                $has_manage_billing = has_permission((int)$user_id, 'manage_billing');
                $is_fs_mode = request()->hasPost('fs_mode') && request()->post('fs_mode') === '1';

                if (!$has_custom_branding) {
                    if (request()->hasPost('update_settings')) {
                        $cb_fields = [
                            'theme_layout',
                            'hero_title_color',
                            'hero_badge',
                            'primary_color',
                            'secondary_color',
                            'about_title',
                            'about_subtitle',
                            'about_label',
                            'about_text_4',
                            'about_highlight'
                        ];
                        foreach ($cb_fields as $f) {
                            request()->removePost($f);
                        }
                        unset($_FILES['auth_visual_bg']);
                    }
                    if (request()->hasPost('action') && in_array(request()->post('action'), ['upload_gallery', 'delete_gallery', 'add_gallery_category', 'delete_gallery_category', 'update_gallery_photo_category'])) {
                        request()->removePost('action');
                    }
                    if (request()->hasPost('action') && strpos(request()->post('action'), 'custom_section') !== false) {
                        request()->removePost('action');
                    }
                    if (request()->hasPost('add_showcase') || request()->hasPost('delete_showcase')) {
                        request()->removePost('add_showcase')->removePost('delete_showcase');
                    }
                }
                if (!$has_manage_employees) {
                    if (request()->hasPost('Employee::add') || request()->hasPost('Employee::edit') || request()->hasPost('Employee::delete_action')) {
                        request()->removePost('Employee::add')->removePost('Employee::edit')->removePost('Employee::delete_action');
                    }
                }
                if (!$has_module_toggling && !$is_fs_mode) {
                    if (request()->hasPost('active_modules')) {
                        request()->removePost('active_modules');
                    }
                }
                if (!$has_manage_settings) {
                    if (request()->hasPost('update_settings')) {
                        $sys_fields = ['currency', 'timezone', 'notification_email', 'sms_sender'];
                        foreach ($sys_fields as $f) {
                            request()->removePost($f);
                        }
                    }
                    if (request()->hasPost('add_holiday') || request()->hasPost('delete_holiday')) {
                        request()->removePost('add_holiday')->removePost('delete_holiday');
                    }
                }
                if (!$has_manage_billing) {
                    if (request()->hasPost('update_settings')) {
                        $billing_fields = ['stripe_pub', 'stripe_sec', 'require_payment', 'require_deposit', 'deposit_percent'];
                        foreach ($billing_fields as $f) {
                            request()->removePost($f);
                        }
                    }
                }

                // CSRF check for all POST actions
                if (!request()->hasPost('csrf_token') || !verify_csrf_token(request()->post('csrf_token'))) {
                    http_response_code(403);
                    $error_msg = 'Neplatný bezpečnostný token.';
                    if ($is_ajax) {
                        while (ob_get_level()) {
                            ob_end_clean();
                        }
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'error' => $error_msg]);
                        exit;
                    }
                } else {
                    // 1. MAIN SETTINGS UPDATE

                    $success_msg = "";
                    $error_msg = "";
                    $context = [
                        'company_id' => $company_id,
                        'user_id' => $user_id,
                        'is_ajax' => $is_ajax,
                        'company_data' => $company_data,
                        'plan' => $plan,
                        'has_custom_branding' => $has_custom_branding,
                        'has_manage_employees' => $has_manage_employees,
                        'has_module_toggling' => $has_module_toggling,
                        'has_manage_settings' => $has_manage_settings,
                        'has_manage_billing' => $has_manage_billing,
                        'is_impersonating' => $is_impersonating,
                        'is_unimpersonated_superadmin' => $is_unimpersonated_superadmin,
                        'is_fs_mode' => $is_fs_mode
                    ];

                    $handlers = [
                        new \App\Controllers\Admin\SettingsHandlers\SettingsGeneralHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsCustomSectionsHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsGalleryHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsLocationsHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsServicesHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsEmployeesHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsHoursHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsHolidaysHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsShowcaseHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsUserHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsEventsHandler($context),
                        new \App\Controllers\Admin\SettingsHandlers\SettingsMiscHandler($context)
                    ];

                    foreach ($handlers as $handler) {
                        $reload_needed = $handler->handle($success_msg, $error_msg) || $reload_needed;
                        if (isset($handler->new_category_id)) {
                            $new_category_id = $handler->new_category_id;
                        }
                        if (isset($handler->service_id)) {
                            $svc_id = $handler->service_id;
                        }
                    }

                    if (empty($error_msg) && $company_id > 0) {
                        $dispatched = \App\Services\QueueService::dispatch('reindex_company', ['company_id' => $company_id]);
                        if (!$dispatched) {
                            (new \App\Services\SearchIndexService())->reindexCompany($company_id);
                        }
                    }

                    if (!$is_ajax) {
                        if (!empty($success_msg)) {
                            $_SESSION['settings_success'] = $success_msg;
                        }
                        if (!empty($error_msg)) {
                            $_SESSION['settings_error'] = $error_msg;
                        }
                    }
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                error_log("settings_post_handler POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                error_log($e->getTraceAsString());
                http_response_code(500);
                $error_msg = 'Vyskytla sa interná chyba pri spracovaní požiadavky. Skúste znova.';
                if ($is_ajax) {
                    while (ob_get_level()) {
                        ob_end_clean();
                    }
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => $error_msg]);
                    exit;
                }
            }
        }

        // Final Global AJAX Response (Catch-all for any request with ajax=1)
        if ($is_json_ajax) {
            // Clear any accidental output
            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/json');
            $response = !empty($error_msg)
                ? ['success' => false, 'error' => $error_msg]
                : (isset($success_msg)
                    ? ['success' => true, 'message' => $success_msg]
                    : ['success' => false, 'error' => 'Požiadavka bola spracovaná, ale nebol vrátený žiadny výsledok.']);

            if (isset($new_category_id)) {
                $response['category_id'] = $new_category_id;
            }
            if (isset($svc_id)) {
                $response['service_id'] = $svc_id;
            }

            // Signal a reload for structural changes
            $structural_messages = [
                'Nastavenia boli úspešne uložené.',
                'Služba odstránená.',
                'Kategória odstránená.',
                'Nedostupnosť pridaná.',
                'Zamestnanec odstránený.',
                'Udalosť vymazaná.',
                'Udalosť úspešne pridaná.',
                'Kategória pridaná.',
                'Služba pridaná.',
                'Služba upravená.',
                'Zamestnanec uložený.',
                'Obrázok bol odstránený z galérie.',
                'Showcase pridaný.',
                'Showcase odstránený.',
                'Hodnotenie bolo odstránené.',
                'Otváracie hodiny boli uložené.',
                'Heslo bolo úspešne zmenené.',
                'Kategória galérie pridaná.',
                'Kategória galérie odstránená.',
                'Kategória fotografie aktualizovaná.',
                'Sekcia pridaná.',
                'Sekcia upravená.',
                'Sekcia odstránená.'
            ];
            if (
                isset($success_msg) &&
                in_array($success_msg, $structural_messages) ||
                $reload_needed
            ) {
                $response['reload'] = true;
            }

            echo json_encode($response);
            exit;
        }
    }
}
