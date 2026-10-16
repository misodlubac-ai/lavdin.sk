<?php





/**
 * View: Layout/sidebars/user
 * Customer Client Portal Navigation Sidebar
 *
 * Architectural Role:
 * Customer navigation sidebar linking to Overview, Reservations, Loyalty Points, Purchased Products, and Favorites.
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
 * @var bool           $is_client             Whether user is a registered client
 * @var string         $current_page          Context variable
 */

if (!defined('IN_LAVDIN')) {
    exit;
}
?>

<span class="sidebar-nav-section-label">Osobný Dashboard</span>
<a class="nav-link <?= ($current_page == 'index' && (($view ?? 'overview') === 'overview')) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/user/" data-view="overview">
    <i class="fas fa-th-large"></i> <span>Prehľad</span>
</a>
<a class="nav-link <?= ($current_page == 'index' && (($view ?? '') === 'reservations')) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/user/?view=reservations" data-view="reservations">
    <i class="fas fa-calendar-check"></i> <span>Rezervácie</span>
</a>
<a class="nav-link text-muted" href="#" style="opacity: 0.6; cursor: not-allowed;"
    title="Táto funkcia sa momentálne pripravuje (Work in Progress)." data-no-ajax="true" data-bs-toggle="modal"
    data-bs-target="#wipModal">
    <i class="fas fa-box-open"></i> <span>Objednávky</span> <span class="badge bg-warning text-dark ms-auto"
        style="font-size: 0.6rem;">WIP</span>
</a>
<a class="nav-link text-muted" href="#" style="opacity: 0.6; cursor: not-allowed;"
    title="Táto funkcia sa momentálne pripravuje (Work in Progress)." data-no-ajax="true" data-bs-toggle="modal"
    data-bs-target="#wipModal">
    <i class="fas fa-graduation-cap"></i> <span>Moje Kurzy</span> <span class="badge bg-warning text-dark ms-auto"
        style="font-size: 0.6rem;">WIP</span>
</a>
<a class="nav-link <?= ($current_page == 'index' && (($view ?? '') === 'settings')) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/user/?view=settings" data-view="settings">
    <i class="fas fa-user-cog"></i> <span>Nastavenia profilu</span>
</a>
<a class="nav-link <?= ($current_page == 'index' && (($view ?? '') === 'loyalty')) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/user/?view=loyalty" data-view="loyalty">
    <i class="fas fa-hand-holding-heart"></i> <span>Vernostné body</span>
</a>
<a class="nav-link <?= ($current_page == 'index' && (($view ?? '') === 'gamification')) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/user/?view=gamification" data-view="gamification">
    <i class="fas fa-trophy"></i> <span>Moje Úspechy</span>
</a>
<a class="nav-link theme-toggle-container" style="cursor: pointer;">
    <i class="fas fa-moon theme-icon text-theme-main"></i> <span>Zmeniť tému</span>
</a>
<span class="sidebar-nav-section-label">Objavovanie</span>
<a class="nav-link <?= ($current_page == 'katalog') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/katalog">
    <i class="fas fa-search"></i> <span>Katalóg firiem</span>
</a>
<a class="nav-link <?= ($current_page == 'favorites') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/user/favorites">
    <i class="fas fa-heart"></i> <span>Obľúbené</span>
</a>

<span class="sidebar-nav-section-label">Komunikácia</span>
<a class="nav-link <?= (!empty($is_forum_page)) ? 'active' : ''; ?>" href="https://forum.<?= APP_DOMAIN ?>">
    <i class="fas fa-comments"></i> <span>Fórum</span>
</a>
<a class="nav-link <?= ($current_page == 'chat') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/chat">
    <i class="fas fa-comment-dots"></i> <span>Správy</span>
    <span class="unread-count-badge badge bg-danger ms-auto me-2" style="display:none; font-size:0.75rem;">0</span>
</a>