<?php

/**
 * View: User/dashboard/products_tab
 * User Dashboard Purchased Products Tab
 *
 * Architectural Role:
 * Client retail purchase history tab listing cosmetic products, physical goods, and order statuses.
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
 * @var array          $orders                List of retail product orders and tracking details
 */
?>
<div class="reveal-up">
    <div class="dash-card mb-4" style="padding:24px 26px">
        <div class="d-section-head mb-4">
            <h4 class="d-section-title">
                <span class="ico" style="background:rgba(37,99,235,.1);color:#2563eb"><i
                        class="fas fa-box-open"></i></span>
                Moje Objednávky Produktov
            </h4>
        </div>

        <div class="d-appt-list">
            <?php if (empty($my_orders)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-box-open fs-1 mb-3 opacity-25"></i>
                <p>Zatiaľ ste si neobjednali žiadne produkty.</p>
            </div>
            <?php else: ?>
            <?php foreach ($my_orders as $i => $order): ?>
            <div class="d-appt-card reveal-up" style="transition-delay: <?= $i * 0.05 + 0.1; ?>s">
                <div class="d-appt-datebox">
                    <div class="d-appt-day"><?= date('d', strtotime($order['order_date'])); ?></div>
                    <div class="d-appt-month"><?= date('M', strtotime($order['order_date'])); ?></div>
                </div>
                <div class="d-appt-body">
                    <?php if ($order['status'] === 'completed'): ?>
                    <div class="d-appt-status" style="color: #059669; font-weight: 600;"><span class="live-dot"
                            style="background: #059669"></span>Doručené</div>
                    <?php elseif ($order['status'] === 'cancelled'): ?>
                    <div class="d-appt-status" style="color: #dc2626; font-weight: 600;">Zrušené</div>
                    <?php else: ?>
                    <div class="d-appt-status" style="color: #ca8a04; font-weight: 600;"><span class="live-dot"
                            style="background: #ca8a04"></span>Spracováva sa</div>
                    <?php endif; ?>

                    <div class="d-appt-name">
                        <?= htmlspecialchars($order['product_name']); ?>
                        <span class="text-muted fs-6 fw-normal ms-2">(<?= (int)$order['quantity']; ?>x)</span>
                    </div>
                    <div class="d-appt-meta mt-1">
                        <span><i class="fas fa-store"></i><?= htmlspecialchars($order['company_name']); ?></span>
                    </div>
                </div>
                <div class="d-appt-right">
                    <div class="d-appt-price text-end">
                        <?= number_format((float)$order['total_price'], 2, ',', ' '); ?> €
                    </div>
                    <a href="/user/order?id=<?= $order['id'] ?>" class="d-appt-btn d-appt-btn-ghost mt-2">Detail</a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

