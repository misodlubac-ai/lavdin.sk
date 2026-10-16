<?php

namespace App\Controllers\Admin;

use App\Services\BillingGatekeeper;
use App\Models\Media;
use App\Models\Employee;
use App\Models\Company;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

use function count;
use function in_array;

/**
 * Tenant admin comprehensive business settings hub controller.
 *
 * Coordinates modular settings views across operation, website branding,
 * booking policies, notification preferences, billing tiers, staff management,
 * and subscription gatekeeping.
 *
 * HTTP Endpoints:
 * - ANY /admin/settings
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 * - Enforces feature tier gating and permissions per settings tab.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - BillingGatekeeper, Company, Employee, Media models
 * - JsLoader & View::renderPage()
 */
class AdminSettingsController
{
    /**
     * Renders modular settings interface based on active view and handles alert flash data.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'settings';


        // Ensure user is admin
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_logged_in || !$is_admin && !$is_superadmin) {
            header("Location: /login");
            exit;
        }

        $has_dashboard_layout = true;
        // Note: $is_superadmin and $is_impersonating are already set by init.php
        // $is_superadmin = role is superadmin, $is_impersonating = has impersonator_id
        global $is_unimpersonated_superadmin, $company_id;
        $is_unimpersonated_superadmin = $role === 'superadmin' && empty($_SESSION['impersonator_id']);

        if (!isset($_SESSION['company_id']) && !$is_unimpersonated_superadmin) {
            die("Spoločnosť nenájdená.");
        }
        $company_id = $_SESSION['company_id'] ?? null;

        $success_msg = $_SESSION['settings_success'] ?? '';
        $error_msg = $_SESSION['settings_error'] ?? '';
        unset($_SESSION['settings_success']);
        unset($_SESSION['settings_error']);

        if (request()->has('billing')) {
            if (request()->get('billing') === 'cancelled') {
                $error_msg = 'Zmena predplatného alebo platba bola zrušená (alebo zlyhala).';
            } elseif (request()->get('billing') === 'success') {
                $success_msg = 'Predplatné bolo úspešne aktualizované!';
            }
        }

        $web_views = ['page-hero', 'page-about', 'page-services', 'page-media', 'page-gallery', 'page-servicedetail', 'page-custom-sections'];
        $operation_views = ['prevadzka', 'categories', 'services', 'hours', 'holidays', 'showcase', 'team', 'events', 'authenticity', 'locations'];

        $active_group_param = request()->get('group') ?? '';
        $active_view = request()->get('view') ?? '';

        $is_superadmin_settings = true;

        if ($is_unimpersonated_superadmin) {
            $active_view = 'personal';
            $active_group = 'system';
        } else {
            if ($active_view === 'reviews') {
                header("Location: reviews");
                exit;
            }

            // Determine plan for view access control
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
            $has_manage_billing = has_permission((int)$user_id, 'manage_billing');
            $has_module_toggling = has_permission((int)$user_id, 'module_toggling');
            $has_manage_settings = has_permission((int)$user_id, 'manage_settings');

            // Define which views are strictly locked based on missing permissions
            $locked_views = [];
            if (!$has_manage_settings) {
                $locked_views = [...$locked_views, 'notif', 'sms', 'embed', 'holidays', 'events', 'authenticity'];
            }
            if (!$has_custom_branding) {
                $locked_views = [...$locked_views, 'page-media', 'page-gallery', 'page-servicedetail', 'page-custom-sections', 'showcase'];
            }
            if (!$has_manage_employees) {
                $locked_views[] = 'team';
            }
            if (!$has_manage_billing) {
                $locked_views[] = 'billing';
            }
            if (!$has_module_toggling) {
                $locked_views[] = 'modules';
            }
            // Note: We deliberately DO NOT redirect if $active_view is in $locked_views
            // to allow the "Preview Mode Upsell" feature to function.

            if (empty($active_view)) {
                if ($active_group_param === 'operation') {
                    $active_view = 'prevadzka';
                } elseif ($active_group_param === 'web') {
                    $active_view = 'page-media';
                } else {
                    $active_view = 'general';
                }
            }

            if (in_array($active_view, $web_views)) {
                $active_group = 'web';
            } elseif (in_array($active_view, $operation_views)) {
                $active_group = 'operation';
            } else {
                $active_group = 'system';
            }
        }

        (new AdminSettingsPostHandlerController())->index();

        $user_data = Database::getInstance()->fetchRow("SELECT firstname, lastname, email, phone, user_profile, login_confirmation_enabled, created_at FROM users WHERE id = ?", [$user_id]);
        $f_name = $user_data['firstname'] ?? '';
        $l_name = $user_data['lastname'] ?? '';
        $u_email = $user_data['email'] ?? '';
        $u_phone = $user_data['phone'] ?? '';
        $avatar_path = Media::getUrl($user_data['user_profile'] ?? '');

        $completeness_fields = [
            'Meno' => !empty($f_name),
            'Priezvisko' => !empty($l_name),
            'Email' => !empty($u_email),
            'Telefón' => !empty($u_phone),
        ];
        $completeness_score = array_sum(array_values($completeness_fields));
        $completeness_pct = count($completeness_fields) > 0 ? round(($completeness_score / count($completeness_fields)) * 100) : 0;

        $categories = [];
        $employees = [];
        $services = [];
        $hours_data = [];
        $holidays = [];
        $showcase_items = [];
        $gallery_items = [];
        $gallery_categories = [];

        $trial_info = ['is_trial' => false, 'trial_expired' => false, 'is_active' => true, 'days_left' => 0];
        $subscription_status = 'active';

        if (!$is_unimpersonated_superadmin) {
            $profile = $GLOBALS["app"]->get(Company::class)->getProfileData($company_id);

            $opt_currency = get_option("company_{$company_id}_currency", 'EUR');
            $opt_timezone = get_option("company_{$company_id}_timezone", 'Europe/Bratislava');
            $opt_booking_mode = get_option("company_{$company_id}_booking_mode", 'full');
            $opt_email = get_option("company_{$company_id}_notification_email", '');
            $opt_notif_new = get_option("company_{$company_id}_notif_new", '1');
            $opt_notif_cancel = get_option("company_{$company_id}_notif_cancel", '1');
            $opt_notif_remind = get_option("company_{$company_id}_notif_remind", '0');
            $opt_max_advance = get_option("company_{$company_id}_max_advance", '60');
            $opt_time_step = get_option("company_{$company_id}_time_step", '30');
            $opt_auto_confirm = get_option("company_{$company_id}_auto_confirm", '1');
            $opt_stripe_pub = get_option("company_{$company_id}_stripe_pub", '');
            $opt_stripe_sec = get_option("company_{$company_id}_stripe_sec", '');
            $opt_require_payment = get_option("company_{$company_id}_require_payment", '0');
            $opt_require_deposit = get_option("company_{$company_id}_require_deposit", '0');
            $opt_deposit_percent = get_option("company_{$company_id}_deposit_percent", '20');
            $opt_sms_sender = get_option("company_{$company_id}_sms_sender", 'LAVDIN');
            $opt_sms_remind = get_option("company_{$company_id}_sms_reminders", '0');

            $opt_sd_hero_title = $profile['sd_hero_title'] ?? 'Pripravení? Zarezervujte si termín.';
            $opt_sd_hero_subtitle = $profile['sd_hero_subtitle'] ?? 'Jednoduchá rezervácia online — bez telefonátov, bez čakania.';
            $opt_sd_show_related = (string) ($profile['sd_show_related'] ?? '1');
            $opt_sd_show_reviews = (string) ($profile['sd_show_reviews'] ?? '1');
            $opt_sd_show_addons = (string) ($profile['sd_show_addons'] ?? '1');
            $opt_sd_show_showcase = (string) ($profile['sd_show_showcase'] ?? '1');

            $trial_info = BillingGatekeeper::getTrialInfo();
            $comp_row = Database::getInstance()->fetchRow("SELECT subscription_status, trial_ends_at, stripe_subscription_id, billing_plan FROM companies WHERE id = ?", [$company_id]);
            $subscription_status = $comp_row['subscription_status'] ?? 'pending';

            $trial_ends_at = $comp_row['trial_ends_at'] ?? null;
            $stripe_subscription_id = $comp_row['stripe_subscription_id'] ?? null;

            $next_billing_date = null;
            $cancel_at_period_end = false;

            if ($subscription_status === 'active' && $stripe_subscription_id) {
                $stripe_secret = function_exists('get_stripe_config_val') ? get_stripe_config_val('stripe_secret_key') : get_option('stripe_secret_key');
                if ($stripe_secret) {
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/subscriptions/$stripe_subscription_id");
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_USERPWD, "$stripe_secret:");
                    $resp = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    if ($http_code === 200) {
                        $sub_data = json_decode($resp, true);
                        if (isset($sub_data['current_period_end'])) {
                            $next_billing_date = date('Y-m-d H:i:s', $sub_data['current_period_end']);
                            $cancel_at_period_end = $sub_data['cancel_at_period_end'] ?? false;
                        }
                    }
                }
            }

            if (request()->has('action')) {
                if (request()->get('action') === 'init_billing' && function_exists('get_stripe_checkout_url')) {
                    $req_plan = request()->get('plan') ?? 'starter';
                    $stripe_checkout_url = get_stripe_checkout_url($company_id, $req_plan);
                    if ($stripe_checkout_url) {
                        header("Location: $stripe_checkout_url");
                        exit;
                    } else {
                        $_SESSION['settings_error'] = "Chyba konfigurácie: Pre plán '" . ucfirst($req_plan) . "' nie je nastavené Stripe Price ID v systéme.";
                        header("Location: /admin/settings?view=subscription");
                        exit;
                    }
                } elseif (request()->get('action') === 'init_billing_portal' && function_exists('get_stripe_billing_portal_url')) {
                    $portal_url = get_stripe_billing_portal_url($company_id);
                    if ($portal_url) {
                        header("Location: $portal_url");
                        exit;
                    } else {
                        $_SESSION['settings_error'] = "Nepodarilo sa vytvoriť odkaz na fakturačný portál. Uistite sa, že máte aktívne predplatné s prepojeným Stripe účtom.";
                        header("Location: /admin/settings?view=subscription");
                        exit;
                    }
                }
            }

            // Always fetch all data because all settings modules are rendered in the DOM
            // inside the single #mainSettingsForm. This prevents data loss when saving from a tab
            // that didn't populate other tabs' data.
            $categories = Database::getInstance()->fetchAll("SELECT * FROM categories WHERE company_id = ? ORDER BY name", [$company_id]);
            $services = Database::getInstance()->fetchAll("SELECT s.*, c.name as category_name FROM services s LEFT JOIN categories c ON s.category_id = c.id WHERE s.company_id = ? ORDER BY c.name, s.name", [$company_id]);

            // Preload relations for services to prevent N+1 queries in views
            $all_service_ids = array_column($services, 'id');
            $employee_services_map = [];
            $fixed_slots_map = [];
            $services_by_employee_map = [];

            if (!empty($all_service_ids)) {
                $placeholders = implode(',', array_fill(0, count($all_service_ids), '?'));
                $emp_srvs = Database::getInstance()->fetchAll("SELECT employee_id, service_id FROM employee_services WHERE service_id IN ($placeholders)", $all_service_ids);
                foreach ($emp_srvs as $es) {
                    $employee_services_map[$es['service_id']][] = $es['employee_id'];
                    $services_by_employee_map[$es['employee_id']][] = $es['service_id'];
                }

                $slots = Database::getInstance()->fetchAll("SELECT * FROM service_fixed_slots WHERE service_id IN ($placeholders) ORDER BY day_of_week, start_time", $all_service_ids);
                foreach ($slots as $slot) {
                    $fixed_slots_map[$slot['service_id']][] = $slot;
                }
            }
            $employees = Employee::getAll($company_id);
            $tier_limits = get_tier_limits($plan);
            $max_employees = $tier_limits['max_employees'];

            $available_roles = Database::getInstance()->fetchAll("SELECT id, name FROM company_roles WHERE company_id = ? ORDER BY name ASC", [$company_id]);

            $days = [1 => 'Pondelok', 2 => 'Utorok', 3 => 'Streda', 4 => 'Štvrtok', 5 => 'Piatok', 6 => 'Sobota', 7 => 'Nedeľa'];
            $h_res = Database::getInstance()->fetchAll("SELECT * FROM opening_hours WHERE company_id = ?", [$company_id]);
            foreach ($h_res as $hr) {
                $hours_data[(int) $hr['day_of_week']] = $hr;
            }

            $holidays = Database::getInstance()->fetchAll("SELECT h.*, e.firstname, e.lastname FROM holidays h LEFT JOIN employees e ON h.employee_id = e.id WHERE h.company_id = ? ORDER BY h.start_date ASC", [$company_id]);


            $showcase_items = Database::getInstance()->fetchAll("SELECT * FROM company_showcase_services WHERE company_id = ? ORDER BY is_top DESC, sort_order ASC, id ASC", [$company_id]);

            $gallery_items = Database::getInstance()->fetchAll("SELECT g.id, g.image_path, g.title, g.category_id, gc.name as category_name FROM company_gallery g LEFT JOIN gallery_categories gc ON g.category_id = gc.id WHERE g.company_id = ? ORDER BY g.order_num ASC, g.id DESC", [$company_id]);
            $gallery_categories = Database::getInstance()->fetchAll("SELECT * FROM gallery_categories WHERE company_id = ? ORDER BY order_num ASC, name ASC", [$company_id]);

            $custom_sections = $GLOBALS["app"]->get(Company::class)->getCustomSections($company_id);

            $routine_questions = Database::getInstance()->fetchAll("SELECT * FROM routine_questions ORDER BY id ASC");
            $company_answers = Database::getInstance()->fetchAll("SELECT * FROM company_answers WHERE company_id = ?", [$company_id]);

            // Key answers by question_id for easy lookup
            $answers_by_q = [];
            foreach ($company_answers as $ans) {
                $answers_by_q[$ans['question_id']] = $ans['answer_text'];
            }
            // Map settings tabs to their corresponding modules to check if a module is locked
            $module_to_view_map = [
                'general' => 'general',
                'booking_rules' => 'booking',
                'notifications' => 'notif',
                'subscription' => 'subscription',
                'billing' => 'billing',
                'loyalty' => 'loyalty',
                'sms' => 'sms',
                'embed' => 'embed',
                'modules' => 'modules',
                'page_hero' => 'page-hero',
                'page_about' => 'page-about',
                'page_services' => 'page-services',
                'page_media' => 'page-media',
                'page_gallery' => 'page-gallery',
                'page_servicedetail' => 'page-servicedetail',
                'page_custom_sections' => 'page-custom-sections',
                'personal_profile' => 'personal',
                'prevadzka_hub' => 'prevadzka',
                'categories' => 'categories',
                'services' => 'services',
                'hours' => 'hours',
                'holidays' => 'holidays',
                'showcase' => 'showcase',
                'team' => 'team',
                'events' => 'events',
                'authenticity' => 'authenticity',
                'locations' => 'locations'
            ];

            // We load ALL modules to allow the Preview Mode to render them in the DOM
            $settings_modules = ['general', 'booking_rules', 'notifications', 'subscription', 'billing', 'loyalty', 'sms', 'embed', 'modules', 'page_hero', 'page_about', 'page_services', 'page_media', 'page_gallery', 'page_servicedetail', 'page_custom_sections', 'personal_profile', 'prevadzka_hub', 'categories', 'services', 'hours', 'holidays', 'showcase', 'team', 'events', 'authenticity', 'locations'];
        } else {
            $settings_modules = ['personal_profile'];
            $locked_views = [];
            $module_to_view_map = [];
        }

        if (!function_exists(__NAMESPACE__ . '\\render_dash_alert')) {
            /**
             * Renders an HTML dismissible dashboard alert banner from raw alert message.
             *
             * @param string|null $raw Formatted alert string, optionally prefixed with 'type:'
             * @return string Rendered alert HTML or empty string
             */
            function render_dash_alert(?string $raw): string
            {
                if (!$raw) {
                    return '';
                }
                $type = 'success';
                $text = $raw;
                if (strpos($raw, ':') !== false) {
                    [$type, $text] = explode(':', $raw, 2);
                }
                $icon = $type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
                return "<div class='alert alert-{$type} d-flex align-items-center gap-2 mb-4 animate__animated animate__fadeIn' style='border-radius: 1px; border:none; box-shadow: 0 4px 12px rgba(0,0,0,0.05);'>
                            <i class='fas {$icon}'></i>
                            <span class='fw-bold'>$text</span>
                        </div>";
            }
        }

        $loyalty = Database::getInstance()->fetchRow("SELECT * FROM loyalty_settings WHERE company_id = ?", [$company_id]);
        if (!$loyalty) {
            $loyalty = [
                'points_per_euro' => 1.00,
                'min_points_to_redeem' => 100,
                'discount_per_point' => 0.01,
                'is_active' => 0
            ];
        }

        $locations = Database::getInstance()->fetchAll("SELECT * FROM company_locations WHERE company_id = ? ORDER BY is_primary DESC, name ASC", [$company_id]);

        JsLoader::addScript('/assets/js/modules/pages/page_admin_settings.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_settings_modules_booking_rules.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_settings_modules_general.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_settings_modules_locations.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_settings_modules_modules.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_settings_modules_page_services.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_settings_modules_subscription.js');

        View::renderPage('Admin/settings', get_defined_vars());
    }
}
