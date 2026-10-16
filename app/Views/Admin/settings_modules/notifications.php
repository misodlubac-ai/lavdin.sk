<?php

/**
 * View: Admin/settings_modules/notifications
 * Admin Settings Email & SMS Notification Alerts
 *
 * Architectural Role:
 * Automated notification triggers manager customizing customer reminders, staff new-booking alerts, and cancellation notices.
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
 * @var array          $notifications_config  Notification trigger settings and email copies
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'notif' ? 'show active' : ''; ?>" id="v-pills-notif" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="far fa-bell"></i></div>
        <h4>E-maily a Upozornenia</h4>
    </div>
    <div class="dash-input-group mb-4">
        <label>E-mailová adresa pre kópie oznámení systému</label>
        <input type="email" name="notification_email" class="input-modern" placeholder="Zadajte e-mail"
            value="<?= htmlspecialchars($opt_email); ?>">
    </div>
    <div class="p-4 rounded border border-1 shadow-sm">
        <div class="form-check form-switch d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
            <input class="form-check-input mt-0" type="checkbox" id="notifNew" name="notif_new" <?= $opt_notif_new ? 'checked' : ''; ?>>
            <label class="form-check-label mb-0" for="notifNew">Prijímať info na e-mail o nových
                rezerváciách</label>
        </div>
        <div class="form-check form-switch d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
            <input class="form-check-input mt-0" type="checkbox" id="notifCancel" name="notif_cancel"
                <?= $opt_notif_cancel ? 'checked' : ''; ?>>
            <label class="form-check-label mb-0" for="notifCancel">Upozornenie pri stornovaní
                rezervácie zákazníkom</label>
        </div>
        <div class="form-check form-switch d-flex align-items-center gap-3 m-0">
            <input class="form-check-input mt-0" type="checkbox" id="notifRemind" name="notif_remind"
                <?= $opt_notif_remind ? 'checked' : ''; ?>>
            <label class="form-check-label mb-0" for="notifRemind">Odosielať sumárny report z
                predchádzajúceho dňa</label>
        </div>
    </div>
</div>