<?php

/**
 * View: Public/ECommerce/purchase_success
 * Service Package Purchase Receipt
 *
 * Architectural Role:
 * Receipt screen confirming payment for a bundled service package with voucher credentials and booking instructions.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\PackageController::success() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $package               Purchased package bundle entity
 * @var array          $company               Tenant salon details
 */
 include dirname(__DIR__) . '/shared_styles.php'; ?>

<!-- GOOGLE ADS CONVERSION TRACKING SCRIPT -->
<!-- This snippet triggers automatically on this dedicated success landing page to ensure accurate customer acquisition tracking -->
<div id="purchaseSuccessData" class="d-none" data-transaction-id="<?= htmlspecialchars($session_id); ?>" data-value="<?= htmlspecialchars(isset($plan_price) ? $plan_price : 20.00); ?>"></div>

<div class="success-container">
    <div class="container d-flex justify-content-center">
        <div class="success-card">
            <div class="premium-check-badge">
                <i class="fas fa-check-circle"></i>
            </div>

            <h1 class="display-6 fw-bold mb-3">Predplatné Aktivované!</h1>
            <p class="text-muted mb-4 px-lg-4">
                Ďakujeme za prejavenú dôveru a nákup. Váš účet bol úspešne prepojený a predplatné je plne aktívne. Teraz
                môžete využívať celý systém bez obmedzení.
            </p>

            <?php if (!empty($session_id)): ?>
                <div class="session-id-badge">ID TRANSAKCIE:
                    <?= htmlspecialchars(substr($session_id, 0, 20) . '...'); ?>
                </div>
            <?php endif; ?>

            <div class="success-summary">
                <div class="summary-item">
                    <span class="summary-label">Produkt:</span>
                    <span class="summary-value">
                        <?= htmlspecialchars($plan_name); ?>
                    </span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Cena:</span>
                    <span class="summary-value">
                        <?= htmlspecialchars($plan_price); ?> EUR / mesiac
                    </span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Stav účtu:</span>
                    <span class="summary-value text-success"><i class="fas fa-check-circle me-1"></i>Aktívny</span>
                </div>
            </div>

            <div class="action-btn-group">
                <a href="/admin/" class="btn-action-premium btn-action-primary">
                    <i class="fas fa-arrow-right"></i> Prejsť do administrácie
                </a>
                <a href="/" class="btn-action-premium btn-action-outline">
                    <i class="fas fa-home"></i> Späť na hlavnú stránku
                </a>
            </div>
        </div>
    </div>
</div>