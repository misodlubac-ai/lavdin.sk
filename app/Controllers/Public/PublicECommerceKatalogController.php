<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;
use Throwable;

use function count;
use function defined;
use function in_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Public catalog controller for marketplace search and company profile discovery.
 *
 * Handles directory listing, full-text searching, geolocation filtering,
 * category exploration, and business profile rendering.
 *
 * HTTP Endpoints:
 * - GET /katalog
 * - GET /produkty
 * - GET /kurzy
 * - GET /sluzby
 * - GET /podnik/{slug}
 *
 * Authorization:
 * - Public guest access allowed.
 * - Redirects logged-in users to PANEL_URL /katalog if requested on main domain.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - SearchEngine (Elastic/SQL catalog query handler)
 * - RequestContext / SessionContext
 * - View::renderPage()
 */
class PublicECommerceKatalogController extends \App\Core\Classes\BaseController
{
    /**
     * Renders or returns JSON results for the marketplace business/services catalog.
     *
     * @return void
     * @throws Throwable If database query encounters unhandled exception
     */
    public function index(): void
    {
        $requestContext = $this->container->get(class: \App\Core\Classes\RequestContext::class);
        $sessionContext = $this->container->get(class: \App\Core\Classes\SessionContext::class);

        $current_subdomain = $requestContext->getCurrentSubdomain();
        $is_root_index = $requestContext->isRootIndex();
        $is_logged_in = $sessionContext->isLoggedIn;
        $role = $sessionContext->role;
        $is_admin = $sessionContext->isAdmin;
        $is_superadmin_page = $sessionContext->isSuperadmin;

        // Redirect logged-in users from main domain to the panel's katalog
        if ((!$is_root_index) && $is_logged_in) {
            if ((!$current_subdomain) && $current_subdomain !== PANEL_URL) {
                $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
                header(header: 'Location: ' . PANEL_URL . '/katalog' . $query);
                exit;
            }
        }

        $page_title = 'Katalóg podnikov - Lavdin';
        $is_katalog_page = true;

        // Fetch all categories for the filter chips
        $all_categories_raw = Database::getInstance()->fetchAll(sql: "SELECT id, name FROM business_categories WHERE parent_id IS NULL ORDER BY name ASC");
        $all_categories = [];

        foreach ($all_categories_raw as $c) {
            $all_categories[] = [
                'id' => $c['id'],
                'category' => $c['name']
            ];
        }

        // Filtering Logic
        $search = trim(request()->get('q') ?? '');
        $cat = trim(request()->getAttribute('category') ?? request()->get('cat') ?? 'any');
        if ($cat === 'all' || empty($cat) || strtolower($cat) === 'vsetko') {
            $cat = 'any';
        }
        $loc = trim(request()->getAttribute('city') ?? request()->get('loc') ?? '');

        if ($cat === 'any' && !empty($loc) && empty(request()->getAttribute('category'))) {
            $locSlug = function_exists('mb_strtolower') ? mb_strtolower($loc, 'UTF-8') : strtolower($loc);
            foreach ($all_categories_raw as $c) {
                $cClean = function_exists('mb_strtolower') ? mb_strtolower($c['name'], 'UTF-8') : strtolower($c['name']);
                $cClean = str_replace(
                    ['á','ä','č','ď','é','í','ľ','ĺ','ň','ó','ô','ŕ','š','ť','ú','ý','ž',' '],
                    ['a','a','c','d','e','i','l','l','n','o','o','r','s','t','u','y','z','-'],
                    $cClean
                );

                if ($cClean === $locSlug) {
                    $cat = $loc;
                    $loc = '';
                    break;
                }
            }
        }
        $subcat = trim(request()->get('subcat') ?? '');
        $sort = request()->get('sort') ?? 'relevance';
        $open_now = request()->has('open') && in_array((string) request()->get('open'), ['now', '1', 'true'], true);

        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_contains($uri, '/produkty')) {
            $filter_type = 'products';
            $base_title = 'Katalóg produktov';
        } elseif (str_contains($uri, '/kurzy')) {
            $filter_type = 'courses';
            $base_title = 'Katalóg kurzov';
        } elseif (str_contains($uri, '/sluzby')) {
            $filter_type = 'services';
            $base_title = 'Katalóg služieb';
        } else {
            $filter_type = trim(request()->get('type') ?? 'all');
            $base_title = 'Katalóg podnikov';
        }

        $page_title = $base_title;
        if ($cat !== 'any') {
            $page_title = ucfirst(str_replace('-', ' ', $cat)) . ' - ' . $page_title;
        }
        if (!empty($loc)) {
            $page_title .= ' v meste ' . ucfirst(str_replace('-', ' ', $loc));
        }
        $page_title .= ' - Lavdin';

        $page_description = "Nájdite najlepšie služby v kategórii " . ($cat !== 'any' ? ucfirst(str_replace('-', ' ', $cat)) : 'všetky kategórie');
        if (!empty($loc)) {
            $page_description .= " v meste " . ucfirst(str_replace('-', ' ', $loc));
        }
        $page_description .= " na platforme Lavdin.";
        $og_title = $page_title;
        $og_description = $page_description;

        $min_rating = (float) (request()->get('rating') ?? 0.0);
        $online_booking = request()->has('booking') && in_array((string) request()->get('booking'), ['1', 'true', 'yes'], true);
        $is_verified = request()->has('verified') && in_array((string) request()->get('verified'), ['1', 'true', 'yes'], true);
        $subcategory = $subcat;
        $expanded_keywords = [];

        // Pagination Logic
        $page = request()->has('page') ? (int) request()->get('page') : 1;
        if ($page < 1) {
            $page = 1;
        }
        $limit = (int) get_option('katalog_items_per_page', 12);
        if ($limit < 1) {
            $limit = 12;
        }
        $offset = ($page - 1) * $limit;

        // Search Engine
        $user_lat = request()->has('lat') && is_numeric(request()->get('lat')) ? (float) request()->get('lat') : null;
        $user_lng = request()->has('lng') && is_numeric(request()->get('lng')) ? (float) request()->get('lng') : null;

        $effective_category = $cat;
        $effective_subcategory = $subcategory;

        $filters = [
            'q' => $search,
            'city' => $loc,
            'radius' => 50,
            'category' => $effective_category,
            'subcategory' => $effective_subcategory,
            'expanded_keywords' => $expanded_keywords,
            'user_lat' => $user_lat,
            'user_lng' => $user_lng,
            'sort' => $sort,
            'min_rating' => $min_rating,
            'type' => $filter_type,
            'open_now' => $open_now,
            'is_verified' => $is_verified,
            'online_booking' => $online_booking
        ];

        $searchEngine = new \App\Core\Classes\SearchEngine();
        $companies = $searchEngine->search($filters, $limit, $offset);

        // Fetch employee counts for each company to show the booking button
        if (!empty($companies)) {
            $cIds = array_column($companies, 'id');
            $inClause = implode(',', array_map('intval', $cIds));
            try {
                $db = Database::getInstance();
                $empCounts = $db->fetchAll("SELECT company_id, COUNT(*) as cnt FROM employees WHERE company_id IN ($inClause) GROUP BY company_id");

                $ecMap = [];
                foreach ($empCounts as $ec) {
                    $ecMap[$ec['company_id']] = $ec['cnt'];
                }

                foreach ($companies as &$comp) {
                    $comp['emp_count'] = $ecMap[$comp['id']] ?? 0;
                }
                unset($comp);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
            }
        }

        $total_items = $searchEngine->getTotalCount($filters);
        $total_pages = ceil($total_items / $limit);
        if ($total_pages < 1) {
            $total_pages = 1;
        }

        $allow_guest = true;
        $has_dashboard_layout = true;
        $current_page = 'katalog';

        if (request()->has('ajax') && request()->get('ajax') === '1') {
            header('Content-Type: application/json');
            echo json_encode([
                'companies' => $companies,
                'total_items' => $total_items,
                'total_pages' => $total_pages,
                'page' => $page,
                'search' => $search,
                'loc' => $loc,
                'cat' => $cat
            ]);
            exit;
        }

        JsLoader::addScript('katalog_icons.js');
        JsLoader::addScript('/assets/js/modules/pages/page_modals_public_lead_magnet_modals.js');
        View::renderPage('Public/ECommerce/katalog', get_defined_vars());
    }

    /**
     * Dedicated Marketplace Profile view on lavdin.sk/podnik/{slug}
     */
    public function companyProfileView(): void
    {
        $requestContext = $this->container->get(\App\Core\Classes\RequestContext::class);
        $sessionContext = $this->container->get(\App\Core\Classes\SessionContext::class);

        $slug = trim((string) (request()->getAttribute('slug') ?? request()->get('slug') ?? ''));
        if (empty($slug)) {
            header('Location: /katalog');
            exit;
        }

        $db = Database::getInstance();
        $company = $db->fetchRow("
            SELECT c.*, 
                   cp.hero_title, cp.hero_badge, cp.hero_description, cp.hero_rating, cp.hero_reviews_count,
                   cp.about_title, cp.about_subtitle, cp.about_label, cp.about_text, cp.about_text_2, cp.about_title_2,
                   cp.about_highlight, cp.about_logo, cp.about_image_primary, cp.about_image_secondary,
                   cp.contact_phone, cp.contact_email, cp.contact_address, cp.contact_hours,
                   cp.social_instagram, cp.social_facebook, cp.social_tiktok, cp.social_web,
                   cp.banner_image,
                   bc.name as category_name
            FROM companies c
            LEFT JOIN company_profile cp ON c.id = cp.company_id
            LEFT JOIN business_categories bc ON c.category_id = bc.id
            WHERE c.subdomain = ?
        ", [$slug]);

        if (!$company) {
            http_response_code(404);
            $page_title = 'Podnik nenájdený - Lavdin';
            View::renderPage('Public/Error/response_code', [
                'response_code' => 404,
                'page_title' => $page_title,
                'content' => [
                    'title' => 'Podnik nenájdený',
                    'desc' => 'Hľadaný podnik neexistuje alebo zatiaľ nie je zaregistrovaný.',
                    'extra_desc' => 'Skontrolujte prosím zadanú URL adresu alebo sa vráťte do katalógu.'
                ]
            ]);
            exit;
        }

        $company_id = (int) $company['id'];

        // Verify catalog listing is allowed/active for this business
        if (function_exists('company_has_module') && !company_has_module($company_id, 'catalog_listing')) {
            http_response_code(404);
            $page_title = 'Podnik nie je zverejnený v katalógu';
            View::renderPage('Public/Error/response_code', [
                'response_code' => 404,
                'page_title' => $page_title,
                'content' => [
                    'title' => 'Podnik nie je zverejnený v katalógu',
                    'desc' => 'Tento podnik momentálne nemá aktívny profil v katalógu.',
                    'extra_desc' => 'Prejdite späť do katalógu a preskúmajte ďalšie ponuky.'
                ]
            ]);
            exit;
        }

        // Product flags
        $has_booking = function_exists('company_has_module') ? company_has_module($company_id, 'booking') : true;
        $has_website = function_exists('company_has_module') ? company_has_module($company_id, 'website') : true;

        // Fetch services grouped by category
        $services_raw = [];
        try {
            $services_raw = $db->fetchAll("
                SELECT s.*, COALESCE(c.name, 'Základné služby') as category_name
                FROM services s
                LEFT JOIN categories c ON s.category_id = c.id
                WHERE s.company_id = ? AND (s.is_active = 1 OR s.is_active IS NULL)
                ORDER BY c.name ASC, s.name ASC
            ", [$company_id]);
        } catch (Throwable $e) {
            error_log("Error fetching services for profile: " . $e->getMessage());
            $services_raw = [];
        }

        $services_by_cat = [];
        foreach ($services_raw as $srv) {
            $catName = !empty($srv['category_name']) ? (string)$srv['category_name'] : 'Služby';
            if (!isset($services_by_cat[$catName])) {
                $services_by_cat[$catName] = [];
            }
            $services_by_cat[$catName][] = $srv;
        }

        // Fetch opening hours
        $hours_raw = [];
        try {
            $hours_raw = $db->fetchAll("
                SELECT * FROM opening_hours 
                WHERE company_id = ? 
                ORDER BY day_of_week ASC
            ", [$company_id]);
        } catch (Throwable $e) {
            error_log("Error fetching opening hours for profile: " . $e->getMessage());
            $hours_raw = [];
        }

        // Days mapping in Slovak
        $dayNames = [
            1 => 'Pondelok',
            2 => 'Utorok',
            3 => 'Streda',
            4 => 'Štvrtok',
            5 => 'Piatok',
            6 => 'Sobota',
            7 => 'Nedeľa'
        ];

        $todayDow = (int) date('N');
        $currentTime = date('H:i:s');
        $is_open_now = false;
        $todayHoursText = 'Zatvorené';

        $opening_hours = [];
        foreach ($hours_raw as $hr) {
            $dow = (int) $hr['day_of_week'];
            $opening_hours[$dow] = $hr;
            if ($dow === $todayDow) {
                if (empty($hr['is_closed']) && !empty($hr['open_time']) && !empty($hr['close_time'])) {
                    $openStr = substr((string)$hr['open_time'], 0, 5);
                    $closeStr = substr((string)$hr['close_time'], 0, 5);
                    $todayHoursText = "$openStr - $closeStr";
                    if ($currentTime >= $hr['open_time'] && $currentTime <= $hr['close_time']) {
                        $is_open_now = true;
                    }
                }
            }
        }

        // Fetch gallery images
        $gallery = [];
        try {
            $gallery = $db->fetchAll("
                SELECT image_path, title 
                FROM company_gallery 
                WHERE company_id = ? 
                ORDER BY order_num ASC
            ", [$company_id]);
        } catch (Throwable $e) {
            error_log("Error fetching gallery for profile: " . $e->getMessage());
            $gallery = [];
        }

        // Fetch reviews
        $reviews = [];
        try {
            $reviews = $db->fetchAll("
                SELECT r.*, u.firstname, u.lastname
                FROM company_reviews r
                LEFT JOIN users u ON r.user_id = u.id
                WHERE r.company_id = ?
                ORDER BY r.created_at DESC 
                LIMIT 50
            ", [$company_id]);
        } catch (Throwable $e) {
            error_log("Error fetching reviews for profile: " . $e->getMessage());
            $reviews = [];
        }

        // Fetch team members
        $team = [];
        try {
            $team = $db->fetchAll("
                SELECT id, CONCAT(COALESCE(firstname, ''), ' ', COALESCE(lastname, '')) as name, position, profile_image as avatar 
                FROM employees 
                WHERE company_id = ? AND is_active = 1
            ", [$company_id]);
        } catch (Throwable $e) {
            error_log("Error fetching team for profile: " . $e->getMessage());
            $team = [];
        }

        $page_title = (!empty($company['name']) ?

        htmlspecialchars((string)$company['name']) :
        'Profil podniku') . ' - Katalóg Lavdin';
        $meta_description = !empty($company['hero_description']) ?
        substr(
            strip_tags((string)$company['hero_description']),
            0,
            160
        ) : 'Prezrite si ponuku služieb, otváracie hodiny a recenzie podniku ' .
         htmlspecialchars((string)($company['name'] ?? ''));

        $allow_guest = true;
        $current_page = 'katalog_profile';
        $compName = e($company['name'] ?? 'Podnik');
        $catName = e($company['category_name'] ?? 'Služby');
        $city = e($company['city'] ?? '');
        $address = e($company['contact_address'] ?? (($company['street'] ?? '') . ($city ? ", $city" : '')));
        $phone = e($company['contact_phone'] ?? ($company['phone'] ?? ''));
        $email = e($company['contact_email'] ?? ($company['email'] ?? ''));
        $website = e($company['social_web'] ?? '');
        $subdomainUrl = 'https://' . urlencode((string)$slug) . '.' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk');
        $logo = !empty($company['about_logo']) ? $company['about_logo'] : (!empty($company['banner_image']) ? $company['banner_image'] : '/assets/img/default-company.png');
        $banner = !empty($company['banner_image']) ? $company['banner_image'] : null;
        $rating = (float) ($company['hero_rating'] ?? 5.0);
        $reviewsCount = (int) ($company['hero_reviews_count'] ?? count($reviews));
        $totalReviewsCount = max($reviewsCount, count($reviews));

        if ($reviewsCount === 0 && !empty($reviews)) {
            $reviewsCount = count($reviews);
        }

        if (!empty($reviews) && (empty($company['hero_rating']) || (float)$company['hero_rating'] <= 0)) {
            $rating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
        }

        JsLoader::addScript('lavdin_reviews.js');
        View::renderPage('Public/ECommerce/company_profile', get_defined_vars());
    }
}
