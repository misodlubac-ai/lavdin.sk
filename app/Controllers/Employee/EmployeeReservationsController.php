<?php

namespace App\Controllers\Employee;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Employee Bookings Management Controller
 *
 * Provides staff members with a searchable, filterable overview of their customer
 * reservations, appointment history, service selections, and scheduling statuses.
 *
 * HTTP Routing Paths:
 * - GET /employee/reservations
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session with role 'employee' and assigned 'company_id'
 * - Parameterized SQL statements prevent injection vulnerabilities on filter criteria
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries orders, services, and appointments
 * - App\Core\Classes\View: Renders 'Employee/reservations'
 */
class EmployeeReservationsController
{
    /**
     * Renders the employee reservations listing view.
     *
     * Processes query filters for reservation status (pending, confirmed, cancelled, paid),
     * fulltext customer search (first name, last name, email), and date ranges.
     * Gathers status count aggregations and renders the reservations table.
     *
     * HTTP Method: GET
     * Upstream Route: /employee/reservations
     * View Template: app/Views/Employee/reservations.php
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
        $emp_row = Database::getInstance()->fetchRow("SELECT id FROM employees WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);

        if (!$emp_row && !empty($_SESSION['simulated_role']) && $_SESSION['simulated_role'] === 'employee') {
            // Provide a mock employee record for simulation
            $emp_row = ['id' => 0];
        }

        if (!$emp_row) {
            $_SESSION['flash_error'] = "Nemáte priradený profil zamestnanca.";
            header('Location: /employee');
            exit;
        }
        $employee_id = $emp_row['id'];

        $page_title = 'Moje Rezervácie - Zamestnanec';
        $current_page = 'reservations';
        $has_dashboard_layout = true;

        // Initialization
        $where_clause = "o.company_id = ? AND a.employee_id = ?";
        $params = [$company_id, $employee_id];
        $types = "ii";

        $active_filter = request()->get('status') ?? '';
        $allowed_statuses = ['pending', 'confirmed', 'cancelled', 'paid'];
        if (in_array($active_filter, $allowed_statuses)) {
            $where_clause .= " AND o.status = ?";
            $params[] = $active_filter;
            $types .= "s";
        }

        // Search and Date Range Filter
        $search = request()->get('search') ?? '';
        $date_from = request()->get('date_from') ?? '';
        $date_to = request()->get('date_to') ?? '';

        if (!empty($search)) {
            $where_clause .= " AND (o.first_name LIKE ? OR o.last_name LIKE ? OR o.email LIKE ?)";
            $types .= "sss";
            $search_val = "%$search%";
            $params[] = $search_val;
            $params[] = $search_val;
            $params[] = $search_val;
        }

        if (!empty($date_from)) {
            $where_clause .= " AND COALESCE(a.date, DATE(o.created_at)) >= ?";
            $types .= "s";
            $params[] = $date_from;
        }

        if (!empty($date_to)) {
            $where_clause .= " AND COALESCE(a.date, DATE(o.created_at)) <= ?";
            $types .= "s";
            $params[] = $date_to;
        }

        $reservations = Database::getInstance()->fetchAll("
            SELECT o.*, CONCAT(o.first_name, ' ', o.last_name) as full_name, s.name as service_name, a.date, a.start_time, a.id as appointment_id 
            FROM orders o 
            JOIN services s ON o.service_id = s.id 
            LEFT JOIN appointments a ON o.id = a.order_id 
            WHERE $where_clause 
            ORDER BY CASE WHEN o.status = 'pending' THEN 0 ELSE 1 END ASC, COALESCE(a.date, DATE(o.created_at)) DESC, a.start_time DESC 
            LIMIT 100
        ", $params);

        // Stats counts
        $stats_rows = Database::getInstance()->fetchAll("
            SELECT o.status, COUNT(*) as cnt
            FROM orders o
            LEFT JOIN appointments a ON o.id = a.order_id
            WHERE o.company_id = ? AND a.employee_id = ?
            GROUP BY o.status
        ", [$company_id, $employee_id]);

        $stats = array_fill_keys($allowed_statuses, 0);
        foreach ($stats_rows as $sr) {
            if (isset($stats[$sr['status']])) {
                $stats[$sr['status']] = (int) $sr['cnt'];
            }
        }
        View::renderPage('Employee/reservations', get_defined_vars());

    }
}
