<?php

/**
 * View: Admin/dashboard/optimization
 * Admin Dashboard Business Optimization Tips
 *
 * Architectural Role:
 * AI-driven business growth suggestions recommending price adjustments, reminder frequency, and marketing automations.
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
 * @var array          $optimization_tips     Algorithmic salon growth recommendations
 */
?>
<!-- ══ OPTIMIZATION ASSISTANT ══ -->
<div class="row g-4 mb-4 dash-fade-in delay-100 justify-content-center">
    <div class="col-12">
        <div class="p-4 border shadow-sm"
            style=" background: var(--color-bg-card, #fff); border-left: 5px solid var(--primary-color) !important;">
            <div class="d-flex flex-column align-items-center justify-content-center text-center">
                <h5 class="fw-bold mb-1" style="color: var(--color-text-main, #212529);">Asistent optimalizácie 💡
                </h5>
                <p class="small mb-2" style="color: var(--color-text-muted, #6c757d);">Tu sú tipy, ako posunúť vašu
                    prezentáciu na vyššiu úroveň.</p>
                <span
                    class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded"><?= count($optimization_tips); ?>
                    nové tipy</span>
            </div>
        </div>
    </div>

    <?php foreach (array_slice($optimization_tips, 0, 3) as $tip): ?>
        <div class="col-6 col-lg-6">
            <div class="h-100 p-3 rounded border shadow-sm transition-hover"
                style="background: var(--color-bg-card, #fff);">
                <div class="d-flex flex-column align-items-center text-center gap-2">
                    <div
                        class="bg-<?= $tip['color']; ?> bg-opacity-10 text-<?= $tip['color']; ?> rounded icon-box-40 flex-shrink-0">
                        <i class="<?= $tip['icon']; ?>"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1 small" style="color: var(--color-text-main, #212529);">
                            <?= $tip['title']; ?>
                        </h6>
                        <p class="mb-3"
                            style="font-size: 0.75rem; line-height: 1.4; color: var(--color-text-muted, #6c757d);">
                            <?= $tip['desc']; ?>
                        </p>
                        <a href="<?= $tip['link']; ?>" class="btn btn-outline-<?= $tip['color']; ?> btn-sm px-3 fw-bold"
                            style="font-size: 0.65rem;">
                            <?= $tip['btn']; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>