<?php

namespace App\Controllers\Api;

use App\Core\Classes\BaseController;
use App\Core\Classes\Database;

/**
 * Controller handling gift card issuance, cancellation, redemption validation, and purchasing.
 */
class ApiGiftCardsController extends BaseController
{
    /**
     * Generates a new gift card with unique redemption code for company.
     *
     * @return void
     */
    public function generate()
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        header('Content-Type: application/json');

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            echo json_encode(['success' => false, 'error' => 'Not authenticated']);
            return;
        }

        $value = (float)(request()->post('value') ?? 0);
        $expires_at = !empty(request()->post('expires_at')) ? request()->post('expires_at') : null;

        if ($value <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid value']);
            return;
        }

        // Generate a random unique code (e.g. LAV-1234-5678)
        $code = 'LAV-' . strtoupper(substr(md5(uniqid('', true)), 0, 4)) . '-' . strtoupper(substr(md5(uniqid('', true)), 4, 4));

        $db = Database::getInstance();
        $db->execute("
            INSERT INTO gift_cards (company_id, code, initial_value, remaining_balance, expires_at, status)
            VALUES (?, ?, ?, ?, ?, 'active')
        ", [$company_id, $code, $value, $value, $expires_at]);

        echo json_encode(['success' => true]);
    }

    /**
     * Cancels an existing gift card by identifier.
     *
     * @return void
     */
    public function cancel()
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        header('Content-Type: application/json');

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            echo json_encode(['success' => false, 'error' => 'Not authenticated']);
            return;
        }

        $id = (int)(request()->post('id') ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid ID']);
            return;
        }

        $db = Database::getInstance();

        // Ensure the gift card belongs to this company
        $gc = $db->fetchRow("SELECT * FROM gift_cards WHERE id = ? AND company_id = ?", [$id, $company_id]);
        if (!$gc) {
            echo json_encode(['success' => false, 'error' => 'Not found or permission denied']);
            return;
        }

        $db->execute("UPDATE gift_cards SET status = 'cancelled' WHERE id = ?", [$id]);

        echo json_encode(['success' => true]);
    }

    /**
     * Validates a gift card code and returns active remaining balance.
     *
     * @return void
     */
    public function validate()
    {
        $this->requireMethod('POST');
        header('Content-Type: application/json');

        $input = request()->getPostArray();
        if (empty($input)) {
            $input = $GLOBALS['JSON_INPUT'] ?? ($GLOBALS['JSON_INPUT'] ?? json_decode(($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input")), true)) ?? [];
        }

        $company_id = (int)($input['company_id'] ?? 0);
        $code = trim($input['code'] ?? '');

        if (!$company_id || empty($code)) {
            echo json_encode(['success' => false, 'error' => 'Chýba kód poukážky.']);
            return;
        }

        $db = Database::getInstance();
        $gc = $db->fetchRow("SELECT * FROM gift_cards WHERE company_id = ? AND code = ?", [$company_id, $code]);

        if (!$gc) {
            echo json_encode(['success' => false, 'error' => 'Neplatný kód poukážky.']);
            return;
        }

        if ($gc['status'] !== 'active') {
            $msg = $gc['status'] === 'depleted' ? 'vyčerpaná' : 'neplatná/zrušená';
            echo json_encode(['success' => false, 'error' => "Táto poukážka je $msg."]);
            return;
        }

        if (!empty($gc['expires_at']) && strtotime((string)$gc['expires_at']) < time()) {
            $db->execute("UPDATE gift_cards SET status = 'expired' WHERE id = ?", [$gc['id']]);
            echo json_encode(['success' => false, 'error' => 'Táto poukážka už expirovala.']);
            return;
        }

        if ((float)$gc['remaining_balance'] <= 0) {
            $db->execute("UPDATE gift_cards SET status = 'depleted' WHERE id = ?", [$gc['id']]);
            echo json_encode(['success' => false, 'error' => 'Tento poukaz je vyčerpaný.']);
            return;
        }

        echo json_encode([
            'success' => true,
            'balance' => (float)$gc['remaining_balance']
        ]);
    }

    /**
     * Creates a gift card purchase session via Stripe Checkout.
     *
     * @return void
     */
    public function purchase()
    {
        $this->requireMethod('POST');
        header('Content-Type: application/json');

        $company_id = (int)(request()->post('company_id') ?? 0);
        $value = (float)(request()->post('value') ?? 0);

        $buyer_email = trim(request()->post('buyer_email') ?? '');
        $buyer_name = trim(request()->post('buyer_name') ?? '');
        $recipient_email = trim(request()->post('recipient_email') ?? '');
        $recipient_message = trim(request()->post('recipient_message') ?? '');

        if ($company_id <= 0 || $value <= 0 || empty($buyer_email) || empty($buyer_name)) {
            echo json_encode(['success' => false, 'error' => 'Chýbajú povinné údaje']);
            return;
        }

        $stripe_sec = get_option("company_{$company_id}_stripe_sec", '');
        if (!$stripe_sec) {
            echo json_encode(['success' => false, 'error' => 'Predajca neprijíma platby kartou.']);
            return;
        }

        $db = Database::getInstance();

        // Ensure buyer exists
        $user = $db->fetchRow("SELECT id FROM users WHERE email = ?", [$buyer_email]);
        if (!$user) {
            $pwd = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
            $db->execute("INSERT INTO users (email, firstname, lastname, password, role) VALUES (?, ?, '', ?, 'user')", [
                $buyer_email,
                $buyer_name,
                $pwd
            ]);
            $buyer_user_id = (int)$db->lastInsertId();
        } else {
            $buyer_user_id = (int)$user['id'];
        }

        // Generate a random unique code (e.g. LAV-1234-5678)
        $code = 'LAV-' . strtoupper(substr(md5(uniqid('', true)), 0, 4)) . '-' . strtoupper(substr(md5(uniqid('', true)), 4, 4));

        $db->execute("
            INSERT INTO gift_cards (company_id, code, initial_value, remaining_balance, status, buyer_user_id, recipient_email, recipient_message)
            VALUES (?, ?, ?, ?, 'pending_payment', ?, ?, ?)
        ", [$company_id, $code, $value, $value, $buyer_user_id, $recipient_email, $recipient_message]);

        $gc_id = (int)$db->lastInsertId();

        $domain = "https://" . get_option("company_{$company_id}_subdomain", 'www') . "." . APP_DOMAIN;
        $success_url = $domain . "/verify_payment?session_id={CHECKOUT_SESSION_ID}&type=gift_card&gc_id=" . $gc_id;
        $cancel_url = $domain . "/gift-cards?company=" . $company_id;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_USERPWD, $stripe_sec . ":");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'success_url' => $success_url,
            'cancel_url' => $cancel_url,
            'client_reference_id' => 'gc_' . $gc_id,
            'customer_email' => $buyer_email,
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => strtolower(get_option("company_{$company_id}_currency", 'eur')),
                        'product_data' => [
                            'name' => 'Darčeková poukážka (' . $buyer_name . ')',
                        ],
                        'unit_amount' => (int)round($value * 100),
                    ],
                    'quantity' => 1,
                ],
            ],
            'metadata' => [
                'company_id' => $company_id,
                'gc_id' => $gc_id
            ]
        ]));
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 200) {
            $response = json_decode($result, true);
            echo json_encode(['success' => true, 'checkout_url' => $response['url']]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Chyba pri vytváraní platby.']);
        }
    }
}
