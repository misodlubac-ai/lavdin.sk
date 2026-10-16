<?php



/**
 * View: Public/ECommerce/gift_card_success
 * Gift Card Purchase Receipt
 *
 * Architectural Role:
 * Gift card purchase confirmation screen displaying digital voucher code, value, validity period, and print/PDF trigger.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\GiftCardController::success() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $gift_card             Purchased voucher entity and code
 * @var array          $company               Tenant salon details
 * @var array          $giftCard              Context variable
 * @var int|Countable  $amount                Context variable
 */
if (!defined('IN_LAVDIN')) {
    exit;
}
?>
<div class="container py-5 mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-lg rounded-3 overflow-hidden text-center p-4 p-md-5">
                <div class="mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle" style="width: 80px; height: 80px;">
                        <i class="fas fa-check-circle fa-3x"></i>
                    </div>
                </div>
                <h2 class="fw-bold text-dark mb-3">Platba bola úspešná!</h2>
                <p class="text-muted mb-4">Ďakujeme za váš nákup. Vaša darčeková poukážka do <strong><?= htmlspecialchars($company['name']) ?></strong> je pripravená.</p>

                <div class="bg-light rounded-3 p-4 mb-4 border border-1 shadow-sm position-relative overflow-hidden">
                    <div class="position-absolute top-0 end-0 p-3 opacity-25">
                        <i class="fas fa-gift fa-4x text-primary"></i>
                    </div>
                    <div class="position-relative z-1">
                        <p class="text-muted text-uppercase fw-bold small mb-1">Kód poukážky</p>
                        <h3 class="fw-bolder text-primary mb-3 user-select-all font-monospace border-bottom pb-2 border-primary border-opacity-25">
                            <?= htmlspecialchars($code ?? '') ?>
                        </h3>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <p class="text-muted small mb-0">Hodnota</p>
                                <h4 class="fw-bold mb-0"><?= number_format((float)$amount, 2, ',', ' ') ?> &euro;</h4>
                            </div>
                            <?php if (!empty($recipient_email)): ?>
                                <div class="text-end">
                                    <p class="text-muted small mb-0">Zaslané na</p>
                                    <span class="badge bg-secondary rounded-pill"><?= htmlspecialchars($recipient_email) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($recipient_email)): ?>
                    <p class="small text-muted mb-4"><i class="fas fa-envelope-open-text text-primary me-2"></i> Kód poukážky sme úspešne odoslali aj obdarovanému na email so sprievodnou grafikou.</p>
                <?php endif; ?>

                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                    <a href="/katalog" class="btn btn-outline-primary px-4 py-2 fw-bold rounded-pill">
                        Späť na služby
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>