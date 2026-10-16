<?php



/**
 * View: Layout/tenant/components_shared
 * Tenant Subdomain Shared Asset Loader
 *
 * Architectural Role:
 * Shared stylesheet and script loader bundle specifically injected into tenant storefront and service detail pages.
 *
 * Layout Mode:
 * Tenant layout partial included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_tenant_page        Tenant subdomain scope flag
 * @var bool           $is_logged_in          Context variable
 */
?>

<!-- Theme Lightbox -->
<div class="pm-lightbox" id="compactGalleryLightbox">
    <div class="pm-lb-content">
        <button type="button" class="pm-lb-close" id="clClose"><i class="fas fa-times"></i></button>
        <button type="button" class="pm-lb-nav pm-lb-prev" id="clPrev"><i class="fas fa-chevron-left"></i></button>
        <button type="button" class="pm-lb-nav pm-lb-next" id="clNext"><i class="fas fa-chevron-right"></i></button>
        <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt=""
            class="pm-lb-img" id="clImg">
        <p class="pm-lb-caption" id="clCaption"></p>
    </div>
</div>

<!-- --- CART OFFCANVAS --- -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas"
    aria-labelledby="cartOffcanvasLabel"
    style="background: #ffffff; border-left: 1px solid #e5e7eb; color: #111827;">
    <div class="offcanvas-header border-bottom" style="border-color: #e5e7eb !important;">
        <h5 class="offcanvas-title fw-bold text-dark" id="cartOffcanvasLabel"><i
                class="fas fa-shopping-basket text-primary me-2"></i> Váš košík</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column" id="cartBody">
        <div id="cartEmptyState" class="text-center my-auto py-5 text-muted">
            <i class="fas fa-shopping-cart fa-3x mb-3 text-muted"></i>
            <p class="text-muted">Váš košík je zatiaľ prázdny.</p>
        </div>
        <div id="cartItemsContainer" class="flex-grow-1 overflow-auto" style="display:none;">
            <!-- Cart items populated by JS -->
        </div>
    </div>
    <div class="offcanvas-footer p-3 border-top" id="cartFooter" style="display:none; border-color: #e5e7eb !important;">
        <div class="d-flex justify-content-between mb-3 fw-bold fs-5 text-dark">
            <span>Spolu:</span>
            <span id="cartTotalAmount">0.00 €</span>
        </div>
        <button
            class="pm-btn pm-btn-primary btn-lnd-primary w-100 py-3 d-flex justify-content-center align-items-center checkout-cart-btn">
            <i class="fas fa-check me-2"></i> Dokončiť objednávku
        </button>
    </div>
</div>
<!-- --- END CART OFFCANVAS --- -->