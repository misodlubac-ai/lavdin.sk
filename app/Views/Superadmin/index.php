<?php

/**
 * View: Superadmin/index
 * Superadmin Control Center Dashboard
 *
 * Architectural Role:
 * Master administration control room aggregating tenant telemetry, health diagnostics, recent businesses, and system shortcuts.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Sub-templates: app/Views/Superadmin/dashboard/hero.php
 * - Sub-templates: app/Views/Superadmin/dashboard/stats.php
 * - Sub-templates: app/Views/Superadmin/dashboard/control_center.php
 * - Sub-templates: app/Views/Superadmin/dashboard/health.php
 * - Sub-templates: app/Views/Superadmin/dashboard/activity.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $stats                 Global platform telemetry metrics
 * @var array          $recent_companies      Newly registered tenant businesses
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <?php include __DIR__ . '/dashboard/hero.php'; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger shadow-sm rounded-3 border-0 mb-4"><i class="fas fa-exclamation-triangle me-2"></i>
            <?= htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php include __DIR__ . '/dashboard/stats.php'; ?>

    <?php include __DIR__ . '/dashboard/control_center.php'; ?>

    <div class="row g-4 mb-5">
        <div class="col-lg-8">
            <?php include __DIR__ . '/dashboard/activity.php'; ?>
        </div>
        <div class="col-lg-4">
            <?php include __DIR__ . '/dashboard/health.php'; ?>
        </div>
    </div>
</div>