<?php

/**
 * View: Superadmin/dashboard/hero
 * Superadmin Dashboard Hero Welcome Banner
 *
 * Architectural Role:
 * Superadmin welcome banner displaying administrator greeting, system status badge, and quick shortcut actions.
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
 * @var string         $admin_name            Superadmin display name
 */
?>
<!-- Welcome Header -->
<div class="sa-hero mb-5 mt-3">
    <div class="row align-items-center g-4 position-relative z-1 p-3 p-md-5">
        <div class="col-lg-8">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3 text-uppercase sa-badge"
                style="font-size: 0.75rem; letter-spacing: 1px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);">
                <span class="spinner-grow spinner-grow-sm text-success" role="status" aria-hidden="true"
                    style="width: 10px; height: 10px;"></span>
                Systém Online & Aktívny
            </div>
            <h1 class="fw-bolder mb-2 display-5" style="letter-spacing: -1px;">
                <i class="fas fa-shield-alt text-warning me-3"
                    style="filter: drop-shadow(0 0 15px rgba(255,193,7,0.6));"></i>Superadmin Dashboard
            </h1>
            <p class="lead mb-0" style="font-weight: 400; max-width: 650px; font-size: 1.1rem; opacity: 0.9;">
                Pokročilá správa celého ekosystému. Sledujte metriky, spravujte firmy a riaďte používateľov s najvyšším oprávnením.
            </p>
        </div>
        <div class="col-lg-4 text-lg-end mt-4 mt-lg-0 d-flex justify-content-lg-end gap-3 flex-wrap">
            <a href="/superadmin/analytics"
                class="btn btn-light shadow-lg fw-bold px-4 py-3 rounded-pill d-flex align-items-center gap-2 sa-badge">
                <i class="fas fa-chart-pie text-primary fs-5"></i> Analytika
            </a>
            <a href="/superadmin/settings"
                class="btn fw-bold px-4 py-3 rounded-pill d-flex align-items-center gap-2 text-white sa-badge"
                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);">
                <i class="fas fa-sliders-h fs-5"></i> Nastavenia
            </a>
        </div>
    </div>
</div>