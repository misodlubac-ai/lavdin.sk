<?php

/**
 * Lavdin Platform - Reservation Management Service
 *
 * @package   App\Services\Reservation
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Admin\ReservationController (admin panel listing, filtering, CSV/Excel export, statistics)
 *   - App\Controllers\Booking\BookingController (customer-facing cancellation workflows)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB wrapper for parameterized queries, joins, and transaction management
 *   - App\Models\Booking: Global service container retrieval to notify waitlisted customers upon cancellation
 * - Database Tables:
 *   - orders: Reservation header records, customer contact info, status ('pending', 'confirmed', 'cancelled', 'paid')
 *   - appointments: Scheduled appointment slot data (date, start_time, employee_id)
 *   - services: Service names, baseline prices, cancellation window policies
 *   - companies: Company-level cancellation policy fallback
 *   - waitlists: Client waitlist records for requested dates and preferred times
 */

namespace App\Services\Reservation;

use App\Core\Classes\Database;

/**
 * ReservationService
 *
 * Manages administrative reservation workflows, waitlist processing, data exports,
 * status aggregation, and policy-enforced customer cancellations.
 */
class ReservationService
{
    /**
     * Database service instance.
     *
     * @var Database
     */
    private Database $db;

    /**
     * ReservationService constructor.
     *
     * @param Database $db Injected database handle
     */
    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Retrieves filtered list of reservations for administrative table views.
     *
     * Supports filtering by status, customer search text (name, email, phone), and date ranges.
     * Prioritizes pending reservations and sorts chronologically.
     *
     * @param int                  $companyId Tenant company ID
     * @param array<string, mixed> $filters   Filter parameters (status, search, date_from, date_to)
     * @return array<int, array<string, mixed>> List of matching reservation records capped at 100
     */
    public function getAdminReservations(int $companyId, array $filters = []): array
    {
        $where_clause = "o.company_id = ?";
        $params = [$companyId];

        $status = $filters['status'] ?? '';
        $search = $filters['search'] ?? '';
        $dateFrom = $filters['date_from'] ?? '';
        $dateTo = $filters['date_to'] ?? '';

        // Filter by allowed reservation status
        if (in_array($status, ['pending', 'confirmed', 'cancelled', 'paid', 'waitlist']) && $status !== 'waitlist') {
            $where_clause .= " AND o.status = ?";
            $params[] = $status;
        }

        // Search across customer name, email, or telephone
        if (!empty($search)) {
            $where_clause .= " AND (o.first_name LIKE ? OR o.last_name LIKE ? OR o.email LIKE ? OR o.phone LIKE ?)";
            $search_val = "%$search%";
            $params[] = $search_val;
            $params[] = $search_val;
            $params[] = $search_val;
            $params[] = $search_val;
        }

        // Apply starting date boundary
        if (!empty($dateFrom)) {
            $where_clause .= " AND COALESCE(a.date, DATE(o.created_at)) >= ?";
            $params[] = $dateFrom;
        }

        // Apply ending date boundary
        if (!empty($dateTo)) {
            $where_clause .= " AND COALESCE(a.date, DATE(o.created_at)) <= ?";
            $params[] = $dateTo;
        }

        $sql = "
            SELECT o.*, CONCAT(o.first_name, ' ', o.last_name) as full_name, s.name as service_name, s.price as total_price, a.date, a.start_time, a.id as appointment_id 
            FROM orders o 
            LEFT JOIN services s ON o.service_id = s.id 
            LEFT JOIN appointments a ON o.id = a.order_id 
            WHERE $where_clause 
            ORDER BY CASE WHEN o.status = 'pending' THEN 0 ELSE 1 END ASC, COALESCE(a.date, DATE(o.created_at)) DESC, a.start_time DESC 
            LIMIT 100
        ";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Retrieves flattened reservation data for CSV/Excel administrative export.
     *
     * @param int                  $companyId Tenant company ID
     * @param array<string, mixed> $filters   Filter parameters (status, search, date_from, date_to)
     * @return array<int, array<string, mixed>> List of exportable reservation rows
     */
    public function getAdminExportData(int $companyId, array $filters = []): array
    {
        $where_clause = "o.company_id = ?";
        $params = [$companyId];

        $status = $filters['status'] ?? '';
        $search = $filters['search'] ?? '';
        $dateFrom = $filters['date_from'] ?? '';
        $dateTo = $filters['date_to'] ?? '';

        if (in_array($status, ['pending', 'confirmed', 'cancelled', 'paid']) && $status !== 'waitlist') {
            $where_clause .= " AND o.status = ?";
            $params[] = $status;
        }

        if (!empty($search)) {
            $where_clause .= " AND (o.first_name LIKE ? OR o.last_name LIKE ? OR o.email LIKE ? OR o.phone LIKE ?)";
            $search_val = "%$search%";
            $params[] = $search_val;
            $params[] = $search_val;
            $params[] = $search_val;
            $params[] = $search_val;
        }

        if (!empty($dateFrom)) {
            $where_clause .= " AND COALESCE(a.date, DATE(o.created_at)) >= ?";
            $params[] = $dateFrom;
        }

        if (!empty($dateTo)) {
            $where_clause .= " AND COALESCE(a.date, DATE(o.created_at)) <= ?";
            $params[] = $dateTo;
        }

        $sql = "
            SELECT o.first_name, o.last_name, o.email, o.phone, s.name as service, a.date, a.start_time, o.status, s.price
            FROM orders o 
            JOIN services s ON o.service_id = s.id 
            LEFT JOIN appointments a ON o.id = a.order_id 
            WHERE $where_clause 
            ORDER BY CASE WHEN o.status = 'pending' THEN 0 ELSE 1 END ASC, COALESCE(a.date, DATE(o.created_at)) DESC, a.start_time DESC
        ";

        return $this->db->fetchAll(sql: $sql, params: $params);
    }

    /**
     * Retrieves waitlist entries for a company ordered by creation date descending.
     *
     * @param int $companyId Tenant company ID
     * @return array<int, array<string, mixed>> List of waitlist entries with service names and prices
     */
    public function getWaitlistReservations(int $companyId): array
    {
        return $this->db->fetchAll(sql: "
            SELECT w.*, w.client_name as full_name, w.client_email as email, w.client_phone as phone, s.name as service_name, s.price as total_price, w.date, w.time_preference as start_time 
            FROM waitlists w 
            LEFT JOIN services s ON w.service_id = s.id 
            WHERE w.company_id = ?
            ORDER BY w.created_at DESC
        ", params: [$companyId]);
    }

    /**
     * Retrieves flattened waitlist rows formatted for CSV/Excel export.
     *
     * @param int $companyId Tenant company ID
     * @return array<int, array<string, mixed>> List of exportable waitlist records
     */
    public function getWaitlistExportData(int $companyId): array
    {
        return $this->db->fetchAll("
            SELECT w.client_name, '' as last_name, w.client_email, w.client_phone, s.name as service, w.date, w.time_preference, w.status, s.price
            FROM waitlists w 
            JOIN services s ON w.service_id = s.id 
            WHERE w.company_id = ?
            ORDER BY w.created_at DESC
        ", [$companyId]);
    }

    /**
     * Aggregates reservation counts grouped by status along with total waitlist entries.
     *
     * @param int                $companyId       Tenant company ID
     * @param array<int, string> $allowedStatuses Array of statuses to initialize in result counter
     * @return array<string, int> Associative map of status string to order count, plus 'waitlist' count
     */
    public function getReservationStats(int $companyId, array $allowedStatuses): array
    {
        $statsRows = $this->db->fetchAll(sql: "
            SELECT o.status, COUNT(*) as cnt
            FROM orders o
            LEFT JOIN appointments a ON o.id = a.order_id
            WHERE o.company_id = ?
            GROUP BY o.status
        ", params: [$companyId]);

        $stats = array_fill_keys(keys: $allowedStatuses, value: 0);
        foreach ($statsRows as $sr) {
            if (isset($stats[$sr['status']])) {
                $stats[$sr['status']] = (int) $sr['cnt'];
            }
        }
        $stats['waitlist'] = (int) $this->db->fetchValue(sql: "SELECT COUNT(*) FROM waitlists WHERE company_id = ?", params: [$companyId]);

        return $stats;
    }

    /**
     * Cancels a customer reservation after verifying cancellation window policy.
     *
     * Executes inside a database transaction:
     * 1. Validates ownership via order ID and customer email.
     * 2. Checks cancellation notice window against service or company policy.
     * 3. Triggers waitlist notification for the liberated appointment slot.
     * 4. Updates order status to 'cancelled' (preserving order history).
     *
     * @param int    $orderId Target order ID
     * @param string $email   Customer email address for verification
     * @return bool True on successful cancellation
     * @throws \Exception If order not found, email mismatches, or cancellation window expired
     */
    public function cancelReservation(int $orderId, string $email): bool
    {
        $this->db->beginTransaction();
        try {
            // Check cancellation window
            $order = $this->db->fetchRow("SELECT o.company_id, o.service_id, a.date, a.start_time 
                                          FROM orders o 
                                          LEFT JOIN appointments a ON o.id = a.order_id 
                                          WHERE o.id = ? AND o.email = ?", [$orderId, $email]);
            if (!$order) {
                throw new \Exception('Nepodarilo sa nájsť rezerváciu.');
            }

            // Check policy
            $service = $this->db->fetchRow("SELECT cancellation_window_hours FROM services WHERE id = ?", [$order['service_id']]);
            $company = $this->db->fetchRow("SELECT cancellation_window_hours FROM companies WHERE id = ?", [$order['company_id']]);

            $windowHours = $service['cancellation_window_hours'] ?? $company['cancellation_window_hours'] ?? 24;

            if ($windowHours !== null && $order['date'] && $order['start_time']) {
                $appointmentTime = strtotime($order['date'] . ' ' . $order['start_time']);
                $hoursUntil = ($appointmentTime - time()) / 3600;

                if ($hoursUntil < $windowHours) {
                    throw new \Exception("Rezerváciu nie je možné zrušiť menej ako {$windowHours} hodín vopred.");
                }
            }

            // Notify waitlisted clients regarding the newly available slot
            $booking = $GLOBALS['app']->get(\App\Models\Booking::class);
            if (method_exists($booking, 'notifyWaitlist')) {
                $booking->notifyWaitlist($orderId);
            }

            // Phase 2: Soft-cancel - preserve order history
            $stmt = $this->db->query("UPDATE orders SET status = 'cancelled' WHERE id = ? AND email = ?", [$orderId, $email]);

            if ($stmt && $stmt->rowCount() > 0) {
                $this->db->commit();
                return true;
            } else {
                throw new \Exception('Nepodarilo sa nájsť rezerváciu.');
            }
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
