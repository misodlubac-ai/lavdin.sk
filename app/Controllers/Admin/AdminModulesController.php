<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Tenant admin decoupled product modules management controller.
 *
 * Configures activation state for decoupled tenant components (online booking,
 * catalog listing, custom website, POS terminal, e-commerce, courses, marketing).
 *
 * HTTP Endpoints:
 * - ANY /admin/modules
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 * - Enforces minimum tier requirements for website module and ensures at least one module remains active.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Module management functions (company_get_modules, company_set_modules)
 * - View::renderPage()
 */
class AdminModulesController
{
    /**
     * Renders modular product settings and handles activation/deactivation toggles.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        global $is_logged_in, $is_admin, $is_superadmin;
        if (!$is_logged_in || (!$is_admin && !$is_superadmin)) {
            header("Location: /login");
            exit;
        }

        $company_id = (int) ($_SESSION['company_id'] ?? 0);
        if ($company_id <= 0) {
            header("Location: /admin/");
            exit;
        }

        $success = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!empty($token) && !verify_csrf_token($token)) {
                $error = "Neplatný bezpečnostný token. Skúste to znova.";
            } else {
                $submitted_modules = $_POST['modules'] ?? $_POST['active_modules'] ?? [];
                if (!is_array($submitted_modules)) {
                    $submitted_modules = [];
                }

                $new_modules = [
                    'booking' => false,
                    'catalog_listing' => false,
                    'website' => false,
                    'pos' => false,
                    'ecommerce' => false,
                    'courses' => false,
                    'marketing' => false,
                ];

                foreach ($submitted_modules as $key => $val) {
                    if (is_numeric($key) && is_string($val)) {
                        $new_modules[$val] = true;
                    } elseif (is_string($key)) {
                        $new_modules[$key] = ($val == '1' || $val === 'on' || $val === true);
                    }
                }

                $company_row = Database::getInstance()->fetchRow("SELECT subdomain, name, billing_plan FROM companies WHERE id = ?", [$company_id]);
                $comp_plan = (string) ($company_row['billing_plan'] ?? 'free');
                if (function_exists('lavdin_active_simulated_tier') && $sim = lavdin_active_simulated_tier()) {
                    $comp_plan = $sim;
                }
                $has_subdomain_perm = function_exists('plan_has_feature')
                    ? (plan_has_feature($comp_plan, 'subdomain') || plan_has_feature($comp_plan, 'own_subdomain') || plan_has_feature($comp_plan, 'website'))
                    : ($comp_plan !== 'free');
                $has_website_perm = $has_subdomain_perm && (function_exists('company_is_premium') ? company_is_premium($company_id) : ($comp_plan !== 'free'));

                if ($new_modules['website'] && !$has_website_perm) {
                    $new_modules['website'] = false;
                    $error = "Webová stránka na vlastnej subdoméne vyžaduje zakúpený minimálne balík Starter.";
                }

                // Guard: Ensure at least one product is enabled so business remains accessible
                $fallback_applied = false;
                if (!$new_modules['booking'] && !$new_modules['catalog_listing'] && !$new_modules['website']) {
                    $new_modules['catalog_listing'] = true;
                    $fallback_applied = true;
                }

                if (function_exists('company_set_modules')) {
                    company_set_modules($company_id, $new_modules);
                }

                if ($fallback_applied) {
                    $success = "Nastavenia boli uložené. Aspoň jeden produkt musí zostať aktívny, preto bol ponechaný Profil v katalógu.";
                } elseif (empty($error)) {
                    $success = "Nastavenia produktov a modulov boli úspešne uložené.";
                }
            }
        }

        $company_row = Database::getInstance()->fetchRow("SELECT subdomain, name, billing_plan FROM companies WHERE id = ?", [$company_id]);
        $subdomain = (string) ($company_row['subdomain'] ?? '');
        $company_name = (string) ($company_row['name'] ?? '');
        $comp_plan = (string) ($company_row['billing_plan'] ?? 'free');
        if (function_exists('lavdin_active_simulated_tier') && $sim = lavdin_active_simulated_tier()) {
            $comp_plan = $sim;
        }
        $has_subdomain_perm = (function_exists('plan_has_feature')
            ? (plan_has_feature($comp_plan, 'subdomain') || plan_has_feature($comp_plan, 'own_subdomain') || plan_has_feature($comp_plan, 'website'))
            : ($comp_plan !== 'free')) && (function_exists('company_is_premium') ? company_is_premium($company_id) : ($comp_plan !== 'free'));

        $active_modules = function_exists('company_get_modules')
            ? company_get_modules($company_id, true)
            : company_default_modules();

        $csrf_token = generate_csrf_token();
        $page_title = 'Aplikácie a Produkty - Lavdin';
        $current_page = 'modules';

        View::renderPage('Admin/modules', get_defined_vars());
    }
}
