<?php

declare(strict_types=1);

/**
 * File: app/Models/Booking.php
 * Role: Domain Entity & Aggregate Root - Reservation Lifecycle and Appointment Orchestration
 *
 * Description:
 * Serves as the central model for customer bookings and appointments across the Lavdin platform.
 * Composes four core domain traits:
 *   - BookingAvailabilityTrait: Working hours, shift intervals, holiday exclusions, slot calculations.
 *   - BookingOrderTrait: Order lifecycle transitions, status updates, cancellations, event reservations.
 *   - BookingQueryTrait: Fast rebooking heuristics, filtered reservation queries, and user history.
 *   - BookingNotificationTrait: Automated confirmation/cancellation email dispatch, iCal calendar attachments.
 *
 * Upstream Callers:
 *   - App\Controllers\Api\ApiReservationController (AJAX slot discovery, booking submissions, cancellations)
 *   - App\Controllers\Admin\AdminReservationsController (merchant dashboard scheduling views)
 *   - App\Services\Reservation\ReservationService (high-level booking workflow orchestration)
 *   - App\Services\Reservation\AvailabilityService (real-time slot availability computations)
 *   - App\Cron\cron_appointment_reminders.php (appointment notification sweeps)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Models\BookingAvailabilityTrait (slot calculation logic)
 *   - App\Models\BookingOrderTrait (order mutation logic)
 *   - App\Models\BookingQueryTrait (data query methods)
 *   - App\Models\BookingNotificationTrait (email/iCal notification generation)
 *
 * Database Tables:
 *   - `orders` (core reservation transaction records)
 *   - `appointments` (scheduled timeslot and staff assignments)
 *   - `services` (service definitions, durations, capacities)
 *   - `employees` (staff assignments and shifts)
 *   - `opening_hours` (company weekly business hours)
 *   - `holidays` (company-wide and employee-specific leave)
 *   - `waitlists` (waitlist queues for filled timeslots)
 *   - `event_reservations` (group/event bookings)
 */

namespace App\Models;

use App\Core\Classes\Database;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Modern Booking & Reservation Service Class
 *
 * Aggregate entity orchestrating reservation operations, availability checks,
 * status transitions, calendar feeds, and automated customer communications.
 */
class Booking
{
    use BookingAvailabilityTrait;
    use BookingOrderTrait;
    use BookingQueryTrait;
    use BookingNotificationTrait;

    /**
     * Instantiate the Booking model with its required database connection.
     *
     * @param Database $db Shared database connection instance
     */
    public function __construct(private Database $db)
    {
        // Property promotion initializes $this->db
    }

}
