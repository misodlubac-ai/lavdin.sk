<?php





/**
 * View: Layout/sidebars/employee
 * Employee Staff Portal Sidebar
 *
 * Architectural Role:
 * Staff navigation sidebar providing links to personal Schedule, Calendar, Clients, Reservations, and Profile.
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
 * @var bool           $is_employee           Whether user is an employee
 * @var string         $current_uri           Context variable
 * @var string         $current_page          Context variable
 */

if (!defined('IN_LAVDIN')) {
    exit;
}

?>

<span class="sidebar-nav-section-label">Môj Deň</span>
<a class="nav-link <?= ($current_page == 'index' && strpos($current_uri, '/employee/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/employee/">
    <i class="fas fa-calendar-day"></i> <span>Prehľad dňa</span>
</a>
<?php if ($is_android_app ?? false): ?>
    <a class="nav-link theme-toggle-container">
        <i class="fas fa-moon theme-icon text-theme-main"></i> <span>Zmeniť tému</span>
    </a>
<?php endif; ?>
<a class="nav-link <?= ($current_page == 'calendar' && strpos($current_uri, '/employee/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/employee/calendar">
    <i class="far fa-calendar-days"></i> <span>Kalendár</span>
</a>
<a class="nav-link <?= ($current_page == 'reservations' && strpos($current_uri, '/employee/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/employee/reservations">
    <i class="fas fa-clock-rotate-left"></i> <span>História prác</span>
</a>
<a class="nav-link <?= ($current_page == 'clients' && strpos($current_uri, '/employee/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/employee/clients">
    <i class="fas fa-users"></i> <span>Moji klienti</span>
</a>
<a class="nav-link <?= ($current_page == 'book-manual' && strpos($current_uri, '/employee/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/employee/book_manual">
    <i class="fas fa-plus-circle"></i> <span>Manuálna rezervácia</span>
</a>

<span class="sidebar-nav-section-label">Môj Profil</span>
<a class="nav-link <?= ($current_page == 'profile' && strpos($current_uri, '/employee/') !== false) ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/employee/profile">
    <i class="fas fa-user-gear"></i> <span>Nastavenia účtu</span>
</a>

<span class="sidebar-nav-section-label">Objavovanie</span>
<a class="nav-link <?= ($current_page == 'katalog') ? 'active' : ''; ?>" href="<?= PANEL_URL; ?>/katalog">
    <i class="fas fa-search"></i> <span>Katalóg firiem</span>
</a>

<span class="sidebar-nav-section-label">Komunita</span>
<a class="nav-link <?= (!empty($is_forum_page)) ? 'active' : ''; ?>" href="https://forum.<?= APP_DOMAIN ?>">
    <i class="fas fa-comments"></i> <span>Fórum</span>
</a>
<a class="nav-link <?= ($current_page == 'chat') ? 'active' : ''; ?>"
    href="<?= PANEL_URL; ?>/chat">
    <i class="fas fa-comment-dots"></i> <span>Chat</span>
    <span class="unread-count-badge badge bg-danger ms-auto me-2"
        style="display:none; font-size:0.75rem;">0</span>
</a>