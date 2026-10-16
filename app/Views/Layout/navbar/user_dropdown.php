<?php





/**
 * View: Layout/navbar/user_dropdown
 * User Profile Header Dropdown Menu
 *
 * Architectural Role:
 * Account dropdown menu displaying user avatar, name, loyalty points summary, role switching, settings, and sign out.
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
 * @var bool           $is_logged_in          Whether user is logged in
 * @var string|null    $role                  Active user role
 * @var string|null    $header_user_avatar    User profile avatar image URL
 */

$lv_username ??= (string) ($_SESSION['username'] ?? 'Účet');
$lv_avatar_inner ??= htmlspecialchars(string: mb_strtoupper(mb_substr($lv_username, 0, 1)));
$lv_role_text ??= 'Používateľ';
$lv_role_caption ??= $lv_role_text;
?>
<div class="dropdown lv-user-wrap d-none d-lg-block">
    <button class="lv-user" type="button" id="userToolsDropdown" data-bs-toggle="dropdown" data-bs-display="static"
        aria-expanded="false" aria-label="Môj účet">
        <span class="lv-avatar lv-avatar--online"><?= $lv_avatar_inner; ?></span>
        <span class="lv-user__meta d-none d-xl-flex">
            <span class="lv-user__name"><?= htmlspecialchars(string: $lv_username); ?></span>
            <span class="lv-user__role"><?= htmlspecialchars(string: $lv_role_caption); ?></span>
        </span>
        <i class="fas fa-chevron-down lv-user__chev" aria-hidden="true"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end lv-menu lv-menu--account" aria-labelledby="userToolsDropdown">
        <li class="lv-menu__profile">
            <span class="lv-avatar lv-avatar--lg"><?= $lv_avatar_inner; ?></span>
            <span class="lv-menu__profile-meta">
                <strong><?= htmlspecialchars(string: $lv_username); ?></strong>
                <small><?= htmlspecialchars(string: $lv_role_text); ?></small>
            </span>
        </li>
        <li>
            <div class="lv-menu__label"><i class="fas fa-compass"></i>Navigácia</div>
        </li>
        <?php foreach (($user_quick_links ?? []) as $link): ?>
        <li>
            <a class="dropdown-item" href="<?= $link['url'] ?? '#' ?>">
                <span class="lv-menu__ico"><i class="<?= $link['icon'] ?? '' ?>"></i></span>
                <span class="flex-grow-1"><?= $link['label'] ?? '' ?></span>
                <?php if (isset($link['badge'])): ?>
                <span class="<?= $link['badge'] ?> lv-badge lv-badge--inline">0</span>
                <?php endif; ?>
            </a>
        </li>
        <?php endforeach; ?>

        <?php if (($_SESSION['role'] ?? '') === 'company_admin'): ?>
        <li>
            <hr class="lv-menu__sep">
        </li>
        <li>
            <div class="lv-menu__label"><i class="fas fa-exchange-alt"></i>Režim účtu</div>
        </li>
        <?php if (($_SESSION['active_role'] ?? $_SESSION['role']) === 'user'): ?>
        <li>
            <form method="POST" action="/switch-role" class="m-0">
                <?= \Security::csrfField() ?>
                <input type="hidden" name="mode" value="company">
                <button type="submit" class="dropdown-item">
                    <span class="lv-menu__ico"><i class="fas fa-store"></i></span>Prepnúť na Firmu
                </button>
            </form>
        </li>
        <?php else: ?>
        <li>
            <form method="POST" action="/switch-role" class="m-0">
                <?= \Security::csrfField() ?>
                <input type="hidden" name="mode" value="user">
                <button type="submit" class="dropdown-item">
                    <span class="lv-menu__ico"><i class="fas fa-user"></i></span>Prepnúť na Zákazníka
                </button>
            </form>
        </li>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (
            ($role ?? '') === 'superadmin' ||
            ($is_impersonating ?? false) ||
            !empty($_SESSION['simulated_role'])
        ): ?>
        <li>
            <hr class="lv-menu__sep">
        </li>
        <li>
            <div class="lv-menu__label"><i class="fas fa-magic"></i>Simulácia plánu</div>
        </li>
        <li>
            <div class="lv-segment" role="group" aria-label="Simulácia plánu">
                <?php
                $simulated_tier = $_SESSION['simulated_tier'] ?? '';
            $sim_tiers = [
                '' => 'Vyp.',
                'free' => 'Free',
                'starter' => 'Starter',
                'pro' => 'Pro',
                'ultimate' => 'Ultimate'
            ];
            foreach ($sim_tiers as $tier_val => $tier_name): ?>
                <a href="/?simulated_tier=<?= urlencode($tier_val) ?>"
                    class="lv-segment__item simulate-tier-btn <?= $simulated_tier === $tier_val ? 'active' : '' ?>"
                    data-no-ajax data-tier="<?= htmlspecialchars($tier_val) ?>"
                    title="<?= $tier_val === '' ? 'Vypnuté' : $tier_name ?>"><?= $tier_name ?></a>
                <?php endforeach; ?>
            </div>
        </li>
        <?php endif; ?>

        <li>
            <hr class="lv-menu__sep">
        </li>
        <li><a class="dropdown-item lv-menu__item--danger" href="/logout">
                <span class="lv-menu__ico"><i class="fas fa-sign-out-alt"></i></span>Odhlásiť sa</a></li>
    </ul>
</div>