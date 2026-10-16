<?php

declare(strict_types=1);

/**
 * Lavdin.sk - Local Services & Appointment Booking Platform
 *
 * Architecture Role: Outbound Webhook Dispatcher Service
 * Subsystem: Services / Integration
 *
 * Responsibilities:
 * - Dispatches asynchronous HTTP POST notifications to third-party endpoints registered by tenant businesses.
 * - Signs outbound payloads using HMAC SHA-256 signatures (`X-Lavdin-Signature`) for tamper resistance and authenticity.
 * - Offloads HTTP transport execution to detached background CLI processes (`exec()`) to prevent latency in HTTP request cycles.
 * - Formats standard event envelopes including event name, Unix timestamp, and structured payload data.
 *
 * Callers / Consumers:
 * - Booking controllers and services (`App\Services\Reservation\ReservationService`, `App\Models\Booking`)
 * - Payment webhooks and order lifecycle events (`App\Services\Payment\StripeService`, `App\Models\Order`)
 * - Customer registration and profile management flows
 *
 * Database / Configuration:
 * - Reads company configuration options: `company_{$companyId}_webhook_url` and `company_{$companyId}_webhook_secret` via `get_option()`.
 *
 * @package App\Services
 */

namespace App\Services;

/**
 * Class WebhookService
 *
 * Service responsible for asynchronous delivery of outbound webhooks to tenant endpoints,
 * incorporating HMAC SHA-256 signature generation and non-blocking background CLI execution.
 */
class WebhookService
{
    /**
     * Dispatch an outbound webhook event asynchronously for a specific company tenant.
     *
     * Looks up the company's registered webhook endpoint URL and signing secret. If configured,
     * serializes the payload and spawns a background PHP CLI process to execute `sendPayload`
     * without blocking the calling HTTP request thread.
     *
     * @param int $companyId Unique tenant identifier.
     * @param string $event Event identifier name (e.g. 'booking.created', 'booking.cancelled', 'order.paid').
     * @param array<string, mixed> $payload Associative array containing event-specific data.
     * @return void
     */
    public static function fire(int $companyId, string $event, array $payload): void
    {
        // Retrieve tenant webhook endpoint URL from system settings
        $url = get_option("company_{$companyId}_webhook_url", '');
        if (empty($url)) {
            // Exit early if the tenant has not configured a webhook receiver
            return;
        }

        // Retrieve optional HMAC secret key for payload signing
        $secret = get_option("company_{$companyId}_webhook_secret", '');

        // Safely escape parameters for safe shell execution in detached CLI process
        $payloadJson = escapeshellarg(json_encode($payload));
        $urlSafe = escapeshellarg($url);
        $secretSafe = escapeshellarg($secret);
        $eventSafe = escapeshellarg($event);

        // Build inline PHP script string to load this class and trigger synchronous delivery
        $phpCode = "require '" . __FILE__ . "'; \\App\\Services\\WebhookService::sendPayload($urlSafe, $secretSafe, $eventSafe, $payloadJson);";

        // Background the webhook sendPayload via exec()
        exec("php -r " . escapeshellarg($phpCode) . " > /dev/null 2>&1 &");
    }

    /**
     * Deliver the HTTP POST webhook request synchronously via cURL.
     *
     * Invoked primarily from detached background CLI processes spawned by `fire()`.
     * Assembles the standardized JSON event envelope, generates an HMAC SHA-256 signature
     * if a secret key is provided, and transmits the payload with a 5-second timeout.
     *
     * @param string $url Target endpoint URL.
     * @param string $secret HMAC shared secret key for signature calculation (optional).
     * @param string $event Event identifier string (e.g. 'booking.created').
     * @param string $payloadJson Raw JSON-encoded payload string.
     * @return void
     */
    public static function sendPayload(string $url, string $secret, string $event, string $payloadJson): void
    {
        // Construct canonical event envelope with metadata and decoded payload
        $data = json_encode([
            'event' => $event,
            'timestamp' => time(),
            'payload' => json_decode($payloadJson, true)
        ]);

        // Standard HTTP headers for webhook delivery
        $headers = [
            'Content-Type: application/json',
            'X-Lavdin-Event: ' . $event
        ];

        // Compute HMAC SHA-256 signature when secret is provided for receiver verification
        if (!empty($secret)) {
            $signature = hash_hmac('sha256', $data, $secret);
            $headers[] = 'X-Lavdin-Signature: ' . $signature;
        }

        // Initialize cURL handle and configure POST request options
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        // Hard timeout of 5 seconds to prevent hung network connections
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);

        // Execute outbound HTTP POST request and release resources
        curl_exec($ch);
        curl_close($ch);
    }
}

