<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Tenant admin client CRM and customer profile directory controller.
 *
 * Aggregates client profiles from order history, calculates total booking counts,
 * detects VIP/regular/new client loyalty tier statuses, and loads internal client notes.
 *
 * HTTP Endpoints:
 * - GET /admin/clients
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - View::renderPage()
 */
class AdminClientsController
{
    /**
     * Renders customer directory with loyalty badges, booking history, and merchant notes.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);


        /** @var bool $is_admin */
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin) {
            header('Location: /login');
            exit;
        }

        $page_title = 'Moji klienti - Lavdin';
        $current_page = 'clients';
        $has_dashboard_layout = true;

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /logout');
            exit;
        }
        // Aggregate Clients from Reservations
        $all_reservations = Database::getInstance()->fetchAll("
            SELECT o.first_name, o.last_name, o.email, o.phone, o.created_at as order_created_at, a.date as appointment_date, a.start_time
            FROM orders o 
            JOIN appointments a ON o.id = a.order_id 
            WHERE o.company_id = ?
            ORDER BY a.date DESC, a.start_time DESC
            LIMIT 500
        ", [$company_id]);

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

        // Calculate Status
        foreach ($clients as &$c) {
            if ($c['total_bookings'] >= 3) {
                $c['status'] = ['VIP', 'warning', 'fa-star'];
            } elseif ($c['total_bookings'] == 2) {
                $c['status'] = ['Stály', 'success', 'fa-user-check'];
            } else {
                $c['status'] = ['Nový', 'primary', 'fa-user-plus'];
            }
        }
        unset($c);

        // Fetch client notes
        $notes_rows = Database::getInstance()->fetchAll("SELECT client_key, note FROM company_clients_notes WHERE company_id = ?", [$company_id]);
        $notes_map = array_column($notes_rows, 'note', 'client_key');

        foreach ($clients as $key => &$c) {
            $c['admin_note'] = $notes_map[$key] ?? '';
        }
        unset($c);

        View::renderPage('Admin/clients', get_defined_vars());
    }
}
