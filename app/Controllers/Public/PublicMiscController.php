<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;
use App\Core\Exceptions\HttpResponseException;
use App\Models\Company;
use App\Services\SeoSchemaService;
use Throwable;

use function defined;
use function in_array;
use function strlen;

/**
 * Public miscellaneous utility and system page controller.
 *
 * Handles HTTP error and response code displays (401, 403, 404), authenticated
 * live chat view, public user/tenant profile view, forum full-text search,
 * dynamic XML sitemap generation, and robots.txt delivery.
 *
 * HTTP Endpoints:
 * - GET /response_code
 * - GET /chat
 * - GET /profile
 * - GET /search
 * - GET /sitemap
 * - GET /sitemap.xml
 * - GET /robots.txt
 *
 * Authorization:
 * - Public guest access for sitemap, robots, search, response_code, public profile.
 * - Authenticated session required for /chat and personal profile details.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Company model & Routing service
 * - SeoSchemaService
 * - JsLoader
 * - View::renderPage()
 */
class PublicMiscController
{
    /**
     * Renders branded HTTP response status page (401, 403, 404, voucher errors, suspensions).
     *
     * @return void
     */
    public function responseCodeView()
    {
        extract($GLOBALS, EXTR_SKIP);
        define('CONTACT_EMAIL', 'info@' . APP_DOMAIN);

        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === APP_DOMAIN) {
            header('Location: https://www.' . APP_DOMAIN . $_SERVER['REQUEST_URI'], true, 301);
            exit();
        }

        if (!isset($_SESSION['response_error_type'])) {
            header('Location: https://www.' . APP_DOMAIN . '/', true, 302);
            exit;
        }

        $type = $_SESSION['response_error_type'];
        $subdomain = $_SESSION['response_error_subdomain'] ?? null;

        unset($_SESSION['response_error_type']);
        unset($_SESSION['response_error_subdomain']);

        $mailto_insert = '<a href="mailto:' . htmlspecialchars(CONTACT_EMAIL) . '">' . htmlspecialchars(CONTACT_EMAIL) . '</a>';


        $scenarios = [
            'default' => [
                'title' => 'Stránka sa nenašla.',
                'desc' => 'Firma s touto adresou u nás nie je zatiaľ zaregistrovaná.',
                'extra_desc' => 'Skontrolujte prosím URL adresu, prípadne nás kontaktujte na '
            ],
            'bad_voucher' => [
                'title' => 'Neplatný voucher.',
                'desc' => 'Referenčný kód, ktorý ste zadali, už neexistuje alebo nikdy neexistoval.',
                'extra_desc' => 'Pokiaľ ste kód obdržali od tretej strany, dajte nám vedieť a my to vyriešime za Vás. '
            ],
            'empty_voucher' => [
                'title' => 'Voucher chýba alebo nebol zaznamenaný.',
                'desc' => 'Referenčný kód chýba.',
                'extra_desc' => 'Pokiaľ ste kód obdržali od tretej strany, dajte nám vedieť a my to vyriešime za Vás. '
            ],
            'suspended' => [
                'title' => 'Táto stránka bola pozastavená.',
                'desc' => 'Firma je pozastavená z dôvodu neuhradeného predplatného.',
                'extra_desc' => 'Ak ste majiteľom, prosím prihláste sa do administrácie a skontrolujte platbu. '
            ],
            'unauthorized' => [
                'title' => 'Nepovolený prístup.',
                'desc' => 'Pre zobrazenie tohto obsahu je potrebné prihlásenie.',
                'extra_desc' => 'Ak si myslíte, že ide o chybu, kontaktujte nás na '
            ]
        ];

        if (!isset($scenarios[$type])) {
            $type = 'default';
        }

        $company_data = null;
        if ($type === 'suspended') {
            if ($subdomain) {
                $company_data = Database::getInstance()->fetchRow("SELECT suspension_reason FROM companies WHERE subdomain = ?", [$subdomain]);
            }
        }

        match ($type) {
            'empty_voucher' => $code = 403,
            'bad_voucher' => $code = 403,
            'unauthorized' => $code = 401,
            'suspended' => $code = 403,
            default => $code = 404,
        };

        if (!headers_sent()) {
            http_response_code($code);
        }

        if (!defined('IS_401')) {
            define('IS_401', $code === 401);
        }
        if (!defined('IS_403')) {
            define('IS_403', $code === 403);
        }
        if (!defined('IS_404')) {
            define('IS_404', $code !== 401 && $code !== 403);
        }

        $content = $scenarios[$type];
        $requested_subdomain = $subdomain ?? '';
        $host = $_SERVER['HTTP_HOST'];
        $app_domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        if (empty($requested_subdomain) && $host !== $app_domain && strpos($host, ".$app_domain") !== false) {
            $requested_subdomain = explode(".$app_domain", $host)[0];
        }

        View::renderPage('Public/Error/response_code', get_defined_vars());
    }


    /**
     * Renders authenticated live chat interface based on user role.
     *
     * @return void
     */
    public function chatView()
    {
        extract($GLOBALS, EXTR_SKIP);
        if (!($is_logged_in ?? false)) {
            header("Location: /login");
            exit;
        }

        $role = strtolower(trim($_SESSION["role"] ?? "user"));

        $page_title = 'Správy - Lavdin';
        $current_page = 'chat';
        $active_user = request()->has('user_name') ? trim(htmlspecialchars(request()->get('user_name'))) : '';
        $current_me = $_SESSION['username'] ?? '';

        $is_chat_page = true;

        // Define dashboard links and layouts based on role
        $dashboard_link = match ($role) {
            "superadmin" => PANEL_URL . '/superadmin/',
            "company_admin" => PANEL_URL . '/admin/',
            "employee" => PANEL_URL . '/employee/',
            "user" => PANEL_URL . '/user/'
        };

        // Admin roles use the dashboard layout, users don't.
        if (in_array($role, ['superadmin', 'company_admin', 'employee'])) {
            $has_dashboard_layout = true;
            View::renderPage('Admin/chat', get_defined_vars());
        } else {
            View::renderPage('User/chat', get_defined_vars());
        }
    }

    /**
     * Renders public user or tenant business profile view.
     *
     * @return void
     * @throws HttpResponseException
     */
    public function profileView()
    {
        extract($GLOBALS, EXTR_SKIP);
        session_write_close();

        $viewed_user_id = request()->has('id') ? (int) request()->get('id') : 0;
        $is_logged_in = isset($_SESSION['user_id']);
        $is_profile_page = true;
        $requires_auth = true;
        $invalid_user = false;

        if ($is_logged_in) {
            $requires_auth = false;
        }

        if (!$viewed_user_id && $is_logged_in) {
            $viewed_user_id = $_SESSION['user_id'];
        }

        if (!$viewed_user_id) {
            $invalid_user = true;
        }

        if ($requires_auth && !$invalid_user) {
            $is_profile_page = false;
        }

        $is_tenant_page = false;
        $current_host = $_SERVER['HTTP_HOST'] ?? '';
        $panel_host = defined('PANEL_URL') ? parse_url(PANEL_URL, PHP_URL_HOST) : '';
        $app_domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';

        if ($current_host !== $panel_host && $current_host !== $app_domain && $current_host !== "www.$app_domain" && $current_host !== "forum.$app_domain") {
            $subdomain = explode('.', $current_host)[0];
            if (isset($GLOBALS['app'])) {
                $routing = $GLOBALS['app']->get(\App\Services\Routing::class);
                $company_data = $routing->getTenantData($subdomain);

                if ($company_data) {
                    $company_id = (int) $company_data['company_id'];
                    $company = $GLOBALS["app"]->get(Company::class)->getProfileData($company_id);
                    $is_tenant_page = true;


                    $theme_color = !empty($company['theme_color']) ? htmlspecialchars($company['theme_color']) : '';

                    // SEO & Marketing logic for tenant
                    $page_title = (!empty($company['hero_title']) ? $company['hero_title'] : $company['name']) . ' - Rezervácie';
                    $page_description = !empty($company['hero_description']) ? strip_tags($company['hero_description']) : 'Rezervujte si termín online.';

                    $og_title = $page_title;
                    $og_description = $page_description;
                    if (!empty($company['banner_image'])) {
                        $og_image = 'https://' . APP_DOMAIN . htmlspecialchars($company['banner_image']);
                    } elseif (!empty($company['about_logo'])) {
                        $og_image = 'https://' . APP_DOMAIN . htmlspecialchars($company['about_logo']);
                    }
                    $og_type = 'website';
                    $og_url = 'https://' . htmlspecialchars($subdomain) . '.' . APP_DOMAIN . '/';

                    $services = $GLOBALS["app"]->get(Company::class)->getServices($company_id) ?? [];
                    $dbHours = [];
                    try {
                        $dbHours = Database::getInstance()->fetchAll("SELECT * FROM opening_hours WHERE company_id = ? ORDER BY day_of_week", [$company_id]) ?? [];
                    } catch (Throwable $e) {
                        $dbHours = [];
                    }
                    $ratingData = [
                        'rating' => (float)($company['hero_rating'] ?? 0),
                        'count' => (int)($company['hero_reviews_count'] ?? 0)
                    ];
                    $seo_json_ld = SeoSchemaService::buildLocalBusinessSchema($company, $services, $dbHours, $ratingData);
                }
            }
        }

        $suggest_redirect = false;
        $redirect_target = '';

        if (!isset($page_title)) {
            $page_title = 'Profil Používateľa - Lavdin';
        }
        $is_profile_page = true;

        $is_own_profile = $is_logged_in && $viewed_user_id === $_SESSION['user_id'];

        $db = Database::getInstance();
        $user_gift_cards = [];
        $user_packages = [];
        if ($viewed_user_id && $is_own_profile) {
            try {
                $user_gift_cards = $db->fetchAll("
                    SELECT gc.*, c.name as company_name 
                    FROM gift_cards gc 
                    LEFT JOIN companies c ON gc.company_id = c.id 
                    WHERE gc.buyer_user_id = ? AND gc.status != 'pending_payment' 
                    ORDER BY gc.created_at DESC
                ", [$viewed_user_id]);

                $user_packages = $db->fetchAll("
                    SELECT up.*, c.name as company_name, cp.name as package_name, cp.price as package_price 
                    FROM user_packages up 
                    LEFT JOIN companies c ON up.company_id = c.id 
                    LEFT JOIN company_packages cp ON up.package_id = cp.id 
                    WHERE up.user_id = ? AND up.status != 'pending_payment' 
                    ORDER BY up.purchased_at DESC
                ", [$viewed_user_id]);

                // Lazy evaluation for package expiration
                foreach ($user_packages as &$pkg) {
                    if ($pkg['status'] === 'active' && !empty($pkg['expires_at']) && strtotime($pkg['expires_at']) < time()) {
                        $db->execute("UPDATE user_packages SET status = 'expired' WHERE id = ?", [$pkg['id']]);
                        $pkg['status'] = 'expired';
                    }
                }
                unset($pkg);
            } catch (HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
            }
        }

        $max_advance = isset($company_id) ? get_option("company_{$company_id}_max_advance", '60') : '60';

        JsLoader::addScript('/assets/js/modules/pages/page_public_miscellaneous_profile.js');
        JsLoader::addScript('/assets/js/modules/public/public_profile.js');
        View::renderPage('Public/Miscellaneous/profile', get_defined_vars());
    }


    /**
     * Searches community forum topics by keyword.
     *
     * @return void
     */
    public function searchView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $q = request()->has('q') ? trim(request()->get('q')) : '';
        $results = [];
        if (strlen($q) >= 3) {
            // Search topics
            $search_q = "%$q%";
            $results = Database::getInstance()->fetchAll("
        SELECT t.*, c.name as category_name, u.username,
               /* UPDATE 2 [FOR-004]: exclude the initial topic post from reply counts. */
               (SELECT GREATEST(COUNT(*) - 1, 0) FROM forum_posts p WHERE p.topic_id = t.id) as replies
        FROM forum_topics t
        LEFT JOIN forum_categories c ON t.category_id = c.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.title LIKE ?
        ORDER BY t.created_at DESC
        LIMIT 20
    ", [$search_q]);
        }

        $page_title = 'Vyhľadávanie: ' . htmlspecialchars($q) . ' - Fórum - Lavdin';
        $is_landing_page = true;
        View::renderPage('Public/Utility/search', get_defined_vars());
    }

    /**
     * Generates XML sitemap index and URL set for platform and tenant sites.
     *
     * @return void
     */
    public function sitemapView()
    {
        extract($GLOBALS, EXTR_SKIP);
        /**
         * Dynamic Sitemap Generator
         * Generates SEO-friendly XML sitemap for the entire Lavdin platform.
         */

        header("Content-Type: application/xml; charset=utf-8");

        $domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $baseUrl = "https://www.$domain";
        $current_host = $_SERVER['HTTP_HOST'] ?? '';

        $subdomain = '';
        if ($current_host !== $domain && $current_host !== "www.$domain" && str_ends_with($current_host, ".$domain")) {
            $subdomain = explode('.', $current_host)[0];
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        if (empty($subdomain)) {
            // Main platform sitemap
            $static_pages = [
                '/',
                '/login',
                '/register',
                '/forum/',
                '/katalog',
                '/pre-firmy'
            ];
            foreach ($static_pages as $page) {
                echo '  <url>' . PHP_EOL;
                echo "    <loc>$baseUrl$page</loc>" . PHP_EOL;
                echo '    <changefreq>weekly</changefreq>' . PHP_EOL;
                echo '    <priority>0.8</priority>' . PHP_EOL;
                echo '  </url>' . PHP_EOL;
            }
        } else {
            // Tenant sitemap
            $company = Database::getInstance()->fetchRow("SELECT id, subdomain, created_at FROM companies WHERE subdomain = ? AND subscription_status IN ('active', 'trial')", [$subdomain]);
            if ($company) {
                $tenantUrl = "https://" . $company['subdomain'] . "." . $domain;
                $lastMod = date('c', strtotime($company['created_at'] ?? 'now'));

                // Main Tenant Page
                echo '  <url>' . PHP_EOL;
                echo "    <loc>$tenantUrl/</loc>" . PHP_EOL;
                echo "    <lastmod>$lastMod</lastmod>" . PHP_EOL;
                echo '    <changefreq>daily</changefreq>' . PHP_EOL;
                echo '    <priority>1.0</priority>' . PHP_EOL;
                echo '  </url>' . PHP_EOL;

                // Tenant Services
                $services = Database::getInstance()->fetchAll("SELECT id, created_at FROM services WHERE company_id = ?", [$company['id']]);
                foreach ($services as $service) {
                    $svcLastMod = date('c', strtotime($service['created_at'] ?? $company['created_at'] ?? 'now'));
                    echo '  <url>' . PHP_EOL;
                    echo "    <loc>$tenantUrl/sluzba/" . $service['id'] . '</loc>' . PHP_EOL;
                    echo "    <lastmod>$svcLastMod</lastmod>" . PHP_EOL;
                    echo '    <changefreq>monthly</changefreq>' . PHP_EOL;
                    echo '    <priority>0.6</priority>' . PHP_EOL;
                    echo '  </url>' . PHP_EOL;
                }
            }
        }

        echo '</urlset>';
    }

    /**
     * Outputs robots.txt configuration with sitemap reference.
     *
     * @return void
     */
    public function robotsView()
    {
        header("Content-Type: text/plain; charset=utf-8");
        $domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $baseUrl = "https://www.$domain";

        echo "User-agent: *\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /superadmin/\n";
        echo "Disallow: /employee/\n";
        echo "Disallow: /user/\n";
        echo "Disallow: /api/\n";
        echo "Allow: /\n\n";

        echo "Sitemap: $baseUrl/sitemap.xml\n";
    }
}
