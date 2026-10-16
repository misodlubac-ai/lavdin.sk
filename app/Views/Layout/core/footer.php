<?php



/**
 * View: Layout/core/footer
 * Global Platform Footer
 *
 * Architectural Role:
 * Comprehensive global footer providing platform links, copyright info, legal documents index, and locale switcher.
 *
 * Layout Mode:
 * Core layout partial included at the bottom of Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 * - Legal Config: app/Resources/Legal/documents.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $display_footer        Visibility toggle for footer
 * @var string         $current_csrf_token    CSRF protection token
 */
$has_branding ??= false;
$activeTheme = $active_theme ?? null;

$sidebarClass = (!empty($has_sidebar) && empty($is_tenant_page)) ? 'with-sidebar' : '';
$landingClass = !empty($is_landing_page) ? 'landing-footer' : '';
$themeClass = (!empty($is_tenant_page)) ? 'footer-standard footer-tenant-light' : (($activeTheme === 'elegant' || !empty($is_forum_page)) ? 'theme-elegant-footer footer-elegant' : 'footer-standard');

$classes = implode(' ', array_filter(['py-5', 'responsive-footer', $sidebarClass, $landingClass, $themeClass]));

$appVersion = defined('APP_VERSION') ? APP_VERSION : '1';
$domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
$year = date('Y');

$desc = e(get_option('footer_description', 'Moderný rezervačný systém pre vaše podnikanie. Digitalizujte svoje služby a získajte viac zákazníkov.'));
$email = e(get_option('contact_email', "info@$domain"));
$phone = e(get_option('contact_phone', '+421 900 000 000'));

$social_facebook = get_option('social_facebook', '');
$social_instagram = get_option('social_instagram', '');
$social_linkedin = get_option('social_linkedin', '');
$social_tiktok = get_option('social_tiktok', '');
?>

<footer id="kontakt" class="<?= $classes; ?>" <?php if (!empty($is_tenant_page)): ?>
    style="background: #ffffff !important; border-top: 1px solid #e5e7eb; color: #4b5563;" <?php endif; ?>>
    <div class="container py-5">
        <div class="row gy-5">
            <div class="col-lg-4 text-center text-lg-start">
                <a href="/" class="d-inline-block mb-4" aria-label="Domov">
                    <img src="/assets/images/brand/lavdin.webp?v=<?= $appVersion ?>" alt="Lavdin" height="32"
                        width="110" loading="lazy">
                </a>
                <p class="text-muted mb-4"><?= $desc ?></p>
                <div class="d-flex justify-content-center justify-content-lg-start gap-3">
                    <?php
                    $socials = array_filter([
                        'facebook' => $social_facebook,
                        'instagram' => $social_instagram,
                        'tiktok' => $social_tiktok,
                        'linkedin' => $social_linkedin,
                    ]);

foreach ($socials as $name => $url): ?>
                    <a href="<?= e(value: $url) ?>"
                        class="footer-social-btn d-flex align-items-center justify-content-center text-muted"
                        aria-label="Sledujte nás na <?= ucfirst(string: $name) ?>" target="_blank"
                        rel="noopener noreferrer">
                        <i class="fa-brands fa-<?= $name ?>" aria-hidden="true"></i>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-lg-4 text-center text-lg-start">
                <h5 class="text-main mb-4 fw-bold">Informácie</h5>
                <ul class="list-unstyled d-flex flex-column gap-3">
                    <li><a href="/terms" class="text-muted text-decoration-none">Podmienky</a></li>
                    <li><a href="/privacy" class="text-muted text-decoration-none">Súkromie</a></li>
                    <li>
                        <button type="button" class="btn btn-link p-0 text-muted text-decoration-none"
                            data-bs-toggle="modal" data-bs-target="#cookieSettingsModal">Nastavenie cookies</button>
                    </li>
                    <li><a href="/nahlasit-obsah" class="text-muted text-decoration-none">Nahlásiť nezákonný obsah
                            (DSA)</a></li>
                    <li>
                        <button type="button" class="btn btn-link p-0 text-muted text-decoration-none report-post-btn"
                            data-content-type="system_feedback">Nahlásiť problém / obsah</button>
                    </li>
                </ul>
            </div>

            <div class="col-lg-4 text-center text-lg-start">
                <h5 class="text-main mb-4 fw-bold">Kontakt</h5>
                <ul class="list-unstyled d-flex flex-column gap-3">
                    <li class="text-muted"><i class="fas fa-envelope me-2 text-accent-primary" aria-hidden="true"></i><a
                            href="mailto:<?= $email ?>" class="text-muted text-decoration-none"><?= $email ?></a>
                    </li>
                </ul>
            </div>
        </div>
        <div
            class="pt-5 mt-5 border-top border-light d-flex flex-column flex-md-row justify-content-between align-items-center text-muted small">
            <p class="mb-0">&copy; <?= $year ?> Lavdin. Všetky práva
                vyhradené.</p>

            <div class="dropdown mt-3 mt-md-0">
                <select id="lavdin-language-selector"
                    class="form-select form-select-sm bg-transparent border-0 text-muted shadow-none">
                    <option value="sk" <?= (($_COOKIE['locale'] ?? 'sk') === 'sk') ? 'selected' : '' ?>>Slovenčina
                    </option>
                    <option value="cz" <?= (($_COOKIE['locale'] ?? 'sk') === 'cz') ? 'selected' : '' ?>>Čeština
                    </option>
                    <option value="en" <?= (($_COOKIE['locale'] ?? 'sk') === 'en') ? 'selected' : '' ?>>English
                    </option>
                    <option value="hu" <?= (($_COOKIE['locale'] ?? 'sk') === 'hu') ? 'selected' : '' ?>>Magyar
                    </option>
                </select>
            </div>
        </div>
    </div>
</footer>
<?php

if ($is_tenant_page ?? false) {
    $plan = $company['billing_plan'] ?? 'free';
    $has_branding = (!function_exists(function: 'plan_has_feature')) ? in_array($plan, ['ultimate']) :
    plan_has_feature(plan: $plan, permission: 'custom_branding');

    if (!$has_branding ?? true): ?>
<div
    style="text-align: center; padding: 25px 15px; background: #f8f9fa; border-top: 1px solid #e5e7eb; color: #4b5563;">
    <a href="<?= 'https://' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk'); ?>" target="_blank"
        style="color: #4b5563; text-decoration: none; font-weight: 500;">
        <i class="fas fa-bolt text-warning" style="font-size: 0.9em;"></i>
        Vytvorené cez<strong> Lavdin </strong></a>
</div>
<?php
    endif;
}
