<?php

namespace App\Controllers\Employee;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Employee Assigned Client Directory Controller
 *
 * Manages the employee's customer relationship view, aggregating clients serviced
 * by this staff member, computing booking frequencies, loyalty statuses (VIP, Stály, Nový),
 * and displaying private employee notes for each client.
 *
 * HTTP Routing Paths:
 * - GET /employee/clients
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session with role 'employee' and assigned 'company_id'
 * - Scoped strictly to the employee's company and appointment assignments
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries orders, appointments, and company_clients_notes
 * - App\Core\Classes\View: Renders 'Employee/clients'
 */
class EmployeeClientsController
{
    /**
     * Renders the employee clients list view.
     *
     * Aggregates client records from appointment history, deduplicates by email/phone/name,
     * calculates total bookings and last visit timestamp, joins client notes,
     * computes tier badge metadata (VIP >= 3, Stály == 2, Nový == 1), and renders the page.
     *
     * HTTP Method: GET
     * Upstream Route: /employee/clients
     * View Template: app/Views/Employee/clients.php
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

        $page_title = 'Moji klienti - Lavdin';
        $current_page = 'clients';
        $has_dashboard_layout = true;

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

        // Aggregate Clients from Reservations (Only this employee's reservations)
        $all_reservations = Database::getInstance()->fetchAll("
            SELECT o.first_name, o.last_name, o.email, o.phone, o.created_at as order_created_at, a.date as appointment_date, a.start_time
            FROM orders o 
            JOIN appointments a ON o.id = a.order_id 
            WHERE o.company_id = ? AND a.employee_id = ?
            ORDER BY a.date DESC, a.start_time DESC
        ", [$company_id, $employee_id]);

        $clients = [];

        foreach ($all_reservations as $r) {
            $r['customer_name'] = trim($r['first_name'] . ' ' . $r['last_name']);
            $r['customer_email'] = $r['email'];
            $r['customer_phone'] = $r['phone'];
            // For last_booking calculation
            $booking_date = $r['appointment_date'] . ' ' . $r['start_time'];

            $key = !empty($r['customer_email']) ? strtolower(trim($r['customer_email'])) : (!empty($r['customer_phone']) ? preg_replace('/\s+/', '', $r['customer_phone']) :
                strtolower(trim($r['customer_name'])));

            if (empty($key)) {
                continue;
            }

            if (!isset($clients[$key])) {
                $clients[$key] = [
                    'name' => $r['customer_name'],
                    'email' => $r['customer_email'],
                    'phone' => $r['customer_phone'],
                    'total_bookings' => 0,
                    'last_booking' => $booking_date,
                    'reservations' => []
                ];
            }

            $clients[$key]['total_bookings']++;
            $clients[$key]['reservations'][] = $r;

            if (strtotime($booking_date) > strtotime($clients[$key]['last_booking'])) {
                $clients[$key]['last_booking'] = $booking_date;
            }
        }

        // Sort by last booking
        usort($clients, fn ($a, $b) => strtotime($b['last_booking']) - strtotime($a['last_booking']));

        // Fetch notes
        $client_notes_raw = Database::getInstance()->fetchAll("SELECT client_key, note FROM company_clients_notes WHERE company_id = ?", [$company_id]);
        $client_notes = [];
        foreach ($client_notes_raw as $n) {
            $client_notes[$n['client_key']] = $n['note'];
        }

        // Calculate Status
        foreach ($clients as $key => &$c) {
            $c['note'] = $client_notes[$key] ?? '';
            if ($c['total_bookings'] >= 3) {
                $c['status'] = ['VIP', 'warning', 'fa-star'];
            } elseif ($c['total_bookings'] == 2) {
                $c['status'] = ['Stály', 'success', 'fa-user-check'];
            } else {
                $c['status'] = ['Nový', 'primary', 'fa-user-plus'];
            }
        }
        unset($c);
        View::renderPage('Employee/clients', get_defined_vars());
    }
}
