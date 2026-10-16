<?php

/**
 * View: Superadmin/dashboard/stats
 * Superadmin Dashboard Key Telemetry Counters
 *
 * Architectural Role:
 * High-level summary counters reporting active tenant businesses, registered users, 30-day MRR, and platform bookings.
 *
 * Layout Mode:
 * Partial sub-template included within Superadmin/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Superadmin/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $stats                 Platform operational metrics dictionary
 */
?>
<!-- KPI Cards -->
<div class="row g-4 mb-5">
    <div class="col-sm-6 col-lg-4">
        <a href="/superadmin/users" class="text-decoration-none h-100 d-block text-dark">
            <div class="card sa-glass-card sa-card-primary h-100">
                <div class="card-body p-4 sa-card-content">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div class="position-relative z-2">
                            <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 1px;">Všetky Účty</h6>
                            <h2 class="fw-bold mb-0 display-6 fs-3" style="color: var(--color-text-main);"><?= number_format($stats['users'] ?? 0); ?></h2>
                        </div>
                        <div class="sa-kpi-icon bg-primary bg-opacity-10 text-primary shadow-sm border border-primary border-opacity-25">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                <div class="sa-chart-container">
                    <canvas id="kpiChart1"></canvas>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-lg-4">
        <a href="/superadmin/companies?tier=free" class="text-decoration-none h-100 d-block text-dark">
            <div class="card sa-glass-card sa-card-success h-100">
                <div class="card-body p-4 sa-card-content">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div class="position-relative z-2">
                            <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 1px;">Bezplatné Firmy</h6>
                            <h2 class="fw-bold mb-0 display-6 fs-3" style="color: var(--color-text-main);"><?= number_format($stats['free_companies'] ?? 0); ?></h2>
                        </div>
                        <div class="sa-kpi-icon bg-success bg-opacity-10 text-success shadow-sm border border-success border-opacity-25">
                            <i class="fas fa-store"></i>
                        </div>
                    </div>
                </div>
                <div class="sa-chart-container">
                    <canvas id="kpiChart2"></canvas>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-lg-4">
        <a href="/superadmin/companies" class="text-decoration-none h-100 d-block text-dark">
            <div class="card sa-glass-card sa-card-info h-100">
                <div class="card-body p-4 sa-card-content">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div class="position-relative z-2">
                            <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 1px;">Registrované Firmy</h6>
                            <h2 class="fw-bold mb-0 display-6 fs-3" style="color: var(--color-text-main);"><?= number_format($stats['companies'] ?? 0); ?></h2>
                        </div>
                        <div class="sa-kpi-icon bg-info bg-opacity-10 text-info shadow-sm border border-info border-opacity-25">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                </div>
                <div class="sa-chart-container">
                    <canvas id="kpiChart3"></canvas>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card sa-glass-card sa-card-warning h-100">
            <div class="card-body p-4 sa-card-content">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div class="position-relative z-2">
                        <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 1px;">Celkové Rezervácie</h6>
                        <h2 class="fw-bold mb-0 display-6 fs-3" style="color: var(--color-text-main);"><?= number_format($stats['bookings'] ?? 0); ?></h2>
                    </div>
                    <div class="sa-kpi-icon bg-warning bg-opacity-10 text-warning shadow-sm border border-warning border-opacity-25">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
            </div>
            <div class="sa-chart-container">
                <canvas id="kpiChart4"></canvas>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <a href="/superadmin/companies?filter=active_subs" class="text-decoration-none h-100 d-block text-dark">
            <div class="card sa-glass-card sa-card-purple h-100">
                <div class="card-body p-4 sa-card-content">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div class="position-relative z-2">
                            <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 1px;">Aktívne Predplatné</h6>
                            <h2 class="fw-bold mb-0 display-6 fs-3" style="color: var(--color-text-main);"><?= number_format($stats['active_subscriptions'] ?? 0); ?></h2>
                        </div>
                        <div class="sa-kpi-icon shadow-sm border border-opacity-25" style="background: rgba(111, 66, 193, 0.1); color: #6f42c1; border-color: rgba(111, 66, 193, 0.25);">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
                <div class="sa-chart-container">
                    <canvas id="kpiChart5"></canvas>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-lg-4">
        <a href="/superadmin/users?verified=unverified" class="text-decoration-none h-100 d-block text-dark">
            <div class="card sa-glass-card sa-card-danger h-100">
                <div class="card-body p-4 sa-card-content">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div class="position-relative z-2">
                            <h6 class="fw-bold text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 1px;">Neoverení Používatelia</h6>
                            <h2 class="fw-bold mb-0 display-6 fs-3" style="color: var(--color-text-main);"><?= number_format($stats['unverified_users'] ?? 0); ?></h2>
                        </div>
                        <div class="sa-kpi-icon bg-danger bg-opacity-10 text-danger shadow-sm border border-danger border-opacity-25">
                            <i class="fas fa-user-times"></i>
                        </div>
                    </div>
                </div>
                <div class="sa-chart-container">
                    <canvas id="kpiChart6"></canvas>
                </div>
            </div>
        </a>
    </div>
</div>
