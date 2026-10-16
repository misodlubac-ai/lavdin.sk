<?php

/**
 * View: Superadmin/dashboard/health
 * Superadmin Dashboard Infrastructure Health Telemetry
 *
 * Architectural Role:
 * Infrastructure health monitoring widget reporting database connectivity, storage capacity, queue latency, and SSL status.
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
 * @var array          $health_metrics        Infrastructure health telemetry data
 */
?>
<!-- Health Status mini -->
<div class="card sa-glass-card border-0" >
    <div class="card-body p-4 position-relative z-1">
        <h5 class="mb-4 fw-bold d-flex align-items-center">
            <div class="sa-qa-icon bg-danger bg-opacity-10 text-danger me-3 rounded-circle shadow-sm" style="width: 40px; height: 40px;">
                <i class="fas fa-heartbeat"></i>
            </div>
            Zdravie systému
        </h5>
        <div class="d-flex flex-column gap-3">
            <div class="d-flex justify-content-between align-items-center p-2 rounded-3" style="background: rgba(0,0,0,0.02);">
                <span class="text-muted fw-bold small text-uppercase" style="letter-spacing: 0.5px;">Databáza</span>
                <span class="badge <?= (isset($system_health['db_status']) && $system_health['db_status'] === 'Pripojené') ? 'bg-success text-success border-success' : 'bg-danger text-danger border-danger' ?> bg-opacity-10 border border-opacity-25 rounded-pill px-3 py-2 shadow-sm">
                    <i class="fas <?= (isset($system_health['db_status']) && $system_health['db_status'] === 'Pripojené') ? 'fa-check-circle' : 'fa-times-circle' ?> me-1"></i> <?= htmlspecialchars($system_health['db_status'] ?? 'Neznámy'); ?>
                </span>
            </div>
            <div class="d-flex justify-content-between align-items-center p-2 rounded-3" style="background: rgba(0,0,0,0.05);">
                <span class="text-muted fw-bold small text-uppercase" style="letter-spacing: 0.5px;">PHP Verzia</span>
                <span class="fw-bold badge border rounded-pill px-3 py-2 shadow-sm" style="color: var(--color-text-main); background: var(--color-bg-subtle, rgba(255,255,255,0.05)); border-color: var(--color-border) !important;"><?= htmlspecialchars($system_health['php_version'] ?? '-'); ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center p-2 rounded-3" style="background: rgba(0,0,0,0.05);">
                <span class="text-muted fw-bold small text-uppercase" style="letter-spacing: 0.5px;">Memory Limit</span>
                <span class="fw-bold badge border rounded-pill px-3 py-2 shadow-sm" style="color: var(--color-text-main); background: var(--color-bg-subtle, rgba(255,255,255,0.05)); border-color: var(--color-border) !important;"><?= htmlspecialchars($system_health['memory_limit'] ?? '-'); ?></span>
            </div>
        </div>
        <hr class="my-4 opacity-10">
        <a href="/superadmin/debug" class="btn btn-outline-primary w-100 rounded-pill fw-bold sa-badge" style="border-width: 2px;">
            <i class="fas fa-stethoscope me-2"></i> Detailná diagnostika
        </a>
    </div>
</div>
