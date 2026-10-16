<?php

/**
 * View: Modals/Public_lead_magnet_modals
 * Public Lead Magnet & Promo Popups
 *
 * Architectural Role:
 * Promotional modal popups capturing client email leads in exchange for discount vouchers and beauty guides.
 *
 * Layout Mode:
 * Modal dialog component included in public discovery pages.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController via View::render().
 *
 * Layout & Partial Dependencies:
 * - Parent View: Public landing pages
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
$show_lead_modal = empty($is_logged_in) && (!empty($is_landing_page) || !empty($is_katalog_page));
if ($show_lead_modal) : ?>
<div class="modal fade" id="leadMagnetModal" tabindex="-1" aria-labelledby="leadMagnetModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
             border: none; box-shadow: 0 15px 35px rgba(118, 75, 162, 0.3);">
            <div class="modal-header border-0 pb-0 justify-content-end">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close">
                </button>
            </div>
            <div class="modal-body text-center px-5 pb-5 pt-0">
                <h2 class="fw-bold mb-3">Získajte 10% zľavu!</h2>
                <p class="mb-4">Zanechajte nám svoj email a pošleme vám zľavový kód
                    <strong>WELCOME10</strong> na váš platený účet.
                </p>
                <form id="leadCaptureForm">
                    <div class="d-flex flex-column gap-2 mb-3">
                        <input type="email" class="form-control form-control-lg border-0 shadow-none" id="leadEmail"
                            placeholder="Váš email..." required style=" padding: 12px 24px;">
                        <button class="btn btn-dark btn-lg w-100" type="submit"
                            style=" padding: 12px 24px;">Získať zľavu</button>
                    </div>
                </form>
                <small class="text-white-50" id="leadMagnetThanks" style="display:none;">Ďakujeme! Kód je
                    WELCOME10.</small>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
