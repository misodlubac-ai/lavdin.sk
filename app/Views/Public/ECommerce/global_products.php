<?php

/**
 * View: Public/ECommerce/global_products
 * Marketplace Global Products Directory
 *
 * Architectural Role:
 * Marketplace retail catalog aggregating beauty cosmetics, hair products, and salon goods for online purchase.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\EshopController::globalIndex() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $products              List of available retail products
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('IN_LAVDIN')) {
    exit;
}
?>
<?php include dirname(__DIR__) . '/shared_styles.php'; ?>

<link rel="stylesheet"
    href="/assets/css/pages/katalog_modern.css?v=<?= defined('APP_VERSION') ? APP_VERSION : time() ?>">

<div class="container-fluid px-4 px-xl-5 py-4 gp-container">
    <div class="katalog-header katalog-header-products shadow-sm">
        <div class="text-center position-relative z-1">
            <div class="mb-3"><i class="fas fa-shopping-bag fa-3x opacity-75"></i></div>
            <h1 class="fw-bold mb-2">Produkty od overených partnerov</h1>
            <p class="fs-5 opacity-75 mb-0">Objavte profesionálne produkty z našich prevádzok.</p>
        </div>
    </div>

    <div class="row g-4 mb-5 justify-content-center">
        <div class="col-md-6">
            <form class="d-flex gap-2" method="GET" action="/produkty">
                <input type="text" name="q" class="form-control form-control-lg rounded-pill px-4 cat-form-control"
                    placeholder="Hľadať produkt..."
                    value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <?php if (empty($products)): ?>
    <div class="text-center py-5 empty-products-state">
        <i class="fas fa-box-open fa-3x mb-3 opacity-50 empty-products-icon"></i>
        <h3 class="fw-bold empty-products-title">Nenašli sa žiadne produkty</h3>
        <p class="empty-products-text">Skúste zmeniť hľadaný výraz.</p>
    </div>
    <?php else: ?>
    <div class="row g-4">
        <?php foreach ($products as $p): ?>
        <div class="col-md-4 col-lg-3">
            <div class="modern-item-card hover-lift">
                <div class="modern-item-img-wrap gp-item-img-wrap">
                    <?php if (!empty($p['image'])): ?>
                    <img src="<?= htmlspecialchars($p['image']) ?>"
                        alt="<?= htmlspecialchars($p['name']) ?>">
                    <?php else: ?>
                    <div class="w-100 h-100 d-flex align-items-center justify-content-center gp-empty-img">
                        <i class="fas fa-image fa-3x opacity-25"></i>
                    </div>
                    <?php endif; ?>
                    <div class="position-absolute top-0 end-0 m-3 badge bg-primary rounded-pill shadow-sm">
                        <?= htmlspecialchars($p['type'] ?? 'Produkt') ?>
                    </div>
                </div>
                <div class="item-content p-4">
                    <a href="#" data-bs-toggle="modal" data-bs-target="#wipModal"
                        class="text-decoration-none small text-primary fw-bold mb-2 d-inline-block">
                        <i class="fas fa-store me-1"></i>
                        <?= htmlspecialchars($p['company_name']) ?>
                    </a>
                    <h5 class="item-title mb-2">
                        <?= htmlspecialchars($p['name']) ?>
                    </h5>
                    <p class="item-desc flex-grow-1 mb-4">
                        <?= htmlspecialchars(mb_substr($p['description'] ?? '', 0, 80)) ?>...
                    </p>

                    <div class="item-actions d-flex justify-content-between align-items-center mt-auto border-top pt-3 gp-item-actions">
                        <div class="fw-bold fs-4 text-primary">
                            <?= number_format((float)$p['price'], 2, ',', ' ') ?>
                            €
                        </div>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#wipModal"
                            class="btn btn-primary rounded-circle shadow-sm hover-lift-btn gp-cart-btn">
                            <i class="fas fa-shopping-cart"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

