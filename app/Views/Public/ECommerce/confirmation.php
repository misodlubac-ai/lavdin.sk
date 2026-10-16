<?php

/**
 * View: Public/ECommerce/confirmation
 * Generic Booking Confirmation Screen
 *
 * Architectural Role:
 * Confirmation view displaying final status of an appointment booking or service reservation.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\BookingController::confirmation() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $reservation           Reservation entity details
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<link rel="stylesheet" href="/assets/css/pages/confirmation_extra.css">

<div class="confirmation-container">
    <div class="container d-flex justify-content-center">
        <div class="confirmation-card reveal-up">
            <div class="success-check-wrapper">
                <i class="fas fa-check"></i>
            </div>
            <?php
            /**
             * @var array $order
             * @var array $orders_list
             */
            if (count($orders_list) > 1): ?>
                <h1 class="display-5 fw-bold mb-3">Rezervácie odoslané!</h1>
                <p class="text-muted mb-4 px-lg-5">Tešíme sa na vašu návštevu. Vytvorili ste celkovo
                    <strong>
                        <?= count($orders_list); ?>
                    </strong> rezervácií.
                </p>
                <div class="booking-id-tag mb-4">CELKOVÁ CENA:
                    <?= number_format($total_price_all, 2, ',', ' '); ?> €
                </div>
            <?php else: ?>
                <h1 class="display-5 fw-bold mb-3">Rezervácia odoslaná!</h1>
                <p class="text-muted mb-4 px-lg-5">Tešíme sa na vašu návštevu. Potvrdenie s detailami sme vám práve odoslali
                    aj na váš e-mail.</p>
                <div class="booking-id-tag">REF: #ORD-
                    <?= str_pad($order_id, 6, '0', STR_PAD_LEFT); ?>
                </div>
            <?php endif; ?>

            <div class="summary-grid-container" style="max-height: 500px; overflow-y: auto; padding-right: 5px;">
                <?php
                foreach ($orders_list as $ord):
                    $appt_row = $order_appointments[$ord['id']] ?? null;
                    $f_date = $appt_row ? date("d.m.Y", strtotime($appt_row['date'])) : "Neznámy";
                    $f_time = $appt_row ? date("H:i", strtotime($appt_row['start_time'])) . " - " . date("H:i", strtotime($appt_row['end_time'])) : "Neznámy";
                    $e_name = $appt_row ? trim(($appt_row['emp_firstname'] ?? '') . ' ' . ($appt_row['emp_lastname'] ?? '')) : "Pracovník";
                    if (empty($e_name)) {
                        $e_name = "Pracovník";
                    }

                    $order_total = $ord['total_calculated'];
                    ?>
                    <div class="summary-grid <?= count($orders_list) > 1 ? 'mb-4 border border-primary border-opacity-10' : ''; ?>"
                        style="text-align: left;">
                        <?php if (count($orders_list) > 1): ?>
                            <div class="px-3 pt-3 pb-0"><span class="badge bg-primary rounded-pill">#ORD-
                                    <?= str_pad($ord['id'], 6, '0', STR_PAD_LEFT); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        <div class="summary-row-item">
                            <div class="summary-icon-box"><i class="fas fa-spa"></i></div>
                            <div class="summary-details">
                                <h6>
                                    <?= htmlspecialchars($ord['service_name']); ?>
                                </h6>
                                <p>
                                    <?= htmlspecialchars($ord['company_name']); ?>
                                </p>
                            </div>
                        </div>

                        <div class="summary-row-item">
                            <div class="summary-icon-box"><i class="far fa-calendar-alt"></i></div>
                            <div class="summary-details">
                                <h6>
                                    <?= $f_date; ?>
                                </h6>
                                <p>
                                    <?= $f_time; ?> (
                                    <?= $ord['service_duration']; ?> min)
                                </p>
                            </div>
                        </div>

                        <div class="summary-row-item">
                            <div class="summary-icon-box"><i class="fas fa-user-tie"></i></div>
                            <div class="summary-details">
                                <h6>
                                    <?= htmlspecialchars($e_name); ?>
                                </h6>
                                <p>Váš profesionál</p>
                            </div>
                        </div>

                        <div class="summary-row-item">
                            <div class="summary-icon-box"><i class="fas fa-receipt"></i></div>
                            <div class="summary-details">
                                <h6>
                                    <?= number_format($order_total, 2, ',', ' '); ?> €
                                </h6>
                                <p>Cena za tento termín</p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>


            <div class="action-buttons-group mb-4">
                <a href="/api/reservation/download-ics?id=<?= $order_id; ?>" class="btn-premium btn-p-outline">
                    <i class="far fa-calendar-plus"></i> Kalendár
                </a>
                <button type="button" id="btn-print-receipt" class="btn-premium btn-p-outline">
                    <i class="fas fa-print"></i> Vytlačiť
                </button>
            </div>

            <div class="action-buttons-group">
                <a href="/user/" class="btn-premium btn-p-primary">
                    <i class="fas fa-list-ul"></i> Moje rezervácie
                </a>
                <a href="/" class="btn-premium btn-p-outline">
                    <i class="fas fa-home"></i> Domov
                </a>
            </div>

            <div class="mt-5 pt-4 border-top border-dark border-opacity-10">
                <p class="small text-muted mb-0">
                    Potrebujete vykonať zmenu?
                    <a href="https://<?= htmlspecialchars($order['subdomain']); ?>.lavdin.sk"
                        class="text-primary fw-bold text-decoration-none">Kontaktujte prevádzku</a>
                </p>
            </div>
        </div>
    </div>
</div>