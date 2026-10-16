<?php

/**
 * View: Admin/gift_cards
 * Salon Gift Cards & Vouchers Management
 *
 * Architectural Role:
 * Gift card issuance and ledger management desk for creating promotional vouchers, tracking remaining balances, and auditing redemptions.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminGiftCardsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Admin_gift_cards_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $gift_cards            List of issued gift card records
 * @var array          $stats                 Total voucher liability and redeemed amounts
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('IN_LAVDIN')) {
    exit;
}
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold text-dark">Darčekové poukážky</h4>
            <p class="text-muted small mb-0">Spravujte a generujte darčekové poukážky pre vašich klientov</p>
        </div>
        <div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateGiftCardModal">
                <i class="fas fa-plus"></i> Nová poukážka
            </button>
        </div>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3"
                        style="width: 48px; height: 48px;">
                        <i class="fas fa-gift fs-5"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 small fw-semibold">Aktívne poukážky</h6>
                        <h3 class="mb-0 fw-bold"><?= $stats['total_active'] ?? 0 ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center me-3"
                        style="width: 48px; height: 48px;">
                        <i class="fas fa-money-bill-wave fs-5"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 small fw-semibold">Celková hodnota</h6>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['total_value'] ?? 0, 2, ',', ' ') ?> €</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center me-3"
                        style="width: 48px; height: 48px;">
                        <i class="fas fa-wallet fs-5"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 small fw-semibold">Zostávajúci kredit</h6>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['total_remaining'] ?? 0, 2, ',', ' ') ?> €
                        </h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Kód</th>
                            <th>Pôvodná hodnota</th>
                            <th>Zostáva</th>
                            <th>Platnosť do</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Akcie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($gift_cards)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-box-open fs-1 mb-3 text-light"></i>
                                <h5>Zatiaľ nemáte žiadne poukážky</h5>
                                <p class="small">Kliknite na tlačidlo "Nová poukážka" pre vytvorenie.</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($gift_cards as $gc): ?>
                        <tr>
                            <td class="ps-4 fw-bold font-monospace text-primary"><?= htmlspecialchars($gc['code']) ?>
                            </td>
                            <td><?= number_format($gc['initial_value'], 2, ',', ' ') ?> €</td>
                            <td class="fw-semibold text-success">
                                <?= number_format($gc['remaining_balance'], 2, ',', ' ') ?> €</td>
                            <td><?= $gc['expires_at'] ? date('d.m.Y', strtotime($gc['expires_at'])) : 'Neobmedzene' ?>
                            </td>
                            <td>
                                <?php if ($gc['status'] === 'active'): ?>
                                <span class="badge bg-success bg-opacity-10 text-success">Aktívna</span>
                                <?php elseif ($gc['status'] === 'depleted'): ?>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary">Vyčerpaná</span>
                                <?php elseif ($gc['status'] === 'expired'): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger">Expirovaná</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <?php if ($gc['status'] === 'active'): ?>
                                <button class="btn btn-sm btn-outline-danger btn-cancel-gift-card"
                                    data-gc-id="<?= $gc['id'] ?>">Zrušiť</button>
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

<?php include dirname(__DIR__) . '/Modals/Admin_gift_cards_modals.php'; ?>