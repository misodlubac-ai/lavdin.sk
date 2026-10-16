<?php

/**
 * View: Modals/Admin_products_modals
 * Admin Retail Products Modals
 *
 * Architectural Role:
 * Modal dialogues for creating retail inventory items, managing product variants, updating stock levels, and uploading product images.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/products.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminProductsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/products.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- UPDATE 2 [PROD-VALID-001]: client constraints mirror server price >= 0 and stock >= -1 validation. -->
<!-- Create Product Modal -->
<div class="modal fade" id="createProductModal" tabindex="-1" aria-labelledby="createProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold" id="createProductModalLabel">Pridať Nový Produkt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <form id="createProductForm">
                    <input type="hidden" name="company_id" value="<?= htmlspecialchars($company_id) ?>">
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Názov Produktu <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required placeholder="Napr. Lavdin Tričko">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Slug (URL Identifikátor)</label>
                        <input type="text" class="form-control" name="slug" placeholder="Nechajte prázdne pre automatické vygenerovanie">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Stav</label>
                        <select class="form-select" name="status">
                            <option value="active" selected>Aktívny</option>
                            <option value="paused">Pozastavený</option>
                            <option value="concept">Koncept</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Popis</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Základné informácie o produkte..."></textarea>
                    </div>
                    <!-- UPDATE 2 [PROD-VALID-001]: create form mirrors the server rule: price >= 0 and stock >= -1. -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">Cena (€) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="price" min="0" required placeholder="0.00" value="0.00">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">Skladové zásoby</label>
                            <input type="number" class="form-control" name="stock" min="-1" step="1" placeholder="-1 = Neobmedzené" value="-1">
                            <small class="text-muted">Ponechajte -1 pre neobmedzené množstvo.</small>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-primary" id="saveProductBtn">
                    <i class="fas fa-save me-1"></i> Uložiť Produkt
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold">Upraviť Produkt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <form id="editProductForm">
                    <input type="hidden" name="company_id" value="<?= htmlspecialchars($company_id) ?>">
                    <input type="hidden" name="id" id="editProductId">
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Názov Produktu <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="editProductName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Slug (URL Identifikátor)</label>
                        <input type="text" class="form-control" name="slug" id="editProductSlug" placeholder="Nechajte prázdne pre automatické vygenerovanie">
                        <div class="form-text text-warning small" style="display:none;" id="editProductSlugWarning">
                            <i class="fas fa-exclamation-triangle"></i> Zmena slugu môže znefunkčniť existujúce odkazy na tento produkt!
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Stav</label>
                        <select class="form-select" name="status">
                            <option value="active" selected>Aktívny</option>
                            <option value="paused">Pozastavený</option>
                            <option value="concept">Koncept</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Stav</label>
                        <select class="form-select" name="status" id="editProductStatus">
                            <option value="active">Aktívny</option>
                            <option value="paused">Pozastavený</option>
                            <option value="concept">Koncept</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Popis</label>
                        <textarea class="form-control" name="description" id="editProductDesc" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <!-- UPDATE 2 [PROD-VALID-001]: edit form uses the same non-negative price constraint as create/server validation. -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">Cena (€) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="price" id="editProductPrice" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">Skladové zásoby</label>
                            <input type="number" class="form-control" name="stock" id="editProductStock" min="-1" step="1">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-primary" id="updateProductBtn">
                    <i class="fas fa-save me-1"></i> Uložiť Zmeny
                </button>
            </div>
        </div>
    </div>
</div>