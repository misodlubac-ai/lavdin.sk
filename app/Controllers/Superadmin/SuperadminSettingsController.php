<?php

namespace App\Controllers\Superadmin;

use App\Services\SuperAdmin\SuperAdminDebug;
use App\Services\HealthCheckService;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

use function array_slice;
use function count;
use function in_array;

/**
 * Superadmin platform configuration and global settings controller.
 *
 * Manages global site branding, SEO metadata, system maintenance mode,
 * caching flags, security toggles (2FA, strong passwords), SMTP server settings,
 * Stripe credentials, health checks, and system error log reader.
 *
 * HTTP Endpoints:
 * - ANY /superadmin/settings
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - SuperAdminDebug & HealthCheckService
 * - JsLoader & View::renderPage()
 */
class SuperadminSettingsController
{
    /**
     * Renders settings tabs and handles configuration updates, diagnostics, and log streaming.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/settings';
        /** @var string $role  */
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;

        $has_dashboard_layout = true;
        // Auth Check
        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header("location: /login");
            exit;
        }

        // Tab state
        $valid_tabs = ['global', 'seo', 'system', 'smtp', 'tools'];
        $active_tab = request()->has('tab') && in_array(request()->get('tab'), $valid_tabs) ? request()->get('tab') : 'global';

        if (request()->has('clear_stripe_log') && request()->get('clear_stripe_log') == '1') {
            $logFile = dirname(__DIR__, 3) . '/storage/logs/stripe_debug.log';
            if (file_exists($logFile)) {
                file_put_contents($logFile, '');
            }
            header("Location: /superadmin/settings");
            exit;
        }

        $db = Database::getInstance();
        $message = '';
        $messages = [];
        $errors = [];

        // Flash message from POST-Redirect-GET
        if (isset($_SESSION['settings_flash_message'])) {
            $message = $_SESSION['settings_flash_message'];
            unset($_SESSION['settings_flash_message']);
        }
        if (!empty($_SESSION['settings_flash_messages'])) {
            $messages = $_SESSION['settings_flash_messages'];
            unset($_SESSION['settings_flash_messages']);
        }
        if (!empty($_SESSION['settings_flash_errors'])) {
            $errors = $_SESSION['settings_flash_errors'];
            unset($_SESSION['settings_flash_errors']);
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            try {
                // CSRF is already validated by the global Security middleware (Security::handleCsrfMiddleware).
                // Removing the redundant check here prevents silent save failures.
                {
                    if (request()->hasPost('action') || request()->hasPost('tester_action')) {
                        if (request()->hasPost('action')) {
                            $result = SuperAdminDebug::handleAction($db, request()->getPostArray());
                            $messages = [...$messages, ...$result['messages']];
                            $errors = [...$errors, ...$result['errors']];
                            if (isset($result['sql_result']) && $result['sql_result'] !== null) {
                                $sql_result = $result['sql_result'];
                            }
                        }
                        if (request()->hasPost('tester_action')) {
                            $result = SuperAdminDebug::handleTesterAction(request()->getPostArray());
                            $messages = [...$messages, ...$result['messages']];
                            $errors = [...$errors, ...$result['errors']];
                            if (isset($result['smtp_status']) && $result['smtp_status'] !== null) {
                                $smtp_status = $result['smtp_status'];
                            }
                        }
                    } else {
                        $fields = [
                            'site_title',
                            'site_logo',
                            'contact_email',
                            'contact_phone',
                            'contact_location',
                            'seo_title_prefix',
                            'hero_subtitle',
                            'footer_description',
                            'seo_meta_description',
                            'social_facebook',
                            'social_instagram',
                            'social_linkedin',
                            'social_tiktok',
                            'maintenance_mode',
                            'katalog_items_per_page',
                            'google_analytics_id',
                            'google_ads_id',
                            'google_tag_manager_id',
                            'fb_pixel_id',
                            'legal_tos_url',
                            'legal_privacy_url',
                            'legal_cookies_url',
                            'sys_enable_cache',
                            'sys_debug_mode',
                            'sec_force_2fa',
                            'sec_strong_passwords',
                            'smtp_host',
                            'smtp_port',
                            'smtp_user',
                            'smtp_pass',
                            'smtp_secure',
                            'stripe_debug',
                            'stripe_mock_payment',
                            'stripe_secret_key',
                            'stripe_price_id',
                            'stripe_price_id_starter',
                            'stripe_price_id_pro',
                            'stripe_price_id_ultimate',
                            'stripe_webhook_secret'
                        ];

                        // Handle checkbox explicitly because unchecked checkboxes don't send POST data
                        // Tab-aware: only zero-out checkboxes belonging to the submitted tab
                        $submitted_tab = request()->get('tab') ?? 'global';

                        // System tab checkboxes
                        if ($submitted_tab === 'system') {
                            request()->setPost('maintenance_mode', request()->hasPost('maintenance_mode') ? '1' : '0');
                            request()->setPost('sys_enable_cache', request()->hasPost('sys_enable_cache') ? '1' : '0');
                            request()->setPost('sys_debug_mode', request()->hasPost('sys_debug_mode') ? '1' : '0');
                            request()->setPost('sec_force_2fa', request()->hasPost('sec_force_2fa') ? '1' : '0');
                            request()->setPost('sec_strong_passwords', request()->hasPost('sec_strong_passwords') ? '1' : '0');
                        }

                        // SMTP/Stripe tab checkboxes
                        if ($submitted_tab === 'smtp') {
                            request()->setPost('stripe_debug', request()->hasPost('stripe_debug') ? '1' : '0');
                            request()->setPost('stripe_mock_payment', request()->hasPost('stripe_mock_payment') ? '1' : '0');
                        }

                        $save_errors = [];
                        foreach ($fields as $field) {
                            if (request()->hasPost($field)) {
                                $val = trim(request()->post($field));
                                if (in_array($field, ['smtp_pass', 'stripe_secret_key', 'stripe_webhook_secret']) && $val === 'ze_sa_nehanbis') {
                                    continue;
                                }
                                if (!update_option($field, $val)) {
                                    $save_errors[] = $field;
                                }
                            }
                        }

                        // PGP Key for current superadmin
                        if (request()->hasPost('pgp_public_key')) {
                            $pgpKey = trim(request()->post('pgp_public_key'));
                            $db->execute("UPDATE users SET pgp_public_key = ? WHERE id = ?", [empty($pgpKey) ? null : $pgpKey, $_SESSION['user_id']]);
                        }

                        $message = (!empty($save_errors)) ? '<div class="alert alert-warning mt-3 border-0 shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i> Niektoré nastavenia sa nepodarilo uložiť: ' . htmlspecialchars(implode(', ', $save_errors)) . '</div>' : '<div class="alert alert-success mt-3 border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i> Nastavenia boli úspešne uložené.</div>';
                    }
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (\Throwable $e) {
                error_log("settings POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                error_log($e->getTraceAsString());
                $message = '<div class="alert alert-danger mt-3 border-0 shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i> Vyskytla sa interná chyba pri ukladaní nastavení. Skúste znova.</div>';
            }

            // POST-Redirect-GET: Store flash messages in session and redirect
            $_SESSION['settings_flash_message'] = $message;
            if (!empty($messages)) {
                $_SESSION['settings_flash_messages'] = $messages;
            }
            if (!empty($errors)) {
                $_SESSION['settings_flash_errors'] = $errors;
            }
            header("Location: /superadmin/settings?tab=" . urlencode($active_tab));
            exit;
        }

        // ── AJAX Error Log Reader ──────────────────────────────────────
        if (request()->has('ajax_logs')) {
            header('Content-Type: application/json');
            $log_file = dirname(__DIR__, 3) . '/storage/logs/php_error.log';
            $lines = [];
            $count = 0;
            if (file_exists($log_file)) {
                $all = file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                $count = count($all);
                $lines = array_slice($all, -40);
                $lines = array_reverse($lines);
            }
            echo json_encode(['lines' => $lines, 'count' => $count]);
            exit;
        }

        // ── Health Check Logic ──
        if (class_exists(HealthCheckService::class)) {
            $checks = HealthCheckService::getSystemHealth($db);
            $metrics = HealthCheckService::getPerformanceMetrics();
            extract($metrics);
        }

        $pgpKey = '';
        if ((isset($db) && isset($_SESSION['user_id']))) {
            $user = $db->query("SELECT pgp_public_key FROM users WHERE id = ?", [$_SESSION['user_id']])->fetch();
            $pgpKey = $user['pgp_public_key'] ?? '';
        }

        $page_title = 'Super Admin | Globálne Nastavenia';

        require_once dirname(__DIR__, 2) . '//Core/init.php';
        JsLoader::addScript('/assets/js/modules/pages/page_superadmin_settings.js');
        View::renderPage('Superadmin/settings', get_defined_vars());
    }
}
