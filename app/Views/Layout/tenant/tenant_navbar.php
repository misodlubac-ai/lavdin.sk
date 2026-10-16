<?php

/**
 * View: Layout/tenant/tenant_navbar
 * Tenant Salon Branded Header Navbar
 *
 * Architectural Role:
 * Customized salon storefront header navbar displaying tenant logo, contact phone, opening hours, and direct booking CTA.
 *
 * Layout Mode:
 * Tenant layout partial included in Layout/master.php when on a tenant subdomain.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant business branding and contact information
 * @var bool           $is_tenant_page        True when browsing tenant subdomain
 */
use App\Core\Classes\Database;
use App\Models\Company;

/**
 * @var int $company_id
 * Unified Header — tenant sub-navbar
 * ─────────────────────────────────────────────
 * Docked directly under the main #header on tenant microsites
 * (theme_master, eshop, courses). Shares the lv-* design language and
 * picks up the company brand colour via --c-primary / --c-secondary.
 * JS contracts kept: #tenantNavbar .nav-link, #cartToggleButton,
 * #cartItemCount, .cart-counter.
*/

$company_id = (int) ($company_id ?? $company['id'] ?? 0);
$lv_company_name = (string) ($company['name'] ?? 'Naša Prevádzka');
$lv_company_initial = mb_strtoupper(mb_substr($lv_company_name !== '' ? $lv_company_name : 'L', 0, 1));
$lv_subnav_cart = (int) (array_sum(array_column($_SESSION['cart'] ?? [], 'quantity')) ?: 0);

$nav_has_usable_calendar = $has_usable_calendar ??
(($company_id > 0 ? new Company(Database::getInstance())->getEmployeeCount($company_id) : 0) > 0);

$mobile_hidden_class = empty($is_logged_in) ? 'd-none d-lg-flex' : '';
?>

<nav class="lv-subnav <?= $mobile_hidden_class; ?>" id="tenantNavbar" aria-label="Navigácia prevádzky">
    <div class="lv-subnav__inner">
        <a class="lv-subnav__brand" href="/" title="<?= htmlspecialchars(string: $lv_company_name); ?>">
            <span class="lv-subnav__mono"><?= htmlspecialchars(string: $lv_company_initial); ?></span>
            <span class="lv-subnav__name"><?= htmlspecialchars(string: $lv_company_name); ?></span>
        </a>

        <?php if (!empty($lv_nav_sublinks)): ?>
        <div class="lv-subnav__links d-flex">
            <?php foreach ($lv_nav_sublinks as $link): ?>
            <a href="<?= htmlspecialchars($link['url']) ?>" class="nav-link text-nowrap">
                <i class="<?= htmlspecialchars($link['icon']) ?> me-1" aria-hidden="true"></i>
                <span class="d-md-block d-none"><?= htmlspecialchars($link['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Desktop actions (hidden on mobile to avoid redundancy with hero) -->
        <div class="lv-subnav__actions d-none d-lg-flex gap-2">
            <button type="button" class="lv-subnav__icon btn-contact <?= ($is_contact ?? false) ? 'is-contact' : ''; ?>"
                title="<?= ($is_contact ?? false) ? 'V kontaktoch' : 'Pridať do kontaktov'; ?>"
                data-company-id="<?= (int) $company_id; ?>">
                <i class="<?= ($is_contact ?? false) ? 'fas' : 'far'; ?> fa-address-book"></i>
            </button>

            <button type="button" class="lv-subnav__icon btn-favorite <?= ($is_fav ?? false) ? 'is-favorite' : ''; ?>"
                title="<?= ($is_fav ?? false) ? 'Odobrať z obľúbených' : 'Pridať k obľúbeným'; ?>"
                data-company-id="<?= (int) $company_id; ?>">
                <i class="<?= ($is_fav ?? false) ? 'fas' : 'far'; ?> fa-heart"></i>
            </button>

            <?php if (!empty($company_admin_username)): ?>
            <?php if ($is_logged_in ?? false): ?>
            <a href="<?= defined('PANEL_URL') ? PANEL_URL : ''; ?>/chat?user_name=<?= urlencode($company_admin_username); ?>"
                class="lv-subnav__icon" title="Napísať nám">
                <i class="fas fa-comment-dots"></i>
            </a>
            <?php else: ?>
            <button type="button" class="lv-subnav__icon booking-auth-required" title="Napísať nám">
                <i class="fas fa-comment-dots"></i>
            </button>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</nav>