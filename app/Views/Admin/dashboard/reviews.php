<?php

/**
 * View: Admin/dashboard/reviews
 * Admin Dashboard Recent Reviews Summary
 *
 * Architectural Role:
 * Summary widget showing recently submitted client ratings, feedback snippets, and average star score.
 *
 * Layout Mode:
 * Partial sub-template included within Admin/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Admin/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $recent_reviews        Latest verified customer review entries
 */
?>
<!-- Recent Reviews -->
<div class="row mb-4">
    <div class="col-lg-12">
        <div class="premium-chart-card mb-4">
            <div class="p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center border-bottom"
                style="border-color: rgba(0,0,0,0.05) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center shadow-sm"
                        style="width: 48px; height: 48px;  background: linear-gradient(135deg, rgba(59,130,246,0.1), rgba(59,130,246,0.02)); color: #3b82f6;">
                        <i class="fas fa-star fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1"
                            style="color: var(--color-text-main); font-family: 'Outfit', sans-serif; font-size: 1.25rem; letter-spacing: -0.01em;">
                            Najnovšie hodnotenia</h5>
                        <span style="font-size: 0.85rem; color: var(--color-text-muted); font-weight: 500;">Spätná
                            väzba od vašich zákazníkov</span>
                    </div>
                </div>
                <a href="reviews" class="btn btn-sm d-flex align-items-center gap-2 fw-bold premium-btn"
                    style="color: var(--pm-blue, #3b82f6); background: rgba(59,130,246,0.1); font-size: 0.85rem; text-decoration: none;">
                    Zobraziť všetky <i class="fas fa-arrow-right" style="font-size: 0.7rem;"></i></a>
            </div>
            <div class="row g-4">
                <?php
                $latest_reviews = Database::getInstance()->fetchAll("SELECT user_name, rating, comment, created_at
                            FROM company_reviews
                            WHERE company_id = ?
                            ORDER BY created_at DESC
                            LIMIT 3", [$company_id ?? false]);
                if (!empty($latest_reviews)):
                    foreach ($latest_reviews as $rev): ?>
                <div class="col-md-4">
                    <div class="p-4 h-100 ur-card-item"
                        style="background: var(--color-bg-card); border: 1px solid rgba(0,0,0,0.05);  transition: all 0.3s ease;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="d-flex align-items-center justify-content-center rounded-circle"
                                    style="width: 32px; height: 32px; background: var(--color-bg-subtle); color: var(--pm-blue);">
                                    <i class="fas fa-user" style="font-size: 0.8rem;"></i>
                                </div>
                                <span class="fw-bold"
                                    style="font-size: 0.95rem; color: var(--color-text-main);"><?= htmlspecialchars($rev['user_name']); ?></span>
                            </div>
                            <div class="text-warning" style="font-size: 0.8rem;">
                                <?php for ($i = 1; $i <= 5; $i++) {
                                    echo($i <= $rev['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star" style="opacity: 0.3;"></i>');
                                } ?>
                            </div>
                        </div>
                        <p class="mb-0 text-muted" style="font-size: 0.9rem;
                                            line-height: 1.6; display: -webkit-box; line-clamp: 3; 
                                            -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                            "<?= htmlspecialchars($rev['comment']); ?>"
                        </p>
                    </div>
                </div>
                <?php endforeach;
                else: ?>
                <div class="col-12 py-5 text-center">
                    <div class="d-inline-flex align-items-center justify-content-center mb-3"
                        style="width: 80px; height: 80px;  background: linear-gradient(135deg, rgba(245,158,11,0.1), rgba(245,158,11,0.05)); color: #f59e0b;">
                        <i class="fas fa-star fa-2x"></i>
                    </div>
                    <h4 class="fw-bold mb-2" style="font-family: 'Outfit', sans-serif;">Žiadne hodnotenia – zatiaľ
                    </h4>
                    <p class="text-muted mb-4 mx-auto" style="max-width: 350px;">Po prvej rezervácii dostane
                        zákazník možnosť vás ohodnotiť.</p>
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <button type="button" class="btn btn-primary px-4 shadow-sm js-trigger-share-link"
                            >
                            <i class="fas fa-share me-2"></i>Zdieľať odkaz na rezerváciu
                        </button>
                    </div>
                    <div class="mt-4 p-3 rounded-3 text-start mx-auto"
                        style="max-width: 400px; border-left: 4px solid #f59e0b;">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fas fa-lightbulb text-warning"></i> <span class="fw-bold small">Vedeli ste,
                                že...</span>
                        </div>
                        <p class="mb-0 small text-muted">Prevádzky s aspoň jedným 5-hviezdičkovým hodnotením
                            získavajú o 60% viac kliknutí vo vyhľadávaní.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

