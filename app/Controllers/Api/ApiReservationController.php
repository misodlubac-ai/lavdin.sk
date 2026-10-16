<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Mail;
use App\Models\Booking;
use App\Models\Order;
use App\Core\Classes\Database;
use Throwable;

use function count;
use function defined;
use function in_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Reservation & Booking Lifecycle API Controller handling slot calculation, calendar availability,
 * order creation, rescheduling, cancellations, ICS calendar exports, and waitlist management.
 *
 * Depends on:
 * - `App\Models\Booking`, `App\Models\Order`, `App\Core\Classes\Database`, `App\Core\Mail`
 * - `App\Core\Http\Request`, `App\Core\Http\Response`
 * - Tables: `orders`, `appointments`, `waitlists`, `tenant_page_views`, `companies`, `services`
 */
class ApiReservationController extends \App\Core\Classes\BaseController
{
    /**
     * Cancel a reservation (User action)
     */
    public function cancel(Request $request): Response
    {
        $this->requireCsrf();
        $userId = $this->requireAuth();

        $reservationId = (int) $request->post('reservation_id', 0);
        if (!$reservationId) {
            return Response::json(['success' => false, 'message' => 'Chýbajúci parameter reservation_id'], 400);
        }

        // The frontend sends appointments.id (from Client::getReservations which selects t.id).
        // We need to resolve it to orders.id for cancelByUser().
        $db = $this->container->get(Database::class);
        $orderId = (int) $db->fetchValue(
            "SELECT o.id FROM orders o JOIN appointments t ON t.order_id = o.id WHERE t.id = ? AND o.user_id = ?",
            [$reservationId, $userId]
        );

        if (!$orderId) {
            // Fallback: maybe reservation_id is already an order ID (e.g. from a different caller)
            $orderCheck = $db->fetchValue("SELECT id FROM orders WHERE id = ? AND user_id = ?", [$reservationId, $userId]);
            if ($orderCheck) {
                $orderId = (int) $orderCheck;
            } else {
                log_action("Cancel blocked (Not found)", $userId, ["reservation_id" => $reservationId]);
                return Response::json(['success' => false, 'message' => 'Rezervácia nebola nájdená alebo už bola zrušená.'], 404);
            }
        }

        try {
            $this->container->get(Booking::class)->cancelByUser($orderId, $userId);
            log_action("Cancel - Success", $userId, ["reservation_id" => $reservationId, "order_id" => $orderId]);
            return Response::json(['success' => true, 'message' => 'Rezervácia bola úspešne zrušená']);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            if ($e->getMessage() === "Unauthorized") {
                log_action("Cancel blocked (Ownership mismatch)", $userId, ["reservation_id" => $reservationId, "order_id" => $orderId]);
                return Response::json(['success' => false, 'message' => 'Nemáte oprávnenie zrušiť túto rezerváciu.'], 403);
            } elseif ($e->getMessage() === "Not Found") {
                log_action("Cancel blocked (Not found)", $userId, ["reservation_id" => $reservationId, "order_id" => $orderId]);
                return Response::json(['success' => false, 'message' => 'Rezervácia nebola nájdená alebo už bola zrušená.'], 404);
            } else {
                log_action("Cancel - Failed", $userId, ["reservation_id" => $reservationId, "order_id" => $orderId, "error" => $e->getMessage()]);
                return Response::json(['success' => false, 'message' => 'Nepodarilo sa zrušiť rezerváciu.'], 500);
            }
        }
    }

    /**
     * Reschedules an existing customer reservation to a new date and time (`Booking::rescheduleByUser()`).
     *
     * @param Request $request
     * @return Response
     */
    public function reschedule(Request $request): Response
    {
        $this->requireCsrf();
        $userId = $this->requireAuth();

        $input = $request->all();
        $reservationId = (int) ($input['reservation_id'] ?? 0);
        $newDate = trim($input['date'] ?? '');
        $newTime = trim($input['time'] ?? '');

        if (!$reservationId || !$newDate || !$newTime) {
            return Response::json(['success' => false, 'message' => 'Chýbajúce parametre'], 400);
        }

        $db = $this->container->get(Database::class);
        $orderId = (int) $db->fetchValue(
            "SELECT o.id FROM orders o LEFT JOIN appointments t ON t.order_id = o.id WHERE (t.id = ? OR o.id = ?) AND o.user_id = ? LIMIT 1",
            [$reservationId, $reservationId, $userId]
        );

        if (!$orderId) {
            return Response::json(['success' => false, 'message' => 'Rezervácia nebola nájdená.'], 404);
        }

        try {
            $result = $this->container->get(Booking::class)->rescheduleByUser($orderId, $userId, $newDate, $newTime);
            return Response::json(['success' => true, 'message' => 'Rezervácia bola úspešne preplánovaná.', 'new_order_id' => $result]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            return Response::json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Delete a reservation completely (Admin/Superadmin action)
     */
    public function delete(Request $request): Response
    {
        $this->requireCsrf();
        $this->requirePermission('manage_reservations');

        $role = $_SESSION['role'] ?? '';

        $orderId = (int) $request->post('order_id', 0);
        if (!$orderId) {
            return Response::json(['success' => false, 'message' => 'Missing order ID'], 400);
        }

        $orderCompanyId = Order::getCompanyId($orderId);
        if ($orderCompanyId != ($_SESSION['company_id'] ?? 0) && $role !== 'superadmin') {
            return Response::json(['success' => false, 'message' => 'Access denied to this order'], 403);
        }

        if ($this->container->get(Booking::class)->delete($orderId)) {
            return Response::json(['success' => true, 'data' => ['message' => 'Reservation deleted successfully']]);
        } else {
            return Response::json(['success' => false, 'message' => 'Failed to delete reservation'], 500);
        }
    }

    /**
     * Update reservation status (Admin/Employee action)
     */
    public function updateStatus(): void
    {
        $this->requireMethod('POST');
        // CSRF handled globally for regular admin posts, but let's be explicit
        $this->requireCsrf();
        $this->requirePermission('manage_reservations');

        $role = $_SESSION['role'] ?? '';

        $orderId = (int) (request()->post('order_id') ?? 0);
        $status = trim(request()->post('status') ?? '');

        $allowedStatuses = ['confirmed', 'cancelled', 'pending', 'completed', 'no_show', 'paid'];
        if (!$orderId || !in_array($status, $allowedStatuses, true)) {
            $this->jsonResponse(false, [], 'Missing or invalid parameters', 400);
        }

        $orderCompanyId = $this->container->get(Booking::class)->getCompanyId($orderId);
        if ($orderCompanyId != ($_SESSION['company_id'] ?? 0) && $role !== 'superadmin') {
            $this->jsonResponse(false, [], 'Access denied to this order', 403);
        }

        if ($this->container->get(Booking::class)->updateStatusAndNotify($orderId, $status)) {
            $this->jsonResponse(true, ['message' => 'Status updated successfully']);
        } else {
            $this->jsonResponse(false, [], 'Failed to update status', 500);
        }
    }

    /**
     * Create a reservation for a Company (Deprecated)
     */
    public function companyCreate(): void
    {
        $this->requireMethod('POST');
        $this->jsonResponse(false, [], 'Tento endpoint bol ukončený. Použite štandardný rezervačný systém.', 410);
    }

    /**
     * Update a reservation for a Company
     */
    public function companyUpdate(): void
    {
        $this->requireMethod('POST');
        header('Content-Type: application/json');

        $userId = $this->requireAuth();
        $this->requirePermission('manage_reservations');

        $input = $GLOBALS['JSON_INPUT'] ?? ($GLOBALS['JSON_INPUT'] ?? json_decode($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"), true)) ?? [];
        $token = $input['csrf_token'] ?? '';
        if (empty($token) || !verify_csrf_token($token)) {
            $this->jsonResponse(false, [], 'CSRF verification failed.', 403);
        }

        $reservationId = (int) ($input['reservation_id'] ?? 0);
        $status = $input['status'] ?? '';
        $note = $input['note'] ?? null;

        if (!$reservationId || empty($status)) {
            $this->jsonResponse(false, [], 'Chýbajú povinné údaje.', 400);
        }

        $db = $this->container->get(Database::class);
        $companyId = (int) $db->fetchValue("SELECT company_id FROM users WHERE id = ?", [$userId]);

        if (!$companyId) {
            $this->jsonResponse(false, [], 'Profil nebol nájdený.', 404);
        }

        $booking = $this->container->get(Booking::class);
        $ownerCheck = $booking->getCompanyId($reservationId);
        if ($ownerCheck !== $companyId) {
            $this->jsonResponse(false, [], 'Nemáte oprávnenie.', 403);
        }

        $result = $booking->updateStatusAndNotify($reservationId, $status);
        if ($note !== null && $result) {
            $booking->updateAdminNote($reservationId, $companyId, (string)$note);
        }

        if ($result) {
            $this->jsonResponse(true);
        } else {
            $this->jsonResponse(false, [], 'Nepodarilo sa aktualizovať stav.', 500);
        }
    }

    /**
     * Helper to send notification email to company
     */
    private function sendCompanyNotificationEmail(string $email, string $name, array $input): void
    {
        $companySubject = "Nová rezervácia od: $name";
        $companyContent = "
            <div class='badge' style='background: #dbeafe; color: #1e40af; padding: 4px 12px; border-radius: 5px; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 15px; display: inline-block;'>Nová požiadavka</div>
            <p>Dobrý deň,</p>
            <p>Máte novú požiadavku na rezerváciu od zákazníka <strong>" . htmlspecialchars($name) . "</strong>.</p>
            
            <div style='background: #f8fafc; padding: 20px; border-radius: 5px; margin: 20px 0;'>
                <p style='margin: 5px 0;'><strong>Zákazník:</strong> " . htmlspecialchars($name) . "</p>
                " . (!empty($input['customer_email']) ? "<p style='margin: 5px 0;'><strong>Email:</strong> " . htmlspecialchars($input['customer_email']) . "</p>" : "") . "
                " . (!empty($input['customer_phone']) ? "<p style='margin: 5px 0;'><strong>Telefón:</strong> " . htmlspecialchars($input['customer_phone']) . "</p>" : "") . "
                " . (!empty($input['preferred_date']) ? "<p style='margin: 5px 0;'><strong>Preferovaný dátum:</strong> " . htmlspecialchars($input['preferred_date']) . "</p>" : "") . "
                " . (!empty($input['preferred_time']) ? "<p style='margin: 5px 0;'><strong>Preferovaný čas:</strong> " . htmlspecialchars($input['preferred_time']) . "</p>" : "") . "
                " . (!empty($input['message']) ? "<p style='margin: 5px 0; margin-top: 10px;'><strong>Správa:</strong><br>" . nl2br(htmlspecialchars($input['message'])) . "</p>" : "") . "
            </div>
            
            <p>Pre správu rezervácií sa prihláste do systému.</p>
        ";

        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
        $hostUrl = "$protocol://" . APP_DOMAIN;

        $companyTemplate = Mail::getTemplate($companySubject, "Nová rezervácia", $companyContent, "Zobraziť systém", "$hostUrl/login");
        Mail::send($email, $companySubject, $companyTemplate, true);
    }

    /**
     * Sends a lightweight reservation inquiry notification email directly to a company's contact address.
     *
     * @return void
     */
    public function companyCreateReservation(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $input = ($GLOBALS['JSON_INPUT'] ?? json_decode($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"), true)) ?? request()->getPostArray();

        $company_id = (int)($input['company_id'] ?? 0);
        $customer_name = trim($input['customer_name'] ?? '');

        if (!$company_id || empty($customer_name)) {
            $this->jsonResponse(false, [], 'Chýbajúce povinné údaje.', 400);
        }

        try {
            $db = Database::getInstance();
            $company = $db->fetchRow("SELECT name, email, contact_email FROM companies WHERE id = ?", [$company_id]);

            if (!$company) {
                $this->jsonResponse(false, [], 'Prevádzka neexistuje.', 404);
            }

            $emailTo = !empty($company['contact_email']) ? $company['contact_email'] : $company['email'];

            if (!empty($emailTo)) {
                $this->sendCompanyNotificationEmail($emailTo, $customer_name, $input);
            }

            $this->jsonResponse(true, [], 'Požiadavka bola úspešne odoslaná.');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@companyCreateReservation: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Nastala chyba pri odosielaní požiadavky.', 500);
        }
    }

    /**
     * Computes available booking time slots for a given company, service, employee, and date (`Booking::getAvailableSlots()`).
     *
     * @return void
     */
    public function availableSlots(): void
    {
        $this->requireMethod('GET');

        try {
            $params = request()->getQueryArray();
            if (!empty($params['company_id'])) {
                $session_id = session_id() ?: '';
                $this->container->get(Database::class)->query("INSERT INTO tenant_page_views (company_id, session_id, type) VALUES (?, ?, 'slot')", [$params['company_id'], $session_id]);
            }
        } catch (\Exception $e) {
        }

        try {
            $slots = $this->container->get(Booking::class)->getAvailableSlots(request()->getQueryArray());
            $this->jsonResponse(true, ['slots' => $slots]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@availableSlots: " . $e->getMessage());
            $code = $e->getCode() ?: 500;
            $this->jsonResponse(false, [], $e->getMessage(), $code);
        }
    }

    /**
     * Computes monthly day-by-day booking availability for the calendar widget (`Booking::getCalendarAvailability()`).
     *
     * @return void
     */
    public function calendarAvailability(): void
    {
        $this->requireMethod('GET');

        $params = request()->getQueryArray();
        if (!isset($params['company_id']) && isset($_SESSION['company_id'])) {
            $params['company_id'] = $_SESSION['company_id'];
        }
        $params['is_superadmin'] = ($_SESSION['role'] ?? '') === 'superadmin';

        try {
            if (!empty($params['company_id'])) {
                $session_id = session_id() ?: '';
                $this->container->get(Database::class)->query("INSERT INTO tenant_page_views (company_id, session_id, type) VALUES (?, ?, 'slot')", [$params['company_id'], $session_id]);
            }
        } catch (\Exception $e) {
        }

        try {
            $data = $this->container->get(Booking::class)->getCalendarAvailability($params);
            $this->jsonResponse(true, [
                'debug_busy_days' => $data['debug_busy_days'],
                'data' => [
                    'month' => $data['month'],
                    'year' => $data['year'],
                    'days' => $data['days'],
                    'is_fully_booked' => $data['is_fully_booked']
                ]
            ]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@calendarAvailability: " . $e->getMessage());
            $code = $e->getCode();
            $http_code = (is_numeric($code) && $code >= 100 && $code < 600) ? (int)$code : 500;
            $this->jsonResponse(false, [], $e->getMessage(), $http_code);
        }
    }

    /**
     * Fetches all reservations scheduled for a specific `YYYY-MM-DD` date (`Booking::getByDate()`).
     *
     * @return void
     */
    public function byDate(): void
    {
        $this->requireMethod('GET');
        $this->requirePermission('manage_reservations');

        $role = $_SESSION['role'] ?? '';

        $company_id = request()->has('company_id') ? (int) request()->get('company_id') : (isset($_SESSION['company_id']) ? (int) $_SESSION['company_id'] : null);
        $date = request()->get('date') ?? null;
        $is_superadmin = $role === 'superadmin';

        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->jsonResponse(false, [], 'Invalid or missing date. Format: YYYY-MM-DD', 400);
        }

        try {
            $reservations = $this->container->get(Booking::class)->getByDate($date, $is_superadmin ? null : $company_id, $is_superadmin);

            $formatted_reservations = [];
            foreach ($reservations as $r) {
                $formatted_reservations[] = [
                    'id' => $r['order_id'],
                    'client_name' => htmlspecialchars($r['first_name'] . ' ' . $r['last_name']),
                    'service' => htmlspecialchars($r['service_name']) . ($is_superadmin ? " (" . htmlspecialchars($r['company_name'] ?? 'Neznáma firma') . ")" : ""),
                    'time' => substr($r['start_time'], 0, 5),
                    'status' => $r['status']
                ];
            }

            $this->jsonResponse(true, [
                'date' => $date,
                'data' => $formatted_reservations
            ]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@byDate: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Server error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Returns the count of pending reservations for the admin badge counter (`Booking::getPendingCount()`).
     *
     * @return void
     */
    public function total(): void
    {
        $this->requireMethod('GET');
        $this->requirePermission('manage_reservations');

        $role = $_SESSION['role'] ?? '';

        $company_id = $_SESSION['company_id'] ?? 0;
        $is_super = $role === 'superadmin';
        session_write_close();

        try {
            $total_reservations = $this->container->get(Booking::class)->getPendingCount($company_id, $is_super);

            $this->jsonResponse(true, ['count' => $total_reservations]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@total: " . $e->getMessage());
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Fetches all reservations belonging to the authenticated customer (`Booking::getByUser()`).
     *
     * @return void
     */
    public function myReservations(): void
    {
        $this->requireMethod('GET');
        $userId = $this->requireAuth();

        try {
            $reservations = $this->container->get(Booking::class)->getByUser($userId);
            log_action("Reservations - Fetched", $userId, ["count" => count($reservations)]);
            $this->jsonResponse(true, $reservations);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@myReservations: " . $e->getMessage());
            log_action("Reservations - Error", $userId, ["error" => $e->getMessage()]);
            $this->jsonResponse(false, [], "Chyba pri načítaní rezervácií.", 500);
        }
    }

    /**
     * Creates a new service booking order (`Booking::createOrder()`).
     *
     * @param Request $request
     * @return Response
     */
    public function createOrder(Request $request): Response
    {
        $this->requireCsrf();
        $input = $request->all();

        if (!$input) {
            return Response::json(['success' => false, 'message' => 'Invalid input'], 400);
        }

        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        try {
            // Eventually this will call Order::createReservation($input, $userId)
            // but for now it leverages the existing trait logic via Booking container
            $result = $this->container->get(Booking::class)->createOrder($input, $userId);

            if (function_exists('dashboard_log')) {
                $company_id = $input['company_id'] ?? 0;
                $email = $input['email'] ?? '';
                $service_id = $input['service_id'] ?? 0;
                dashboard_log("Reservation created: [Company ID: $company_id] [Service ID: $service_id] [Email: $email]", "reservation");
            }

            return Response::json(['success' => true, 'data' => $result, 'message' => 'Rezervácia bola úspešne vytvorená.']);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            return Response::json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Registers a participant spot for a scheduled group event (`Booking::reserveEvent()`).
     *
     * @param Request $request
     * @return Response
     */
    public function reserveEvent(Request $request): Response
    {
        $this->requireCsrf();
        $input = $request->all();
        if (!$input) {
            return Response::json(['success' => false, 'message' => 'Invalid input'], 400);
        }

        $input['user_id'] = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        try {
            $this->container->get(Booking::class)->reserveEvent($input);

            if (function_exists('dashboard_log')) {
                $event_id = $input['event_id'] ?? 0;
                $email = $input['email'] ?? '';
                $user_id = $input['user_id'] ?? 'Guest';
                dashboard_log("Event Reservation: [Event ID: $event_id] [Email: $email] [User ID: $user_id]", "event");
            }

            return Response::json(['success' => true]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            return Response::json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Updates the internal admin note on a reservation order (`Booking::updateAdminNote()`).
     *
     * @param Request $request
     * @return Response
     */
    public function updateNote(Request $request): Response
    {
        $this->requirePermission('manage_reservations');
        $this->requireCsrf();

        $role = $_SESSION['role'] ?? '';
        $company_id = (int) ($_SESSION['company_id'] ?? 0);
        $order_id = (int) $request->post('order_id', 0);
        $note = trim($request->post('note', ''));

        if (!$company_id || !$order_id) {
            return Response::json(['success' => false, 'message' => "Chýbajúce parametre."], 400);
        }

        try {
            if ($this->container->get(Booking::class)->updateAdminNote($order_id, $company_id, $note)) {
                return Response::json(['success' => true, 'message' => "Poznámka rezervácie bola uložená."]);
            } else {
                return Response::json(['success' => false, 'message' => "Nepodarilo sa uložiť poznámku."], 500);
            }
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@updateNote: " . $e->getMessage());
            return Response::json(['success' => false, 'message' => "Chyba na serveri"], 500);
        }
    }

    /**
     * Generates and streams an iCalendar (`.ics`) file download for a customer's reservation.
     *
     * @param Request $request
     * @return void
     */
    public function downloadIcs(Request $request)
    {
        $userId = $this->requireAuth();
        $order_id = (int) ($request->get('id', 0) ?: $request->get('order_id', 0));
        if (!$order_id) {
            die("Chýbajúce ID objednávky.");
        }

        $row = $this->container->get(Booking::class)->getOrderForICS($order_id, $userId);

        if (!$row) {
            die("Objednávka nenájdená.");
        }

        $empName = trim(($row['emp_fname'] ?? '') . ' ' . ($row['emp_lname'] ?? ''));
        if (empty($empName)) {
            $empName = "Pracovník";
        }

        $startTimestamp = strtotime($row['date'] . ' ' . $row['start_time']);
        $endTimestamp = strtotime($row['date'] . ' ' . $row['end_time']);

        $icsData = [
            'summary' => "Rezervácia: " . $row['svc_name'],
            'description' => "Rezervácia u " . $row['comp_name'] . "\nSlužba: " . $row['svc_name'] . "\nPracovník: " . $empName,
            'start' => $startTimestamp,
            'end' => $endTimestamp,
            'uid' => "rev-$order_id-" . time()
        ];

        $icsContent = generate_ics_content($icsData);

        header('Content-Type: text/calendar; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"rezervacia-$order_id.ics\"");
        echo $icsContent;
        exit;
    }

    /**
     * Adds a customer to the booking waitlist (`waitlists` table) for a desired service and date.
     *
     * @param Request $request
     * @return Response
     */
    public function joinWaitlist(Request $request): Response
    {
        $input = $request->all();

        if (!$input) {
            return Response::json(['success' => false, 'message' => 'Invalid input'], 400);
        }

        $company_id = (int) ($input['company_id'] ?? 0);
        $service_id = (int) ($input['service_id'] ?? 0);
        $date = trim($input['date'] ?? '');
        $client_name = trim($input['client_name'] ?? '');
        $client_email = trim($input['client_email'] ?? '');
        $client_phone = trim($input['client_phone'] ?? '');
        $time_preference = trim($input['time_preference'] ?? '');

        if (!$company_id || !$service_id || !$date || !$client_name || !$client_email) {
            return Response::json(['success' => false, 'message' => 'Chýbajú povinné údaje.'], 400);
        }

        try {
            $db = $this->container->get(Database::class);
            $db->execute(
                "INSERT INTO waitlists (company_id, service_id, date, time_preference, client_name, client_email, client_phone, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'waiting')",
                [$company_id, $service_id, $date, $time_preference, $client_name, $client_email, $client_phone]
            );
            return Response::json(['success' => true, 'message' => 'Boli ste úspešne pridaný na čakaciu listinu.']);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@joinWaitlist: " . $e->getMessage());
            return Response::json(['success' => false, 'message' => 'Nastala chyba pri pridávaní na čakaciu listinu.'], 500);
        }
    }

    /**
     * Marks a waitlist entry as notified and sends an email alert to the waiting customer that a slot opened up.
     *
     * @param Request $request
     * @return Response
     */
    public function notifyWaitlist(Request $request): Response
    {
        $this->requireCsrf();
        $this->requirePermission('manage_reservations');

        $role = $_SESSION['role'] ?? '';
        $company_id = (int) ($_SESSION['company_id'] ?? 0);

        $waitlist_id = (int) $request->post('waitlist_id', 0);
        if (!$waitlist_id) {
            return Response::json(['success' => false, 'message' => 'Chýbajúci parameter'], 400);
        }

        try {
            $db = $this->container->get(Database::class);
            $waitlist = $db->fetchRow(
                "SELECT w.*, w.client_email, w.client_name 
                 FROM waitlists w 
                 WHERE w.id = ?",
                [$waitlist_id]
            );
            if (!$waitlist) {
                return Response::json(['success' => false, 'message' => 'Záznam nenájdený.'], 404);
            }
            if ($waitlist['company_id'] !== $company_id && $role !== 'superadmin') {
                return Response::json(['success' => false, 'message' => 'Nemáte oprávnenie.'], 403);
            }

            $db->execute("UPDATE waitlists SET status = 'notified' WHERE id = ?", [$waitlist_id]);

            // Notify logic
            $company = $db->fetchRow("SELECT name, subdomain FROM companies WHERE id = ?", [$waitlist['company_id']]);
            $service = $db->fetchRow("SELECT name FROM services WHERE id = ?", [$waitlist['service_id']]);

            $subject = "Uvoľnil sa termín: " . ($service['name'] ?? 'Služba');
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
            $url = "$protocol://" . ($company['subdomain'] ?? 'www') . "." . APP_DOMAIN . "/booking";

            $email = $waitlist['client_email'] ?? '';
            $name = $waitlist['client_name'] ?? '';

            if (!empty($email)) {
                $content = "<p>Dobrý deň " . htmlspecialchars($name ?? 'zákazník') . ",</p>";
                $content .= "<p>S radosťou vám oznamujeme, že pre vami požadovaný termín (<strong>" . date('d.m.Y', strtotime($waitlist['date'])) . "</strong>) sa u nás uvoľnilo miesto.</p>";
                $content .= "<p>Kliknite na tlačidlo nižšie pre vytvorenie rezervácie, kým je termín stále voľný.</p>";

                $template = Mail::getTemplate($subject, "Máme voľný termín!", $content, "Rezervovať teraz", $url);
                Mail::send($email, $subject, $template, true);
            }

            return Response::json(['success' => true, 'message' => 'Zákazník bol úspešne informovaný.']);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@notifyWaitlist: " . $e->getMessage());
            return Response::json(['success' => false, 'message' => 'Nastala chyba pri odosielaní notifikácie.'], 500);
        }
    }

    /**
     * Deletes an entry from the company's booking waitlist (`waitlists` table).
     *
     * @param Request $request
     * @return Response
     */
    public function deleteWaitlist(Request $request): Response
    {
        $this->requireCsrf();
        $this->requirePermission('manage_reservations');

        $role = $_SESSION['role'] ?? '';
        $company_id = (int) ($_SESSION['company_id'] ?? 0);

        $waitlist_id = (int) $request->post('waitlist_id', 0);
        if (!$waitlist_id) {
            return Response::json(['success' => false, 'message' => 'Chýbajúci parameter'], 400);
        }

        try {
            $db = $this->container->get(Database::class);
            $waitlist = $db->fetchRow("SELECT company_id FROM waitlists WHERE id = ?", [$waitlist_id]);
            if (!$waitlist) {
                return Response::json(['success' => false, 'message' => 'Záznam nenájdený.'], 404);
            }
            if ($waitlist['company_id'] !== $company_id && $role !== 'superadmin') {
                return Response::json(['success' => false, 'message' => 'Nemáte oprávnenie.'], 403);
            }

            $db->execute("DELETE FROM waitlists WHERE id = ?", [$waitlist_id]);
            return Response::json(['success' => true, 'message' => 'Záznam bol vymazaný z čakacej listiny.']);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ReservationController@deleteWaitlist: " . $e->getMessage());
            return Response::json(['success' => false, 'message' => 'Nastala chyba pri mazaní.'], 500);
        }
    }
}
