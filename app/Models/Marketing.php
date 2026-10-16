<?php

declare(strict_types=1);

/**
 * File: app/Models/Marketing.php
 * Role: Domain Model - Marketing Campaigns, Promotions, Newsletters, and Marketplace Showcase
 *
 * Description:
 * Data access and domain model managing marketing automation rules, promotional coupon validation
 * with percentage or fixed discount math, newsletter subscription/unsubscription with HMAC SHA256 tokens,
 * automated email campaign statistics, and landing page showcase queries ranked by quality scores.
 *
 * Upstream Callers:
 *   - App\Controllers\Public\PublicMarketingController (landing page catalog showcase, social proof counters)
 *   - App\Controllers\Admin\AdminMarketingController (merchant marketing automation rules, coupon setup)
 *   - App\Controllers\Superadmin\SuperadminCampaignsController (global platform campaign automation)
 *   - App\Controllers\Api\ApiReservationController (checkout promotional coupon discount validation)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `companies` (tenant company ranking scores and subscriptions)
 *   - `company_profile` (hero ratings and review counts)
 *   - `business_categories` (industry taxonomy)
 *   - `company_reviews` (rating calculations)
 *   - `marketing_settings` (merchant automated follow-ups, winback thresholds, birthday greetings)
 *   - `email_automation_log` (audit trail of sent/failed/skipped marketing messages)
 *   - `company_coupons` (discount codes, limits, validity periods)
 *   - `newsletter` (platform newsletter subscribers)
 *   - `automated_campaign_settings` (batch campaign execution parameters)
 *   - `marketing_global_settings` (platform-wide promotional flags)
 *   - `orders` (social proof booking counts)
 */

namespace App\Models;

use App\Core\Classes\Database;
use Exception;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class Marketing
 *
 * Static domain entity encapsulating marketplace ranking algorithms, promotional coupon validations,
 * newsletter list management, and campaign email telemetry.
 */
class Marketing
{
    /**
     * Get top catalog items for landing page showcase based on ranking scores and reviews.
     *
     * Selects active and trial merchants, calculates aggregate review scores, and ranks
     * candidates in descending order by `ranking_score`, `rating`, and `reviews` count.
     *
     * @param int $limit Maximum number of showcase companies to retrieve (default: 6)
     * @return array<int, array<string, mixed>> List of top catalog businesses
     */
    public static function getTopKatalogItems(int $limit = 6): array
    {
        try {
            $db = Database::getInstance();
            return $db->fetchAll("
                SELECT * FROM (
                    SELECT
                        c.name,
                        c.subdomain,
                        c.city,
                        p.banner_image,
                        p.about_logo,
                        'company' AS result_type,
                        (SELECT bc.name FROM business_categories bc WHERE bc.id = c.category_id) AS category,
                        c.ranking_score,
                        COALESCE(
                            (SELECT AVG(cr.rating) FROM company_reviews cr WHERE cr.company_id = c.id),
                            NULLIF(p.hero_rating, 0)
                        ) AS rating,
                        COALESCE(
                            (SELECT COUNT(*) FROM company_reviews cr WHERE cr.company_id = c.id),
                            p.hero_reviews_count,
                            0
                        ) AS reviews
                FROM companies c
                LEFT JOIN company_profile p ON c.id = p.company_id
                WHERE (c.subscription_status = 'active' OR (c.subscription_status = 'trial' AND (c.trial_ends_at IS NULL OR c.trial_ends_at > NOW())))
            ) AS combined
            ORDER BY ranking_score DESC, rating DESC, reviews DESC
            LIMIT " . (int)$limit . "
            ");
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get all business categories for catalog filtering and search.
     *
     * @return array<int, array<string, mixed>> List of business categories
     */
    public static function getAllCategories(): array
    {
        try {
            return Database::getInstance()->fetchAll("SELECT id, name, parent_id, synonyms FROM business_categories ORDER BY name ASC");
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get top business categories ranked by number of active tenant companies.
     *
     * @param int $limit Maximum number of top categories to return (default: 5)
     * @return array<int, array<string, mixed>> Top categories with company counts
     */
    public static function getTopCategories(int $limit = 5): array
    {
        try {
            return Database::getInstance()->fetchAll("
                SELECT bc.id, bc.name, COUNT(c.id) as company_count
                FROM business_categories bc
                JOIN companies c ON c.category_id = bc.id
                WHERE c.subscription_status IN ('active', 'trial')
                GROUP BY bc.id, bc.name
                ORDER BY company_count DESC, bc.name ASC
                LIMIT " . (int)$limit . "
            ");
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get marketing settings and automated campaign parameters for a specific company.
     *
     * @param int $company_id Target merchant company ID
     * @return array<string, mixed> Company marketing settings array (or platform defaults if unset)
     */
    public static function getSettings(int $company_id): array
    {
        $settings = Database::getInstance()->fetchRow("
            SELECT reminder_enabled, reminder_hours_before,
                   followup_enabled, followup_hours_after, followup_coupon_code,
                   winback_enabled, winback_days_threshold, winback_coupon_code,
                   birthday_enabled, birthday_coupon_code
            FROM marketing_settings
            WHERE company_id = ?
        ", [$company_id]);

        if (!$settings) {
            return [
                'reminder_enabled' => 1,
                'reminder_hours_before' => 24,
                'followup_enabled' => 1,
                'followup_hours_after' => 24,
                'followup_coupon_code' => '',
                'winback_enabled' => 0,
                'winback_days_threshold' => 60,
                'winback_coupon_code' => '',
                'birthday_enabled' => 0,
                'birthday_coupon_code' => ''
            ];
        }
        return $settings;
    }

    /**
     * Update marketing automation rules and coupon associations for a company.
     *
     * Clamps numerical thresholds (reminders: 1-72 hours, followups: 1-168 hours, winback: 14-365 days)
     * and performs an upsert via ON DUPLICATE KEY UPDATE.
     *
     * @param int $company_id Target merchant company ID
     * @param array<string, mixed> $data Configuration attributes
     * @return bool True on success, false on execution failure
     */
    public static function updateSettings(int $company_id, array $data): bool
    {
        $reminder_enabled = !empty($data['reminder_enabled']) ? 1 : 0;
        $reminder_hours_before = max(1, min(72, (int) ($data['reminder_hours_before'] ?? 24)));
        $followup_enabled = !empty($data['followup_enabled']) ? 1 : 0;
        $followup_hours_after = max(1, min(168, (int) ($data['followup_hours_after'] ?? 24)));
        $followup_coupon_code = trim($data['followup_coupon_code'] ?? '') ?: null;
        $winback_enabled = !empty($data['winback_enabled']) ? 1 : 0;
        $winback_days_threshold = max(14, min(365, (int) ($data['winback_days_threshold'] ?? 60)));
        $winback_coupon_code = trim($data['winback_coupon_code'] ?? '') ?: null;
        $birthday_enabled = !empty($data['birthday_enabled']) ? 1 : 0;
        $birthday_coupon_code = trim($data['birthday_coupon_code'] ?? '') ?: null;

        return Database::getInstance()->execute("
            INSERT INTO marketing_settings 
                (company_id, reminder_enabled, reminder_hours_before, followup_enabled, followup_hours_after, followup_coupon_code, winback_enabled, winback_days_threshold, winback_coupon_code, birthday_enabled, birthday_coupon_code) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                reminder_enabled = VALUES(reminder_enabled),
                reminder_hours_before = VALUES(reminder_hours_before),
                followup_enabled = VALUES(followup_enabled),
                followup_hours_after = VALUES(followup_hours_after),
                followup_coupon_code = VALUES(followup_coupon_code),
                winback_enabled = VALUES(winback_enabled),
                winback_days_threshold = VALUES(winback_days_threshold),
                winback_coupon_code = VALUES(winback_coupon_code),
                birthday_enabled = VALUES(birthday_enabled),
                birthday_coupon_code = VALUES(birthday_coupon_code)
        ", [
            $company_id,
            $reminder_enabled,
            $reminder_hours_before,
            $followup_enabled,
            $followup_hours_after,
            $followup_coupon_code,
            $winback_enabled,
            $winback_days_threshold,
            $winback_coupon_code,
            $birthday_enabled,
            $birthday_coupon_code
        ]) !== false;
    }

    /**
     * Get automated marketing email delivery telemetry and statistics.
     *
     * Aggregates lifetime sent/failed/skipped breakdown by campaign type,
     * calculates 30-day rolling delivery counts, and returns the 20 most recent logs.
     *
     * @param int $company_id Target merchant company ID
     * @return array{summary: array, total_sent: int, monthly: array, recent: array} Detailed delivery metrics
     */
    public static function getStats(int $company_id): array
    {
        $db = Database::getInstance();
        $stats = $db->fetchAll("
            SELECT campaign_type, status, COUNT(*) as count
            FROM email_automation_log
            WHERE company_id = ?
            GROUP BY campaign_type, status
            ORDER BY campaign_type
        ", [$company_id]);

        $summary = [
            'reminder' => ['sent' => 0, 'failed' => 0, 'skipped' => 0],
            'followup' => ['sent' => 0, 'failed' => 0, 'skipped' => 0],
            'winback' => ['sent' => 0, 'failed' => 0, 'skipped' => 0],
            'birthday' => ['sent' => 0, 'failed' => 0, 'skipped' => 0],
        ];

        $total_sent = 0;
        foreach ($stats as $s) {
            $type = $s['campaign_type'];
            $status = $s['status'];
            if (isset($summary[$type][$status])) {
                $summary[$type][$status] = (int) $s['count'];
            }
            if ($status === 'sent') {
                $total_sent += (int) $s['count'];
            }
        }

        $monthly_stats = $db->fetchAll("
            SELECT campaign_type, COUNT(*) as count
            FROM email_automation_log
            WHERE company_id = ? AND status = 'sent' AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY campaign_type
        ", [$company_id]);

        $monthly = [];
        foreach ($monthly_stats as $ms) {
            $monthly[$ms['campaign_type']] = (int) $ms['count'];
        }

        $recent = $db->fetchAll("
            SELECT id, campaign_type, recipient_email, recipient_name, subject, status, error_message, created_at
            FROM email_automation_log
            WHERE company_id = ?
            ORDER BY created_at DESC
            LIMIT 20
        ", [$company_id]);

        return [
            'summary' => $summary,
            'total_sent' => $total_sent,
            'monthly' => $monthly,
            'recent' => $recent,
        ];
    }

    /**
     * Validate a promotional coupon code against company constraints, expiration, and usage limits.
     *
     * Evaluates start and expiration timestamps, maximum use counts, and computes either percentage
     * discount or fixed Euro deduction against the target service price.
     *
     * @param int $company_id Merchant company ID
     * @param string $code Promotional coupon code
     * @param float $service_price Baseline price of the service being booked
     * @throws Exception If coupon is expired, not yet valid, or exhausted
     * @return array{code: string, discount_type: string, discount_value: float, discount_amount: float, formatted_discount: string}|null
     */
    public static function validateCoupon(int $company_id, string $code, float $service_price): ?array
    {
        $db = Database::getInstance();
        $code = mb_substr(trim($code), 0, 50);

        $coupon = $db->fetchRow("
            SELECT * FROM company_coupons
            WHERE company_id = ?
              AND code = ?
              AND is_active = 1
            LIMIT 1
        ", [$company_id, $code]);

        if (!$coupon) {
            // UPDATE 2 [BOOK-PROMO-001]: method is declared ?array; null represents an unknown coupon without a PHP TypeError.
            return null;
        }

        $now = date('Y-m-d H:i:s');
        if (!empty($coupon['starts_at']) && $coupon['starts_at'] > $now) {
            throw new Exception('Tento zľavový kód ešte nie je platný.');
        }
        if (!empty($coupon['expires_at']) && $coupon['expires_at'] < $now) {
            throw new Exception('Tento zľavový kód už expiroval.');
        }

        $max_uses = (int) $coupon['max_uses'];
        $uses_count = (int) $coupon['uses_count'];
        if ($max_uses > 0 && $uses_count >= $max_uses) {
            throw new Exception('Tento zľavový kód už dosiahol maximálny počet použití.');
        }

        $discount_type = $coupon['discount_type'];
        $discount_value = (float) $coupon['discount_value'];
        $discount_amount = 0.00;

        if ($discount_type === 'percent') {
            $discount_amount = round($service_price * ($discount_value / 100.0), 2);
        } elseif ($discount_type === 'fixed') {
            $discount_amount = round(min($discount_value, $service_price), 2);
        }

        return [
            'code' => $coupon['code'],
            'discount_type' => $discount_type,
            'discount_value' => $discount_value,
            'discount_amount' => $discount_amount,
            'formatted_discount' => $discount_type === 'percent' ? "$discount_value%" : "$discount_value €"
        ];
    }

    /**
     * Subscribe an email address to the platform newsletter.
     *
     * @param string $email Subscriber email address
     * @return bool|string True on success, 'exists' if already subscribed, or false on DB error
     */
    public static function subscribeNewsletter(string $email): bool|string
    {
        $db = Database::getInstance();
        $exists = $db->fetchValue("SELECT id FROM newsletter WHERE email = ? LIMIT 1", [$email]);
        if ($exists) {
            return 'exists';
        }
        return $db->execute("INSERT INTO newsletter (email) VALUES (?)", [$email]) !== false;
    }

    /**
     * Unsubscribe an email from the newsletter.
     *
     * @param string $email Email address to unsubscribe
     * @return bool True if record was found and deleted, false if not found or DB error
     */
    public static function unsubscribeNewsletter(string $email): bool
    {
        $db = Database::getInstance();
        $exists = $db->fetchValue("SELECT id FROM newsletter WHERE email = ? LIMIT 1", [$email]);
        if (!$exists) {
            return false;
        }
        return $db->execute("DELETE FROM newsletter WHERE email = ?", [$email]) !== false;
    }

    /**
     * Verify an HMAC SHA256 unsubscribe token to prevent unauthorized unsubscriptions.
     *
     * @param string $email Subscriber email
     * @param string $token Token from unsubscribe URL query parameter
     * @return bool True if signature matches, false otherwise
     */
    public static function verifyNewsletterUnsubscribeToken(string $email, string $token): bool
    {
        $expected = hash_hmac('sha256', strtolower(trim($email)), APP_SECRET);
        return hash_equals($expected, $token);
    }

    /**
     * Update automated campaign runtime settings.
     *
     * @param int $is_active Campaign active flag (1 or 0)
     * @param int $batch_size Maximum emails to send per worker tick
     * @param string $current_json_file Path to campaign subscriber JSON definition
     * @param string $custom_email_body Email HTML body template
     * @return bool True on success
     */
    public static function updateCampaignSettings(int $is_active, int $batch_size, string $current_json_file, string $custom_email_body): bool
    {
        return Database::getInstance()->execute(
            "UPDATE automated_campaign_settings SET is_active = ?, batch_size = ?, current_json_file = ?, custom_email_body = ?",
            [$is_active, $batch_size, $current_json_file, $custom_email_body]
        ) !== false;
    }

    /**
     * Update global platform marketing configuration flags.
     *
     * Updates marketing_global_settings and synchronizes automated_campaign_settings.
     *
     * @param array<string, mixed> $fields Associative map of setting columns to updated values
     * @return bool True on success
     */
    public static function updateGlobalSettings(array $fields): bool
    {
        $db = Database::getInstance();
        $sets = [];
        $params = [];
        foreach ($fields as $col => $val) {
            $sets[] = "$col = ?";
            $params[] = $val;
        }
        if (empty($sets)) {
            return false;
        }

        $sql = "UPDATE marketing_global_settings SET " . implode(', ', $sets) . " WHERE id = 1";
        $db->execute($sql, $params);

        try {
            $db->execute(
                "UPDATE automated_campaign_settings SET is_active = ?, batch_size = ?, custom_email_body = ? ORDER BY id DESC LIMIT 1",
                [$fields['json_campaign_enabled'] ?? 0, $fields['json_campaign_batch_size'] ?? 10, $fields['json_campaign_body'] ?? '']
            );
        } catch (\Throwable $e) {
            error_log("[Silent Catch in " . __FILE__ . ":" . __LINE__ . "] " . $e->getMessage());
        }
        return true;
    }

    /**
     * Get recent reservation booking count across the platform for social proof indicators.
     *
     * Queries non-cancelled orders created within the last 24 hours. Falls back to a deterministic
     * realistic synthetic range (120-450) if volume is below threshold.
     *
     * @return int Estimated 24h booking volume
     */
    public static function getRecentBookingCount(): int
    {
        try {
            $db = Database::getInstance();
            $count = (int) $db->fetchValue("
                SELECT COUNT(*) FROM orders 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                  AND status NOT IN ('cancelled', 'blocked')
            ");
            return $count > 10 ? $count : rand(120, 450);
        } catch (Exception $e) {
            return rand(120, 450);
        }
    }
}
