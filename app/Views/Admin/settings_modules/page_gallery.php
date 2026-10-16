<?php

/**
 * View: Admin/settings_modules/page_gallery
 * Admin Settings Storefront Photo Portfolio Gallery
 *
 * Architectural Role:
 * Storefront portfolio gallery manager managing uploaded treatment photos, before/after pairs, captions, and display sorting.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $gallery_photos        Uploaded salon portfolio images
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Models\Media;

if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'page-gallery' ? 'show active' : ''; ?>" id="v-pills-page-gallery"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-photo-video"></i></div>
        <h4>Galéria Firmy</h4>
    </div>

    <p class="text-muted small fw-bold mb-4">Nahrajte fotografie vašej prevádzky, prác alebo
        tímu. Môžete ich rozdeliť do kategórií pre lepšiu prehľadnosť.</p>

    <!-- ═══ Category Management ═══ -->
    <div class="card-modern mb-4">
        <h5 class="fw-bold fs-6 mb-3 d-flex align-items-center gap-2">
            <i class="fas fa-folder-open text-primary"></i> Kategórie galérie
        </h5>
        <p class="small text-muted mb-3">Vytvorte kategórie pre organizáciu fotografií. Fotografie bez kategórie sa zobrazia pod „Všetko".</p>

        <!-- Add Category Form -->
        <div class="d-flex gap-2 mb-3">
            <input type="text" id="gallery_cat_name_input" class="input-modern input-modern-sm"
                placeholder="Názov novej kategórie..." maxlength="255" style="max-width: 300px;">
            <button type="button" id="btnAddGalleryCat" class="btn btn-modern btn-sm fw-bold rounded-1px px-3">
                <i class="fas fa-plus me-1"></i> Pridať
            </button>
        </div>

        <!-- Existing Categories -->
        <?php if (!empty($gallery_categories)): ?>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($gallery_categories as $gc): ?>
                    <?php
                    $cat_photo_count = 0;
                    foreach ($gallery_items as $gi) {
                        if (($gi['category_id'] ?? null) == $gc['id']) {
                            $cat_photo_count++;
                        }
                    }
                    ?>
                    <div class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 d-flex align-items-center gap-2"
                        style="font-size: 0.85rem;">
                        <i class="fas fa-folder"></i>
                        <?= htmlspecialchars($gc['name']); ?>
                        <span class="badge bg-primary bg-opacity-25 rounded-pill"><?= $cat_photo_count; ?></span>
                        <button type="button"
                            class="btn btn-link btn-sm text-danger p-0 ms-1 js-delete-gallery-cat"
                            data-id="<?= $gc['id']; ?>"
                            data-name="<?= htmlspecialchars($gc['name']); ?>"
                            title="Odstrániť kategóriu">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="small text-muted opacity-50 mb-0"><i class="fas fa-info-circle me-1"></i> Žiadne kategórie. Všetky fotografie sa zobrazia v jednej galérii.</p>
        <?php endif; ?>
    </div>

    <!-- ═══ Upload Section ═══ -->
    <div class="card-modern text-center py-5">
        <i class="fas fa-images text-primary mb-3 opacity-25" style="font-size: 3rem;"></i>
        <h5 class="fw-bold mb-2">Nahrať nové fotografie</h5>
        <p class="small text-muted mb-4">Môžete vybrať viacero súborov naraz (JPEG, PNG,
            WebP).</p>
        <div class="mx-auto" style="max-width: 400px;">
            <?php if (!empty($gallery_categories)): ?>
                <select name="gallery_category_id" class="form-select form-select-sm mb-2">
                    <option value="">Bez kategórie</option>
                    <?php foreach ($gallery_categories as $gc): ?>
                        <option value="<?= $gc['id']; ?>"><?= htmlspecialchars($gc['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <input type="file" name="gallery_images[]" id="gallery_images_input" class="input-modern" multiple
                accept="image/*">
            <button type="submit" name="action" value="upload_gallery"
                class="btn btn-modern w-100 mt-3 fw-bold rounded-1px">
                <i class="fas fa-cloud-upload-alt me-2"></i> Nahrať do galérie
            </button>
        </div>
    </div>

    <!-- ═══ Photo Grid ═══ -->
    <h5 class="fw-bold fs-6 mb-3 border-top pt-4 d-flex justify-content-between align-items-center">
        <span>Aktuálne fotografie (<?= count($gallery_items); ?>)</span>
    </h5>

    <?php if (empty($gallery_items)): ?>
        <div class="text-center py-5 opacity-50">
            <i class="far fa-images fa-3x mb-3"></i>
            <p class="fw-bold">Galéria je prázdna.</p>
        </div>
    <?php else: ?>
        <?php
        // Group photos by category
        $grouped_gallery = [];
        $uncategorized = [];
        foreach ($gallery_items as $item) {
            if (!empty($item['category_id']) && !empty($item['category_name'])) {
                $grouped_gallery[$item['category_name']][] = $item;
            } else {
                $uncategorized[] = $item;
            }
        }
        ?>

        <?php if (!empty($gallery_categories)): ?>
            <!-- Category grouped display -->
            <?php foreach ($grouped_gallery as $cat_name => $cat_items): ?>
                <div class="mb-4">
                    <h6 class="fw-bold text-primary mb-3 d-flex align-items-center gap-2">
                        <i class="fas fa-folder-open"></i> <?= htmlspecialchars($cat_name); ?>
                        <span class="badge bg-primary bg-opacity-10 text-primary"><?= count($cat_items); ?></span>
                    </h6>
                    <div class="row g-3">
                        <?php foreach ($cat_items as $item): ?>
                            <div class="col-6 col-md-4 col-lg-3">
                                <div
                                    class="card h-100 shadow-sm overflow-hidden position-relative group-hover-actions rounded-1px">
                                    <img src="<?= htmlspecialchars(Media::getCompanyUrl($item['image_path'], '/')); ?>" class="w-100"
                                        style="height: 150px; object-fit: cover;" alt="Gallery Image">
                                    <div class="position-absolute top-0 end-0 m-2">
                                        <button type="button"
                                            class="btn btn-danger btn-sm p-1 px-2 shadow-sm btn-delete-gallery js-confirm-delete rounded-1px"
                                            data-id="<?= $item['id']; ?>" data-confirm="Naozaj chcete odstrániť tento obrázok?">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                    <div class="p-2">
                                        <select class="form-select form-select-sm js-change-photo-category"
                                            data-photo-id="<?= $item['id']; ?>" style="font-size: 0.75rem;">
                                            <option value="">Bez kategórie</option>
                                            <?php foreach ($gallery_categories as $gc): ?>
                                                <option value="<?= $gc['id']; ?>"
                                                    <?= ($item['category_id'] == $gc['id']) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($gc['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (!empty($uncategorized)): ?>
                <div class="mb-4">
                    <h6 class="fw-bold text-muted mb-3 d-flex align-items-center gap-2">
                        <i class="fas fa-images"></i> Bez kategórie
                        <span class="badge bg-secondary bg-opacity-10 text-secondary"><?= count($uncategorized); ?></span>
                    </h6>
                    <div class="row g-3">
                        <?php foreach ($uncategorized as $item): ?>
                            <div class="col-6 col-md-4 col-lg-3">
                                <div
                                    class="card h-100 shadow-sm overflow-hidden position-relative group-hover-actions rounded-1px">
                                    <img src="<?= htmlspecialchars(Media::getCompanyUrl($item['image_path'], '/')); ?>" class="w-100"
                                        style="height: 150px; object-fit: cover;" alt="Gallery Image">
                                    <div class="position-absolute top-0 end-0 m-2">
                                        <button type="button"
                                            class="btn btn-danger btn-sm p-1 px-2 shadow-sm btn-delete-gallery js-confirm-delete rounded-1px"
                                            data-id="<?= $item['id']; ?>" data-confirm="Naozaj chcete odstrániť tento obrázok?">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                    <div class="p-2">
                                        <select class="form-select form-select-sm js-change-photo-category"
                                            data-photo-id="<?= $item['id']; ?>" style="font-size: 0.75rem;">
                                            <option value="" selected>Bez kategórie</option>
                                            <?php foreach ($gallery_categories as $gc): ?>
                                                <option value="<?= $gc['id']; ?>">
                                                    <?= htmlspecialchars($gc['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- Flat display (no categories defined) -->
            <div class="row g-3">
                <?php foreach ($gallery_items as $item): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div
                            class="card h-100 shadow-sm overflow-hidden position-relative group-hover-actions rounded-1px">
                            <img src="<?= htmlspecialchars(Media::getCompanyUrl($item['image_path'], '/')); ?>" class="w-100"
                                style="height: 150px; object-fit: cover;" alt="Gallery Image">
                            <div class="position-absolute top-0 end-0 m-2">
                                <button type="button"
                                    class="btn btn-danger btn-sm p-1 px-2 shadow-sm btn-delete-gallery js-confirm-delete rounded-1px"
                                    data-id="<?= $item['id']; ?>" data-confirm="Naozaj chcete odstrániť tento obrázok?">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
