<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Reservation Availability Service
 *
 * @package   App\Services\Reservation
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\Reservation\ReservationService (employee assignment and validation during booking)
 *   - App\Controllers\Booking\BookingController (slot availability and staff selection)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: Database singleton for employee and appointment queries
 *   - Exception: Domain validation exceptions
 * - Database Tables:
 *   - employees, employee_services: Identifies which workers can provide a requested service
 *   - services: Queries max_capacity per service definition
 *   - holidays: Evaluates company-wide and staff-specific leave/holidays
 *   - appointments, orders: Cross-references overlapping bookings to prevent double-booking
 */

namespace App\Services\Reservation;

use App\Core\Classes\Database;
use Exception;

/**
 * Service managing employee scheduling, holiday blackouts, and concurrent service capacity.
 *
 * Evaluates whether employees are qualified, on holiday, or already committed to appointments
 * within a requested time window.
 */
class AvailabilityService
{
    /**
     * Database singleton instance.
     *
     * @var Database
     */
    private Database $db;

    /**
     * AvailabilityService constructor.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Finds an available employee for the given service, date, and time.
     * Throws an exception if no one is available.
     *
     * Fetches eligible employees assigned to the service, randomizes the order (load balancing),
     * checks holiday schedules, and checks whether the candidate has remaining capacity.
     *
     * @param int    $company_id   Tenant company ID
     * @param int    $service_id   Service ID requested
     * @param string $date         Appointment date (Y-m-d)
     * @param string $startTimeStr Slot start time (H:i:s or H:i)
     * @param string $endTimeStr   Slot end time (H:i:s or H:i)
     * @return int Selected employee ID
     * @throws Exception If no employee is eligible, working, or has available capacity (code 400)
     */
    public function assignEmployee(int $company_id, int $service_id, string $date, string $startTimeStr, string $endTimeStr): int
    {
        // Query employees linked to this service in the company
        $eligible_employees = $this->db->fetchAll("
            SELECT e.id 
            FROM employees e
            JOIN employee_services es ON e.id = es.employee_id
            WHERE e.company_id = ? AND es.service_id = ?
        ", [$company_id, $service_id]);

        if (empty($eligible_employees)) {
            throw new Exception('Prepáčte, v tomto čase už nie je k dispozícii žiadny voľný pracovník.', 400);
        }

        // Shuffle candidate list for fair distribution
        shuffle($eligible_employees);
        $picked_id = null;

        // Resolve maximum concurrent capacity for the service
        $max_capacity = (int) $this->db->fetchValue("SELECT max_capacity FROM services WHERE id = ?", [$service_id]);
        if ($max_capacity < 1) {
            $max_capacity = 1;
        }

        // Search for first eligible employee without holiday or schedule conflicts
        foreach ($eligible_employees as $ee) {
            $candidate_id = (int) $ee['id'];

            if ($this->isHoliday($company_id, $candidate_id, $date)) {
                continue;
            }

            if ($this->hasCapacity($candidate_id, $date, $startTimeStr, $endTimeStr, $service_id, $max_capacity)) {
                $picked_id = $candidate_id;
                break;
            }
        }

        if (!$picked_id) {
            throw new Exception('Prepáčte, v tomto čase už nie je k dispozícii žiadny voľný pracovník.', 400);
        }

        return $picked_id;
    }

    /**
     * Determines whether an employee or company is on holiday on the specified date.
     *
     * @param int    $company_id  Company ID
     * @param int    $employee_id Employee ID to check
     * @param string $date        Date to check (Y-m-d)
     * @return bool True if date falls within a company-wide or employee-specific holiday
     */
    public function isHoliday(int $company_id, int $employee_id, string $date): bool
    {
        return (bool) $this->db->fetchValue(
            "SELECT 1 FROM holidays WHERE company_id = ? AND (employee_id IS NULL OR employee_id = ?) AND DATE(start_date) <= ? AND DATE(end_date) >= ?",
            [$company_id, $employee_id, $date, $date]
        );
    }

    /**
     * Checks if an employee has capacity for another concurrent appointment in the specified window.
     *
     * Evaluates concurrent non-cancelled appointments. If an overlapping booking belongs to
     * a different service, the employee is considered locked. If belonging to the same service,
     * capacity is checked against $max_capacity.
     *
     * @param int    $employee_id  Employee ID
     * @param string $date         Booking date (Y-m-d)
     * @param string $startTimeStr Desired appointment start time
     * @param string $endTimeStr   Desired appointment end time
     * @param int    $service_id   Requested service ID
     * @param int    $max_capacity Service maximum concurrency limit
     * @return bool True if employee can accept the booking
     */
    public function hasCapacity(int $employee_id, string $date, string $startTimeStr, string $endTimeStr, int $service_id, int $max_capacity): bool
    {
        // Query overlapping active appointments for the employee
        $concurrent_bookings = $this->db->fetchAll("
            SELECT a.order_id, o.service_id 
            FROM appointments a 
            JOIN orders o ON a.order_id = o.id
            WHERE a.employee_id = ? 
            AND a.date = ? 
            AND a.start_time < ? 
            AND a.end_time > ?
            AND o.status NOT IN ('cancelled', 'blocked')
        ", [$employee_id, $date, $endTimeStr, $startTimeStr]);

        $concurrent_count = 0;
        foreach ($concurrent_bookings as $cb) {
            if ((int) $cb['service_id'] !== $service_id) {
                return false; // Locked by a different service
            }
            $concurrent_count++;
        }

        return $concurrent_count < $max_capacity;
    }

    /**
     * Verifies that the specified employee is authorized to provide the given service.
     *
     * @param int $employee_id Target employee ID
     * @param int $service_id  Target service ID
     * @return void
     * @throws Exception If the employee does not provide this service (code 400)
     */
    public function verifyEmployeeProvidesService(int $employee_id, int $service_id): void
    {
        $empServiceCheck = $this->db->fetchValue("SELECT 1 FROM employee_services WHERE employee_id = ? AND service_id = ?", [$employee_id, $service_id]);
        if (!$empServiceCheck) {
            throw new Exception('Vybraný pracovník neposkytuje túto službu.', 400);
        }
    }
}
