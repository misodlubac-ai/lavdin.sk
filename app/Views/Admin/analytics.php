<?php

/**
 * View: Admin/analytics
 * Tenant Salon Business Analytics & Performance
 *
 * Architectural Role:
 * Tenant business intelligence dashboard reporting revenue trends, booking volumes, customer acquisition, and staff utilization.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminAnalyticsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $stats                 Aggregated business metrics dictionary
 * @var array          $charts                Time-series revenue and reservation chart data
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0 d-flex justify-content-between">
                    <h6>Analytics Funnel & Reports</h6>
                    <a href="?export=csv" class="btn btn-sm btn-primary" data-no-ajax target="_blank" download="analytics_<?= date('Y-m-d') ?>.csv"><i class="fas fa-file-export me-1"></i> Export CSV</a>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="p-4">
                        <h5>Conversion Funnel</h5>
                        <ul>
                            <li><strong>Tenant Page Views:</strong> <?= $funnel['views'] ?></li>
                            <li><strong>Slot Views:</strong> <?= $funnel['slots'] ?></li>
                            <li><strong>Booked:</strong> <?= $funnel['booked'] ?></li>
                        </ul>
                        <hr>
                        <h5>No-Show Rate</h5>
                        <p><?= $no_show_rate ?>%</p>
                        <hr>
                        <h5>Revenue by Service</h5>
                        <ul>
                            <?php foreach ($revenue_by_service as $rs): ?>
                                <li><?= htmlspecialchars($rs['service_name']) ?>: <?= number_format($rs['revenue'], 2) ?> &euro;</li>
                            <?php endforeach; ?>
                        </ul>
                        <hr>
                        <h5>Revenue by Employee</h5>
                        <ul>
                            <?php foreach ($revenue_by_employee as $re): ?>
                                <li><?= htmlspecialchars($re['firstname'] . ' ' . $re['lastname']) ?>: <?= number_format($re['revenue'], 2) ?> &euro;</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
