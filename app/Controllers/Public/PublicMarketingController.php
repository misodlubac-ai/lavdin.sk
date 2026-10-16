<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Auth;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;
use App\Models\Marketing;
use App\Services\MarketingService;

use function defined;
use function in_array;
use function is_array;

/**
 * Public marketing and landing page controller.
 *
 * Implements public landing pages, B2B campaigns, targeted marketing funnels,
 * voucher redemption redirections, and email preference/unsubscribe handling.
 *
 * HTTP Endpoints:
 * - GET /apk/
 * - GET /landing
 * - GET /pre-firmy
 * - GET /web-na-mieru
 * - GET /kampan-1
 * - GET /kampan-2
 * - GET /kampan-3
 * - GET /kampan-4
 * - ANY /newsletter_unsubscribe
 * - ANY /redeem
 * - ANY /unsubscribe
 *
 * Authorization:
 * - Public guest access allowed.
 * - Redirects logged-in users away from public landing pages to panel dashboard.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Auth (redirection helpers)
 * - Marketing model & MarketingService
 * - View::renderPage()
 */
class PublicMarketingController implements PublicMarketingControllerInterface
{
    /**
     * Redirects mobile app welcome route to panel dashboard.
     *
     * @return void
     */
    public function appWelcomeView()
    {

        header('Location: ' . PANEL_URL);
        exit;
    }

    /**
     * Renders main public marketing landing page with search, categories, and testimonials.
     *
     * @return void
     */
    public function landingView()
    {
        // Ensure landing page is only accessible via www subdomain (or base domain / localhost)
        if (isset($_SERVER['HTTP_HOST'])) {
            $current_host = $_SERVER['HTTP_HOST'];
            $app_domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
            $host_without_port = explode(':', $current_host)[0];

            $allowed_hosts = [
                "www.$app_domain",
                $app_domain,
                'localhost',
                '127.0.0.1'
            ];

            if (!in_array(needle: $host_without_port, haystack: $allowed_hosts, strict: true)) {
                $is_ajax = !empty($_SERVER['HTTP_X_LAVDIN_AJAX']) && $_SERVER['HTTP_X_LAVDIN_AJAX'] === 'true' ||
                !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower(string: $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

                if ($is_ajax) {
                    http_response_code(response_code: 401);
                    header(header: 'Content-Type: application/json; charset=UTF-8');
                    echo json_encode(value: ['error' => 'Unauthorized', 'message' => 'Session expired or not logged in.']);
                    exit;
                }

                header(header: "Location: https://www.$app_domain" . $_SERVER['REQUEST_URI']);
                exit;
            }
        }

        $is_landing_page = true;
        $is_katalog_page = true;

        $auth = new Auth(Database::getInstance());
        $auth->redirectLoggedInUser();

        $all_categories_raw = Marketing::getAllCategories();
        $all_categories = [];
        foreach ($all_categories_raw as $c) {
            if (empty($c['parent_id'])) {
                $all_categories[] = [
                    'id' => $c['id'],
                    'category' => $c['name']
                ];
            }
        }
        $search = $_GET['q'] ?? '';
        $loc = $_GET['loc'] ?? '';
        if (empty($loc)) {
            if (isset($_SESSION['user_detected_city'])) {
                $loc = $_SESSION['user_detected_city'];
            } else {
                $loc = $_SERVER['HTTP_CF_IPCITY'] ?? $_SERVER['HTTP_X_GEO_CITY'] ?? '';
                $_SESSION['user_detected_city'] = $loc;
            }
        }
        $cat = $_GET['cat'] ?? '';
        $min_rating = (float) ($_GET['rating'] ?? 0);
        $open_now = ($_GET['open'] ?? '') === 'now';
        $is_verified = !empty($_GET['verified']);
        $online_booking = !empty($_GET['booking']);
        $page_title = 'Lavdin - Rezervačný systém pre moderné podniky';
        $page_description = 'Vytvorte si vlastnú stránku s rezervačným systémom za 15 minút. Automatické pripomienky, správa zamestnancov, štatistiky. Od 1€/mesiac (prvé 3 mesiace).';



        // Fetch top katalog items ordered strictly by ranking_score, then rating, then reviews
        $top_katalog_items = Marketing::getTopKatalogItems(6);

        $og_type = 'website';
        $og_title = $page_title;
        $og_description = $page_description;
        $app_domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $og_url = "https://www.$app_domain/";
        $og_image = "https://www.$app_domain/assets/images/landing/hero_bg.png"; // Make sure this is a good image

        $top_categories = Marketing::getTopCategories(5);
        $social_proof_count = Marketing::getRecentBookingCount();
        header('X-Lavdin-Debug: landingView');
        $seo_json_ld = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'LAVDIN',
            'url' => $og_url,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => "{$og_url}search?q={search_term_string}"
                ],
                'query-input' => 'required name=search_term_string'
            ]
        ];

        View::renderPage(
            "Public/Marketing/landing",
            [
            'is_landing_page' => $is_landing_page ?? true,
            'is_katalog_page' => $is_katalog_page ?? true,
            'all_categories' => $all_categories ?? [],
            'search' => $search ?? '',
            'loc' => $loc ?? '',
            'cat' => $cat ?? '',
            'min_rating' => $min_rating ?? 0,
            'open_now' => $open_now ?? false,
            'is_verified' => $is_verified ?? false,
            'online_booking' => $online_booking ?? false,
            'page_title' => $page_title ?? '',
            'page_description' => $page_description ?? '',
            'features' => MarketingService::getFeatures(),
            'faqs' => MarketingService::getFaqs(),
            'ticker_items' => MarketingService::getTickerItems(),
            'top_katalog_items' => $top_katalog_items ?? [],
            'og_type' => $og_type ?? '',
            'og_title' => $og_title ?? '',
            'og_description' => $og_description ?? '',
            'app_domain' => $app_domain ?? '',
            'og_url' => $og_url ?? '',
            'og_image' => $og_image ?? '',
            'top_categories' => $top_categories ?? [],
            'social_proof_count' => $social_proof_count ?? 0,
            'seo_json_ld' => $seo_json_ld ?? [],
            'products' => MarketingService::getDecoupledProducts()
            ]
        );
    }

    /**
     * Renders B2B marketing landing page for businesses.
     *
     * @return void
     */
    public function b2bLandingView()
    {

        $is_b2blanding_page = true;

        // Ensure landing page is only accessible via www subdomain (or base domain / localhost)
        if (isset($_SERVER['HTTP_HOST'])) {
            $current_host = $_SERVER['HTTP_HOST'];
            $app_domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
            $host_without_port = explode(':', $current_host)[0];

            $allowed_hosts = [
                "www.$app_domain",
                $app_domain,
                'localhost',
                '127.0.0.1'
            ];

            if (!in_array($host_without_port, $allowed_hosts, true)) {
                $is_ajax = !empty($_SERVER['HTTP_X_LAVDIN_AJAX']) && $_SERVER['HTTP_X_LAVDIN_AJAX'] === 'true' || !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

                if ($is_ajax) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['error' => 'Unauthorized', 'message' => 'Session expired or not logged in.']);
                    exit;
                }

                header("Location: https://www.$app_domain" . $_SERVER['REQUEST_URI']);
                exit;
            }
        }

        $is_landing_page = true;
        $is_katalog_page = false;
        $is_b2blanding_page = true;

        $auth = new Auth(Database::getInstance());
        $auth->redirectLoggedInUser();

        $page_title = 'Lavdin pre firmy - Rezervačný systém pre moderné podniky';
        $page_description = 'Vytvorte si vlastnú stránku s rezervačným systémom za 15 minút. Automatické pripomienky, správa zamestnancov, štatistiky. Od 1€/mesiac (prvé 3 mesiace).';



        // Fetch top katalog items ordered strictly by ranking_score, then rating, then reviews
        $top_katalog_items = Marketing::getTopKatalogItems(6);

        $og_type = 'website';
        $og_title = $page_title;
        $og_description = $page_description;
        $app_domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $og_url = "https://www.$app_domain/pre-firmy";
        $og_image = "https://www.$app_domain/assets/images/sorted/banners/10.webp"; // Make sure this is a good image

        header('X-Lavdin-Debug: b2bLandingView');
        JsLoader::addScript('landing_faq_quickfix.js');

        View::renderPage(
            "Public/Marketing/b2b_landing",
            [
            'is_landing_page' => $is_landing_page ?? true,
            'is_katalog_page' => $is_katalog_page ?? false,
            'is_b2blanding_page' => $is_b2blanding_page ?? true,
            'page_title' => $page_title ?? '',
            'page_description' => $page_description ?? '',
            'features' => MarketingService::getB2BFeatures(),
            'faqs' => MarketingService::getB2BFaqs(),
            'ticker_items' => MarketingService::getB2BTickerItems(),
            'steps' => MarketingService::getB2BSteps(),
            'benefits' => MarketingService::getB2BBenefits(),
            'top_katalog_items' => $top_katalog_items ?? [],
            'og_type' => $og_type ?? '',
            'og_title' => $og_title ?? '',
            'og_description' => $og_description ?? '',
            'app_domain' => $app_domain ?? '',
            'og_url' => $og_url ?? '',
            'og_image' => $og_image ?? '',
            'products' => MarketingService::getDecoupledProducts()
            ]
        );
    }

    /**
     * Renders bespoke website ordering landing page.
     *
     * @return void
     */
    public function CustomWebsiteOrderView()
    {
        $page_title = 'Lavdin - Získajte web na mieru';
        $is_landing_page = true;
        $is_special_deals_page = true;
        View::renderPage(
            "Public/Marketing/customweborder",
            [
            'page_title' => $page_title,
            'is_landing_page' => $is_landing_page ?? false,
            'is_special_deals_page' => $is_special_deals_page ?? false
            ]
        );
    }

    /**
     * Renders campaign 1 landing page.
     *
     * @return void
     */
    public function campaign1View()
    {
        $page_title = 'Lavdin - Pridajte sa do vyhľadávača';
        $is_landing_page = true;
        $is_campaign_page = true;
        View::renderPage(
            "Public/Marketing/campaign1",
            [
            'page_title' => $page_title,
            'is_landing_page' => $is_landing_page ?? false,
            'is_campaign_page' => $is_campaign_page ?? false,
            ]
        );
    }

    /**
     * Renders campaign 2 landing page.
     *
     * @return void
     */
    public function campaign2View()
    {
        $page_title = 'Lavdin - Rezervačný systém';
        $is_landing_page = true;
        View::renderPage("Public/Marketing/campaign2", [
            'page_title' => $page_title,
            'is_landing_page' => $is_landing_page ?? false
        ]);
    }

    /**
     * Renders campaign 3 landing page.
     *
     * @return void
     */
    public function campaign3View()
    {
        $page_title = 'Lavdin - Vlastný web na mieru';
        $is_landing_page = true;
        View::renderPage(
            "Public/Marketing/campaign3",
            [
            'page_title' => $page_title,
            'is_landing_page' => $is_landing_page ?? false
            ]
        );
    }

    /**
     * Renders campaign 4 landing page.
     *
     * @return void
     */
    public function campaign4View()
    {
        $page_title = 'Lavdin - Pre freelancerov';
        $is_landing_page = true;
        View::renderPage("Public/Marketing/campaign4", [
            'page_title' => $page_title,
            'is_landing_page' => $is_landing_page ?? false
        ]);
    }

    /**
     * Handles newsletter unsubscription request with signed HMAC token.
     *
     * @return void
     */
    public function newsletterUnsubscribeView()
    {

        /**
         * Public Newsletter Unsubscribe Page
         * Allows users to unsubscribe from the newsletter via a signed link from emails.
         * No login required — uses HMAC token verification.
         */

        $emailRaw = request()->get('email');
        $tokenRaw = request()->get('token');
        $email = is_array($emailRaw) ? '' : trim((string)($emailRaw ?? ''));
        $token = is_array($tokenRaw) ? '' : trim((string)($tokenRaw ?? ''));
        $confirmed = request()->has('confirmed');
        $page_title = 'Odhlásenie z newslettera - Lavdin';

        $success = false;
        $error = false;
        $already_unsubscribed = false;

        if (empty($email) || empty($token)) {
            $error = 'Neplatný odkaz na odhlásenie. Chýba email alebo token.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Neplatný formát emailovej adresy.';
        } elseif (!Marketing::verifyNewsletterUnsubscribeToken($email, $token)) {
            $error = 'Neplatný alebo expirovaný token. Ak problém pretrváva, kontaktujte nás.';
        } elseif ($confirmed) {
            // Actually perform the unsubscribe
            $result = Marketing::unsubscribeNewsletter($email);
            if ($result) {
                $success = true;
                log_action("Newsletter - Unsubscribed", null, ["email" => $email]);
            } else {
                $already_unsubscribed = true;
            }
        }

        $masked_email = preg_replace('/(.{2})(.*)(@.*)/', '$1***$3', $email);
        View::renderPage('Public/Marketing/newsletter_unsubscribe', [
            'email' => $email ?? '',
            'token' => $token ?? '',
            'confirmed' => $confirmed ?? false,
            'page_title' => $page_title ?? '',
            'success' => $success ?? false,
            'error' => $error ?? false,
            'already_unsubscribed' => $already_unsubscribed ?? false,
            'masked_email' => $masked_email ?? ''
        ]);
    }

    /**
     * Handles promo code / campaign voucher redemption and redirects accordingly.
     *
     * @return void
     */
    public function redeemView()
    {

        define('IN_LAVDIN', true);

        $token = request()->get('token') ?? null;
        $queryString = !empty(request()->getQueryArray()) ? '?' . http_build_query(request()->getQueryArray()) : '';
        $redirectUrl = "/campaign/index$queryString";
        // 1. Guard: If no token is provided, send to specialized 404
        if (empty($token)) {
            $_SESSION['response_error_type'] = 'empty_voucher';
            header("Location: /response_code");
            exit;
        }
        // 2. Orchestrate Redirection
        if (!headers_sent()) {
            // A. Primary: Standard Header Redirect (Instant)
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Cache-Control: post-check=0, pre-check=0', false);
            header('Pragma: no-cache');
            header("Location: $redirectUrl");
            exit;
        } else {
            // B. Fallback: HTML Meta Refresh + JS (if headers already sent)
            echo "<meta http-equiv='refresh' content='0;url=" . htmlspecialchars($redirectUrl) . "'>\n";
            echo "<script" . (defined(constant_name: 'APP_ARMOR') ? APP_ARMOR : '') . ">window.location.replace('" . addslashes($redirectUrl) . "');</script>";
            exit;
        }
    }

    /**
     * Handles general email preference management and unsubscription.
     *
     * @return void
     */
    public function unsubscribeView()
    {

        /**
         * Public Unsubscribe Page
         * Allows users to manage their email marketing preferences without logging in.
         * Token-based access via email links.
         */

        $tokenRaw = request()->get('token');
        $token = is_array($tokenRaw) ? '' : trim((string)($tokenRaw ?? ''));
        $db = Database::getInstance();

        $prefs = null;
        $success_msg = null;
        $error_msg = null;

        if (!empty($token)) {
            $prefs = $db->fetchRow("SELECT * FROM email_preferences WHERE unsubscribe_token = ?", [$token]);
        }

        if (!$prefs) {
            $page_title = 'Neplatný odkaz | Lavdin';
            $error = 'Odkaz na odhlásenie nie je platný alebo vypršal. Ak problém pretrváva, kontaktujte nás.';
            View::renderPage('Public/Marketing/unsubscribe', [
                'token' => $token ?? '',
                'prefs' => $prefs ?? null,
                'success_msg' => $success_msg ?? null,
                'error_msg' => $error_msg ?? null,
                'page_title' => $page_title ?? '',
                'error' => $error ?? ''
            ]);
            return;
        }

        // Handle POST (preference update)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($token)) {
            $action = request()->post('action') ?? '';

            if ($action === 'unsubscribe_all') {
                $db->execute("UPDATE email_preferences SET unsubscribed_all = 1, pref_reminders = 0, pref_followups = 0, pref_winback = 0, pref_birthday = 0, pref_marketing = 0 WHERE unsubscribe_token = ?", [$token]);
                $success_msg = 'Boli ste úspešne odhlásení zo všetkých marketingových e-mailov.';
            } elseif ($action === 'update_prefs') {
                $pref_reminders = request()->hasPost('pref_reminders') ? 1 : 0;
                $pref_followups = request()->hasPost('pref_followups') ? 1 : 0;
                $pref_winback   = request()->hasPost('pref_winback') ? 1 : 0;
                $pref_birthday  = request()->hasPost('pref_birthday') ? 1 : 0;
                $pref_marketing = request()->hasPost('pref_marketing') ? 1 : 0;

                // If all are unchecked, set unsubscribed_all
                $all_off = !$pref_reminders && !$pref_followups && !$pref_winback && !$pref_birthday && !$pref_marketing;

                $db->execute(
                    "UPDATE email_preferences SET pref_reminders = ?, pref_followups = ?, pref_winback = ?, pref_birthday = ?, pref_marketing = ?, unsubscribed_all = ? WHERE unsubscribe_token = ?",
                    [$pref_reminders, $pref_followups, $pref_winback, $pref_birthday, $pref_marketing, $all_off ? 1 : 0, $token]
                );
                $success_msg = 'Vaše preferencie boli úspešne uložené.';
            } elseif ($action === 'resubscribe') {
                $db->execute("UPDATE email_preferences SET unsubscribed_all = 0, pref_reminders = 1, pref_followups = 1, pref_winback = 1, pref_birthday = 1, pref_marketing = 1 WHERE unsubscribe_token = ?", [$token]);
                $success_msg = 'Boli ste opäť prihlásení na odber všetkých e-mailov.';
            }

            // Reload prefs
            $prefs = $db->fetchRow("SELECT * FROM email_preferences WHERE unsubscribe_token = ?", [$token]);
        }

        $page_title = 'Nastavenia e-mailov';
        $masked_email = preg_replace('/(.{2})(.*)(@.*)/', '$1***$3', $prefs['email']);
        JsLoader::addScript('/assets/js/modules/pages/page_public_marketing_unsubscribe.js');
        View::renderPage('Public/Marketing/unsubscribe', [
            'token' => $token ?? '',
            'prefs' => $prefs ?? null,
            'success_msg' => $success_msg ?? null,
            'error_msg' => $error_msg ?? null,
            'page_title' => $page_title ?? '',
            'masked_email' => $masked_email ?? ''
        ]);
    }
}
