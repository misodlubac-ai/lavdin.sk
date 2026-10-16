<?php

/**
 * View: Superadmin/roles
 * Superadmin RBAC Permissions & Role Manager
 *
 * Architectural Role:
 * Role-based access control matrix manager configuring permissions, user capabilities, and role definitions.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminRolesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Superadmin_roles_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $roles                 Defined system roles and permission sets
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid py-4 px-xl-5">
    <!-- Hero Section -->
    <div
        class="page-hero-gradient d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4 z-1">
        <div style="position: relative; z-index: 2;">
            <a href="/superadmin/index" class="text-decoration-none small fw-bold text-white-50 mb-3 d-inline-block"
                style="transition: color 0.2s;">
                <i class="fas fa-arrow-left me-2"></i> Dashboard
            </a>
            <h1 class="fw-bolder mb-2" style="font-size: 2.5rem; letter-spacing: -1px;">Globálne Roly a Oprávnenia</h1>
            <p class="text-white-50 mb-0 fs-5" style="max-width: 600px;">
                Kompletná správa systémových rolí. Nakonfigurujte si presne, kto má k akým modulom prístup na najvyššej
                úrovni systému.
            </p>
        </div>
        <div style="position: relative; z-index: 2;">
            <button class="btn-create-role shadow-sm" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                <i class="fas fa-plus-circle me-2 text-primary"></i> Vytvoriť novú rolu
            </button>
        </div>
    </div>

    <!-- Alerts -->
    <?php if (isset($_SESSION['flash_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
        <div class="d-flex align-items-center">
            <div class="bg-success bg-opacity-10 text-success p-2 rounded-circle me-3">
                <i class="fas fa-check"></i>
            </div>
            <div class="fw-bold"><?= htmlspecialchars($_SESSION['flash_success']); ?></div>
        </div>
        <button type="button" class="btn-close mt-1" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
        <div class="d-flex align-items-center">
            <div class="bg-danger bg-opacity-10 text-danger p-2 rounded-circle me-3">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="fw-bold"><?= htmlspecialchars($_SESSION['flash_error']); ?></div>
        </div>
        <button type="button" class="btn-close mt-1" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <!-- Roles Grid -->
    <div class="row g-4">
        <?php
        $system_roles = ['superadmin', 'company_admin', 'employee', 'user'];
    foreach ($roles ?? [] as $r):
        $is_system = in_array($r['name'], $system_roles);
        ?>
        <div class="col-12 col-md-6 col-xl-4">
            <div class="role-card h-100 d-flex flex-column">
                <div class="p-4 flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="role-badge <?= $is_system ? 'system-role' : '' ?>">
                            <?= $is_system ? '<i class="fas fa-lock me-1"></i> Systémová rola' : '<i class="fas fa-user-tag me-1"></i> Vlastná rola' ?>
                        </span>
                        <div class="text-end">
                            <span class="text-muted small fw-bold d-block mb-1">ID: <?= $r['id'] ?></span>
                            <span
                                class="badge bg-<?= $r['user_count'] > 0 ? 'primary' : 'secondary' ?> bg-opacity-10 text-<?= $r['user_count'] > 0 ? 'primary' : 'secondary' ?> rounded-pill border border-<?= $r['user_count'] > 0 ? 'primary' : 'secondary' ?> border-opacity-25 px-2 py-1">
                                <i class="fas fa-users me-1"></i> <?= $r['user_count'] ?>
                                <?= $r['user_count'] == 1 ? 'užívateľ' : ($r['user_count'] >= 2 && $r['user_count'] <= 4 ? 'užívatelia' : 'užívateľov') ?>
                            </span>
                        </div>
                    </div>

                    <h4 class="fw-bold mb-1 text-dark">
                        <?= htmlspecialchars($r['display_name']) ?>
                    </h4>
                    <div class="text-muted small fw-medium mb-3 font-monospace d-inline-block px-2 py-1 rounded">
                        @<?= htmlspecialchars($r['name']) ?>
                    </div>

                    <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.5;">
                        <?= htmlspecialchars($r['description'] ?: 'Bez popisu') ?>
                    </p>
                </div>

                <div class="p-3 border-top d-flex justify-content-between align-items-center">
                    <button class="btn btn-primary btn-sm px-4 fw-bold rounded-pill shadow-sm" data-bs-toggle="modal"
                        data-bs-target="#permsModal<?= $r['id'] ?>">
                        <i class="fas fa-sliders-h me-2"></i> Oprávnenia
                    </button>

                    <?php if (!$is_system): ?>
                    <form method="POST" class="m-0 p-0 js-delete-role-form" style="display:inline;">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_role">
                        <input type="hidden" name="role_id" value="<?= $r['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm px-3 rounded-pill"
                            title="Zmazať rolu">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </form>
                    <?php else: ?>
                    <button class="btn btn-outline-secondary btn-sm px-3 rounded-pill disabled"
                        title="Systémovú rolu nemožno zmazať">
                        <i class="fas fa-lock"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modals -->
<?php foreach ($roles ?? [] as $r): ?>

<?php endforeach; ?>





<?php include dirname(__DIR__) . '/Modals/Superadmin_roles_modals.php'; ?>
