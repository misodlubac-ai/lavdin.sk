<?php



/**
 * View: Admin/dashboard/stats_basic
 * Admin Dashboard Starter KPI Metric Cards
 *
 * Architectural Role:
 * Core KPI metrics cards for starter subscription tiers showing essential booking and client counts.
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
 * @var string         $range                 Selected date range key
 * @var string         $range_label           Formatted date range label
 * @var array          $stats                 Basic performance metrics dictionary
 */
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">

    <h4 class="mb-1 fw-bold dash-h4">
        Aktuálny Prehľad</h4>
    <span class="text-muted fs-sm fw-medium">Základné štatistiky za zvolené obdobie</span>

    <div class="dropdown">
        <button type="button" class="btn btn-sm px-3 py-2 fw-bold dropdown-toggle d-flex align-items-center gap-2 btn-outline-custom"
            id="dateRangeDropdown" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="far fa-calendar-alt text-primary fs-sm"></i>
            <?= $range_label; ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm dropdown-menu-custom" aria-labelledby="dateRangeDropdown">
            <li><a class="dropdown-item <?= $range === 'today' ? 'active' : ''; ?>" href="?range=today">Dnes</a>
            </li>
            <li><a class="dropdown-item <?= $range === '7' ? 'active' : ''; ?>" href="?range=7">Posledných 7 dní</a>
            </li>
            <li><a class="dropdown-item <?= $range === '30' ? 'active' : ''; ?>" href="?range=30">Posledných 30
                    dní</a></li>
            <li><a class="dropdown-item <?= $range === 'this_month' ? 'active' : ''; ?>" href="?range=this_month">Tento
                    mesiac</a></li>
        </ul>
    </div>
</div>

<div class="row g-3 mb-4 dash-fade-in delay-300">
    <?php if ($has_booking ?? true): ?>
    <div class="col-sm-6">
        <a href="reservations" class="text-decoration-none text-main h-100 d-block">
            <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                <div class="kpi-icon-wrap flex-shrink-0 rounded-3 d-flex align-items-center justify-content-center bg-primary-soft text-primary shadow-sm" style="width: 48px; height: 48px;">
                    <i class="fas fa-shopping-bag fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Objednávky (<?= $range_label; ?>)</h6>
                    <h3 class="fw-bold mb-0 text-main">
                        <span class="placeholder-glow stat-skeleton"><span class="placeholder col-6 rounded"></span></span>
                        <span class="stat-actual d-none"><?= $stats['total_orders'] ?? $stats['total_reservations'] ?? 0; ?></span>
                    </h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6">
        <a href="reservations?status=pending" class="text-decoration-none text-main h-100 d-block">
            <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                <div class="kpi-icon-wrap flex-shrink-0 rounded-3 d-flex align-items-center justify-content-center bg-primary-soft text-primary shadow-sm" style="width: 48px; height: 48px;">
                    <i class="fas fa-hourglass-half fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Čakajúce položky</h6>
                    <h3 class="fw-bold mb-0 text-main">
                        <span class="placeholder-glow stat-skeleton"><span class="placeholder col-6 rounded"></span></span>
                        <span class="stat-actual d-none"><?= $stats['pending_orders'] ?? $stats['pending_reservations'] ?? 0; ?></span>
                    </h3>
                </div>
            </div>
        </a>
    </div>
    <?php else:
        $preview_link = '/admin/settings?view=general';
        if (!empty($GLOBALS["app"]) && method_exists($GLOBALS["app"], 'get')) {
            try {
                $preview_link = $GLOBALS["app"]->get(\App\Models\Company::class)->getPreviewLink($company_id ?? null);
            } catch (\Throwable $e) {
                $preview_link = '/admin/settings?view=general';
            }
        }
        ?>
    <div class="col-sm-6">
        <a href="/admin/settings?view=services" class="text-decoration-none text-main h-100 d-block">
            <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                <div class="kpi-icon-wrap flex-shrink-0 rounded-3 d-flex align-items-center justify-content-center bg-primary-soft text-primary shadow-sm" style="width: 48px; height: 48px;">
                    <i class="fas fa-concierge-bell fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Služby v ponuke</h6>
                    <h3 class="fw-bold mb-0 text-main">
                        <?= number_format($services_count ?? (isset($services) && is_countable($services) ? count($services) : 0), 0, ',', ' '); ?>
                    </h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6">
        <a href="<?= htmlspecialchars($preview_link); ?>" target="_blank" class="text-decoration-none text-main h-100 d-block">
            <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                <div class="kpi-icon-wrap flex-shrink-0 rounded-3 d-flex align-items-center justify-content-center bg-success-soft text-success shadow-sm" style="width: 48px; height: 48px;">
                    <i class="fas fa-eye fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Verejná prezentácia</h6>
                    <h3 class="fw-bold mb-0 text-success fs-5">
                        Aktívny <i class="fas fa-external-link-alt fs-xs ms-1"></i>
                    </h3>
                </div>
            </div>
        </a>
    </div>
    <?php endif; ?>
</div>