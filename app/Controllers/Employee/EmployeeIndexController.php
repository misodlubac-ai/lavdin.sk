<?php

namespace App\Controllers\Employee;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Employee Portal Dashboard Controller
 *
 * Serves as the primary operational landing view for staff employees, presenting
 * daily appointment schedules, performance metrics, team synchronization feeds,
 * and time-contextual greetings.
 *
 * HTTP Routing Paths:
 * - GET /employee       Primary employee dashboard
 * - GET /employee/index Alias redirected to /employee
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session with role 'employee' and assigned 'company_id'
 * - Gracefully falls back to mock employee data when simulated by superadmin
 * - Unauthenticated requests are redirected to /login
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries appointments, orders, services, employees, users
 * - App\Core\Classes\View: Renders 'Employee/index' with dashboard layout envelope
 */
class EmployeeIndexController
{
    /**
     * Renders the employee home dashboard view.
     *
     * Resolves employee ID from session, gathers today's reservations, computes
     * upcoming and weekly appointment statistics, fetches active team colleagues,
     * builds time-aware greeting, and dispatches the view template.
     *
     * HTTP Method: GET
     * Upstream Route: /employee
     * View Template: app/Views/Employee/index.php
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);



        if (!isset($_SESSION['user_id']) || $role !== 'employee' || !isset($_SESSION['company_id'])) {
            header('Location: /login');
            exit;
        }


        $company_id = $_SESSION['company_id'] ?? null;
        $user_id = $_SESSION['user_id'] ?? null;

        // Find the employee ID linked to this user
        $emp_row = Database::getInstance()->fetchRow("SELECT id, admin_notes, firstname, lastname FROM employees WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);

        if (!$emp_row && !empty($_SESSION['simulated_role']) && $_SESSION['simulated_role'] === 'employee') {
            // Provide a mock employee record for simulation so the dashboard doesn't crash
            $emp_row = [
                'id' => 0,
                'admin_notes' => 'Simulation Mode',
                'firstname' => $_SESSION['name'] ?? 'Simulovaný',
                'lastname' => 'Zamestnanec'
            ];
        }

        $employee_id = $emp_row['id'] ?? null;
        $admin_notes = $emp_row['admin_notes'] ?? null;

        $today = date('Y-m-d');
        $today_sk = date('d.m.Y');
        $today_day = date('l');
        $days_sk = ['Monday' => 'Pondelok', 'Tuesday' => 'Utorok', 'Wednesday' => 'Streda', 'Thursday' => 'Štvrtok', 'Friday' => 'Piatok', 'Saturday' => 'Sobota', 'Sunday' => 'Nedeľa'];
        $today_day_sk = $days_sk[$today_day] ?? $today_day;

        $today_reservations = [];

        if ($employee_id) {
            $sql = "SELECT a.*, o.first_name, o.last_name, o.phone, o.email, o.status, s.name as service_name, s.duration, s.price
                    FROM appointments a
                    JOIN orders o ON a.order_id = o.id
                    JOIN services s ON o.service_id = s.id
                    WHERE a.employee_id = ? AND a.date = ? AND o.status != 'cancelled'
                    ORDER BY a.start_time";
            $today_reservations = Database::getInstance()->fetchAll($sql, [$employee_id, $today]);
        }

        // Stats
        $stats = [
            'today' => count($today_reservations),
            'upcoming' => 0,
            'week' => 0,
            'total' => 0,
            'clients' => 0,
        ];
        if ($employee_id) {
            $stats['upcoming'] = Database::getInstance()->fetchValue("SELECT COUNT(*) FROM appointments a JOIN orders o ON a.order_id = o.id WHERE a.employee_id = ? AND a.date > CURDATE() AND o.status NOT IN ('cancelled','blocked')", [$employee_id]) ?? 0;
            $stats['week'] = Database::getInstance()->fetchValue("SELECT COUNT(*) FROM appointments a JOIN orders o ON a.order_id = o.id WHERE a.employee_id = ? AND YEARWEEK(a.date, 1) = YEARWEEK(CURDATE(), 1) AND o.status NOT IN ('cancelled','blocked')", [$employee_id]) ?? 0;
            $stats['total'] = Database::getInstance()->fetchValue("SELECT COUNT(*) FROM appointments a JOIN orders o ON a.order_id = o.id WHERE a.employee_id = ? AND o.status NOT IN ('cancelled','blocked')", [$employee_id]) ?? 0;
            $stats['clients'] = Database::getInstance()->fetchValue("SELECT COUNT(DISTINCT o.email) FROM appointments a JOIN orders o ON a.order_id = o.id WHERE a.employee_id = ? AND o.email != '' AND o.status NOT IN ('cancelled','blocked')", [$employee_id]) ?? 0;
        }

        // Colleagues and Team Sync
        $colleagues = [];
        $team_stats = ['today_total' => $stats['today']]; // Default to own stats
        if ($company_id && $employee_id) {
            $coll_sql = "
                SELECT e.id, e.firstname, e.lastname, u.id as user_id, u.username, u.user_profile as avatar, u.last_active,
                       (SELECT COUNT(DISTINCT a2.id) FROM appointments a2 JOIN orders o2 ON a2.order_id = o2.id WHERE a2.employee_id = e.id AND a2.date = CURDATE() AND o2.status NOT IN ('cancelled','blocked')) as today_res
                FROM employees e
                JOIN users u ON e.user_id = u.id
                WHERE e.company_id = ? AND e.id != ?
                ORDER BY u.last_active DESC
            ";
            $colleagues = Database::getInstance()->fetchAll($coll_sql, [$company_id, $employee_id]);

            $team_stats['today_total'] = Database::getInstance()->fetchValue("SELECT COUNT(DISTINCT a.id) FROM appointments a JOIN orders o ON a.order_id = o.id WHERE o.company_id = ? AND a.date = CURDATE() AND o.status NOT IN ('cancelled','blocked')", [$company_id]) ?? 0;
        }

        // Time-aware greeting
        $hour = (int) date('G');
        if ($hour >= 5 && $hour < 12) {
            $greeting = 'Dobré ráno';
            $greeting_emoji = '';
        } elseif ($hour >= 12 && $hour < 18) {
            $greeting = 'Dobrý deň';
            $greeting_emoji = '☀️';
        } else {
            $greeting = 'Dobrý večer';
            $greeting_emoji = '';
        }

        $employee_name = $emp_row['firstname'] ?? ($_SESSION['username'] ?? 'Zamestnanec');
        $page_title = 'Môj deň — Zamestnanec';
        $current_page = 'index';
        $has_dashboard_layout = true;
        View::renderPage('Employee/index', get_defined_vars());

    }
}
