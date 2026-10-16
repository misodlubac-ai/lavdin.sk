<?php

/**
 * View: Layout/tenant/components/about_story
 * Tenant Storefront About Us Story Section
 *
 * Architectural Role:
 * Salon about story section featuring salon background, owner message, philosophy, and interior images.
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
 * @var array          $company               Tenant business profile
 */
?>
<div class="pm-card reveal-up p-4 p-lg-5" id="o-nas" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div class="row align-items-center">
            <!-- Left: Text Content -->
            <div class="col-lg-6 pe-lg-5 mb-5 mb-lg-0">
                <div class="d-flex align-items-center mb-3">
                    <span class="pm-section-label mb-0 text-primary fw-bold" style="font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd !important;">Náš príbeh</span>
                    <div class="ms-3 flex-grow-1" style="height: 1px; background: #e5e7eb;"></div>
                </div>
                
                <h2 class="fw-bold mb-4" style="font-family: 'Outfit', sans-serif; font-size: 2.2rem; letter-spacing: -0.02em; color: #111827;" <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="about_title"' : ''; ?>>
                    <?= htmlspecialchars($company['about_title'] ?? 'O nás'); ?>
                </h2>
                
                <p class="mb-4" style="font-family: 'Inter', sans-serif; font-size:1.05rem; line-height:1.8; color: #4b5563;" <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="about_text"' : ''; ?>>
                    <?= !empty($company['about_text']) ? nl2br(htmlspecialchars($company['about_text'])) : 'Náš tím profesionálov je oddaný kvalite a vašej spokojnosti.'; ?>
                </p>
                
                <?php
use App\Models\Media;

                if ($is_admin_on_own_page || !empty($company['about_text_2'])): ?>
                    <p class="mb-4" style="font-family: 'Inter', sans-serif; font-size:0.95rem; line-height:1.7; color: #4b5563;" <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="about_text_2"' : ''; ?>>
                        <?= nl2br(htmlspecialchars($company['about_text_2'] ?: 'Doplnkový text o vašom podniku môžete napísať tu.')); ?>
                    </p>
                <?php endif; ?>
                
                <?php if (!empty($company['about_title_2']) || $is_admin_on_own_page): ?>
                    <h4 class="fw-bold mt-5 mb-3" style="font-family: 'Outfit', sans-serif; color: #111827;" <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="about_title_2"' : ''; ?>>
                        <?= htmlspecialchars($company['about_title_2'] ?: 'O nás 2'); ?>
                    </h4>
                <?php endif; ?>
                
                <?php if ($is_admin_on_own_page || !empty($company['about_text_3'])): ?>
                    <p class="mb-3" style="font-family: 'Inter', sans-serif; font-size:0.95rem; line-height:1.7; color: #4b5563;" <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="about_text_3"' : ''; ?>>
                        <?= nl2br(htmlspecialchars($company['about_text_3'] ?: 'Ešte viac informácií o vás...')); ?>
                    </p>
                <?php endif; ?>
                
                <?php if ($is_admin_on_own_page || !empty($company['about_text_4'])): ?>
                    <p class="mb-4" style="font-family: 'Inter', sans-serif; font-size:0.95rem; line-height:1.7; color: #4b5563;" <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="about_text_4"' : ''; ?>>
                        <?= nl2br(htmlspecialchars($company['about_text_4'] ?: '...a posledný blok textu.')); ?>
                    </p>
                <?php endif; ?>

                <?php if ($is_admin_on_own_page || !empty($company['about_highlight'])): ?>
                    <div class="p-4 my-5 rounded-3" style="background: #eff6ff; border-left: 4px solid #0d6efd; position: relative;">
                        <i class="fas fa-quote-left position-absolute top-0 start-0 m-3" style="font-size: 2rem; color: #0d6efd; opacity: 0.15; transform: translateY(-10px);"></i>
                        <blockquote class="mb-0 fw-medium position-relative" style="font-family: 'Inter', sans-serif; font-size:1.15rem; line-height: 1.7; letter-spacing: -0.2px; font-style: italic; color: #1e3a8a;">
                            <span <?= $is_admin_on_own_page ? 'contenteditable="true" data-editable-field="about_highlight"' : ''; ?>><?= htmlspecialchars($company['about_highlight'] ?: 'Vaša filozofia...'); ?></span>
                        </blockquote>
                    </div>
                <?php endif; ?>

                <?php if ($social_instagram || $social_facebook || $social_tiktok || $is_admin_on_own_page): ?>
                    <div class="pm-socials mt-5 pt-3" style="border-top: 1px solid #e5e7eb;">
                        <?php if ($social_instagram): ?>
                            <a href="<?= htmlspecialchars($social_instagram); ?>" target="_blank" rel="noopener" class="pm-social-link">
                                <i class="fab fa-instagram"></i> Instagram
                            </a>
                        <?php elseif ($is_admin_on_own_page): ?>
                            <a href="/admin/settings" class="pm-social-link opacity-50" title="Nastaviť Instagram">
                                <i class="fab fa-instagram"></i> Instagram
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($social_facebook): ?>
                            <a href="<?= htmlspecialchars($social_facebook); ?>" target="_blank" rel="noopener" class="pm-social-link">
                                <i class="fab fa-facebook-f"></i> Facebook
                            </a>
                        <?php elseif ($is_admin_on_own_page): ?>
                            <a href="/admin/settings" class="pm-social-link opacity-50" title="Nastaviť Facebook">
                                <i class="fab fa-facebook-f"></i> Facebook
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($social_tiktok): ?>
                            <a href="<?= htmlspecialchars($social_tiktok); ?>" target="_blank" rel="noopener" class="pm-social-link">
                                <i class="fab fa-tiktok"></i> TikTok
                            </a>
                        <?php elseif ($is_admin_on_own_page): ?>
                            <a href="/admin/settings" class="pm-social-link opacity-50" title="Nastaviť TikTok">
                                <i class="fab fa-tiktok"></i> TikTok
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Images Collage -->
            <?php if (!empty($company['about_image_primary']) || $is_admin_on_own_page): ?>
                <div class="col-lg-6">
                    <div class="position-relative w-100" style="min-height: 450px;">
                        <!-- Primary Image -->
                        <div class="compact-gallery-item position-absolute collage-hover-lift" 
                             style="cursor:pointer; top: 0; right: 0; width: 85%; z-index: 1; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid #e5e7eb; overflow: hidden; transform: translateY(0);"
                             data-src="<?= htmlspecialchars(Media::getCompanyUrl($company['about_image_primary'] ?? '', '/')); ?>"
                             data-title="<?= htmlspecialchars($company['name'] ?? 'O nás'); ?>">
                            <div class="position-relative h-100 w-100">
                                <?php $prim_src = !empty($company['about_image_primary']) ? Media::getCompanyUrl($company['about_image_primary']) : "data:image/svg+xml;base64,PHN2ZyB4bWxucz0naHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmcnIHdpZHRoPScxMDAnIGhlaWdodD0nMTAwJz48cmVjdCB3aWR0aD0nMTAwJScgaGVpZ2h0PScxMDAlJyBmaWxsPScjMzMzJy8+PHRleHQgeD0nNTAlJyB5PSc1MCUnIGZpbGw9JyM5OTknIGZvbnQtZmFtaWx5PSdzYW5zLXNlcmlmJyBmb250LXNpemU9JzEwcHgnIGR5PScuM2VtJyB0ZXh0LWFuY2hvcj0nbWlkZGxlJz5JbWFnZTwvdGV4dD48L3N2Zz4="; ?>
                                <img id="about-image-primary" data-image-field="about_image_primary"
                                     src="<?= htmlspecialchars($prim_src); ?>"
                                     alt="About Primary" class="w-100 d-block" style="height: 400px; object-fit: cover; opacity: 0.95; <?= empty($company['about_image_primary']) ? 'filter: grayscale(1) opacity(0.3);' : '' ?>">
                            </div>
                        </div>
                        
                        <!-- Secondary Image Overlay -->
                        <?php if (!empty($company['about_image_secondary']) || $is_admin_on_own_page): ?>
                            <div class="compact-gallery-item position-absolute collage-hover-lift" 
                                 style="cursor:pointer; bottom: 0; left: 0; width: 55%; z-index: 2; border-radius: 16px; box-shadow: 0 15px 35px rgba(0,0,0,0.12); border: 4px solid #ffffff; overflow: hidden; transform: translateY(0);"
                                 data-src="<?= htmlspecialchars(Media::getCompanyUrl($company['about_image_secondary'] ?? '', '/')); ?>"
                                 data-title="<?= htmlspecialchars($company['name'] ?: 'O nás 2'); ?>">
                                <div class="position-relative h-100 w-100">
                                    <?php $sec_src = !empty($company['about_image_secondary']) ? Media::getCompanyUrl($company['about_image_secondary']) : "data:image/svg+xml;base64,PHN2ZyB4bWxucz0naHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmcnIHdpZHRoPScxMDAnIGhlaWdodD0nMTAwJz48cmVjdCB3aWR0aD0nMTAwJScgaGVpZ2h0PScxMDAlJyBmaWxsPScjMzMzJy8+PHRleHQgeD0nNTAlJyB5PSc1MCUnIGZpbGw9JyM5OTknIGZvbnQtZmFtaWx5PSdzYW5zLXNlcmlmJyBmb250LXNpemU9JzEwcHgnIGR5PScuM2VtJyB0ZXh0LWFuY2hvcj0nbWlkZGxlJz5JbWFnZTwvdGV4dD48L3N2Zz4="; ?>
                                    <img id="about-image-secondary" data-image-field="about_image_secondary"
                                         src="<?= htmlspecialchars($sec_src); ?>"
                                         alt="About Secondary" class="w-100 d-block" style="height: 250px; object-fit: cover; opacity: 0.95; <?= empty($company['about_image_secondary']) ? 'filter: grayscale(1) opacity(0.3);' : '' ?>">
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
