<?php


/**
 * View: Public/ECommerce/gift_cards
 * Gift Cards & Vouchers Purchase Storefront
 *
 * Architectural Role:
 * Public gift card purchase page allowing clients to select voucher value, recipient details, and personalized message.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\GiftCardController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant salon details
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('IN_LAVDIN')) {
    exit;
}
?>
<div class="container py-5 mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-lg rounded-3 overflow-hidden">
                <div class="card-header border-bottom-0 bg-primary bg-opacity-10 py-5 text-center position-relative">
                    <?php if (!empty($company['logo'])): ?>
                    <img src="<?= htmlspecialchars($company['logo']) ?>" alt="<?= htmlspecialchars($company['name']) ?>"
                        class="rounded-circle shadow  p-2 mb-3"
                        style="width: 80px; height: 80px; object-fit: contain;">
                    <?php else: ?>
                    <div class="rounded-circle shadow  d-inline-flex align-items-center justify-content-center mb-3"
                        style="width: 80px; height: 80px;">
                        <i class="fas fa-store fa-2x text-primary"></i>
                    </div>
                    <?php endif; ?>
                    <h2 class="fw-bold text-dark mb-0">Darčeková poukážka</h2>
                    <p class="text-muted mb-0"><?= htmlspecialchars($company['name']) ?></p>
                </div>
                <div class="card-body p-4 p-md-5">
                    <form id="purchaseGiftCardForm">
                        <input type="hidden" name="company_id" value="<?= $company['id'] ?>">

                        <div class="mb-4">
                            <label class="form-label fw-bold">Hodnota poukážky (€)</label>
                            <div class="d-flex gap-2 flex-wrap mb-3">
                                <button type="button" class="btn btn-outline-primary value-btn" data-value="20">20
                                    €</button>
                                <button type="button" class="btn btn-outline-primary value-btn" data-value="50">50
                                    €</button>
                                <button type="button" class="btn btn-outline-primary value-btn" data-value="100">100
                                    €</button>
                                <button type="button" class="btn btn-outline-primary value-btn active"
                                    data-value="custom">Iná suma</button>
                            </div>
                            <input type="number" class="form-control form-control-lg" id="customValueInput" name="value"
                                required min="10" step="1" placeholder="Zadajte sumu (napr. 75)">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Pre koho je poukážka? (Automatické doručenie)</label>
                            <input type="text" class="form-control mb-2" name="recipient_name"
                                placeholder="Meno obdarovaného (voliteľné)">
                            <input type="email" class="form-control mb-2" name="recipient_email"
                                placeholder="Email obdarovaného (voliteľné - zašleme mu kód)">
                            <textarea class="form-control" name="recipient_message" rows="2"
                                placeholder="Krátky odkaz pre obdarovaného (voliteľné)"></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Vaše údaje (kam zašleme poukážku)</label>
                            <input type="email" class="form-control mb-2" name="buyer_email" required
                                placeholder="Váš email *">
                            <input type="text" class="form-control mb-2" name="buyer_name" required
                                placeholder="Vaše meno a priezvisko *">
                            <input type="tel" class="form-control" name="buyer_phone" placeholder="Váš telefón">
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold rounded-3 shadow-sm py-3"
                            id="btnPurchase">
                            Prejsť k platbe <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

