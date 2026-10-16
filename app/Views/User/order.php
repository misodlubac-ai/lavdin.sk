<?php


/**
 * View: User/order
 * Customer Order Detail & Invoice
 *
 * Architectural Role:
 * Detailed e-commerce purchase receipt displaying ordered products, delivery tracking, and payment status.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('User/order').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::order() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $order                 Order entity record and line items
 * @var array          $company               Seller salon business details
 * @var string         $current_csrf_token    CSRF protection token
 * @var array          $items                 Context variable
 */
?>

<div class="page-body">
    <div class="container-fluid px-4 px-xl-5 page-container-standard">
        
        <div class="mb-4">
            <a href="/user?view=products" class="text-decoration-none text-muted"><i class="fas fa-arrow-left me-2"></i>Späť na moje objednávky</a>
        </div>

        <div class="d-flex align-items-center mb-4">
            <div class="ico-box bg-primary bg-opacity-10 text-primary me-3" style="width:50px;height:50px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                <i class="fas fa-box-open"></i>
            </div>
            <div>
                <h2 class="fw-bold mb-1">Detail objednávky #<?= $order['id'] ?></h2>
                <div class="text-muted">Vytvorená: <?= date('d.m.Y H:i', strtotime($order['created_at'])) ?> &bull; Predajca: <strong><?= htmlspecialchars($order['company_name']) ?></strong></div>
            </div>
            
            <div class="ms-auto">
                <?php if ($order['status'] === 'completed'): ?>
                    <span class="badge bg-success py-2 px-3 fs-6">Doručené</span>
                <?php elseif ($order['status'] === 'cancelled'): ?>
                    <span class="badge bg-danger py-2 px-3 fs-6">Zrušené</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark py-2 px-3 fs-6">Spracováva sa</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4" >
            <div class="card-header  border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="fw-bold mb-0">Položky objednávky</h5>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Produkt</th>
                                <th>Cena za kus</th>
                                <th>Množstvo</th>
                                <th>Celkom</th>
                                <th class="text-end">Akcia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="fw-medium"><?= htmlspecialchars($item['product_name']) ?></div>
                                        <?php if ($item['product_type'] === 'digital'): ?>
                                            <span class="badge bg-info bg-opacity-10 text-info fw-normal mt-1 border border-info border-opacity-25" style="font-size: 0.75rem;"><i class="fas fa-cloud-download-alt me-1"></i>Digitálny produkt</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary fw-normal mt-1 border border-secondary border-opacity-25" style="font-size: 0.75rem;"><i class="fas fa-box me-1"></i>Fyzický produkt</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format((float)$item['unit_price'], 2, ',', ' ') ?> €</td>
                                    <td><?= (int)$item['quantity'] ?></td>
                                    <td class="fw-bold text-primary"><?= number_format((float)$item['unit_price'] * (int)$item['quantity'], 2, ',', ' ') ?> €</td>
                                    <td class="text-end">
                                        <?php if ($item['product_type'] === 'digital'): ?>
                                            <?php if ($order['status'] === 'completed' && !empty($item['file_url'])): ?>
                                                <?php
                                                    $safe_url = htmlspecialchars($item['file_url']);
                                                if (!preg_match('#^https?://#i', $item['file_url']) && !str_starts_with($item['file_url'], '/')) {
                                                    $safe_url = '#';
                                                }
                                                ?>
                                                <a href="<?= $safe_url ?>" target="_blank" class="btn btn-sm btn-primary rounded-pill px-3"><i class="fas fa-download me-1"></i>Stiahnuť</a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-secondary rounded-pill px-3" disabled title="Bude dostupné po dokončení objednávky"><i class="fas fa-lock me-1"></i>Stiahnuť</button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted fs-sm">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end py-3">Spolu:</th>
                                <th class="fs-5 fw-bold text-primary py-3"><?= number_format((float)$order['total_price'], 2, ',', ' ') ?> €</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
