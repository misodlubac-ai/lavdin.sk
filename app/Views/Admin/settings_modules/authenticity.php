<?php

/**
 * View: Admin/settings_modules/authenticity
 * Admin Settings Business Authenticity & Verification
 *
 * Architectural Role:
 * Salon business verification module for uploading trade license documents, VAT certificates, and professional credentials.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant business verification entity
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'authenticity' ? 'show active' : ''; ?>" id="v-pills-authenticity"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-shield-check"></i></div>
        <h4>Autenticita & Q&A</h4>
    </div>

    <div class="alert alert-info shadow-sm mb-4 d-flex align-items-center gap-3 p-4"
        style=" background-color: color-mix(in srgb, var(--c-primary) 5%, transparent);">
        <div class="p-3 text-primary settings-alert-icon"
            style="background-color: color-mix(in srgb, var(--c-primary) 10%, transparent);">
            <i class="fas fa-info-circle fs-4"></i>
        </div>
        <div>
            <!-- UPDATE 2 [AUTH-001]: Q&A must not promise or grant the separate verification badge. -->
            <h6 class="fw-bold mb-1 text-primary" style="color: var(--c-primary) !important;">Doplňte dôveryhodné informácie o prevádzke</h6>
            <p class="small mb-0 opacity-75">Odpovede pomôžu zákazníkom lepšie spoznať vašu prácu. Odznak „Overená prevádzka“ je viazaný na samostatný proces overenia a nevzniká samotným vyplnením Q&amp;A.</p>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($routine_questions as $rq): ?>
            <div class="col-md-12">
                <div class="dash-input-group">
                    <label class="fw-bold mb-2"><?= htmlspecialchars($rq['question_text']) ?></label>
                    <textarea name="qa[<?= $rq['id'] ?>]" class="input-modern" rows="3"
                        placeholder="Vaša odpoveď..."><?= htmlspecialchars($answers_by_q[$rq['id']] ?? '') ?></textarea>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>