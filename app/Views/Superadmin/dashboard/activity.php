<?php

/**
 * View: Superadmin/dashboard/activity
 * Superadmin Dashboard Real-Time Activity Feed
 *
 * Architectural Role:
 * Real-time activity audit stream feed displaying recent registrations, subscription upgrades, and system alerts.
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
 * @var array          $activity_feed         Recent system activity and audit events
 */
?>
<!-- Recent Activity -->
<div class="card sa-glass-card border-0 h-100" >
    <div class="card-header bg-transparent border-bottom p-4 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="fas fa-history text-primary me-2"></i> Nedávna aktivita</h5>
        <a href="/superadmin/activity_logs" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold sa-badge">Zobraziť všetko</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sa-table align-middle mb-0" style="font-size: 0.95rem;">
                <thead class="text-muted" style="background: rgba(0,0,0,0.02);">
                    <tr>
                        <th class="ps-4 py-3 fw-bold border-0 text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">Užívateľ</th>
                        <th class="py-3 fw-bold border-0 text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">Akcia</th>
                        <th class="py-3 fw-bold border-0 text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">Dátum</th>
                        <th class="pe-4 py-3 fw-bold border-0 text-end text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">Stav</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_activity)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">Žiadne záznamy o aktivite.</td>
                        </tr>
                        <?php else:
                            foreach ($recent_activity as $log): ?>
                            <tr style="cursor: pointer;">
                                <td class="ps-4 py-3 fw-bold text-dark">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex justify-content-center align-items-center" style="width: 36px; height: 36px;">
                                            <i class="fas fa-user small"></i>
                                        </div>
                                        <?= htmlspecialchars($log['username'] ?? 'Systém'); ?>
                                    </div>
                                </td>
                                <td class="py-3 text-muted"><?= htmlspecialchars($log['action'] ?? ''); ?></td>
                                <td class="py-3 text-muted">
                                    <div class="d-flex align-items-center gap-1">
                                        <i class="far fa-clock text-muted opacity-50"></i>
                                        <?= date('d.m.Y H:i', strtotime($log['created_at'])); ?>
                                    </div>
                                </td>
                                <td class="pe-4 py-3 text-end">
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2 border border-success border-opacity-25 shadow-sm"><i class="fas fa-check me-1"></i> OK</span>
                                </td>
                            </tr>
                    <?php endforeach;
                        endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
