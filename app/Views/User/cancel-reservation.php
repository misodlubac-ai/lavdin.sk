<?php

/**
 * View: User/cancel-reservation
 * Customer Reservation Cancellation Screen
 *
 * Architectural Role:
 * Customer reservation cancellation confirmation interface with cancellation policy disclosure and reason input.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('User/cancel-reservation').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserCancelReservationController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $reservation           Reservation record undergoing cancellation
 * @var array          $company               Tenant salon/clinic details
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container py-5" style="margin-top: 120px;">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="section-card text-center p-5 shadow-lg">
                <?php if (isset($success_cancel)): ?>
                    <div class="mb-4 text-success">
                        <i class="fas fa-check-circle fa-4x"></i>
                    </div>
                    <h2 class="fw-bold mb-3">Rezervácia zrušená</h2>
                    <p class="d-flex mb-4">Vaša rezervácia #<?= $order_id ?> bola úspešne zrušená a termín bol uvoľnený pre
                        ďalších záujemcov.</p>
                    <a href="/" class="btn btn-primary-custom px-5">Späť na hlavnú stránku</a>
                <?php elseif ($verified): ?>
                    <div class="mb-4 text-warning">
                        <i class="fas fa-exclamation-triangle fa-4x"></i>
                    </div>
                    <h2 class="fw-bold mb-3">Chcete zrušiť tento termín?</h2>
                    <p class="d-flex mb-4">Tento termín sa po zrušení okamžite uvoľní pre iných. Ak si to rozmyslíte, budete
                        sa musieť objednať znova.</p>

                    <form method="POST">
                        <?php if (function_exists('csrf_field')) {
                            csrf_field();
                        } ?>
                        <input type="hidden" name="confirm_cancel" value="1">
                        <button type="submit" class="btn btn-danger btn-lg px-5 fw-bold shadow">Áno, zrušiť termín</button>
                    </form>
                    <div class="mt-4">
                        <a href="/" class="d-flex">Nie, termín si chcem nechať</a>
                    </div>
                <?php else: ?>
                    <div class="mb-4 text-danger">
                        <i class="fas fa-times-circle fa-4x"></i>
                    </div>
                    <h2 class="fw-bold mb-3">Chyba pri zrušení</h2>
                    <p class="d-flex mb-4">
                        <?php /** @var string $error_msg */
                        echo htmlspecialchars($error_msg) ?>
                    </p>
                    <a href="/" class="btn btn-outline-primary px-5">Späť na hlavnú stránku</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>