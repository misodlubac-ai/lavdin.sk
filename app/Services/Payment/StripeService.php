<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Stripe Payment Gateway Service
 *
 * @package   App\Services\Payment
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Payment\PaymentController: Processing checkout redirects and status polling
 *   - App\Controllers\Booking\BookingController: Deposit collection and reservation confirmation
 *   - App\Services\WebhookService: Asynchronous payment status verification via Stripe webhooks
 * - Downstream Dependencies:
 *   - Stripe REST API v1 (https://api.stripe.com/v1/checkout/sessions, payment_intents)
 *   - PHP cURL extension: HTTP client for secure API calls
 *   - Native hash functions: hash_hmac('sha256'), hash_equals() for webhook verification
 * - Environment Configuration:
 *   - STRIPE_SECRET_KEY: Secret API key for authentication via HTTP Basic auth
 * - Database Tables:
 *   - None directly accessed (session IDs and transaction references stored by calling controllers/models)
 */

namespace App\Services\Payment;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * StripeService
 *
 * Handles Stripe integrations via cURL.
 *
 * Provides lightweight HTTP client integration with Stripe API without requiring the heavy Stripe PHP SDK.
 * Supports Hosted Checkout Sessions, direct Payment Intents for deposits, status verification,
 * and cryptographically secure webhook signature verification (HMAC-SHA256).
 */
class StripeService
{
    /**
     * Stripe Secret API Key.
     *
     * @var string
     */
    private string $secretKey;

    /**
     * StripeService constructor.
     *
     * @param string $secretKey Optional Stripe secret API key; falls back to STRIPE_SECRET_KEY env variable
     */
    public function __construct(string $secretKey = '')
    {
        $this->secretKey = $secretKey ?: env('STRIPE_SECRET_KEY');
    }

    /**
     * Creates a Stripe Checkout Session
     *
     * Formats line items and redirection endpoints, sets permitted shipping countries (SK, CZ, AT, HU, PL, DE),
     * and executes a POST request to /v1/checkout/sessions.
     *
     * @param array  $lineItems  Array of formatted line items with price_data/quantity
     * @param string $successUrl Redirect URL upon successful payment
     * @param string $cancelUrl  Redirect URL if client cancels checkout
     * @param array  $metadata   Optional metadata containing client_reference_id, customer_email, custom tags
     * @return string|null Checkout Session URL for client redirection, or null on error
     */
    public function createCheckoutSession(array $lineItems, string $successUrl, string $cancelUrl, array $metadata = []): ?string
    {
        // Abort if secret API key is missing
        if (empty($this->secretKey)) {
            error_log("StripeService: missing secret key");
            return null;
        }

        // Prepare POST body parameters according to Stripe Checkout API specification
        $postData = [
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'line_items' => $lineItems,
            'shipping_address_collection' => [
                'allowed_countries' => ['SK', 'CZ', 'AT', 'HU', 'PL', 'DE'],
            ],
            'billing_address_collection' => 'required',
        ];

        if (!empty($metadata['client_reference_id'])) {
            $postData['client_reference_id'] = $metadata['client_reference_id'];
        }

        if (!empty($metadata['customer_email'])) {
            $postData['customer_email'] = $metadata['customer_email'];
        }

        if (isset($metadata['metadata']) && is_array($metadata['metadata'])) {
            $postData['metadata'] = $metadata['metadata'];
        }

        // Initialize cURL session with Stripe API credentials
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_USERPWD, "{$this->secretKey}:");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Verify successful response and extract checkout URL
        if ($httpCode === 200 && $result) {
            $response = json_decode($result, true);
            return $response['url'] ?? null;
        }

        error_log("StripeService: Failed to create checkout session. Response: $result");
        return null;
    }

    /**
     * Verifies a Payment Intent status
     *
     * Queries either Checkout Sessions API (if prefixed with cs_) or Payment Intents API (if pi_).
     *
     * @param string $paymentIntentId Stripe identifier (cs_* or pi_*)
     * @return array Decoded JSON response array or error details
     */
    public function verifyPaymentIntent(string $paymentIntentId): array
    {
        if (empty($this->secretKey)) {
            error_log("StripeService: missing secret key");
            return ['status' => 'error', 'message' => 'Missing Stripe secret key'];
        }

        $ch = curl_init();
        // Route query depending on checkout session or direct payment intent prefix
        if (str_starts_with($paymentIntentId, 'cs_')) {
            curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions/" . urlencode($paymentIntentId));
        } else {
            curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/payment_intents/" . urlencode($paymentIntentId));
        }

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, "{$this->secretKey}:");

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Return parsed payload on HTTP 200 OK
        if ($httpCode === 200 && $response) {
            return json_decode($response, true) ?: [];
        }

        error_log("StripeService: verifyPaymentIntent failed. Response: $response");
        return [];
    }

    /**
     * Creates a Payment Intent for a deposit
     *
     * Converts the monetary amount to cents (integer) and requests creation of a PaymentIntent.
     *
     * @param float  $amount   Monetary amount in standard units (e.g. 15.50 EUR)
     * @param string $currency Three-letter ISO currency code (default: 'eur')
     * @param array  $metadata Optional associative array of metadata tags
     * @return array Decoded response payload containing client_secret, id, and status
     */
    public function createDepositPaymentIntent(float $amount, string $currency = 'eur', array $metadata = []): array
    {
        if (empty($this->secretKey)) {
            error_log("StripeService: missing secret key");
            return [];
        }

        // Convert amount to minor currency units (cents)
        $postData = [
            'amount' => (int) round($amount * 100),
            'currency' => strtolower($currency),
            'metadata' => $metadata
        ];

        // Execute API request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/payment_intents");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_USERPWD, "{$this->secretKey}:");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            return json_decode($response, true) ?: [];
        }

        error_log("StripeService: createDepositPaymentIntent failed. Response: $response");
        return [];
    }

    /**
     * Verifies and parses a Stripe webhook event
     *
     * Deconstructs Stripe-Signature header (timestamp 't' and signature schemes 'v1'),
     * generates expected HMAC-SHA256 signature, and performs constant-time comparison.
     *
     * @param string $payload   Raw request body payload
     * @param string $sigHeader Value of HTTP 'Stripe-Signature' header
     * @param string $secret    Webhook signing endpoint secret (whsec_...)
     * @return array Decoded webhook payload array if signature is valid, empty array otherwise
     */
    public function constructWebhookEvent(string $payload, string $sigHeader, string $secret): array
    {
        if (empty($payload) || empty($sigHeader) || empty($secret)) {
            return [];
        }

        // Parse key-value pairs from Stripe-Signature header
        $parsedSig = [];
        foreach (explode(',', $sigHeader) as $part) {
            $parts = explode('=', $part, 2);
            if (count($parts) === 2) {
                $parsedSig[$parts[0]][] = $parts[1];
            }
        }

        $timestamp = $parsedSig['t'][0] ?? '';
        $signatures = $parsedSig['v1'] ?? [];

        if (empty($timestamp) || empty($signatures)) {
            return [];
        }

        // Calculate expected HMAC SHA-256 hash using signing secret
        $signedPayload = "$timestamp.$payload";
        $expectedSignature = hash_hmac('sha256', $signedPayload, $secret);

        // Constant-time comparison across provided signatures
        $isValid = false;
        foreach ($signatures as $signature) {
            if (hash_equals($expectedSignature, $signature)) {
                $isValid = true;
                break;
            }
        }

        if (!$isValid) {
            error_log("StripeService: Invalid webhook signature.");
            return [];
        }

        // Return parsed event array
        return json_decode($payload, true) ?: [];
    }
}
