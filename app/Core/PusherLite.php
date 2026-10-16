<?php

declare(strict_types=1);

/**
 * Lightweight Zero-Dependency Pusher Channels REST Client
 *
 * Implements direct HTTP REST communication with the Pusher Channels WebSocket gateway
 * using PHP's native cURL extension, avoiding external SDK overhead.
 * Handles HMAC-SHA256 request authentication signing, MD5 payload checksums,
 * and JSON serialization for real-time notification broadcasting.
 *
 * Architectural Role: Real-time WebSocket Messaging Client
 * Upstream Callers:
 *   - Controllers: `ApiNotificationController`, `AdminReservationsController`, `ApiPusherDiagnosticsController`.
 *   - Services: `NotificationService`, `ReservationService`.
 * Downstream Dependencies:
 *   - PHP cURL extension (`curl_init`, `curl_setopt`, `curl_exec`).
 *   - Pusher Channels HTTP API (`https://api-{cluster}.pusher.com`).
 */
namespace App\Core;

use function curl_close;
use function is_array;

/**
 * Minimal Pusher event dispatcher utilizing cURL and HMAC-SHA256 signatures.
 */
class PusherLite
{
    /**
     * Initialize PusherLite with application credentials.
     *
     * @param string $appId Pusher Application ID
     * @param string $key Pusher Client App Key
     * @param string $secret Pusher Secret Key used for HMAC signing
     * @param string $cluster Cluster identifier (e.g. 'eu', 'mt1')
     */
    public function __construct(private string $appId, private string $key, private string $secret, private string $cluster)
    {
    }

    /**
     * Trigger a real-time event broadcast on one or more Pusher channels.
     *
     * Constructs canonical HTTP POST request string, generates MD5 body hash and
     * HMAC-SHA256 authorization signature, and executes synchronous cURL request
     * with a 5-second timeout constraint.
     *
     * @param string|array $channels Single channel name or array of channel names
     * @param string $event Event identifier name (e.g. 'booking.created', 'chat.message')
     * @param array $data Event payload data map to broadcast
     * @return ?array Decoded response array from Pusher on success, or null on failure
     */
    public function trigger(string|array $channels, string $event, array $data): ?array
    {
        if (!$this->appId || !$this->key || !$this->secret || !$this->cluster) {
            return null;
        }

        $host = "api-{$this->cluster}.pusher.com";
        $path = "/apps/{$this->appId}/events";

        $payload = json_encode([
            'name' => $event,
            'channels' => is_array($channels) ? $channels : [$channels],
            'data' => json_encode($data)
        ]);

        $auth_timestamp = time();
        $auth_version = '1.0';
        $body_md5 = md5($payload);

        $string_to_sign = "POST\n$path\nauth_key={$this->key}&auth_timestamp=$auth_timestamp&auth_version=$auth_version&body_md5=$body_md5";
        $auth_signature = hash_hmac('sha256', $string_to_sign, $this->secret);

        $url = "https://$host$path?auth_key={$this->key}&auth_timestamp=$auth_timestamp&auth_version=$auth_version&body_md5=$body_md5&auth_signature=$auth_signature";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Connection: keep-alive'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($response === false) {
            error_log("[PusherLite] cURL error triggering event '$event' on channel(s) " . json_encode(is_array($channels) ? $channels : [$channels]) . ": $curlError");
            return null;
        }

        if ($httpCode !== 200) {
            error_log("[PusherLite] HTTP $httpCode triggering event '$event' on channel(s) " . json_encode(is_array($channels) ? $channels : [$channels]) . ": $response");
        }

        return json_decode($response, true);
    }
}
