<?php

/**
 * View: errors/wip
 * Work In Progress Feature Placeholder
 *
 * Architectural Role:
 * Work-in-progress placeholder card displayed for features currently under active development.
 *
 * Layout Mode:
 * Layout/master.php or Layout/ajax_master.php content partial.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View or preview endpoints via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $wip_feature_name      Name of the feature under active construction
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>
<div class="container-fluid py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 rounded-4 p-5">
                <div class="mb-4">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <i class="fas fa-hammer fa-3x"></i>
                    </div>
                </div>
                <h2 class="h3 font-weight-bold text-dark mb-3">Na tomto ešte pracujeme</h2>
                <p class="text-muted mb-4" style="font-size: 1.1rem;">
                    Táto funkcia (<?= htmlspecialchars($wip_feature_name ?? 'Nákupný košík') ?>) sa momentálne pripravuje. Robíme všetko pre to, aby sme ju čo najskôr spustili.
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="javascript:history.back()" class="btn btn-outline-secondary px-4 py-2 rounded-pill">
                        <i class="fas fa-arrow-left me-2"></i> Späť
                    </a>
                    <a href="/" class="btn btn-primary px-4 py-2 rounded-pill shadow-sm">
                        <i class="fas fa-home me-2"></i> Domov
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
