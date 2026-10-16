<?php

/**
 * View: Admin/settings_modules/sms
 * Admin Settings SMS Notification Gateway
 *
 * Architectural Role:
 * SMS gateway settings module managing SMS credit balances, sender alphanumeric ID, and automated appointment notification dispatches.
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
 * @var int|float      $sms_balance           Remaining SMS message credits
 * @var array          $sms_settings          SMS gateway credentials and sender ID
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'sms' ? 'show active' : ''; ?>" id="v-pills-sms" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-comment-dots"></i></div>
        <h4>SMS Pripomienky</h4>
    </div>
    <div class="dash-input-group mb-4">
        <label>Názov odosielateľa (Sender ID)</label>
        <input type="text" name="sms_sender" class="input-modern" placeholder="Max 11 znakov"
            value="<?= htmlspecialchars($opt_sms_sender); ?>" maxlength="11">
        <small class="text-muted fw-bold ms-1 mt-1 d-block"><i class="fas fa-info-circle"></i>
            Vaše Sender ID musí byť schválené poskytovateľom.</small>
    </div>
    <div class="p-4 rounded border rounded-1px">
        <div class="form-check form-switch d-flex align-items-center gap-2 m-0">
            <input class="form-check-input mt-0" type="checkbox" role="switch" id="smsRemind" name="sms_reminders"
                <?= $opt_sms_remind ? 'checked' : ''; ?>>
            <label class="form-check-label" for="smsRemind">Denne zasielať zákazníkom SMS
                pripomienku termínu (24h predtým)</label>
        </div>
    </div>
</div>