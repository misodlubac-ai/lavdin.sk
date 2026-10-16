<?php





/**
 * View: Layout/navbar/navbar
 * Global Sticky Header Navigation Bar
 *
 * Architectural Role:
 * Primary top navigation bar containing brand logo, search trigger, navigation links, notifications dropdown, and user profile menu.
 *
 * Layout Mode:
 * Navbar partial included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Sub-components: app/Views/Layout/navbar/nav_links.php
 * - Sub-components: app/Views/Layout/navbar/notifications.php
 * - Sub-components: app/Views/Layout/navbar/user_dropdown.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_logged_in          Authentication state flag
 * @var string|null    $role                  Current authenticated user role
 * @var string         $current_csrf_token    CSRF protection token
 */
$host ??= '';
$role ??= '';
$www = 'www.';
$armor ??= '';
$active_view ??= '';
$active_group ??= '';
$is_android_app ??= false;
$header_user_avatar ??= '';

if (($is_auth_page ?? false)) {
    return;
}



[$dashboard_link, $avatar_link] = match ($role) {
    'superadmin' => ["$host/superadmin/", "$host/admin/settings?view=personal"],
    'company_admin' => ["$host/admin/", "$host/admin/settings?view=personal#v-pills-personal"],
    'employee' => ["$host/employee/", "$host/profile"],
    'user' => ["$host/user/", "$host/user/?view=settings#dash-tabs"],
    default => ["", ""],
};

$user_quick_links = [
    ['url' => '/profile', 'icon' => 'fas fa-id-card', 'label' => 'Globálny profil'],
    ['url' => $avatar_link, 'icon' => 'fas fa-cog', 'label' => 'Nastavenia profilu'],
    ['url' => $dashboard_link, 'icon' => 'fas fa-chart-line', 'label' => 'Dashboard'],
    ['url' => 'https://forum.' . APP_DOMAIN, 'icon' => 'fas fa-users', 'label' => 'Fórum']
];

if (isset($_GET['in_iframe']) || isset($_SESSION['in_iframe_context'])) {
    return;
}

/**
 * ____________________________________Header context____________________________________
 *
 * App header = logged-in workspace (offset by the sidebar on desktop, never transparent).
 *
 * ____________________________________Header context____________________________________
 */

$is_app_header = ($is_logged_in ?? false) && !($is_landing_page ?? false) && !($is_forum_page ?? false) && !($is_profile_page ?? false) || ($is_service_detail_page ?? false);

$header_classes = ['header', 'lv-header'];
$header_classes[] = $is_app_header ? 'header-dashboard lv-header--app' : 'lv-header--public';
if (($is_landing_page ?? false) && !($is_katalog_page ?? false) && !(($is_tenant_page ?? false) || ($is_service_detail_page ?? false))) {
    $header_classes[] = 'lv-header--overlay';
}
if ((($is_tenant_page ?? false) || ($is_service_detail_page ?? false))) {
    $header_classes[] = 'lv-header--tenant';
}
if (($is_forum_page ?? false)) {
    $header_classes[] = 'lv-header--forum';
}
// Desktop: the dashboard sidebar owns the left column (and its own brand).
if ($is_app_header && $has_sidebar && !(($is_tenant_page ?? false) || ($is_service_detail_page ?? false)) && !($is_forum_page ?? false)) {
    $header_classes[] = 'lv-header--with-sidebar';
}
$header_class = implode(' ', $header_classes);

// Context chip next to the logo (area / role awareness).
[$lv_ctx_label, $lv_ctx_tone] = match (true) {
    ($is_forum_page ?? false) => ['Community','lv-tone-violet'],
    ($is_logged_in ?? false) && !(($is_tenant_page ?? false) || ($is_service_detail_page ?? false)) => match ($role) {
        'superadmin' => ['Superadmin', 'lv-tone-rose'],
        'company_admin' => ['Administrácia', 'lv-tone-primary'],
        'employee' => ['Zamestnanec', 'lv-tone-emerald'],
        'user' => ['Môj účet', 'lv-tone-indigo'],
        default => ['Účet', 'lv-tone-primary'],
    },
    (($is_landing_page ?? false) && !($is_b2blanding_page ?? false)) => ['Úvod','lv-tone-rose'],
    ($is_b2blanding_page ?? false) => ['Pre firmy', 'lv-tone-amber'],
    ($is_katalog_page ?? false) => ['Katalóg', 'lv-tone-cyan'],
    default => [null, null],
};

// Current page crumb for the app header ("Administrácia › Rezervácie").
$lv_crumb = '';
if ($is_app_header && !empty($page_title)) {
    $lv_title = preg_replace('/\s*[|\-–—]\s*lavdin\b.*$/iu', '', (string) $page_title);
    $lv_title = preg_replace('/^lavdin\s*[|\-–—]\s*/iu', '', (string) $lv_title);
    $lv_title = trim((string) $lv_title, " \t|-–—");
    if ($lv_title !== '' && strcasecmp($lv_title, 'lavdin') !== 0 && mb_strlen($lv_title) <= 48) {
        $lv_crumb = $lv_title;
    }
}

// ── Account data ────────────────────────────────────────────────
$lv_username = (string) ($_SESSION['username'] ?? 'Účet');
$lv_initial = htmlspecialchars(string: mb_strtoupper(mb_substr($lv_username !== '' ? $lv_username : 'U', 0, 1)));

$user_avatar_html = '';
$lv_avatar_inner = '';
if (($is_logged_in ?? false)) {
    $lv_avatar_inner = $header_user_avatar
        ? '<img src="' . htmlspecialchars(string: $header_user_avatar) . '" alt="" loading="lazy" decoding="async">'
        : $lv_initial;
    // Backward compatible variable (consumed by legacy partials).
    $user_avatar_html = $header_user_avatar
        ? '<img src="' . htmlspecialchars(string: $header_user_avatar) . '" alt="Avatar" class="w-h-100-cover navbar-st-1">'
        : $lv_initial;
}

$lv_plan = ucfirst(string: $company_plan ?? 'free');
$lv_role_text = match ($role) {
    'superadmin' => 'Administrátor',
    'company_admin' => !empty($_SESSION['company_id']) ? 'Predplatné: ' . $lv_plan : 'Chybný účet (chýba firma)',
    'employee' => 'Zamestnanec',
    default => 'Používateľ',
};
$lv_role_caption = match ($role) {
    'superadmin' => 'Superadmin',
    'company_admin' => !empty($_SESSION['company_id']) ? $lv_plan . ' plán' : 'Chýba firma',
    'employee' => 'Zamestnanec',
    default => 'Zákazník',
};

$lv_cart_count = (int) (array_sum(array_column($_SESSION['cart'] ?? [], 'quantity')) ?: 0);

// ── Search / command trigger ────────────────────────────────────
$lv_show_search = !$is_android_app && !(($is_tenant_page ?? false) || ($is_service_detail_page ?? false)) && !($is_forum_page ?? false) && (!($is_logged_in ?? false) || in_array($role, ['user', 'company_admin'], true));
$lv_search_mode = ($is_app_header && $role === 'company_admin') ? 'palette' : 'catalog';
$lv_search_label = $lv_search_mode === 'palette' ? 'Hľadať v menu a akciách…' : 'Hľadať služby, firmy, mestá…';

// $notification_badge_style removed to prevent CSP violations
ob_start();
require_once __DIR__ . '/notifications.php';
$notifications_dropdown_items = ob_get_clean();

$site_logo = get_option(option_name: 'site_logo');
$logo_src = $site_logo ? \App\Models\Media::getUrl(path: $site_logo) : '/assets/images/brand/lavdin.webp';
$logo_alt = get_option(option_name: 'site_title', default: 'Lavdin') . ' Logo';
$brand_href = (($is_logged_in ?? false)) && (!(($is_tenant_page ?? false) || ($is_service_detail_page ?? false))) ? $dashboard_link : APP_PROTOCOL . $www . APP_DOMAIN . '/';

// ── Navigation registry ($lv_nav_kind, $lv_nav_links) ───────────
// Included last on purpose: like before, it narrows (($is_tenant_page ?? false) || ($is_service_detail_page ?? false)) to real tenant pages
// for the partials rendered after the header (mobile bottom nav).
include __DIR__ . '/nav_links.php';

if ($is_android_app): ?>
<style <?= $armor; ?>>
:root {
    --app-header-offset: 0px !important;
}

/* Hide the header background and space */
.lnd-hero {
    position: relative;
    padding: 124px 0 50px;
}

#header {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    margin-top: 0 !important;
    margin-bottom: 0 !important;
    height: min-content !important;
    min-height: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
    border: none !important;
    pointer-events: none !important;
}

/* Hide logo, mobile icons, right-side icons and the glass layer */
#header .lv-header__inner,
#header .lv-header__progress,
#header.lv-header::before,
#header.lv-header::after {
    display: none !important;
}

/* Allow interaction with the mobile menu when it's open */
#main-nav {
    pointer-events: auto !important;
}

#main {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    margin-top: 0 !important;
    margin-bottom: 0 !important;
    height: min-content !important;
}

#settings-strip-target,
.settings-tab-strip {
    pointer-events: auto !important;
}

.settings-tab-strip {
    top: 10px !important;
}
</style>
<?php endif; ?>

<?php if (($is_gdpr_page ?? false)): ?>
<style <?= $armor; ?>>
body.is-gdpr-page .logo-img {
    filter: invert(0) !important;
}
</style>
<?php endif; ?>

<header class="<?= $header_class; ?>" id="header">
    <span class="lv-header__progress" aria-hidden="true"></span>

    <div class="lv-header__inner">
        <!-- ── Start: menu toggle + brand ── -->
        <div class="lv-header__start">
            <?php if (($is_logged_in ?? false) && ($has_sidebar || ($is_forum_page ?? false))): ?>
            <button id="sidebarToggle" type="button" class="lv-burger d-none d-lg-inline-flex" title="Dashboard Menu"
                data-sidebar-toggle="sidebar" aria-label="Otvoriť postranné menu">
                <span class="lv-burger__lines"><span></span><span></span><span></span></span>
            </button>
            <?php endif; ?>

            <a href="<?= $brand_href; ?>" class="lv-brand" aria-label="Lavdin - Návrat na domovskú stránku">
                <img class="lv-brand__logo" src="<?= "$logo_src?v=" . APP_VERSION; ?>"
                    alt="<?= htmlspecialchars($logo_alt); ?>" fetchpriority="high" width="110" height="32">
                <?php if ($lv_ctx_label): ?>
                <span class="lv-brand__ctx <?= $lv_ctx_tone; ?> d-none d-sm-inline-flex">
                    <span class="lv-brand__dot" aria-hidden="true"></span><?= $lv_ctx_label; ?>
                </span>
                <?php endif; ?>
            </a>

            <?php if ($lv_crumb !== ''): ?>
            <span class="lv-crumb d-none d-xl-inline-flex" title="<?= htmlspecialchars($lv_crumb); ?>">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                <span><?= htmlspecialchars($lv_crumb); ?></span>
            </span>
            <?php endif; ?>
        </div>

        <!-- ── Center: primary navigation (desktop) ── -->
        <?php if (!$is_android_app && $lv_nav_kind !== 'none' && !(($is_logged_in ?? false) && $lv_nav_kind === 'tenant')): ?>
        <div class="lv-header__center d-none d-lg-flex">
            <nav class="lv-nav" aria-label="Hlavná navigácia">
                <?php foreach ($lv_nav_links as $link): ?>
                <a href="<?= $link['url']; ?>"
                    class="lv-nav__link<?= !empty($link['active']) ? ' is-active' : ''; ?><?= !empty($link['accent']) ? ' lv-nav__link--accent' : ''; ?>"
                    <?= !empty($link['active']) ? 'aria-current="page"' : ''; ?>>
                    <i class="<?= $link['icon']; ?>" aria-hidden="true"></i>
                    <span><?= $link['label']; ?></span>
                    <?php if (!empty($link['accent'])): ?><span class="lv-nav__spark"
                        aria-hidden="true"></span><?php endif; ?>
                </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php endif; ?>

        <!-- ── End: search, tools, account ── -->
        <div class="lv-header__end">
            <?php if ($lv_show_search): ?>
            <button type="button" class="lv-search d-none d-lg-flex" data-lv-search="<?= $lv_search_mode; ?>"
                data-lv-fallback="<?= htmlspecialchars(($lv_main_url ?? '') . '/katalog', ENT_QUOTES); ?>"
                aria-label="<?= $lv_search_label; ?>">
                <i class="fas fa-search" aria-hidden="true"></i>
                <span class="lv-search__label"><?= $lv_search_label; ?></span>
                <kbd class="lv-kbd" data-lv-kbd>Ctrl K</kbd>
            </button>
            <?php endif; ?>

            <?php if (($is_logged_in ?? false) && !$is_android_app): ?>
            <div class="lv-dock d-none d-lg-flex" role="toolbar" aria-label="Rýchle nástroje">
                <!-- Quick Action (Plus) -->
                <div class="dropdown">
                    <button class="lv-icon-btn lv-icon-btn--accent" type="button" id="quickActionDropdown"
                        data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="Rýchla akcia"
                        aria-label="Rýchle akcie">
                        <i class="fas fa-plus" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end lv-menu" aria-labelledby="quickActionDropdown">
                        <li>
                            <div class="lv-menu__label"><i class="fas fa-bolt"></i>Rýchle akcie</div>
                        </li>
                        <?php if ($role === 'superadmin'): ?>
                        <li><a class="dropdown-item" href="<?= $host; ?>/superadmin/users?action=new">
                                <span class="lv-menu__ico"><i class="fas fa-user-plus"></i></span>Nový používateľ</a>
                        </li>
                        <li><a class="dropdown-item" href="<?= $host; ?>/superadmin/companies?action=new">
                                <span class="lv-menu__ico"><i class="fas fa-building-circle-check"></i></span>Nová
                                firma</a></li>
                        <li><a class="dropdown-item" href="<?= $host; ?>/superadmin/campaigns?action=new">
                                <span class="lv-menu__ico"><i class="fas fa-paper-plane"></i></span>Nová kampaň</a></li>
                        <?php elseif ($role === 'company_admin' || $role === 'admin'): ?>
                        <li><a class="dropdown-item" href="<?= $host; ?>/admin/book_manual">
                                <span class="lv-menu__ico"><i class="fas fa-calendar-plus"></i></span>Nová
                                rezervácia</a></li>
                        <li><a class="dropdown-item" href="<?= $host; ?>/admin/clients">
                                <span class="lv-menu__ico"><i class="fas fa-user-plus"></i></span>Nový zákazník</a></li>
                        <?php elseif ($role === 'employee'): ?>
                        <li><a class="dropdown-item" href="<?= $host; ?>/employee/book_manual">
                                <span class="lv-menu__ico"><i class="fas fa-calendar-plus"></i></span>Nová
                                rezervácia</a></li>
                        <?php else: ?>
                        <li><a class="dropdown-item" href="/katalog">
                                <span class="lv-menu__ico"><i class="fas fa-search"></i></span>Nájsť poskytovateľa</a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <?php if (!empty($is_superadmin_real)): ?>
                <!-- Superadmin Tools -->
                <div class="dropdown">
                    <button class="lv-icon-btn" type="button" id="superadminToolsDropdown" data-bs-toggle="dropdown"
                        data-bs-display="static" aria-expanded="false" title="Nástroje superadmina"
                        aria-label="Nástroje superadmina">
                        <i class="fas fa-user-secret" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end lv-menu" aria-labelledby="superadminToolsDropdown">
                        <li>
                            <div class="lv-menu__label"><i class="fas fa-shield-alt"></i>Režim účtu</div>
                        </li>
                        <li>
                            <form action="/superadmin/debug" method="POST" class="m-0 p-0">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                <input type="hidden" name="action" value="simulate_role">
                                <button type="submit" name="sim_role" value="company_admin" class="dropdown-item">
                                    <span class="lv-menu__ico"><i class="fas fa-building"></i></span>Firemný Admin
                                </button>
                            </form>
                        </li>
                        <li>
                            <form action="/superadmin/debug" method="POST" class="m-0 p-0">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                <input type="hidden" name="action" value="simulate_role">
                                <button type="submit" name="sim_role" value="employee" class="dropdown-item">
                                    <span class="lv-menu__ico lv-tone-emerald"><i
                                            class="fas fa-user-tie"></i></span>Zamestnanec
                                </button>
                            </form>
                        </li>
                        <li>
                            <form action="/superadmin/debug" method="POST" class="m-0 p-0">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                <input type="hidden" name="action" value="simulate_role">
                                <button type="submit" name="sim_role" value="user" class="dropdown-item">
                                    <span class="lv-menu__ico lv-tone-cyan"><i class="fas fa-user"></i></span>Uživateľ
                                </button>
                            </form>
                        </li>
                        <li>
                            <hr class="lv-menu__sep">
                        </li>
                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal"
                                data-bs-target="#navImpersonationModal">
                                <span class="lv-menu__ico lv-tone-amber"><i class="fas fa-users"></i></span>Impersonácia
                                účtu</a>
                        </li>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Cart -->
                <a href="#" data-bs-toggle="modal" data-bs-target="#wipModal" class="lv-icon-btn"
                    aria-label="Nákupný košík" title="Košík">
                    <i class="fas fa-shopping-cart" aria-hidden="true"></i>
                    <?php if ($lv_cart_count > 0): ?>
                    <span class="lv-badge cart-counter"><?= $lv_cart_count; ?></span>
                    <?php endif; ?>
                </a>

                <!-- Theme Toggle -->
                <button id="themeToggleBtn" type="button" class="lv-icon-btn" aria-label="Prepnúť tmavý režim"
                    title="Zmeniť vzhľad">
                    <i class="fas fa-moon theme-icon" aria-hidden="true"></i>
                </button>

                <!-- Notifications -->
                <div class="dropdown">
                    <button class="lv-icon-btn" type="button" id="notificationsDropdown" data-bs-toggle="dropdown"
                        data-bs-display="static" aria-expanded="false" title="Upozornenia" aria-label="Upozornenia">
                        <i class="fas fa-bell" aria-hidden="true"></i>
                        <span class="global-notifications-badge lv-badge" style="display:none;">0</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end lv-menu lv-menu--notifications"
                        aria-labelledby="notificationsDropdown">
                        <?= $notifications_dropdown_items ?? ''; ?>
                    </ul>
                </div>
            </div>

            <?php include __DIR__ . '/user_dropdown.php'; ?>

            <?php elseif (!($is_logged_in ?? false) && !$is_android_app): ?>
            <div class="lv-auth d-none d-lg-flex">
                <a href="/login" class="lv-btn lv-btn--ghost">
                    <i class="fas fa-user" aria-hidden="true"></i>Prihlásiť sa
                </a>
                <a href="/register/" class="lv-btn lv-btn--primary">
                    <span>Registrácia</span><i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <?php endif; ?>

            <!-- ── Mobile cluster ── -->
            <div class="lv-header__mobile d-flex d-lg-none">
                <?php if ($lv_show_search): ?>
                <button type="button" class="lv-icon-btn" data-lv-search="<?= $lv_search_mode; ?>"
                    data-lv-fallback="<?= htmlspecialchars(($lv_main_url ?? '') . '/katalog', ENT_QUOTES); ?>"
                    aria-label="<?= $lv_search_label; ?>">
                    <i class="fas fa-search" aria-hidden="true"></i>
                </button>
                <?php endif; ?>

                <!-- Cart (Mobile) -->
                <a href="#" data-bs-toggle="modal" data-bs-target="#wipModal" class="lv-icon-btn"
                    aria-label="Nákupný košík" title="Košík">
                    <i class="fas fa-shopping-cart" aria-hidden="true"></i>
                    <?php if ($lv_cart_count > 0): ?>
                    <span class="lv-badge cart-counter"><?= $lv_cart_count; ?></span>
                    <?php endif; ?>
                </a>

                <?php if (($is_logged_in ?? false)): ?>
                <div>
                    <button class="lv-icon-btn" type="button" id="mobileNotificationsDropdown" data-bs-toggle="dropdown"
                        data-bs-display="static" aria-expanded="false" aria-label="Upozornenia">
                        <i class="fas fa-bell" aria-hidden="true"></i>
                        <span class="global-notifications-badge lv-badge" style="display:none;">0</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end lv-menu lv-menu--notifications"
                        aria-labelledby="mobileNotificationsDropdown">
                        <?= $notifications_dropdown_items ?? ''; ?>
                    </ul>
                </div>

                <!-- User Avatar (Triggers Mobile Account Panel) -->
                <button type="button" class="lv-avatar-btn" id="mobileUserPillBtn" title="Môj účet"
                    aria-label="Môj účet">
                    <span class="lv-avatar lv-avatar--online"><?= $lv_avatar_inner; ?></span>
                </button>
                <?php endif; ?>

                <?php if ($has_sidebar): ?>
                <button id="sidebarToggleMobile" type="button" class="lv-burger" title="Dashboard Menu"
                    data-sidebar-toggle="sidebar" aria-label="Otvoriť mobilné postranné menu">
                    <span class="lv-burger__lines"><span></span><span></span><span></span></span>
                </button>
                <?php else: ?>
                <?php if (!($is_logged_in ?? false)): ?>
                <a href="/login" class="lv-icon-btn" aria-label="Prihlásiť sa">
                    <i class="fas fa-user-circle header-user-guest-icon" aria-hidden="true"></i>
                </a>
                <?php endif; ?>
                <button id="nav-toggle" type="button" class="lv-burger" title="Navigácia"
                    aria-label="Otvoriť hlavnú navigáciu" aria-controls="main-nav" aria-expanded="false">
                    <span class="lv-burger__lines"><span></span><span></span><span></span></span>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!$is_android_app): ?>
    <!-- ── Mobile drawer ── -->
    <div class="lv-drawer-backdrop" id="nav-backdrop" aria-hidden="true"></div>
    <nav class="lv-drawer" id="main-nav" aria-label="Mobilná navigácia">
        <div class="lv-drawer__head">
            <img src="<?= $logo_src; ?>?v=<?= APP_VERSION; ?>" alt="Logo" class="lv-brand__logo">
            <button type="button" class="lv-icon-btn" id="nav-close" aria-label="Zavrieť menu">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <div class="lv-drawer__body">
            <?php if (!empty($lv_nav_links)): ?>
            <div class="lv-drawer__label">
                <?= $lv_nav_kind === 'tenant' ? 'Na tejto stránke' : 'Navigácia'; ?>
            </div>
            <ul class="lv-drawer__list">
                <?php foreach ($lv_nav_links as $link): ?>
                <li>
                    <a href="<?= $link['url']; ?>" data-lv-close-nav
                        class="lv-drawer__link<?= !empty($link['active']) ? ' is-active' : ''; ?><?= !empty($link['accent']) ? ' lv-drawer__link--accent' : ''; ?>">
                        <span class="lv-drawer__ico"><i class="<?= $link['icon']; ?>" aria-hidden="true"></i></span>
                        <span class="lv-drawer__text">
                            <strong><?= $link['label']; ?></strong>
                            <?php if (!empty($link['desc'])): ?><small><?= $link['desc']; ?></small><?php endif; ?>
                        </span>
                        <i class="fas fa-chevron-right lv-drawer__chev" aria-hidden="true"></i>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <?php include __DIR__ . '/mobile_menu.php'; ?>
        </div>
        <div class="lv-drawer__foot">
            <span>Rezervačný systém Lavdin</span>
            <span>&copy; <?= date('Y'); ?></span>
        </div>
    </nav>
    <?php endif; ?>

    <div id="settings-strip-target"></div>
</header>
<?php include __DIR__ . '/superadmin_modals.php'; ?>
<?php include __DIR__ . '/mobile_account_panel.php'; ?>
<?php include __DIR__ . '/mobile_bottom_nav.php'; ?>