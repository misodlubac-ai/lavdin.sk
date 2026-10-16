<?php

/**
 * View: Admin/index
 * Salon Administration Dashboard
 *
 * Architectural Role:
 * Primary operational command center displaying revenue metrics, today's schedule, quick actions, performance charts, and onboarding checklist.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Sub-templates: app/Views/Admin/dashboard/hero.php
 * - Sub-templates: app/Views/Admin/dashboard/stats.php
 * - Sub-templates: app/Views/Admin/dashboard/charts.php
 * - Sub-templates: app/Views/Admin/dashboard/upcoming.php
 * - Sub-templates: app/Views/Admin/dashboard/alerts.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $onboarding            Onboarding checklist completion progress
 * @var bool           $show_onboarding       Whether onboarding widget should be shown
 * @var array          $stats                 Core dashboard KPI statistics
 * @var array          $chart_labels          Revenue trend chart x-axis labels
 * @var array          $chart_reservations    Reservation count trend series
 * @var array          $chart_revenue         Revenue trend series
 * @var array          $upcoming_reservations Today's scheduled appointments
 * @var array          $optimization_tips     AI business optimization tips
 * @var string         $range                 Selected date range filter key
 * @var string         $range_label           Human-readable date range label
 * @var array          $pie_labels            Category breakdown chart labels
 * @var array          $pie_data              Category breakdown chart values
 * @var bool           $show_popup            Whether prompt popup should appear
 * @var int            $company_id            Tenant business ID
 * @var string         $subdomain             Tenant subdomain string
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Services\BillingGatekeeper;

/**
 * View: Admin Dashboard
 *
 * Variables injected via View::render() / extract():
 * @var array  $onboarding
 * @var bool   $show_onboarding
 * @var array  $stats
 * @var array  $chart_labels
 * @var array  $chart_reservations
 * @var array  $chart_revenue
 * @var array  $upcoming_reservations
 * @var array  $optimization_tips
 * @var string $range
 * @var string $range_label
 * @var array  $pie_labels
 * @var array  $pie_data
 * @var bool   $show_popup
 * @var int    $company_id
 * @var string $subdomain
 */

$comp_status_row = \Database::getInstance()->fetchRow('SELECT subscription_status FROM companies WHERE id = ?', [$company_id]);
$subscription_status = $comp_status_row['subscription_status'] ?? 'active';
$trial_info = BillingGatekeeper::getTrialInfo();

?>
<div class="container-fluid page-container-standard dashboard-page-container dash-fade-in">
    <?php include __DIR__ . '/dashboard/alerts.php'; ?>

    <div class="alert alert-info alert-dismissible fade show shadow-sm border-0 rounded-3 mt-3" role="alert">
        <div class="d-flex align-items-center">
            <div
                class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 icon-box-40 flex-shrink-0">
                <i class="fas fa-rocket"></i>
            </div>
            <div>
                <h5 class="alert-heading fw-bold mb-1 text-primary-dark">Novinka! Lavdin je teraz platforma typu
                    Data Handlers</h5>
                <p class="mb-0 text-dark">Už nemusíte ponúkať len rezervácie služieb. Začnite priamo cez Lavdin predávať
                    vaše fyzické či digitálne <strong>Produkty</strong> a vytvárajte <strong>Kurzy s video
                        lekciami</strong>. <a href="#" data-bs-toggle="modal" data-bs-target="#wipModal"
                        class="fw-bold text-primary text-decoration-underline">Vyskúšať teraz</a></p>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>

    <?php include __DIR__ . '/dashboard/hero.php';

if ($show_onboarding ?? false):
    include __DIR__ . '/dashboard/onboarding.php';
elseif (!empty($optimization_tips)):
    include __DIR__ . '/dashboard/optimization.php';
endif; ?>

    <div class="row mb-4">
        <div class="col-12 mb-4">
            <?php include __DIR__ . '/dashboard/notice_board.php'; ?>
        </div>
        <div class="col-12 mb-2">
            <?php include __DIR__ . '/dashboard/quick_actions.php'; ?>
        </div>
    </div>
    <?php
if ($is_premium_tier ?? false) {
    include __DIR__ . '/dashboard/stats.php';
    include __DIR__ . '/dashboard/charts.php';
    include __DIR__ . '/dashboard/reviews.php';
    if ($has_booking ?? true) {
        include __DIR__ . '/dashboard/calendar.php';
    }
} else {
    include __DIR__ . '/dashboard/stats_basic.php';
    ?>
    <div class="position-relative mt-4">
        <div
            class="position-absolute w-100 h-100 z-3 d-flex flex-column align-items-center justify-content-center text-center p-4 rounded">
            <div class="card p-4 rounded shadow-sm border" style="z-index: 1; max-width: 450px;">
                <i class="fas fa-lock text-primary fs-1 mb-3"></i>
                <h4 class="fw-bold">Prémiový Prehľad</h4>
                <p class="text-muted mb-4">Odomknite pokročilé grafy, finančné štatistiky a interaktívny kalendár s
                    prémiovým balíkom.</p>
                <a href="/admin/settings?view=billing" class="btn btn-primary fw-bold px-4">Pozrieť balíky</a>
            </div>
        </div>
        <div style="pointer-events: none; user-select: none; opacity: 0.6; filter: blur(3px);">
            <?php
            include __DIR__ . '/dashboard/charts.php';
    include __DIR__ . '/dashboard/reviews.php';
    ?>
        </div>
    </div>
    <?php
}


if ($has_booking ?? true) {
    include __DIR__ . '/dashboard/upcoming.php';
}
if ($show_popup):
    include __DIR__ . '/dashboard/tutorial.php';
endif;

if (isset($subdomain) && str_starts_with($subdomain, 'v-') && !empty($is_premium_tier)):
    include __DIR__ . '/dashboard/subdomain_onboarding.php';
endif; ?>

</div> <!-- /container-fluid -->