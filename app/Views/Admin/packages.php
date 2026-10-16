<?php

/**
 * View: Admin/packages
 * Service Packages & Bundles Manager
 *
 * Architectural Role:
 * Bundled service packages manager configuring treatment bundles, multi-session passes, and discounted packages.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminPackagesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Admin_packages_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $packages              Configured service package bundles
 * @var array          $services              Available individual salon services
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * @var array $packages
 * @var array $services
 */
?>
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 mb-0 text-gray-800 fw-bold">Balíčky a permanentky</h2>
        <button class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createPackageModal">
            <i class="fas fa-plus me-2"></i>Nový balíček
        </button>
    </div>

    <div class="card shadow-sm border-0 mb-4 rounded-3">
        <div class="card-header  border-bottom py-3">
            <h6 class="m-0 fw-bold text-primary">Moje balíčky</h6>
        </div>
        <div class="card-body">
            <?php if (empty($packages)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-box-open fa-3x mb-3 text-light"></i>
                    <p>Zatiaľ nemáte vytvorené žiadne balíčky služieb.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Názov balíčka</th>
                                <th>Služby v balíčku</th>
                                <th>Cena</th>
                                <th>Platnosť</th>
                                <th>Status</th>
                                <th class="text-end">Akcia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($packages as $pkg): ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($pkg['name']) ?></td>
                                    <td>
                                        <ul class="list-unstyled mb-0 small">
                                            <?php foreach ($pkg['items'] as $item): ?>
                                                <li><?= (int)$item['quantity'] ?>x <?= htmlspecialchars($item['service_name']) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>
                                    <td class="fw-bold text-success"><?= number_format($pkg['price'], 2, ',', ' ') ?> €</td>
                                    <td><?= (int)$pkg['validity_days'] ?> dní</td>
                                    <td>
                                        <?php if ($pkg['status'] === 'active'): ?>
                                            <span class="badge bg-success">Aktívny</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Neaktívny</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-danger btn-delete-package" data-package-id="<?= $pkg['id'] ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>



<template id="serviceRowTemplate">
    <div class="row g-2 mb-2 package-service-row">
        <div class="col-md-8">
            <select class="form-select" name="services[]" required>
                <option value="">-- Vyberte službu --</option>
                <?php foreach ($services as $srv): ?>
                    <option value="<?= $srv['id'] ?>"><?= htmlspecialchars($srv['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <input type="number" class="form-control" name="quantities[]" placeholder="Počet" required min="1" value="1">
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-danger w-100 btn-remove-parent-row">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</template>

<?php include dirname(__DIR__) . '/Modals/Admin_packages_modals.php'; ?>



