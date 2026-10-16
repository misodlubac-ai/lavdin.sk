<?php

namespace App\Controllers\Superadmin;

use App\Models\Analytics;
use App\Core\Auth;
use App\Core\FileCache;
use App\Core\Classes\Database;
use Throwable;
use App\Core\Classes\View;

use function count;
use function intval;
use function strlen;

/**
 * Superadmin web analytics dashboard controller.
 *
 * Visualizes platform traffic, page views, unique visitors, UTM campaign performance,
 * referrer sources, exit destinations, and custom interactive event metrics.
 *
 * HTTP Endpoints:
 * - GET /superadmin/analytics
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - Database (PDO wrapper for querying page_analytics and analytics_events)
 * - JsLoader & View::renderPage()
 */
class SuperadminAnalyticsController
{
    /**
     * Renders superadmin web analytics dashboard with charts and traffic tables.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        /**
         * Lavdin - Superadmin Web Analytics Dashboard
         * Unified with the platform's standard UI tokens and light/dark themes.
         */

        $page_title = 'Super Admin | Web Analytics';
        $current_page = 'superadmin/analytics';
        $has_dashboard_layout = true;

        // Strictly Superadmins Auth Check
        if (!isset($_SESSION['user_id']) || !isset($role) || $role !== 'superadmin') {
            header("Location: /login");
            exit;
        }

        // Date Range Filter
        $range = request()->get('range') ?? '30';
        $date_condition = "";
        $range_label = "";
        $interval_days = 30;

        switch ($range) {
            case 'today':
                $date_condition = "AND entry_time >= CURDATE()";
                $range_label = "Dnes";
                $interval_days = 1;
                break;
            case '7':
                $date_condition = "AND entry_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                $range_label = "Posledných 7 dní";
                $interval_days = 7;
                break;
            case '30':
            default:
                $range = '30';
                $date_condition = "AND entry_time >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                $range_label = "Posledných 30 dní";
                $interval_days = 30;
                break;
        }

        $db = Database::getInstance();
        $params = [];

        // Separate date condition for analytics_events table (uses created_at instead of entry_time)
        $events_date_condition = str_replace('entry_time', 'created_at', $date_condition);

        // 5. Recent Visitor Sessions (kept live and uncached: per-visitor rows are not persisted in the file cache)
        $sql_sessions = "SELECT * 
                         FROM page_analytics 
                         WHERE 1=1 $date_condition 
                         ORDER BY entry_time DESC 
                         LIMIT 30";
        $recent_sessions = $db->fetchAll($sql_sessions);

        // Aggregate dashboard data is cached per range for 60s to avoid re-running ~8 heavy aggregate queries on every load.
        $analytics_cache_key = 'superadmin_analytics_v1_' . $range;
        $analytics_cache_hit = false;
        $analytics_cached = FileCache::get($analytics_cache_key, $analytics_cache_hit);

        if ($analytics_cache_hit && is_array($analytics_cached)) {
            extract($analytics_cached, EXTR_OVERWRITE);
        } else {
            // 1. Overview metrics (single query instead of four)
            $sql_overview = "SELECT 
                COUNT(*) AS pageviews,
                COUNT(DISTINCT session_id) AS visitors,
                AVG(duration) AS avg_duration,
                SUM(CASE WHEN clicks_data IS NOT NULL AND clicks_data != '[]' AND clicks_data != '' THEN 1 ELSE 0 END) AS clicks_visits
                FROM page_analytics 
                WHERE 1=1 $date_condition";
            $overview = $db->fetchRow($sql_overview, $params) ?: [];
            $total_pageviews = intval($overview['pageviews'] ?? 0);
            $total_visitors = intval($overview['visitors'] ?? 0);
            $avg_duration = round((float) ($overview['avg_duration'] ?? 0));
            $clicks_visits = intval($overview['clicks_visits'] ?? 0);
            $interactive_rate = $total_pageviews > 0 ? round(($clicks_visits / $total_pageviews) * 100) : 0;

            // 2. Chart data (group by day)
            $chart_labels = [];
            $chart_pvs = [];
            $chart_uniques = [];

            $sql_chart = "SELECT DATE(entry_time) as date_val, COUNT(*) as pvs, COUNT(DISTINCT session_id) as uniques 
                          FROM page_analytics 
                          WHERE 1=1 $date_condition 
                          GROUP BY DATE(entry_time) 
                          ORDER BY date_val ASC";
            $chart_results = $db->fetchAll($sql_chart);

            for ($i = $interval_days - 1; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i days"));
                $chart_labels[] = ($range === 'today') ? date('H:i', strtotime($d)) : date('d.m.', strtotime($d));
                $found = false;
                foreach ($chart_results as $row) {
                    if ($row['date_val'] === $d) {
                        $chart_pvs[] = intval($row['pvs']);
                        $chart_uniques[] = intval($row['uniques']);
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $chart_pvs[] = 0;
                    $chart_uniques[] = 0;
                }
            }

            // 3. Most Active Pages
            $sql_pages = "SELECT page_url, page_title, COUNT(*) as pvs, AVG(duration) as avg_dur 
                          FROM page_analytics 
                          WHERE 1=1 $date_condition 
                          GROUP BY page_url, page_title 
                          ORDER BY pvs DESC 
                          LIMIT 10";
            $active_pages = $db->fetchAll($sql_pages);

            // 4. Top Outbound / Exit links
            $sql_exits = "SELECT exit_destination, COUNT(*) as count 
                          FROM page_analytics 
                          WHERE exit_destination IS NOT NULL AND exit_destination != '' $date_condition 
                          GROUP BY exit_destination 
                          ORDER BY count DESC 
                          LIMIT 10";
            $exit_links = $db->fetchAll($sql_exits);

            // 6. Traffic Sources — Referrer Domains
            $sql_referrers = "SELECT 
                CASE 
                    WHEN referrer IS NULL OR referrer = '' THEN 'Priamy vstup'
                    ELSE SUBSTRING_INDEX(SUBSTRING_INDEX(REPLACE(REPLACE(referrer, 'https://', ''), 'http://', ''), '/', 1), '?', 1)
                END AS source_domain,
                COUNT(*) AS visits,
                COUNT(DISTINCT session_id) AS unique_visitors
                FROM page_analytics 
                WHERE 1=1 $date_condition 
                GROUP BY source_domain 
                ORDER BY visits DESC 
                LIMIT 15";
            try {
                $referrer_sources = $db->fetchAll($sql_referrers);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $referrer_sources = [];
            }

            // 7. Traffic Sources — UTM Campaigns
            $sql_utm = "SELECT 
                COALESCE(utm_source, 'neznámy') AS utm_source,
                COALESCE(utm_medium, '—') AS utm_medium,
                COALESCE(utm_campaign, '—') AS utm_campaign,
                COUNT(*) AS visits,
                COUNT(DISTINCT session_id) AS unique_visitors
                FROM page_analytics 
                WHERE utm_source IS NOT NULL $date_condition 
                GROUP BY utm_source, utm_medium, utm_campaign 
                ORDER BY visits DESC 
                LIMIT 15";
            try {
                $utm_sources = $db->fetchAll($sql_utm);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $utm_sources = [];
            }

            // 8. Custom Event Counters
            $sql_events = "SELECT 
                event_category, 
                event_action, 
                event_label,
                COUNT(*) AS total_count, 
                SUM(event_value) AS total_value,
                COUNT(DISTINCT session_id) AS unique_sessions
                FROM analytics_events 
                WHERE 1=1 $events_date_condition 
                GROUP BY event_category, event_action, event_label 
                ORDER BY total_count DESC 
                LIMIT 20";
            try {
                $event_counters = $db->fetchAll($sql_events);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $event_counters = [];
            }

            // 9. Total event counter (all-time + period)
            $sql_total_events = "SELECT COUNT(*) FROM analytics_events WHERE 1=1 $events_date_condition";
            try {
                $total_events = intval($db->fetchValue($sql_total_events) ?? 0);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $total_events = 0;
            }

            FileCache::set($analytics_cache_key, compact(
                'total_pageviews', 'total_visitors', 'avg_duration', 'clicks_visits', 'interactive_rate',
                'chart_labels', 'chart_pvs', 'chart_uniques', 'active_pages', 'exit_links',
                'referrer_sources', 'utm_sources', 'event_counters', 'total_events'
            ), 60);
        }

        if (!function_exists(__NAMESPACE__ . '\\getInitialsAvatar')) {
            /**
             * Generates a 2-character avatar initials badge and consistent pastel background color.
             *
             * @param string|null $domain Referrer domain string
             * @return array{init: string, color: string}
             */
            function getInitialsAvatar(?string $domain): array
            {
                if (!$domain || $domain === 'Priamy vstup') {
                    return ['init' => 'PV', 'color' => '#64748b'];
                }
                $domain = str_replace(['www.', 'http://', 'https://'], '', $domain);
                $parts = explode('.', $domain);
                $name = $parts[0];
                $init = strtoupper(substr($name, 0, 1));
                if (strlen($name) > 1) {
                    $init .= strtoupper(substr($name, 1, 1));
                }
                $colors = ['#ef4444', '#f97316', '#f59e0b', '#10b981', '#14b8a6', '#06b6d4', '#3b82f6', '#6366f1', '#8b5cf6', '#d946ef', '#f43f5e'];
                $hash = abs(crc32($name));
                return ['init' => substr($init, 0, 2), 'color' => $colors[$hash % count($colors)]];
            }
        }

        \JsLoader::addVar('CHART_DATA', [
            'labels' => $chart_labels,
            'pvs' => $chart_pvs,
            'uniques' => $chart_uniques
        ]);


        View::renderPage('Superadmin/analytics', get_defined_vars());
    }
}
