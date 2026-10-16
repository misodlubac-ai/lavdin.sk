<?php

/**
 * View: Tenant/eshop
 * Tenant Retail E-Shop Storefront
 *
 * Architectural Role:
 * Tenant retail e-commerce storefront page. Displays physical products, beauty cosmetics,
 * salon merchandise, category filtering, cart operations, and checkout triggers.
 *
 * Layout Mode:
 * Layout/master.php (with $is_tenant_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Tenant\TenantEshopController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Public_tenant_modals.php
 * - Shared Styles: /assets/css/pages/katalog_modern.css
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant business profile, settings, and branding
 * @var array          $products              Catalog of physical products and inventory items
 * @var string|null    $page_title            Storefront page title string
 * @var bool|null      $is_tenant_page        Flag indicating tenant storefront scope
 */
if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Tenant E-Shop Page
 * Fully redesigned to Lavdin's modern light visual language.
 *
 * @var array $company
 * @var array $products
 * @var string|null $page_title
 * @var bool|null $is_tenant_page
 */

// Strictly preserve products data and extract categories
$products = is_array($products ?? null) ? $products : [];
$categories = [];
foreach ($products as $p) {
    $cat = trim((string)($p['category_name'] ?? $p['category'] ?? (!empty($p['product_type']) && $p['product_type'] !== 'physical' ? ucfirst($p['product_type']) : '')));
    if ($cat !== '' && !in_array($cat, $categories, true)) {
        $categories[] = $cat;
    }
}

$activeSearch = trim((string)($_GET['q'] ?? ''));
$companyName = (string)($company['name'] ?? 'Naša Prevádzka');
?>

<link rel="stylesheet" href="/assets/css/pages/katalog_modern.css?v=<?= defined('APP_VERSION') ? APP_VERSION : time() ?>">

<style>
/* ─────────────────────────────────────────────────────────────
   Lavdin Light Visual Language — Tenant E-Shop Scoped Overrides
   ───────────────────────────────────────────────────────────── */
.lnd-eshop-wrapper {
    background-color: #f8fafc;
    min-height: 100vh;
    padding: 130px 0 90px;
    color: #111827;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
}

.lnd-eshop-header-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 20px !important;
    padding: 2.5rem 2rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.lnd-eshop-badge {
    background-color: #eff6ff;
    color: #0d6efd;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 0.4rem 0.9rem;
    border-radius: 9999px !important;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.lnd-eshop-title {
    font-family: 'Outfit', 'Inter', sans-serif;
    font-size: clamp(2rem, 3.5vw, 2.75rem);
    font-weight: 800;
    color: #111827;
    letter-spacing: -0.03em;
    line-height: 1.15;
}

.lnd-eshop-subtitle {
    font-size: 1.05rem;
    color: #4b5563;
    max-width: 650px;
    line-height: 1.55;
}

/* Category Filter Chips */
.eshop-cat-chips-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    align-items: center;
}

.eshop-cat-chip {
    background: #ffffff !important;
    color: #374151 !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 9999px !important;
    font-size: 0.85rem;
    font-weight: 600;
    padding: 0.5rem 1.15rem !important;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}

.eshop-cat-chip:hover {
    color: #0d6efd !important;
    border-color: #0d6efd !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px -2px rgba(13, 110, 253, 0.2) !important;
}

.eshop-cat-chip.active {
    background-color: #0d6efd !important;
    border-color: #0d6efd !important;
    color: #ffffff !important;
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.25) !important;
}

/* Search input */
.eshop-search-input {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 9999px !important;
    padding: 0.75rem 1.25rem 0.75rem 3rem !important;
    font-size: 0.95rem;
    color: #111827 !important;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    transition: all 0.2s ease;
}

.eshop-search-input:focus {
    border-color: #0d6efd !important;
    box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.12) !important;
    outline: none;
}

/* Product Cards */
.eshop-product-card {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.eshop-product-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15) !important;
}

.eshop-product-img-wrap {
    height: 220px;
    position: relative;
    overflow: hidden;
    background-color: #f8fafc;
}

.eshop-product-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.eshop-product-card:hover .eshop-product-img-wrap img {
    transform: scale(1.05);
}

.eshop-product-title {
    font-size: 1.125rem;
    font-weight: 700;
    color: #111827;
    margin-bottom: 0.4rem;
    line-height: 1.35;
}

.eshop-product-desc {
    font-size: 0.875rem;
    color: #4b5563;
    line-height: 1.5;
    margin-bottom: 1.25rem;
}

.eshop-price-tag {
    font-family: 'Outfit', 'Inter', sans-serif;
    font-size: 1.35rem;
    font-weight: 800;
    color: #0d6efd;
}

/* Add to cart button */
.btn-eshop-primary {
    background-color: #0d6efd !important;
    color: #ffffff !important;
    border: none !important;
    border-radius: 8px !important;
    padding: 0.6rem 1.1rem !important;
    font-size: 0.9rem;
    font-weight: 600 !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 2px 6px rgba(13, 110, 253, 0.15);
}

.btn-eshop-primary:hover {
    background-color: #0b5ed7 !important;
    color: #ffffff !important;
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(13, 110, 253, 0.25);
}

/* Quantity Controls */
.eshop-qty-wrap {
    display: inline-flex;
    align-items: center;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #ffffff;
    overflow: hidden;
}

.eshop-qty-btn {
    border: none;
   ;
    color: #4b5563;
    width: 32px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    cursor: pointer;
    transition: background 0.15s;
}

.eshop-qty-btn:hover {
    background: #e2e8f0;
    color: #111827;
}

.eshop-qty-input {
    width: 38px;
    height: 36px;
    border: none;
    text-align: center;
    font-weight: 700;
    font-size: 0.875rem;
    color: #111827;
    background: #ffffff;
    padding: 0;
}

.eshop-qty-input:focus {
    outline: none;
}

/* Cart Trigger Buttons */
.eshop-header-cart-btn {
    background: #ffffff !important;
    color: #111827 !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 9999px !important;
    padding: 0.6rem 1.25rem !important;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.eshop-header-cart-btn:hover {
    border-color: #0d6efd !important;
    color: #0d6efd !important;
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(13, 110, 253, 0.15);
}

.eshop-floating-cart-btn {
    position: fixed;
    bottom: 28px;
    right: 28px;
    width: 58px;
    height: 58px;
    border-radius: 50% !important;
    background-color: #0d6efd !important;
    color: #ffffff !important;
    border: none !important;
    box-shadow: 0 10px 25px rgba(13, 110, 253, 0.35) !important;
    z-index: 1045;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s;
    cursor: pointer;
}

.eshop-floating-cart-btn:hover {
    transform: scale(1.08) translateY(-2px);
    box-shadow: 0 14px 30px rgba(13, 110, 253, 0.45) !important;
}

/* Empty State Card */
.eshop-empty-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 20px !important;
    padding: 4rem 2rem;
    text-align: center;
    max-width: 680px;
    margin: 2rem auto;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
}

.eshop-empty-icon-bubble {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background-color: #eff6ff;
    color: #0d6efd;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.5rem;
}
</style>

<?php require_once dirname(__DIR__) . '/Layout/tenant/tenant_navbar.php'; ?>

<main class="lnd-eshop-wrapper">
    <div class="container">
        <!-- Breadcrumb / Back Navigation -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="/" class="text-decoration-none d-inline-flex align-items-center gap-2 text-muted fw-semibold fs-sm">
                <i class="fas fa-arrow-left"></i> Späť na profil prevádzky
            </a>
            
            <!-- Top Cart Trigger Button -->
            <button type="button"
                class="eshop-header-cart-btn"
                data-bs-toggle="offcanvas"
                data-bs-target="#cartOffcanvas"
                id="cartToggleButton"
                aria-label="Otvoriť nákupný košík">
                <i class="fas fa-shopping-basket text-primary fs-5"></i>
                <span>Košík</span>
                <span class="badge rounded-pill bg-primary cart-counter" id="cartItemCount" style="display: none;">0</span>
            </button>
        </div>

        <!-- E-Shop Header Card -->
        <div class="lnd-eshop-header-card">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="lnd-eshop-badge mb-3">
                        <i class="fas fa-store"></i> Oficiálny E-Shop
                    </div>
                    <h1 class="lnd-eshop-title mb-2">Naše Produkty</h1>
                    <p class="lnd-eshop-subtitle mb-0">
                        Objavte overené profesionálne produkty priamo od <strong><?= htmlspecialchars($companyName) ?></strong>. Objednajte pohodlne online.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-inline-flex align-items-center gap-3 p-3 rounded-4 bg-body-tertiary border" style="border-color: #e5e7eb !important;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-primary" style="width: 48px; height: 48px; background-color: #eff6ff;">
                            <i class="fas fa-shield-alt fs-4"></i>
                        </div>
                        <div class="text-start">
                            <div class="fw-bold fs-sm text-dark">Priamo od predajcu</div>
                            <div class="text-muted fs-xs">Originálny tovar a podpora</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="row g-3 align-items-center mb-4">
            <div class="col-md-5 col-lg-4">
                <div class="position-relative">
                    <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text"
                        id="eshopSearchInput"
                        class="form-control eshop-search-input"
                        placeholder="Hľadať produkt podľa názvu..."
                        value="<?= htmlspecialchars($activeSearch) ?>"
                        aria-label="Hľadať produkt">
                </div>
            </div>
            
            <div class="col-md-7 col-lg-8">
                <div class="eshop-cat-chips-wrap justify-content-md-end">
                    <button type="button" class="eshop-cat-chip active" data-category="all">
                        <i class="fas fa-th-large me-1"></i> Všetky produkty (<?= count($products) ?>)
                    </button>
                    <?php foreach ($categories as $cat): ?>
                        <button type="button" class="eshop-cat-chip" data-category="<?= htmlspecialchars($cat) ?>">
                            <?= htmlspecialchars($cat) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if (empty($products)): ?>
            <!-- Strictly preserved Empty State -->
            <div class="eshop-empty-card">
                <div class="eshop-empty-icon-bubble">
                    <i class="fas fa-box-open fa-3x"></i>
                </div>
                <h3 class="fw-bold mb-2" style="color: #111827;">Zatiaľ tu nie sú žiadne produkty</h3>
                <p class="text-muted mb-4">Táto prevádzka momentálne nemá zverejnené žiadne produkty na predaj.</p>
                <a href="/" class="btn-eshop-primary rounded-pill px-4 py-2">
                    <i class="fas fa-home me-1"></i> Návrat na profil
                </a>
            </div>
        <?php else: ?>
            <!-- Product Cards Grid -->
            <div class="row g-4" id="eshopProductGrid">
                <?php foreach ($products as $p):
                    $pId = (int)($p['id'] ?? 0);
                    $pName = (string)($p['name'] ?? '');
                    $pDesc = (string)($p['description'] ?? '');
                    $pPrice = (float)($p['price'] ?? 0.0);
                    $pImage = (string)($p['image'] ?? $p['image_path'] ?? '');
                    $pType = (string)($p['product_type'] ?? 'physical');
                    $pCat = trim((string)($p['category_name'] ?? $p['category'] ?? ($pType !== 'physical' ? ucfirst($pType) : '')));
                    ?>
                    <div class="col-sm-6 col-lg-4 col-xl-3 eshop-product-col"
                        data-product-id="<?= $pId ?>"
                        data-name="<?= htmlspecialchars(mb_strtolower($pName)) ?>"
                        data-desc="<?= htmlspecialchars(mb_strtolower($pDesc)) ?>"
                        data-category="<?= htmlspecialchars($pCat) ?>">
                        
                        <div class="eshop-product-card">
                            <div class="eshop-product-img-wrap">
                                <?php if (!empty($pImage)): ?>
                                    <img src="<?= htmlspecialchars($pImage) ?>"
                                        alt="<?= htmlspecialchars($pName) ?>"
                                        loading="lazy">
                                <?php else: ?>
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                        <i class="fas fa-image fa-3x opacity-25"></i>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($pCat)): ?>
                                    <span class="position-absolute top-0 start-0 m-3 badge rounded-pill px-3 py-2 fw-semibold"
                                        style="background: rgba(17, 24, 39, 0.75); color: #ffffff; backdrop-filter: blur(4px); font-size: 0.75rem;">
                                        <?= htmlspecialchars($pCat) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <h5 class="eshop-product-title" title="<?= htmlspecialchars($pName) ?>">
                                    <?= htmlspecialchars($pName) ?>
                                </h5>
                                
                                <p class="eshop-product-desc flex-grow-1">
                                    <?= htmlspecialchars(mb_substr($pDesc, 0, 85)) ?><?= mb_strlen($pDesc) > 85 ? '...' : '' ?>
                                </p>
                                
                                <div class="pt-3 mt-auto border-top d-flex flex-column gap-3" style="border-color: #e5e7eb !important;">
                                    <div class="d-flex justify-content-between align-items-baseline">
                                        <span class="text-muted fs-xs text-uppercase fw-semibold" style="letter-spacing: 0.5px;">Cena</span>
                                        <span class="eshop-price-tag">
                                            <?= number_format($pPrice, 2, ',', ' ') ?> €
                                        </span>
                                    </div>

                                    <!-- Quantity Input & Add to Cart Hooks -->
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="eshop-qty-wrap" title="Množstvo">
                                            <button type="button" class="eshop-qty-btn qty-minus-btn" aria-label="Znížiť">-</button>
                                            <input type="number"
                                                class="eshop-qty-input item-qty-input"
                                                value="1"
                                                min="1"
                                                max="99"
                                                aria-label="Množstvo pre <?= htmlspecialchars($pName) ?>">
                                            <button type="button" class="eshop-qty-btn qty-plus-btn" aria-label="Zvýšiť">+</button>
                                        </div>
                                        
                                        <button type="button"
                                            class="btn-eshop-primary flex-grow-1 add-to-cart-btn js-add-to-cart"
                                            data-cart-add="true"
                                            data-id="<?= $pId ?>"
                                            data-product-id="<?= $pId ?>"
                                            data-product-name="<?= htmlspecialchars($pName) ?>"
                                            data-product-price="<?= $pPrice ?>"
                                            data-type="product"
                                            title="Pridať do košíka">
                                            <i class="fas fa-cart-plus"></i>
                                            <span>Do košíka</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Client-side No Filter Results Notice -->
            <div id="eshopNoFilterNotice" class="eshop-empty-card my-4" style="display: none;">
                <div class="eshop-empty-icon-bubble">
                    <i class="fas fa-search fa-3x"></i>
                </div>
                <h4 class="fw-bold mb-2" style="color: #111827;">Nenašli sa žiadne vyhovujúce produkty</h4>
                <p class="text-muted mb-3">Skúste zmeniť zadaný výraz vo vyhľadávaní alebo vyberte inú kategóriu.</p>
                <button type="button" class="btn btn-outline-primary rounded-pill px-4 py-2" id="eshopResetFiltersBtn">
                    Zobraziť všetky produkty
                </button>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Floating Cart Drawer Trigger -->
<button type="button"
    class="eshop-floating-cart-btn"
    data-bs-toggle="offcanvas"
    data-bs-target="#cartOffcanvas"
    aria-label="Otvoriť nákupný košík">
    <i class="fas fa-shopping-basket fs-5"></i>
    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-counter" style="display: none; font-size: 0.75rem;">0</span>
</button>

<script>
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('eshopSearchInput');
        const catChips = document.querySelectorAll('.eshop-cat-chip');
        const productCols = document.querySelectorAll('.eshop-product-col');
        const noFilterNotice = document.getElementById('eshopNoFilterNotice');
        const resetBtn = document.getElementById('eshopResetFiltersBtn');

        let activeCategory = 'all';

        function applyFilter() {
            const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
            let visibleCount = 0;

            productCols.forEach(col => {
                const name = col.getAttribute('data-name') || '';
                const desc = col.getAttribute('data-desc') || '';
                const cat = col.getAttribute('data-category') || '';

                const matchesQuery = !query || name.includes(query) || desc.includes(query);
                const matchesCat = (activeCategory === 'all') || (cat.toLowerCase() === activeCategory.toLowerCase());

                if (matchesQuery && matchesCat) {
                    col.style.display = '';
                    visibleCount++;
                } else {
                    col.style.display = 'none';
                }
            });

            if (noFilterNotice) {
                noFilterNotice.style.display = (visibleCount === 0 && productCols.length > 0) ? 'block' : 'none';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilter);
        }

        catChips.forEach(chip => {
            chip.addEventListener('click', function(e) {
                e.preventDefault();
                catChips.forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                activeCategory = this.getAttribute('data-category') || 'all';
                applyFilter();
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                if (searchInput) searchInput.value = '';
                catChips.forEach(c => c.classList.remove('active'));
                const allChip = document.querySelector('.eshop-cat-chip[data-category="all"]');
                if (allChip) allChip.classList.add('active');
                activeCategory = 'all';
                applyFilter();
            });
        }

        // Quantity Increment / Decrement
        document.querySelectorAll('.eshop-product-card').forEach(card => {
            const minusBtn = card.querySelector('.qty-minus-btn');
            const plusBtn = card.querySelector('.qty-plus-btn');
            const qtyInput = card.querySelector('.item-qty-input');

            if (minusBtn && qtyInput) {
                minusBtn.addEventListener('click', function() {
                    let val = parseInt(qtyInput.value, 10) || 1;
                    if (val > 1) {
                        qtyInput.value = val - 1;
                    }
                });
            }

            if (plusBtn && qtyInput) {
                plusBtn.addEventListener('click', function() {
                    let val = parseInt(qtyInput.value, 10) || 1;
                    if (val < 99) {
                        qtyInput.value = val + 1;
                    }
                });
            }
        });

        // Add-to-cart enhancement: Sync quantity with shopping cart offcanvas
        document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const card = this.closest('.eshop-product-card');
                const qtyInput = card ? card.querySelector('.item-qty-input') : null;
                const qty = qtyInput ? (parseInt(qtyInput.value, 10) || 1) : 1;

                // Sync with localStorage tenant cart if products.js is loaded
                try {
                    const productId = parseInt(this.dataset.productId || this.dataset.id, 10);
                    const name = this.dataset.productName || '';
                    const price = parseFloat(this.dataset.productPrice || 0);

                    if (productId > 0) {
                        let cart = [];
                        try {
                            const raw = localStorage.getItem('lavdin_tenant_cart');
                            if (raw) cart = JSON.parse(raw);
                        } catch (err) {
                            cart = [];
                        }

                        const existing = cart.find(i => i.product_id === productId);
                        if (existing) {
                            existing.quantity += qty;
                        } else {
                            cart.push({
                                product_id: productId,
                                name: name,
                                price: price,
                                quantity: qty
                            });
                        }
                        localStorage.setItem('lavdin_tenant_cart', JSON.stringify(cart));

                        // Update counters
                        const totalQty = cart.reduce((acc, curr) => acc + (curr.quantity || 1), 0);
                        document.querySelectorAll('.cart-counter').forEach(el => {
                            el.textContent = totalQty;
                            el.style.display = totalQty > 0 ? 'inline-block' : 'none';
                        });
                    }
                } catch (e) {
                    // Fall back to existing listeners
                }
            });
        });

        // Initialize cart counters from existing cart
        try {
            const raw = localStorage.getItem('lavdin_tenant_cart');
            if (raw) {
                const cart = JSON.parse(raw);
                const totalQty = cart.reduce((acc, curr) => acc + (curr.quantity || 1), 0);
                if (totalQty > 0) {
                    document.querySelectorAll('.cart-counter').forEach(el => {
                        el.textContent = totalQty;
                        el.style.display = 'inline-block';
                    });
                }
            }
        } catch (e) {}
    });
})();
</script>
