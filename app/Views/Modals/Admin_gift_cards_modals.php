<?php

/**
 * View: Modals/Admin_gift_cards_modals
 * Admin Gift Cards Management Modals
 *
 * Architectural Role:
 * Modal dialogues for issuing new digital salon gift cards, topping up balances, and checking voucher redemptions.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/gift_cards.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminGiftCardsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/gift_cards.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Modal Generate -->
<div class="modal fade" id="generateGiftCardModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-3 border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Nová darčeková poukážka</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="generateGiftCardForm">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hodnota poukážky (€)</label>
                        <input type="number" class="form-control" name="value" required min="1" step="1" placeholder="Napr. 50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Platnosť (voliteľné)</label>
                        <input type="date" class="form-control" name="expires_at">
                        <small class="text-muted">Ak nevyplníte, platnosť bude neobmedzená.</small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 rounded-3 py-2 fw-semibold">Vytvoriť poukážku</button>
                </form>
            </div>
        </div>
    </div>
</div>
