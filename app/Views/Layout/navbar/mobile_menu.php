<?php





/**
 * View: Layout/navbar/mobile_menu
 * Mobile Hamburger Drawer Navigation
 *
 * Architectural Role:
 * Mobile offcanvas navigation menu containing directory links, B2B links, language selection, and theme options.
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
 * @var bool           $is_logged_in          User login flag
 */

if (($is_logged_in ?? false) && !($is_tenant_page ?? false)): ?>
<div class="lv-drawer__label">Môj účet</div>
<ul class="lv-drawer__list">
    <?php if ($is_android_app ?? false): ?>
    <li>
        <button id="mobileThemeToggleBtn" type="button" class="lv-drawer__link">
            <span class="lv-drawer__ico"><i class="fas fa-moon theme-icon" aria-hidden="true"></i></span>
            <span class="lv-drawer__text"><strong>Zmeniť vzhľad</strong></span>
        </button>
    </li>
    <?php endif; ?>
    <?php foreach (($user_quick_links ?? []) as $link): ?>
    <li>
        <a href="<?= $link['url'] ?? '#' ?>" class="lv-drawer__link" data-lv-close-nav>
            <span class="lv-drawer__ico"><i class="<?= $link['icon'] ?? '' ?>" aria-hidden="true"></i></span>
            <span class="lv-drawer__text"><strong><?= $link['label'] ?? '' ?></strong></span>
            <?php if (isset($link['badge'])): ?>
            <span class="<?= $link['badge'] ?> lv-badge lv-badge--inline navbar-mobile-badge">0</span>
            <?php else: ?>
            <i class="fas fa-chevron-right lv-drawer__chev" aria-hidden="true"></i>
            <?php endif; ?>
        </a>
    </li>
    <?php endforeach; ?>
</ul>
<div class="lv-drawer__actions">
    <a href="<?= PANEL_URL; ?>/logout" class="lv-btn lv-btn--danger lv-btn--block">
        <i class="fas fa-sign-out-alt" aria-hidden="true"></i>Odhlásiť sa
    </a>
</div>
<?php else: ?>
<div class="lv-drawer__promo">
    <span class="lv-drawer__promo-badge"><i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i>Lavdin</span>
    <strong>Rezervujte si termín za pár sekúnd</strong>
    <p>Vytvorte si bezplatný účet a majte všetky rezervácie, obľúbené prevádzky a správy na jednom mieste.</p>
</div>
<div class="lv-drawer__actions">
    <a href="/register/" class="lv-btn lv-btn--primary lv-btn--block">
        <span>Vytvoriť účet</span><i class="fas fa-arrow-right" aria-hidden="true"></i>
    </a>
    <a href="/login" id="mobileLoginBtn" class="lv-btn lv-btn--ghost lv-btn--block">
        <i class="fas fa-user" aria-hidden="true"></i><span>Prihlásenie</span>
    </a>
</div>
<?php endif; ?>