<?php



/**
 * View: Layout/sidebars/unlogged
 * Guest Visitor Marketplace Navigation Sidebar
 *
 * Architectural Role:
 * Guest navigation sidebar displaying public marketplace discovery links, category directory, and registration CTA.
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
 * @var bool           $is_logged_in          False for guest visitors
 */
if (!defined('IN_LAVDIN')) {
    exit;
}
?>

<span class="sidebar-nav-section-label">Lavdin</span>
<a class="nav-link <?= ($current_page == 'index' || $current_page == '') ? 'active' : ''; ?>" href="/">
    <i class="fas fa-home"></i> <span>Domov</span>
</a>
<a class="nav-link <?= ($current_page == 'katalog') ? 'active' : ''; ?>" href="/katalog">
    <i class="fas fa-search"></i> <span>Katalóg firiem</span>
</a>

<span class="sidebar-nav-section-label">Komunikácia</span>
<a class="nav-link <?= (!empty($is_forum_page)) ? 'active' : ''; ?>" href="https://forum.<?= APP_DOMAIN ?? 'lavdin.sk' ?>">
    <i class="fas fa-comments"></i> <span>Fórum</span>
</a>
