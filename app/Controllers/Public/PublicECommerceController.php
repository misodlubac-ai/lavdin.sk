<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Auth;
use App\Core\Exceptions\HttpResponseException;
use App\Core\Http\Request;
use App\Core\Mail;
use App\Models\Company;
use App\Models\Media;
use App\Services\LoyaltyService;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use Throwable;
use App\Core\Classes\View;

use function count;
use function defined;

/**
 * Public E-Commerce, Multi-Step Appointment Booking & Payment Verification Controller
 *
 * Powers the customer-facing booking engine, embedding interactive service selection,
 * real-time calendar availability, appointment confirmations, Stripe payment verification,
 * and standalone embeddable booking widgets.
 *
 * HTTP Routing Paths:
 * - ANY /booking, /book, /rezervacia, /book/{slug}, /rezervacia/{slug}  Public booking wizard
 * - GET /confirmation                                                 Appointment booking confirmation
 * - GET /purchase_success                                             Conversion tracking landing
 * - GET /service_detail, /sluzba/{id}                                 Public service detail overview
 * - ANY /verify_payment                                               Stripe return & session verification
 * - GET /widget/booking, /widgets/booking                             Embeddable calendar booking widget
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Public guest and customer access
 * - Validates tenant active modules ('booking', 'catalog_listing')
 * - Resolves tenant context from URL slug, query param, or multi-tenant subdomain
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries companies, services, appointments, orders, categories
 * - App\Models\Company: Resolves tenant company profile data
 * - App\Models\Media: Resolves service and business image URLs
 * - App\Services\LoyaltyService: Applies customer points discounts
 * - App\Core\Classes\View: Renders 'Public/ECommerce/*' views
 * - App\Core\Classes\JsLoader: Injects frontend booking scripts and confetti effects
 */
class PublicECommerceController
{
    /**
     * Renders the interactive multi-step appointment booking wizard.
     *
     * Resolves company ID from slug or subdomain, validates 'booking' module enablement,
     * queries available services and active employees, enqueues calendar UI scripts,
     * and renders the booking wizard template.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Routes: /booking, /book, /rezervacia, /book/{slug}, /rezervacia/{slug}
     * View Template: app/Views/Public/ECommerce/booking.php
     *
     * @param string|null $slug Optional company subdomain slug from route path
     * @return void
     */
    public function bookingView(?string $slug = null)
    {
        extract($GLOBALS, EXTR_SKIP);
        require_once dirname(__DIR__, 3) . '/app/Core/init.php';


        /** @var bool $is_logged_in */
        /** @var bool $is_subdomain */
        /** @var string $current_subdomain */
        /** @var string $extra_head */
        /** @var string $extra_footer */

        $page_title = 'Rezervácia Termínu';
        $extra_head = '';

        // Accept slug route attribute (/book/{slug}, /rezervacia/{slug}), ?company=, ?company_id=, or fallback to current subdomain
        $slug_attr = $slug ?? request()->getAttribute('slug') ?? request()->get('slug');
        $company_ref = $slug_attr ?? request()->get('company') ?? request()->get('company_id') ?? (!empty($is_subdomain) ? ($current_subdomain ?? null) : null);

        $preselected_company = null;
        $company_subdomain = null;
        if ($company_ref) {
            if (is_numeric($company_ref)) {
                $preselected_company = (int) $company_ref;
                $company_subdomain = Database::getInstance()->fetchValue("SELECT subdomain FROM companies WHERE id = ?", [$preselected_company]);
            } else {
                $compRow = Database::getInstance()->fetchRow("SELECT id, subdomain FROM companies WHERE subdomain = ?", [$company_ref]);
                if ($compRow) {
                    $preselected_company = (int) $compRow['id'];
                    $company_subdomain = (string) $compRow['subdomain'];
                }
            }
        }

        if (!$preselected_company) {
            header('Location: /katalog');
            exit;
        }

        // Validate that booking module is active. If not, redirect to /podnik/{slug} or website
        if (function_exists('company_has_module') && !company_has_module($preselected_company, 'booking')) {
            $redirect_slug = $company_subdomain ?: $company_ref;
            if ($redirect_slug) {
                if (company_has_module($preselected_company, 'catalog_listing')) {
                    header('Location: /podnik/' . urlencode((string) $redirect_slug));
                } elseif (company_has_module($preselected_company, 'website')) {
                    $mainDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
                    $protocol = defined('APP_PROTOCOL') ? APP_PROTOCOL : 'https://';
                    header("Location: {$protocol}" . urlencode((string) $redirect_slug) . ".{$mainDomain}");
                } else {
                    header('Location: /katalog');
                }
            } else {
                header('Location: /katalog');
            }
            exit;
        }

        $companyStatus = Database::getInstance()->fetchValue("SELECT u.account_status FROM users u JOIN companies c ON u.id = c.owner_id WHERE c.id = ?", [$preselected_company]);
        if ($companyStatus === 'pending_deletion') {
            header('Location: /?error=company_deleted');
            exit;
        }

        global $is_booking_page;
        $is_booking_page = true;
        $GLOBALS['is_booking_page'] = true;

        try {
            if ($preselected_company) {
                $session_id = session_id() ?: '';
                Database::getInstance()->query("INSERT INTO tenant_page_views (company_id, session_id, type) VALUES (?, ?, 'view')", [$preselected_company, $session_id]);
            }
        } catch (\Exception $e) {
        }

        $preselected_service = (int) (request()->get('service') ?? request()->get('service_id') ?? 0) ?: null;
        $preselected_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', request()->get('date') ?? '') ? request()->get('date') : null;

        $is_embedded = request()->has('in_iframe') || request()->has('embed');
        if ($is_embedded) {
            $nonce = defined('APP_ARMOR') ? ' ' . APP_ARMOR : '';
            $extra_head .= "<style{$nonce}> .header { display: none !important; } body, .main-content, .main-content-no-padding-top { padding-top: 0 !important; margin-top: 0 !important; } </style>";
            $is_logged_in = false; // Spoof guest mode for widgets to prevent tracking and unwanted nav
        }

        if (!empty($is_ajax)) {
            require_once dirname(__DIR__, 2) . '/Core/Classes/JsLoader.php';
            $extra_head .= JsLoader::render('main');
        }

        $max_advance = get_option("company_{$preselected_company}_max_advance", '60');
        $booking_mode = get_option("company_{$preselected_company}_booking_mode", 'full');

        $employee_count = (int) Database::getInstance()->fetchValue("
            SELECT COUNT(DISTINCT e.id) 
            FROM employees e 
            JOIN employee_services es ON e.id = es.employee_id 
            WHERE e.company_id = ?
        ", [$preselected_company]);

        $has_no_employees = $booking_mode === 'inquiry' || $booking_mode === 'full' && $employee_count === 0;
        JsLoader::addVar('bookingMode', $booking_mode);

        $inquiry_success = false;
        $inquiry_error = '';

        if ($has_no_employees && $_SERVER['REQUEST_METHOD'] === 'POST' && request()->post('action') === 'inquiry') {
            $token = request()->post('csrf_token');
            if (empty($token) || !verify_csrf_token($token)) {
                $inquiry_error = 'Neplatný bezpečnostný token. Skúste to znova.';
            } else {
                $name = trim(request()->post('name', ''));
                $email = trim(request()->post('email', ''));
                $phone = trim(request()->post('phone', ''));
                $message = trim(request()->post('message', ''));

                if (!$name || !$email || !$message) {
                    $inquiry_error = 'Vyplňte všetky povinné polia.';
                } else {
                    $compEmail = Database::getInstance()->fetchValue(
                        "SELECT contact_email FROM company_profile WHERE company_id = ?",
                        [$preselected_company]
                    );
                    if (!$compEmail) {
                        $compEmail = Database::getInstance()->fetchValue(
                            "SELECT email FROM companies WHERE id = ?",
                            [$preselected_company]
                        );
                    }
                    if ($compEmail) {
                        $subject = "Nová správa z rezervačného formulára od: $name";
                        $reason = $booking_mode === 'inquiry' ? 'Zákazník využil dopytový formulár' : 'spoločnosť momentálne nemá priradených zamestnancov k službám';
                        $body = "Máte novú správu ($reason):<br><br><strong>Meno:</strong> " . htmlspecialchars($name) . "<br><strong>Email:</strong> " . htmlspecialchars($email) . "<br><strong>Telefón:</strong> " . htmlspecialchars($phone) . "<br><br><strong>Správa:</strong><br>" . nl2br(htmlspecialchars($message));
                        Mail::send($compEmail, $subject, $body);
                    }
                    $inquiry_success = true;
                }
            }
        }

        JsLoader::addScript('https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js');
        View::renderPage("Public/ECommerce/booking", get_defined_vars());
    }

    /**
     * Renders appointment booking confirmation view.
     *
     * Validates order_ids from query parameters, queries associated appointment records,
     * specialist names, and add-on items, calculates total price, and renders confirmation.
     *
     * HTTP Method: GET
     * Upstream Route: /confirmation
     * View Template: app/Views/Public/ECommerce/confirmation.php
     *
     * @return void
     */
    public function confirmationView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $order_ids_raw = request()->get('order_id') ?? request()->get('id') ?? '';
        $order_ids = array_filter(array_map('intval', explode(',', $order_ids_raw)));

        if (empty($order_ids)) {
            $page_title = "Rezervácia Potvrdená - Lavdin";
            require_once dirname(__DIR__, 2) . '/Views/Layout/core/head.php';
            echo '<div class="container mt-5"><h2>No order ID provided.</h2></div>';
            exit;
        }

        error_log("Confirmation - Raw IDs: $order_ids_raw");
        error_log("Confirmation - Order IDs: " . json_encode($order_ids));

        // Fetch all orders
        $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
        $types = str_repeat('i', count($order_ids));

        $sql_orders = "
SELECT o.*, s.name as service_name, s.price as service_price, s.duration as service_duration, c.name as company_name, c.subdomain
FROM orders o
JOIN services s ON o.service_id = s.id
JOIN companies c ON o.company_id = c.id
WHERE o.id IN ($placeholders)";
        $orders_list = Database::getInstance()->fetchAll($sql_orders, $order_ids);

        error_log("Confirmation - Orders count: " . count($orders_list));

        if (empty($orders_list)) {
            error_log("Confirmation - REDIRECTING to / because orders_list is empty");
            header("Location: /");
            exit;
        }

        // Fetch all appointments for these orders
        $sql_apps = "SELECT a.*, e.firstname as emp_firstname, e.lastname as emp_lastname
             FROM appointments a
             LEFT JOIN employees e ON a.employee_id = e.id
             WHERE a.order_id IN ($placeholders)";
        $all_appointments = Database::getInstance()->fetchAll($sql_apps, $order_ids);

        // Map appointments to orders for easy display
        $order_appointments = [];
        foreach ($all_appointments as $appointment_row) {
            $order_appointments[$appointment_row['order_id']] = $appointment_row;
        }

        $total_price_all = 0;
        foreach ($orders_list as &$ord) {
            $ord_total = (float) $ord['service_price'];
            $a_ids = !empty($ord['addon_ids']) ? explode(',', $ord['addon_ids']) : [];
            $ord['addons_details'] = [];
            if (!empty($a_ids)) {
                $aph = implode(',', array_fill(0, count($a_ids), '?'));
                $atyp = str_repeat('i', count($a_ids));
                $a_list = Database::getInstance()->fetchAll("SELECT name, price, duration FROM services WHERE id IN ($aph)", $a_ids);
                foreach ($a_list as $al) {
                    $ord_total += (float) $al['price'];
                    $ord['addons_details'][] = $al;
                }
            }
            $ord['total_calculated'] = $ord_total;
            $total_price_all += $ord_total;
        }
        unset($ord);

        // Prepare details for the first order (or single order) AFTER calculations
        $order = $orders_list[0];
        $order_id = $order['id'];
        $total_price = $order['total_calculated'];
        $addons = $order['addons_details'];

        $page_title = count($orders_list) > 1 ? "Rezervácie Potvrdené - Lavdin" : "Rezervácia Potvrdená - Lavdin";
        $force_tracking_load = true; // Force Google Ads conversion scripts to load immediately
        View::renderPage('Public/ECommerce/confirmation', get_defined_vars());
    }

    /**
     * Renders dedicated public conversion landing page for Google Ads / Analytics.
     *
     * Validates Stripe checkout session ID and presents confirmation message with conversion tracking tag.
     *
     * HTTP Method: GET
     * Upstream Route: /purchase_success
     * View Template: app/Views/Public/ECommerce/purchase_success.php
     *
     * @return void
     */
    public function purchaseSuccessView()
    {
        extract($GLOBALS, EXTR_SKIP);
        /**
         * app/public/purchase_success.php
         * Dedicated, public-facing conversion success page for Google Ads / Google Analytics
         * to track platform subscription / company registration purchases.
         *
         * Accessible without strict authentication so search/ads engines can verify the conversion tag.
         */

        $session_id = request()->get('session_id') ?? '';

        if (empty($session_id)) {
            exit('Prístup zamietnutý');
        }

        $stripe_secret = get_stripe_config_val('stripe_secret_key');
        $company_name = 'Vaša firma';
        $plan_name = 'Prémiové predplatné (Neznáme)';
        $plan_price = '0.00';

        // Handle mock payment sessions (testing mode)
        $is_mock = filter_var(get_stripe_config_val('stripe_mock_payment') ?: get_stripe_config_val('STRIPE_MOCK_PAYMENT'), FILTER_VALIDATE_BOOLEAN);
        $is_mock_session = str_starts_with($session_id, 'mock_sess_');

        if ($is_mock && $is_mock_session) {
            // Extract company_id from mock session format: mock_sess_{company_id}_{uniqid}
            $parts = explode('_', $session_id);
            $mock_company_id = isset($parts[2]) ? (int) $parts[2] : 0;
            if ($mock_company_id > 0) {
                if (function_exists('company_set_modules')) {
                    company_set_modules($mock_company_id, ['website' => true]);
                }
                $companyData = Database::getInstance()->fetchRow("SELECT name, billing_plan FROM companies WHERE id = ?", [$mock_company_id]);
                if ($companyData) {
                    if (!empty($companyData['name'])) {
                        $company_name = $companyData['name'];
                    }
                    if (!empty($companyData['billing_plan'])) {
                        $planData = \App\Core\Plans::getPlan($companyData['billing_plan']);
                        if ($planData) {
                            $plan_name = 'Prémiové predplatné (' . strtoupper($planData['name']) . ')';
                            $plan_price = number_format((float)$planData['price'], 2, '.', '');
                        }
                    }
                }
            }
        } elseif ($stripe_secret) {
            $is_valid = false;
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions/" . urlencode($session_id));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, "$stripe_secret:");

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($http_code === 200) {
                $session_data = json_decode($response, true);
                $payment_status = $session_data['payment_status'] ?? '';
                if ($payment_status === 'paid' || $payment_status === 'no_payment_required') {
                    $is_valid = true;

                    // Dynamically resolve customer's company name from client_reference_id
                    if (!empty($session_data['client_reference_id'])) {
                        $ref_company_id = (int) $session_data['client_reference_id'];
                        $bought_plan = !empty($session_data['metadata']['plan']) ? (string) $session_data['metadata']['plan'] : null;
                        $stripe_cust = !empty($session_data['customer']) ? (string) $session_data['customer'] : null;
                        $stripe_sub = !empty($session_data['subscription']) ? (string) $session_data['subscription'] : null;

                        $update_sql = "UPDATE companies SET subscription_status = 'active', trial_ends_at = NULL, manual_tier_ends_at = NULL";
                        $update_params = [];
                        if ($bought_plan) {
                            $update_sql .= ", billing_plan = ?";
                            $update_params[] = $bought_plan;
                        }
                        if ($stripe_cust) {
                            $update_sql .= ", stripe_customer_id = ?";
                            $update_params[] = $stripe_cust;
                        }
                        if ($stripe_sub) {
                            $update_sql .= ", stripe_subscription_id = ?";
                            $update_params[] = $stripe_sub;
                        }
                        $update_sql .= " WHERE id = ?";
                        $update_params[] = $ref_company_id;

                        try {
                            Database::getInstance()->execute($update_sql, $update_params);
                            if (function_exists('company_set_modules')) {
                                company_set_modules($ref_company_id, ['website' => true]);
                            }
                        } catch (Throwable $e) {
                            error_log("Failed activating subscription for company $ref_company_id: " . $e->getMessage());
                        }

                        $companyData = Database::getInstance()->fetchRow("SELECT name, billing_plan FROM companies WHERE id = ?", [$ref_company_id]);
                        if ($companyData) {
                            if (!empty($companyData['name'])) {
                                $company_name = $companyData['name'];
                            }
                            if (!empty($companyData['billing_plan']) && empty($session_data['metadata']['plan'])) {
                                $planData = \App\Core\Plans::getPlan($companyData['billing_plan']);
                                if ($planData) {
                                    $plan_name = 'Prémiové predplatné (' . strtoupper($planData['name']) . ')';
                                    $plan_price = number_format((float)$planData['price'], 2, '.', '');
                                }
                            }
                        }
                    }

                    if (!empty($session_data['metadata']['plan'])) {
                        $planData = \App\Core\Plans::getPlan($session_data['metadata']['plan']);
                        if ($planData) {
                            $plan_name = 'Prémiové predplatné (' . strtoupper($planData['name']) . ')';
                            $plan_price = number_format((float)$planData['price'], 2, '.', '');
                        }
                    }
                }
            }

            if (!$is_valid) {
                // Enforce strict security exit if Stripe API verification fails
                exit('Prístup zamietnutý');
            }
        }

        $page_title = "Platba Dokončená - Ďakujeme! | Lavdin";
        $force_tracking_load = true; // Force Google Ads conversion scripts to load immediately
        View::renderPage('Public/ECommerce/purchase_success', get_defined_vars());
    }

    /**
     * Renders detailed individual service presentation page.
     *
     * Queries service specifications, pricing, duration, category taxonomy, assigned
     * staff specialists, related addon services, and customer reviews. Emits JSON-LD
     * schema metadata for SEO indexation.
     *
     * HTTP Method: GET
     * Upstream Routes: /service_detail, /sluzba/{id}
     * View Template: app/Views/Public/ECommerce/service_detail.php
     *
     * @param Request|null $request Optional incoming request representation
     * @return void
     * @throws HttpResponseException On response redirection
     */
    public function serviceDetailView(?Request $request = null)
    {
        extract($GLOBALS, EXTR_SKIP);
        $is_service_detail_page = true;
        $is_service_detail = $is_service_detail_page;

        $service_id = $request ? (int) $request->get('id', 0) : (request()->has('id') ? (int) request()->get('id') : 0);
        if (!$service_id) {
            header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '/katalog'));
            exit;
        }
        // ── 1. Service + category ──────────────────────────────────────────────────
        try {
            $service = Database::getInstance()->fetchRow("SELECT s.*, cat.name AS category_name
         FROM services s
         LEFT JOIN categories cat ON s.category_id = cat.id
         WHERE s.id = ? AND s.is_addon = 0", [$service_id]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            // Fallback: `is_addon` column may not exist yet
            try {
                $service = Database::getInstance()->fetchRow("SELECT s.*, cat.name AS category_name
             FROM services s
             LEFT JOIN categories cat ON s.category_id = cat.id
             WHERE s.id = ?", [$service_id]);
            } catch (HttpResponseException $e2) {
                throw $e2;
            } catch (Throwable $e) {
                $service = null;
            }
        }

        if (!$service) {
            header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '/katalog'));
            exit;
        }

        $company_id = $service['company_id'];
        $company = $GLOBALS["app"]->get(Company::class)->getProfileData($company_id);

        global $is_admin_on_own_page;
        $is_admin_on_own_page = $GLOBALS["app"]->get(Auth::class)->isAdminOnOwnPage($company_id);
        $GLOBALS['is_admin_on_own_page'] = $is_admin_on_own_page;



        // ── 2. Employees who perform this service ─────────────────────────────────
        try {
            $employees = Database::getInstance()->fetchAll("SELECT e.id, e.firstname, e.lastname, e.profile_image
         FROM employees e
         INNER JOIN employee_services es ON e.id = es.employee_id
         WHERE e.company_id = ? AND es.service_id = ?
         ORDER BY e.lastname, e.firstname", [$company_id, $service_id]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $employees = [];
        }

        // ── 3. Addons available for this company ──────────────────────────────────
        try {
            $addons = Database::getInstance()->fetchAll("SELECT id, name, duration, price, description
         FROM services
         WHERE company_id = ? AND is_addon = 1
         ORDER BY price ASC", [$company_id]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $addons = [];
        }

        // ── 4. Latest reviews for this company ────────────────────────────────────
        try {
            $reviews = Database::getInstance()->fetchAll("SELECT rating, comment, user_name, created_at
         FROM company_reviews
         WHERE company_id = ?
         ORDER BY created_at DESC
         LIMIT 6", [$company_id]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $reviews = [];
        }

        $avg_rating = 0;
        if (!empty($reviews)) {
            $avg_rating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
        }

        // ── 5. Related services in same category ─────────────────────────────────
        try {
            $related = Database::getInstance()->fetchAll("SELECT id, name, duration, price
         FROM services
         WHERE company_id = ? AND category_id = ? AND is_addon = 0 AND id != ?
         ORDER BY price ASC LIMIT 4", [$company_id, $service['category_id'], $service_id]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $related = [];
        }

        // ── SEO & header ──────────────────────────────────────────────────────────
        $page_title = htmlspecialchars($service['name']) . ' — ' . htmlspecialchars($company['name'] ?? 'Lavdin');
        $page_description = !empty($service['description'])
            ? mb_substr(strip_tags($service['description']), 0, 160)
            : 'Rezervujte si ' . $service['name'] . ' v salóne ' . ($company['name'] ?? '') . ' cez ' . ucfirst(APP_DOMAIN) . '.';

        $banner = Media::getCompanyUrl(!empty($service['image'])
            ? $service['image']
            : ($company['banner_image'] ?? ''), '/assets/images/placeholders/service.jpg');

        $has_booking = function_exists('company_has_module') ? company_has_module((int)$company_id, 'booking') : true;
        $has_website = function_exists('company_has_module') ? company_has_module((int)$company_id, 'website') : true;

        $booking_url = !empty($company['subdomain'])
            ? APP_PROTOCOL . $company['subdomain'] . '.' . APP_DOMAIN . '/booking?service=' . $service_id
            : PANEL_URL . '/booking?company=' . $company_id . '&service=' . $service_id;
        $company_url = '/';

        $is_contact = false;
        $company_admin_username = '';
        if (!empty($service['company_id'])) {
            $company_admin_username = Database::getInstance()->fetchValue("SELECT username FROM users WHERE company_id = ? AND role IN ('company_admin', 'superadmin', 'employee') ORDER BY FIELD(role, 'company_admin', 'superadmin', 'employee') ASC LIMIT 1", [$service['company_id']]) ?: '';
        }

        if (isset($_SESSION['user_id'])) {
            $is_contact = $GLOBALS["app"]->get(Company::class)->isContact($_SESSION['user_id'], $company_id);
        }

        // Fetch company theme color
        $theme_color = $company['theme_color'] ?? '#2563eb';

        // Fetch service detail options from profile
        $opt_sd_hero_title = $company['sd_hero_title'] ?? 'Pripravení? Zarezervujte si termín.';
        $opt_sd_hero_subtitle = $company['sd_hero_subtitle'] ?? 'Jednoduchá rezervácia online — bez telefonátov, bez čakania.';
        $opt_sd_show_related = (string) ($company['sd_show_related'] ?? '1');
        $opt_sd_show_reviews = (string) ($company['sd_show_reviews'] ?? '1');
        $opt_sd_show_addons = (string) ($company['sd_show_addons'] ?? '1');
        $opt_sd_show_showcase = (string) ($company['sd_show_showcase'] ?? '1');

        // Dynamic OG tags
        $og_title = $page_title;
        $og_description = $page_description;
        $og_image = $banner;
        $og_type = 'website';
        $subdomain = $company['subdomain'] ?? '';
        $og_url = !empty($subdomain) ? 'https://' . htmlspecialchars($subdomain) . '.' . APP_DOMAIN . '/sluzba/' . $service_id : 'https://www.' . APP_DOMAIN . '/sluzba/' . $service_id;

        // JSON-LD for Service (with LocalBusiness provider and AggregateRating)
        $ratingData = null;
        if (!empty($avg_rating) && count($reviews) > 0) {
            $ratingData = ['rating' => (float)$avg_rating, 'count' => (int)count($reviews)];
        } elseif (!empty($company['hero_rating']) && !empty($company['hero_reviews_count'])) {
            $ratingData = ['rating' => (float)$company['hero_rating'], 'count' => (int)$company['hero_reviews_count']];
        }
        $seo_json_ld = \App\Services\SeoSchemaService::buildServiceSchema($service, $company, $ratingData);

        // Setup CSS and variables
        JsLoader::addScript('/assets/js/modules/pages/page_public_ecommerce_service_detail.js');
        View::renderPage('Public/ECommerce/service_detail', get_defined_vars());
    }

    /**
     * Verifies Stripe checkout sessions for service bookings, gift cards, and packages.
     *
     * Validates payment status via Stripe API session verification, records confirmed
     * payments in database, fulfills ordered digital assets or appointments, and redirects
     * to the appropriate order confirmation screen.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Route: /verify_payment
     *
     * @return void
     */
    public function verifyPaymentView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $session_id = request()->get('session_id') ?? '';
        $type = request()->get('type') ?? 'order'; // order, gift_card, package

        if (!$session_id) {
            die("Neplatné parametre (chýba session).");
        }

        $db = Database::getInstance();

        if ($type === 'gift_card') {
            $gc_id = (int)(request()->get('gc_id') ?? 0);
            if (!$gc_id) {
                die("Chýba ID poukážky.");
            }
            $gc = $db->fetchRow("SELECT * FROM gift_cards WHERE id = ?", [$gc_id]);
            if (!$gc) {
                die("Poukážka neexistuje.");
            }

            $company_id = $gc['company_id'];
            $stripe_sec = get_option("company_{$company_id}_stripe_sec", '');
            if (empty($stripe_sec)) {
                die("Stripe nie je nakonfigurovaný.");
            }

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions/" . urlencode($session_id));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, "$stripe_sec:");
            $response = curl_exec($ch);
            $sessionData = json_decode($response, true);

            if (!isset($sessionData['payment_status']) || $sessionData['payment_status'] !== 'paid') {
                die("Platba nebola úspešná alebo ešte nebola dokončená.");
            }

            if (($sessionData['client_reference_id'] ?? '') !== "gc_$gc_id") {
                die("Neplatná relácia platby (mismatch ID).");
            }

            if ($gc['status'] === 'pending_payment') {
                $db->execute("UPDATE gift_cards SET status = 'active' WHERE id = ?", [$gc_id]);

                // Send automated email if recipient exists
                if (!empty($gc['recipient_email'])) {
                    $company_name = $db->fetchValue("SELECT name FROM companies WHERE id = ?", [$company_id]);
                    $subject = "Dostali ste darčekovú poukážku - $company_name";
                    $content = "<p>Dobrý deň,</p>
                                <p>dostali ste darčekovú poukážku v hodnote <strong>" . number_format((float)$gc['initial_value'], 2) . " €</strong> do <strong>$company_name</strong>.</p>";
                    if (!empty($gc['recipient_message'])) {
                        $content .= "<blockquote style='background:#f9f9f9;padding:15px;border-left:4px solid #ccc;font-style:italic;'>\"" . htmlspecialchars($gc['recipient_message']) . "\"</blockquote>";
                    }
                    $content .= "<p>Váš kód poukážky: <strong style='font-size:24px;color:#2563eb;'>" . htmlspecialchars($gc['code']) . "</strong></p>
                                <p>Tento kód zadajte pri vytváraní online rezervácie.</p>";
                    $template = Mail::getTemplate($subject, "Darčeková poukážka", $content, "Rezervovať termín", "https://" . get_option("company_{$company_id}_subdomain", 'www') . "." . APP_DOMAIN);
                    Mail::send($gc['recipient_email'], $subject, $template, true);
                }
            }

            $page_title = "Platba úspešná - Lavdin";
            require_once dirname(__DIR__, 2) . '/Views/Layout/core/head.php'; ?>
<div class="container py-5" style="margin-top: 120px;">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="section-card text-center p-5 shadow-lg">
                <div class="mb-4 text-success"><i class="fas fa-check-circle fa-4x"></i></div>
                <h2 class="fw-bold mb-3">Darčeková poukážka zakúpená!</h2>
                <p class="mb-4">Vaša platba prebehla úspešne. Kód poukážky je:
                    <strong><?= htmlspecialchars($gc['code']) ?></strong>
                </p>
                <?php if (!empty($gc['recipient_email'])): ?>
                <p class="text-muted">Poukážka bola odoslaná na email:
                    <?= htmlspecialchars($gc['recipient_email']) ?>
                </p>
                <?php endif; ?>
                <a href="/" class="btn btn-primary-custom px-5">Späť na hlavnú stránku</a>
            </div>
        </div>
    </div>
</div>
<?php return;
        }
        if ($type === 'package') {
            $up_id = (int)(request()->get('up_id') ?? 0);
            if (!$up_id) {
                die("Chýba ID balíčka.");
            }
            $up = $db->fetchRow("SELECT * FROM user_packages WHERE id = ?", [$up_id]);
            if (!$up) {
                die("Balíček neexistuje.");
            }

            $company_id = $up['company_id'];
            $stripe_sec = get_option("company_{$company_id}_stripe_sec", '');
            if (empty($stripe_sec)) {
                die("Stripe nie je nakonfigurovaný.");
            }

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions/" . urlencode($session_id));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, "$stripe_sec:");
            $response = curl_exec($ch);
            $sessionData = json_decode($response, true);

            if (!isset($sessionData['payment_status']) || $sessionData['payment_status'] !== 'paid') {
                die("Platba nebola úspešná alebo ešte nebola dokončená.");
            }

            if (($sessionData['client_reference_id'] ?? '') !== "pkg_$up_id") {
                die("Neplatná relácia platby (mismatch ID).");
            }

            if ($up['status'] === 'pending_payment') {
                $pkg = $db->fetchRow("SELECT validity_days FROM company_packages WHERE id = ?", [$up['package_id']]);
                $expires_at = null;
                if ($pkg && (int)$pkg['validity_days'] > 0) {
                    $expires_at = date('Y-m-d H:i:s', strtotime("+{$pkg['validity_days']} days"));
                }

                $db->execute("UPDATE user_packages SET status = 'active', expires_at = ? WHERE id = ?", [$expires_at, $up_id]);
            }

            $page_title = "Platba úspešná - Lavdin";
            require_once dirname(__DIR__, 2) . '/Views/Layout/core/head.php';
            ?>
<div class="container py-5" style="margin-top: 120px;">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="section-card text-center p-5 shadow-lg">
                <div class="mb-4 text-success"><i class="fas fa-check-circle fa-4x"></i></div>
                <h2 class="fw-bold mb-3">Balíček zakúpený!</h2>
                <p class="mb-4">Vaša platba prebehla úspešne. Balíček je teraz aktívny a môžete ho využiť pri ďalšej
                    rezervácii.</p>
                <a href="/" class="btn btn-primary-custom px-5">Späť na hlavnú stránku</a>
            </div>
        </div>
    </div>
</div>
<?php return;
        }

        // --- ORDER VERIFICATION ---
        $order_ids_raw = request()->get('order_id') ?? '';
        $order_ids = array_filter(array_map('intval', explode(',', $order_ids_raw)));

        if (empty($order_ids)) {
            die("Neplatné parametre objednávky.");
        }

        $db = Database::getInstance();
        $first_order_id = $order_ids[0];
        $first_order = $db->fetchRow("SELECT * FROM orders WHERE id = ?", [$first_order_id]);

        if (!$first_order) {
            die("Objednávka neexistuje.");
        }

        $company_id = $first_order['company_id'];
        $stripe_sec = get_option("company_{$company_id}_stripe_sec", '');

        if (empty($stripe_sec)) {
            die("Stripe nie je nakonfigurovaný.");
        }

        // Check Stripe session
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions/" . urlencode($session_id));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, "$stripe_sec:");
        $response = curl_exec($ch);
        $sessionData = json_decode($response, true);

        if (!isset($sessionData['payment_status']) || $sessionData['payment_status'] !== 'paid') {
            die("Platba nebola úspešná alebo ešte nebola dokončená.");
        }

        if (($sessionData['client_reference_id'] ?? '') != $first_order_id) {
            die("Neplatná relácia platby (mismatch ID).");
        }

        $auto_confirm = get_option("company_{$company_id}_auto_confirm", '1');
        $new_status = ((string) $auto_confirm === '1') ? 'confirmed' : 'pending';

        foreach ($order_ids as $oid) {
            $order = $db->fetchRow("SELECT * FROM orders WHERE id = ?", [$oid]);
            if (!$order || $order['status'] !== 'pending_payment') {
                continue;
            }

            $db->execute("UPDATE orders SET status = ? WHERE id = ?", [$new_status, $oid]);

            // Award loyalty points for successful payment
            LoyaltyService::awardPointsForOrder($oid);

            // Send confirmation email
            $email = $order['email'];
            $first_name = $order['first_name'];

            $svcName = $db->fetchValue("SELECT name FROM services WHERE id = ?", [$order['service_id']]);
            $compName = $db->fetchValue("SELECT name FROM companies WHERE id = ?", [$company_id]);

            $appts = $db->fetchAll("SELECT date, start_time, employee_id FROM appointments WHERE order_id = ?", [$oid]);
            if ($appts) {
                $date = $appts[0]['date'];
                $startTimeStr = $appts[0]['start_time'];
                $empName = "Tímová rezervácia";
                if ($appts[0]['employee_id']) {
                    $empRow = $db->fetchRow("SELECT firstname, lastname FROM employees WHERE id = ?", [$appts[0]['employee_id']]);
                    if ($empRow) {
                        $empName = $empRow['firstname'] . ' ' . $empRow['lastname'];
                    }
                }
                $formattedDate = date("d.m.Y", strtotime($date));
                $formattedTime = date("H:i", strtotime($startTimeStr));
            } else {
                $formattedDate = "N/A";
                $formattedTime = "N/A";
                $empName = "N/A";
            }

            $company_subdomain = $db->fetchValue("SELECT subdomain FROM companies WHERE id = ?", [$company_id]);
            $httpHost = "$company_subdomain." . APP_DOMAIN;
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
            $hostUrl = "$protocol://$httpHost";
            $token = hash_hmac('sha256', "$oid$email", APP_SECRET);
            $cancelUrl = "$hostUrl/cancel-reservation?order_id=$oid&email=" . urlencode($email) . "&token=$token";

            $content = ($new_status === 'confirmed') ? "
            <div class='badge' style='background: #d1fae5; color: #065f46; padding: 4px 12px; border-radius: 5px; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 15px; display: inline-block;'>Potvrdené a zaplatené</div>
            <p>Dobrý deň, <strong>" . htmlspecialchars($first_name) . "</strong>,</p>
            <p>Vaša požiadavka na rezerváciu u <strong>" . htmlspecialchars($compName) . "</strong> bola úspešne zaplatená a potvrdená.</p>
            
            <div style='background: #f8fafc; padding: 20px; border-radius: 5px; margin: 20px 0;'>
                <p style='margin: 5px 0;'><strong>Služba:</strong> " . htmlspecialchars($svcName) . "</p>
                <p style='margin: 5px 0;'><strong>Termín:</strong> $formattedDate o $formattedTime</p>
                <p style='margin: 5px 0;'><strong>Pracovník:</strong> " . htmlspecialchars($empName) . "</p>
            </div>
            
            <p>Tešíme sa na Vás! Ďakujeme.</p>
        " : "
            <div class='badge' style='background: #fef3c7; color: #92400e; padding: 4px 12px; border-radius: 5px; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 15px; display: inline-block;'>Čaká na potvrdenie profilom</div>
            <p>Dobrý deň, <strong>" . htmlspecialchars($first_name) . "</strong>,</p>
            <p>Vaša požiadavka na rezerváciu u <strong>" . htmlspecialchars($compName) . "</strong> bola úspešne zaplatená a momentálne čaká na potvrdenie profilom.</p>
            
            <div style='background: #f8fafc; padding: 20px; border-radius: 5px; margin: 20px 0;'>
                <p style='margin: 5px 0;'><strong>Služba:</strong> " . htmlspecialchars($svcName) . "</p>
                <p style='margin: 5px 0;'><strong>Termín:</strong> $formattedDate o $formattedTime</p>
                <p style='margin: 5px 0;'><strong>Pracovník:</strong> " . htmlspecialchars($empName) . "</p>
            </div>
            
            <p>Budeme Vás informovať akonáhle profil potvrdí Váš termín. Ďakujeme!</p>
        ";

            $subject = "Potvrdenie rezervácie #$oid";
            $template = Mail::getTemplate($subject, "Požiadavka na rezerváciu", $content, "Zrušiť požiadavku", $cancelUrl);
            Mail::send($email, $subject, $template, true);
        }

        // Show success page
        $page_title = "Platba úspešná - Lavdin";
        require_once dirname(__DIR__, 2) . '/Views/Layout/core/head.php'; ?>
<div class="container py-5" style="margin-top: 120px;">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="section-card text-center p-5 shadow-lg">
                <div class="mb-4 text-success">
                    <i class="fas fa-check-circle fa-4x"></i>
                </div>
                <h2 class="fw-bold mb-3">Platba prebehla úspešne!</h2>
                <p class="mb-4">Záloha za Vašu rezerváciu (ID:
                    <?= htmlspecialchars($order_ids_raw) ?>) bola
                    úspešne
                    prijatá. Potvrdzujúci email Vám bol odoslaný na zadanú adresu.
                </p>
                <a href="/confirmation?order_id=<?= htmlspecialchars((string)$first_order_id) ?>"
                    class="btn btn-primary-custom px-5">Pokračovať</a>
            </div>
        </div>
    </div>
</div>
<?php }

    /**
     * Renders embeddable booking widget view for external websites and iframe integrations.
     *
     * Resolves company ID from route slug or query parameters and presents a lightweight,
     * responsive calendar and service selection interface.
     *
     * HTTP Method: GET
     * Upstream Routes: /widget/booking, /widgets/booking
     * View Template: app/Views/Public/ECommerce/booking_widget.php
     *
     * @return void
     */
    public function bookingWidgetView(): void
    {
        extract($GLOBALS, EXTR_SKIP);
        $page_title = 'Kalendár - Výber termínu';
        $preselected_company_raw = request()->getAttribute('slug') ?? request()->get('slug') ?? request()->get('company') ?? request()->get('company_id') ?? null;
        $preselected_company = null;
        if ($preselected_company_raw) {
            if (is_numeric($preselected_company_raw)) {
                $preselected_company = (int) $preselected_company_raw;
            } else {
                $preselected_company = (int) Database::getInstance()->fetchValue('SELECT id FROM companies WHERE subdomain = ?', [$preselected_company_raw]);
            }
        }
        if (!$preselected_company && ($is_subdomain ?? false) && !empty($current_subdomain ?? '')) {
            $preselected_company = (int) Database::getInstance()->fetchValue("SELECT id FROM companies WHERE subdomain = ?", [$current_subdomain]);
        }

        if (!$preselected_company) {
            http_response_code(404);
            echo '<div style="font-family: sans-serif; text-align: center; padding: 40px; color: #64748b;">'
                . '<div style="font-size: 32px; margin-bottom: 8px;">🏢</div>'
                . '<h4 style="margin-bottom: 6px; color: #1e293b;">Podnik nenájdený</h4>'
                . '<p style="font-size: 13px; margin: 0;">Zadaný podnik neexistuje alebo bol presunutý.</p>'
                . '</div>';
            exit;
        }

        if (function_exists('company_has_module') && !company_has_module($preselected_company, 'booking')) {
            http_response_code(403);
            echo '<div style="font-family: sans-serif; text-align: center; padding: 40px; color: #64748b;">'
                . '<div style="font-size: 32px; margin-bottom: 8px;">📅</div>'
                . '<h4 style="margin-bottom: 6px; color: #1e293b;">Online rezervácie nie sú aktívne</h4>'
                . '<p style="font-size: 13px; margin: 0;">Tento podnik momentálne nemá aktivovaný modul online rezervácií.</p>'
                . '</div>';
            exit;
        }

        global $is_booking_page;
        $is_booking_page = true;
        $GLOBALS['is_booking_page'] = true;

        JsLoader::addVar('LAVDIN_WIDGET_CONFIG', ['companyId' => (int) $preselected_company]);

        $version = (string) (defined('APP_VERSION') ? APP_VERSION : time());
        $cssLoader = new \App\Core\Classes\CssLoader($version, false);
        $cssLoader->addVendorStyle('https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css');
        $cssLoader->addBookingStyles('state_booking');
        $cssLoader->addVendorStyle('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

        $widgetPreloads = $cssLoader->renderPreloads();
        $widgetStyles = $cssLoader->renderStyles();
        $widgetScripts = JsLoader::render('main');

        require dirname(__DIR__, 3) . '/app/Views/Widgets/booking.php';
    }
}
