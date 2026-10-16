<?php



/**
 * View: Layout/core/head
 * Document Head & Asset Preload Container
 *
 * Architectural Role:
 * Document <head> container configuring charset, viewport meta tags, OpenGraph sharing tags, canonical URLs, preloaded fonts, and CSS bundles.
 *
 * Layout Mode:
 * Core layout partial included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Styles: App\Core\Classes\CssLoader
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $page_title            Document title tag text
 * @var string|null    $meta_description      SEO meta description text
 * @var string         $nonce                 CSP script/style security nonce
 */
use App\Core\Classes\AssetBuilder;
use App\Core\Classes\JsLoader;
use App\Core\Classes\Translator;
use App\Core\Classes\View;

$is_dashboard_context = (!empty($is_logged_in)) || (!empty($is_admin_page)) || (!empty($is_client_page)) || (!empty($is_tenant_page));
$armor = defined('APP_ARMOR') ? APP_ARMOR : '';
$gtm_id = get_option('google_tag_manager_id', 'GTM-PWBWHX43');
$ga_id = get_option('google_analytics_id', '');
$gads_id = get_option('google_ads_id', '');
?>

<!DOCTYPE html>
<html lang="sk" class="nooverflow">

<head>
    <!-- 1. Primary Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, shrink-to-fit=yes">
    <title>
        <?= htmlspecialchars($page_title ?? get_option('seo_title_prefix', 'Lavdin - Rezervačný Systém'), ENT_QUOTES, 'UTF-8'); ?>
    </title>
    <meta name="description"
        content="<?= htmlspecialchars($page_description ?? get_option('site_description', 'Moderný rezervačný systém pre všetky služby.'), ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="csrf-token" content="<?= \App\Core\Classes\Security::getCsrfToken(); ?>">

    <!-- Prevent Theme FOUC & Global DOM Ready -->
    <script <?= $armor ?>>
    <?php ob_start(); ?>
        (() => {
            try {
                const e = document.documentElement;
                window.LAVDIN_FORCE_DARK_THEME = false;
                window.LAVDIN_FORCE_LIGHT_THEME =
                    <?= ($is_dashboard_context && empty($is_tenant_page)) ? 'false' : 'true' ?>;

                window.LAVDIN_LOCALE =
                    <?= json_encode(class_exists(Translator::class) ? Translator::getInstance()->getLocale() : 'sk') ?>;
                window.LAVDIN_TRANSLATIONS =
                    <?= json_encode(class_exists(Translator::class) ? Translator::getInstance()->getAllTranslations() : []) ?>;


                <?php if (!empty($is_tenant_page)): ?>
                {
                    e.classList.remove("dark-theme");
                    e.classList.add("light-theme");
                    e.setAttribute("data-theme", "light");
                    e.setAttribute("data-bs-theme", "light");
                    const graphics = localStorage.getItem("lavdin-graphics") || "standard";
                    e.setAttribute("data-graphics", graphics);
                    e.classList.add("graphics-" + graphics);
                }
                <?php elseif (!((!empty($is_logged_in))) && !($is_auth_page ?? false)): ?>
                {
                    let o = null;
                    if (window.LAVDIN_FORCE_DARK_THEME) o = "dark";
                    else if (window.LAVDIN_FORCE_LIGHT_THEME) o = "light";
                    else {
                        o = localStorage.getItem("lavdin-theme");
                        if (!o) {
                            o = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ?
                                "dark" : "light";
                        }
                    }
                    e.classList.add(o + "-theme");
                    e.setAttribute("data-theme", o);
                    e.setAttribute("data-bs-theme", o);
                    localStorage.setItem("lavdin-theme", o);
                    const graphics = localStorage.getItem("lavdin-graphics") || "standard";
                    e.setAttribute("data-graphics", graphics);
                    e.classList.add("graphics-" + graphics);
                }
                <?php endif; ?>

                window.LavdinDOMReady = cb => {
                    if (typeof cb === "function") {
                        const run = () => {
                            try {
                                cb();
                            } catch (err) {
                                console.error("[LavdinDOMReady]", err);
                            }
                        };
                        document.readyState === "loading" ? document.addEventListener("DOMContentLoaded", run) :
                            run();
                        window.addEventListener("lavdin:pageLoaded", run);
                    }
                };
            } catch (err) {}
        })();
    <?= AssetBuilder::minifyJs(ob_get_clean()); ?>
    </script>

    <!-- 2. PWA & Theme Integration -->
    <link rel="manifest" id="MANIFEST_LINK" href="/manifest.json" crossorigin="use-credentials">
    <link rel="shortcut icon" href="/favicon.png?v=<?= APP_VERSION; ?>"
        data-default-icon="/favicon.png?v=<?= APP_VERSION; ?>" data-badged-icon="/favicon.png?v=<?= APP_VERSION; ?>">
    <meta name="application-name" content="Lavdin">
    <meta name="apple-mobile-web-app-title" content="Lavdin">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#2563eb">

    <!-- 3. Open Graph / SEO -->
    <link rel="canonical"
        href="<?= htmlspecialchars($canonical_url ?? 'https://' . ($_SERVER['HTTP_HOST'] ?? APP_DOMAIN) . ($_SERVER['REQUEST_URI'] ?? '/'), ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:type" content="<?= htmlspecialchars($og_type ?? 'website', ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:url"
        content="<?= htmlspecialchars($og_url ?? 'https://' . ($_SERVER['HTTP_HOST'] ?? APP_DOMAIN) . ($_SERVER['REQUEST_URI'] ?? '/'), ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:title"
        content="<?= htmlspecialchars($og_title ?? $page_title ?? get_option('site_title', 'Lavdin'), ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description"
        content="<?= htmlspecialchars($og_description ?? $page_description ?? get_option('site_description', 'Moderný rezervačný systém.'), ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image"
        content="<?= htmlspecialchars($og_image ?? 'https://' . APP_DOMAIN . '/assets/images/kampan/web-schema.webp', ENT_QUOTES, 'UTF-8'); ?>">

    <!-- JSON-LD Structured Data -->
    <?php if (!empty($seo_json_ld)): ?>
    <script type="application/ld+json" <?= $armor ?>>
    <?= is_array($seo_json_ld) ? json_encode($seo_json_ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $seo_json_ld; ?>
    </script>
    <?php endif; ?>

    <!-- Google Consent Mode v2 (must be before GTM and any analytics tags) -->
    <script <?= $armor ?>>
    <?php ob_start(); ?>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }

    window.GTM = window.GTM || (function() {
        const firedEvents = new Set();

        function push(eventName, eventData = {}, deduplicateKey = null) {
            window.dataLayer = window.dataLayer || [];
            if (deduplicateKey) {
                const fullKey = eventName + '_' + deduplicateKey;
                if (firedEvents.has(fullKey)) return;
                firedEvents.add(fullKey);
            }
            window.dataLayer.push({
                event: eventName,
                ...eventData
            });
        }
        return {
            registrationSuccess: function(role, userId) {
                const eventName = role === 'company_admin' ? 'provider_registration_success' :
                    'customer_registration_success';
                push(eventName, {
                    user_id: userId
                }, 'reg_' + userId);
            },
            bookingSuccess: function(orderId, serviceName, companyName, value) {
                push('booking_success', {
                    order_id: orderId,
                    service_name: serviceName,
                    company_name: companyName,
                    value: value
                }, 'book_' + orderId);
            }
        };
    })();

    (function() {
        var consent = {
            analytics: false,
            marketing: false
        };
        try {
            var match = document.cookie.match(/(?:^|;\s*)lavdin_consent=([^;]*)/);
            if (match) {
                decodeURIComponent(match[1]).split('|').forEach(function(p) {
                    var kv = p.split(':');
                    if (kv[0] === 'analytics') consent.analytics = kv[1] === '1';
                    if (kv[0] === 'marketing') consent.marketing = kv[1] === '1';
                });
            }
        } catch (e) {}

        gtag('consent', 'default', {
            'analytics_storage': consent.analytics ? 'granted' : 'denied',
            'ad_storage': consent.marketing ? 'granted' : 'denied',
            'ad_user_data': consent.marketing ? 'granted' : 'denied',
            'ad_personalization': consent.marketing ? 'granted' : 'denied',
            'functionality_storage': 'granted',
            'security_storage': 'granted',
            'wait_for_update': 500
        });
    })();
    <?= AssetBuilder::minifyJs(ob_get_clean()); ?>
    </script>

    <?php
    // Fire customer_registration_success for Google OAuth registrations (server-side redirect flow)
    if (!empty($_SESSION['gtm_fire_customer_registration'])):
        $gtm_reg_user_id = $_SESSION['gtm_fire_customer_registration'];
        unset($_SESSION['gtm_fire_customer_registration']);
        ?>
    <script <?= $armor ?>>
    <?php ob_start(); ?>
    if (window.GTM && typeof window.GTM.registrationSuccess === 'function') {
        window.GTM.registrationSuccess('user',
            <?= json_encode($gtm_reg_user_id) ?>);
    }
    if (typeof fbq === 'function') {
        fbq('track', 'CompleteRegistration');
    }
    <?= AssetBuilder::minifyJs(ob_get_clean()); ?>
    </script>
    <?php endif; ?>

    <?php
    // Fire provider_registration_success
    if (!empty($_SESSION['gtm_fire_provider_registration'])):
        $gtm_reg_user_id = $_SESSION['gtm_fire_provider_registration'];
        unset($_SESSION['gtm_fire_provider_registration']);
        ?>
    <script <?= $armor ?>>
    <?php ob_start(); ?>
    if (window.GTM && typeof window.GTM.registrationSuccess === 'function') {
        window.GTM.registrationSuccess('company_admin',
            <?= json_encode($gtm_reg_user_id) ?>);
    }
    if (typeof fbq === 'function') {
        fbq('track', 'CompleteRegistration');
    }
    <?= AssetBuilder::minifyJs(ob_get_clean()); ?>
    </script>
    <?php endif; ?>

    <?php if ($gtm_id): ?>
    <!-- Google Tag Manager -->
    <script <?= $armor ?>>
    <?php ob_start(); ?>
        (function(w, d, s, l, i) {
            w[l] = w[l] || [];
            w[l].push({
                'gtm.start': new Date().getTime(),
                event: 'gtm.js'
            });
            var f = d.getElementsByTagName(s)[0],
                j = d.createElement(s),
                dl = l != 'dataLayer' ? '&l=' + l : '';
            j.async = true;
            j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
            f.parentNode.insertBefore(j, f);
        })(window, document, 'script', 'dataLayer',
            '<?= htmlspecialchars($gtm_id, ENT_QUOTES, 'UTF-8') ?>');
    <?= AssetBuilder::minifyJs(ob_get_clean()); ?>
    </script>
    <!-- End Google Tag Manager -->
    <?php endif; ?>

    <!-- 4. Performance & Resource Hints -->
    <!-- DNS prefetch for analytics only when consent may be given -->
    <link rel="dns-prefetch" href="https://www.clarity.ms">

    <!-- Mobile Account Panel CSS -->
    <?php View::addStyle('/assets/css/components/mobile-panel.css', 'core_components'); ?>

    <!-- Extra Head Content & Primary Scripts -->
    <?php
    if (!empty($extra_head)) {
        if (!empty($seo_json_ld)) {
            echo preg_replace('/(?:<!-- SEO Schema -->\s*)?<script type="application\/ld\+json"[^>]*>.*?<\/script>\s*/is', '', $extra_head);
        } else {
            echo $extra_head;
        }
    }

JsLoader::addVar('NONCE', defined('APP_NONCE') ? APP_NONCE : '');
JsLoader::addVar('IS_AUTH_PAGE', !empty($is_auth_page));
JsLoader::addVar('IS_TENANT_PAGE', !empty($is_tenant_page) ||
!empty($GLOBALS['is_tenant_page']) ||
!empty($is_service_detail_page));
echo JsLoader::renderPreloads();
echo JsLoader::render('main');
?>
    <!-- Accessibility Improvements -->
    <style>
    *:focus-visible {
        outline: 2px solid #2563eb !important;
        outline-offset: 2px !important;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.2) !important;
    }

    /* Global border-radius enforcement */
    :root {
        --bs-border-radius: 5px !important;
        --bs-border-radius-sm: 5px !important;
        --bs-border-radius-lg: 5px !important;
        --bs-border-radius-xl: 5px !important;
        --bs-border-radius-xxl: 5px !important;
        --bs-border-radius-2xl: 5px !important;
        --bs-border-radius-pill: 5px !important;
    }

    .rounded,
    .rounded-1,
    .rounded-2,
    .rounded-3,
    .rounded-4,
    .rounded-5,
    .rounded-pill {
        border-radius: 5px !important;
    }
    </style>
</head>