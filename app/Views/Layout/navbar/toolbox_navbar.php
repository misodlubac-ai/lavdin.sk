<?php



/**
 * View: Layout/navbar/toolbox_navbar
 * Contextual Administrative Floating Toolbar
 *
 * Architectural Role:
 * Floating utility toolbar visible to salon administrators when previewing their live public storefront page.
 *
 * Layout Mode:
 * Navbar component included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool|null      $is_admin_on_own_page  Whether viewing own tenant page as admin
 * @var string|null    $dashboard_link        Direct URL back to admin dashboard
 */
// Views/Layout/toolbox_navbar.php

$is_superadmin ??= isset($role) && $role === 'superadmin';
$is_impersonating ??= !empty($_SESSION['impersonator_id']);
$is_tenant_page ??= false;
$is_subdomain ??= false;

$show_impersonation_modal = false;

if ($is_impersonating && empty($_SESSION['impersonation_notified'])) {
    $_SESSION['impersonation_notified'] = true;
    $show_impersonation_modal = true;
}

$is_simulating = !empty($_SESSION['simulated_role']);
$csrf_token = $_SESSION['csrf_token'] ?? '';
$username = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Neznámy užívateľ';


if ($is_impersonating && !$is_tenant_page): ?>
<div class="lavdin-toolbox-navbar" id="lavdinToolboxNavbar"><?php
    if (!empty($is_android_app)): ?>
    <style <?= defined('APP_ARMOR') ? APP_ARMOR : null; ?>>
    #lavdinToolboxNavbar {
        bottom: calc(70px + 15px + env(safe-area-inset-bottom)) !important;
        left: auto !important;
        right: 20px !important;
        transform: none !important;
        padding: 0 !important;
        width: 50px !important;
        height: 50px !important;
        border-radius: 50% !important;
        justify-content: center !important;
        min-width: unset !important;
    }

    #lavdinToolboxNavbar a {
        color: #38bdf8;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        text-decoration: none;
        font-size: 1.25rem;
    }
    </style>
    <a href="?stop_impersonating=1&csrf=<?= htmlspecialchars($csrf_token) ?>">
        <i class="fas fa-building"></i>
    </a>
    <?php else: ?>
    <div class="lavdin-toolbox-icon">
        <i class="fas fa-building"></i>
    </div>

    <div class="lavdin-toolbox-text-container">
        <div class="lavdin-toolbox-title">Zosobnenie (Impersonácia)</div>
        <div class="lavdin-toolbox-subtitle">
            Spravujete účet:
            <strong><?= htmlspecialchars($username) ?></strong>
        </div>
    </div>
    <div class="lavdin-toolbox-divider"></div>
    <a href="?stop_impersonating=1&csrf=<?= htmlspecialchars($csrf_token) ?>" data-no-ajax class="lavdin-toolbox-btn">
        <i class="fas fa-times"></i> Ukončiť zosobnenie
    </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($is_simulating): ?>
<div class="lavdin-toolbox-navbar lavdin-toolbox-navbar--sim" id="lavdinToolboxNavbarSim"
    style="bottom: <?= ($is_impersonating || $is_superadmin) ? '150px' : '30px' ?>;">

    <?php if (!empty($is_android_app)): ?>
    <style <?= defined('APP_ARMOR') ? APP_ARMOR : null; ?>>
    #lavdinToolboxNavbarSim {
        bottom: calc(70px + 15px + <?=($is_impersonating && !$is_tenant_page) ? '60px' : '0px'?> + env(safe-area-inset-bottom)) !important;
        left: auto !important;
        right: 20px !important;
        transform: none !important;
        padding: 0 !important;
        width: 50px !important;
        height: 50px !important;
        border-radius: 50% !important;
        justify-content: center !important;
        min-width: unset !important;
    }

    #lavdinToolboxNavbarSim a {
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        text-decoration: none;
        font-size: 1.25rem;
    }
    </style>
    <a href="?stop_simulating=1&csrf=<?= htmlspecialchars($csrf_token) ?>">
        <i class="fas fa-theater-masks"></i>
    </a>
    <?php else: ?>
    <div class="lavdin-toolbox-icon">
        <i class="fas fa-theater-masks"></i>
    </div>
    <div class="lavdin-toolbox-text-container">
        <div class="lavdin-toolbox-title">Simulácia Roly</div>
        <div class="lavdin-toolbox-subtitle">
            Aktuálna rola:
            <strong><?= htmlspecialchars($_SESSION['simulated_role']) ?></strong>
        </div>
    </div>
    <div class="lavdin-toolbox-divider"></div>
    <a href="?stop_simulating=1&csrf=<?= htmlspecialchars($csrf_token) ?>" data-no-ajax class="lavdin-toolbox-btn">
        <i class="fas fa-times"></i> Ukončiť simuláciu
    </a>
    <?php endif; ?>
</div>
<!-- Toolbox scripts loaded via assets/js/modules/core/layout_init.js -->
<?php endif; ?>