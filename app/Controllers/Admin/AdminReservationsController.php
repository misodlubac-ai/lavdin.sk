<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;
use App\Services\Reservation\ReservationService;

use function in_array;

/**
 * Tenant admin reservations, appointments, and waitlist management controller.
 *
 * Provides filtered appointment listings (status, date range, client search),
 * waitlist review, CSV export streams, and reservation status counters.
 *
 * HTTP Endpoints:
 * - GET /admin/reservations
 * - GET /admin/reservations?export=csv
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - ReservationService
 * - JsLoader & View::renderPage()
 */
class AdminReservationsController
{
    /**
     * Renders appointment reservations list or streams filtered CSV export.
     *
     * @return void
     */
    public function index(): void
    {
        extract(array: $GLOBALS, flags: EXTR_SKIP);

        /** @var bool $is_admin */
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin) {
            header(header: 'Location: /login');
            exit;
        }

        $page_title = 'Rezervácie - Lavdin';
        $current_page = 'reservations';
        $has_dashboard_layout = true;

        // Initialization
        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header(header: 'Location: /login');
            exit;
        }

        $active_filter = request()->get(key: 'status') ?? '';
        $allowed_statuses = ['pending', 'confirmed', 'cancelled', 'paid', 'waitlist'];

        $search = request()->get(key: 'search') ?? '';
        $date_from = request()->get(key: 'date_from') ?? '';
        $date_to = request()->get(key: 'date_to') ?? '';

        // UPDATE 2 [BKG-027]: keep the user's meaning; an inverted range is invalid and must not be silently swapped.
        if (!empty($date_from) && !empty($date_to) && $date_from > $date_to) {
            $error_msg = 'Dátum od musí byť menší alebo rovný ako Dátum do.';
            $date_from = '';
            $date_to = '';
        }

        $filters = [
            'status' => $active_filter,
            'search' => $search,
            'date_from' => $date_from,
            'date_to' => $date_to
        ];

        $reservationService = new ReservationService(db: Database::getInstance());

        // Handle CSV Export
        if (request()->has(key: 'export') && request()->get(key: 'export') === 'csv') {
            $export_data = ($active_filter === 'waitlist') ?
            $reservationService->getWaitlistExportData(companyId: $company_id) :
            $reservationService->getAdminExportData(companyId: $company_id, filters: $filters);

            ob_clean();
            header(header: 'Content-Type: application/csv; charset=utf-8');
            header(header: 'Content-Disposition: attachment; filename="reservations_export_' . date(format: 'Y-m-d') . '.csv"');
            $output = fopen(filename: 'php://output', mode: 'w');
            fputcsv(stream: $output, fields: ['Meno', 'Priezvisko', 'Email', 'Telefon', 'Slubza', 'Datum', 'Cas', 'Stav', 'Cena']);
            foreach ($export_data as $row) {
                fputcsv(stream: $output, fields: $row);
            }
            fclose(stream: $output);
            exit;
        }

        if ($active_filter === 'waitlist') {
            $reservations = $reservationService->getWaitlistReservations(companyId: $company_id);
        } else {
            $reservations = $reservationService->getAdminReservations(companyId: $company_id, filters: $filters);
        }

        $stats = $reservationService->getReservationStats(companyId: $company_id, allowedStatuses: $allowed_statuses);
        $auto_confirm = get_option(option_name: "company_{$company_id}_auto_confirm", default: '1');

        JsLoader::addScript('/assets/js/modules/pages/page_admin_reservations.js');
        View::renderPage(template: 'Admin/reservations', data: get_defined_vars());
    }
}
