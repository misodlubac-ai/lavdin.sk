<?php

namespace App\Controllers\Admin;

use App\Core\Classes\JsLoader;
use App\Models\Company;
use App\Core\Classes\Database;
use App\Core\Classes\View;

use function in_array;
use function sprintf;
use function strlen;

/**
 * Main tenant admin dashboard controller.
 *
 * Provides overview metrics (today's reservations, monthly revenue, new customers),
 * interactive revenue/booking trends charts, service popularity breakdown,
 * onboarding step progress, upcoming appointment listings, and setup optimization tips.
 *
 * HTTP Endpoints:
 * - GET /admin
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Company model
 * - JsLoader & View::renderPage()
 */
class AdminIndexController
{
    /**
     * Renders main tenant admin dashboard view with analytical statistics and charts.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        /**
         * @var string $conn
         * @var string $role
         * @var string $extra_head
         * @var bool $is_admin
         */

        $page_title = 'Dashboard - Lavdin';
        $current_page = 'index';
        $company_id = $_SESSION['company_id'] ?? null;

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin) {
            header('Location: /login');
            exit;
        }
        if ($company_id === null) {
            // Prevent infinite loop if company_admin has no company
            header('Location: /logout');
            exit;
        }

        $stats = [
            'today_reservations' => 0,
            'total_reservations' => 0,
            'monthly_revenue' => 0,
            'new_customers' => 0,
            'pending_reservations' => 0
        ];
        $show_popup = false;

        $chart_labels = [];
        $chart_reservations = [];
        $chart_revenue = [];
        $upcoming_reservations = [];

        $range = request()->get('range') ?? '30';
        $date_condition = "";
        $date_param = "";
        $date_type = "";
        $range_case = match ($range) {
            'today' => (array) ["AND created_at >= CURDATE() AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)"],
            '7' => "AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
            'this_month' => "AND created_at >= DATE_FORMAT(CURDATE() ,'%Y-%m-01') AND created_at < DATE_ADD(DATE_FORMAT(CURDATE() ,'%Y-%m-01'), INTERVAL 1 MONTH)",
            default => "AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
        };
        if (!in_array($range, ['today', '7', 'this_month', '30'])) {
            $range = '30';
        }

        [$date_condition, $date_condition_o, $appt_date_condition, $appt_date_condition_t, $range_label, $interval_days] = match ($range) {
            'today' => [
                "AND created_at >= CURDATE() AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)",
                "AND o.created_at >= CURDATE() AND o.created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)",
                "AND date = CURDATE()",
                "AND t.date = CURDATE()",
                "Dnes",
                1
            ],
            '7' => [
                "AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
                "AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
                "AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
                "AND t.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
                "Posledných 7 dní",
                7
            ],
            'this_month' => [
                "AND created_at >= DATE_FORMAT(CURDATE() ,'%Y-%m-01') AND created_at < DATE_ADD(DATE_FORMAT(CURDATE() ,'%Y-%m-01'), INTERVAL 1 MONTH)",
                "AND o.created_at >= DATE_FORMAT(CURDATE() ,'%Y-%m-01') AND o.created_at < DATE_ADD(DATE_FORMAT(CURDATE() ,'%Y-%m-01'), INTERVAL 1 MONTH)",
                "AND date >= DATE_FORMAT(CURDATE() ,'%Y-%m-01') AND date < DATE_ADD(DATE_FORMAT(CURDATE() ,'%Y-%m-01'), INTERVAL 1 MONTH)",
                "AND t.date >= DATE_FORMAT(CURDATE() ,'%Y-%m-01') AND t.date < DATE_ADD(DATE_FORMAT(CURDATE() ,'%Y-%m-01'), INTERVAL 1 MONTH)",
                "Tento mesiac",
                (int) date('t')
            ],
            '30' => [
                "AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
                "AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
                "AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
                "AND t.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
                "Posledných 30 dní",
                30
            ]
        };

        $onboarding = [
            'profile' => false,
            'services' => false,
            'employees' => false,
            'hours' => false,
            'premium_unlocked' => false,
            'total_steps' => 5,
            'completed_steps' => 0
        ];
        $show_onboarding = false;

        if (isset($_SESSION['company_id'])) {
            if (true) {
                $user_id = $_SESSION['user_id'] ?? 0;
                $user = Database::getInstance()->fetchRow("SELECT * FROM users WHERE id = ?", [$user_id]);
                $company_info = Database::getInstance()->fetchRow("SELECT subdomain, billing_plan FROM companies WHERE id = ?", [$company_id]);
                $subdomain = $company_info['subdomain'] ?? '';
                $active_plan = $company_info['billing_plan'] ?? 'free';
                if ((($_SESSION['role'] ?? '') === 'superadmin' || !empty($_SESSION['impersonator_id']) || !empty($_SESSION['simulated_role'])) && !empty($_SESSION['simulated_tier'])) {
                    $active_plan = strtolower($_SESSION['simulated_tier']);
                }
                $is_premium_tier = $active_plan !== 'free';

                $company_modules = function_exists('company_get_modules') && $company_id ? company_get_modules($company_id) : ['booking' => true, 'catalog_listing' => true, 'website' => true];
                $has_booking = !empty($company_modules['booking']);
                $has_website = !empty($company_modules['website']);
                $has_catalog = !empty($company_modules['catalog_listing']);

                $combined_stats = Database::getInstance()->fetchRow("
                    SELECT 
                        (SELECT COUNT(DISTINCT o.id) FROM orders o WHERE o.company_id = ? $date_condition_o AND o.status != 'blocked') as total_reservations,
                        (SELECT COUNT(DISTINCT o.id) FROM orders o JOIN appointments a ON o.id = a.order_id WHERE o.company_id = ? AND a.date = CURDATE() AND o.status != 'blocked') as today_reservations,
                        (SELECT SUM(s.price) FROM orders o JOIN services s ON o.service_id = s.id WHERE o.company_id = ? AND o.status != 'blocked' $date_condition_o) as monthly_revenue,
                        (SELECT COUNT(DISTINCT email) FROM orders WHERE company_id = ? AND status != 'blocked' $date_condition) as new_customers,
                        (SELECT COUNT(DISTINCT o.id) FROM orders o JOIN appointments a ON o.id = a.order_id WHERE o.company_id = ? AND o.status = 'pending' AND a.date >= CURDATE()) as pending_reservations
                ", [$company_id, $company_id, $company_id, $company_id, $company_id]);

                $stats['total_reservations'] = $combined_stats['total_reservations'] ?? 0;
                $stats['today_reservations'] = $combined_stats['today_reservations'] ?? 0;
                $stats['monthly_revenue'] = $combined_stats['monthly_revenue'] ?? 0;
                $stats['new_customers'] = $combined_stats['new_customers'] ?? 0;
                $stats['pending_reservations'] = $combined_stats['pending_reservations'] ?? 0;

                $chart_data_query = "
                SELECT 
                    DATE(o.created_at) as rdate,
                    COUNT(DISTINCT o.id) as res_count,
                    COALESCE(SUM(s.price), 0) as daily_revenue
                FROM orders o
                JOIN services s ON o.service_id = s.id
                WHERE o.company_id = ? AND o.status != 'blocked' $date_condition_o
                GROUP BY DATE(o.created_at)
                ORDER BY rdate ASC
            ";
                $chart_results = Database::getInstance()->fetchAll($chart_data_query, [$company_id]);

                $chart_labels = [];
                $chart_reservations = [];
                $chart_revenue = [];

                for ($i = $interval_days - 1; $i >= 0; $i--) {
                    $d = date('Y-m-d', strtotime("-$i days"));
                    if ($range === 'this_month') {
                        $d = date('Y-m-') . sprintf('%02d', $interval_days - $i);
                        if ((int) substr($d, 8) > (int) date('d') && date('m') == substr($d, 5, 2)) {
                            continue;
                        }
                    } elseif ($range === 'today') {
                        $d = date('Y-m-d');
                    }
                    $chart_labels[] = date('d.m.', strtotime($d));
                    $found = false;
                    foreach ($chart_results as $row) {
                        if ($row['rdate'] == $d) {
                            $chart_reservations[] = $row['res_count'];
                            $chart_revenue[] = $row['daily_revenue'];
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $chart_reservations[] = 0;
                        $chart_revenue[] = 0;
                    }
                    if ($range === 'today') {
                        break;
                    }
                }

                // Fetch data for Services Doughnut Chart
                $services_pie_query = "
                    SELECT s.name, COUNT(o.id) as res_count
                    FROM orders o
                    JOIN services s ON o.service_id = s.id
                    WHERE o.company_id = ? AND o.status != 'blocked' $date_condition_o
                    GROUP BY s.id
                    ORDER BY res_count DESC
                    LIMIT 5
                ";
                $services_pie_results = Database::getInstance()->fetchAll($services_pie_query, [$company_id]);
                $pie_labels = [];
                $pie_data = [];
                foreach ($services_pie_results as $row) {
                    $pie_labels[] = $row['name'];
                    $pie_data[] = $row['res_count'];
                }

                if (isset($_SESSION['user_id'])) {

                    $popup_shown = Database::getInstance()->fetchValue("SELECT popup_shown FROM users WHERE id = ?", [$_SESSION['user_id']]);
                    // Don't show tutorial popup for superadmins
                    if ($role === 'superadmin') {
                        $show_popup = false;
                    } elseif ($popup_shown !== null && $popup_shown == 0) {
                        $show_popup = true;
                    }
                }

                // ── Upcoming reservations (next 5) ────────────────────
                $upcoming_reservations = ($role === 'superadmin') ?
                Database::getInstance()->fetchAll("SELECT o.id, o.first_name, o.last_name, o.email, o.status,
                                s.name AS service_name, s.price,
                                a.date, a.start_time, a.end_time,
                                e.firstname AS emp_fn, e.lastname AS emp_ln,
                                c.name as company_name
                         FROM orders o
                         LEFT JOIN appointments a ON o.id = a.order_id
                         LEFT JOIN services s ON o.service_id = s.id
                         LEFT JOIN employees e ON a.employee_id = e.id
                         LEFT JOIN companies c ON o.company_id = c.id
                         WHERE o.company_id = ?
                           AND o.status NOT IN ('cancelled','blocked')
                         ORDER BY o.created_at DESC
                         LIMIT 5", [$company_id]) :
                         Database::getInstance()->fetchAll("SELECT o.id, o.first_name, o.last_name, o.email, o.status,
                                s.name AS service_name, s.price,
                                a.date, a.start_time, a.end_time,
                                e.firstname AS emp_fn, e.lastname AS emp_ln
                         FROM orders o
                         LEFT JOIN appointments a ON o.id = a.order_id
                         LEFT JOIN services s ON o.service_id = s.id
                         LEFT JOIN employees e ON a.employee_id = e.id
                         WHERE o.company_id = ?
                           AND o.status NOT IN ('cancelled','blocked')
                         ORDER BY o.created_at DESC
                         LIMIT 5", [$company_id]);

                // ── Onboarding Status calculation ──────────────────────


                $onboarding_counts = Database::getInstance()->fetchRow("
                    SELECT 
                        (SELECT COUNT(*) FROM company_profile WHERE company_id = ?) as profile_count,
                        (SELECT COUNT(*) FROM services WHERE company_id = ?) as services_count,
                        (SELECT COUNT(DISTINCT e.id) FROM employees e JOIN employee_services es ON e.id = es.employee_id WHERE e.company_id = ?) as employees_count,
                        (SELECT COUNT(*) FROM opening_hours WHERE company_id = ?) as hours_count
                ", [$company_id, $company_id, $company_id, $company_id]);

                // 1. Profile check
                $profile_exists = $onboarding_counts['profile_count'] > 0;
                if ($profile_exists) {
                    $onboarding['profile'] = true;
                    $onboarding['completed_steps']++;
                }

                // 2. Services check
                $services_count = $onboarding_counts['services_count'];
                if ($services_count > 0) {
                    $onboarding['services'] = true;
                    $onboarding['completed_steps']++;
                }

                // 3. Employees check
                $employees_count = $onboarding_counts['employees_count'];
                if (!$has_booking) {
                    // For merchants without booking, employees are not required
                    $onboarding['total_steps']--;
                    $onboarding['employees'] = true;
                } elseif ($employees_count > 0) {
                    $onboarding['employees'] = true;
                    $onboarding['completed_steps']++;
                }

                // 4. Hours check
                $hours_count = $onboarding_counts['hours_count'];
                if ($hours_count > 0) {
                    $onboarding['hours'] = true;
                    $onboarding['completed_steps']++;
                }

                // 5. Premium unlock check
                if ($is_premium_tier) {
                    $onboarding['premium_unlocked'] = true;
                    $onboarding['completed_steps']++;
                } else {
                    // For free tier, this step doesn't exist.
                    $onboarding['total_steps']--;
                }

                $show_onboarding = $onboarding['completed_steps'] < $onboarding['total_steps'];

                // ── Optimization Tips for Established Users ──────────
                $optimization_tips = [];
                if (!$show_onboarding) {
                    $profile_data = Database::getInstance()->fetchRow("SELECT banner_image, about_text, about_logo FROM company_profile WHERE company_id = ? LIMIT 1", [$company_id]);

                    if ($has_website && empty($profile_data['banner_image'])) {
                        $optimization_tips[] = [
                            'title' => 'Pridajte úvodný banner',
                            'desc' => 'Kvalitný obrázok na pozadí zvyšuje dôveryhodnosť vašej značky o 40%.',
                            'link' => '/admin/settings?view=personal',
                            'icon' => 'fas fa-image',
                            'color' => 'primary',
                            'btn' => 'Nahrať banner'
                        ];
                    }

                    if (empty($profile_data['about_text']) || strlen($profile_data['about_text']) < 50) {
                        $optimization_tips[] = [
                            'title' => 'Popíšte svoje služby',
                            'desc' => 'Pútavý popis pomáha zákazníkom lepšie porozumieť vašej hodnote.',
                            'link' => '/admin/settings',
                            'icon' => 'fas fa-pen-fancy',
                            'color' => 'success',
                            'btn' => 'Doplniť popis'
                        ];
                    }

                    $review_count = Database::getInstance()->fetchValue("SELECT COUNT(*) FROM company_reviews WHERE company_id = ?", [$company_id]);
                    if ($review_count == 0) {
                        $optimization_tips[] = [
                            'title' => 'Prvé hodnotenia',
                            'desc' => 'Spokojní zákazníci sú vašou najlepšou reklamou. Získajte prvé hviezdičky.',
                            'link' => $GLOBALS["app"]->get(Company::class)->getPreviewLink($company_id),
                            'icon' => 'fas fa-star',
                            'color' => 'warning',
                            'btn' => 'Kopírovať link'
                        ];
                    }

                    if ($services_count < 3) {
                        $optimization_tips[] = [
                            'title' => 'Rozšírte ponuku služieb',
                            'desc' => 'Viac služieb znamená viac možností pre vašich klientov.',
                            'link' => '/admin/settings?view=services',
                            'icon' => 'fas fa-plus-circle',
                            'color' => 'info',
                            'btn' => 'Pridat službu'
                        ];
                    }
                }
            }
        }

        $has_dashboard_layout = true;
        JsLoader::addVar('LAVDIN_ADMIN_DATA', [
            'chartLabels' => $chart_labels,
            'chartReservations' => $chart_reservations,
            'chartRevenue' => $chart_revenue,
            'pieLabels' => $pie_labels ?? [],
            'pieData' => $pie_data ?? [],
            'companyId' => $company_id
            ]);
        JsLoader::addScript('admin_dashboard_skeletons.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_dashboard_reviews.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_dashboard_upcoming.js');
        JsLoader::addScript('/assets/js/modules/pages/page_admin_dashboard_tutorial.js');

        View::renderPage('Admin/index', get_defined_vars());
    }
}
