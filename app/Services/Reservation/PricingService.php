<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Reservation Pricing & Discounts Service
 *
 * @package   App\Services\Reservation
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\Reservation\ReservationService (computes final total and ledger adjustments during order creation)
 *   - App\Controllers\Booking\BookingController (dynamic cart price preview via AJAX)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB singleton for package, coupon, and gift card validation
 *   - App\Services\LoyaltyService: Loyalty points balance queries and redemption calculation
 * - Database Tables:
 *   - user_packages, company_package_services, user_package_usages: Package validation and entitlement deduction
 *   - company_coupons: Promo code verification, date validity, max uses tracking
 *   - gift_cards: Gift card balance validation and immediate debiting
 */

namespace App\Services\Reservation;

use App\Core\Classes\Database;
use Exception;
use App\Services\LoyaltyService;

/**
 * Service managing comprehensive pricing computation and multi-tiered discount evaluation.
 *
 * Sequentially applies purchased user service packages, promotional coupons (percentage or fixed),
 * active gift cards, and customer loyalty rewards points to derive net payable amounts.
 */
class PricingService
{
    /**
     * Database singleton instance.
     *
     * @var Database
     */
    private Database $db;

    /**
     * PricingService constructor.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Calculates the final payable price for a reservation, applying all eligible discounts by reference.
     *
     * Processing pipeline:
     * 1. Evaluates user prepaid packages; if valid and uses remain, service price becomes 0.00.
     * 2. Evaluates promotional coupons (date windows, max usage limits, fixed or percentage discount).
     * 3. Evaluates gift card balance against remaining total, updating gift card balance in DB.
     * 4. Evaluates loyalty points redemption according to company-specific loyalty rules.
     *
     * @param int         $company_id                Company/tenant ID
     * @param int         $service_id                Service ID
     * @param int|null    $user_id                   Client user ID or null for guest
     * @param float       $servicePrice              Base price of the service
     * @param float       $addonPriceTotal           Cumulative price of selected service addons
     * @param string|null $coupon_code               Promo coupon code (passed by ref, cleared if invalid)
     * @param string|null $gift_card_code            Gift card voucher code (passed by ref, cleared if invalid)
     * @param int|null    $gift_card_id              Gift card DB primary key (output by ref)
     * @param int|null    $user_package_id           Prepaid package ID (passed by ref, cleared if exhausted)
     * @param int         $loyalty_points_requested  Number of loyalty points requested for redemption
     * @param float       $discount_amount           Total promotional/loyalty discount amount (output by ref)
     * @param float       $gift_card_discount        Total gift card monetary deduction (output by ref)
     * @param int         $loyalty_points_used       Actual count of loyalty points redeemed (output by ref)
     * @return float Final net amount to be paid by customer (>= 0.00)
     */
    public function calculateFinalPrice(
        int $company_id,
        int $service_id,
        ?int $user_id,
        float $servicePrice,
        float $addonPriceTotal,
        ?string &$coupon_code,
        ?string &$gift_card_code,
        ?int &$gift_card_id,
        ?int &$user_package_id,
        int $loyalty_points_requested,
        float &$discount_amount,
        float &$gift_card_discount,
        int &$loyalty_points_used
    ): float {
        // Handle User Package
        if ($user_package_id && $user_id) {
            $up = $this->db->fetchRow("SELECT * FROM user_packages WHERE id = ? AND user_id = ? AND company_id = ? AND status = 'active'", [$user_package_id, $user_id, $company_id]);
            if ($up) {
                // Check if package has expired
                if (!empty($up['expires_at']) && strtotime((string)$up['expires_at']) < time()) {
                    $this->db->execute("UPDATE user_packages SET status = 'expired' WHERE id = ?", [$up['id']]);
                    $up = null;
                    $user_package_id = null;
                }
            }

            if ($up) {
                // Check quota allocated for this service in the package
                $qty = (int) $this->db->fetchValue("SELECT quantity FROM company_package_services WHERE package_id = ? AND service_id = ?", [$up['package_id'], $service_id]);
                if ($qty > 0) {
                    $used = (int) $this->db->fetchValue("SELECT COUNT(id) FROM user_package_usages WHERE user_package_id = ? AND service_id = ?", [$user_package_id, $service_id]);
                    if ($used < $qty) {
                        // Fully covers service fee
                        $servicePrice = 0.00;
                    } else {
                        $user_package_id = null;
                    }
                } else {
                    $user_package_id = null;
                }
            } else {
                $user_package_id = null;
            }
        } else {
            $user_package_id = null;
        }

        // Sum service price and addons
        $totalPrice = $servicePrice + $addonPriceTotal;
        $discount_amount = 0.00;

        // Handle Coupon
        if (!empty($coupon_code)) {
            $coupon = $this->db->fetchRow("SELECT * FROM company_coupons WHERE company_id = ? AND code = ? AND is_active = 1 LIMIT 1", [$company_id, $coupon_code]);
            if ($coupon) {
                $now = date('Y-m-d H:i:s');
                $validDate = true;
                if (!empty($coupon['starts_at']) && $coupon['starts_at'] > $now) {
                    $validDate = false;
                }
                if (!empty($coupon['expires_at']) && $coupon['expires_at'] < $now) {
                    $validDate = false;
                }

                // Check usage caps
                $max_uses = (int) $coupon['max_uses'];
                $uses_count = (int) $coupon['uses_count'];
                $validUses = $max_uses === 0 || $uses_count < $max_uses;

                if ($validDate && $validUses) {
                    $discount_type = $coupon['discount_type'];
                    $discount_value = (float) $coupon['discount_value'];

                    // Compute percent or fixed deduction
                    if ($discount_type === 'percent') {
                        $discount_amount = round($totalPrice * ($discount_value / 100.0), 2);
                    } elseif ($discount_type === 'fixed') {
                        $discount_amount = round(min($discount_value, $totalPrice), 2);
                    }

                    // Increment usage counter
                    $this->db->execute("UPDATE company_coupons SET uses_count = uses_count + 1 WHERE id = ?", [$coupon['id']]);
                } else {
                    $coupon_code = null;
                }
            } else {
                $coupon_code = null;
            }
        }
        $final_price_after_coupon = max(0.00, $totalPrice - $discount_amount);

        // Handle Gift Card
        $gift_card_discount = 0.00;
        $gift_card_id = null;
        if (!empty($gift_card_code) && $final_price_after_coupon > 0) {
            $gc = $this->db->fetchRow("SELECT * FROM gift_cards WHERE company_id = ? AND code = ? AND status = 'active' LIMIT 1", [$company_id, $gift_card_code]);
            if ($gc) {
                $validDate = true;
                $nowDate = date('Y-m-d');
                if (!empty($gc['expires_at']) && $gc['expires_at'] < $nowDate) {
                    $validDate = false;
                    $this->db->execute("UPDATE gift_cards SET status = 'expired' WHERE id = ?", [$gc['id']]);
                }

                if ($validDate && $gc['remaining_balance'] > 0) {
                    $gift_card_id = $gc['id'];
                    $gift_card_discount = min((float)$gc['remaining_balance'], $final_price_after_coupon);

                    $new_balance = (float)$gc['remaining_balance'] - $gift_card_discount;
                    $new_status = ($new_balance <= 0) ? 'depleted' : 'active';

                    // Update voucher balance and depleted status
                    $this->db->execute("UPDATE gift_cards SET remaining_balance = ?, status = ? WHERE id = ?", [$new_balance, $new_status, $gc['id']]);
                } else {
                    $gift_card_code = null;
                }
            } else {
                $gift_card_code = null;
            }
        }

        $final_price = max(0.00, $final_price_after_coupon - $gift_card_discount);

        // Handle Loyalty Points
        $loyalty_points_used = 0;
        if ($loyalty_points_requested > 0 && $final_price > 0 && $user_id) {
            if (class_exists(LoyaltyService::class)) {
                $loyalty_settings = LoyaltyService::getSettings($company_id);

                if ($loyalty_settings && $loyalty_settings['is_active']) {
                    $min_points = (int)$loyalty_settings['min_points_to_redeem'];
                    $discount_per_point = (float)$loyalty_settings['discount_per_point'];

                    // Validate minimum redemption threshold and current user point balance
                    if ($loyalty_points_requested >= $min_points) {
                        $current_balance = LoyaltyService::getBalance($user_id, $company_id);
                        if ($loyalty_points_requested <= $current_balance) {
                            $max_discount_possible = $loyalty_points_requested * $discount_per_point;

                            $loyalty_discount = min($max_discount_possible, $final_price);
                            $loyalty_points_used = (int)ceil($loyalty_discount / $discount_per_point);

                            $final_price = max(0.00, $final_price - $loyalty_discount);
                            $discount_amount += $loyalty_discount;
                        }
                    }
                }
            }
        }

        return $final_price;
    }
}
