<?php


/**
 * View: Admin/loyalty_history
 * Client Loyalty Points Ledger & Rewards
 *
 * Architectural Role:
 * Audit log tracking customer points earned through appointments, manual adjustments, and voucher redemptions.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminLoyaltyController::history() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $history               Audit trail of loyalty points transactions
 * @var array          $settings              Loyalty program configuration settings
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid py-4 pb-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-1">História vernostných bodov</h2>
            <p class="text-muted mb-0">Sledujte, koľko bodov vaši zákazníci získali a uplatnili.</p>
        </div>
        <a href="/admin/settings?view=loyalty" class="btn btn-outline-primary">
            <i class="fas fa-cog me-2"></i>Nastavenia programu
        </a>
    </div>

    <?php if (!$settings || empty($settings['is_active'])): ?>
        <div class="alert alert-warning d-flex align-items-center">
            <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
            <div>
                <strong>Vernostný program je momentálne vypnutý.</strong><br>
                Zákazníci nemôžu zbierať ani uplatňovať body. Program môžete aktivovať v <a href="/admin/settings?view=loyalty" class="alert-link">nastaveniach</a>.
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Rozdané body</h6>
                    <h3 class="fw-bold mb-0 text-success"><?= number_format($stats['total_distributed'] ?? 0, 0, ',', ' ') ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Uplatnené body</h6>
                    <h3 class="fw-bold mb-0 text-primary"><?= number_format($stats['total_redeemed'] ?? 0, 0, ',', ' ') ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Expirované body</h6>
                    <h3 class="fw-bold mb-0 text-danger"><?= number_format($stats['total_expired'] ?? 0, 0, ',', ' ') ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Aktuálny zostatok medzi klientmi</h6>
                    <h3 class="fw-bold mb-0"><?= number_format($outstanding ?? 0, 0, ',', ' ') ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Dátum</th>
                            <th>Zákazník</th>
                            <th>Zmena bodov</th>
                            <th>Dôvod</th>
                            <th>Rezervácia ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-history fa-3x mb-3 text-secondary opacity-50"></i>
                                    <h5>Zatiaľ žiadna história</h5>
                                    <p>Keď vaši klienti začnú zbierať alebo uplatňovať body, zobrazia sa tu.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($history as $row): ?>
                                <?php
                                    $is_positive = $row['points_changed'] > 0;
                                $badge_class = $is_positive ? 'bg-success' : 'bg-danger';
                                $icon = $is_positive ? 'fa-plus' : 'fa-minus';
                                $abs_points = abs($row['points_changed']);
                                ?>
                                <tr>
                                    <td class="ps-4 text-nowrap">
                                        <?= date('d.m.Y H:i', strtotime($row['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? 'Neznámy')) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($row['email'] ?? '') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?= $badge_class ?> rounded-pill px-3 py-2">
                                            <i class="fas <?= $icon ?> me-1"></i><?= $abs_points ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($row['reason']) ?></td>
                                    <td>
                                        <?php if ($row['order_id']): ?>
                                            <a href="/admin/reservations?search=<?= $row['order_id'] ?>" class="text-primary text-decoration-none fw-bold">#<?= $row['order_id'] ?></a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
