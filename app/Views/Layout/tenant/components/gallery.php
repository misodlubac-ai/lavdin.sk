<?php

/**
 * View: Layout/tenant/components/gallery
 * Tenant Storefront Media Gallery Grid
 *
 * Architectural Role:
 * Visual portfolio grid showcasing salon before/after work, salon premises, and treatment photos.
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
 * @var array          $gallery_items         Media gallery photos and video links
 */
?>
<!-- Gallery Section -->
<?php

use App\Models\Media;

if (!empty($gallery_items)): ?>
    <?php
    $gallery_cat_names = [];
    foreach ($gallery_items as $gi) {
        if (!empty($gi['category_name'])) {
            $gallery_cat_names[$gi['category_name']] = true;
        }
    }
    $has_gallery_cats = !empty($gallery_cat_names);
    ?>
    <div class="pm-card reveal-up p-4 p-lg-5" id="galeria" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <p class="pm-section-label mb-1 text-primary fw-bold" style="font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd !important;">Galéria</p>
                <h4 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; color: #111827;">
                    <i class="fas fa-images me-2 text-primary" style="color: #0d6efd !important;"></i> Fotogaléria prevádzky
                </h4>
            </div>
            <?php if ($is_admin_on_own_page ?? false): ?>
                <a href="/admin/settings?view=page-gallery" class="btn btn-sm btn-outline-primary px-3" style="border-radius: 8px !important;">
                    <i class="fas fa-edit me-1"></i> Upraviť galériu
                </a>
            <?php endif; ?>
        </div>

        <?php if ($has_gallery_cats): ?>
            <div class="categories-wrapper-premium mb-4" style="background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; padding: 10px 14px;">
                <div class="categories-inner-premium d-flex gap-2">
                    <button type="button" class="nav-link-pill active" data-gallery-cat="all">
                        <i class="fas fa-th-large me-2"></i>Všetko
                    </button>
                    <?php foreach (array_keys($gallery_cat_names) as $gcName): ?>
                        <button type="button" class="nav-link-pill"
                            data-gallery-cat="<?= htmlspecialchars(str_replace(' ', '-', $gcName)); ?>">
                            <?= htmlspecialchars($gcName); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-3" id="galleryGrid">
            <?php foreach ($gallery_items as $index => $g_item): ?>
                <div class="col-6 col-md-4"
                    data-gallery-slug="<?= htmlspecialchars(str_replace(' ', '-', $g_item['category_name'] ?? '')); ?>">
                    <div class="pm-gallery-item compact-gallery-item position-relative overflow-hidden"
                        data-index="<?= $index; ?>"
                        data-lightbox-index="<?= $index; ?>"
                        data-src="<?= htmlspecialchars(Media::getCompanyUrl($g_item['image_path'], '/')); ?>"
                        data-title="<?= htmlspecialchars($g_item['title'] ?? ''); ?>"
                        style="cursor: pointer; border-radius: 12px; border: 1px solid #e5e7eb;; height: 220px; transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
                        <img src="<?= htmlspecialchars(Media::getCompanyUrl($g_item['image_path'], '/')); ?>"
                            alt="<?= htmlspecialchars($g_item['title'] ?? 'Gallery Image'); ?>" class="w-100 h-100"
                            style="object-fit: cover; transition: transform 0.4s ease;">
                        <div class="gallery-hover-overlay position-absolute d-flex align-items-center justify-content-center"
                            style="top: 0; left: 0; width: 100%; height: 100%; background: rgba(13, 110, 253, 0.18); opacity: 0; transition: opacity 0.3s ease;">
                            <span class="badge  shadow-sm" style="color: #0d6efd !important; border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-search-plus fa-lg"></i>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <style>
    .compact-gallery-item:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.1);
        border-color: #0d6efd !important;
    }
    .compact-gallery-item:hover img {
        transform: scale(1.05);
    }
    .compact-gallery-item:hover .gallery-hover-overlay {
        opacity: 1 !important;
    }
    </style>
<?php else: ?>
    <div class="pm-card reveal-up text-center p-5" id="galeria" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <i class="fas fa-images fa-3x mb-3 text-muted opacity-50"></i>
        <p class="text-muted mb-0 fw-medium">Fotogaléria sa pripravuje.</p>
    </div>
<?php endif; ?>
