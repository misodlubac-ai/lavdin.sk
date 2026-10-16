<?php

/**
 * View: Admin/pos
 * Point of Sale Cash Register & Checkout
 *
 * Architectural Role:
 * Quick checkout register allowing front desk staff to process appointment payments, apply discounts, and record cash/card payments.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminPosController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $reservations          Unpaid appointments awaiting checkout
 * @var array          $products              Retail inventory items for cross-sale
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('IN_LAVDIN')) {
    exit;
}
?>
<div class="container-fluid py-4 h-100" id="posMainContainer">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold text-dark"><i class="fas fa-cash-register text-primary me-2"></i> Pokladňa (POS)
            </h4>
            <p class="text-muted small mb-0">Rýchly predaj služieb a produktov</p>
        </div>
    </div>

    <div class="row h-100 g-4">
        <!-- LEFT PANE: CART -->
        <div class="col-lg-4 d-flex flex-column" style="max-height: calc(100vh - 120px);">
            <div class="card border-0 shadow-sm rounded-3 flex-grow-1 d-flex flex-column overflow-hidden">
                <div class="card-header  border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="fw-bold mb-0">Nákupný košík</h5>
                </div>
                <div class="card-body p-0 flex-grow-1 overflow-auto" id="cartItemsContainer">
                    <!-- Cart items will be rendered here via JS -->
                    <div class="text-center text-muted p-5 mt-5">
                        <i class="fas fa-shopping-basket fa-3x mb-3 opacity-50"></i>
                        <p>Košík je prázdny.<br>Vyberte položky zo zoznamu vpravo.</p>
                    </div>
                </div>
                <div class="card-footer bg-light border-top-0 p-4 rounded-bottom-4">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted fw-bold">Medzisúčet:</span>
                        <span class="fw-bold" id="cartSubtotal">0,00 €</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 align-items-center">
                        <span class="text-muted fw-bold">Sprepitné (Tip):</span>
                        <div class="input-group input-group-sm w-50">
                            <input type="number" class="form-control text-end fw-bold" id="cartTipInput" value="0.00"
                                min="0" step="0.50">
                            <span class="input-group-text">€</span>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mb-4 fs-4 border-top pt-3">
                        <span class="fw-bold text-dark">K úhrade:</span>
                        <span class="fw-bold text-primary" id="cartTotal">0,00 €</span>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <button class="btn btn-outline-success w-100 py-3 fw-bold" data-action="checkout"
                                data-method="cash" id="btnCheckoutCash" disabled>
                                <i class="fas fa-money-bill-wave d-block mb-1 fs-5"></i> HOTOVOSŤ
                            </button>
                        </div>
                        <div class="col-6">
                            <!-- UPDATE 3 [UX-POS-PAYMENT]: current card flow only records an external-terminal payment; it is not Stripe Checkout. -->
                            <?php /* OLD CODE (Update 3)
                            <button class="btn btn-primary w-100 py-3 fw-bold" data-action="checkout" data-method="card" id="btnCheckoutCard" disabled>
                                <i class="fas fa-credit-card d-block mb-1 fs-5"></i> KARTA
                            </button>
                            DÔVOD: Označenie „KARTA“ bolo nejednoznačné a mohlo pôsobiť ako online Stripe platba, hoci backend iba uloží payment_method=card.
                            KEDY VRÁTIŤ: Až keď bude POS karta reálne napojená na online Stripe/terminal flow s potvrdením platby.
                            */ ?>
                            <button class="btn btn-primary w-100 py-3 fw-bold" data-action="checkout" data-method="card"
                                id="btnCheckoutCard" disabled
                                title="Evidencia úhrady cez externý kartový terminál – nejde o online Stripe Checkout.">
                                <i class="fas fa-credit-card d-block mb-1 fs-5"></i> KARTA / TERMINÁL
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT PANE: INVENTORY GRID -->
        <div class="col-lg-8" style="max-height: calc(100vh - 120px); overflow-y: auto;">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header  border-bottom-0 pt-4 pb-0 px-4">
                    <ul class="nav nav-pills mb-3" id="posTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold px-4" id="services-tab" data-bs-toggle="tab"
                                data-bs-target="#services" type="button" role="tab">Služby</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold px-4" id="products-tab" data-bs-toggle="tab"
                                data-bs-target="#products" type="button" role="tab">Produkty</button>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-4 bg-light rounded-bottom-4">
                    <div class="tab-content" id="posTabContent">
                        <!-- SERVICES GRID -->
                        <div class="tab-pane fade show active" id="services" role="tabpanel">
                            <div class="row g-3" id="servicesGrid">
                                <div class="text-center w-100 py-5"><i
                                        class="fas fa-spinner fa-spin fs-4 text-primary"></i></div>
                            </div>
                        </div>
                        <!-- PRODUCTS GRID -->
                        <div class="tab-pane fade" id="products" role="tabpanel">
                            <div class="row g-3" id="productsGrid">
                                <div class="text-center w-100 py-5"><i
                                        class="fas fa-spinner fa-spin fs-4 text-primary"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<style>
.pos-item-card:hover {
    transform: translateY(-5px);
}
</style>