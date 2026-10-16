<?php



/**
 * View: Superadmin/categories
 * Superadmin Marketplace Category Taxonomy
 *
 * Architectural Role:
 * Global service category hierarchy manager for creating categories, assigning icons, and managing directory SEO.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminCategoriesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Superadmin_categories_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $categories            Global category taxonomy list
 * @var string         $current_csrf_token    CSRF protection token
 * @var array          $categoriesTree        Context variable
 * @var array          $flatCategories        Context variable
 */
?>
<div class="container-fluid py-4">
    <div class="page-hero-gradient d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <a href="/superadmin/index" class="text-decoration-none small fw-bold text-primary mb-2 d-inline-block">
                <i class="fas fa-arrow-left me-1"></i> Späť na dashboard
            </a>
            <h2 class="fw-bolder mt-1 display-6" style="letter-spacing: -0.5px;">Kategórie Prevádzok</h2>
            <p class="text-muted mb-0">Inteligentná správa kategórií, synoným a ikon firiem.</p>
        </div>
        <button class="btn btn-primary px-4 py-2 fw-bold rounded-3 shadow-sm d-flex align-items-center gap-2"
            data-bs-toggle="modal" data-bs-target="#categoryModal" id="btnCreateCategory">
            <i class="fas fa-plus-circle"></i> Pridať kategóriu
        </button>
    </div>

    <div class="row g-4">
        <div class="col-12">
            <?php if (empty($categoriesTree)): ?>
                <div class="text-center py-5 card border-0 shadow-sm rounded-3">
                    <div class="display-1 text-muted mb-3 opacity-25"><i class="fas fa-folder-open"></i></div>
                    <h4 class="fw-bold">Zatiaľ neboli pridané žiadne kategórie</h4>
                    <p class="text-muted mb-0">Začnite pridaním hlavnej kategórie.</p>
                </div>
            <?php else: ?>
                <div class="categories-container">
                    <?php foreach ($categoriesTree as $cat): ?>
                        <div class="category-card shadow-sm" id="cat-card-<?= $cat['id'] ?>">
                            <div class="category-header">
                                <div class="align-items-center gap-3 mb-3">
                                    <div class="icon-container shadow-sm">
                                        <?php if ($cat['icon']): ?>
                                            <i class="<?= htmlspecialchars($cat['icon']) ?> fa-fw"></i>
                                        <?php else: ?>
                                            <i class="fas fa-folder fa-fw"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h5 class="mb-1 fw-bold text-dark d-flex align-items-center gap-2">
                                            <?= htmlspecialchars($cat['name']) ?>
                                            <span class="badge text-secondary border fw-normal" style="font-size: 0.7rem;"><?= count($cat['children'] ?? []) ?> podkategórií</span>
                                        </h5>
                                        <div class="text-muted small d-flex align-items-center gap-3">
                                            <span><i class="fas fa-link me-1 opacity-50"></i> <?= htmlspecialchars($cat['slug']) ?></span>
                                            <?php if (!empty($cat['synonyms'])): ?>
                                                <span><i class="fas fa-tags me-1 opacity-50"></i> <?= htmlspecialchars($cat['synonyms']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-white border shadow-sm text-primary rounded-3 js-edit-cat"
                                        data-category='<?= json_encode($cat) ?>'>
                                        <i class="fas fa-edit me-1"></i> Upraviť
                                    </button>
                                    <button class="btn btn-sm btn-white border shadow-sm text-danger rounded-3 js-delete-cat" data-id="<?= $cat['id'] ?>">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                            <?php if (!empty($cat['children'])): ?>
                                <ul class="subcategory-list">
                                    <?php foreach ($cat['children'] as $child): ?>
                                        <li class="subcategory-item" id="cat-row-<?= $child['id'] ?>">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="text-secondary opacity-50" style="width: 24px; text-align: center;">
                                                    <i class="fas fa-level-up-alt fa-rotate-90"></i>
                                                </div>
                                                <div class="icon-container" style="width: 36px; height: 36px; font-size: 1rem; background: rgba(0,0,0,0.03); color: #64748b;">
                                                    <?php if ($child['icon']): ?>
                                                        <i class="<?= htmlspecialchars($child['icon']) ?> fa-fw"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-tag fa-fw"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <span class="fw-bold text-dark fs-6"><?= htmlspecialchars($child['name']) ?></span>
                                                    <div class="text-muted" style="font-size: 0.8rem;">
                                                        <?= htmlspecialchars($child['slug']) ?>
                                                        <?= !empty($child['synonyms']) ? ' &bull; ' . htmlspecialchars($child['synonyms']) : '' ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-sm btn-link text-decoration-none text-primary js-edit-cat"
                                                    data-category='<?= json_encode($child) ?>'>
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-link text-decoration-none text-danger js-delete-cat" data-id="<?= $child['id'] ?>">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/Modals/Superadmin_categories_modals.php'; ?>
