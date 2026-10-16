<?php

/**
 * View: Public/ECommerce/global_courses
 * Marketplace Global Courses & Workshops Directory
 *
 * Architectural Role:
 * Marketplace directory aggregating training courses, masterclasses, and workshops offered by certified salons.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\CoursesController::globalIndex() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $courses               List of public courses across all salons
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>

<link rel="stylesheet" href="/assets/css/pages/katalog_modern.css?v=<?= defined('APP_VERSION') ? APP_VERSION : time() ?>">

<div class="container-fluid px-4 px-xl-5 py-4" style="background: var(--katalog-bg); min-height: 80vh; padding-top: 100px !important;">
    <div class="katalog-header katalog-header-courses shadow-sm">
        <div class="text-center position-relative z-1">
            <div class="mb-3"><i class="fas fa-graduation-cap fa-3x opacity-75"></i></div>
            <h1 class="fw-bold mb-2">Vzdelávanie a Kurzy</h1>
            <p class="fs-5 opacity-75 mb-0">Získajte nové zručnosti priamo od expertov na platforme.</p>
        </div>
    </div>

    <div class="row g-4 mb-5 justify-content-center">
        <div class="col-md-6">
            <form class="d-flex gap-2" method="GET" action="/kurzy">
                <input type="text" name="q" class="form-control form-control-lg rounded-pill px-4 cat-form-control" placeholder="Hľadať kurz..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <?php if (empty($courses)): ?>
        <div class="text-center py-5" style="background: var(--katalog-card);  border: 1px solid var(--katalog-border);">
            <i class="fas fa-graduation-cap fa-3x mb-3 opacity-50" style="color: var(--katalog-text-muted);"></i>
            <h3 class="fw-bold" style="color: var(--katalog-text);">Nenašli sa žiadne kurzy</h3>
            <p style="color: var(--katalog-text-muted);">Skúste zmeniť hľadaný výraz.</p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($courses as $c): ?>
                <div class="col-md-4 col-lg-3">
                    <div class="modern-item-card">
                        <div class="item-content p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                    <i class="fas fa-book-open fs-4"></i>
                                </div>
                                <div>
                                    <a href="//<?= htmlspecialchars($c['subdomain']) ?>.lavdin.sk/kurzy" class="text-decoration-none small fw-bold" style="color: var(--katalog-text-muted);">
                                        <i class="fas fa-store me-1"></i> <?= htmlspecialchars($c['company_name']) ?>
                                    </a>
                                </div>
                            </div>
                            
                            <h5 class="item-title mb-3"><?= htmlspecialchars($c['name']) ?></h5>
                            <p class="item-desc flex-grow-1 mb-4"><?= htmlspecialchars(mb_substr($c['description'] ?? '', 0, 100)) ?>...</p>
                            
                            <div class="item-actions d-flex justify-content-between align-items-center mt-auto border-top pt-3" style="border-color: var(--katalog-border) !important;">
                                <div class="fw-bold fs-4 text-primary"><?= number_format((float)$c['price'], 2, ',', ' ') ?> €</div>
                                <a href="//<?= htmlspecialchars($c['subdomain']) ?>.lavdin.sk/kurzy" class="btn btn-primary rounded-pill px-4 shadow-sm hover-lift">
                                    Viac info
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/shared_styles.php'; ?>
