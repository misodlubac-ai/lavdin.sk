<?php

namespace App\Controllers\User;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Models\Client;
use App\Models\Media;
use App\Core\Classes\View;

use function count;
use function in_array;

/**
 * Customer Central Portal & Account Dashboard Controller
 *
 * Powers the end-customer authenticated experience, providing tabbed navigation
 * across upcoming and past reservations, purchased digital products, enrolled courses,
 * gamification XP/ranks, loyalty points balances, and bookmarked salons.
 *
 * HTTP Routing Paths:
 * - ANY /user        Main tabbed customer dashboard
 * - GET /user/order  Customer product purchase detail view
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active authenticated session
 * - Restricts access to role 'user'; automatically routes staff/admin roles to their panels
 * - CSRF token verification on reservation cancellation requests
 *
 * Downstream Dependencies:
 * - App\Models\Client: Profile data, reservations, order history, XP calculation, favorites
 * - App\Core\Classes\Database: Queries loyalty balances and order line items
 * - App\Models\Media: Resolves avatar and business banner media URLs
 * - App\Core\Classes\View: Renders 'User/index' and 'User/order'
 */
class UserIndexController
{
    /**
     * Renders customer account portal dashboard view or handles reservation cancellation.
     *
     * Supports tabbed subviews ('overview', 'reservations', 'products', 'knowledges',
     * 'gamification', 'loyalty') with selective lazy-loading of data models. Handles
     * appointment cancellation via POST with CSRF verification.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Route: /user
     * View Template: app/Views/User/index.php
     *
     * @return void
     * @throws \App\Core\Exceptions\HttpResponseException On response redirection
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Auth check
        $user_role = $_SESSION['active_role'] ?? $_SESSION['role'] ?? '';
        if (empty($user_role)) {
            session_destroy();
            header('Location: /login?error=unauthorized');
            exit;
        }

        // Redirect non-clients to their respective dashboards
        if ($user_role !== 'user') {
            $redirect_map = [
                'superadmin' => '/superadmin/',
                'company_admin' => '/admin/',
                'employee' => '/employee/'
            ];

            if (isset($redirect_map[$user_role])) {
                header('Location: ' . $redirect_map[$user_role]);
            } else {
                session_destroy();
                header('Location: /login?error=invalid_role');
            }
            exit;
        }

        $page_title = 'Môj Dashboard - Lavdin';
        $current_page = 'index';

        $view = request()->get('view') ?? 'overview';
        $is_ajax_partial = request()->has('ajax') && request()->get('ajax') == '1';
        $is_ajax_full = isset($_SERVER['HTTP_X_LAVDIN_AJAX']) && $_SERVER['HTTP_X_LAVDIN_AJAX'] === 'true';
        $is_any_ajax = $is_ajax_partial || $is_ajax_full;
        $has_dashboard_layout = true;
        $user_id = (int) $_SESSION['user_id'];

        $client = $GLOBALS['app']->get(Client::class);

        // ── 1. RESERVATIONS POST ACTION ───────────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && request()->hasPost('action') && request()->post('action') === 'cancel_reservation') {
            try {
                if (request()->hasPost('csrf_token') && verify_csrf_token(request()->post('csrf_token'))) {
                    $res_id = (int) request()->post('reservation_id');
                    if ($client->cancelReservation($res_id, $user_id)) {
                        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Rezervácia bola úspešne zrušená.'];
                    }
                    header("Location: /user/");
                    exit;
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (\Throwable $e) {
                error_log("user/index POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                error_log($e->getTraceAsString());
                $_SESSION['toast'] = ['type' => 'error', 'message' => 'Vyskytla sa chyba pri zrušení rezervácie.'];
                header("Location: /user/");
                exit;
            }
        }

        // ── 2. COMMON DATA FETCHING ───────────────────────────────────────
        $user_data = $client->getUserProfile($user_id);
        $f = $user_data['firstname'] ?? '';
        $l = $user_data['lastname'] ?? '';
        $e = $user_data['email'] ?? '';
        $avatar_path = !empty($user_data['user_profile']) ? Media::getUrl($user_data['user_profile']) : '';
        $initials = mb_strtoupper(mb_substr($f, 0, 1) . mb_substr($l, 0, 1)) ?: '?';
        $member_since = $user_data['created_at'] ? date('d.m.Y', strtotime($user_data['created_at'])) : '—';
        $p = $user_data['phone'] ?? '';

        // Profile Completeness
        $completeness_fields = [
            'Meno' => !empty($f),
            'Priezvisko' => !empty($l),
            'Email' => !empty($e),
            'Telefón' => !empty($p),
        ];
        $completeness_score = array_sum(array_values($completeness_fields));
        $completeness_pct = count($completeness_fields) > 0 ? round(($completeness_score / count($completeness_fields)) * 100) : 0;

        $greeting_data = $client->getGreeting();
        $greeting = $greeting_data['text'];
        $greeting_emoji = $greeting_data['emoji'];

        // ── 3. OPTIMIZED LAZY LOAD DATA ───────────────────────────────────
        $stats = [];
        $res_count = 0;
        $fav_count = 0;
        $completed_count = 0;
        $upcoming_count = 0;
        $gamification = null;
        $xp = 0;
        $current_rank = null;
        $next_rank = null;
        $progress = 0;
        $all_ranks = [];

        $reservations = [];
        $categorized = ['ongoing' => [], 'upcoming' => [], 'past' => [], 'cancelled' => []];
        $ongoing_res = [];
        $upcoming_res = [];
        $past_res = [];
        $cancelled_res = [];

        $pinned_companies = [];
        $recommended_companies = [];
        $favorites = [];
        $my_orders = [];
        $my_knowledges = [];
        $loyalty_balances = [];

        // Dashboard Stats & Gamification (Needed for Sidebar/Hero, unless it's a pure partial without Layout)
        if (!$is_ajax_partial || in_array($view, ['overview', 'gamification'])) {
            $stats = $client->getDashboardStats($user_id);
            $res_count = $stats['reservations'];
            $fav_count = $stats['favorites'];
            $completed_count = $stats['completed'];
            $upcoming_count = $stats['upcoming'];

            $gamification = $client->calculateXpAndRank($completed_count);
            $xp = $gamification['xp'];
            $current_rank = $gamification['current_rank'];
            $next_rank = $gamification['next_rank'];
            $progress = $gamification['progress'];
        }

        // Reservations
        if ($view === 'overview' || $view === 'reservations') {
            $reservations = $client->getReservations($user_id);
            $categorized = $client->categorizeReservations($reservations);
            $ongoing_res = $categorized['ongoing'];
            $upcoming_res = $categorized['upcoming'];
            $past_res = $categorized['past'];
            $cancelled_res = $categorized['cancelled'];
        }

        // Overview specific
        if ($view === 'overview') {
            $pinned_companies = $client->getPinnedCompanies($user_id, 6);
            $recommended_companies = $client->getRecommendedCompanies($user_id, 3);
            $favorites = $client->getFavorites($user_id, 6);
            $my_orders = $client->getUserProducts($e);
            $my_knowledges = $client->getUserKnowledges($e);
        }

        // Products
        if ($view === 'products') {
            $my_orders = $client->getUserProducts($e);
        }

        // Knowledges
        if ($view === 'knowledges') {
            $my_knowledges = $client->getUserKnowledges($e);
        }

        // Gamification
        if ($view === 'gamification') {
            $all_ranks = $client->getAllRanks();
        }

        // Loyalty
        if ($view === 'loyalty') {
            $loyalty_balances = $GLOBALS['app']->get(Database::class)->fetchAll("
                SELECT lb.*, c.name as company_name 
                FROM user_loyalty_balances lb
                JOIN companies c ON lb.company_id = c.id
                WHERE lb.user_id = ? AND lb.balance > 0
            ", [$user_id]);
        }

        if (!function_exists(__NAMESPACE__ . '\\sysImgUrl')) {
            /**
             * Resolves the primary card display image for a company profile.
             *
             * @param array<string, mixed> $row Company database row
             * @return string Fully qualified or CDN media image URL
             */
            function sysImgUrl(array $row)
            {
                $img = !empty($row['about_image_primary']) ? $row['about_image_primary']
                    : (!empty($row['banner_image']) ? $row['banner_image'] : '');

                if (empty($img)) {
                    return 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=400&q=80';
                }

                return Media::getUrl($img);
            }
        }

        JsLoader::addScript('/assets/js/modules/pages/page_user_dashboard_knowledges_tab.js');
        JsLoader::addScript('/assets/js/modules/pages/page_user_dashboard_products_tab.js');
        View::renderPage('User/index', get_defined_vars());
    }

    /**
     * Renders detailed order breakdown for customer digital product purchases.
     *
     * Validates authenticated ownership of requested order_id by customer email address,
     * joins line item products and downloadable files, and renders the order view.
     *
     * HTTP Method: GET
     * Upstream Route: /user/order
     * View Template: app/Views/User/order.php
     *
     * @return void
     */
    public function orderDetail()
    {
        // Auth check
        $user_role = $_SESSION['active_role'] ?? $_SESSION['role'] ?? '';
        if (empty($user_role) || $user_role !== 'user') {
            header('Location: /login');
            exit;
        }

        $order_id = (int) request()->get('id');
        if ($order_id <= 0) {
            header('Location: /user?view=products');
            exit;
        }

        $user_id = (int) $_SESSION['user_id'];
        $user_data = $GLOBALS['app']->get(Client::class)->getUserProfile($user_id);
        $email = $user_data['email'] ?? '';

        if (empty($email)) {
            header('Location: /user?view=products');
            exit;
        }

        $db = $GLOBALS['app']->get(Database::class);
        $order = $db->fetchRow("
            SELECT po.*, c.name as company_name 
            FROM product_orders po 
            LEFT JOIN companies c ON po.company_id = c.id 
            WHERE po.id = ? AND po.customer_email = ?
        ", [$order_id, $email]);

        if (!$order) {
            header('Location: /user?view=products');
            exit;
        }

        $items = $db->fetchAll("
            SELECT poi.*, p.name as product_name, p.product_type, p.file_url 
            FROM product_order_items poi 
            JOIN products p ON poi.product_id = p.id 
            WHERE poi.order_id = ?
        ", [$order_id]);

        $page_title = 'Detail objednávky - Lavdin';
        $current_page = 'order_detail';
        $has_dashboard_layout = true;

        View::renderPage('User/order', get_defined_vars());
    }
}
