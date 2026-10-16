<?php

/**
 * View: Public/ECommerce/booking/sidebar
 * Booking Wizard Live Cart Sidebar
 *
 * Architectural Role:
 * Live booking summary sidebar showing selected treatments, assigned staff, scheduled time, pricing, and total duration.
 *
 * Layout Mode:
 * Partial sub-template included within Public/ECommerce/booking.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\BookingController::index() via View::render().
 *
 * Layout & Partial Dependencies:
 * - Parent Wizard: app/Views/Public/ECommerce/booking.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant salon entity
 */
?>
                    <div class="summary-item mt-3">
                        <div class="summary-label"><i class="fas fa-map-marker-alt me-2"></i> Lokalita</div>
                        <div class="summary-value" id="sum-company">Nevybrané</div>
                    </div>
                    <div class="summary-item flex-column align-items-stretch">
                        <div class="d-flex justify-content-between mb-1">
                            <div class="summary-label"><i class="fas fa-spa me-2"></i> Služba</div>
                            <div class="summary-value" id="sum-service">Nevybrané</div>
                        </div>
                        <div id="sum-addons" class="small text-primary text-end w-100 d-none mt-1 fw-bold"></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label"><i class="fas fa-user-tie me-2"></i> Pracovník</div>
                        <div class="summary-value" id="sum-employee">Nevybrané</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label"><i class="far fa-calendar-alt me-2"></i> Termín</div>
                        <div class="summary-value" id="sum-datetime">Nevybrané</div>
                    </div>

                    <div class="summary-item d-none" id="sum-discount-row">
                        <div class="summary-label text-success"><i class="fas fa-ticket-alt me-2"></i> Zľava</div>
                        <div class="summary-value text-success fs-6" id="sum-discount">-0.00 €</div>
                    </div>

                    <div class="mt-4 pt-4 border-top d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-uppercase"
                            style="font-size: 0.85rem; letter-spacing: 1px;">Odhad</span>
                        <span class="fs-3 fw-bolder" style="color: var(--pb-accent);" id="sum-total">--</span>
                    </div>
