<?php

/**
 * View: Modals/global/upgrade_modal
 * Subscription Upgrade Promotion Dialog
 *
 * Architectural Role:
 * Feature paywall modal prompting tenant admins to upgrade to Pro or Business tier when accessing advanced features.
 *
 * Layout Mode:
 * Global modal partial.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $feature_name          Name of the locked feature
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>
<!-- Upgrade Tier Modal -->
<div class="modal fade" id="upgradeModal" tabindex="-1" aria-labelledby="upgradeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content cat-style-34 border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-lock text-warning fs-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="upgradeModalLabel">Prémiová Funkcia</h5>
                        <p class="text-muted small mb-0">Získajte prístup k novým možnostiam</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <h4 class="fw-bold mb-3 text-dark">Prejdite na vyšší plán</h4>
                <p class="text-muted mb-4" style="font-size: 1.05rem;">
                    Táto funkcia je dostupná len pre vyššie predplatné. Odomknite naplno potenciál vášho biznisu a získajte prístup ku všetkým profesionálnym nástrojom.
                </p>
                <div class="d-grid gap-2">
                    <a href="<?= PANEL_URL; ?>/admin/settings?view=subscription" class="btn btn-warning btn-lg fw-bold rounded-pill text-dark shadow-sm">
                        <i class="fas fa-arrow-up me-2"></i> Zobraziť možnosti plánov
                    </a>
                    <button type="button" class="btn btn-light rounded-pill mt-2" data-bs-dismiss="modal">Neskôr</button>
                </div>
            </div>
        </div>
    </div>
</div>
