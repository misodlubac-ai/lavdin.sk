<?php

namespace App\Controllers\User;

use App\Services\Reservation\ReservationService;
use App\Core\Classes\Database;
use Exception;
use App\Core\Classes\View;

/**
 * HMAC Token-Secured Reservation Cancellation Controller
 *
 * Allows customers to cancel pending or confirmed appointments directly via secure,
 * tamper-proof HMAC-SHA256 tokens sent in confirmation emails, without requiring an
 * active login session.
 *
 * HTTP Routing Paths:
 * - ANY /user/cancel_reservation
 * - ANY /cancel-reservation
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Cryptographic verification of email and order_id via hash_hmac with APP_SECRET
 * - Timing-attack resistant signature comparison via hash_equals()
 * - Protects cancellation state mutations against unauthorized tampering
 *
 * Downstream Dependencies:
 * - App\Services\Reservation\ReservationService: Cancels appointment, frees calendar slot, notifies tenant
 * - App\Core\Classes\Database: Underlying database transaction connection
 * - App\Core\Classes\View: Renders 'User/cancel-reservation'
 */
class UserCancelReservationController
{
    /**
     * Verifies cryptographic cancellation token and executes appointment cancellation.
     *
     * Validates order_id, email, and HMAC signature from query parameters.
     * Upon confirmation via POST, calls ReservationService::cancelReservation(), logs the
     * audit event, and dispatches the cancellation confirmation view.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Routes: /user/cancel_reservation, /cancel-reservation
     * View Template: app/Views/User/cancel-reservation.php
     *
     * @return void
     * @throws \App\Core\Exceptions\HttpResponseException On response termination
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'cancel-reservation';

        $page_title = "Zrušenie rezervácie - Lavdin";

        $order_id = request()->has('order_id') ? (int) request()->get('order_id') : 0;
        $email = request()->has('email') ? trim(request()->get('email')) : '';
        $token = request()->has('token') ? trim(request()->get('token')) : '';

        // Validation logic
        $verified = false;
        $error_msg = "";

        if ($order_id && $email && $token) {
            $expected_token = hash_hmac('sha256', "$order_id$email", APP_SECRET);

            if (hash_equals($expected_token, $token)) {
                $verified = true;
            } else {
                $error_msg = "Neplatný bezpečnostný kľúč.";
            }
        } else {
            $error_msg = "Chýbajúce parametre pre zrušenie.";
        }

        if ($verified && request()->hasPost('confirm_cancel')) {
            try {
                $reservationService = new ReservationService(Database::getInstance());
                if ($reservationService->cancelReservation($order_id, $email)) {
                    log_action("Email Cancel - Success", null, ["order_id" => $order_id]);
                    $success_cancel = true;
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (\Exception $e) {
                $error_msg = $e->getMessage();
            }
        }
        View::renderPage('User/cancel-reservation', get_defined_vars());
    }
}
