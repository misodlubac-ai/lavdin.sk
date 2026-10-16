<?php


/**
 * View: Modals/global/cookie_consent
 * GDPR Cookie Consent Preference Banner
 *
 * Architectural Role:
 * GDPR/ePrivacy compliant cookie preferences banner allowing visitors to toggle essential, analytics, and marketing cookies.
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
 * @var string|null    $nonce                 CSP security nonce
 */
?>

<!-- Cookie Consent Banner -->
<div id="cookieBanner" class="cookie-banner" style="display: none;">
    <div class="cookie-content">
        <h4><i class="fas fa-cookie-bite text-warning"></i> Nastavenie súkromia</h4>
        <p>
            Nevyhnutné technológie sú vždy aktívne. Analytické a marketingové technológie môžete povoliť alebo odmietnuť.
            <a href="/cookies" class="text-primary text-decoration-none fw-bold">Viac o cookies</a>.
        </p>
    </div>
    <div class="cookie-actions">
        <!-- UPDATE 1: use the agreed three-action wording. No legal text is embedded here. -->
        <button type="button" class="btn-cookie btn-cookie-custom" id="rejectOptionalCookies">Odmietnuť nepovinné</button>
        <button type="button" class="btn-cookie btn-cookie-custom" data-bs-toggle="modal" data-bs-target="#cookieSettingsModal">Nastaviť podľa seba</button>
        <button type="button" class="btn-cookie btn-cookie-accept" id="acceptAllCookies">Prijať všetko</button>
    </div>
</div>

<!-- Cookie Settings Modal -->
<div class="modal fade" id="cookieSettingsModal" tabindex="-1" aria-labelledby="cookieSettingsModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 p-3 rounded-1px d-flex align-items-center justify-content-center"
                        style="width: 50px; height: 50px;">
                        <i class="fas fa-user-shield text-primary"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-800 mb-0" id="cookieSettingsModalLabel">Nastavenie súkromia</h5>
                        <p class="text-muted small mb-0">Zvoľte, ktoré cookies povolíte</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="cookie-options">
                    <!-- Functional -->
                    <!-- UPDATE 1: the necessary category is intentionally always enabled; wording matches the approved cookie UI model. -->
                    <div class="cookie-option">
                        <div class="cookie-option-info">
                            <h6>Nevyhnutné – vždy aktívne</h6>
                            <p>Tieto cookies sú potrebné pre fungovanie webu a bezpečnosť. Bez nich web nebude pracovať
                                správne.</p>
                        </div>
                        <label class="cookie-switch">
                            <input type="checkbox" checked disabled>
                            <span class="cookie-slider"></span>
                        </label>
                    </div>

                    <!-- Analytical -->
                    <div class="cookie-option">
                        <div class="cookie-option-info">
                            <h6>Analytické</h6>
                            <p>Pomáhajú nám pochopiť, ako návštevníci používajú náš web, aby sme ho mohli neustále
                                zlepšovať.</p>
                        </div>
                        <label class="cookie-switch">
                            <input type="checkbox" id="cookieAnalytical">
                            <span class="cookie-slider"></span>
                        </label>
                    </div>

                    <!-- Marketing -->
                    <div class="cookie-option">
                        <div class="cookie-option-info">
                            <h6>Marketingové</h6>
                            <p>Používajú sa na sledovanie návštevníkov naprieč webmi. Cieľom je zobraziť reklamy, ktoré
                                sú relevantné pre vás.</p>
                        </div>
                        <label class="cookie-switch">
                            <input type="checkbox" id="cookieMarketing">
                            <span class="cookie-slider"></span>
                        </label>
                    </div>
                </div>
            </div>
            <!-- UPDATE 1: modal footer mirrors the agreed reject/save/accept-all actions and links to the canonical Cookies document. -->
            <div class="modal-footer p-4 pt-0">
                <a href="/cookies" class="btn btn-link me-auto">Viac o cookies</a>
                <button type="button" class="btn btn-light px-4 fw-bold rounded-1px" id="rejectOptionalCookiesModal">Odmietnuť nepovinné</button>
                <button type="button" class="btn btn-primary px-4 fw-bold rounded-1px" id="saveCookieSettings">Uložiť nastavenia</button>
                <button type="button" class="btn btn-primary px-4 fw-bold rounded-1px" id="acceptAllCookiesModal">Prijať všetko</button>
            </div>
        </div>
    </div>
</div>
<?php

if (empty($cookies_on)):
    $cookies_on = true;

endif;
