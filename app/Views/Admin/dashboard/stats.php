<?php



/**
 * View: Admin/dashboard/stats
 * Admin Dashboard Pro KPI Metric Cards
 *
 * Architectural Role:
 * Comprehensive KPI telemetry cards reporting total gross revenue, confirmed bookings, average ticket, and client retention.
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
 * @var array          $stats                 Detailed performance metrics dictionary
 */
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 position-relative z-1">
    <div>
        <h4 class="mb-1 fw-bold dash-h4">
            Aktuálny Prehľad</h4>
        <span class="text-muted fs-sm fw-medium">Štatistiky a údaje za
            zvolené obdobie</span>
    </div>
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
    <div class="col-sm-6 col-xl-3">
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
    <div class="col-sm-6 col-xl-3">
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
    <div class="col-sm-6 col-xl-3">
        <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
            <div class="kpi-icon-wrap flex-shrink-0 rounded-3 d-flex align-items-center justify-content-center bg-primary-soft text-primary shadow-sm" style="width: 48px; height: 48px;">
                <i class="fas fa-euro-sign fs-5"></i>
            </div>
            <div>
                <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Tržby (<?= $range_label; ?>)</h6>
                <h3 class="fw-bold mb-0 text-main">
                    <span class="placeholder-glow stat-skeleton"><span class="placeholder col-8 rounded"></span></span>
                    <span class="stat-actual d-none"><?= number_format($stats['monthly_revenue'] ?? 0, 2, ',', ' '); ?> €</span>
                </h3>
                <!-- UPDATE 2 [DASH-DATA-001]: removed hard-coded 60/30/10 revenue split; show breakdown only when backed by real aggregates. -->
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
            <div class="kpi-icon-wrap flex-shrink-0 rounded-3 d-flex align-items-center justify-content-center bg-primary-soft text-primary shadow-sm" style="width: 48px; height: 48px;">
                <i class="fas fa-users fs-5"></i>
            </div>
            <div>
                <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Zákazníci (<?= $range_label; ?>)</h6>
                <h3 class="fw-bold mb-0 text-main">
                    <span class="placeholder-glow stat-skeleton"><span class="placeholder col-6 rounded"></span></span>
                    <span class="stat-actual d-none"><?= $stats['new_customers'] ?? 0; ?></span>
                </h3>
            </div>
        </div>
    </div>
</div>
