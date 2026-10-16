<?php

/**
 * View: Public/ECommerce/packages
 * Service Packages & Bundles Showcase
 *
 * Architectural Role:
 * Public showcase for multi-treatment service packages, promotional bundles, and seasonal salon packages.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\PackageController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $packages              Available service package bundles
 * @var array          $company               Tenant salon details
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('IN_LAVDIN')) {
    exit;
}
/**
 * @var array $company
 * @var array $packages
 */
?><?php include dirname(__DIR__) . '/shared_styles.php'; ?><div class="container py-5 mt-5">
    <div class="text-center mb-5">
        <?php if (!empty($company['logo'])): ?><img src="<?= htmlspecialchars($company['logo']) ?>" alt="<?= htmlspecialchars($company['name']) ?>" class="rounded-circle shadow  p-2 mb-3" style="width: 80px; height: 80px; object-fit: contain;">
        <?php else: ?><div class="rounded-circle shadow  d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                <i class="fas fa-store fa-2x text-primary"></i>
            </div>
        <?php endif; ?><h2 class="fw-bold text-dark mb-0">Balíčky služieb a permanentky</h2>
        <p class="text-muted"><?= htmlspecialchars($company['name']) ?></p>
    </div>

    <?php if (empty($packages)): ?><div class="text-center py-5">
            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">Táto prevádzka zatiaľ neponúka žiadne balíčky.</h5>
        </div>
    <?php else: ?><div class="row g-4 justify-content-center">
            <?php foreach ($packages as $pkg): ?><div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm rounded-3 package-card transition-hover">
                        <div class="card-header bg-primary bg-opacity-10 border-0 pt-4 pb-3 text-center rounded-top-4">
                            <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($pkg['name']) ?></h4>
                            <div class="text-primary fw-bolder fs-3 mb-0"><?= number_format($pkg['price'], 2, ',', ' ') ?> €</div>
                            <?php if (!empty($pkg['description'])): ?><p class="small text-muted mt-2 mb-0 px-3"><?= htmlspecialchars($pkg['description']) ?></p>
                            <?php endif; ?></div>
                        <div class="card-body p-4 d-flex flex-column">
                            <h6 class="fw-bold mb-3 text-uppercase small text-muted">Čo balíček obsahuje:</h6>
                            <ul class="list-unstyled mb-4 flex-grow-1">
                                <?php foreach ($pkg['items'] as $item): ?><li class="mb-2 d-flex align-items-start">
                                        <i class="fas fa-check-circle text-success mt-1 me-2"></i>
                                        <span><strong><?= (int)$item['quantity'] ?>x</strong> <?= htmlspecialchars($item['service_name']) ?></span>
                                    </li>
                                <?php endforeach; ?></ul>
                            <div class="bg-light rounded p-3 text-center mb-4 small">
                                <i class="fas fa-clock text-muted me-1"></i> Platnosť: <strong><?= (int)$pkg['validity_days'] ?>
 dní</strong> od zakúpenia
                            </div>
                            
                            <form id="purchaseForm_<?= $pkg['id'] ?>" class="form-purchase-package" data-package-id="<?= $pkg['id'] ?>">
                                <input type="hidden" name="company_id" value="<?= $company['id'] ?>">
                                <input type="hidden" name="package_id" value="<?= $pkg['id'] ?>">
                                <input type="hidden" name="price" value="<?= $pkg['price'] ?>">
                                
                                <div class="mb-3">
                                    <input type="email" class="form-control" name="buyer_email" required placeholder="Váš email *">
                                </div>
                                <div class="mb-3">
                                    <input type="text" class="form-control" name="buyer_name" required placeholder="Vaše meno a priezvisko *">
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 rounded-3" id="btnPurchase_<?= $pkg['id'] ?>">
                                    Kúpiť balíček <i class="fas fa-shopping-cart ms-1"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?></div>
    <?php endif; ?></div>




