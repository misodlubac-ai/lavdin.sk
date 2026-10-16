<?php



/**
 * View: Admin/settings_modules/booking_rules
 * Admin Settings Booking Policies & Rules
 *
 * Architectural Role:
 * Appointment scheduling rules module configuring maximum advance booking window, minimum notice, time steps, and cancellation terms.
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
 * @var string         $opt_booking_mode      Booking confirmation mode (manual/automatic)
 * @var int            $opt_max_advance       Maximum advance booking days allowed
 * @var int            $opt_time_step         Calendar time slot granularity in minutes
 * @var string         $current_csrf_token    CSRF protection token
 * @var bool           $opt_auto_confirm      Context variable
 * @var bool           $opt_require_deposit   Context variable
 * @var int            $opt_deposit_percent   Context variable
 */

if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
}

?>
<div class="tab-pane <?= $active_view === 'booking' ? 'show active' : ''; ?>" id="v-pills-booking" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="far fa-calendar-check"></i></div>
        <h4>Pravidlá rezervácií</h4>
    </div>
    <div class="row g-4 mb-4">
        <div class="col-md-12">
            <div class="dash-input-group">
                <label>Režim rezervácií</label>
                <div class="small text-muted mb-2">Vyberte, ako má fungovať váš rezervačný systém pre zákazníkov.</div>
                <?php if (!($is_premium_tier ?? true)): ?>
                <select name="booking_mode" class="form-select">
                    <option value="full" <?= $opt_booking_mode === 'full' ? 'selected' : ''; ?>>Plný
                        systém (zákazník si
                        vyberá službu, pracovníka a termín)</option>
                    <option value="simple" <?= $opt_booking_mode === 'simple' ? 'selected' : ''; ?>>Zjednodušený
                        systém
                        (zákazník si vyberá iba službu a termín, termín je automaticky priradený)</option>
                    <option value="inquiry" <?= $opt_booking_mode === 'inquiry' ? 'selected' : ''; ?>>Iba
                        dopytový
                        formulár (zákazník odošle správu, termín s ním dohodnete neskôr)</option>
                </select>
                <?php else: ?>
                <select disabled name="booking_mode" class="form-select text-muted">
                    <option value="inquiry" <?= $opt_booking_mode === 'inquiry' ? 'selected' : ''; ?>>
                        Iba dopytový formulár (zákazník odošle správu, termín s ním dohodnete neskôr)
                    </option>
                </select>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Ako dlho dopredu sa dá objednať?</label>
                <div class="small text-muted mb-2">Zákazník si môže v kalendári preklikať dni dopredu najviac po túto
                    dobu.</div>
                <select name="max_advance" class="form-select">
                    <option value="30" <?= $opt_max_advance == 30 ? 'selected' : ''; ?>>30
                        dní vopred</option>
                    <option value="60" <?= $opt_max_advance == 60 ? 'selected' : ''; ?>>60
                        dní vopred</option>
                    <option value="90" <?= $opt_max_advance == 90 ? 'selected' : ''; ?>>90
                        dní vopred</option>
                    <option value="365" <?= $opt_max_advance == 365 ? 'selected' : ''; ?>>1
                        rok vopred</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Zobrazovať voľné časy každých:</label>
                <div class="small text-muted mb-2">Napr. ak zvolíte 30 minút, zákazník uvidí časy na výber ako 10:00,
                    10:30, 11:00...</div>
                <select name="time_step" class="form-select">
                    <option value="15" <?= $opt_time_step == 15 ? 'selected' : ''; ?>>15
                        minút</option>
                    <option value="30" <?= $opt_time_step == 30 ? 'selected' : ''; ?>>30
                        minút</option>
                    <option value="60" <?= $opt_time_step == 60 ? 'selected' : ''; ?>>60
                        minút</option>
                </select>
            </div>
        </div>
    </div>
    <div class="p-4 rounded border mb-4">
        <div class="form-check form-switch d-flex align-items-center gap-2 m-0">
            <input class="form-check-input mt-0" style="width: 2.5em; height: 1.25em; cursor: pointer;" type="checkbox"
                role="switch" id="autoConfirm" name="auto_confirm" <?= $opt_auto_confirm ? 'checked' : ''; ?>>
            <label class="form-check-label" for="autoConfirm" style="cursor: pointer;">
                <strong>Zapnúť automatické schvaľovanie rezervácií</strong>
                <span class="d-block small text-muted mt-1 fw-normal">Ak to zapnete, zákazník po rezervácii okamžite
                    získa termín bez toho, aby ste to museli manuálne odkliknúť.</span>
            </label>
        </div>
    </div>

    <div class="p-4 rounded border">
        <h5 class="mb-3">Platby a Zálohy</h5>
        <div class="form-check form-switch d-flex align-items-center gap-2 m-0 mb-3">
            <input class="form-check-input mt-0" style="width: 2.5em; height: 1.25em; cursor: pointer;" type="checkbox"
                role="switch" id="requireDeposit" name="require_deposit" <?= $opt_require_deposit ? 'checked' : ''; ?>>
            <label class="form-check-label" for="requireDeposit" style="cursor: pointer;">
                <strong>Vyžadovať online zálohu pri rezervácii</strong>
                <span class="d-block small text-muted mt-1 fw-normal">Zákazník bude musieť zaplatiť zálohu cez Stripe
                    pre potvrdenie termínu.</span>
            </label>
        </div>

        <div class="dash-input-group mb-0" id="depositPercentGroup"
            style="display: <?= $opt_require_deposit ? 'block' : 'none' ?>; max-width: 200px;">
            <label>Výška zálohy (%)</label>
            <div class="input-group">
                <input type="number" class="form-control" name="deposit_percent" min="1" max="100"
                    value="<?= htmlspecialchars($opt_deposit_percent) ?>">
                <span class="input-group-text">%</span>
            </div>
        </div>
    </div>


</div>