<?php

namespace App\Controllers\Employee;

use App\Models\Media;
use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Employee Personal Profile & Preferences Controller
 *
 * Provides staff members with an interface to view and manage their personal details,
 * profile photo, security settings (login confirmation), and performance aggregates.
 *
 * HTTP Routing Paths:
 * - GET /employee/profile
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session with role 'employee' and assigned 'company_id'
 * - Graceful fallback to mock employee details during superadmin simulation
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries employees, users, appointments, companies
 * - App\Models\Media: Resolves avatar image URLs
 * - App\Core\Classes\View: Renders 'Employee/profile'
 */
class EmployeeProfileController
{
    /**
     * Renders the employee profile view.
     *
     * Loads employee record, user security settings, computes initials and avatar URL,
     * aggregates lifetime booking metrics (today, upcoming, total), fetches company name,
     * and renders the profile management page.
     *
     * HTTP Method: GET
     * Upstream Route: /employee/profile
     * View Template: app/Views/Employee/profile.php
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'profile';

        // app/client/employee/profile.php — AJAX-Powered Employee Profile v2

        if (!isset($_SESSION['user_id']) || $role !== 'employee' || !isset($_SESSION['company_id'])) {
            header('Location: /login');
            exit;
        }

        $user_id = $_SESSION['user_id'];
        $emp_row = Database::getInstance()->fetchRow("SELECT * FROM employees WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);
        $user_row = Database::getInstance()->fetchRow("SELECT login_confirmation_enabled FROM users WHERE id = ?", [$user_id]);

        if (!$emp_row && !empty($_SESSION['simulated_role']) && $_SESSION['simulated_role'] === 'employee') {
            $emp_row = [
                'id' => 0,
                'firstname' => $_SESSION['name'] ?? 'Simulovaný',
                'lastname' => 'Zamestnanec',
                'email' => $_SESSION['username'] ?? 'admin@lavdin.sk',
                'phone' => '+421 000 000 000',
                'position' => 'Simulovaná Rola',
                'image' => ''
            ];
        }

        $employee_id = $emp_row['id'] ?? null;

        if ($employee_id === null) {
            $_SESSION['flash_error'] = "Zamestnanecký profil nenájdený.";
            header('Location: /employee');
            exit;
        }

        $f = $emp_row['firstname'] ?? '';
        $l = $emp_row['lastname'] ?? '';
        $e = $emp_row['email'] ?? '';
        $p = $emp_row['phone'] ?? '';
        $pos = $emp_row['position'] ?? 'Zamestnanec';
        $initials = mb_strtoupper(mb_substr($f, 0, 1) . mb_substr($l, 0, 1));
        if (empty(trim($initials))) {
            $initials = '?';
        }
        $avatar_path = Media::getUrl($emp_row['image'] ?? '');

        // Employee stats
        $emp_today = Database::getInstance()->fetchValue("SELECT COUNT(*) FROM appointments a JOIN orders o ON a.order_id = o.id WHERE a.employee_id = ? AND a.date = CURDATE() AND o.status NOT IN ('cancelled','blocked')", [$employee_id]) ?? 0;
        $emp_upcoming = Database::getInstance()->fetchValue("SELECT COUNT(*) FROM appointments a JOIN orders o ON a.order_id = o.id WHERE a.employee_id = ? AND a.date > CURDATE() AND o.status NOT IN ('cancelled','blocked')", [$employee_id]) ?? 0;
        $emp_total = Database::getInstance()->fetchValue("SELECT COUNT(*) FROM appointments a JOIN orders o ON a.order_id = o.id WHERE a.employee_id = ? AND o.status NOT IN ('cancelled','blocked')", [$employee_id]) ?? 0;

        // Company name
        $company_name = Database::getInstance()->fetchValue("SELECT name FROM companies WHERE id = ?", [$company_id]) ?? '';

        $has_dashboard_layout = true;
        View::renderPage('Employee/profile', get_defined_vars());
    }
}
