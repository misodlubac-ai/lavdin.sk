<?php

/**
 * View: User/reservation
 * Customer Single Reservation View
 *
 * Architectural Role:
 * Single reservation detail ticket displaying date, time, service, staff member, location map, and QR check-in code.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('User/reservation').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserBookingController::reservation() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $reservation           Detailed reservation record
 * @var array          $company               Tenant salon details
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
