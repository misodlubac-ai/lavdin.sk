<?php


/**
 * View: Public/ECommerce/booking/step_datetime
 * Booking Wizard Date & Time Picker Step
 *
 * Architectural Role:
 * Calendar day and time-slot selection step calculating real-time staff availability and buffer intervals.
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
 * @var bool           $is_logged_in          Context variable
 * @var array          $user_info             Context variable
 */
?>
<!-- STEP 4: TERMÍN & ÚDAJE -->
<div class="premium-step-card" id="step4">
    <div class="premium-step-header" id="header-step4">
        <div class="premium-step-title">
            <span class="premium-step-icon"><i class="fas fa-calendar-check"></i></span>
            Termín & Údaje
        </div>
        <div class="premium-step-value" id="val-step4">Nevybrané</div>
    </div>
    <div class="premium-step-body">

        <div class="row g-4 mb-5">
            <div class="col-12 col-lg-6">
                <div class="b-calendar-section shadow-sm h-100" id="smartCalendar">
                    <!-- Calendar injected via JS -->
                </div>
                <input type="hidden" id="dateSelect">
            </div>

            <div class="col-12 col-lg-6">
                <div class="b-time-section p-4 shadow-sm h-100" style="border: 1px solid var(--pb-border); ">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="far fa-clock text-primary me-2"></i>Dostupné
                            kapacity</h5>
                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                            <input class="form-check-input" type="checkbox" id="bulkBookingToggle"
                                style="cursor:pointer; width: 32px; height: 18px; margin: 0 !important;">
                            <label class="form-check-label small fw-bold" for="bulkBookingToggle"
                                style="cursor:pointer;">Viacnásobná</label>
                        </div>
                    </div>
                    <div id="slotsContainer" class="d-flex flex-wrap gap-2">
                        <div class="text-center text-muted w-100 py-5">Vyberte si dátum v kalendári
                        </div>
                    </div>
                    <input type="hidden" id="timeSelect">
                </div>
            </div>
        </div>

        <!-- User Details Form (Integrated into Step 4) -->
        <div class="border-top pt-5 mb-4 mt-5">
            <h4 class="fw-bold mb-4">
                <i class="fas fa-user-circle text-primary"></i> Vaše údaje
            </h4>

            <?php if (!empty($is_logged_in) && !empty($user_info['email'])): ?>
            <div class="alert d-flex align-items-center gap-3 mb-4"
                style="background:rgba(37,99,235,0.07);border:1.5px solid rgba(37,99,235,0.2);padding:14px 18px;">
                <div
                    style="width:36px;height:36px;background:linear-gradient(135deg,#2563eb,#2563eb);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fas fa-user-check" style="color:#fff;font-size:0.85rem;"></i>
                </div>
                <div style="flex:1;">
                    <div style="font-size:0.82rem;font-weight:800;color:var(--c-primary);">Prihlásený
                        ako
                        <?= htmlspecialchars($user_info['firstname'] . ' ' . $user_info['lastname']); ?>
                    </div>
                    <div style="font-size:0.75rem;color:var(--color-text-muted);">Kontaktné údaje sú
                        vyplnené
                        automaticky. Môžete ich upraviť.</div>
                </div>
                <!-- UPDATE 2 [ACC-002]: use the canonical customer profile route. -->
                <a href="/profile"
                    style="font-size:0.75rem;font-weight:700;color:var(--c-primary);text-decoration:none;white-space:nowrap;">Upraviť
                    profil →</a>
            </div>
            <?php endif; ?>

            <div class="b-form-grid floating-form">
                <div class="b-form-group field-wrapper">
                    <label for="guestName">Meno <span>*</span></label>
                    <input type="text" class="b-form-control form-control" id="guestName" placeholder="Zadajte meno"
                        required value="<?= htmlspecialchars($user_info['firstname'] ?? ''); ?>">
                    <i class="fas fa-check-circle validation-icon valid" aria-hidden="true"></i>
                    <i class="fas fa-exclamation-circle validation-icon invalid" aria-hidden="true"></i>
                </div>
                <div class="b-form-group field-wrapper">
                    <label for="guestSurname">Priezvisko <span>*</span></label>
                    <input type="text" class="b-form-control form-control" id="guestSurname"
                        placeholder="Zadajte priezvisko" required
                        value="<?= htmlspecialchars($user_info['lastname'] ?? ''); ?>">
                    <i class="fas fa-check-circle validation-icon valid" aria-hidden="true"></i>
                    <i class="fas fa-exclamation-circle validation-icon invalid" aria-hidden="true"></i>
                </div>
                <div class="b-form-group field-wrapper">
                    <label for="guestEmail">Email <span>*</span></label>
                    <input type="email" class="b-form-control form-control" id="guestEmail" placeholder="vas@email.com"
                        required value="<?= htmlspecialchars($user_info['email'] ?? ''); ?>">
                    <i class="fas fa-check-circle validation-icon valid" aria-hidden="true"></i>
                    <i class="fas fa-exclamation-circle validation-icon invalid" aria-hidden="true"></i>
                </div>
                <div class="b-form-group field-wrapper">
                    <label for="phoneInput">Telefón <span>*</span></label>
                    <input type="tel" class="b-form-control form-control" id="phoneInput"
                        placeholder="napr. 0900 123 456" required
                        value="<?= htmlspecialchars($user_info['phone'] ?? ''); ?>">
                    <i class="fas fa-check-circle validation-icon valid" aria-hidden="true"></i>
                    <i class="fas fa-exclamation-circle validation-icon invalid" aria-hidden="true"></i>
                </div>
                <div class="b-form-group full-width field-wrapper">
                    <label for="guestNote">Poznámka pre prevádzku (voliteľné)</label>
                    <textarea class="b-form-control form-control" id="guestNote" rows="3"
                        placeholder="Máte nejaké špeciálne požiadavky?"></textarea>
                    <!-- UPDATE 1: v16 legal/privacy helper for free-text booking notes; no new field or DB change. -->
                    <div class="form-text small text-muted mt-1">Nevkladajte sem údaje o zdraví ani iné citlivé osobné
                        údaje. Ak ich prevádzka potrebuje na poskytnutie služby, poskytne vám samostatný vhodný spôsob.
                    </div>
                </div>

                <!-- Coupon Code -->
                <div class="b-form-group full-width mt-2">
                    <div class="p-3" style=" border: 1.5px dashed var(--pb-border);">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="fas fa-ticket-alt text-primary"></i>
                            <span class="fw-bold small" style="text-transform: uppercase; letter-spacing: 0.8px;">Máte
                                promo
                                alebo zľavový
                                kód?</span>
                        </div>
                        <div class="d-flex gap-2">
                            <input type="text" id="couponCode" class="form-control"
                                placeholder="Zadajte kód (napr. LAVDIN10)"
                                style="max-width: 250px; text-transform: uppercase;">
                            <button type="button" id="btnApplyCoupon"
                                class="btn btn-primary fw-bold px-4">Uplatniť</button>
                        </div>
                        <div id="couponFeedback" class="small mt-2 d-none fw-bold"></div>
                    </div>
                </div>

                <!-- Anti-spam -->
                <div class="hp-field" aria-hidden="true" style="display: none;">
                    <label>Toto pole nechajte prázdne</label>
                    <input type="text" id="hpWebsite" name="website" tabindex="-1" autocomplete="off">
                </div>
            </div>
            <!-- UPDATE 1: v16 – Podmienky rezervácie are available before final CTA; no extra compulsory checkbox in stage 1. -->
            <div class="tos-check mt-3">
                <p class="mb-1 small">Dokončením rezervácie potvrdzujete, že ste mali možnosť oboznámiť sa s <a
                        href="/legal/reservations" target="_blank">Podmienkami rezervácie</a>.</p>
                <p class="mb-0 small text-muted">Informácie o spracúvaní osobných údajov nájdete v <a href="/privacy"
                        target="_blank">Zásadách ochrany osobných údajov</a>.</p>

            </div>
        </div>

        <div class="mt-4 d-flex justify-content-between">
            <button type="button" class="btn btn-light btn-back" data-target="3"><i class="fas fa-arrow-left"></i>
                Späť</button>
            <button type="button" class="premium-btn" id="btnSubmit">
                Potvrdiť rezerváciu <i class="fas fa-check-circle"></i>
            </button>
        </div>
    </div>
</div>