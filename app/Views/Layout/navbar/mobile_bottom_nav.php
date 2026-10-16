<?php





/**
 * View: Layout/navbar/mobile_bottom_nav
 * Mobile Bottom Navigation Bar
 *
 * Architectural Role:
 * Fixed bottom navigation bar for mobile devices providing quick tap access to Home, Explore, Bookings, Messages, and Account.
 *
 * Layout Mode:
 * Navbar partial component.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_logged_in          User authentication status
 * @var string|null    $role                  User role string
 * @var string         $dashboard_link        Context variable
 * @var string         $chat_link             Context variable
 * @var string         $host                  Context variable
 */


global $is_android_app, $is_chat_page, $host;

$active_uri = $_SERVER['REQUEST_URI'] ?? '';
$has_sidebar_menu ??= ($has_sidebar ?? false) || ($is_logged_in ?? false);

// Function to check if a link is active based on URI
if (!function_exists('is_active_nav')) {
    /**
     * Summary of is_active_nav
     * @param string|null $path
     * @param string $uri
     * @return bool
     */
    function is_active_nav(?string $path, string $uri): bool
    {
        if (empty($path)) {
            return false;
        }
        if ($path === '/' && ($uri === '/' || $uri === null)) {
            return true;
        }
        if ($path !== '/' && str_starts_with($uri, $path)) {
            return true;
        }
        return false;
    }
}

if (empty($is_android_app)) {
    return;
}
if (!empty($is_chat_page)) {
    return;
}

?>
<div id="lavdinMobileBottomNav"
    class="mobile-bottom-nav d-lg-none d-flex justify-content-around align-items-center shadow-lg">
    <?php if ($is_logged_in): ?>
    <a href="<?= $dashboard_link ?>"
        class="mobile-nav-item <?= is_active_nav($dashboard_link, $active_uri) ? 'active' : '' ?>">
        <i class="fas fa-chart-line mobile-nav-icon"></i>
        <span class="mobile-nav-label">Dashboard</span>
    </a>

    <?php if ($role === 'company_admin' || $role === 'admin' || $role === 'employee'): ?>
        <?php $prefix = ($role === 'employee') ? '/employee' : '/admin'; ?>
        <a href="<?= $host . $prefix; ?>/reservations" class="mobile-nav-item <?= str_contains($active_uri, '/reservations') ? 'active' : '' ?>">
            <i class="fas fa-calendar-check mobile-nav-icon"></i>
            <span class="mobile-nav-label">Rezervácie</span>
        </a>
        
        <?php if ($role === 'company_admin'): ?>
            <?php if (($_SESSION['active_role'] ?? $_SESSION['role']) === 'user'): ?>
            <form method="POST" action="/switch-role" style="margin:0;display:inline">
                <?= \Security::csrfField() ?>
                <input type="hidden" name="mode" value="company">
                <button type="submit" class="mobile-nav-item text-primary" style="border:none;background:none;cursor:pointer">
                    <i class="fas fa-store mobile-nav-icon"></i>
                    <span class="mobile-nav-label">Firma</span>
                </button>
            </form>
            <?php else: ?>
            <form method="POST" action="/switch-role" style="margin:0;display:inline">
                <?= \Security::csrfField() ?>
                <input type="hidden" name="mode" value="user">
                <button type="submit" class="mobile-nav-item text-primary" style="border:none;background:none;cursor:pointer">
                    <i class="fas fa-user mobile-nav-icon"></i>
                    <span class="mobile-nav-label">Zákazník</span>
                </button>
            </form>
            <?php endif; ?>
        <?php else: ?>
            <a href="<?= $host . $prefix; ?>/clients" class="mobile-nav-item <?= str_contains($active_uri, '/clients') ? 'active' : '' ?>">
                <i class="fas fa-users mobile-nav-icon"></i>
                <span class="mobile-nav-label">Klienti</span>
            </a>
        <?php endif; ?>

    <?php elseif ($role === 'superadmin'): ?>
        <a href="<?= $host; ?>/superadmin/users" class="mobile-nav-item <?= str_contains($active_uri, '/superadmin/users') ? 'active' : '' ?>">
            <i class="fas fa-users mobile-nav-icon"></i>
            <span class="mobile-nav-label">Používatelia</span>
        </a>
        <a href="<?= $host; ?>/superadmin/companies" class="mobile-nav-item <?= str_contains($active_uri, '/superadmin/companies') ? 'active' : '' ?>">
            <i class="fas fa-building mobile-nav-icon"></i>
            <span class="mobile-nav-label">Firmy</span>
        </a>
    <?php else: ?>
        <a href="<?= PANEL_URL; ?>/user/?view=reservations" class="mobile-nav-item <?= str_contains($active_uri, 'view=reservations') ? 'active' : '' ?>">
            <i class="fas fa-calendar-alt mobile-nav-icon"></i>
            <span class="mobile-nav-label">Rezervácie</span>
        </a>
        <a href="/katalog" class="mobile-nav-item <?= str_contains($active_uri, '/katalog') ? 'active' : '' ?>">
            <i class="fas fa-search mobile-nav-icon"></i>
            <span class="mobile-nav-label">Katalóg</span>
        </a>
    <?php endif; ?>

    <a href="/chat" class="mobile-nav-item position-relative <?= str_contains($active_uri, '/chat') ? 'active' : '' ?>">
        <i class="fas fa-comments mobile-nav-icon"></i>
        <span class="mobile-nav-label">Správy</span>
        <span class="global-notifications-badge position-absolute bg-danger rounded-circle"
            style="width: 8px; height: 8px; top: 8px; right: 25%; display:none;"></span>
    </a>

    <button type="button" class="mobile-nav-item bg-transparent border-0" <?= ($has_sidebar_menu ?? false) ?
                'data-sidebar-toggle="sidebar" id="sidebarToggleMobileNav"' : 'id="nav-toggle-mobile-bottom"'
?>>
        <i class="fas fa-bars mobile-nav-icon"></i>
        <span class="mobile-nav-label">Menu</span>
    </button>

    <?php else: ?>
    <a href="<?= $is_tenant_page ?? false ? '#' : '/apk/' ?>"
        class="mobile-nav-item <?= ($active_uri === '/' || $active_uri === '/index') ? 'active' : '' ?>">
        <i class="fas fa-home mobile-nav-icon"></i>
        <span class="mobile-nav-label">Domov</span>
    </a>

    <?php if ($is_tenant_page ?? false): ?>
    <a href="#sluzby" class="mobile-nav-item">
        <i class="fas fa-concierge-bell mobile-nav-icon"></i>
        <span class="mobile-nav-label">Služby</span>
    </a>
    <a href="#kontakt" class="mobile-nav-item">
        <i class="fas fa-envelope mobile-nav-icon"></i>
        <span class="mobile-nav-label">Kontakt</span>
    </a>
    <?php else: ?>
    <a href="/katalog" class="mobile-nav-item <?= str_contains($active_uri, '/katalog') ? 'active' : '' ?>">
        <i class="fas fa-search mobile-nav-icon"></i>
        <span class="mobile-nav-label">Katalóg</span>
    </a>
    <a href="/login" class="mobile-nav-item <?= str_contains($active_uri, '/login') ? 'active' : '' ?>">
        <i class="fas fa-user mobile-nav-icon"></i>
        <span class="mobile-nav-label">Prihlásiť</span>
    </a>
    <?php endif; ?>

    <button type="button" class="mobile-nav-item bg-transparent border-0" data-sidebar-toggle="sidebar"
        id="sidebarToggleMobileNavGuest">
        <i class="fas fa-bars mobile-nav-icon"></i>
        <span class="mobile-nav-label">Menu</span>
    </button>
    <?php endif; ?>
</div>