<?php

/**
 * View: Modals/Superadmin_google_ads_modals
 * Superadmin Google Ads Configuration Modals
 *
 * Architectural Role:
 * Modal dialogues for updating Google Ads developer token, customer IDs, conversion trackers, and budget limits.
 *
 * Layout Mode:
 * Modal dialog component included in Superadmin/google_ads.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminGoogleAdsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Superadmin/google_ads.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Create Campaign Modal -->
<div class="modal fade gads-modal" id="createCampaignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-main">
                    <i class="fas fa-plus-circle text-primary me-2"></i>Vytvoriť novú kampaň
                </h5>
                <button type="button" class="btn-close " data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="gads-label">Názov kampane *</label>
                        <input type="text" class="form-control gads-input" id="newCampaignName" placeholder="napr. Zľava Jeseň 2026">
                    </div>
                    <div class="col-md-6">
                        <label class="gads-label">Denný rozpočet (EUR) *</label>
                        <input type="number" class="form-control gads-input" id="newCampaignBudget" value="5" min="1" step="0.5" placeholder="5">
                    </div>
                    <div class="col-12">
                        <label class="gads-label">Cieľová URL adresa (Landing Page) *</label>
                        <input type="url" class="form-control gads-input" id="newCampaignFinalUrl" placeholder="https://lavdin.sk/kampan-1" value="https://lavdin.sk">
                        <div style="color: var(--color-text-muted); font-size: 0.72rem; margin-top: 6px;">
                            <i class="fas fa-info-circle me-1"></i> Stránka, na ktorú sa používateľ dostane po kliknutí na reklamu (napr. /kampan-1, /kampan-2).
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="gads-label">Kľúčové slová (oddelené čiarkou) *</label>
                        <textarea class="form-control gads-input" id="newCampaignKeywords" rows="3" placeholder="online rezervácie, rezervačný systém, lavdin, kaderníctvo">online rezervácie, rezervačný systém, lavdin</textarea>
                        <div style="color: var(--color-text-muted); font-size: 0.72rem; margin-top: 6px;">
                            <i class="fas fa-info-circle me-1"></i> Zadajte kľúčové slová, na ktoré chcete cieliť. Viacero slov oddeľte čiarkou.
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="gads-btn-outline" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="gads-btn-google" id="btnSubmitCreateCampaign">
                    <i class="fas fa-rocket"></i> Vytvoriť kampaň
                </button>
            </div>
        </div>
    </div>
</div>

<!-- View Ads Modal -->
<div class="modal fade gads-modal" id="adsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-main">
                    <i class="fas fa-ad text-primary me-2"></i>Reklamy v kampani: <span id="adsModalCampaignName" style="color: #4285f4;"></span>
                </h5>
                <button type="button" class="btn-close " data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="adsModalContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-3" style="color: var(--color-text-muted);">Načítavam reklamy z Google Ads...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Campaign Metrics Modal -->
<div class="modal fade gads-modal" id="metricsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-main">
                    <i class="fas fa-chart-bar text-primary me-2"></i>Detaily kampane: <span id="metricsModalCampaignName" style="color: #4285f4;"></span>
                </h5>
                <button type="button" class="btn-close " data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="metricsModalContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-3" style="color: var(--color-text-muted);">Načítavam metriky...</p>
                </div>
            </div>
        </div>
    </div>
</div>
