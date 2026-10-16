<?php

/**
 * View: Public/ECommerce/booking/step_success
 * Booking Confirmation & Receipt Step
 *
 * Architectural Role:
 * Booking success receipt showing confirmed reservation details, salon address, ICS calendar download, and cancellation link.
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
 * @var array          $reservation           Confirmed appointment record
 * @var array          $company               Tenant salon entity
 */
?>
                    <!-- STEP SUCCESS -->
                    <div class="premium-step-card p-5 text-center" id="stepSuccess">
                        <div class="premium-success-container">
                            <div class="premium-success-icon mb-4" style="font-size: 3rem; color: var(--pb-success);">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <h2 class="fw-bold mb-3">Rezervácia potvrdená! 🎉</h2>
                            <p class="text-muted mb-4">Potvrdenie sme zaslali na váš email. Tešíme sa na vás!</p>

                            <div class="booking-confirm-card p-4 shadow-sm mx-auto rounded-3" id="successSummaryCard"
                                style="max-width:480px;text-align:left; border: 1px solid var(--pb-border);">
                                <div
                                    style="font-size:0.8rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:var(--pb-text-muted);margin-bottom:15px;">
                                    Prehľad rezervácie</div>
                                <div class="booking-confirm-row d-flex justify-content-between mb-3 pb-3 border-bottom">
                                    <div class="text-muted"><i class="fas fa-spa me-2"></i>Služba</div>
                                    <div class="fw-bold" id="sc-service">—</div>
                                </div>
                                <div class="booking-confirm-row d-flex justify-content-between mb-3 pb-3 border-bottom">
                                    <div class="text-muted"><i class="fas fa-store me-2"></i>Prevádzka</div>
                                    <div class="fw-bold" id="sc-company">—</div>
                                </div>
                                <div class="booking-confirm-row d-flex justify-content-between mb-3 pb-3 border-bottom">
                                    <div class="text-muted"><i class="fas fa-user-tie me-2"></i>Pracovník</div>
                                    <div class="fw-bold" id="sc-employee">—</div>
                                </div>
                                <div class="booking-confirm-row d-flex justify-content-between mb-3 pb-3 border-bottom">
                                    <div class="text-muted"><i class="far fa-calendar-alt me-2"></i>Termín</div>
                                    <div class="fw-bold" id="sc-datetime">—</div>
                                </div>
                                <div class="booking-confirm-row d-flex justify-content-between mt-3">
                                    <div class="text-success fw-bold"><i class="fas fa-euro-sign me-2"></i>Celková suma
                                    </div>
                                    <div class="text-success fw-bold fs-5" id="sc-total">—</div>
                                </div>
                            </div>

                            <div class="d-flex flex-column flex-md-row justify-content-center gap-3 mt-5">
                                <a href="/booking" class="premium-btn text-decoration-none"><i
                                        class="fas fa-plus me-2"></i>Nová rezervácia</a>
                                <a href="/user/" class="btn btn-outline-secondary rounded-pill px-4 fw-bold text-decoration-none"><i
                                        class="fas fa-calendar-alt me-2"></i>Moje termíny</a>
                                <a href="#" id="addToCalBtn" class="btn btn-outline-secondary rounded-pill px-4 fw-bold text-decoration-none"><i
                                        class="far fa-calendar-plus me-2"></i>Do kalendára</a>
                            </div>
                        </div>
                    </div>
