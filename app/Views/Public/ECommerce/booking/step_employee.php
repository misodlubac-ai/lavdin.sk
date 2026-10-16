<?php

/**
 * View: Public/ECommerce/booking/step_employee
 * Booking Wizard Staff Specialist Selection Step
 *
 * Architectural Role:
 * Staff selection step displaying qualified service providers with avatars, rating stars, and 'Any available staff' option.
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
 * @var array          $employees             Staff members qualified for selected service
 */
?>
                    <!-- STEP 3: EMPLOYEE -->
                    <div class="premium-step-card" id="step3">
                        <div class="premium-step-header" id="header-step3">
                            <div class="premium-step-title">
                                <span class="premium-step-icon"><i class="fas fa-user"></i></span>
                                Pracovník
                            </div>
                            <div class="premium-step-value" id="val-step3">Nevybrané</div>
                        </div>
                        <div class="premium-step-body">
                            <div id="employeeGrid" role="radiogroup" aria-label="Pracovníci" class="premium-item-grid mt-2"></div>

                            <div class="mt-4 d-flex justify-content-between">
                                <button type="button" class="btn btn-light btn-back" data-target="2"><i
                                        class="fas fa-arrow-left"></i> Späť</button>
                                <button type="button" class="premium-btn btn-next" id="btnNext3" disabled>Pokračovať <i
                                        class="fas fa-arrow-right"></i></button>
                            </div>
                        </div>
                    </div>
