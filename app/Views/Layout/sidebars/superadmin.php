<?php





/**
 * View: Layout/sidebars/superadmin
 * Superadmin Platform Navigation Sidebar
 *
 * Architectural Role:
 * Platform administration sidebar providing links to Analytics, Businesses, Users, Campaigns, Logs, and System Settings.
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
 * @var bool           $is_superadmin         Whether authenticated user has superadmin rights
 * @var string         $current_page          Context variable
 * @var string         $current_uri           Context variable
 */

if (!defined('IN_LAVDIN')) {
    exit;
}

?>

<span class="sidebar-nav-section-label">Prehľad</span>
<a class="nav-link <?= ($current_page == 'superadmin/index') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/superadmin/">
    <i class="fas fa-chart-pie text-primary"></i> <span>Dashboard</span>
</a>
<?php if ($is_android_app ?? false): ?>
<a class="nav-link theme-toggle-container">
    <i class="fas fa-moon theme-icon text-theme-main"></i> <span>Zmeniť tému</span>
</a>
<?php endif; ?>
<a class="nav-link <?= ($current_page == 'superadmin/analytics') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/analytics">
    <i class="fas fa-chart-line text-primary"></i> <span>Analytika</span>
</a>
<a class="nav-link <?= ($current_page == 'superadmin/activity_logs') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/activity_logs">
    <i class="fas fa-history text-primary"></i> <span>Logy aktivít</span>
</a>

<span class="sidebar-nav-section-label">Manažment</span>
<a class="nav-link <?= ($current_page == 'superadmin/users') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/users">
    <i class="fas fa-users text-primary"></i> <span>Používatelia</span>
</a>
<a class="nav-link <?= ($current_page == 'superadmin/companies') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/companies">
    <i class="fas fa-building text-primary"></i> <span>Firmy</span>
</a>
<a class="nav-link <?= ($current_page == 'superadmin/categories') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/categories">
    <i class="fas fa-tags text-primary"></i> <span>Kategórie</span>
</a>
<a class="nav-link <?= ($current_page == 'superadmin/roles') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/roles">
    <i class="fas fa-user-lock text-primary"></i> <span>Role a práva</span>
</a>

<span class="sidebar-nav-section-label">Nástroje & Marketing</span>
<a class="nav-link <?= ($current_page == 'superadmin/campaigns') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/campaigns">
    <i class="fas fa-bullhorn text-primary"></i> <span>Kampane</span>
</a>
<a class="nav-link <?= ($current_page == 'superadmin/google_ads') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/google_ads">
    <i class="fab fa-google text-primary"></i> <span>Google Ads</span>
</a>

<span class="sidebar-nav-section-label">Podpora</span>
<a class="nav-link <?= ($current_page == 'superadmin/support-inbox') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/support_inbox">
    <i class="fas fa-inbox text-primary"></i> <span>Support Inbox</span>
</a>

<span class="sidebar-nav-section-label">Systém</span>
<a class="nav-link <?= ($current_page == 'superadmin/settings') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/settings">
    <i class="fas fa-cogs text-primary"></i> <span>Nastavenia</span>
</a>
<a class="nav-link <?= ($current_page == 'superadmin/debug') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/superadmin/debug">
    <i class="fas fa-bug text-primary"></i> <span>Debug</span>
</a>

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
        <a class="nav-link" href="https://forum.<?= APP_DOMAIN ?>">
            <i class="fas fa-comments"></i> <span>Fórum</span>
        </a>
        <a class="nav-link <?= ($current_page == 'chat') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/chat">
            <i class="fas fa-comment-dots"></i> <span>Správy</span>
            <span class="unread-count-badge badge bg-danger ms-auto me-2"
                style="display:none; font-size:0.75rem;">0</span>
        </a>
    </div>
</div>