<?php

/**
 * Lavdin Platform - Loyalty Rewards Points Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\Reservation\PricingService (points balance query & redemption discount calculation)
 *   - App\Services\Reservation\ReservationService (award points upon completed reservation)
 *   - App\Controllers\Booking\BookingController (points redemption during client checkout)
 *   - App\Controllers\Admin\SettingsController (loyalty scheme configuration)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: Singleton DB connection for points ledger and balance tracking
 * - Database Tables:
 *   - loyalty_settings: Tenant-specific rules (is_active, points_per_euro, min_points_to_redeem, discount_per_point)
 *   - user_loyalty_balances: Current point balance keyed by (user_id, company_id)
 *   - loyalty_points_history: Transactional audit log of earned and redeemed points
 *   - orders: Reservation details used for point calculation
 */

namespace App\Services;

use App\Core\Classes\Database;
use Exception;

/**
 * Service managing customer loyalty programs and reward points balances per tenant company.
 *
 * Calculates earned points on paid reservations based on company-specific accrual rates,
 * validates and debits points for checkout discounts, and maintains an immutable point transaction history.
 */
class LoyaltyService
{
    /**
     * Award points for an order
     *
     * Validates order status (ignoring cancelled or unauthenticated orders), verifies that points
     * have not previously been awarded, calculates earned points using points_per_euro setting,
     * updates user_loyalty_balances with ON DUPLICATE KEY UPDATE, and inserts an audit row to history.
     *
     * @param int $order_id Completed order ID
     * @return void
     */
    public static function awardPointsForOrder(int $order_id)
    {
        $db = Database::getInstance();
        $order = $db->fetchRow("SELECT * FROM orders WHERE id = ?", [$order_id]);
        if (!$order || empty($order['user_id']) || $order['status'] === 'cancelled') {
            return;
        }

        // Check if points already awarded for this order
        $existing = $db->fetchRow("SELECT id FROM loyalty_points_history WHERE order_id = ? AND points_changed > 0", [$order_id]);
        if ($existing) {
            return;
        }

        $company_id = $order['company_id'];
        $user_id = $order['user_id'];

        $settings = $db->fetchRow("SELECT * FROM loyalty_settings WHERE company_id = ? AND is_active = 1", [$company_id]);
        if (!$settings) {
            return;
        }

        $price = (float)$order['final_price'];
        if ($price <= 0) {
            return;
        }

        $points_per_euro = (float)$settings['points_per_euro'];
        $points_earned = floor($price * $points_per_euro);

        if ($points_earned > 0) {
            $db->execute("
                INSERT INTO user_loyalty_balances (user_id, company_id, balance) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE balance = balance + ?
            ", [$user_id, $company_id, $points_earned, $points_earned]);

            $db->execute("
                INSERT INTO loyalty_points_history (user_id, company_id, order_id, points_changed, reason)
                VALUES (?, ?, ?, ?, ?)
            ", [$user_id, $company_id, $order_id, $points_earned, "Rezervácia - Objednávka #{$order_id}"]);
        }
    }

    /**
     * Deduct points for an order (e.g., used for discount)
     *
     * Ensures user has sufficient point balance, deducts points from user_loyalty_balances,
     * and logs negative delta to loyalty_points_history.
     *
     * @param int $user_id          User ID redeeming points
     * @param int $company_id       Tenant company ID
     * @param int $points_to_redeem Number of points being consumed
     * @param int $order_id         Associated reservation order ID
     * @return void
     * @throws Exception If customer has insufficient points
     */
    public static function redeemPoints(int $user_id, int $company_id, int $points_to_redeem, int $order_id)
    {
        $db = Database::getInstance();
        $balance = self::getBalance($user_id, $company_id);

        if ($balance < $points_to_redeem) {
            throw new Exception("Nedostatok vernostných bodov.");
        }

        $db->execute("
            UPDATE user_loyalty_balances SET balance = balance - ? WHERE user_id = ? AND company_id = ?
        ", [$points_to_redeem, $user_id, $company_id]);

        $db->execute("
            INSERT INTO loyalty_points_history (user_id, company_id, order_id, points_changed, reason)
            VALUES (?, ?, ?, ?, ?)
        ", [$user_id, $company_id, $order_id, -$points_to_redeem, "Uplatnenie bodov pri rezervácii #{$order_id}"]);
    }

    /**
     * Get user's balance
     *
     * @param int|null $user_id    Customer user ID
     * @param int|null $company_id Tenant company ID
     * @return int Current available point balance
     */
    public static function getBalance(int|null $user_id, int|null $company_id)
    {
        $db = Database::getInstance();
        $row = $db->fetchRow("SELECT balance FROM user_loyalty_balances WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);
        return $row ? (int)$row['balance'] : 0;
    }
    /** hmm ale vlastne hodnota nemusi existovat do picky vidis to
     * moze byt */

    /**
         * Get settings
         *
         * @param int|null $company_id Tenant company ID
         * @return array<string, mixed>|null Loyalty settings row or null
         */
    public static function getSettings(int|null $company_id)
    {
        $db = Database::getInstance();
        return $db->fetchRow("SELECT * FROM loyalty_settings WHERE company_id = ?", [$company_id]);
    }
}
