<?php

/**
 * View: Layout/tenant/components/products
 * Tenant Storefront Retail Products Carousel
 *
 * Architectural Role:
 * Featured retail products showcase allowing clients to browse cosmetics and add items to shopping cart.
 *
 * Layout Mode:
 * Tenant component partial.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Tenant\TenantIndexController::index().
 *
 * Layout & Partial Dependencies:
 * - Theme Master: app/Views/Layout/tenant/theme_master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $products              Featured product items for sale
 */
use App\Models\Media;

if (!empty($company['products'])) : ?>
<div class="pm-card reveal-up p-4 p-lg-5" id="products" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <p class="pm-section-label mb-1 text-primary fw-bold" style="font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd !important;">E-shop</p>
            <h3 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; color: #111827;">Naše Produkty</h3>
        </div>
        <a href="/eshop" class="btn-lnd-outline btn btn-sm px-3" style="font-size: 0.85rem; border-radius: 8px !important; white-space: nowrap;">
            <i class="fas fa-store me-1"></i> Otvoriť E-shop
        </a>
    </div>
    <div class="row g-4">
        <?php
        $preview_products = array_slice($company['products'], 0, 4);
    foreach ($preview_products as $p) :
        $prod_img = !empty($p['image']) ? Media::getCompanyUrl($p['image'], '/assets/images/placeholders/service.jpg') : '/assets/images/placeholders/service.jpg';
        ?>
        <div class="col-md-6">
            <div class="h-100 rounded-4 d-flex flex-column overflow-hidden" style="background: #ffffff; border: 1px solid #e5e7eb; box-shadow: 0 2px 4px rgba(0,0,0,0.03); transition: transform 0.25s ease, box-shadow 0.25s ease;">
                <?php if (!empty($prod_img)): ?>
                <div style="height: 180px; overflow: hidden;;">
                    <img src="<?= htmlspecialchars($prod_img); ?>" alt="<?= htmlspecialchars($p['name']); ?>" class="w-100 h-100" style="object-fit: cover;">
                </div>
                <?php endif; ?>
                <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                    <div>
                        <h5 class="fw-bold mb-2" style="font-family: 'Outfit', sans-serif; font-size: 1.1rem; color: #111827;">
                            <?= htmlspecialchars($p['name']) ?>
                        </h5>
                        <p class="small mb-3 text-muted" style="font-family: 'Inter', sans-serif; color: #64748b; line-height: 1.55;">
                            <?= nl2br(htmlspecialchars($p['description'] ?? '')) ?>
                        </p>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3" style="border-top: 1px solid #f1f5f9;">
                        <div class="fs-5 fw-bold" style="font-family: 'Outfit', sans-serif; color: #0d6efd;">
                            <?= number_format((float)$p['price'], 2, ',', ' ') ?> €
                        </div>
                        <button type="button" class="btn-lnd-primary btn btn-sm add-to-cart-btn js-add-to-cart"
                            data-cart-add="<?= htmlspecialchars((string)($p['id'] ?? '')) ?>"
                            data-product-id="<?= htmlspecialchars((string)($p['id'] ?? '')) ?>"
                            data-id="<?= htmlspecialchars((string)($p['id'] ?? '')) ?>"
                            data-product-name="<?= htmlspecialchars($p['name']) ?>"
                            data-product-price="<?= htmlspecialchars((string)($p['price'] ?? '')) ?>"
                            data-bs-toggle="modal" data-bs-target="#wipModal"
                            style="font-size: 0.85rem; padding: 7px 16px; border-radius: 8px !important; text-decoration: none;">
                            <i class="fas fa-cart-plus me-1"></i> Do košíka
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if (count($company['products']) > 4): ?>
    <div class="text-center mt-4">
        <a href="/eshop" class="btn-lnd-outline btn px-4 py-2" style="border-radius: 8px !important; font-weight: 600;">
            Zobraziť všetkých <?= count($company['products']) ?> produktov <i class="fas fa-arrow-right ms-2"></i>
        </a>
    </div>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="pm-card reveal-up text-center p-5" id="products" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
    <i class="fas fa-box-open fa-3x mb-3 text-muted opacity-50"></i>
    <p class="text-muted mb-0 fw-medium">Ponuka produktov sa pripravuje.</p>
</div>
<?php endif; ?>