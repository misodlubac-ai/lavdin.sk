<?php

declare(strict_types=1);

/**
 * File: app/Models/BookingAvailabilityTrait.php
 * Role: Domain Trait - Real-Time Slot Discovery, Working Hours, and Calendar Feeds
 *
 * Description:
 * Implements the core availability computation engine for the Lavdin platform.
 * Calculates granular time slots (15-minute intervals) for services respecting merchant weekly opening hours,
 * employee-specific schedules, scheduled lunch breaks, holiday closures, subscription status restrictions,
 * concurrent booking capacity ceilings (`max_capacity`), fixed timeslot services, and bidirectional
 * busy-time synchronization with external Google Calendar accounts.
 *
 * Upstream Callers:
 *   - App\Models\Booking (composes this trait for availability calculations)
 *   - App\Services\Reservation\AvailabilityService (high-level availability provider)
 *   - App\Controllers\Api\ApiReservationController (AJAX slot queries for booking widgets)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Services\Calendar\GoogleCalendarService (fetches external calendar busy blocks)
 *
 * Database Tables:
 *   - `opening_hours` (company opening, closing, and break times per weekday)
 *   - `holidays` (company-wide and employee-specific leave intervals)
 *   - `services` (service durations, capacities, fixed-slot flags)
 *   - `employees` (staff records and company associations)
 *   - `employee_services` (service-to-staff qualification mappings)
 *   - `appointments` (existing scheduled appointments)
 *   - `orders` (order statuses for active/blocked/cancelled filtering)
 *   - `service_fixed_slots` (fixed schedule intervals for group classes/events)
 *   - `companies` (subscription status checks)
 */

namespace App\Models;

use Exception;

use function count;
use function defined;
use function in_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * BookingAvailabilityTrait
 *
 * Provides timeslot arithmetic, break-overlap detection, holiday exclusions,
 * and calendar monthly availability aggregation.
 */
trait BookingAvailabilityTrait
{
    /**
     * Get opening hours for a specific company indexed by weekday integer (1=Mon ... 7=Sun).
     *
     * @param int $companyId Merchant company ID
     * @return array<int, array<string, mixed>> Weekly opening hours indexed by day_of_week
     */
    public function getOpeningHours(int $companyId): array
    {
        // Query weekly opening hours ordered by day of week
        $rows = $this->db->fetchAll(
            "SELECT * FROM opening_hours WHERE company_id = ? ORDER BY day_of_week",
            [$companyId]
        );

        $hours = [];
        foreach ($rows as $row) {
            $hours[(int) $row['day_of_week']] = $row;
        }
        return $hours;
    }

    /**
     * Set or update opening hours for a company across all 7 days of the week within an atomic transaction.
     *
     * @param int $companyId Merchant company ID
     * @param array<int, array<string, mixed>> $hours Array of daily configurations (closed, open, close, break_start, break_end)
     * @return bool True on successful commit, false on failure
     */
    public function setOpeningHours(int $companyId, array $hours): bool
    /**
     * Set or update opening hours for a company.
     */
    {
        $db = $this->db;
        $db->beginTransaction();

        try {
            foreach ($hours as $day => $data) {
                $closed = !empty($data['closed']) ? 1 : 0;
                $open = $data['open'] ?? ($data['start'] ?? '08:00');
                $close = $data['close'] ?? ($data['end'] ?? '17:00');
                $breakStart = !empty($data['break_start']) ? $data['break_start'] : null;
                $breakEnd = !empty($data['break_end']) ? $data['break_end'] : null;

                // Upsert daily schedule configuration
                $db->execute(
                    "INSERT INTO opening_hours (company_id, day_of_week, open_time, close_time, is_closed, break_start, break_end) 
                     VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE open_time = ?, close_time = ?, is_closed = ?, break_start = ?, break_end = ?", // phpcs:ignore Generic.Files.LineLength.TooLong
                    [$companyId, $day, $open, $close, $closed, $breakStart, $breakEnd, $open, $close, $closed, $breakStart, $breakEnd] // phpcs:ignore Generic.Files.LineLength.TooLong
                );
            }
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log("Failed to set opening hours for company $companyId: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Calculate available booking start times for a specific date, service, and employee.
     *
     * Evaluates company holiday closures, staff availability, Google Calendar busy ranges,
     * service fixed slots, opening hours with lunch break exclusion, and simultaneous capacity ceilings.
     *
     * @param array<string, mixed> $params Request parameters (company_id, service_id, employee_id, date, duration)
     * @throws Exception If date is missing, employee is not found, or required company is absent
     * @return array<string> List of available start times in 'H:i' format (e.g. ['09:00', '09:15', '10:00'])
     */
    public function getAvailableSlots(array $params): array
    /**
     * Get available slots for a specific date and service.
     */
    {
        $employee_id = (int) ($params['employee_id'] ?? 0);
        $company_id = (int) ($params['company_id'] ?? 0);
        $service_id = (int) ($params['service_id'] ?? 0);
        $date = trim((string) ($params['date'] ?? ''));
        $duration = (int) ($params['duration'] ?? 60);

        if (!$date) {
            throw new Exception('Missing date', 400);
        }

        if (!$company_id && $service_id) {
            $company_id = (int) $this->db->fetchValue("SELECT company_id FROM services WHERE id = ?", [$service_id]);
        }
        if (!$company_id && $employee_id) {
            $company_id = (int) $this->db->fetchValue("SELECT company_id FROM employees WHERE id = ?", [$employee_id]);
        }

        if ($company_id) {
            $companyStatus = $this->db->fetchValue("SELECT subscription_status FROM companies WHERE id = ?", [$company_id]);
            if ($companyStatus === 'suspended') {
                return [];
            }

            $next_date = date('Y-m-d', strtotime("$date +1 day"));
            $company_holiday = $this->db->fetchValue("SELECT 1 FROM holidays WHERE company_id = ? AND employee_id IS NULL AND start_date < ? AND end_date >= ?", [$company_id, "$next_date 00:00:00", "$date 00:00:00"]);
            if ($company_holiday) {
                return [];
            }
        }

        $booking_mode = function_exists('get_option') ? get_option("company_{$company_id}_booking_mode", 'full') : 'full';

        if ($booking_mode !== 'simple' && !$employee_id && $company_id) {
            if ($service_id) {
                $employee_ids = $this->db->fetchAll("
                    SELECT e.id 
                    FROM employees e
                    JOIN employee_services es ON e.id = es.employee_id
                    WHERE e.company_id = ? AND es.service_id = ?
                ", [$company_id, $service_id]);
            } else {
                $employee_ids = $this->db->fetchAll("SELECT id FROM employees WHERE company_id = ?", [$company_id]);
            }

            if (!empty($employee_ids)) {
                $all_slots = [];
                foreach ($employee_ids as $emp) {
                    try {
                        $emp_params = $params;
                        $emp_params['company_id'] = $company_id;
                        $emp_params['employee_id'] = (int) $emp['id'];
                        $emp_slots = $this->getAvailableSlots($emp_params);
                        foreach ($emp_slots as $slot) {
                            $all_slots[$slot] = true;
                        }
                    } catch (\Throwable $e) {
                        error_log("Failed calculating slots for employee {$emp['id']}: " . $e->getMessage());
                    }
                }
                $union_slots = array_keys($all_slots);
                sort($union_slots);
                return $union_slots;
            }
        }

        $svc_data = $this->db->fetchRow("SELECT is_fixed_slot, max_capacity, duration FROM services WHERE id = ?", [$service_id]);
        $is_fixed_service = $svc_data && (int) $svc_data['is_fixed_slot'] === 1;
        $max_capacity = (int) ($svc_data['max_capacity'] ?? 1);
        if ($max_capacity < 1) {
            $max_capacity = 1;
        }

        if ($svc_data && !empty($svc_data['duration']) && (int)$svc_data['duration'] > 0) {
            $duration = (int) $svc_data['duration'];
        }

        if ($employee_id) {
            $company_id_check = $this->db->fetchValue("SELECT company_id FROM employees WHERE id = ?", [$employee_id]);
            if (!$company_id_check) {
                throw new Exception('Employee not found', 404);
            }
            if (!$company_id) {
                $company_id = (int) $company_id_check;
            }
        } else {
            if (!$company_id) {
                throw new Exception('Company ID is required when no employee is selected', 400);
            }
        }

        $companyStatus = $this->db->fetchValue("SELECT subscription_status FROM companies WHERE id = ?", [$company_id]);
        if ($companyStatus === 'suspended') {
            return [];
        }

        $next_date = date('Y-m-d', strtotime("$date +1 day"));
        $is_holiday = $this->db->fetchValue("SELECT 1 FROM holidays WHERE company_id = ? AND (employee_id IS NULL OR employee_id = ?) AND start_date < ? AND end_date >= ?", [$company_id, $employee_id, "$next_date 00:00:00", "$date 00:00:00"]);
        if ($is_holiday) {
            return [];
        }

        $bookings = $employee_id ? $this->db->fetchAll("
                SELECT a.start_time, a.end_time, o.service_id 
                FROM appointments a 
                JOIN orders o ON a.order_id = o.id 
                WHERE a.employee_id = ? AND a.date = ? AND o.status NOT IN ('cancelled', 'blocked')
            ", [$employee_id, $date]) : $this->db->fetchAll("
                SELECT a.start_time, a.end_time, o.service_id 
                FROM appointments a 
                JOIN orders o ON a.order_id = o.id 
                WHERE o.company_id = ? AND a.date = ? AND o.status NOT IN ('cancelled', 'blocked')
            ", [$company_id, $date]);

        if ($employee_id) {
            try {
                $gcalService = new \App\Services\Calendar\GoogleCalendarService();
                $gcalBusy = $gcalService->getBusyTimeRanges($employee_id, $date);
                foreach ($gcalBusy as $busy) {
                    $bookings[] = [
                        'start_time' => date('H:i:s', strtotime($busy['start'])),
                        'end_time' => date('H:i:s', strtotime($busy['end'])),
                        'service_id' => 0 // Forces block
                    ];
                }
            } catch (Exception $e) {
                error_log("GCal check failed: " . $e->getMessage());
            }
        }

        $slots = [];
        $is_today = $date === date('Y-m-d');

        if ($is_fixed_service) {
            $day_of_week = date('N', strtotime($date));
            $fixed_slots_res = $this->db->fetchAll("SELECT start_time FROM service_fixed_slots WHERE service_id = ? AND day_of_week = ?", [$service_id, $day_of_week]);

            foreach ($fixed_slots_res as $fs) {
                $slot_time = substr($fs['start_time'], 0, 5);
                $slotStart = strtotime("$date $slot_time");
                $slotEnd = $slotStart + $duration * 60;

                if ($is_today && $slotStart < time() + 1800) {
                    continue;
                }

                $concurrent_count = 0;
                $blocked = false;
                foreach ($bookings as $booking) {
                    $bStart = strtotime("$date " . $booking['start_time']);
                    $bEnd = strtotime("$date " . $booking['end_time']);
                    if ($slotStart < $bEnd && $slotEnd > $bStart) {
                        if ((int) $booking['service_id'] === $service_id) {
                            $concurrent_count++;
                        } else {
                            $blocked = true;
                            break;
                        }
                    }
                }

                if (!$blocked && $concurrent_count < $max_capacity) {
                    $slots[] = $slot_time;
                }
            }
        } else {
            $hours = $this->db->fetchRow("SELECT open_time, close_time, is_closed, break_start, break_end FROM opening_hours WHERE company_id = ? AND day_of_week = ?", [$company_id, date('N', strtotime($date))]);
            if (!$hours || (int) $hours['is_closed'] === 1 || empty($hours['open_time']) || empty($hours['close_time'])) {
                return [];
            }

            $open_time = $hours['open_time'];
            $close_time = $hours['close_time'];
            $break_start = $hours['break_start'];
            $break_end = $hours['break_end'];

            $current = strtotime("$date $open_time");
            $end = strtotime("$date $close_time");
            $step = 15 * 60;

            while ($current + $duration * 60 <= $end) {
                $slotStart = $current;
                $slotEnd = $current + $duration * 60;

                if ($is_today && $slotStart < time() + 1800) {
                    $current += $step;
                    continue;
                }

                if ($break_start && $break_end) {
                    $bStart = strtotime("$date $break_start");
                    $bEnd = strtotime("$date $break_end");
                    if ($slotStart < $bEnd && $slotEnd > $bStart) {
                        $current += $step;
                        continue;
                    }
                }

                $concurrent_count = 0;
                $blocked = false;
                foreach ($bookings as $booking) {
                    $bStart = strtotime("$date " . $booking['start_time']);
                    $bEnd = strtotime("$date " . $booking['end_time']);
                    if ($slotStart < $bEnd && $slotEnd > $bStart) {
                        if ((int) $booking['service_id'] === $service_id) {
                            $concurrent_count++;
                        } else {
                            $blocked = true;
                            break;
                        }
                    }
                }

                if (!$blocked && $concurrent_count < $max_capacity) {
                    $slots[] = date('H:i', $slotStart);
                }
                $current += $step;
            }
        }

        return $slots;
    }

    /**
     * Get monthly calendar availability matrix with day statuses (available, busy, closed, holiday, past, full).
     *
     * @param array<string, mixed> $params Query parameters (company_id, month, year, employee_id, service_id, is_superadmin)
     * @throws Exception If company_id is missing and caller is not superadmin
     * @return array{month: int, year: int, days: array<int, array{status: string, count: int}>, debug_busy_days: array, is_fully_booked: bool}
     */
    public function getCalendarAvailability(array $params): array
    {
        $company_id = $params['company_id'] ?? null;
        $month = (int) ($params['month'] ?? date('m'));
        $year = (int) ($params['year'] ?? date('Y'));
        $employee_id = $params['employee_id'] ?? null;
        $service_id = $params['service_id'] ?? null;
        $is_superadmin = $params['is_superadmin'] ?? false;

        if (!$company_id && !$is_superadmin) {
            throw new Exception('Missing Company ID', 400);
        }

        $closedDays = [];
        if ($company_id) {
            $hoursRows = $this->db->fetchCachedAll("SELECT day_of_week, is_closed FROM opening_hours WHERE company_id = ?", [$company_id], 3600);
            foreach ($hoursRows as $hr) {
                if ($hr['is_closed']) {
                    $closedDays[] = (int) $hr['day_of_week'];
                }
            }
        }

        $startDate = "$year-" . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . "-01";
        $endDate = date("Y-m-t", strtotime($startDate));
        $nextMonthDate = date("Y-m-d", strtotime("$endDate +1 day"));

        $holidays = [];
        if ($company_id) {
            $holiday_params = [$company_id, "$nextMonthDate 00:00:00", "$startDate 00:00:00"];
            $sqlHolidays = "SELECT DATE(start_date) as start_date, DATE(end_date) as end_date FROM holidays WHERE company_id = ? AND start_date < ? AND end_date >= ?";

            if ($employee_id) {
                $sqlHolidays .= " AND (employee_id IS NULL OR employee_id = ?)";
                $holiday_params[] = $employee_id;
            } else {
                $sqlHolidays .= " AND employee_id IS NULL";
            }

            $holidays = $this->db->fetchAll($sqlHolidays, $holiday_params);
        }

        if ($company_id) {
            $sqlApps = "SELECT DATE(t.date) as appt_date, COUNT(*) as count 
                        FROM appointments t 
                        JOIN orders o ON t.order_id = o.id 
                        WHERE o.company_id = ? 
                          AND t.date >= ? AND t.date < ? 
                          AND o.status NOT IN ('cancelled', 'blocked')
                        GROUP BY DATE(t.date)";
            $appsRows = $this->db->fetchAll($sqlApps, [$company_id, $startDate, $nextMonthDate]);
        } else {
            $sqlApps = "SELECT DATE(t.date) as appt_date, COUNT(*) as count 
                        FROM appointments t 
                        JOIN orders o ON t.order_id = o.id 
                        WHERE t.date >= ? AND t.date < ? 
                          AND o.status NOT IN ('cancelled', 'blocked')
                        GROUP BY DATE(t.date)";
            $appsRows = $this->db->fetchAll($sqlApps, [$startDate, $nextMonthDate]);
        }

        $busyDays = [];
        foreach ($appsRows as $ar) {
            $busyDays[$ar['appt_date']] = (int) $ar['count'];
        }

        $is_fixed_service = false;
        $fixed_slot_days = [];
        if ($service_id) {
            $svc_data = $this->db->fetchCachedRow("SELECT is_fixed_slot FROM services WHERE id = ?", [$service_id], 3600);
            if ($svc_data && $svc_data['is_fixed_slot']) {
                $is_fixed_service = true;
                $fs_res = $this->db->fetchCachedAll("SELECT day_of_week FROM service_fixed_slots WHERE service_id = ?", [$service_id], 3600);
                foreach ($fs_res as $fsr) {
                    $fixed_slot_days[] = (int) $fsr['day_of_week'];
                }
            }
        }

        $daysInMonth = (int) date('t', strtotime($startDate));
        $calendar = [];
        $today = date('Y-m-d');

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $currentDate = "$year-" . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . "-" . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
            $dayOfWeek = (int) date('N', strtotime($currentDate));

            $status = 'available';

            if ($currentDate < $today) {
                $status = 'past';
                $calendar[$d] = ['status' => $status, 'count' => 0];
                continue;
            }

            if (!$is_fixed_service) {
                if (in_array($dayOfWeek, $closedDays)) {
                    $status = 'closed';
                }
            } else {
                if (!in_array($dayOfWeek, $fixed_slot_days)) {
                    $status = 'closed';
                }
            }

            if ($status !== 'closed') {
                foreach ($holidays as $h) {
                    if ($currentDate >= $h['start_date'] && $currentDate <= $h['end_date']) {
                        $status = 'holiday';
                        break;
                    }
                }
            }

            if ($status === 'available') {
                if ($service_id) {
                    // Accurate slot check for Instant Availability feature
                    $slotsParams = [
                        'company_id' => $company_id,
                        'service_id' => $service_id,
                        'employee_id' => $employee_id,
                        'date' => $currentDate,
                    ];
                    $slots = $this->getAvailableSlots($slotsParams);
                    if (empty($slots)) {
                        $status = 'full';
                    } elseif (count($slots) <= 3) {
                        $status = 'busy'; // Low availability
                    }
                } else {
                    // Fallback dummy check if no service selected
                    if (isset($busyDays[$currentDate])) {
                        $count = $busyDays[$currentDate];
                        $status = ($count >= 15) ? 'full' : 'busy';
                    }
                }
            }

            $calendar[$d] = [
                'status' => $status,
                'count' => $busyDays[$currentDate] ?? 0
            ];
        }

        return [
            'month' => $month,
            'year' => $year,
            'days' => $calendar,
            'debug_busy_days' => $busyDays,
            'is_fully_booked' => !array_filter($calendar, fn ($day) => $day['status'] === 'available' || $day['status'] === 'busy')
        ];
    }
}
