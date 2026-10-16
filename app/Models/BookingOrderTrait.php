<?php

declare(strict_types=1);

/**
 * File: app/Models/BookingOrderTrait.php
 * Role: Domain Trait - Reservation Creation, Multi-Slot Bookings, Rescheduling, and Financial Lifecycle
 *
 * Description:
 * Implements the transaction-safe reservation booking workflow on the Lavdin platform.
 * Handles single and multi-slot appointments, concurrency locking (FOR UPDATE) to prevent double-booking,
 * tier limit enforcement on monthly reservation quotas, multi-layered discount calculations (package vouchers,
 * promotional coupons, gift card redemption, loyalty points deduction), online Stripe checkout session creation
 * for required booking deposits, customer self-service rescheduling with financial state migration,
 * automated legal consent capture, and external Google Calendar synchronization.
 *
 * Upstream Callers:
 *   - App\Models\Booking (composes this order management trait)
 *   - App\Controllers\Api\ApiReservationController (AJAX booking submissions and event signups)
 *   - App\Controllers\Admin\AdminReservationsController (merchant booking status management)
 *   - App\Controllers\User\UserReservationsController (customer cancellations and rescheduling)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Services\LoyaltyService (points redemption and post-booking rewards)
 *   - App\Services\LegalAcceptanceService (booking policy consent recording)
 *   - App\Services\NotificationService (in-app notifications for tenant staff)
 *   - App\Services\Calendar\GoogleCalendarService (external calendar event push and delete)
 *   - App\Services\Payment\StripeService (Stripe checkout session creation for deposits)
 *   - App\Core\Validation\Validator (payload input validation)
 *
 * Database Tables:
 *   - `orders` (core reservation orders, financial metrics, statuses)
 *   - `appointments` (service dates, start and end times, employee assignments)
 *   - `company_events` (group event schedules and capacity limits)
 *   - `event_reservations` (event attendee registrations)
 *   - `companies` (merchant billing plans and deposit rules)
 *   - `services` (service durations, prices, cancellation windows)
 *   - `user_packages` (prepaid customer service packages)
 *   - `user_package_usages` (service package redemption tracking)
 *   - `company_coupons` (promotional discount codes and usage counters)
 *   - `gift_cards` (gift certificate balances and states)
 *   - `gift_card_logs` (gift card usage audit log)
 *   - `waitlists` (cancellation waitlist notifications)
 */

namespace App\Models;

use App\Services\LoyaltyService;

use function count;
use function defined;
use function is_array;
use function is_string;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * BookingOrderTrait
 */
trait BookingOrderTrait
{
    /*
     * UPDATE 1 – PROGRAMMER TODO (DB/integration, intentionally not implemented here):
     * On a successful final booking action persist the exact Podmienky rezervácie version/hash shown to the user,
     * final-action timestamp, booking/order ID and confirmation mode (request/pending vs automatic confirmed).
     * This must be tied to the same successful booking transaction; do not create evidence for a failed booking.
     */
    /**
     * Update the status of a reservation order.
     *
     * @param int $orderId Primary key ID of the order record
     * @param string $status New order status string ('pending', 'confirmed', 'cancelled', 'completed', etc.)
     * @return bool True on successful execution, false otherwise
     */
    public function updateStatus(int $orderId, string $status): bool
    {
        return $this->db->execute(
            "UPDATE orders SET status = ? WHERE id = ?",
            [$status, $orderId]
        ) !== false;
    }



    /**
     * Reserve an event, enforcing capacity and rules within an atomic locked transaction.
     *
     * Locks the target row in `company_events` using FOR UPDATE to prevent race conditions,
     * verifies capacity limits against registered attendees in `event_reservations`,
     * and inserts the attendee record.
     *
     * @param array<string, mixed> $data Event registration payload (event_id, company_id, user_id, name, email, phone, notes)
     * @throws \Exception If required fields are missing, event does not exist, reservations are disabled, or capacity is exhausted
     * @return bool True on successful booking
     */
    public function reserveEvent(array $data): bool
    {
        $event_id = (int) ($data['event_id'] ?? 0);
        $company_id = (int) ($data['company_id'] ?? 0);
        $user_id = isset($data['user_id']) ? (int) $data['user_id'] : null;
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $notes = trim($data['notes'] ?? '');

        if (!$event_id || !$company_id || !$name && !$user_id || !$email && !$user_id) {
            throw new \Exception('Chýbajúce údaje (Meno a Email)');
        }

        // If logged in, pull name/email if missing
        if ($user_id && (!$name || !$email)) {
            $user_info = $this->db->fetchRow("SELECT firstname, lastname, email FROM users WHERE id = ?", [$user_id]);
            if ($user_info) {
                $name = $name ?: ($user_info['firstname'] . ' ' . $user_info['lastname']);
                $email = $email ?: $user_info['email'];
            }
        }

        // UPDATE 2 [CODE-EVENT-CAPACITY-001]: serialize capacity check + insert by locking the existing event row.
        // RUNTIME RETEST: send parallel requests against an almost-full event; no DB schema change is introduced here.
        $this->db->beginTransaction();
        try {
            $event = $this->db->fetchRow("SELECT allow_reservations, max_capacity FROM company_events WHERE id = ? AND company_id = ? FOR UPDATE", [$event_id, $company_id]);

            if (!$event) {
                throw new \Exception('Udalosť nenájdená');
            }

            if (!$event['allow_reservations']) {
                throw new \Exception('Rezervácie pre túto udalosť sú vypnuté');
            }

            if ((int) $event['max_capacity'] > 0) {
                $res_count = (int) $this->db->fetchValue("SELECT COUNT(*) FROM event_reservations WHERE event_id = ?", [$event_id]);
                if ($res_count >= (int) $event['max_capacity']) {
                    throw new \Exception('Kapacita udalosti je už naplnená');
                }
            }

            $success = $this->db->execute("INSERT INTO event_reservations (event_id, company_id, user_id, customer_name, customer_email, customer_phone, notes) VALUES (?, ?, ?, ?, ?, ?, ?)", [$event_id, $company_id, $user_id, $name, $email, $phone, $notes]);
            if (!$success) {
                throw new \Exception('Chyba pri ukladaní rezervácie');
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }



    /**
     * Delete a reservation and its associated appointment within an atomic transaction.
     *
     * Marks order as 'cancelled', triggers waitlist notifications for released slots,
     * and cleans up associated appointment events in external Google Calendar accounts.
     *
     * @param int $orderId Order ID to cancel/delete
     * @return bool True on success, false on transaction failure
     */
    public function delete(int $orderId): bool
    {
        $db = $this->db;
        $db->beginTransaction();

        try {
            $this->notifyWaitlist($orderId);
            // UPDATE 2 [CODE-GCAL-DELETE-001]: capture both calendar owner IDs before DELETE; querying user_id afterwards always returns null.
            $empId = $db->fetchValue("SELECT employee_id FROM appointments WHERE order_id = ?", [$orderId]);
            $orderUserId = $db->fetchValue("SELECT user_id FROM orders WHERE id = ?", [$orderId]);

            $db->execute("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$orderId]);
            $db->commit();

            if ($empId) {
                try {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->deleteReservation((int)$empId, $orderId, 'employee');
                } catch (\Throwable $e) {
                }
            }

            if ($orderUserId) {
                try {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->deleteReservation((int)$orderUserId, $orderId, 'user');
                } catch (\Throwable $e) {
                }
            }

            return true;
        } catch (\Throwable $e) {
            $db->rollBack();
            return false;
        }
    }
    /**
     * Cancel a reservation by a user, verifying ownership and cancellation window policies first.
     *
     * Verifies that the order belongs to the user, checks service or merchant cancellation window hours,
     * updates order status to 'cancelled', triggers waitlist notifications, and deletes external calendar events.
     *
     * @param int $orderId Order primary key ID
     * @param int $userId Authenticated customer user ID
     * @return bool True on successful cancellation, false on failure
     */
    public function cancelByUser(int $orderId, int $userId): bool
    {
        $db = $this->db;
        $db->beginTransaction();

        try {
            $owner = $db->fetchRow("SELECT user_id, company_id, service_id FROM orders WHERE id = ? FOR UPDATE", [$orderId]);
            if (!$owner) {
                throw new \Exception("Not Found");
            }
            $ownerId = (int) $owner['user_id'];
            if ($ownerId !== $userId) {
                throw new \Exception("Unauthorized");
            }

            // Check cancellation window
            $appointment = $db->fetchRow("SELECT date, start_time FROM appointments WHERE order_id = ?", [$orderId]);
            $service = $db->fetchRow("SELECT cancellation_window_hours FROM services WHERE id = ?", [$owner['service_id']]);
            $company = $db->fetchRow("SELECT cancellation_window_hours FROM companies WHERE id = ?", [$owner['company_id']]);

            $windowHours = $service['cancellation_window_hours'] ?? $company['cancellation_window_hours'] ?? 24;

            if ($windowHours !== null && $appointment && $appointment['date'] && $appointment['start_time']) {
                $appointmentTime = strtotime($appointment['date'] . ' ' . $appointment['start_time']);
                $hoursUntil = ($appointmentTime - time()) / 3600;

                if ($hoursUntil < $windowHours) {
                    throw new \Exception("Rezerváciu nie je možné zrušiť menej ako {$windowHours} hodín vopred.");
                }
            }

            $order = $db->fetchRow("SELECT company_id FROM orders WHERE id = ?", [$orderId]);

            $empId = $db->fetchValue("SELECT employee_id FROM appointments WHERE order_id = ?", [$orderId]);

            $this->notifyWaitlist($orderId);
            $db->execute("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$orderId]);
            $db->commit();

            if ($empId) {
                try {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->deleteReservation((int)$empId, $orderId, 'employee');
                } catch (\Throwable $e) {
                }
            }

            if ($ownerId) {
                try {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->deleteReservation((int)$ownerId, $orderId, 'user');
                } catch (\Throwable $e) {
                }
            }

            if ($order && !empty($order['company_id'])) {
                try {
                    $ns = new \App\Services\NotificationService($this->db);
                    $ns->sendToCompany((int)$order['company_id'], 'Rezervácia zrušená zákazníkom', "Zákazník zrušil svoju rezerváciu.", 'reservation_cancelled', '/admin/reservations');
                } catch (\Throwable $e) {
                }
            }

            return true;
        } catch (\Throwable $e) {
            try {
                if ($db->getPDO()->inTransaction()) {
                    $db->rollBack();
                }
            } catch (\Throwable $rollbackEx) {
                // Ignore rollback failure
            }
            throw $e;
        }
    }



    /**
     * Reschedule an existing reservation to a new date and time for an authenticated customer.
     *
     * Enforces the company or service cancellation/reschedule policy window, creates a replacement order
     * via createOrder() while preserving applied coupons, deposits, gift cards, and package usages,
     * links the new order via `rescheduled_from_id`, cancels the previous order, and updates Google Calendar entries.
     *
     * @param int $orderId Existing order ID to reschedule
     * @param int $userId Authenticated user ID
     * @param string $newDate New target appointment date ('Y-m-d')
     * @param string $newTime New target appointment start time ('H:i')
     * @throws \Exception If order is not found, unauthorized, completed/cancelled, or inside restricted window
     * @return int New rescheduled order ID
     */
    public function rescheduleByUser(int $orderId, int $userId, string $newDate, string $newTime): int
    {
        $db = $this->db;

        // Fetch old order details
        $oldOrder = $db->fetchRow("SELECT * FROM orders WHERE id = ? AND user_id = ?", [$orderId, $userId]);
        if (!$oldOrder) {
            throw new \Exception("Rezervácia nenájdená alebo nemáte oprávnenie.");
        }

        if ($oldOrder['status'] === 'cancelled' || $oldOrder['status'] === 'completed') {
            throw new \Exception("Túto rezerváciu nie je možné preplánovať.");
        }

        // Check cancellation window
        $appointment = $db->fetchRow("SELECT date, start_time, employee_id FROM appointments WHERE order_id = ?", [$orderId]);
        $service = $db->fetchRow("SELECT cancellation_window_hours FROM services WHERE id = ?", [$oldOrder['service_id']]);
        $company = $db->fetchRow("SELECT cancellation_window_hours FROM companies WHERE id = ?", [$oldOrder['company_id']]);

        $windowHours = $service['cancellation_window_hours'] ?? $company['cancellation_window_hours'] ?? 24;

        if ($windowHours !== null && $appointment && $appointment['date'] && $appointment['start_time']) {
            $appointmentTime = strtotime($appointment['date'] . ' ' . $appointment['start_time']);
            $hoursUntil = ($appointmentTime - time()) / 3600;

            if ($hoursUntil < $windowHours) {
                throw new \Exception("Rezerváciu nie je možné preplánovať menej ako {$windowHours} hodín vopred.");
            }
        }

        // Prepare data for createOrder
        $newData = [
            'name' => $oldOrder['first_name'],
            'surname' => $oldOrder['last_name'],
            'email' => $oldOrder['email'],
            'phone' => $oldOrder['phone'],
            'service_id' => $oldOrder['service_id'],
            'company_id' => $oldOrder['company_id'],
            'note' => $oldOrder['note'],
            'addon_ids' => $oldOrder['addon_ids'],
            'date' => $newDate,
            'time' => $newTime,
            'employee_id' => $appointment['employee_id'] ?? null,
            'coupon_code' => null, // We carry this over manually to avoid re-validation rules like expiry
        ];

        // Call createOrder
        $db->beginTransaction();
        try {
            $result = $this->createOrder($newData, $userId, true);
            $newOrderId = (int) $result['order_id'];

            // Mark the new order as rescheduled and carry over financial status and pointers
            $db->execute("UPDATE orders SET 
                rescheduled_from_id = ?, 
                status = ?, 
                final_price = ?, 
                deposit_amount = ?, 
                discount_amount = ?,
                coupon_code = ?,
                stripe_payment_intent = ?,
                gift_card_id = ?,
                gift_card_amount = ?,
                user_package_usage_id = ?
                WHERE id = ?", [
                $orderId,
                $oldOrder['status'] === 'paid' ? 'paid' : $result['initial_status'],
                $oldOrder['final_price'],
                $oldOrder['deposit_amount'],
                $oldOrder['discount_amount'],
                $oldOrder['coupon_code'],
                $oldOrder['stripe_payment_intent'] ?? null,
                $oldOrder['gift_card_id'] ?? null,
                $oldOrder['gift_card_amount'] ?? 0,
                $oldOrder['user_package_usage_id'] ?? null,
                $newOrderId
            ]);

            if (!empty($oldOrder['user_package_usage_id'])) {
                $db->execute("UPDATE user_package_usages SET order_id = ? WHERE id = ?", [$newOrderId, $oldOrder['user_package_usage_id']]);
            }
            if (!empty($oldOrder['gift_card_id'])) {
                $db->execute("UPDATE gift_card_logs SET order_id = ? WHERE order_id = ? AND gift_card_id = ?", [$newOrderId, $orderId, $oldOrder['gift_card_id']]);
            }

            // Cancel old order manually without triggering refund issues, just free the slot
            $db->execute("UPDATE orders SET status = 'cancelled', cancellation_reason = 'rescheduled' WHERE id = ?", [$orderId]);
            $this->notifyWaitlist($orderId);

            // Sync calendar for old
            if (!empty($appointment['employee_id'])) {
                try {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->deleteReservation((int)$appointment['employee_id'], $orderId, 'employee');
                } catch (\Throwable $e) {
                }
            }
            if ($userId) {
                try {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->deleteReservation((int)$userId, $orderId, 'user');
                } catch (\Throwable $e) {
                }
            }

            $db->commit();
            return $newOrderId;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Update the internal administrative note for a reservation order.
     *
     * @param int $orderId Target order primary key ID
     * @param int $companyId Merchant company ID verifying tenant ownership
     * @param string $note Internal administrative text note
     * @return bool True on success, false on failure
     */
    public function updateAdminNote(int $orderId, int $companyId, string $note): bool
    {
        return $this->db->execute(
            "UPDATE orders SET admin_note = ? WHERE id = ? AND company_id = ?",
            [$note, $orderId, $companyId]
        ) !== false;
    }



    /**
     * Create a new order/reservation within an atomic database transaction.
     *
     * Executes the comprehensive booking pipeline:
     *   1. Validates customer and service inputs via Validator
     *   2. Discovers or creates guest/customer profile in users table
     *   3. Resolves single or multi-slot appointment durations including add-ons
     *   4. Acquires row-level pessimistic locks (FOR UPDATE) to prevent double-booking collisions
     *   5. Validates merchant monthly reservation quotas against billing plan tier limits
     *   6. Calculates final pricing applying user service packages, coupons, gift cards, and loyalty points
     *   7. Generates Stripe Checkout Session if upfront deposit is required
     *   8. Records legal terms acceptance in `legal_acceptances`
     *   9. Pushes appointment event to Google Calendar for staff and customer
     *
     * @param array<string, mixed> $data Reservation submission payload
     * @param int|null $userId Optional authenticated customer user ID
     * @param bool $isReschedule True if invoked internally during an order reschedule
     * @throws \Exception On validation failures, slot collisions, tier exhaustion, or payment errors
     * @return array<string, mixed> Result payload containing new order_id, prices, status, and checkout_url
     */
    public function createOrder(array $data, ?int $userId = null, bool $isReschedule = false): array
    {
        $db = $this->db;

        $validator = \App\Core\Validation\Validator::make($data, [
            'name' => 'required',
            'surname' => 'required',
            'service_id' => 'required|numeric'
        ]);

        if ($validator->fails()) {
            throw new \Exception($validator->firstError(), 422);
        }

        $first_name = trim($data['name']);
        $last_name = trim($data['surname']);
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $date = trim($data['date'] ?? '');
        $time = trim($data['time'] ?? ''); // HH:MM

        $times_raw = trim($data['times'] ?? '');
        $selected_slots = [];
        if (!empty($times_raw)) {
            $parts = array_filter(array_map('trim', explode(',', $times_raw)));
            foreach ($parts as $p) {
                $sp = explode(' ', $p);
                if (count($sp) === 2) {
                    $selected_slots[] = ['date' => $sp[0], 'time' => $sp[1]];
                }
            }
        }
        if (empty($selected_slots) && !empty($date) && !empty($time)) {
            $selected_slots[] = ['date' => $date, 'time' => $time];
        }
        if (empty($selected_slots)) {
            throw new \Exception('Nebol vybraný žiadny termín.', 400);
        }
        if (count($selected_slots) > 10) {
            throw new \Exception('Príliš veľa termínov v jednej rezervácii (max 10).', 400);
        }
        $multiplier = count($selected_slots);

        $service_id = (int) ($data['service_id'] ?? 0);
        $employee_id = isset($data['employee_id']) ? (int) $data['employee_id'] : null;
        $note = isset($data['note']) ? trim($data['note']) : null;
        $addon_ids_raw = $data['addon_ids'] ?? '';

        $addon_ids = [];
        if (!empty($addon_ids_raw)) {
            if (is_string($addon_ids_raw)) {
                $addon_ids = array_filter(array_map('intval', explode(',', $addon_ids_raw)));
            } elseif (is_array($addon_ids_raw)) {
                $addon_ids = array_filter(array_map('intval', $addon_ids_raw));
            }
        }
        $addon_ids_str = !empty($addon_ids) ? implode(',', $addon_ids) : null;

        $serviceData = $db->fetchRow("SELECT company_id, duration FROM services WHERE id = ?", [$service_id]);
        if (!$serviceData) {
            throw new \Exception('Služba nenájdená', 404);
        }
        $company_id = (int) $serviceData['company_id'];
        $durationMinutes = (int) $serviceData['duration'];

        if (!$company_id) {
            throw new \Exception('Chyba údajov firmy', 400);
        }

        $companyStatus = $db->fetchValue("SELECT subscription_status FROM companies WHERE id = ?", [$company_id]);
        if ($companyStatus === 'suspended') {
            throw new \Exception('Spoločnosť momentálne neprijíma rezervácie.', 400);
        }

        if ($employee_id !== null && $employee_id !== 0) {
            $empServiceCheck = $db->fetchValue("SELECT 1 FROM employee_services WHERE employee_id = ? AND service_id = ?", [$employee_id, $service_id]);
            if (!$empServiceCheck) {
                throw new \Exception('Vybraný pracovník neposkytuje túto službu.', 400);
            }
        }

        $addonDurationTotal = 0;
        $addonPriceTotal = 0.00;
        if (!empty($addon_ids)) {
            $placeholders = implode(',', array_fill(0, count($addon_ids), '?'));
            $params = [...$addon_ids, $company_id];
            $addInfo = $db->fetchRow("SELECT SUM(duration) as addon_time, SUM(price) as addon_sum FROM services WHERE id IN ($placeholders) AND is_addon = 1 AND company_id = ?", $params);
            if ($addInfo) {
                $addonDurationTotal = (int) $addInfo['addon_time'];
                $addonPriceTotal = (float) $addInfo['addon_sum'];
            }
        }

        $booking_mode = function_exists('get_option') ? get_option("company_{$company_id}_booking_mode", 'full') : 'full';

        if ($employee_id === 0) {
            if ($booking_mode === 'simple') {
                $employee_id = null;
            } else {
                $eligible_employees = $db->fetchAll("
                SELECT e.id 
                FROM employees e
                JOIN employee_services es ON e.id = es.employee_id
                WHERE e.company_id = ? AND es.service_id = ?
            ", [$company_id, $service_id]);

                if (empty($eligible_employees)) {
                    $employee_id = null;
                } else {
                    shuffle($eligible_employees);
                    $picked_id = null;

                    $totalDurationTmp = $durationMinutes + $addonDurationTotal;
                    $max_capacity_tmp = (int) $db->fetchValue("SELECT max_capacity FROM services WHERE id = ?", [$service_id]);
                    if ($max_capacity_tmp < 1) {
                        $max_capacity_tmp = 1;
                    }

                    foreach ($eligible_employees as $ee) {
                        $candidate_id = (int) $ee['id'];
                        $all_slots_free = true;

                        foreach ($selected_slots as $slot) {
                            $s_date = $slot['date'];
                            $s_time = $slot['time'];
                            $startTimestampTmp = strtotime("$s_date $s_time");
                            if ($startTimestampTmp < time()) {
                                $all_slots_free = false;
                                break;
                            }
                            $endTimestampTmp = $startTimestampTmp + $totalDurationTmp * 60;
                            $startTimeStrTmp = date("H:i:s", $startTimestampTmp);
                            $endTimeStrTmp = date("H:i:s", $endTimestampTmp);

                            $is_holiday = $db->fetchValue("SELECT 1 FROM holidays WHERE company_id = ? AND (employee_id IS NULL OR employee_id = ?) AND DATE(start_date) <= ? AND DATE(end_date) >= ?", [$company_id, $candidate_id, $s_date, $s_date]);
                            if ($is_holiday) {
                                $all_slots_free = false;
                                break;
                            }

                            $concurrent_bookings = $db->fetchAll("
                            SELECT a.order_id, o.service_id 
                            FROM appointments a 
                            JOIN orders o ON a.order_id = o.id
                            WHERE a.employee_id = ? 
                            AND a.date = ? 
                            AND a.start_time < ? 
                            AND a.end_time > ?
                            AND o.status NOT IN ('cancelled', 'blocked')
                        ", [$candidate_id, $s_date, $endTimeStrTmp, $startTimeStrTmp]);

                            $concurrent_count = 0;
                            $different_service_locked = false;
                            foreach ($concurrent_bookings as $cb) {
                                if ((int) $cb['service_id'] !== $service_id) {
                                    $different_service_locked = true;
                                    break;
                                }
                                $concurrent_count++;
                            }

                            if ($different_service_locked || $concurrent_count >= $max_capacity_tmp) {
                                $all_slots_free = false;
                                break;
                            }
                        }

                        if ($all_slots_free) {
                            $picked_id = $candidate_id;
                            break;
                        }
                    }

                    if (!$picked_id) {
                        throw new \Exception('Prepáčte, v tomto čase už nie je k dispozícii žiadny voľný pracovník.', 400);
                    }

                    $employee_id = $picked_id;
                }
            }
        }

        $totalDurationMinutes = $durationMinutes + $addonDurationTotal;

        // UPDATE 2 [BOOK-MULTI-001]: slots in one request are not yet in DB, so reject overlaps between them explicitly.
        $requestIntervals = array_map(static function (array $slot) use ($totalDurationMinutes): array {
            $dtStr = $slot['date'] . ' ' . $slot['time'];
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $dtStr);
            if (!$dt || $dt->format('Y-m-d H:i') !== $dtStr) {
                throw new \Exception('Neplatný formát termínu.', 400);
            }
            $start = $dt->getTimestamp();
            return ['start' => $start, 'end' => $start + $totalDurationMinutes * 60];
        }, $selected_slots);
        usort($requestIntervals, static fn (array $a, array $b): int => $a['start'] <=> $b['start']);
        for ($i = 1, $n = count($requestIntervals); $i < $n; $i++) {
            if ($requestIntervals[$i]['start'] < $requestIntervals[$i - 1]['end']) {
                throw new \Exception('Vybrané termíny sa časovo prekrývajú.', 400);
            }
        }

        $nestedTransaction = false;
        try {
            $nestedTransaction = $db->getPDO()->inTransaction();
        } catch (\Throwable $e) {
        }

        if (!$nestedTransaction) {
            $db->beginTransaction();
        }

        try {
            $auto_confirm = get_option("company_{$company_id}_auto_confirm", '1');
            $initial_status = ((string) $auto_confirm === '1') ? 'confirmed' : 'pending';

            $max_capacity = (int) $db->fetchValue("SELECT max_capacity FROM services WHERE id = ? FOR UPDATE", [$service_id]);
            if ($max_capacity < 1) {
                $max_capacity = 1;
            }

            // Lock the employee (or the company) to serialize concurrent bookings
            if ($employee_id !== null) {
                $db->fetchValue("SELECT id FROM employees WHERE id = ? FOR UPDATE", [$employee_id]);
            } else {
                $db->fetchValue("SELECT id FROM companies WHERE id = ? FOR UPDATE", [$company_id]);
            }

            $holiday_emp_id = $employee_id === null ? 0 : $employee_id;

            foreach ($selected_slots as $slot) {
                $s_date = $slot['date'];
                $s_time = $slot['time'];
                $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i', "$s_date $s_time");
                $startTimestamp = $dt->getTimestamp();
                if ($startTimestamp < time()) {
                    throw new \Exception("Nie je možné vytvoriť rezerváciu v minulosti na termín $s_date $s_time", 400);
                }

                $endTimestamp = $startTimestamp + $totalDurationMinutes * 60;
                $startTimeStr = date("H:i:s", $startTimestamp);
                $endTimeStr = date("H:i:s", $endTimestamp);

                if ($db->fetchValue("SELECT id FROM holidays WHERE company_id = ? AND (employee_id IS NULL OR employee_id = ?) AND DATE(start_date) <= ? AND DATE(end_date) >= ?", [$company_id, $holiday_emp_id, $s_date, $s_date])) {
                    throw new \Exception("Prepáčte, termín $s_date spadá pod dovolenku alebo firemný sviatok.");
                }

                $concurrent_bookings = ($employee_id === null) ? $db->fetchAll("
                        SELECT a.order_id, o.service_id 
                        FROM appointments a 
                        JOIN orders o ON a.order_id = o.id
                        WHERE a.employee_id IS NULL 
                        AND o.company_id = ?
                        AND a.date = ? 
                        AND a.start_time < ? 
                        AND a.end_time > ?
                        AND o.status NOT IN ('cancelled', 'blocked')
                        FOR UPDATE
                    ", [$company_id, $s_date, $endTimeStr, $startTimeStr]) : $db->fetchAll("
                        SELECT a.order_id, o.service_id 
                        FROM appointments a 
                        JOIN orders o ON a.order_id = o.id
                        WHERE a.employee_id = ? 
                        AND a.date = ? 
                        AND a.start_time < ? 
                        AND a.end_time > ?
                        AND o.status NOT IN ('cancelled', 'blocked')
                        FOR UPDATE
                    ", [$employee_id, $s_date, $endTimeStr, $startTimeStr]);

                $concurrent_count = 0;
                $different_service_locked = false;

                foreach ($concurrent_bookings as $cb) {
                    if ((int) $cb['service_id'] !== $service_id) {
                        $different_service_locked = true;
                        break;
                    }
                    $concurrent_count++;
                }

                if ($different_service_locked) {
                    throw new \Exception("Pracovník má v termíne $s_date $s_time inú službu.");
                }
                if ($concurrent_count >= $max_capacity) {
                    throw new \Exception("Kapacita pre termín $s_date $s_time je už naplnená.");
                }
            }

            // Enforce Tier Limit for Reservations
            $comp = $db->fetchRow("SELECT billing_plan FROM companies WHERE id = ?", [$company_id]);
            $plan = $comp['billing_plan'] ?? 'free';
            $limits = function_exists('get_tier_limits') ? get_tier_limits($plan) : ['reservations_per_month' => -1];
            $limit = $limits['reservations_per_month'] ?? -1;
            if ($limit > 0) {
                $bookedDate = $selected_slots[0]['date'];
                $bookedMonthStart = date('Y-m-01', strtotime($bookedDate));
                $bookedMonthEnd = date('Y-m-t', strtotime($bookedDate));

                $currentMonthCount = (int) $db->fetchValue("
                    SELECT COUNT(DISTINCT o.id) 
                    FROM orders o
                    JOIN appointments a ON o.id = a.order_id
                    WHERE o.company_id = ? AND a.date >= ? AND a.date <= ? AND o.status != 'cancelled'
                ", [$company_id, $bookedMonthStart, $bookedMonthEnd]);

                if ($currentMonthCount >= $limit) {
                    throw new \Exception("Dosiahli ste limit rezervácií pre váš balík ({$limit}) na vybraný mesiac. Pre viac rezervácií je potrebné navýšiť predplatné.");
                }
            }


            $servicePrice = (float) $db->fetchValue("SELECT price FROM services WHERE id = ?", [$service_id]);

            $user_package_id = isset($data['user_package_id']) && $data['user_package_id'] !== '' ? (int) $data['user_package_id'] : null;
            if ($user_package_id && $userId) {
                $up = $db->fetchRow("SELECT * FROM user_packages WHERE id = ? AND user_id = ? AND company_id = ? AND status = 'active' FOR UPDATE", [$user_package_id, $userId, $company_id]);
                if ($up) {
                    if (!empty($up['expires_at']) && strtotime((string)$up['expires_at']) < time()) {
                        $db->execute("UPDATE user_packages SET status = 'expired' WHERE id = ?", [$up['id']]);
                        $up = null;
                        $user_package_id = null;
                    }
                }

                if ($up) {
                    $qty = (int) $db->fetchValue("SELECT quantity FROM company_package_services WHERE package_id = ? AND service_id = ?", [$up['package_id'], $service_id]);
                    if ($qty > 0) {
                        $used = (int) $db->fetchValue("SELECT COUNT(id) FROM user_package_usages WHERE user_package_id = ? AND service_id = ?", [$user_package_id, $service_id]);
                        if ($used < $qty) {
                            $servicePrice = 0.00;
                        } else {
                            $user_package_id = null;
                        }
                    } else {
                        $user_package_id = null;
                    }
                } else {
                    $user_package_id = null;
                }
            } else {
                $user_package_id = null;
            }

            $totalPrice = ($servicePrice + $addonPriceTotal) * $multiplier;

            $coupon_code = isset($data['coupon_code']) ? trim($data['coupon_code']) : null;
            $discount_amount = 0.00;

            if (!empty($coupon_code)) {
                $coupon = $db->fetchRow("SELECT * FROM company_coupons WHERE company_id = ? AND code = ? AND is_active = 1 LIMIT 1", [$company_id, $coupon_code]);
                if ($coupon) {
                    $now = date('Y-m-d H:i:s');
                    $validDate = true;
                    if (!empty($coupon['starts_at']) && $coupon['starts_at'] > $now) {
                        $validDate = false;
                    }
                    if (!empty($coupon['expires_at']) && $coupon['expires_at'] < $now) {
                        $validDate = false;
                    }

                    $max_uses = (int) $coupon['max_uses'];
                    $uses_count = (int) $coupon['uses_count'];
                    $validUses = $max_uses === 0 || $uses_count < $max_uses;

                    if ($validDate && $validUses) {
                        $discount_type = $coupon['discount_type'];
                        $discount_value = (float) $coupon['discount_value'];

                        if ($discount_type === 'percent') {
                            $discount_amount = round($totalPrice * ($discount_value / 100.0), 2);
                        } elseif ($discount_type === 'fixed') {
                            $discount_amount = round(min($discount_value, $totalPrice), 2);
                        }

                        $db->execute("UPDATE company_coupons SET uses_count = uses_count + 1 WHERE id = ?", [$coupon['id']]);
                    } else {
                        $coupon_code = null;
                    }
                } else {
                    $coupon_code = null;
                }
            }
            $final_price_after_coupon = max(0.00, $totalPrice - $discount_amount);

            $gift_card_code = isset($data['gift_card_code']) ? trim($data['gift_card_code']) : null;
            $gift_card_discount = 0.00;
            $gift_card_id = null;

            if (!empty($gift_card_code) && $final_price_after_coupon > 0) {
                $gc = $db->fetchRow("SELECT * FROM gift_cards WHERE company_id = ? AND code = ? AND status = 'active' LIMIT 1 FOR UPDATE", [$company_id, $gift_card_code]);
                if ($gc) {
                    $validDate = true;
                    $nowDate = date('Y-m-d');
                    if (!empty($gc['expires_at']) && $gc['expires_at'] < $nowDate) {
                        $validDate = false;
                        $db->execute("UPDATE gift_cards SET status = 'expired' WHERE id = ?", [$gc['id']]);
                    }

                    if ($validDate && $gc['remaining_balance'] > 0) {
                        $gift_card_id = $gc['id'];
                        $gift_card_discount = min((float)$gc['remaining_balance'], $final_price_after_coupon);

                        $new_balance = (float)$gc['remaining_balance'] - $gift_card_discount;
                        $new_status = ($new_balance <= 0) ? 'depleted' : 'active';

                        $db->execute("UPDATE gift_cards SET remaining_balance = ?, status = ? WHERE id = ?", [$new_balance, $new_status, $gc['id']]);
                    } else {
                        $gift_card_code = null;
                    }
                } else {
                    $gift_card_code = null;
                }
            }

            $final_price = max(0.00, $final_price_after_coupon - $gift_card_discount);

            $loyalty_points_used = 0;
            $loyalty_discount = 0.00;

            if (!empty($data['loyalty_points']) && (int)$data['loyalty_points'] > 0 && $final_price > 0 && $userId) {
                $points_to_use = (int)$data['loyalty_points'];
                $loyalty_settings = LoyaltyService::getSettings($company_id);

                if ($loyalty_settings && $loyalty_settings['is_active']) {
                    $min_points = (int)$loyalty_settings['min_points_to_redeem'];
                    $discount_per_point = (float)$loyalty_settings['discount_per_point'];

                    if ($points_to_use >= $min_points) {
                        $current_balance = LoyaltyService::getBalance($userId, $company_id);
                        if ($points_to_use <= $current_balance) {
                            $max_discount_possible = $points_to_use * $discount_per_point;

                            $loyalty_discount = min($max_discount_possible, $final_price);
                            $loyalty_points_used = (int)ceil($loyalty_discount / $discount_per_point);

                            $final_price = max(0.00, $final_price - $loyalty_discount);
                            // We can add it to the generic discount_amount to keep things simple
                            $discount_amount += $loyalty_discount;
                        }
                    }
                }
            }

            $require_deposit = (string) get_option("company_{$company_id}_require_deposit", '0') === '1';
            $deposit_percent = (float) get_option("company_{$company_id}_deposit_percent", '20');
            $deposit_amount = 0.00;
            $stripe_payment_intent = null;
            $client_secret = null;

            if ($require_deposit && $final_price > 0 && !$isReschedule) {
                $deposit_amount = round($final_price * ($deposit_percent / 100), 2);
                $initial_status = 'pending_payment';
            }

            $db->execute(
                "INSERT INTO orders (first_name, last_name, email, phone, service_id, user_id, company_id, note, addon_ids, status, coupon_code, discount_amount, final_price, deposit_amount, stripe_payment_intent, gift_card_id, gift_card_amount) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$first_name, $last_name, $email, $phone, $service_id, $userId, $company_id, $note, $addon_ids_str, $initial_status, $coupon_code, $discount_amount, $final_price, $deposit_amount, $stripe_payment_intent, $gift_card_id, $gift_card_discount]
            );
            $new_order_id = (int) $db->lastInsertId();

            if ($require_deposit && $final_price > 0 && !$isReschedule) {
                $stripe_sec = get_option("company_{$company_id}_stripe_sec", '');
                if ($stripe_sec) {
                    $domain = "https://" . get_option("company_{$company_id}_subdomain", 'www') . "." . APP_DOMAIN;
                    $success_url = "$domain/verify_payment?session_id={CHECKOUT_SESSION_ID}&order_id=$new_order_id";
                    $cancel_url = "$domain/booking?company=$company_id";
                    $currency = strtolower(get_option("company_{$company_id}_currency", 'eur'));

                    $stripeService = new \App\Services\Payment\StripeService($stripe_sec);
                    $checkout_url = $stripeService->createCheckoutSession(
                        [[
                            'price_data' => [
                                'currency' => $currency,
                                'product_data' => ['name' => "Záloha za rezerváciu (Služba: $service_id)"],
                                'unit_amount' => (int) round($deposit_amount * 100),
                            ],
                            'quantity' => 1,
                        ]],
                        $success_url,
                        $cancel_url,
                        [
                            'client_reference_id' => $new_order_id,
                            'customer_email' => $email,
                            'metadata' => ['company_id' => $company_id, 'order_id' => $new_order_id],
                        ]
                    );

                    if (!$checkout_url) {
                        throw new \Exception('Chyba pri vytváraní platby (Stripe).');
                    }
                } else {
                    throw new \Exception('Firma nemá správne nastavený Stripe.');
                }
            }

            if ($gift_card_id && !$isReschedule) {
                $db->execute("INSERT INTO gift_card_logs (gift_card_id, order_id, amount_used) VALUES (?, ?, ?)", [$gift_card_id, $new_order_id, $gift_card_discount]);
            }

            if ($user_package_id && !$isReschedule) {
                $db->execute("INSERT INTO user_package_usages (user_package_id, service_id, order_id, used_at) VALUES (?, ?, ?, ?)", [$user_package_id, $service_id, $new_order_id, date('Y-m-d H:i:s')]);
                $upu_id = $db->lastInsertId();
                $db->execute("UPDATE orders SET user_package_usage_id = ? WHERE id = ?", [$upu_id, $new_order_id]);
            }

            if ($loyalty_points_used > 0 && !$isReschedule) {
                LoyaltyService::redeemPoints($userId, $company_id, $loyalty_points_used, $new_order_id);
            }

            $startTimestamp = 0;
            $startTimeStr = '';
            $endTimeStr = '';

            foreach ($selected_slots as $slot) {
                $s_date = $slot['date'];
                $s_time = $slot['time'];
                $startTimestamp = strtotime("$s_date $s_time");
                $endTimestamp = $startTimestamp + $totalDurationMinutes * 60;
                $startTimeStr = date("H:i:s", $startTimestamp);
                $endTimeStr = date("H:i:s", $endTimestamp);

                if ($employee_id === null) {
                    $db->execute(
                        "INSERT INTO appointments (order_id, date, start_time, end_time) VALUES (?, ?, ?, ?)",
                        [$new_order_id, $s_date, $startTimeStr, $endTimeStr]
                    );
                } else {
                    $db->execute(
                        "INSERT INTO appointments (employee_id, order_id, date, start_time, end_time) VALUES (?, ?, ?, ?, ?)",
                        [$employee_id, $new_order_id, $s_date, $startTimeStr, $endTimeStr]
                    );
                }
            }
            \App\Services\LegalAcceptanceService::recordAcceptance(
                $userId ? (int)$userId : null,
                $company_id ? (int)$company_id : null,
                'reservations',
                "booking_order_{$new_order_id}",
                $new_order_id,
                $initial_status
            );

            if (!$nestedTransaction) {
                $db->commit();
            }

            try {
                $ns = new \App\Services\NotificationService($this->db);
                $ns->sendToCompany((int)$company_id, 'Nová rezervácia', "Zákazník {$first_name} {$last_name} vytvoril novú rezerváciu.", 'reservation_new', '/admin/reservations');
            } catch (\Throwable $e) {
            }

            if ($initial_status !== 'pending_payment' && !$isReschedule) {
                LoyaltyService::awardPointsForOrder($new_order_id);
            }

            // --- GOOGLE CALENDAR SYNC (PUSH) ---
            try {
                $svcName = $db->fetchValue("SELECT name FROM services WHERE id = ?", [$service_id]);
                $gcalParams = [
                    'id' => $new_order_id,
                    'client_name' => "$first_name $last_name",
                    'client_phone' => $phone,
                    'service_name' => $svcName ?: 'Rezervácia',
                    'start_time' => "$date $startTimeStr",
                    'end_time' => "$date $endTimeStr",
                ];

                if ($employee_id) {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->pushReservation((int)$employee_id, $gcalParams, 'employee');
                }

                if ($userId) {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->pushReservation((int)$userId, $gcalParams, 'user');
                }
            } catch (\Throwable $e) {
            }
            return [
                'order_id' => $new_order_id,
                'email' => $email,
                'first_name' => $first_name,
                'company_id' => $company_id,
                'service_id' => $service_id,
                'employee_id' => $employee_id,
                'date' => $date,
                'start_time' => $startTimeStr,
                'total_price' => $totalPrice,
                'final_price' => $final_price,
                'discount_amount' => $discount_amount,
                'coupon_code' => $coupon_code,
                'initial_status' => $initial_status,
                'start_timestamp' => $startTimestamp,
                'checkout_url' => $checkout_url ?? null,
                'deposit_amount' => $deposit_amount,
                'require_deposit' => $require_deposit
            ];
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

}
