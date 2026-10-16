<?php



/**
 * View: Layout/sidebars/unlogged_tenant
 * Guest Visitor Tenant Subdomain Navigation Sidebar
 *
 * Architectural Role:
 * Guest navigation sidebar displayed when browsing a salon's branded subdomain storefront.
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
 * @var array|null     $company               Tenant salon branding and profile
 */
if (!defined('IN_LAVDIN')) {
    exit;
}
require_once __DIR__ . '/../navbar/nav_links.php';
?>

<span class="sidebar-nav-section-label">Navigácia</span>

<?php foreach ($lv_nav_links as $link): ?>
<a class="nav-link" href="<?= htmlspecialchars($link['url']) ?>" data-sidebar-toggle="sidebar">
    <i class="<?= htmlspecialchars($link['icon']) ?>"></i> <span><?= htmlspecialchars($link['label']) ?></span>
</a>
<?php endforeach; ?>

<span class="sidebar-nav-section-label">Lavdin</span>
<a class="nav-link" href="/">
    <i class="fas fa-arrow-left"></i> <span>Späť na Lavdin</span>
</a>
