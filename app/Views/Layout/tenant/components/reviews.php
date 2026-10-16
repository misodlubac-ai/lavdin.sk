<?php

/**
 * View: Layout/tenant/components/reviews
 * Tenant Storefront Verified Customer Reviews
 *
 * Architectural Role:
 * Customer testimonials carousel presenting verified booking ratings, star reviews, and client quotes.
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
 * @var array          $reviews               List of approved verified reviews
 */
?>
<!-- Reviews -->
<div class="pm-card reveal-up p-4 p-lg-5" id="recenzie"
    style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <p class="pm-section-label mb-1 text-primary fw-bold"
                style="font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd !important;">
                Recenzie zákazníkov</p>
            <h4 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; font-size: 1.85rem; color: #111827;"
                <?= ($is_admin_on_own_page ?? false) ? 'contenteditable="true" data-editable-field="reviews_title"' : ''; ?>>
                <i class="fas fa-star text-warning me-2" style="color: #f59e0b !important;"></i>
                <?= htmlspecialchars(!empty($company['reviews_title']) ? $company['reviews_title'] : 'Hodnotenia'); ?>
            </h4>
        </div>
        <?php if (($is_logged_in ?? false) && !($is_admin_on_own_page ?? false)): ?>
        <button type="button" id="addReviewBtn" class="btn btn-sm btn-outline-primary px-3 openReviewModalBtn"
            style="border-radius: 8px !important; font-weight: 600;">
            <i class="fas fa-plus me-1"></i> Pridať recenziu
        </button>
        <button type="button" id="openReviewModalBtn" style="display:none;"></button>
        <?php endif; ?>
    </div>

    <?php
    $actual_company_id = $company_id ?? $company['id'] ?? $active_company['id'] ?? null;
                $reviews = $actual_company_id ? get_company_latest_reviews($actual_company_id, 100) : [];
                $avg_rating = '0.0';
                if (count($reviews) > 0) {
                    $sum = 0;
                    foreach ($reviews as $rev) {
                        $sum += (float)($rev['rating'] ?? 0);
                    }
                    $avg_rating = number_format($sum / count($reviews), 1, '.', '');
                }
                ?>
    <div id="reviews-grid">
        <?php if (!empty($reviews)): ?>
        <div class="d-flex align-items-center gap-3 mb-4 p-3 bg-light rounded-3 border border-light-subtle">
            <div class="fw-bold"
                style="font-family: 'Outfit', sans-serif; font-size: 3rem; line-height: 1; color: #111827;">
                <?= $avg_rating; ?></div>
            <div>
                <div style="color: #f59e0b; font-size: 1.25rem; letter-spacing: 2px;">
                    <?php for ($s = 1; $s <= 5; $s++) {
                        echo $s <= round((float)$avg_rating) ? '★' : '☆';
                    } ?>
                </div>
                <div style="font-family: 'Inter', sans-serif; font-size: 0.85rem; color: #64748b; margin-top: 4px;">
                    <?= count($reviews); ?> hodnotení firmy
                    <?= htmlspecialchars($company['name'] ?? ''); ?>
                </div>
            </div>
        </div>
        <div class="row g-3">
            <?php foreach ($reviews as $i => $rev): ?>
            <div class="col-md-6 col-lg-4">
                <div class="pm-review h-100 d-flex flex-column justify-content-between"
                    style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.03); transition-delay:<?= $i * 0.06; ?>s">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="pm-review-avatar rounded-circle"
                                style="width: 42px; height: 42px; background: #e0f2fe; color: #0d6efd; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1rem; border-radius: 50%;">
                                <?= mb_substr(htmlspecialchars($rev['user_name'] ?? 'Zákazník'), 0, 1); ?>
                            </div>
                            <div>
                                <div class="fw-bold"
                                    style="font-family: 'Outfit', sans-serif; font-size: 0.95rem; color: #111827;">
                                    <?= htmlspecialchars($rev['user_name'] ?? 'Zákazník'); ?>
                                </div>
                                <div style="font-family: 'Inter', sans-serif; font-size: 0.8rem; color: #64748b;">
                                    <?= date('d.m.Y', strtotime($rev['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                        <div class="mb-2" style="color: #f59e0b; font-size: 0.95rem;">
                            <?php for ($s = 1; $s <= 5; $s++) {
                                echo $s <= (int) $rev['rating'] ? '★' : '☆';
                            } ?>
                        </div>
                        <?php if (!empty($rev['comment'])): ?>
                        <div class="pm-review-text"
                            style="font-family: 'Inter', sans-serif; font-style: italic; line-height: 1.6; color: #4b5563; font-size: 0.92rem;">
                            "<?= htmlspecialchars($rev['comment']); ?>"
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-5 bg-light rounded-4 border border-light-subtle my-2">
            <i class="far fa-comment-dots fa-2x mb-3 text-muted opacity-50"></i>
            <p class="mb-0 text-muted fw-medium">Zatiaľ žiadne hodnotenia.</p>
        </div>
        <?php endif; ?>
    </div>
</div>