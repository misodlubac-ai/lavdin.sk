<?php

namespace App\Controllers\Employee;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Employee Shift & Appointment Calendar Controller
 *
 * Provides staff members with an interactive calendar interface detailing daily
 * appointments, customer bookings, service durations, and scheduling gaps.
 *
 * HTTP Routing Paths:
 * - GET /employee/calendar
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session with role 'employee' and assigned 'company_id'
 * - Verifies that the authenticated user possesses an assigned employee record
 * - Redirection to /login for unauthenticated users
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries appointments, orders, and services
 * - App\Core\Classes\JsLoader: Enqueues /assets/js/modules/pages/page_employee_calendar.js
 * - App\Core\Classes\View: Renders 'Employee/calendar'
 */
class EmployeeCalendarController
{
    /**
     * Renders the employee appointment calendar view for a target date.
     *
     * Validates date format from query parameters (defaults to today), calculates
     * previous and next day navigation dates, fetches non-cancelled appointments
     * for the staff member, enqueues calendar UI scripts, and renders the view.
     *
     * HTTP Method: GET
     * Upstream Route: /employee/calendar
     * View Template: app/Views/Employee/calendar.php
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);



        if (!isset($_SESSION['user_id']) || $role !== 'employee' || !isset($_SESSION['company_id'])) {
            header("Location: /login");
            exit;
        }

        $company_id = $_SESSION['company_id'];
        $user_id = $_SESSION['user_id'];
        $emp_row = Database::getInstance()->fetchRow("SELECT id, firstname, lastname FROM employees WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);

        if (!$emp_row && !empty($_SESSION['simulated_role']) && $_SESSION['simulated_role'] === 'employee') {
            // Provide a mock employee record for simulation
            $emp_row = ['id' => 0, 'firstname' => 'Demo', 'lastname' => 'Zamestnanec'];
        }

        if (!$emp_row) {
            $_SESSION['flash_error'] = "Nemáte priradený profil zamestnanca.";
            header('Location: /employee');
            exit;
        }
        $employee_id = $emp_row['id'];
        $employee_name = $emp_row['firstname'] . ' ' . $emp_row['lastname'];

        $page_title = 'Kalendár - Zamestnanec';
        $current_page = 'calendar';
        $has_dashboard_layout = true;

        $target_date = request()->get('date') ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $target_date)) {
            $target_date = date('Y-m-d');
        }

        $today_sk = date('d.m.Y', strtotime($target_date));
        $days_sk = ['Monday' => 'Pondelok', 'Tuesday' => 'Utorok', 'Wednesday' => 'Streda', 'Thursday' => 'Štvrtok', 'Friday' => 'Piatok', 'Saturday' => 'Sobota', 'Sunday' => 'Nedeľa'];
        $day_name = $days_sk[date('l', strtotime($target_date))];

        $prev_date = date('Y-m-d', strtotime($target_date . ' -1 day'));
        $next_date = date('Y-m-d', strtotime($target_date . ' +1 day'));

        // Fetch reservations for the day
        $sql = "SELECT a.*, o.first_name, o.last_name, o.phone, o.email, o.status, s.name as service_name, s.duration, s.price
                FROM appointments a
                JOIN orders o ON a.order_id = o.id
                JOIN services s ON o.service_id = s.id
                WHERE a.employee_id = ? AND a.date = ? AND o.status NOT IN ('cancelled', 'blocked')
                ORDER BY a.start_time";

        $reservations = Database::getInstance()->fetchAll($sql, [$employee_id, $target_date]);
        JsLoader::addScript('/assets/js/modules/pages/page_employee_calendar.js');
        View::renderPage('Employee/calendar', get_defined_vars());

    }
}
