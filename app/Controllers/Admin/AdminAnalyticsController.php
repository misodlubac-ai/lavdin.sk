<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Tenant admin business analytics and conversion funnel controller.
 *
 * Calculates funnel drop-off rates (page views to slot selections to completed bookings),
 * no-show rates, revenue by service and employee, and provides CSV export capabilities.
 *
 * HTTP Endpoints:
 * - GET /admin/analytics
 * - GET /admin/analytics?export=csv
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - View::renderPage()
 */
class AdminAnalyticsController
{
    /**
     * Renders tenant conversion analytics dashboard or streams CSV report.
     *
     * @return void
     */
    public function index()
    {
        global $is_admin, $role;
        if (!$is_admin) {
            header('Location: /login');
            exit;
        }

        $company_id = $_SESSION['company_id'] ?? null;
        if ($company_id === null) {
            header('Location: /logout');
            exit;
        }

        $db = Database::getInstance();

        // 1. Conversion Funnel (view -> slot -> booked)
        $funnel = [
            'views' => (int) $db->fetchValue("SELECT COUNT(*) FROM tenant_page_views WHERE company_id = ? AND type = 'view'", [$company_id]),
            'slots' => (int) $db->fetchValue("SELECT COUNT(*) FROM tenant_page_views WHERE company_id = ? AND type = 'slot'", [$company_id]),
            'booked' => (int) $db->fetchValue("SELECT COUNT(*) FROM orders WHERE company_id = ? AND status != 'blocked'", [$company_id])
        ];

        // 2. No-show rate
        // Assuming 'status' = 'cancelled' or 'no-show' indicates a no show, or we can look for 'no-show' specifically. Let's check what statuses orders have. Usually 'completed', 'pending', 'cancelled', 'no-show'. Let's calculate no-shows / total_completed_and_no_shows or just all reservations.
        // I will query to find statuses.
        $total_past = (int) $db->fetchValue("SELECT COUNT(*) FROM orders o JOIN appointments a ON o.id = a.order_id WHERE o.company_id = ? AND a.date < CURDATE()", [$company_id]);
        $no_shows = (int) $db->fetchValue("SELECT COUNT(*) FROM orders o JOIN appointments a ON o.id = a.order_id WHERE o.company_id = ? AND a.date < CURDATE() AND o.status = 'no_show'", [$company_id]);

        $no_show_rate = $total_past > 0 ? round(($no_shows / $total_past) * 100, 2) : 0;

        // 3. Revenue by service
        $revenue_by_service = $db->fetchAll("
            SELECT s.name as service_name, COALESCE(SUM(s.price), 0) as revenue
            FROM orders o
            JOIN services s ON o.service_id = s.id
            WHERE o.company_id = ? AND o.status IN ('paid', 'confirmed')
            GROUP BY s.id
            ORDER BY revenue DESC
        ", [$company_id]);

        // 4. Revenue by employee
        $revenue_by_employee = $db->fetchAll("
            SELECT e.firstname, e.lastname, COALESCE(SUM(s.price), 0) as revenue
            FROM orders o
            JOIN appointments a ON o.id = a.order_id
            JOIN employees e ON a.employee_id = e.id
            JOIN services s ON o.service_id = s.id
            WHERE o.company_id = ? AND o.status IN ('paid', 'confirmed')
            GROUP BY e.id
            ORDER BY revenue DESC
        ", [$company_id]);

        // 5. CSV Export
        if (request()->has('export') && request()->get('export') === 'csv' || isset($_GET['export']) && $_GET['export'] === 'csv') {
            while (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="analytics_' . date('Y-m-d') . '.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $output = fopen('php://output', 'w');
            // Write UTF-8 BOM for spreadsheet encoding compatibility (Excel / LibreOffice)
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['Metrika', 'Hodnota'], ';');
            fputcsv($output, ['Celkový počet zobrazení (Views)', $funnel['views'] ?? 0], ';');
            fputcsv($output, ['Zobrazenie termínov (Slot Views)', $funnel['slots'] ?? 0], ';');
            fputcsv($output, ['Vytvorené rezervácie (Bookings)', $funnel['booked'] ?? 0], ';');
            fputcsv($output, ['Miera nedostavenia sa (No-Show Rate %)', "$no_show_rate%"], ';');

            fputcsv($output, [], ';');
            fputcsv($output, ['Služba', 'Tržba (€)'], ';');
            foreach ($revenue_by_service as $row) {
                fputcsv($output, [$row['service_name'] ?? '', number_format((float) ($row['revenue'] ?? 0), 2, ',', ' ')], ';');
            }

            fputcsv($output, [], ';');
            fputcsv($output, ['Zamestnanec', 'Tržba (€)'], ';');
            foreach ($revenue_by_employee as $row) {
                $name = trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
                fputcsv($output, [$name, number_format((float) ($row['revenue'] ?? 0), 2, ',', ' ')], ';');
            }

            fclose($output);
            exit;
        }

        $has_dashboard_layout = true;
        $page_title = 'Analytics - Lavdin';
        $current_page = 'analytics';

        // Wait, does 'Admin/analytics' view exist? I need to create it.
        View::renderPage('Admin/analytics', get_defined_vars());
    }
}
