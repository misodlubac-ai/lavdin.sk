<?php


/**
 * View: User/dashboard/loyalty_tab
 * User Dashboard Loyalty Points & Rewards Tab
 *
 * Architectural Role:
 * Loyalty points balance tracker, points transaction history, and reward redemption voucher catalog.
 *
 * Layout Mode:
 * Partial sub-template included in User/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/User/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var int            $loyalty_points        Active reward points balance
 * @var array          $vouchers              Available discount vouchers and promo codes
 * @var array          $loyalty_balances      Context variable
 */
?>
<div class="dash-card reveal-up">
    <div class="dash-card-header d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-hand-holding-heart text-primary me-2"></i> Moje Vernostné body</h4>
    </div>

    <?php if (empty($loyalty_balances)): ?>
        <div class="alert alert-info d-flex align-items-center mb-0" >
            <i class="fas fa-info-circle fa-2x me-3"></i>
            <div>Zatiaľ nemáte žiadne vernostné body u poskytovateľov služieb. Navštívte prevádzku, ktorá ponúka vernostný program a začnite zbierať body pri každej rezervácii!</div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($loyalty_balances as $lb): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="dash-card" style="border: 1px solid var(--dash-border); overflow: hidden; background: var(--dash-card-bg);">
                        <div class="p-3 d-flex align-items-center gap-3 border-bottom" style="background: var(--dash-bg);">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(59, 130, 246, 0.1); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--dash-primary);">
                                <?= strtoupper(substr($lb['company_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($lb['company_name']) ?></h6>
                            </div>
                        </div>
                        <div class="p-4 text-center">
                            <h2 class="mb-0 text-primary fw-bold"><?= number_format($lb['balance'], 0, ',', ' ') ?></h2>
                            <p class="text-muted small mb-0 mt-1" style="text-transform: uppercase; letter-spacing: 1px;">Aktuálny zostatok</p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
