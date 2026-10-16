<?php

namespace App\Controllers\User;

/**
 * Customer Direct Booking Proxy Controller
 *
 * Provides an authenticated customer shortcut to initiate a service reservation,
 * validating user role credentials before delegating rendering to the public e-commerce
 * booking engine.
 *
 * HTTP Routing Paths:
 * - GET /user/booking
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session with role 'user'
 * - Unauthorized callers redirected to /login?error=unauthorized
 *
 * Downstream Dependencies:
 * - App\Controllers\Public\PublicECommerceController: Handles reservation wizard view rendering
 */
class UserBookingController
{
    /**
     * Proxies the authenticated booking view request.
     *
     * Enforces user role requirement and forwards execution to PublicECommerceController::bookingView().
     *
     * HTTP Method: GET
     * Upstream Route: /user/booking
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'booking';

        // Auth check
        if (empty($user_role) || $user_role !== 'user') {
            header('Location: /login?error=unauthorized');
            exit;
        }

        (new \App\Controllers\Public\PublicECommerceController())->bookingView();
    }
}
