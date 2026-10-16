<?php


/**
 * View: Admin/settings_modules/loyalty
 * Admin Settings Customer Loyalty Program
 *
 * Architectural Role:
 * Loyalty rewards program configuration module configuring reward ratios (points per spend), voucher thresholds, and expiration periods.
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
 * @var array          $loyalty_rules         Loyalty program calculation parameters
 * @var string         $current_csrf_token    CSRF protection token
 * @var string         $active_view           Context variable
 * @var array          $loyalty               Context variable
 */
?>
<div class="tab-pane fade <?= $active_view === 'loyalty' ? 'show active' : ''; ?>" id="v-pills-loyalty"
    role="tabpanel" tabindex="0">
    <div class="settings-section">
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle d-flex align-items-center justify-content-center"
                style="width: 50px; height: 50px;">
                <i class="fas fa-hand-holding-heart fs-4"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1">Vernostný program</h4>
                <p class="text-muted small mb-0">Nastavenia bodov a zliav pre stálych zákazníkov.</p>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4 rounded-3">
            <div class="card-body p-4">
                <div class="form-check form-switch form-switch-lg mb-4">
                    <input class="form-check-input" type="checkbox" role="switch" id="loyalty_is_active" name="loyalty_is_active" value="1" <?= !empty($loyalty['is_active']) ? 'checked' : ''; ?>>
                    <label class="form-check-label fw-bold ms-2" for="loyalty_is_active">Aktivovať vernostný program</label>
                    <div class="form-text mt-1">Ak je aktivovaný, klienti budú zbierať body za každú úspešnú rezerváciu.</div>
                </div>

                <hr class="my-4">

                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Body za každé minuté euro (€)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" class="form-control" name="loyalty_points_per_euro" value="<?= htmlspecialchars($loyalty['points_per_euro'] ?? '1.00') ?>">
                            <span class="input-group-text">bodov / 1 €</span>
                        </div>
                        <div class="form-text">Koľko bodov zákazník získa za každé euro. (napr. 1 bod za 1 €)</div>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Zľava za jeden bod (€)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" class="form-control" name="loyalty_discount_per_point" value="<?= htmlspecialchars($loyalty['discount_per_point'] ?? '0.01') ?>">
                            <span class="input-group-text">€ / 1 bod</span>
                        </div>
                        <div class="form-text">Hodnota jedného bodu v eurách. (napr. 0.01 € znamená, že 100 bodov = zľava 1 €)</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Minimálny počet bodov pre uplatnenie zľavy</label>
                        <input type="number" step="1" min="0" class="form-control" name="loyalty_min_points_to_redeem" value="<?= htmlspecialchars($loyalty['min_points_to_redeem'] ?? '100') ?>">
                        <div class="form-text">Zákazník si môže uplatniť body až keď ich nazbiera aspoň tento počet.</div>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Platnosť bodov (dni)</label>
                        <input type="number" step="1" min="1" class="form-control" name="loyalty_expiration_days" value="<?= htmlspecialchars($loyalty['points_expiration_days'] ?? '') ?>" placeholder="Neobmedzene">
                        <div class="form-text">Ak zostane prázdne, body nikdy nevypršia. Inak vypršia po X dňoch neaktivity zákazníka.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
