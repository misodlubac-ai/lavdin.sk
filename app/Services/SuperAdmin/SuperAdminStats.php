<?php

declare(strict_types=1);

/**
 * Lavdin Platform - SuperAdmin Analytics & System Statistics Service
 *
 * @package   App\Services\SuperAdmin
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\SuperAdmin\DashboardController (platform overview KPIs, trends charts, activity stream)
 *   - App\Controllers\SuperAdmin\UsersController (user distribution metrics)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB singleton for aggregate counts and time-series queries
 * - Database Tables:
 *   - users: User counts, role breakdowns, verification state, daily registrations
 *   - companies: Total companies, free vs paid plan distribution, subscription statuses
 *   - orders: Total booking transactions
 *   - action_logs: Audit trail of recent administrative actions
 */

namespace App\Services\SuperAdmin;

use App\Core\Classes\Database;
use Exception;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing aggregate platform analytics, time-series registration trends, and diagnostic telemetry.
 *
 * Powers SuperAdmin dashboard widgets with real-time metrics, system environment health indicators,
 * sparkline chart datasets, and audit activity feeds.
 */
class SuperAdminStats
{
    /**
     * Get platform-wide statistics (user count, company count, booking count).
     *
     * Computes top-level counts: registered users, companies, orders, active paid subscriptions,
     * and unverified user accounts.
     *
     * @return array{users: int, companies: int, bookings: int, free_companies: int, active_subscriptions: int, unverified_users: int}
     */
    public static function getPlatformStats(): array
    {
        $db = Database::getInstance();
        $stats = ['users' => 0, 'companies' => 0, 'bookings' => 0, 'free_companies' => 0, 'active_subscriptions' => 0, 'unverified_users' => 0];

        try {
            $stats['users'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users");
            $stats['companies'] = (int) $db->fetchValue("SELECT COUNT(*) FROM companies");
            $stats['bookings'] = (int) $db->fetchValue("SELECT COUNT(*) FROM orders");
            $stats['free_companies'] = (int) $db->fetchValue("SELECT COUNT(*) FROM companies WHERE billing_plan = 'free'");
            $stats['active_subscriptions'] = (int) $db->fetchValue("SELECT COUNT(*) FROM companies WHERE subscription_status = 'active' AND billing_plan != 'free'");
            $stats['unverified_users'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE email_verified_at IS NULL");
        } catch (Exception $e) {
            error_log("SuperAdmin::getPlatformStats error: " . $e->getMessage());
        }
        return $stats;
    }


    // Get system health information.
    /**
     * Inspects server runtime configuration and active database responsiveness.
     *
     * @return array{php_version: string, db_status: string, memory_limit: string|false, post_max: string|false, upload_max: string|false}
     */
    public static function getSystemHealth(): array
    {
        $db = Database::getInstance();
        $dbOk = true;
        try {
            $db->fetchValue("SELECT 1");
        } catch (Exception $e) {
            $dbOk = false;
        }

        return [
            'php_version' => phpversion(),
            'db_status' => $dbOk ? 'Pripojené' : 'Odpojené',
            'memory_limit' => ini_get('memory_limit'),
            'post_max' => ini_get('post_max_size'),
            'upload_max' => ini_get('upload_max_filesize')
        ];
    }


    // Get recent activity logs with username.
    /**
     * Retrieves recent administrative actions joined with triggering username.
     *
     * @param int $limit Maximum number of recent log records to return
     * @return array<int, array<string, mixed>> Action log entries
     */
    public static function getRecentActivityLogs(int $limit = 5): array
    {
        try {
            return Database::getInstance()->fetchAll(
                "SELECT l.*, u.username FROM action_logs l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT $limit"
            );
        } catch (Exception $e) {
            error_log("SuperAdmin::getRecentActivityLogs error: " . $e->getMessage());
            return [];
        }
    }


    /**
     * Get registration trends for the dashboard sparklines.
     * Returns an array of trends over the last $days.
     *
     * Iterates backwards over the specified days, compiling daily delta counts for users,
     * companies, bookings, and active subscriptions for dashboard chart rendering.
     *
     * @param int $days Number of historical days to inspect (default: 8)
     * @return array{users: int[], free_companies: int[], companies: int[], bookings: int[], active_subscriptions: int[], unverified_users: int[], labels: string[]}
     */
    public static function getRegistrationTrends(int $days = 8): array
    {
        $db = Database::getInstance();
        $trends = [
            'users' => [],
            'free_companies' => [],
            'companies' => [],
            'bookings' => [],
            'active_subscriptions' => [],
            'unverified_users' => [],
            'labels' => []
        ];

        try {
            for ($i = $days - 1; $i >= 0; $i--) {
                $dateStr = date('Y-m-d', strtotime("-$i days"));
                $trends['labels'][] = date('j.n', strtotime($dateStr)); // Day.Month

                $trends['users'][] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE DATE(created_at) = ?", [$dateStr]);
                $trends['free_companies'][] = (int) $db->fetchValue("SELECT COUNT(*) FROM companies WHERE billing_plan = 'free' AND DATE(created_at) = ?", [$dateStr]);
                $trends['companies'][] = (int) $db->fetchValue("SELECT COUNT(*) FROM companies WHERE DATE(created_at) = ?", [$dateStr]);
                $trends['bookings'][] = (int) $db->fetchValue("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = ?", [$dateStr]);
                $trends['active_subscriptions'][] = (int) $db->fetchValue("SELECT COUNT(*) FROM companies WHERE DATE(created_at) = ? AND subscription_status = 'active' AND billing_plan != 'free'", [$dateStr]);
                $trends['unverified_users'][] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE DATE(created_at) = ? AND email_verified_at IS NULL", [$dateStr]);
            }
        } catch (Exception $e) {
            error_log("SuperAdmin::getRegistrationTrends error: " . $e->getMessage());
        }

        return $trends;
    }


    /**
     * Get user management stats for the dashboard KPI bar.
     *
     * Breaks down user population by verification, suspension, today's signups, and roles.
     *
     * @return array{total: int, unverified: int, suspended: int, today: int, admins: int, free_companies: int, users: int, employees: int}
     */
    public static function getUserStats(): array
    {
        $db = Database::getInstance();
        $stats = [
            'total' => 0,
            'unverified' => 0,
            'suspended' => 0,
            'today' => 0,
            'admins' => 0,
            'free_companies' => 0,
            'users' => 0,
            'employees' => 0,
        ];

        try {
            // Using separate queries as requested to see all users including superadmins
            $stats['total'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users");
            $stats['unverified'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE email_verified_at IS NULL");
            $stats['suspended'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE is_active = 0");
            $stats['today'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()");
            $stats['admins'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE role = 'company_admin'");
            $stats['free_companies'] = (int) $db->fetchValue("SELECT COUNT(*) FROM companies WHERE billing_plan = 'free'");
            $stats['users'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE role = 'user'");
            $stats['employees'] = (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE role = 'employee'");
        } catch (Exception $e) {
            error_log("SuperAdminStats::getUserStats error: " . $e->getMessage());
        }

        return $stats;
    }

    /**
     * Computes platform company metric counters.
     *
     * @return array{total: int, active: int, suspended: int, today: int}
     */
    public static function getCompanyStats(): array
    {
        $db = Database::getInstance();
        $total = $db->fetchValue("SELECT COUNT(*) FROM companies");
        $active = $db->fetchValue("SELECT COUNT(*) FROM companies WHERE subscription_status = 'active'");
        $suspended = $db->fetchValue("SELECT COUNT(*) FROM companies WHERE subscription_status = 'suspended'");
        $today = $db->fetchValue("SELECT COUNT(*) FROM companies WHERE DATE(created_at) = CURDATE()");
        return [
            'total' => (int) $total,
            'active' => (int) $active,
            'suspended' => (int) $suspended,
            'today' => (int) $today,
        ];
    }
}
