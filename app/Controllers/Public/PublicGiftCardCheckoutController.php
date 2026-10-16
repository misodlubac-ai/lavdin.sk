<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Mail;
use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Controller for public gift card purchases and Stripe checkout callbacks.
 *
 * HTTP Endpoints:
 * - POST /api/gift-cards/purchase
 * - GET /checkout/gift-card/success
 *
 * Authorization:
 * - Public guest access allowed.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Mail (email notification with gift code)
 * - Stripe API (Checkout Sessions)
 * - View::renderPage()
 */
class PublicGiftCardCheckoutController
{
    /**
     * Initializes Stripe checkout session for purchasing a company gift card.
     *
     * HTTP Method: POST
     * Response: JSON {"success": true, "checkout_url": "..."} or {"success": false, "error": "..."}
     *
     * @return void
     */
    public function process()
    {
        extract($GLOBALS, EXTR_SKIP);

        $company_id = request()->post('company_id') ?? null;
        $amount = (float)(request()->post('amount') ?? 0);
        $recipient_email = request()->post('recipient_email') ?? null;
        $recipient_message = request()->post('recipient_message') ?? null;

        if (!$company_id || $amount <= 0 || !$recipient_email) {
            echo json_encode(['success' => false, 'error' => 'Neplatné údaje pre poukážku.']);
            exit;
        }

        $db = Database::getInstance();
        $company = $db->fetchRow("SELECT * FROM companies WHERE id = ?", [$company_id]);
        if (!$company) {
            echo json_encode(['success' => false, 'error' => 'Firma neexistuje.']);
            exit;
        }

        $stripe_sec = get_option("company_{$company_id}_stripe_sec", '');
        if (empty($stripe_sec)) {
            echo json_encode(['success' => false, 'error' => 'Firma neprijíma online platby (Stripe nie je nastavený).']);
            exit;
        }

        $buyer_user_id = $_SESSION['user_id'] ?? null;

        $checkout_payload = json_encode([
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'success_url' => APP_PROTOCOL . APP_DOMAIN . "/checkout/gift-card/success?session_id={CHECKOUT_SESSION_ID}&company_id=$company_id",
            'cancel_url' => APP_PROTOCOL . APP_DOMAIN . "/{$company['subdomain']}",
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'eur',
                        'product_data' => [
                            'name' => 'Darčeková poukážka (' . $company['name'] . ')',
                        ],
                        'unit_amount' => (int)round($amount * 100),
                    ],
                    'quantity' => 1,
                ],
            ],
            'metadata' => [
                'type' => 'gift_card',
                'company_id' => $company_id,
                'amount' => $amount,
                'recipient_email' => $recipient_email,
                'recipient_message' => substr($recipient_message ?? '', 0, 450),
                'buyer_user_id' => $buyer_user_id
            ]
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, "$stripe_sec:");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(json_decode($checkout_payload, true)));

        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($http_code === 200) {
            $response = json_decode($result, true);
            if (isset($response['url'])) {
                echo json_encode(['success' => true, 'checkout_url' => $response['url']]);
                exit;
            }
        }

        echo json_encode(['success' => false, 'error' => 'Chyba pri vytváraní platby (Stripe). Skúste to neskôr.']);
        exit;
    }

    /**
     * Handles Stripe checkout success callback, verifies payment, and issues gift card code.
     *
     * HTTP Method: GET
     *
     * @return void
     */
    public function success()
    {
        extract($GLOBALS, EXTR_SKIP);
        $session_id = request()->get('session_id') ?? '';
        $company_id = request()->get('company_id') ?? '';

        if (!$session_id || !$company_id) {
            die("Neplatná relácia.");
        }

        $db = Database::getInstance();
        $company = $db->fetchRow("SELECT * FROM companies WHERE id = ?", [$company_id]);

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

        $metadata = $sessionData['metadata'] ?? [];
        if (($metadata['type'] ?? '') !== 'gift_card') {
            die("Toto nie je relácia pre darčekovú poukážku.");
        }

        // Ensure we don't generate the card twice for the same session (Idempotency check)
        $existing = $db->fetchRow("SELECT id, code FROM gift_cards WHERE metadata_session_id = ?", [$session_id]);
        if ($existing) {
            $code = $existing['code'];
            $amount = (float)$metadata['amount'];
            $recipient_email = $metadata['recipient_email'];
            View::renderPage('Public/ECommerce/gift_card_success', get_defined_vars());
            return;
        }

        $amount = (float)$metadata['amount'];
        $recipient_email = $metadata['recipient_email'];
        $recipient_message = $metadata['recipient_message'];
        $buyer_user_id = $metadata['buyer_user_id'] ? (int)$metadata['buyer_user_id'] : null;

        // Generate Code
        $code = 'GC-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 8));

        // Insert into DB
        // Add metadata_session_id column if not exists
        try {
            $db->execute("ALTER TABLE gift_cards ADD COLUMN metadata_session_id VARCHAR(255) NULL AFTER status;");
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Throwable $e) {
        }

        $db->execute("
            INSERT INTO gift_cards (company_id, buyer_user_id, code, initial_value, remaining_balance, recipient_email, recipient_message, expires_at, status, metadata_session_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, NULL, 'active', ?)
        ", [
            $company_id,
            $buyer_user_id,
            $code,
            $amount,
            $amount,
            $recipient_email,
            $recipient_message,
            $session_id
        ]);

        // Send Email to recipient
        $subject = "Darčeková poukážka od " . $company['name'];
        $body = "
            <h2>Dostali ste darčekovú poukážku!</h2>
            <p>Hodnota: <strong>" . number_format($amount, 2, ',', ' ') . " €</strong></p>
            <p>Váš kód: <strong>$code</strong></p>
            <p>Správa pre vás:</p>
            <blockquote>" . nl2br(htmlspecialchars($recipient_message)) . "</blockquote>
            <p>Poukážku si môžete uplatniť pri rezervácii služieb na <a href='" . APP_PROTOCOL . APP_DOMAIN . "/{$company['subdomain']}'>" . $company['name'] . "</a>.</p>
        ";

        try {
            Mail::send($recipient_email, $subject, $body, true);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Throwable $e) {
            // Ignore email errors to not break checkout flow
        }

        View::renderPage('Public/ECommerce/gift_card_success', get_defined_vars());
    }
}
