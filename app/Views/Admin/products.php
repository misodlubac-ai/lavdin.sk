<?php

/**
 * View: Admin/products
 * Retail Inventory & Products Management
 *
 * Architectural Role:
 * Retail product catalog manager handling inventory stock quantities, product categories, SKU codes, cost prices, and retail pricing.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminProductsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Admin_products_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $products              Catalog of retail inventory goods
 * @var array          $categories            Product category taxonomy
 * @var int            $company_id            Tenant business ID
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 font-weight-bold">Správa Produktov</h1>
            <p class="text-muted mb-0">Vytvárajte a spravujte fyzické aj digitálne produkty.</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createProductModal">
            <i class="fas fa-plus"></i> Nový Produkt
        </button>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="">
                        <tr>
                            <th class="px-4 py-3">Názov</th>
                            <th class="px-4 py-3">Cena</th>
                            <th class="px-4 py-3">Zásoby</th>
                            <th class="px-4 py-3">Stav</th>
                            <th class="px-4 py-3 text-end">Akcie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-box-open fa-3x mb-3 text-light"></i>
                                    <h5>Zatiaľ nemáte žiadne produkty</h5>
                                    <p>Kliknite na tlačidlo "Nový Produkt" pre vytvorenie vášho prvého produktu.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td class="px-4 py-3 font-weight-bold"><?= htmlspecialchars($p['name']) ?></td>
                                    <td class="px-4 py-3"><?= number_format((float)$p['price'], 2, ',', ' ') ?> €</td>
                                    <td class="px-4 py-3">
                                        <?php switch ($p['stock_quantity']) {
                                            case -1: ?> <span class="badge bg-info">Neobmedzené</span>
                                        <?php break;
                                            default:
                                                echo (int)$p['stock_quantity'] . ' ks';
                                                break;
                                        } ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <?php
                                            $status = $p['status'] ?? ($p['is_active'] ? 'active' : 'paused');
                                if ($status === 'active'): ?>
                                                <span class="badge bg-success">Aktívny</span>
                                        <?php elseif ($status === 'concept'): ?>
                                                <span class="badge bg-warning text-dark">Koncept</span>
                                        <?php else: ?>
                                                <span class="badge bg-secondary">Pozastavený</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-end">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light shadow-sm border-0 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fas fa-ellipsis-v px-1"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
                                                <li><a class="dropdown-item py-2 btn-edit-product" href="#" data-product="<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>"><i class="fas fa-edit text-primary me-2"></i>Upraviť</a></li>
                                                <li>
                                                    <hr class="dropdown-divider">
                                                </li>
                                                <li><a class="dropdown-item py-2 text-danger btn-delete-product" href="#" data-id="<?= $p['id'] ?>"><i class="fas fa-trash-alt me-2"></i>Vymazať</a></li>
                                            </ul>
                                        </div>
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
<?php /** @var int $company_id */ ?>

<?php include dirname(__DIR__) . '/Modals/Admin_products_modals.php'; ?>
