<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Gift Card Service
 *
 * @package   App\Services\Payment
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Api\GiftCardController (validating vouchers during client checkout)
 *   - App\Controllers\Booking\BookingController (applying gift card discounts)
 *   - App\Services\Payment\StripeService / App\Services\Reservation\ReservationService (redemption upon order confirmation)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB connection and query execution
 * - Database Tables:
 *   - gift_cards: Queries code validity, updates remaining_balance and status ('active', 'expired', 'depleted')
 *   - gift_card_logs: Records transaction history linking gift_card_id, order_id, and amount_used
 */

namespace App\Services\Payment;

use App\Core\Classes\Database;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * GiftCardService
 *
 * Handles gift card logic and balance operations.
 *
 * Manages tenant-scoped voucher validation, expiration detection, balance debiting,
 * status transitions ('active' -> 'depleted'/'expired'), and transaction audit logging.
 */
class GiftCardService
{
    /**
     * Database instance.
     *
     * @var Database
     */
    private Database $db;

    /**
     * GiftCardService constructor.
     *
     * @param Database|null $db Optional database instance; falls back to singleton if omitted
     */
    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /**
     * Validates a gift card code for a specific company
     *
     * Verifies that the gift card belongs to the company, is marked active, has not passed
     * its expiration date (updating status to 'expired' if lapsed), and has positive remaining balance.
     *
     * @param string $code      Voucher code entered by customer
     * @param int    $companyId Tenant company ID owning the gift card
     * @return array|null Gift card data if valid and active, null otherwise
     */
    public function validateCode(string $code, int $companyId): ?array
    {
        try {
            // Retrieve active gift card matching code and company
            $gc = $this->db->fetchRow(
                "SELECT * FROM gift_cards WHERE company_id = ? AND code = ? AND status = 'active' LIMIT 1",
                [$companyId, $code]
            );

            if ($gc) {
                $nowDate = date('Y-m-d');
                // Check if card has expired; transition status if expired
                if (!empty($gc['expires_at']) && $gc['expires_at'] < $nowDate) {
                    $this->db->execute("UPDATE gift_cards SET status = 'expired' WHERE id = ?", [$gc['id']]);
                    return null;
                }

                // Verify positive remaining balance
                if ((float)$gc['remaining_balance'] > 0) {
                    return $gc;
                }
            }
        } catch (\Throwable $e) {
            // Log database or unexpected query error
            error_log("GiftCardService: validateCode error. " . $e->getMessage());
        }

        return null;
    }

    /**
     * Deducts amount from a gift card balance and logs the usage
     *
     * Caps the deduction amount at the available balance, updates remaining balance and status
     * (setting 'depleted' when zero balance reached), and writes an audit row to gift_card_logs.
     *
     * @param int   $giftCardId Primary key of gift card
     * @param float $amount     Amount in EUR to deduct
     * @param int   $orderId    Associated order ID using the balance
     * @return bool True if deduction succeeded, false if gift card missing or DB error
     */
    public function deductBalance(int $giftCardId, float $amount, int $orderId): bool
    {
        try {
            // Fetch target gift card row
            $gc = $this->db->fetchRow("SELECT * FROM gift_cards WHERE id = ?", [$giftCardId]);
            if (!$gc) {
                return false;
            }

            // Cap deduction to current remaining balance
            $currentBalance = (float)$gc['remaining_balance'];
            if ($currentBalance < $amount) {
                $amount = $currentBalance;
            }

            // Compute new remaining balance and corresponding status
            $newBalance = max(0.00, $currentBalance - $amount);
            $newStatus = ($newBalance <= 0) ? 'depleted' : 'active';

            // Update gift card record
            $this->db->execute(
                "UPDATE gift_cards SET remaining_balance = ?, status = ? WHERE id = ?",
                [$newBalance, $newStatus, $giftCardId]
            );

            // Insert audit log entry if funds were deducted
            if ($amount > 0) {
                $this->db->execute(
                    "INSERT INTO gift_card_logs (gift_card_id, order_id, amount_used) VALUES (?, ?, ?)",
                    [$giftCardId, $orderId, $amount]
                );
            }

            return true;
        } catch (\Throwable $e) {
            // Log failure details
            error_log("GiftCardService: deductBalance error. " . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieves the current balance of a gift card
     *
     * @param int $giftCardId Primary key of gift card
     * @return float Current remaining balance or 0.00 if not found / error
     */
    public function getBalance(int $giftCardId): float
    {
        try {
            // Query remaining balance
            $balance = $this->db->fetchValue("SELECT remaining_balance FROM gift_cards WHERE id = ?", [$giftCardId]);
            return $balance !== false ? (float)$balance : 0.00;
        } catch (\Throwable $e) {
            // Log retrieval failure
            error_log("GiftCardService: getBalance error. " . $e->getMessage());
            return 0.00;
        }
    }
}
