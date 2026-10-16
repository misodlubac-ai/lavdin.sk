<?php

/**
 * View: Admin/dashboard/charts
 * Admin Dashboard Revenue & Bookings Charts
 *
 * Architectural Role:
 * Interactive visual analytics charts illustrating revenue growth, appointment volume, and peak booking days.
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
 * @var array          $chart_labels          Trend chart timeline dates
 * @var array          $chart_revenue         Revenue series numbers
 * @var array          $chart_reservations    Reservation count series numbers
 */
?>
<!-- Chart Section -->
<div class="row mb-4 g-4">
    <div class="col-lg-8">
        <div class="premium-chart-card h-100">
            <div class="p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center border-bottom"
                style="border-color: rgba(0,0,0,0.05) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center shadow-sm"
                        style="width: 48px; height: 48px;  background: linear-gradient(135deg, rgba(59,130,246,0.1), rgba(59,130,246,0.02)); color: var(--pm-blue, #3b82f6);">
                        <i class="fas fa-chart-line fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1"
                            style="color: var(--color-text-main); font-family: 'Outfit', sans-serif; font-size: 1.25rem; letter-spacing: -0.01em;">
                            Prehľad výkonnosti platformy</h5>
                        <span style="font-size: 0.85rem; color: var(--color-text-muted); font-weight: 500;">Vývoj tržieb a objednávok za zvolené obdobie</span>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <div style="position: relative; height: 320px; width: 100%;">
                    <canvas id="dashboardChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="premium-chart-card h-100">
            <div class="p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center border-bottom"
                style="border-color: rgba(0,0,0,0.05) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center shadow-sm"
                        style="width: 48px; height: 48px;  background: linear-gradient(135deg, rgba(59,130,246,0.1), rgba(59,130,246,0.02)); color: #3b82f6;">
                        <i class="fas fa-chart-pie fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1"
                            style="color: var(--color-text-main); font-family: 'Outfit', sans-serif; font-size: 1.25rem; letter-spacing: -0.01em;">
                            Zloženie tržieb</h5>
                        <span style="font-size: 0.85rem; color: var(--color-text-muted); font-weight: 500;">Podiel služieb, produktov a kurzov</span>
                    </div>
                </div>
            </div>
            <div class="p-4 d-flex align-items-center justify-content-center" style="position: relative; height: 320px; width: 100%;">
                <canvas id="servicesDoughnutChart"></canvas>
            </div>
        </div>
    </div>
</div>