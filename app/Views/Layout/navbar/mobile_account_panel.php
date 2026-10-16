<?php





/**
 * View: Layout/navbar/mobile_account_panel
 * Mobile Account Drawer Offcanvas
 *
 * Architectural Role:
 * Slide-out mobile account panel providing user shortcuts, loyalty balance, profile links, and sign-out triggers on small screens.
 *
 * Layout Mode:
 * Navbar partial component.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Navbar: app/Views/Layout/navbar/navbar.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_logged_in          User login state
 * @var string|null    $user_role             User account role
 */

$role ??= false;
$safeguard = !empty($_SESSION['company_id']);
$subscription = 'Predplatné: ' . ucfirst(string: $company_plan ?? 'free');

$user_avatar_html = htmlspecialchars(string: strtoupper(
    string: substr(string: $_SESSION['username'] ?? 'U', offset: 0, length: 1)
));

$role_text = match ($role) {
    'superadmin' => 'Administrátor',
    'company_admin' => $safeguard ? $subscription : 'Chybný účet (chýba firma)',
    'employee' => 'Zamestnanec',
    default => 'Používateľ'
};

if (empty($is_logged_in)) {
    return;
}

// Prefer the header's richer avatar (photo or initial) when available.
$mp_avatar = !empty($lv_avatar_inner) ? $lv_avatar_inner : $user_avatar_html;
$mp_tone = match ($role) {
    'superadmin' => 'lv-tone-rose',
    'company_admin' => 'lv-tone-primary',
    'employee' => 'lv-tone-emerald',
    default => 'lv-tone-indigo',
};
?>

<div class="mobile-account-backdrop" id="mobileAccountBackdrop"></div>
<div class="mobile-account-panel" id="mobileAccountPanel" role="dialog" aria-modal="true" aria-label="Môj účet">
    <span class="mobile-panel-grip" aria-hidden="true"></span>

    <div class="mobile-panel-header">
        <div class="mobile-panel-identity">
            <span class="mobile-panel-avatar"><?= $mp_avatar ?></span>
            <div class="mobile-panel-identity-meta">
                <strong><?= htmlspecialchars(string: $_SESSION['username'] ?? 'Účet') ?></strong>
                <span class="mobile-panel-role <?= $mp_tone ?>">
                    <span class="mobile-panel-role-dot"
                        aria-hidden="true"></span><?= htmlspecialchars(string: $role_text) ?>
                </span>
            </div>
        </div>
        <div class="mobile-panel-header-actions">
            <button type="button" class="mobile-panel-close" id="mobileHeaderThemeToggleBtn"
                aria-label="Prepnúť tmavý režim" title="Zmeniť vzhľad">
                <i class="fas fa-moon"></i>
            </button>
            <button type="button" class="mobile-panel-close" id="mobilePanelCloseBtn" aria-label="Zavrieť">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <div class="mobile-panel-content">
        <!-- Quick Actions Section -->
        <div class="mobile-panel-section-title"><i class="fas fa-bolt"></i>Rýchle akcie</div>
        <div class="mobile-panel-action-grid">
            <?php if ($role === 'superadmin'): ?>
            <a class="mobile-panel-card" href="<?= $host ?? '' ?>/superadmin/users?action=new">
                <span class="mobile-panel-card-ico"><i class="fas fa-user-plus"></i></span>
                <span>Nový používateľ</span>
            </a>
            <a class="mobile-panel-card" href="<?= $host ?? '' ?>/superadmin/companies?action=new">
                <span class="mobile-panel-card-ico lv-tone-emerald"><i class="fas fa-building-circle-check"></i></span>
                <span>Nová firma</span>
            </a>
            <?php elseif (in_array($role, ['company_admin', 'admin', 'employee'])): ?>
            <?php $prefix = ($role === 'employee') ? '/employee' : '/admin'; ?>
            <a class="mobile-panel-card" href="<?= ($host ?? '') . $prefix ?>/book_manual">
                <span class="mobile-panel-card-ico"><i class="fas fa-calendar-plus"></i></span>
                <span>Nová rezervácia</span>
            </a>
            <a class="mobile-panel-card" href="<?= ($host ?? '') . $prefix ?>/clients">
                <span class="mobile-panel-card-ico lv-tone-emerald"><i class="fas fa-user-plus"></i></span>
                <span>Nový zákazník</span>
            </a>
            <?php else: ?>
            <a class="mobile-panel-card" href="/katalog">
                <span class="mobile-panel-card-ico"><i class="fas fa-search"></i></span>
                <span>Nájsť službu</span>
            </a>
            <a class="mobile-panel-card" href="/profile">
                <span class="mobile-panel-card-ico lv-tone-violet"><i class="fas fa-id-card"></i></span>
                <span>Môj profil</span>
            </a>
            <?php endif; ?>
        </div>

        <!-- Navigation Section -->
        <div class="mobile-panel-section-title"><i class="fas fa-compass"></i>Navigácia</div>
        <div class="mobile-panel-nav-list">
            <?php foreach (($user_quick_links ?? []) as $link): ?>
            <a href="<?= $link['url'] ?? '#' ?>" class="mobile-panel-nav-item">
                <span class="mobile-panel-nav-ico"><i class="<?= $link['icon'] ?? '' ?>"></i></span>
                <span class="mobile-panel-nav-label"><?= $link['label'] ?? '' ?></span>
                <?php if (isset($link['badge'])): ?>
                <span class="<?= $link['badge'] ?> badge bg-danger rounded-pill">0</span>
                <?php else: ?>
                <i class="fas fa-chevron-right mobile-panel-chev" aria-hidden="true"></i>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Account Mode / Role Switching -->
        <?php if (($_SESSION['role'] ?? '') === 'company_admin'): ?>
        <div class="mobile-panel-section-title"><i class="fas fa-exchange-alt"></i>Režim účtu</div>
        <div class="mobile-panel-group">
            <?php $is_user_mode = ($_SESSION['active_role'] ?? $_SESSION['role']) === 'user'; ?>
            <form method="POST" action="/switch-role" class="m-0">
                <?= \Security::csrfField() ?>
                <input type="hidden" name="mode" value="<?= $is_user_mode ? 'company' : 'user' ?>">
                <button type="submit" class="mobile-panel-role-btn">
                    <span><i class="fas fa-<?= $is_user_mode ? 'store' : 'user' ?>"></i>Prepnúť
                        na
                        <?= $is_user_mode ? 'Firmu' : 'Zákazníka' ?></span>
                    <i class="fas fa-chevron-right mobile-panel-chev" aria-hidden="true"></i>
                </button>
            </form>
        </div>
        <?php endif; ?>

        <!-- Superadmin Tools -->
        <?php if (!empty($is_superadmin_real)): ?>
        <div class="mobile-panel-section-title"><i class="fas fa-shield-alt"></i>Odvar všehodžúsu</div>
        <div class="mobile-panel-group">
            <form action="/superadmin/debug" method="POST" class="m-0 p-0">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="action" value="simulate_role">
                <?php
            $sim_roles = [
                'company_admin' => ['Admin Firmy', 'fa-building', 'lv-tone-primary'],
                'employee' => ['Zamestnanec', 'fa-user-tie', 'lv-tone-emerald'],
                'user' => ['Uživateľ', 'fa-user', 'lv-tone-cyan']
            ];
            foreach ($sim_roles as $sim_val => [$sim_label, $sim_icon, $sim_tone]):
                ?>
                <button type="submit" name="sim_role" value="<?= $sim_val ?>" class="mobile-panel-role-btn">
                    <span><i class="fas <?= $sim_icon ?> <?= $sim_tone ?>"></i><?= $sim_label ?></span>
                    <i class="fas fa-chevron-right mobile-panel-chev" aria-hidden="true"></i>
                </button>
                <?php endforeach; ?>
            </form>
            <button type="button" class="mobile-panel-role-btn" data-bs-toggle="modal"
                data-bs-target="#navImpersonationModal" id="mobileImpersonationBtn">
                <span><i class="fas fa-users lv-tone-amber"></i>Impersonácia Účtu</span>
                <i class="fas fa-chevron-right mobile-panel-chev" aria-hidden="true"></i>
            </button>
        </div>

        <div class="mobile-panel-section-title"><i class="fas fa-magic"></i>Simulácia Plánu</div>
        <div class="mobile-panel-tier-selector">
            <?php
            $simulated_tier = $_SESSION['simulated_tier'] ?? '';
            $sim_tiers = ['' => 'Vypnuté', 'free' => 'Free', 'starter' => 'Starter', 'pro' => 'Pro', 'ultimate' => 'Ultimate'];
            foreach ($sim_tiers as $tier_val => $tier_name): ?>
            <a href="/?simulated_tier=<?= urlencode($tier_val) ?>"
                class="mobile-panel-tier-btn simulate-tier-btn <?= $simulated_tier === $tier_val ? 'active' : '' ?>"
                data-no-ajax data-tier="<?= htmlspecialchars($tier_val) ?>">
                <span><?= $tier_name ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Logout -->
        <a href="/logout" class="mobile-panel-logout">
            <i class="fas fa-sign-out-alt"></i>Odhlásiť sa
        </a>
    </div>
</div>