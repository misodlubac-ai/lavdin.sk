<?php

declare(strict_types=1);

/**
 * File: app/Models/BookingQueryTrait.php
 * Role: Domain Trait - Complex Reservation SQL Query Builders and Rebooking Intelligence
 *
 * Description:
 * Encapsulates read-only data access and analytical SQL query operations for appointments.
 * Implements Quick Book / Fast Rebook heuristics (identifying the user's most frequently/recently
 * booked service and staff member), reservation filtration by calendar date and user, pending appointment
 * counters for admin notifications, and iCal ICS metadata extraction.
 *
 * Upstream Callers:
 *   - App\Models\Booking (composes this query trait)
 *   - App\Controllers\User\UserReservationsController (customer booking history views)
 *   - App\Controllers\Admin\AdminReservationsController (merchant agenda and calendar queries)
 *   - App\Controllers\Api\ApiReservationController (iCal export and fast-booking payloads)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `orders` (core reservation transaction records)
 *   - `appointments` (service dates, start times, end times, employee assignments)
 *   - `companies` (tenant merchant records)
 *   - `services` (service names and prices)
 *   - `employees` (staff names and profile references)
 */

namespace App\Models;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * BookingQueryTrait
 *
 * Provides specialized SQL projection methods, pending counts, and fast-rebook aggregations.
 */
trait BookingQueryTrait
{
    /**
     * Get the user's most frequently/recently booked service and employee for Quick Book.
     *
     * Computes grouped booking frequency and latest reservation date, ordering by booking_count DESC
     * and last_booking_date DESC to recommend the ideal one-click rebooking target.
     *
     * @param int $userId Authenticated customer user ID
     * @param int $companyId Optional company ID filter (0 for any merchant)
     * @return array<string, mixed>|null Recommended rebooking record or null if no prior history
     */
    public function getFastRebookData(int $userId, int $companyId = 0): ?array
    {
        $sql = "
            SELECT 
                o.company_id,
                c.name as company_name,
                o.service_id,
                s.name as service_name,
                a.employee_id,
                e.firstname as employee_firstname,
                e.lastname as employee_lastname,
                COUNT(*) as booking_count,
                MAX(a.date) as last_booking_date
            FROM orders as o
            JOIN appointments as a ON o.id = a.order_id
            JOIN companies as c ON o.company_id = c.id
            JOIN services as s ON o.service_id = s.id
            LEFT JOIN employees as e ON a.employee_id = e.id
            WHERE o.user_id = ?
            AND o.status IN ('confirmed', 'completed', 'pending')
        ";

        $params = [$userId];

        if ($companyId > 0) {
            $sql .= " AND o.company_id = ?";
            $params[] = $companyId;
        }

        $sql .= "
            GROUP BY 
                o.company_id,
                c.name,
                o.service_id,
                s.name,
                a.employee_id,
                e.firstname,
                e.lastname
            ORDER BY booking_count DESC, last_booking_date DESC
            LIMIT 1
        ";

        return $this->db->fetchRow($sql, $params) ?: null;
    }

    /**
     * Get the company ID associated with an order.
     *
     * @param int $orderId Order primary key ID
     * @return int Company ID
     */
    public function getCompanyId(int $orderId): int
    {
        return (int) $this->db->fetchValue(
            "SELECT company_id FROM orders WHERE id = ?",
            [$orderId]
        );
    }

    /**
     * Get the count of active (non-cancelled, non-blocked) orders for a company.
     *
     * @param int $companyId Target merchant company ID
     * @return int Count of active bookings
     */
    public function getActiveOrderCount(int $companyId): int
    {
        return (int) $this->db->fetchValue(
            "SELECT COUNT(*) FROM orders WHERE company_id = ? AND status NOT IN ('cancelled', 'blocked')",
            [$companyId]
        );
    }

    /**
     * Get reservations for a specific date, ordered chronologically by start time.
     *
     * @param string $date Calendar date string ('Y-m-d')
     * @param int|null $companyId Optional company ID filter
     * @param bool $isSuperadmin If true, includes company names across all merchants
     * @return array<int, array<string, mixed>> List of matching reservations
     */
    public function getByDate(string $date, ?int $companyId = null, bool $isSuperadmin = false): array
    {
        $db = $this->db;

        if ($companyId) {
            $sql = "
                SELECT 
                    o.id AS order_id,
                    o.first_name, o.last_name, o.email, o.phone, o.status,
                    s.name AS service_name,
                    t.start_time" . ($isSuperadmin ? ", c.name as company_name" : "") . "
                FROM orders o
                JOIN services s ON o.service_id = s.id
                JOIN appointments t ON o.id = t.order_id
                " . ($isSuperadmin ? "LEFT JOIN companies c ON o.company_id = c.id" : "") . "
                WHERE o.company_id = ? AND DATE(t.date) = ? AND o.status != 'blocked'
                ORDER BY t.start_time ASC
            ";
            return $db->fetchAll($sql, [$companyId, $date]);
        } else {
            $sql = "
                SELECT 
                    o.id AS order_id,
                    o.first_name, o.last_name, o.email, o.phone, o.status,
                    s.name AS service_name,
                    t.start_time,
                    c.name as company_name
                FROM orders o
                JOIN services s ON o.service_id = s.id
                JOIN appointments t ON o.id = t.order_id
                LEFT JOIN companies c ON o.company_id = c.id
                WHERE DATE(t.date) = ? AND o.status != 'blocked'
                ORDER BY t.start_time ASC
            ";
            return $db->fetchAll($sql, [$date]);
        }
    }

    /**
     * Get reservations for a specific user ordered by upcoming date.
     *
     * @param int $userId Customer user ID
     * @return array<int, array<string, mixed>> List of reservations
     */
    public function getByUser(int $userId): array
    {
        $db = $this->db;
        $sql = "SELECT 
            o.id AS order_id,
            o.*, 
            s.name, 
            t.date AS smallest_date,
            t.start_time AS smallest_start_time
        FROM orders o
        INNER JOIN services s ON o.service_id = s.id
        INNER JOIN appointments t ON o.id = t.order_id
        WHERE o.user_id = ?
        AND t.start_time = (
            SELECT MIN(t2.start_time) 
            FROM appointments t2 
            WHERE t2.order_id = o.id
        )
        ORDER BY t.date ASC";

        return $db->fetchAll($sql, [$userId]);
    }

    /**
     * Get the count of pending reservations awaiting merchant confirmation.
     *
     * @param int $companyId Merchant company ID
     * @param bool $isSuperadmin If true, counts across all companies
     * @return int Number of pending future reservations
     */
    public function getPendingCount(int $companyId, bool $isSuperadmin = false): int
    {
        $db = $this->db;
        if ($isSuperadmin) {
            return (int) $db->fetchValue("
                SELECT COUNT(DISTINCT o.id) 
                FROM orders o 
                JOIN appointments a ON o.id = a.order_id 
                WHERE o.status = 'pending' AND a.date >= CURDATE()
            ");
        } else {
            return (int) $db->fetchValue("
                SELECT COUNT(DISTINCT o.id) 
                FROM orders o 
                JOIN appointments a ON o.id = a.order_id 
                WHERE o.company_id = ? AND o.status = 'pending' AND a.date >= CURDATE()
            ", [$companyId]);
        }
    }

    /**
     * Get order details formatted for generating downloadable ICS calendar files.
     *
     * Validates that the order belongs to the requesting customer user.
     *
     * @param int $order_id Order primary key ID
     * @param int $user_id Authenticated customer user ID
     * @return array<string, mixed>|null Order and appointment details or null
     */
    public function getOrderForICS(int $order_id, int $user_id): ?array
    {
        return $this->db->fetchRow("
            SELECT o.id, o.email, o.first_name, 
                   o.last_name, a.date, a.start_time, 
                   a.end_time, c.name as comp_name, 
                   s.name as svc_name, e.firstname as 
                   emp_fname, e.lastname as emp_lname 
            FROM orders o 
            JOIN appointments a ON o.id = a.order_id 
            JOIN companies c ON o.company_id = c.id
            JOIN services s ON o.service_id = s.id 
            LEFT JOIN employees e ON a.employee_id = e.id 
            WHERE o.id = ? AND o.user_id = ?
        ", [$order_id, $user_id]);
    }

}
