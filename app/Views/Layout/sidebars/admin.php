<?php





/**
 * View: Layout/sidebars/admin
 * Tenant Administrator Navigation Sidebar
 *
 * Architectural Role:
 * Admin navigation sidebar listing Dashboard, Calendar, Reservations, Clients, Services, Billing, and Settings.
 *
 * Layout Mode:
 * Sidebar partial component.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Sidebar: app/Views/Layout/sidebars/sidebar_navigation.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_admin              Whether user is tenant administrator
 * @var string|null    $company_plan          Tenant subscription plan tier
 * @var string         $current_page          Context variable
 * @var string         $current_uri           Context variable
 */

if (!defined('IN_LAVDIN')) {
    exit;
}

$company_plan ??= 'free';
$plan_names = ['free' => 'Free', 'starter' => 'Starter', 'pro' => 'Pro', 'ultimate' => 'Ultimate'];
$plan_colors = ['free' => 'secondary', 'starter' => 'info', 'pro' => 'primary', 'ultimate' => 'warning'];

$company_id_sidebar = (int) ($company_id ?? ($_SESSION['company_id'] ?? 0));
$has_booking = function_exists('company_has_module') ? company_has_module($company_id_sidebar, 'booking') : true;
$has_website = function_exists('company_has_module') ? company_has_module($company_id_sidebar, 'website') : true;
$has_catalog = function_exists('company_has_module') ? company_has_module($company_id_sidebar, 'catalog_listing') : true;
$company_modules = function_exists('company_get_modules') ? company_get_modules($company_id_sidebar) : [];
$has_ecommerce = !empty($company_modules['ecommerce']);
$has_pos = !empty($company_modules['pos']);
$has_courses = !empty($company_modules['courses']);
$has_marketing_mod = !empty($company_modules['marketing']);
?>
<style <?= defined('APP_ARMOR') ? APP_ARMOR : null; ?>>
.dashboard-sidebar .nav-link,
.settings-offcanvas .nav-link {
    display: flex;
    align-items: center;
    white-space: nowrap;
    overflow: hidden;
}

.dashboard-sidebar .nav-link>span:not(.badge),
.settings-offcanvas .nav-link>span:not(.badge) {
    text-overflow: ellipsis;
    overflow: hidden;
    white-space: nowrap;
    flex-grow: 1;
}

.dashboard-sidebar .nav-link .badge,
.settings-offcanvas .nav-link .badge {
    flex-shrink: 0;
}

.badge-tier-lock {
    font-size: 0.6rem;
    padding: 3px 6px;
    border-radius: 4px;
    letter-spacing: 0.5px;
    font-weight: 600;
}

.locked-feature {
    opacity: 0.75;
    cursor: not-allowed;
}
</style>
<div class="px-3 mb-3 mt-2 sidebar-plan-wrapper">
    <a href="<?= PANEL_URL; ?>/admin/settings?view=subscription" class="d-flex align-items-center justify-content-between p-2 
    rounded bg-<?= $plan_colors[$company_plan] ?? 'secondary' ?> bg-opacity-10 border 
   border-<?= $plan_colors[$company_plan] ?? 'secondary' ?> border-opacity-25 text-decoration-none sidebar-plan-box">
        <div class="d-flex align-items-center gap-2 sidebar-plan-title">
            <i class="fas fa-crown text-<?= $plan_colors[$company_plan] ?? 'secondary' ?>"></i>
            <span class="fw-bold text-dark small">Môj Plán</span>
        </div>
        <span
            class="badge bg-<?= $plan_colors[$company_plan] ?? 'secondary' ?> text-uppercase shadow-sm sidebar-plan-badge"
            style="font-size: 0.65rem;"><?= $plan_names[$company_plan] ?? 'Free' ?></span>
    </a>
</div>

<a class="nav-link <?= ($current_page == 'index' && strpos($current_uri, '/admin/') !== false && strpos($current_uri, '/superadmin/') === false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/admin/">
    <i class="fas fa-chart-pie text-primary"></i> <span>Prehľad</span>
</a>
<a class="nav-link <?= ($current_page == 'analytics') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/admin/analytics">
    <i class="fas fa-chart-line text-primary"></i> <span>Analytika</span>
</a>
<?php if ($is_android_app ?? false): ?>
<a class="nav-link theme-toggle-container" href="javascript:void(0)" style="cursor: pointer;">
    <i class="fas fa-moon theme-icon text-theme-main"></i> <span>Zmeniť tému</span>
</a>
<?php endif; ?>

<span class="sidebar-nav-section-label">Manažment</span>
<?php if ($has_booking): ?>
<a class="nav-link <?= ($current_page == 'reservations' && strpos($current_uri, '/admin/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/admin/reservations">
    <i class="fas fa-calendar-check text-primary"></i> <span>Rezervácie</span>
    <span class="res-unread-count-badge badge bg-danger ms-auto"
        style="display:none; font-size:0.75rem; ">0</span>
</a>

<a class="nav-link <?= ($current_page == 'clients' && strpos($current_uri, '/admin/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/admin/clients">
    <i class="fas fa-users text-primary"></i> <span>Klienti</span>
</a>
<a class="nav-link <?= ($current_page == 'book-manual' && strpos($current_uri, '/admin/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/admin/book_manual">
    <i class="fas fa-plus-circle text-primary"></i> <span>Manuálna rezervácia</span>
</a>
<?php endif; ?>

<a class="nav-link <?= ($current_page == 'reviews') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/admin/reviews">
    <i class="fas fa-star text-primary"></i> <span>Hodnotenia</span>
</a>

<span class="sidebar-nav-section-label">Aplikácie a Moduly</span>
<a class="nav-link <?= ($current_page == 'modules' || ($current_view ?? '') === 'modules') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/admin/modules">
    <i class="fas fa-cubes text-primary"></i> <span>Aplikácie a produkty</span>
</a>

<?php if ($has_pos): ?>
<a class="nav-link text-muted" href="#" style="opacity: 0.6; cursor: not-allowed;"
    title="Táto funkcia sa momentálne pripravuje (Work in Progress)." data-no-ajax="true" data-bs-toggle="modal"
    data-bs-target="#wipModal">
    <i class="fas fa-cash-register text-muted"></i>
    <span class="text-muted">Pokladňa (POS)</span> <span class="badge bg-warning text-dark ms-auto"
        style="font-size: 0.6rem;">WIP</span>
</a>
<?php endif; ?>

<?php if ($has_ecommerce): ?>
<a class="nav-link <?= ($current_page == 'gift-cards') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/admin/gift_cards">
    <i class="fas fa-gift text-primary"></i>
    <span>Darčekové poukážky</span>
</a>
<a class="nav-link <?= ($current_page == 'packages') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/admin/packages">
    <i class="fas fa-box-open text-primary"></i>
    <span>Balíčky služieb</span>
</a>

<?php $has_products = has_permission((int)$user_id, 'manage_products'); // We can keep this permission check or change to a generic one?>
<a class="nav-link text-muted" href="#" style="opacity: 0.6; cursor: not-allowed;"
    title="Táto funkcia sa momentálne pripravuje (Work in Progress)." data-no-ajax="true" data-bs-toggle="modal"
    data-bs-target="#wipModal">
    <i class="fas fa-box-open text-muted"></i>
    <span class="text-muted">Moja ponuka</span> <span class="badge bg-warning text-dark ms-auto"
        style="font-size: 0.6rem;">WIP</span>
</a>
<?php endif; ?>

<?php if ($has_courses): ?>
<?php $has_courses_perm = has_permission((int)$user_id, 'manage_courses'); ?>
<a class="nav-link text-muted" href="#" style="opacity: 0.6; cursor: not-allowed;"
    title="Táto funkcia sa momentálne pripravuje (Work in Progress)." data-no-ajax="true" data-bs-toggle="modal"
    data-bs-target="#wipModal">
    <i class="fas fa-graduation-cap text-muted"></i>
    <span class="text-muted">Kurzy & Vzdelávanie</span> <span class="badge bg-warning text-dark ms-auto"
        style="font-size: 0.6rem;">WIP</span>
</a>
<?php endif; ?>

<span class="sidebar-nav-section-label">Rast a Marketing</span>
<?php if ($has_marketing_mod): ?>
<?php $has_marketing = has_permission((int)$user_id, 'view_marketing'); ?>
<a class="nav-link <?= ($current_page == 'marketing') ? 'active' : ''; ?> <?= !$has_marketing ? 'locked-feature' : ''; ?>"
    <?= $has_marketing ? 'href="' . PANEL_URL . '/admin/marketing"' : 'href="#" data-bs-toggle="modal" data-bs-target="#upgradeModal"'; ?>>
    <i class="<?= $has_marketing ? 'fas fa-bullhorn text-primary' : 'fas fa-lock text-muted' ?>"></i>
    <span class="<?= !$has_marketing ? 'text-muted' : '' ?>">Marketing</span>
</a>
<?php endif; ?>

<a class="nav-link <?= ($current_page == 'loyalty-history') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/admin/loyalty-history">
    <i class="fas fa-hand-holding-heart text-primary"></i>
    <span>Vernostný program (História)</span>
</a>

<a class="nav-link <?= ($current_page == 'fast-setup') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/admin/fast_setup">
    <i class="fas fa-bolt text-primary"></i> <span>Rýchle nastavenie</span>
    <span
        class="badge bg-warning ms-auto align-self-center d-inline-flex align-items-center justify-content-center text-dark"
        style="width: 24px; height: 24px;  padding: 0;">
        <i class="fas fa-magic" style="font-size: 11px; margin: 0; line-height: 1; width: auto; height: auto;"></i>
    </span>
</a>

<span class="sidebar-nav-section-label">Nastavenia</span>
<?php
$web_views = ['page-hero', 'page-about', 'page-services', 'page-media', 'page-gallery', 'page-servicedetail', 'page-custom-sections'];
$operation_views = ['prevadzka', 'categories', 'services', 'hours', 'holidays', 'showcase', 'team', 'events', 'authenticity', 'locations'];
$current_view = $_GET['view'] ?? 'general';
$is_web_settings = ($current_page == 'settings' && in_array($current_view, $web_views));
$is_operation_settings = ($current_page == 'settings' && in_array($current_view, $operation_views));
$is_system_settings = ($current_page == 'settings' && !in_array($current_view, $web_views) && !in_array($current_view, $operation_views));
?>

<!-- Moja Prevádzka Accordion -->
<div class="sidebar-accordion <?= ($is_operation_settings) ? 'active' : ''; ?>" id="operationAccordion">
    <div class="sidebar-accordion-trigger" data-accordion-toggle="operationAccordion">
        <i class="fas fa-store text-primary"></i>
        <span>Moja Prevádzka</span>
        <i class="fas fa-chevron-down ms-auto accordion-icon"></i>
    </div>
    <div class="sidebar-accordion-content">
        <a class="nav-link <?= ($current_view === 'prevadzka') ? 'active' : ''; ?>" data-bs-target="#v-pills-prevadzka"
            href="<?= PANEL_URL; ?>/admin/settings?view=prevadzka#v-pills-prevadzka">
            <i class="fas fa-table-cells-large"></i> <span>Prehľad</span>
        </a>

        <a class="nav-link <?= ($current_view === 'services') ? 'active' : ''; ?>"
            data-bs-target="#v-pills-services"
            href="<?= PANEL_URL; ?>/admin/settings?view=services#v-pills-services">
            <i class="fas fa-concierge-bell"></i> <span>Služby</span>
        </a>

        <a class="nav-link <?= ($current_view === 'categories') ? 'active' : ''; ?>"
            data-bs-target="#v-pills-categories"
            href="<?= PANEL_URL; ?>/admin/settings?view=categories#v-pills-categories">
            <i class="fas fa-tags"></i> <span>Kategórie služieb</span>
        </a>
        <a class="nav-link <?= ($current_view === 'hours') ? 'active' : ''; ?>" data-bs-target="#v-pills-hours"
            href="<?= PANEL_URL; ?>/admin/settings?view=hours#v-pills-hours">
            <i class="fas fa-clock"></i> <span>Otváracie hodiny</span>
        </a>
        <?php $has_employees = has_permission((int)$user_id, 'manage_employees'); ?>
        <a class="nav-link <?= ($current_view === 'team') ? 'active' : ''; ?> <?= !$has_employees ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-team" href="<?= PANEL_URL; ?>/admin/settings?view=team#v-pills-team">
            <i class="<?= $has_employees ? 'fas fa-users' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_employees ? 'text-muted' : '' ?>">Zamestnanci</span>

        </a>
        <?php $has_settings = has_permission((int)$user_id, 'manage_settings'); ?>
        <a class="nav-link <?= ($current_view === 'holidays') ? 'active' : ''; ?><?= !$has_settings ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-holidays" href="<?= PANEL_URL; ?>/admin/settings?view=holidays#v-pills-holidays">
            <i class="<?= $has_settings ? 'fas fa-plane-departure' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_settings ? 'text-muted' : '' ?>">
                Voľno & Dovolenky
            </span>

        </a>

        <?php $has_branding = has_permission((int)$user_id, 'custom_branding'); ?>
        <a class="nav-link <?= ($current_view === 'showcase') ? 'active' : ''; ?> <?= !$has_branding ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-showcase" href="<?= PANEL_URL; ?>/admin/settings?view=showcase#v-pills-showcase">
            <i class="<?= $has_branding ? 'fas fa-images' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_branding ? 'text-muted' : '' ?>">Showcase služieb</span>

        </a>

        <a class="nav-link <?= ($current_view === 'events') ? 'active' : ''; ?> <?= !$has_settings ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-events" href="<?= PANEL_URL; ?>/admin/settings?view=events#v-pills-events">
            <i class="<?= $has_settings ? 'fas fa-calendar-days' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_settings ? 'text-muted' : '' ?>">Udalosti firiem</span>
        </a>

        <a class="nav-link <?= ($current_view === 'locations') ? 'active' : ''; ?>" data-bs-target="#v-pills-locations"
            href="<?= PANEL_URL; ?>/admin/settings?view=locations#v-pills-locations">
            <i class="fas fa-map-location-dot"></i> <span>Pobočky & Lokality</span>
        </a>
        <a class="nav-link <?= ($current_view === 'authenticity') ? 'active' : ''; ?> <?= !$has_settings ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-authenticity"
            href="<?= PANEL_URL; ?>/admin/settings?view=authenticity#v-pills-authenticity">
            <i class="<?= $has_settings ? 'fas fa-certificate' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_settings ? 'text-muted' : '' ?>">Overenie pravosti</span>
        </a>
    </div>
</div>

<?php if ($has_website): ?>
<!-- Vzhľad Stránky Accordion -->
<?php $has_branding = has_permission((int)$user_id, 'custom_branding'); ?>
<div class="sidebar-accordion <?= ($is_web_settings) ? 'active' : ''; ?>" id="webAccordion">
    <div class="sidebar-accordion-trigger" data-accordion-toggle="webAccordion">
        <i class="fas fa-desktop text-primary"></i>
        <span>Vzhľad Stránky</span>
        <i class="fas fa-chevron-down ms-auto accordion-icon"></i>
    </div>
    <div class="sidebar-accordion-content">
        <a class="nav-link <?= ($current_view === 'page-media') ? 'active' : ''; ?> <?= !$has_branding ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-page-media"
            href="<?= PANEL_URL; ?>/admin/settings?view=page-media#v-pills-page-media">
            <i class="<?= $has_branding ? 'fas fa-palette' : 'fas fa-lock text-muted' ?>"></i> <span
                class="<?= !$has_branding ? 'text-muted' : '' ?>">Dizajn a farby</span>

        </a>
        <a class="nav-link <?= ($current_view === 'page-hero') ? 'active' : ''; ?>" data-bs-target="#v-pills-page-hero"
            href="<?= PANEL_URL; ?>/admin/settings?view=page-hero#v-pills-page-hero">
            <i class="fas fa-image"></i> <span>Úvodná sekcia</span>
        </a>
        <a class="nav-link <?= ($current_view === 'page-about') ? 'active' : ''; ?>"
            data-bs-target="#v-pills-page-about"
            href="<?= PANEL_URL; ?>/admin/settings?view=page-about#v-pills-page-about">
            <i class="fas fa-address-card"></i> <span>Sekcia o nás</span>
        </a>
        <a class="nav-link <?= ($current_view === 'page-services') ? 'active' : ''; ?>"
            data-bs-target="#v-pills-page-services"
            href="<?= PANEL_URL; ?>/admin/settings?view=page-services#v-pills-page-services">
            <i class="fas fa-list-ul"></i> <span>Služby & Kontakt</span>
        </a>
        <a class="nav-link <?= ($current_view === 'page-gallery') ? 'active' : ''; ?> <?= !$has_branding ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-page-gallery"
            href="<?= PANEL_URL; ?>/admin/settings?view=page-gallery#v-pills-page-gallery">
            <i class="<?= $has_branding ? 'fas fa-photo-film' : 'fas fa-lock text-muted' ?>"></i> <span
                class="<?= !$has_branding ? 'text-muted' : '' ?>">Galéria prác</span>

        </a>
        <a class="nav-link <?= ($current_view === 'page-servicedetail') ? 'active' : ''; ?> <?= !$has_branding ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-page-servicedetail"
            href="<?= PANEL_URL; ?>/admin/settings?view=page-servicedetail#v-pills-page-servicedetail">
            <i class="<?= $has_branding ? 'fas fa-wand-magic-sparkles' : 'fas fa-lock text-muted' ?>"></i> <span
                class="<?= !$has_branding ? 'text-muted' : '' ?>">Téma Detailu</span>
        </a>
        <a class="nav-link <?= ($current_view === 'page-custom-sections') ? 'active' : ''; ?> <?= !$has_branding ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-page-custom-sections"
            href="<?= PANEL_URL; ?>/admin/settings?view=page-custom-sections#v-pills-page-custom-sections">
            <i class="<?= $has_branding ? 'fas fa-layer-group' : 'fas fa-lock text-muted' ?>"></i> <span
                class="<?= !$has_branding ? 'text-muted' : '' ?>">Vlastné sekcie</span>
        </a>
    </div>
</div>
<?php endif; ?>

<!-- Systémové Nastavenia Accordion -->
<div class="sidebar-accordion <?= ($is_system_settings) ? 'active' : ''; ?>" id="systemAccordion">
    <div class="sidebar-accordion-trigger" data-accordion-toggle="systemAccordion">
        <i class="fas fa-screwdriver-wrench text-primary"></i>
        <span>Systém & Platby</span>
        <i class="fas fa-chevron-down ms-auto accordion-icon"></i>
    </div>
    <div class="sidebar-accordion-content">
        <a class="nav-link <?= ($current_view === 'general') ? 'active' : ''; ?>" data-bs-target="#v-pills-general"
            href="<?= PANEL_URL; ?>/admin/settings?view=general#v-pills-general">
            <i class="fas fa-sliders"></i> <span>Všeobecné</span>
        </a>
        <?php if ($has_booking): ?>
        <a class="nav-link <?= ($current_view === 'booking') ? 'active' : ''; ?>" data-bs-target="#v-pills-booking"
            href="<?= PANEL_URL; ?>/admin/settings?view=booking#v-pills-booking">
            <i class="far fa-calendar-check"></i> <span>Pravidlá rezervácií</span>
        </a>
        <?php endif; ?>
        <?php $has_settings = has_permission((int)$user_id, 'manage_settings'); ?>
        <a class="nav-link <?= ($current_view === 'notif') ? 'active' : ''; ?> <?= !$has_settings ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-notif" href="<?= PANEL_URL; ?>/admin/settings?view=notif#v-pills-notif">
            <i class="<?= $has_settings ? 'far fa-bell' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_settings ? 'text-muted' : '' ?>">E-maily & Upozornenia</span>

        </a>
        <?php $has_billing = has_permission((int)$user_id, 'manage_billing'); ?>
        <a class="nav-link <?= ($current_view === 'subscription') ? 'active' : ''; ?>"
            data-bs-target="#v-pills-subscription"
            href="<?= PANEL_URL; ?>/admin/settings?view=subscription#v-pills-subscription">
            <i class="fas fa-crown"></i> <span>Predplatné Lavdin</span>
        </a>
        <a class="nav-link <?= ($current_view === 'loyalty') ? 'active' : ''; ?>" data-bs-target="#v-pills-loyalty"
            href="<?= PANEL_URL; ?>/admin/settings?view=loyalty#v-pills-loyalty">
            <i class="fas fa-hand-holding-heart"></i> <span>Vernostný program</span>
        </a>
        <a class="nav-link <?= ($current_view === 'billing') ? 'active' : ''; ?> <?= !$has_billing ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-billing" href="<?= PANEL_URL; ?>/admin/settings?view=billing#v-pills-billing">
            <i class="<?= $has_billing ? 'fas fa-credit-card' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_billing ? 'text-muted' : '' ?>">Platby & Faktúry</span>

        </a>
        <a class="nav-link <?= ($current_view === 'sms') ? 'active' : ''; ?> <?= !$has_settings ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-sms" href="<?= PANEL_URL; ?>/admin/settings?view=sms#v-pills-sms">
            <i class="<?= $has_settings ? 'fas fa-comment-dots' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_settings ? 'text-muted' : '' ?>">SMS Notifikácie</span>

        </a>
        <?php if ($has_booking): ?>
        <a class="nav-link <?= ($current_view === 'embed') ? 'active' : ''; ?> <?= !$has_settings ? 'locked-feature' : ''; ?>"
            data-bs-target="#v-pills-embed" href="<?= PANEL_URL; ?>/admin/settings?view=embed#v-pills-embed">
            <i class="<?= $has_settings ? 'fas fa-code' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_settings ? 'text-muted' : '' ?>">Web Widget</span>

        </a>
        <?php endif; ?>
        <a class="nav-link <?= ($current_view === 'personal') ? 'active' : ''; ?>" data-bs-target="#v-pills-personal"
            href="<?= PANEL_URL; ?>/admin/settings?view=personal#v-pills-personal">
            <i class="fas fa-user-shield"></i> <span>Môj profil</span>
        </a>
        <?php $has_settings = has_permission((int)$user_id, 'manage_settings'); ?>
        <a class="nav-link <?= ($current_page === 'roles') ? 'active' : ''; ?> <?= !$has_settings ? 'locked-feature' : ''; ?>"
            <?= $has_settings ? 'data-bs-target="#v-pills-roles" href="' . PANEL_URL . '/admin/roles"' : 'href="#" data-bs-toggle="modal" data-bs-target="#upgradeModal"'; ?>>
            <i class="<?= $has_settings ? 'fas fa-user-lock' : 'fas fa-lock text-muted' ?>"></i>
            <span class="<?= !$has_settings ? 'text-muted' : '' ?>">Správa Rolí a Prístupov</span>

        </a>
        <?php
        $has_modules = has_permission((int)$user_id, 'module_toggling');
$is_trial_sidebar = (($company_subscription_status ?? '') === 'trial');
?>
        <a class="nav-link <?= ($current_view === 'modules' || $current_page === 'modules') ? 'active' : ''; ?> <?= !$has_modules ? 'locked-feature' : ''; ?>"
            href="<?= PANEL_URL; ?>/admin/modules">
            <i class="<?= $has_modules ? 'fas fa-toggle-on' : 'fas fa-lock text-muted' ?>"></i>
            <span
                class="<?= !$has_modules ? 'text-muted' : '' ?>"><?= $is_trial_sidebar ? 'Výber modulov (Trial)' : 'Aplikácie a produkty' ?></span>

        </a>
    </div>
</div>

<span class="sidebar-nav-section-label">Objavovanie</span>
<a class="nav-link <?= ($current_page == 'katalog') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/katalog">
    <i class="fas fa-search text-primary"></i> <span>Katalóg firiem</span>
</a>

<span class="sidebar-nav-section-label">Komunita</span>
<div class="sidebar-accordion <?= ($current_page == 'chat' || strpos($current_uri, 'forum') !== false) ? 'active' : ''; ?>"
    id="komunitaAccordion">
    <div class="sidebar-accordion-trigger" data-accordion-toggle="komunitaAccordion">
        <i class="fas fa-users text-primary"></i>
        <span>Komunikácia</span>
        <i class="fas fa-chevron-down ms-auto accordion-icon"></i>
    </div>
    <div class="sidebar-accordion-content">
        <a class="nav-link <?= (!empty($is_forum_page) || strpos($current_uri, 'forum') !== false) ? 'active' : ''; ?>" href="https://forum.<?= APP_DOMAIN ?>">
            <i class="fas fa-comments"></i> <span>Fórum</span>
        </a>
        <a class="nav-link <?= ($current_page == 'chat') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/chat">
            <i class="fas fa-comment-dots"></i> <span>Správy</span>
            <span class="unread-count-badge badge bg-danger ms-auto me-2"
                style="display:none; font-size:0.75rem;">0</span>
        </a>
    </div>
</div>