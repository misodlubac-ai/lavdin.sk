<?php

namespace App\Controllers\Admin;

use App\Models\Company;
use App\Models\Employee;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

use function count;

/**
 * Tenant admin fast onboarding wizard controller.
 *
 * Walks new merchants through essential setup steps: business profile data,
 * operating hours, initial services, employee accounts, and theme selection.
 *
 * HTTP Endpoints:
 * - GET /admin/fast_setup
 * - GET /admin/fast-setup
 * - GET /admin/onboarding
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Company and Employee models
 * - Database (PDO wrapper)
 * - JsLoader & View::renderPage()
 */
class AdminFastSetupController
{
    /**
     * Renders step-by-step onboarding wizard interface with prefilled tenant data.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'fast-setup';


        global $is_logged_in, $is_admin, $is_superadmin, $is_impersonating;

        // Auth Check - must be company admin
        if (!$is_logged_in || !$is_admin) {
            header("Location: /login");
            exit;
        }

        $has_dashboard_layout = true;
        $is_fast_setup_page = true;
        $page_title = 'Rýchle nastavenie | Lavdin';

        $user_id = $_SESSION['user_id'];
        $company_id = $_SESSION['company_id'] ?? null;
        // $is_superadmin and $is_impersonating are already set by init.php

        if (!$company_id) {
            header("Location: /admin/");
            exit;
        }

        // Load existing data for pre-fill
        $profile = $GLOBALS["app"]->get(Company::class)->getProfileData($company_id);
        $user_data = Database::getInstance()->fetchRow("SELECT firstname, lastname, email, phone FROM users WHERE id = ?", [$user_id]);
        $categories = Database::getInstance()->fetchAll("SELECT * FROM categories WHERE company_id = ? ORDER BY name", [$company_id]);
        $services = Database::getInstance()->fetchAll("SELECT s.*, c.name as category_name FROM services s LEFT JOIN categories c ON s.category_id = c.id WHERE s.company_id = ? ORDER BY c.name, s.name", [$company_id]);
        $employees = Employee::getAll($company_id);

        $days = [1 => 'Pondelok', 2 => 'Utorok', 3 => 'Streda', 4 => 'Štvrtok', 5 => 'Piatok', 6 => 'Sobota', 7 => 'Nedeľa'];
        $h_res = Database::getInstance()->fetchAll("SELECT * FROM opening_hours WHERE company_id = ?", [$company_id]);
        $hours_data = [];
        foreach ($h_res as $hr) {
            $hours_data[(int) $hr['day_of_week']] = $hr;
        }

        // Onboarding state
        $onboarding = [
            'profile' => !empty($profile['company_name']),
            'hours' => count($hours_data) > 0,
            'services' => count($services) > 0,
            'employees' => count($employees) > 0,
            'theme' => !empty($profile['theme_layout']),
        ];

        $company_modules = function_exists('company_get_modules')
            ? company_get_modules($company_id)
            : company_default_modules();

        $has_website = !empty($company_modules['website']);
        $has_booking = !empty($company_modules['booking']);
        $has_catalog = !empty($company_modules['catalog_listing']);
        $only_catalog = $has_catalog && !$has_website && !$has_booking;

        $csrf_token = generate_csrf_token();

        $opt_currency = get_option("company_{$company_id}_currency", 'EUR');
        $opt_timezone = get_option("company_{$company_id}_timezone", 'Europe/Bratislava');
        $opt_max_advance = get_option("company_{$company_id}_max_advance", '60');
        $opt_time_step = get_option("company_{$company_id}_time_step", '30');
        $opt_auto_confirm = get_option("company_{$company_id}_auto_confirm", '1');

        $db_plan_row = Database::getInstance()->fetchRow("SELECT billing_plan FROM companies WHERE id = ?", [$company_id]);
        $comp_plan = $db_plan_row['billing_plan'] ?? 'free';
        if ((($_SESSION['role'] ?? '') === 'superadmin' || !empty($_SESSION['impersonator_id']) || !empty($_SESSION['simulated_role'])) && !empty($_SESSION['simulated_tier'])) {
            $comp_plan = strtolower($_SESSION['simulated_tier']);
        }
        $tier_limits = get_tier_limits($comp_plan);
        $has_custom_branding = plan_has_feature($comp_plan, 'custom_branding');
        $has_manage_employees = plan_has_feature($comp_plan, 'manage_employees');
        $has_manage_settings = plan_has_feature($comp_plan, 'manage_settings');
        $max_employees = $tier_limits['max_employees'];

        JsLoader::addVar('FS_MODULES', $company_modules);
        JsLoader::addVar('FS_ALL_SUBCATEGORIES', array_reduce(get_all_categories(), function ($carry, $cat) {
            $carry[$cat] = get_subcategories_for($cat);
            return $carry;
        }, []));
        JsLoader::addScript('admin_fast_setup_events.js');

        View::renderPage('Admin/fast-setup', get_defined_vars());
    }
}
