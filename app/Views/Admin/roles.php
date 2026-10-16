<?php

/**
 * View: Admin/roles
 * Employee Roles & Permission Matrix
 *
 * Architectural Role:
 * Custom staff roles and access control manager configuring permissions for stylists, receptionists, accountants, and managers.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminRolesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Admin_roles_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $roles                 Configured staff permission roles
 * @var string         $current_csrf_token    CSRF protection token
 */
declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    exit;
}
?>

<div class="container-fluid pt-4 pb-5">
    <div class="row">
        <!-- CONTENT -->
        <div class="col-lg-12">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h2 class="h3 mb-0 text-gray-800 fw-bold">Správa Rolí a Prístupov</h2>
                    <p class="text-muted mb-0">Vytvárajte vlastné roly s obmedzenými prístupmi pre vašich zamestnancov.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm px-3 js-create-role-btn" data-bs-toggle="modal" data-bs-target="#roleModal">
                    <i class="fas fa-plus me-2"></i>Vytvoriť rolu
                </button>
            </div>

            <div class="card shadow-sm border-0 rounded-1px">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="border-0 ps-4 py-3">Názov Role</th>
                                    <th class="border-0 py-3">Priradené Oprávnenia</th>
                                    <th class="border-0 pe-4 py-3 text-end">Akcie</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($roles)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-5 text-muted">
                                            Zatiaľ ste nevytvorili žiadne vlastné roly. Všetci zamestnanci bez roly majú štandardný obmedzený prístup.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($roles as $r): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold"><?= htmlspecialchars($r['name']) ?></td>
                                            <td>
                                                <?php
                                                $perms = $r['permissions'];
                                        if (empty($perms)) {
                                            echo '<span class="badge bg-secondary">Žiadne oprávnenia</span>';
                                        } else {
                                            foreach ($perms as $p) {
                                                $lbl = $available_permissions[$p] ?? $p;
                                                echo '<span class="badge bg-primary-soft text-primary me-1 mb-1 border border-primary">' . htmlspecialchars($lbl) . '</span>';
                                            }
                                        }
                                        ?>
                                            </td>
                                            <td class="pe-4 text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary js-edit-role-btn" data-role='<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>'>
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger js-delete-role-btn" data-role-id="<?= $r['id'] ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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
    </div>
</div>





<?php include dirname(__DIR__) . '/Modals/Admin_roles_modals.php'; ?>
