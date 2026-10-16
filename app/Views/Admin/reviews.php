<?php

/**
 * View: Admin/reviews
 * Verified Customer Reviews Manager
 *
 * Architectural Role:
 * Customer feedback management interface allowing managers to audit verified reviews, publish responses, and report false feedback.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminReviewsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $reviews               List of verified customer reviews
 * @var array          $stats                 Review score averages and distribution
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <!-- Header Section -->
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1" style="color: #0f172a;">Hodnotenia klientov</h2>
            <p class="text-muted small mb-0">Spravujte spätnú väzbu od vašich zákazníkov a sledujte kvalitu vašich
                služieb.</p>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="dash-card p-4 d-flex align-items-center gap-4 h-100">
                <div class="bg-primary bg-opacity-10 p-3 rounded text-primary"
                    style="width: 64px; height: 64px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-star fa-2x"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0"><?= $avg_rating; ?> <span class="text-muted fs-6">/ 5</span></h3>
                    <div class="text-warning mb-1">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="<?= ($i <= round($avg_rating)) ? 'fas' : 'far'; ?> fa-star"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="text-muted small fw-bold text-uppercase mb-0">Priemerné hodnotenie</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dash-card p-4 d-flex align-items-center gap-4 h-100">
                <div class="bg-info bg-opacity-10 p-3 rounded text-info"
                    style="width: 64px; height: 64px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-comment-dots fa-2x"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0"><?= $total_reviews; ?></h3>
                    <p class="text-muted small fw-bold text-uppercase mb-0">Celkový počet recenzií</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="dash-card p-4 d-flex align-items-center gap-4 h-100">
                <div class="bg-success bg-opacity-10 p-3 rounded text-success"
                    style="width: 64px; height: 64px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-chart-line fa-2x"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0">100%</h3>
                    <p class="text-muted small fw-bold text-uppercase mb-0">Spokojnosť zákazníkov</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & List -->
    <div class="dash-card">
        <div class="p-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-filter text-muted"></i>
                <span class="fw-bold small text-muted text-uppercase">Filtrovať podľa hviezd:</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="reviews" class="btn btn-outline-light fw-bold btn-sm <?= $rating_filter === 0 ? 'active ' : ''; ?>">Všetky</a>
                <div class="btn-group shadow-sm flex-wrap">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <a href="?rating=<?= $i; ?>" class="btn btn-outline-light fw-bold btn-sm <?= $rating_filter === $i ? 'active ' : ''; ?>">
                            <?= $i; ?> <i class="fas fa-star text-warning"></i>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead >
                    <tr>
                        <th class="ps-4 text-muted small text-uppercase fw-bold">Zákazník
                        </th>
                        <th class="text-muted small text-uppercase fw-bold">Hodnotenie
                        </th>
                        <th class="text-muted small text-uppercase fw-bold">Komentár</th>
                        <th class="text-muted small text-uppercase fw-bold">Dátum</th>
                        <th class="pe-4 text-muted small text-uppercase fw-bold text-end"
                            style="width: 100px;">Akcie</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reviews)): ?>
                        <tr>
                            <td colspan="5" class="py-5 text-center">
                                <div class="opacity-25 mb-3">
                                    <i class="fas fa-star-half-alt fa-3x"></i>
                                </div>
                                <h5 class="fw-bold text-muted">Zatiaľ žiadne hodnotenia</h5>
                                <p class="text-muted small">Akonáhle zákazníci ohodnotia vaše služby, uvidíte ich tu.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded d-flex align-items-center justify-content-center fw-bold"
                                            style="width: 38px; height: 38px;">
                                            <?= strtoupper(substr($rev['user_name'], 0, 1)); ?>
                                        </div>
                                        <span class="fw-bold"><?= htmlspecialchars($rev['user_name']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-warning">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="<?= ($i <= $rev['rating']) ? 'fas' : 'far'; ?> fa-star small"></i>
                                        <?php endfor; ?>
                                    </div>
                                </td>
                                <td>
                                    <p class="mb-0 text-muted small" style="max-width: 400px; white-space: normal;">
                                        <?= nl2br(htmlspecialchars($rev['comment'])); ?>
                                    </p>
                                </td>
                                <td>
                                    <span
                                        class="text-muted small"><?= date('d.m.Y H:i', strtotime($rev['created_at'])); ?></span>
                                </td>
                                <td class="pe-4 text-end">
                                    <form method="POST" class="d-inline confirm-submit"
                                        data-confirm-message="Naozaj chcete odstrániť toto hodnotenie?">
                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token(); ?>">
                                        <input type="hidden" name="action" value="delete_review">
                                        <input type="hidden" name="review_id" value="<?= $rev['id']; ?>">
                                        <button type="submit" class="btn btn-link text-danger p-0 shadow-none">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
