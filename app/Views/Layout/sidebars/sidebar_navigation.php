<?php



/**
 * View: Layout/sidebars/sidebar_navigation
 * Master Sidebar Navigation Dispatcher
 *
 * Architectural Role:
 * Master sidebar inclusion dispatcher that renders the appropriate role sidebar based on active session role and route.
 *
 * Layout Mode:
 * Sidebar partial included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Sidebars: app/Views/Layout/sidebars/admin.php
 * - Sidebars: app/Views/Layout/sidebars/employee.php
 * - Sidebars: app/Views/Layout/sidebars/user.php
 * - Sidebars: app/Views/Layout/sidebars/superadmin.php
 * - Sidebars: app/Views/Layout/sidebars/unlogged.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $role                  Active user role identifier
 * @var bool           $has_sidebar           Whether sidebar should be rendered
 */
use App\Models\Company;

// Views/Layout/sidebar_navigation.php
$current_page ??= '';
$current_uri = $_SERVER['REQUEST_URI'] ?? '';
$role ??= 'user';
$display_name = (!empty(trim($_SESSION['name'] ?? ''))) ? trim($_SESSION['name']) : ($_SESSION['username'] ?? 'Používateľ');
$avatar_letter = strtoupper(substr($display_name, 0, 1));
$avatar_img = $header_user_avatar ?? '';

global $is_android_app;
$preview_link = '/';
if (isset($_SESSION['company_id']) && ($role === 'company_admin' || $role === 'superadmin')) {
    if (is_object($GLOBALS["app"]) && method_exists($GLOBALS["app"], 'get')) {
        $preview_link = $GLOBALS["app"]->get(Company::class)->getPreviewLink($_SESSION['company_id']);
    } else {
        $preview_link = '/';
        error_log("CRITICAL: \$GLOBALS['app'] is an array in sidebar_navigation.php. Contents: " . json_encode($GLOBALS["app"]));
    }
}

// Role meta
$role_meta = [
    'company_admin' => ['label' => 'Správca', 'color' => '#2563eb', 'bg' => 'rgba(37, 99, 235,0.12)', 'icon' => 'fas fa-shield-alt'],
    'superadmin' => ['label' => 'Super Admin', 'color' => '#dc2626', 'bg' => 'rgba(220,38,38,0.12)', 'icon' => 'fas fa-star'],
    'employee' => ['label' => 'Člen Tímu', 'color' => '#0891b2', 'bg' => 'rgba(8,145,178,0.12)', 'icon' => 'fas fa-id-badge'],

    'user' => ['label' => 'Zákazník', 'color' => '#2563eb', 'bg' => 'rgba(5,150,105,0.12)', 'icon' => 'fas fa-user'],
    'customer' => ['label' => 'Zákazník', 'color' => '#2563eb', 'bg' => 'rgba(5,150,105,0.12)', 'icon' => 'fas fa-user'],
];
$rm = $role_meta[$role] ?? $role_meta['user'];

/** @var bool $is_tenant_page */

?>

<div class="sidebar-mask" id="sidebarMask"></div>

<?php $is_admin_route =
str_contains(haystack: $_SERVER['REQUEST_URI'] ?? '', needle: '/admin') ||
str_contains(haystack: $_SERVER['REQUEST_URI'] ?? '', needle: '/superadmin') ||
str_contains(haystack: $_SERVER['REQUEST_URI'] ?? '', needle: '/employee'); ?>
<div class="sidebar-d-contents">
    <div id="sidebar" class="dashboard-sidebar" style="<?=!empty($is_logged_in) || ($is_admin_route) ? 'display: block !important;' : ''; ?><?= !empty($is_tenant_page) ? 'background: #ffffff !important; border-right: 1px solid #e5e7eb !important; color: #111827 !important;' : ''; ?>">
        <nav class="nav flex-column mb-auto w-100">

            <?php if (!$is_android_app): ?>
            <div class="d-flex align-items-center justify-content-between min-h-70px">
                <button type="button"
                    class="btn btn-link text-muted p-0 d-flex align-items-center justify-content-center hover-rounded sidebar-toggle-btn ms-auto"
                    data-desktop-sidebar-toggle="sidebar" aria-label="Zbaliť / Rozbaliť menu" aria-expanded="true">
                    <i class="fas fa-chevron-left sidebar-collapse-icon"></i>
                </button>
            </div>
            <?php else: ?>
            <div class="d-flex align-items-center justify-content-between min-h-70px px-4 mt-2 mb-2">
                <h5 class="m-0 fw-bold"
                    style="color: var(--color-text-main, #1e293b); font-size: 1.25rem; letter-spacing: -0.5px;">Menu
                </h5>
                <button type="button"
                    class="btn btn-link p-0 d-flex align-items-center justify-content-center hover-rounded bg-light rounded-circle"
                    data-sidebar-toggle="sidebar"
                    style="font-size: 20px; color: var(--color-text-muted, #94a3b8) !important; width: 40px; height: 40px; text-decoration: none; transition: all 0.2s ease;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php endif; ?>

            <div class="d-lg-none px-3 mb-2">
                <a class="nav-link profile-mobile-link <?= ($current_page == 'profile') ? 'active' : ''; ?>"
                    href="/profile"
                    style="background: rgba(37, 99, 235, 0.05); border: 1px solid rgba(37, 99, 235, 0.1); padding: 12px 16px;  margin: 0;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-wrapper"
                            style="width: 36px; height: 36px; background: rgba(37, 99, 235, 0.1);  display: flex; align-items: center; justify-content: center; color: #2563eb;">
                            <i class="fas fa-id-card" style="width: auto;"></i>
                        </div>
                        <span class="fw-bold"
                            style="color: var(--color-text-main, #1e293b); font-size: 0.95rem;">Verejný profil</span>
                    </div>
                    <i class="fas fa-chevron-right text-muted ms-auto" style="font-size: 0.8rem; width: auto;"></i>
                </a>
                <div class="nav-divider mt-4 mb-2 opacity-25">
                    <hr class="m-0">
                </div>
            </div>

            <?php
            if (empty($is_logged_in)) {
                $role = (!empty($is_tenant_page)) ? 'unlogged_tenant' : 'unlogged';
            }

$role_file_map = [
    'superadmin' => 'superadmin',
    'company_admin' => 'admin',
    'employee' => 'employee',
    'user' => 'user',
    'customer' => 'user',
    'unlogged' => 'unlogged',
    'unlogged_tenant' => 'unlogged_tenant'
];
$mapped_role = $role_file_map[$role] ?? 'unlogged';
$sidebar_file = __DIR__ . '/' . $mapped_role . '.php';
if (file_exists($sidebar_file)) {
    require_once $sidebar_file;
} ?>
            <!-- Bottom Actions -->
            <div class="sidebar-quick-actions mt-4 mb-3 px-3">
                <?php if (!empty($is_logged_in)): ?>
                <?php if ($role === 'company_admin'): ?>
                <a href="<?= htmlspecialchars($preview_link); ?>" target="_blank"
                    class="sidebar-action-btn sidebar-action-primary">
                    <i class="fas fa-eye"></i>
                    <span>Úprava s ukážkou</span>
                    <i class="fas fa-external-link-alt sidebar-action-ext"></i>
                </a>
                <?php endif; ?>
                <?php if ($role === 'superadmin'): ?>
                <a href="/" target="_blank" class="sidebar-action-btn sidebar-action-primary">
                    <i class="fas fa-globe"></i>
                    <span>Zobraziť web</span>
                    <i class="fas fa-external-link-alt sidebar-action-ext"></i>
                </a>
                <?php endif; ?>
                <?php if (in_array($role, ['company_admin'])): ?>
                <button id="restartTutorialBtn" class="sidebar-action-btn sidebar-help-btn-custom">
                    <i class="fas fa-question-circle"></i><span>Pomocník</span>
                </button>
                <?php endif; ?>
                <button id="mobileThemeToggleBtn"
                    class="sidebar-action-btn sidebar-action-primary theme-toggle-container"
                    aria-label="Prepnúť tmavý režim">
                    <i class="fas fa-moon theme-icon"></i>
                    <span>Tmavý režim</span>
                </button>
                <a href="/logout" class="sidebar-action-btn sidebar-action-logout">
                    <i class="fas fa-right-from-bracket"></i>
                    <?php
                    $logoutText = 'Odhlásiť sa';
                    if (isset($_SESSION['active_role']) && $_SESSION['active_role'] === 'user') {
                        $logoutText = 'Ukončiť pohľad';
                    } elseif (!empty($_SESSION['impersonator_id'])) {
                        $logoutText = 'Odimpersonovať sa';
                    } elseif (!empty($_SESSION['simulated_role'])) {
                        $logoutText = 'Zrušiť simuláciu role';
                    } elseif (!empty($_SESSION['simulated_tier'])) {
                        $logoutText = 'Zrušiť simuláciu plánu';
                    }
?>
                    <span><?= htmlspecialchars($logoutText) ?></span>
                </a>
                <?php else: ?>
                <a href="/login" class="sidebar-action-btn sidebar-action-primary mb-2">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Prihlásiť sa</span>
                </a>
                <a href="/register" class="sidebar-action-btn sidebar-action-primary"
                    style="background: rgba(37, 99, 235, 0.1); color: #2563eb;">
                    <i class="fas fa-user-plus"></i>
                    <span>Registrácia</span>
                </a>
                <?php endif; ?>
            </div>
            <!-- Superadmin Toolbox Removed -->
        </nav>
    </div>
</div>