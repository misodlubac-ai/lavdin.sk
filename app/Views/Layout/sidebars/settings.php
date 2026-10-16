<?php



/**
 * View: Layout/sidebars/settings
 * Admin Settings Modules Sub-Sidebar
 *
 * Architectural Role:
 * Settings navigation sidebar organizing the 28 admin settings modules into General, Booking, Appearance, and Integration tabs.
 *
 * Layout Mode:
 * Sidebar partial included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $active_group          Currently active settings group
 * @var string|null    $active_view           Currently selected settings module key
 */
// core/helpers/settings_sidebar.php
// Sub-navigation for Settings pages
?>
<div class="settings-sidebar glass-card h-100 p-3">
    <div class="settings-nav-group mb-4">
        <div class="text-muted small text-uppercase fw-bold px-3 mb-2 fs-0-7 ls-0-05">Všeobecné</div>
        <nav class="nav flex-column">
            <a class="nav-link py-2 px-3 d-flex align-items-center gap-2 
            <?= (($current_page ?? '') == 'profile') ? 'active bg-primary shadow-sm' : 'text-dark' ?>"
                href="profile">
                <i class="fas fa-building fa-fw"></i> Profil spoločnosti
            </a>
            <a class="nav-link py-2 px-3 d-flex align-items-center gap-2 
            <?= (($current_page ?? '') == 'hours') ? 'active bg-primary shadow-sm' : 'text-dark' ?>"
                href="hours">
                <i class="fas fa-clock fa-fw"></i> Otváracie hodiny
            </a>
            <a class="nav-link py-2 px-3 d-flex align-items-center gap-2 <?= (($current_page ?? '') == 'holidays') ? 'active bg-primary shadow-sm' : 'text-dark' ?>"
                href="holidays">
                <i class="fas fa-calendar-times fa-fw"></i> Dovolenky & Voľno
            </a>
        </nav>
    </div>

    <div class="settings-nav-group mb-4">
        <div class="text-muted small text-uppercase fw-bold px-3 mb-2 fs-0-7 ls-0-05">Služby & Tím</div>
        <nav class="nav flex-column">
            <a class="nav-link py-2 px-3 d-flex align-items-center gap-2 <?= (($current_page ?? '') == 'services') ? 'active bg-primary shadow-sm' : 'text-dark ' ?>"
                href="services">
                <i class="fas fa-concierge-bell fa-fw"></i> Správa služieb
            </a>
            <a class="nav-link py-2 px-3 d-flex align-items-center gap-2 <?= (($current_page ?? '') == 'categories') ? 'active bg-primary shadow-sm' : 'text-dark ' ?>"
                href="categories">
                <i class="fas fa-tags fa-fw"></i> Kategórie služieb
            </a>
            <a class="nav-link py-2 px-3 d-flex align-items-center gap-2 <?= (($current_page ?? '') == 'employees') ? 'active bg-primary shadow-sm' : 'text-dark ' ?>"
                href="employees">
                <i class="fas fa-users-cog fa-fw"></i> Zamestnanci
            </a>
        </nav>
    </div>

    <div class="settings-nav-group mb-4">
        <div class="text-muted small text-uppercase fw-bold px-3 mb-2 fs-0-7 ls-0-05">Pokročilé</div>
        <nav class="nav flex-column">
            <a class="nav-link py-2 px-3 d-flex align-items-center gap-2 <?= (($current_page ?? '') == 'billing') ? 'active bg-primary shadow-sm' : 'text-dark ' ?>"
                href="/billing">
                <i class="fas fa-credit-card fa-fw"></i> Predplatné & Platby
            </a>
        </nav>
    </div>

    <div class="mt-auto px-1">
        <a href="settings"
            class="btn btn-outline-secondary btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
            <i class="fas fa-arrow-left"></i> Späť na prehľad
        </a>
    </div>
</div>