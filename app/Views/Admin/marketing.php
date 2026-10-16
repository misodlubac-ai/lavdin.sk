<?php

/**
 * View: Admin/marketing
 * Automated Marketing & Retention Center
 *
 * Architectural Role:
 * Automated marketing management interface configuring SMS reminders, win-back discounts, review requests, and birthday greetings.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminMarketingController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $campaigns             Configured marketing rules and automations
 * @var array          $stats                 Campaign delivery and conversion rates
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid page-container-standard dash-fade-in" id="marketingDashboard">
    <!-- Header -->
    <div class="dash-page-hero mb-4">
        <div class="dash-page-hero-inner row align-items-center g-4 position-relative z-1 p-4 p-md-5"
            style="background: linear-gradient(135deg, rgba(59,130,246,0.08), rgba(37,99,235,0.05));  border: 1px solid rgba(59,130,246,0.15);">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3"
                    style="background: rgba(59, 130, 246, 0.1); color: #3b82f6; font-size: 0.75rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">
                    <i class="fas fa-check-circle"></i> Aktívne
                </div>
                <h1 class="fw-bolder mb-3 display-5" style="letter-spacing: -1px; color: var(--color-text-main, #0f172a);">
                    Marketing & <span
                        style="color: #3b82f6;">Automatizácie</span>
                </h1>
                <p class="lead mb-0" style="color: var(--color-text-muted, #475569); font-weight: 400; max-width: 650px;">
                    Automatizujte komunikáciu so zákazníkmi — pripomenutia, hodnotenia, kampaň na návrat
                    neaktívnych klientov a narodeninové priania.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                <div id="totalSentBadge" class="d-inline-flex align-items-center gap-2 px-4 py-3 rounded-pill shadow-sm"
                    style="background: #ffffff; border: 1px solid rgba(59,130,246,0.15);">
                    <i class="fas fa-paper-plane" style="color: #3b82f6; font-size: 1.3rem;"></i>
                    <div>
                        <div class="fw-bold" style="font-size: 1.5rem; line-height: 1; color: var(--color-text-main, #0f172a);" id="totalSentCount">—
                        </div>
                        <div style="color: var(--color-text-muted, #64748b); font-size: 0.75rem;">Odoslaných e-mailov</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards Row -->
    <div class="row g-3 mb-4" id="statsCardsRow">
        <div class="col-6 col-lg-3">
            <div class="dash-card p-3 p-md-4 h-100 reveal-up" style="transition-delay: 0.05s;">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="d-flex align-items-center justify-content-center"
                        style="width: 44px; height: 44px; background: rgba(59,130,246,0.1); color: #3b82f6;  font-size: 1.2rem;">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div>
                        <div class="fw-bolder" style="font-size: 1.4rem; line-height: 1;" id="statReminder">—</div>
                        <div class="text-muted small fw-medium">Pripomenutia</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="dash-card p-3 p-md-4 h-100 reveal-up" style="transition-delay: 0.1s;">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="d-flex align-items-center justify-content-center"
                        style="width: 44px; height: 44px; background: rgba(59,130,246,0.1); color: #3b82f6;  font-size: 1.2rem;">
                        <i class="fas fa-star"></i>
                    </div>
                    <div>
                        <div class="fw-bolder" style="font-size: 1.4rem; line-height: 1;" id="statFollowup">—</div>
                        <div class="text-muted small fw-medium">Hodnotenia</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="dash-card p-3 p-md-4 h-100 reveal-up" style="transition-delay: 0.15s;">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="d-flex align-items-center justify-content-center"
                        style="width: 44px; height: 44px; background: rgba(59,130,246,0.1); color: #3b82f6;  font-size: 1.2rem;">
                        <i class="fas fa-undo"></i>
                    </div>
                    <div>
                        <div class="fw-bolder" style="font-size: 1.4rem; line-height: 1;" id="statWinback">—</div>
                        <div class="text-muted small fw-medium">Win-back</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="dash-card p-3 p-md-4 h-100 reveal-up" style="transition-delay: 0.2s;">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="d-flex align-items-center justify-content-center"
                        style="width: 44px; height: 44px; background: rgba(59,130,246,0.1); color: #3b82f6;  font-size: 1.2rem;">
                        <i class="fas fa-birthday-cake"></i>
                    </div>
                    <div>
                        <div class="fw-bolder" style="font-size: 1.4rem; line-height: 1;" id="statBirthday">—</div>
                        <div class="text-muted small fw-medium">Narodeniny</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity Log -->
    <div class="dash-card p-4 reveal-up" style="transition-delay: 0.3s;">
        <h5 class="fw-bold mb-3"><i class="fas fa-history text-primary me-2"></i> Posledná aktivita</h5>
        <div id="activityLog">
            <div class="text-center text-muted py-4">
                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                <div>Načítavam...</div>
            </div>
        </div>
    </div>

    <!-- Marketing Settings -->
    <div class="dash-card p-4 reveal-up mt-4" style="transition-delay: 0.4s;">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h5 class="fw-bold mb-0"><i class="fas fa-cogs text-primary me-2"></i> Nastavenia automatizácií</h5>
            <button id="saveMarketingSettingsBtn" class="btn btn-primary px-4 py-2 rounded-3">
                <i class="fas fa-save me-2"></i> Uložiť zmeny
            </button>
        </div>

        <form id="marketingSettingsForm">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

            <div class="row g-4">
                <!-- Reminders -->
                <div class="col-md-6">
                    <div class="p-4 border rounded-3 h-100"
                        style="background: rgba(59,130,246,0.03); border-color: rgba(59,130,246,0.15) !important;">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="reminder_enabled"
                                name="reminder_enabled" value="1"
                                style="width: 2.5em; height: 1.25em; cursor: pointer;">
                            <label class="form-check-label fw-bold ms-2 mt-1" for="reminder_enabled"
                                style="cursor: pointer; color: #0f172a;">Pripomenutia termínov</label>
                        </div>
                        <p class="text-muted small mb-3">Automaticky pošle zákazníkom e-mail s pripomenutím pred ich
                            termínom, čím zníži počet nedostavení sa.</p>
                        <div class="mb-0">
                            <label for="reminder_hours_before" class="form-label small fw-medium">Koľko hodín pred
                                termínom?</label>
                            <select class="form-select" id="reminder_hours_before" name="reminder_hours_before">
                                <option value="2">2 hodiny</option>
                                <option value="12">12 hodín</option>
                                <option value="24">24 hodín</option>
                                <option value="48">48 hodín</option>
                                <option value="72">72 hodín</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Follow-up -->
                <div class="col-md-6">
                    <div class="p-4 border rounded-3 h-100"
                        style="background: rgba(59,130,246,0.03); border-color: rgba(59,130,246,0.15) !important;">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="followup_enabled"
                                name="followup_enabled" value="1"
                                style="width: 2.5em; height: 1.25em; cursor: pointer;">
                            <label class="form-check-label fw-bold ms-2 mt-1" for="followup_enabled"
                                style="cursor: pointer; color: #0f172a;">Žiadosť o hodnotenie</label>
                        </div>
                        <p class="text-muted small mb-3">Pošle zákazníkovi po návšteve e-mail so žiadosťou o ohodnotenie
                            služby a získanie spätnej väzby.</p>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label for="followup_hours_after" class="form-label small fw-medium">Koľko hodín
                                    po?</label>
                                <select class="form-select" id="followup_hours_after" name="followup_hours_after">
                                    <option value="2">2 hodiny</option>
                                    <option value="12">12 hodín</option>
                                    <option value="24">24 hodín</option>
                                    <option value="48">48 hodín</option>
                                    <option value="72">72 hodín</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="followup_coupon_code" class="form-label small fw-medium">Zľavový kód
                                    (voliteľné)</label>
                                <input type="text" class="form-control" id="followup_coupon_code"
                                    name="followup_coupon_code" placeholder="napr. DAKUJEME10">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Win-back -->
                <div class="col-md-6">
                    <div class="p-4 border rounded-3 h-100"
                        style="background: rgba(59,130,246,0.03); border-color: rgba(59,130,246,0.15) !important;">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="winback_enabled"
                                name="winback_enabled" value="1" style="width: 2.5em; height: 1.25em; cursor: pointer;">
                            <label class="form-check-label fw-bold ms-2 mt-1" for="winback_enabled"
                                style="cursor: pointer; color: #0f172a;">Win-back kampaň</label>
                        </div>
                        <p class="text-muted small mb-3">Znovu osloví zákazníkov, ktorí u vás neboli dlhší čas, a
                            povzbudí ich k ďalšej rezervácii.</p>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label for="winback_days_threshold" class="form-label small fw-medium">Koľko dní
                                    neaktivity?</label>
                                <select class="form-select" id="winback_days_threshold" name="winback_days_threshold">
                                    <option value="14">14 dní</option>
                                    <option value="30">30 dní</option>
                                    <option value="60">60 dní</option>
                                    <option value="90">90 dní</option>
                                    <option value="180">180 dní</option>
                                    <option value="365">1 rok</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="winback_coupon_code" class="form-label small fw-medium">Zľavový kód
                                    (voliteľné)</label>
                                <input type="text" class="form-control" id="winback_coupon_code"
                                    name="winback_coupon_code" placeholder="napr. CHYBATE15">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Birthday -->
                <div class="col-md-6">
                    <div class="p-4 border rounded-3 h-100"
                        style="background: rgba(59,130,246,0.03); border-color: rgba(59,130,246,0.15) !important;">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="birthday_enabled"
                                name="birthday_enabled" value="1"
                                style="width: 2.5em; height: 1.25em; cursor: pointer;">
                            <label class="form-check-label fw-bold ms-2 mt-1" for="birthday_enabled"
                                style="cursor: pointer; color: #0f172a;">Narodeninové priania</label>
                        </div>
                        <p class="text-muted small mb-3">Automaticky zablahoželá vašim zákazníkom k narodeninám a buduje
                            tak dlhodobú lojalitu.</p>
                        <div class="mb-0">
                            <label for="birthday_coupon_code" class="form-label small fw-medium">Zľavový kód ako darček
                                (voliteľné)</label>
                            <input type="text" class="form-control" id="birthday_coupon_code"
                                name="birthday_coupon_code" placeholder="napr. BDAY20">
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
