<?php

/**
 * View: Public/ECommerce/cart_success
 * Retail Order Purchase Confirmation
 *
 * Architectural Role:
 * Order confirmation screen confirming successful retail purchase with order number, line items, and delivery estimate.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\CartController::success() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $order                 Completed order record and items
 * @var array          $company               Tenant salon entity
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>

<?php require_once dirname(__DIR__, 2) . '/Layout/navbar/navbar.php'; ?>

<div class="container py-5 mt-5 text-center">
    <div class="card shadow-sm border-0 rounded-3 p-5 mx-auto" style="max-width: 600px;">
        <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
        <h1 class="fw-bold mb-3">Objednávka bola prijatá!</h1>
        <p class="text-muted fs-5 mb-4">
            Ďakujeme za váš nákup. Vaša platba sa momentálne spracováva a po jej úspešnom overení bude objednávka dokončená.
            O ďalších krokoch vás budeme informovať e-mailom.
        </p>
        <div>
            <a href="/user/?view=overview" class="btn btn-primary rounded-pill px-4 py-2 me-2">Prejsť na profil</a>
            <a href="/" class="btn btn-outline-secondary rounded-pill px-4 py-2">Späť domov</a>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/Layout/core/footer.php'; ?>
