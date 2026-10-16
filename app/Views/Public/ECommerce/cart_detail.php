<?php

/**
 * View: Public/ECommerce/cart_detail
 * Shopping Cart & Checkout Overview
 *
 * Architectural Role:
 * Shopping cart detail page allowing quantity adjustments, coupon entry, shipping method selection, and checkout initiation.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\CartController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $cart                  Shopping cart items and pricing breakdown
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>

<?php require_once dirname(__DIR__, 2) . '/Layout/navbar/navbar.php'; ?>

<div class="container py-5 mt-5">
    <div class="mb-4">
        <h1 class="fw-bold">Nákupný košík</h1>
    </div>

    <?php if (empty($cartItems)): ?>
        <div class="card shadow-sm border-0 rounded-3 text-center py-5">
            <i class="fas fa-shopping-cart fa-4x text-muted mb-3 opacity-25"></i>
            <h3 class="text-muted">Váš košík je momentálne prázdny</h3>
            <a href="/" class="btn btn-primary mt-3 px-4">Pokračovať v nákupe</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="px-4 py-3">Položka</th>
                                        <th class="px-4 py-3 text-center">Množstvo</th>
                                        <th class="px-4 py-3 text-end">Cena</th>
                                        <th class="px-4 py-3 text-end">Spolu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cartItems as $item): ?>
                                        <tr>
                                            <td class="px-4 py-3">
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($item['name']) ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($item['company_name']) ?> | <?= $item['type'] ?></small>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <?= $item['quantity'] ?> ks
                                            </td>
                                            <td class="px-4 py-3 text-end">
                                                <?= number_format($item['price'], 2, ',', ' ') ?> €
                                            </td>
                                            <td class="px-4 py-3 text-end fw-bold">
                                                <?= number_format($item['subtotal'], 2, ',', ' ') ?> €
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm border-0 rounded-3 sticky-top" style="top: 100px;">
                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-4">Súhrn objednávky</h4>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Medzisúčet:</span>
                            <span class="fw-bold"><?= number_format($totalPrice, 2, ',', ' ') ?> €</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold fs-5">K úhrade:</span>
                            <span class="fw-bold fs-5 text-primary"><?= number_format($totalPrice, 2, ',', ' ') ?> €</span>
                        </div>

                        <form action="/api/cart/checkout" method="POST">
                            <?php csrf_field(); ?>
                            <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold fs-5">
                                <i class="fas fa-credit-card me-2"></i> Prejsť k platbe
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__, 2) . '/Layout/core/footer.php'; ?>
