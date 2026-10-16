<?php

/**
 * View: Admin/settings_modules/page_custom_sections
 * Admin Settings Storefront Custom Content Sections
 *
 * Architectural Role:
 * Storefront custom content sections builder managing custom rich-text blocks, promo callouts, and layout ordering.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 * - Modals: app/Views/Modals/Admin_settings_modules_page_custom_sections_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $custom_sections       Configured custom homepage content blocks
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane fade <?= !empty($active_view) && $active_view === 'page-custom-sections' ? 'show active' : ''; ?>"
    id="v-pills-page-custom-sections">
    <div class="settings-module-header">
        <div class="settings-module-icon"><i class="fas fa-layer-group"></i></div>
        <div>
            <h4 class="settings-module-title">Vlastné sekcie</h4>
            <p class="settings-module-desc">Pridajte, upravte alebo odstráňte vlastné textové bloky pre vašu verejnú
                stránku.</p>
        </div>
    </div>

    <div class="card-modern p-4 mb-4">
            <button type="button" class="btn btn-modern mb-4" data-bs-toggle="modal"
                data-bs-target="#addCustomSectionModal">
                <i class="fas fa-plus me-2"></i> Pridať novú sekciu
            </button>

            <?php if (empty($custom_sections)): ?>
            <div class="text-center py-5 text-muted rounded">
                <i class="fas fa-layer-group fs-1 mb-3 opacity-50"></i>
                <p class="mb-0">Zatiaľ nemáte pridané žiadne vlastné sekcie.</p>
            </div>
            <?php else: ?>
            <div class="row g-4">
                <?php foreach ($custom_sections as $section): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm position-relative">
                        <?php if (!$section['is_active']): ?>
                        <div class="position-absolute top-0 end-0 m-2 badge bg-secondary">Neaktívna</div>
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title fw-bold text-truncate"><?= e($section['title']) ?></h5>
                            <p class="card-text small text-muted text-truncate"
                                style="max-height: 60px; overflow: hidden;"><?= e($section['content']) ?></p>

                            <hr class="text-muted opacity-25">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted"><i class="fas fa-sort-numeric-down me-1"></i> Poradie:
                                    <?= (int) $section['sort_order'] ?></small>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-modern-outline" data-bs-toggle="modal"
                                        data-bs-target="#editCustomSectionModal_<?= $section['id'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger js-delete-custom-section"
                                        data-id="<?= $section['id'] ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <?php endforeach; ?>
            </div>
            <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/Modals/Admin_settings_modules_page_custom_sections_modals.php'; ?>