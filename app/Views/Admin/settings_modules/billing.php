<?php

/**
 * View: Admin/settings_modules/billing
 * Admin Settings Billing & Stripe Invoices
 *
 * Architectural Role:
 * Subscription billing settings module providing Stripe customer portal integration, payment methods, and invoice downloads.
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
 * @var array|null     $subscription          Active subscription record and tier
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>

<div class="tab-pane <?= ($active_view ?? false) === 'billing' ? 'show active' : ''; ?>" id="v-pills-billing"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-credit-card"></i></div>
        <h4>Možnosti Platieb (Stripe)</h4>
    </div>
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="dash-input-group">
                <input type="text" style="display:none" autocomplete="username" aria-hidden="true">
                <input type="password" style="display:none" autocomplete="current-password" aria-hidden="true">
                <label><i class="fab fa-stripe text-primary fs-5 me-1 align-text-top"></i>
                    Stripe Publishable Key</label>
                <input type="text" name="stripe_pub" class="input-modern" placeholder="pk_test_..." autocomplete="off"
                    autocapitalize="none" spellcheck="false" pattern="^pk_(test|live)_[A-Za-z0-9]+$"
                    value="<?= htmlspecialchars(($opt_stripe_pub ?? false), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label><i class="fab fa-stripe text-primary fs-5 me-1 align-text-top"></i>
                    Stripe Secret Key</label>
                <input type="password" name="stripe_sec" class="input-modern" placeholder="sk_test_..."
                    autocomplete="new-password" value="<?= htmlspecialchars(($opt_stripe_sec ?? false)); ?>">
            </div>
        </div>
    </div>
    <div class="p-4 rounded border">
        <div class="form-check form-switch d-flex align-items-center gap-2 m-0">
            <input class="form-check-input mt-0" type="checkbox" role="switch" id="reqPayment" name="require_payment"
                <?= ($opt_require_payment ?? false) ? 'checked' : ''; ?>>
            <label class="form-check-label" for="reqPayment">Zákazník musí uhradiť rezervačný
                poplatok vopred kartou</label>
        </div>
    </div>
</div>