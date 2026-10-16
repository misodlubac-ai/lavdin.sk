<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

use function defined;
use function in_array;

/**
 * Tenant admin custom company roles and permission assignments controller.
 *
 * Configures custom tenant staff roles and RBAC permission toggles
 * (products, employees, billing, analytics, reservations, settings, etc.).
 *
 * HTTP Endpoints:
 * - GET /admin/roles
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' role.
 * - Requires 'manage_settings' permission.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - JsLoader & View::renderPage()
 */
class AdminRolesController
{
    /**
     * Renders tenant staff role definition matrix and permission assignments.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        if (!defined('IN_LAVDIN')) {
            exit;
        }

        // Only admin/vendor of the company can access this page
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['company_admin'])) {
            header("Location: /admin/dashboard");
            exit;
        }

        $company_id = (int) ($_SESSION['company_id'] ?? 0);
        if ($company_id <= 0) {
            header("Location: /login");
            exit;
        }

        if (!has_permission((int)($_SESSION['user_id'] ?? 0), 'manage_settings')) {
            header('Location: /admin');
            exit;
        }

        $current_page = 'roles';

        $db = Database::getInstance();
        $roles = $db->fetchAll("SELECT * FROM company_roles WHERE company_id = ? ORDER BY id DESC", [$company_id]);

        foreach ($roles as &$r) {
            $r['permissions'] = json_decode($r['permissions'] ?? '[]', true) ?: [];
        }

        $available_permissions = [
            'manage_products' => 'Správa produktov',
            'manage_employees' => 'Správa zamestnancov',
            'manage_billing' => 'Správa fakturácie',
            'view_analytics' => 'Zobraziť analytiku',
            'manage_reservations' => 'Správa rezervácií',
            'manage_settings' => 'Nastavenia profilu',
            'manage_clients' => 'Správa zákazníkov',
            'manage_services' => 'Správa služieb',
            'view_clients' => 'Zobraziť zákazníkov',
            'view_marketing' => 'Zobraziť marketing',
            'manage_courses' => 'Správa kurzov',
            'custom_branding' => 'Vlastný branding',
            'email_reminders' => 'Pripomienky emailom',
            'email_feedback' => 'Emailová spätná väzba',
            'employee_calendar' => 'Kalendár zamestnanca',
            'group_events' => 'Skupinové udalosti',
            'priority_support' => 'Prioritná podpora',
            'subdomain' => 'Vlastná subdoména (od balíka Starter)',
            'own_subdomain' => 'Vlastná subdoména',
            'own_web' => 'Vlastný web',
            'own_domain' => 'Vlastná doména'
        ];

        JsLoader::addScript('/assets/js/modules/pages/page_admin_roles.js');
        View::renderPage('Admin/roles', get_defined_vars());
    }
}
