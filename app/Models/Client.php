<?php

declare(strict_types=1);

/**
 * File: app/Models/Client.php
 * Role: Domain Model - Customer Portal Services, Loyalty Gamification, and Dashboard Intelligence
 *
 * Description:
 * Manages customer portal operations for authenticated consumers on the Lavdin platform.
 * Aggregates client dashboard statistics (reservations, favorites, completed/upcoming appointments),
 * categorizes bookings by temporal state (ongoing, upcoming, past, cancelled), manages gamification
 * tiers and XP progression, generates personalized merchant recommendations based on booking history,
 * and tracks digital course enrollments and purchased retail merchandise.
 *
 * Upstream Callers:
 *   - App\Controllers\User\UserDashboardController (customer homepage overview and recommendations)
 *   - App\Controllers\User\UserReservationsController (appointment history and customer cancellations)
 *   - App\Controllers\User\UserLoyaltyController (XP tiers, customer rank display, badges)
 *   - App\Controllers\User\UserOrdersController (product order history and digital courses)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `users` (client profile data)
 *   - `orders` (core booking transactions)
 *   - `appointments` (service scheduling records)
 *   - `services` (service definitions and pricing)
 *   - `companies` (tenant merchant information)
 *   - `company_profile` (merchant branding, hero images, banner assets)
 *   - `employees` (staff assignments)
 *   - `user_favorites` (bookmarked merchant salons)
 *   - `product_orders` (retail merchandise orders)
 *   - `product_order_items` (purchased physical product items)
 *   - `products` (retail inventory definitions)
 *   - `knowledge_enrollments` (online course enrollments)
 *   - `knowledges` (educational materials and digital courses)
 */

namespace App\Models;

use App\Core\Classes\Database;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Modern Client Service Class
 * Customer-facing business logic: profile, reservations, favorites, and gamification.
 *
 * Aggregate domain entity providing client-facing data queries, loyalty rank definitions,
 * temporal booking categorization, and intelligent discovery recommendations.
 */
class Client
{
    /**
     * Initialize the Client model with database dependency injection.
     *
     * @param Database $db Active PDO database singleton
     */
    public function __construct(private Database $db)
    {
        // Property promotion initializes $this->db
    }

    /**
     * Gamification rank definitions.
     * @var array<int, array{name: string, min_xp: int, max_xp: int, icon: string, color: string, gradient: string}>
     */
    private static array $ranks = [
        ['name' => 'Novic', 'min_xp' => 0, 'max_xp' => 299, 'icon' => 'fas fa-seedling', 'color' => '#3B82F6', 'gradient' => 'linear-gradient(135deg,#3B82F6,#2563eb)'],
        ['name' => 'Nomád', 'min_xp' => 300, 'max_xp' => 999, 'icon' => 'fas fa-medal', 'color' => '#3B82F6', 'gradient' => 'linear-gradient(135deg,#3B82F6,#B45309)'],
        ['name' => 'Stály zákazník', 'min_xp' => 1000, 'max_xp' => 2499, 'icon' => 'fas fa-star', 'color' => '#9CA3AF', 'gradient' => 'linear-gradient(135deg,#D1D5DB,#9CA3AF)'],
        ['name' => 'Člen', 'min_xp' => 2500, 'max_xp' => 4999, 'icon' => 'fas fa-crown', 'color' => '#60A5FA', 'gradient' => 'linear-gradient(135deg,#60A5FA,#2563EB)'],
        ['name' => 'Partner', 'min_xp' => 5000, 'max_xp' => 99999, 'icon' => 'fas fa-gem', 'color' => '#3B82F6', 'gradient' => 'linear-gradient(135deg,#60A5FA,#2563EB)'],
    ];

    /**
     * Get the basic profile data for a user.
     *
     * @param int $userId Target customer user ID
     * @return array<string, mixed>|null Customer profile attributes or null if not found
     */
    public function getUserProfile(int $userId): ?array
    {
        // Query user table for basic customer identity attributes
        return $this->db->fetchRow(
            "SELECT firstname, lastname, email, phone, user_profile, created_at FROM users WHERE id = ?",
            [$userId]
        );
    }

    /**
     * Get dashboard statistics for a client user.
     *
     * Computes aggregate reservation counts, saved favorites, historical completed appointments,
     * and upcoming active appointments.
     *
     * @param int $userId Customer user ID
     * @return array{reservations: int, favorites: int, completed: int, upcoming: int} Metric counters
     */
    public function getDashboardStats(int $userId): array
    {
        $db = $this->db;

        return [
            'reservations' => (int) ($db->fetchValue("SELECT COUNT(*) FROM orders WHERE user_id = ?", [$userId]) ?? 0),
            'favorites' => (int) ($db->fetchValue("SELECT COUNT(*) FROM user_favorites WHERE user_id = ?", [$userId]) ?? 0),
            'completed' => (int) ($db->fetchValue(
                "SELECT COUNT(*) FROM orders o JOIN appointments a ON o.id = a.order_id WHERE o.user_id = ? AND a.date < CURDATE()",
                [$userId]
            ) ?? 0),
            'upcoming' => (int) ($db->fetchValue(
                "SELECT COUNT(*) FROM orders o JOIN appointments a ON o.id = a.order_id WHERE o.user_id = ? AND a.date >= CURDATE() AND o.status != 'cancelled'",
                [$userId]
            ) ?? 0),
        ];
    }

    /**
     * Get pinned (favorited) companies for the dashboard.
     *
     * @param int $userId Customer user ID
     * @param int $limit Maximum number of pinned companies to return (default: 6)
     * @return array<int, array<string, mixed>> List of favorited companies with thumbnails
     */
    public function getPinnedCompanies(int $userId, int $limit = 6): array
    {
        // Query user_favorites joined with companies and company_profile
        return $this->db->fetchAll(
            "SELECT c.id, c.name, c.subdomain, c.city, p.about_image_primary AS thumb
             FROM user_favorites uf
             JOIN companies c ON uf.company_id = c.id
             LEFT JOIN company_profile p ON c.id = p.company_id
             WHERE uf.user_id = ?
             ORDER BY uf.created_at DESC
             LIMIT $limit",
            [$userId]
        );
    }

    /**
     * Get all reservations for a client user with service, company, and employee info.
     *
     * @param int $userId Customer user ID
     * @return array<int, array<string, mixed>> Detailed list of customer reservations
     */
    public function getReservations(int $userId): array
    {
        // Join appointments with orders, services, companies, and staff details
        return $this->db->fetchAll(
            "SELECT t.id, t.date, t.start_time, t.end_time, o.status, s.name AS sluzba_name, s.price, 
                    c.name AS firma_name, c.subdomain, c.city, 
                    e.firstname AS emp_firstname, e.lastname AS emp_lastname, 
                    cp.about_image_primary AS salon_img
             FROM appointments t
             JOIN orders o ON t.order_id = o.id
             LEFT JOIN services s ON o.service_id = s.id
             LEFT JOIN companies c ON o.company_id = c.id
             LEFT JOIN company_profile cp ON c.id = cp.company_id
             LEFT JOIN employees e ON t.employee_id = e.id
             WHERE o.user_id = ?
             ORDER BY t.date DESC, t.start_time DESC",
            [$userId]
        );
    }

    /**
     * Categorize reservations into ongoing, upcoming, past, and cancelled.
     *
     * Iterates over a flat list of reservations, evaluates start and end timestamps against current time,
     * and partitions them into chronological buckets.
     *
     * @param array<int, array<string, mixed>> $reservations Flat list of reservation records
     * @return array{ongoing: array, upcoming: array, past: array, cancelled: array} Partitioned groups
     */
    public function categorizeReservations(array $reservations): array
    {
        $now = time();
        $ongoing = [];
        $upcoming = [];
        $past = [];
        $cancelled = [];

        foreach ($reservations as $res) {
            // Isolate cancelled reservations
            if ($res['status'] === 'cancelled') {
                $cancelled[] = $res;
                continue;
            }
            $start = strtotime($res['date'] . ' ' . $res['start_time']);
            $end = strtotime($res['date'] . ' ' . $res['end_time']);
            // Classify by temporal relationship with current timestamp
            if ($now >= $start && $now <= $end) {
                $ongoing[] = $res;
            } elseif ($now < $start) {
                $upcoming[] = $res;
            } else {
                $past[] = $res;
            }
        }

        return [
            'ongoing' => $ongoing,
            'upcoming' => $upcoming,
            'past' => $past,
            'cancelled' => $cancelled
        ];
    }

    /**
     * Cancel a reservation (sets order status to 'cancelled').
     * Returns true if the reservation belonged to the user and was cancelled.
     *
     * Validates that the appointment record belongs to an order owned by the specified customer.
     *
     * @param int $appointmentId Primary key of the appointment
     * @param int $userId Customer user ID claiming cancellation
     * @return bool True if authorized and cancelled, false otherwise
     */
    public function cancelReservation(int $appointmentId, int $userId): bool
    {
        $db = $this->db;
        // Verify ownership by checking order user_id against appointment
        $orderId = $db->fetchValue(
            "SELECT t.order_id FROM appointments t JOIN orders o ON t.order_id = o.id WHERE t.id = ? AND o.user_id = ?",
            [$appointmentId, $userId]
        );

        if (!$orderId) {
            return false;
        }

        // Mark order status as cancelled
        return $db->execute(
            "UPDATE orders SET status = 'cancelled' WHERE id = ?",
            [$orderId]
        ) !== false;
    }

    /**
     * Retrieve the list of all defined gamification rank tiers.
     *
     * @return array<int, array{name: string, min_xp: int, max_xp: int, icon: string, color: string, gradient: string}> Rank tiers
     */
    public function getAllRanks(): array
    {
        return self::$ranks;
    }

    /**
     * Calculate XP, current rank, next rank, and progress percentage.
     *
     * Awards 100 XP per completed appointment, matches XP against the configured rank tiers,
     * and computes the fractional progress percentage toward the next rank tier.
     *
     * @param int $completedCount Number of successfully completed customer appointments
     * @return array{xp: int, current_rank: array, next_rank: ?array, progress: float|int} Gamification status
     */
    public function calculateXpAndRank(int $completedCount): array
    {
        $xp = $completedCount * 100;
        $ranks = self::$ranks;

        $currentRank = $ranks[0];
        $nextRank = $ranks[1] ?? null;

        // Match current tier based on accumulated XP
        foreach ($ranks as $i => $rank) {
            if ($xp >= $rank['min_xp'] && $xp <= $rank['max_xp']) {
                $currentRank = $rank;
                $nextRank = $ranks[$i + 1] ?? null;
                break;
            }
        }

        $progress = 100;
        if ($nextRank !== null) {
            $tierTotal = $currentRank['max_xp'] - $currentRank['min_xp'];
            $progress = $tierTotal > 0
                ? round(min(100, max(0, (($xp - $currentRank['min_xp']) / $tierTotal) * 100)))
                : 100;
        }

        return [
            'xp' => $xp,
            'current_rank' => $currentRank,
            'next_rank' => $nextRank,
            'progress' => $progress
        ];
    }

    /**
     * Get favorite companies with banner images.
     *
     * @param int $userId Customer user ID
     * @param int $limit Maximum number of favorites to return (default: 6)
     * @return array<int, array<string, mixed>> List of favorited companies with visual assets
     */
    public function getFavorites(int $userId, int $limit = 6): array
    {
        return $this->db->fetchAll(
            "SELECT c.id, c.name, c.subdomain, c.city, p.banner_image, p.about_image_primary
             FROM user_favorites uf
             JOIN companies c ON uf.company_id = c.id
             LEFT JOIN company_profile p ON c.id = p.company_id
             WHERE uf.user_id = ?
             ORDER BY uf.created_at DESC LIMIT $limit",
            [$userId]
        );
    }

    /**
     * Get a time-aware greeting message.
     *
     * Evaluates current hour in 24-hour format and returns appropriate localized Slovak salutation.
     *
     * @return array{text: string, emoji: string} Salutation string and optional emoji
     */
    public function getGreeting(): array
    {
        $hour = (int) date('G');
        if ($hour >= 5 && $hour < 12) {
            return ['text' => 'Dobré ráno', 'emoji' => ''];
        } elseif ($hour >= 12 && $hour < 18) {
            return ['text' => 'Dobrý deň', 'emoji' => '☀️'];
        } else {
            return ['text' => 'Dobrý večer', 'emoji' => ''];
        }
    }

    /**
     * Get recommended companies for the user dashboard discovery.
     *
     * Analyzes previously booked cities, prioritizes salons in those same geographical locations,
     * and filters out companies already favorited or booked by the customer.
     *
     * @param int $userId Customer user ID
     * @param int $limit Maximum number of recommendations to yield (default: 3)
     * @return array<int, array<string, mixed>> List of recommended companies
     */
    public function getRecommendedCompanies(int $userId, int $limit = 3): array
    {
        // 1. Get cities the user has visited
        $citiesData = $this->db->fetchAll(
            "SELECT DISTINCT c.city 
             FROM orders r 
             JOIN companies c ON r.company_id = c.id 
             WHERE r.user_id = ? AND c.city IS NOT NULL AND c.city != ''",
            [$userId]
        );
        $cities = array_column($citiesData, 'city');

        $cityPlaceholders = '';
        $params = [$userId, $userId];
        $orderClause = "RAND()";

        if (!empty($cities)) {
            $cityPlaceholders = implode(',', array_fill(0, count($cities), '?'));
            $params = array_merge($params, $cities);
            // Prioritize companies in the user's visited cities
            $orderClause = "CASE WHEN c.city IN ($cityPlaceholders) THEN 1 ELSE 2 END, RAND()";
        }

        return $this->db->fetchAll(
            "SELECT c.id, c.name, c.subdomain, c.city, p.about_image_primary AS thumb
             FROM companies c
             LEFT JOIN company_profile p ON c.id = p.company_id
             WHERE c.id NOT IN (SELECT company_id FROM user_favorites WHERE user_id = ?)
             AND c.id NOT IN (SELECT DISTINCT company_id FROM orders WHERE user_id = ?)
             ORDER BY $orderClause
             LIMIT " . (int)$limit,
            $params
        );
    }

    /**
     * Get purchased products for a user by email.
     *
     * @param string $userEmail Customer checkout email
     * @return array<int, array<string, mixed>> List of physical product orders and items
     */
    public function getUserProducts(string $userEmail): array
    {
        return $this->db->fetchAll(
            "SELECT po.id as order_id, po.status, po.created_at as order_date, po.total_price, 
                    poi.quantity, poi.unit_price, 
                    p.id as product_id, p.name as product_name, p.description, 
                    c.name as company_name, c.subdomain
             FROM product_orders po
             JOIN product_order_items poi ON po.id = poi.order_id
             JOIN products p ON poi.product_id = p.id
             JOIN companies c ON po.company_id = c.id
             WHERE po.customer_email = ?
             ORDER BY po.created_at DESC",
            [$userEmail]
        );
    }

    /**
     * Get enrolled knowledges/courses for a user by email.
     *
     * @param string $userEmail Customer email
     * @return array<int, array<string, mixed>> Enrolled digital courses and learning materials
     */
    public function getUserKnowledges(string $userEmail): array
    {
        return $this->db->fetchAll(
            "SELECT MIN(ke.id) as enrollment_id, MAX(ke.status) as status, MIN(ke.access_granted_at) as enrolled_at,
                    k.id as knowledge_id, k.name as course_name, k.description, k.price,
                    c.name as company_name, c.subdomain
             FROM knowledge_enrollments ke
             JOIN knowledges k ON ke.knowledge_id = k.id
             JOIN companies c ON k.company_id = c.id
             WHERE ke.customer_email = ?
             GROUP BY k.id
             ORDER BY enrolled_at DESC",
            [$userEmail]
        );
    }

    /**
     * Remove a company from customer favorites list.
     *
     * @param int $userId Customer user ID
     * @param int $companyId Target merchant company ID
     * @return bool True on successful removal
     */
    public function removeFavorite(int $userId, int $companyId): bool
    {
        return (bool) $this->db->execute("DELETE FROM user_favorites WHERE user_id = ? AND company_id = ?", [$userId, $companyId]);
    }
}
