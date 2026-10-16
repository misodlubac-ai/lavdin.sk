<?php

/**
 * View: Public/ECommerce/booking/step_service
 * Booking Wizard Service Catalog Selection Step
 *
 * Architectural Role:
 * Service menu selection step displaying categorized treatments with duration, price, and descriptions.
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
 * @var array          $services              Categorized service offerings
 */
?>
                    <!-- STEP 2: SERVICE & ADDONS -->
                    <div class="premium-step-card is-active" id="step2">
                        <div class="premium-step-header" id="header-step2">
                            <div class="premium-step-title">
                                <span class="premium-step-icon"><i class="fas fa-magic"></i></span>
                                Služba
                            </div>
                            <div class="premium-step-value" id="val-step2">Nevybrané</div>
                        </div>
                        <div class="premium-step-body">

                        <?php if (!empty($fast_rebook_data)): ?>
                            <div class="alert mb-4"
                                style="background:rgba(37,99,235,0.07);border:1.5px solid rgba(37,99,235,0.2);padding:14px 18px;">
                                <div class="d-flex align-items-center gap-3">
                                    <div
                                        style="width:40px;height:40px;background:linear-gradient(135deg,#2563eb,#2563eb);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        <i class="fas fa-bolt" style="color:#fff;font-size:1.1rem;"></i>
                                    </div>
                                    <div style="flex:1;">
                                        <div style="font-size:0.9rem;font-weight:800;color:var(--c-primary);">Rýchla
                                            rezervácia znova</div>
                                        <div style="font-size:0.8rem;color:var(--color-text-muted);">Naposledy ste si
                                            rezervovali <strong
                                                ><?= htmlspecialchars($fast_rebook_data['service_name']) ?></strong>
                                            u <strong
                                                ><?= htmlspecialchars(trim($fast_rebook_data['employee_firstname'] . ' ' . $fast_rebook_data['employee_lastname']) ?: 'Ktokoľvek') ?></strong>.
                                        </div>
                                    </div>
                                    <button type="button" id="btnFastRebook" class="btn btn-primary fw-bold px-4 shadow-sm"
                                        data-service-id="<?= (int) $fast_rebook_data['service_id'] ?>"
                                        data-employee-id="<?= (int) $fast_rebook_data['employee_id'] ?>">Zvoliť
                                        znovu</button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div id="serviceInstructionAlert" class="alert d-none mb-4"
                            style="border: 1px solid rgba(13, 110, 253, 0.2); background:#f0f7ff; color: #084298;">
                            <strong style="color: #052c65;"><i class="fas fa-info-circle me-2"></i> Pokyny pre
                                zákazníka:</strong>
                            <div id="serviceInstructionText" class="mt-2 small"></div>
                        </div>

                        <div class="input-group input-group-lg mb-4"
                            style="box-shadow: inset 0 2px 4px rgba(0,0,0,0.01);">
                            <span class="input-group-text border-end-0 text-muted"
                                style="border-color: var(--bento-border); padding-left: 20px;">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="serviceSearch" class="form-control border-start-0"
                                style="border-color: var(--bento-border); padding-left: 0; outline: none; box-shadow: none;"
                                placeholder="Hľadať službu podľa názvu...">
                        </div>

                        <div id="serviceGrid" role="radiogroup" aria-label="Služby" class="premium-item-grid mb-5"></div>

                        <div id="addonsContainer" class="d-none">
                            <h4 class="fw-bold mb-3 mt-4">
                                <i class="fas fa-plus-circle text-primary"></i> Vylepšenia k službe
                            </h4>
                            <div id="addonsGrid" class="row g-3"></div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="button" class="premium-btn btn-next" id="btnNext2" disabled>Pokračovať <i
                                    class="fas fa-arrow-right"></i></button>
                        </div>
                        </div>
                    </div>
