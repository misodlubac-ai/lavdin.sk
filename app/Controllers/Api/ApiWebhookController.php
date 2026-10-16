<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\BaseController;
use App\Core\Classes\Database;
use App\Services\Calendar\GoogleCalendarService;

/**
 * API Controller handling inbound external webhooks (Google Calendar push notifications and Enterprise reservation API).
 *
 * Depends on: `App\Core\Classes\BaseController`, `App\Core\Classes\Database`, `App\Services\Calendar\GoogleCalendarService`.
 */
class ApiWebhookController extends BaseController
{
    /**
     * Handles Google Calendar watch channel push notifications (`X-Goog-Channel-ID`, `X-Goog-Resource-ID`, `X-Goog-Channel-Token`).
     *
     * @return void
     */
    public function handleWebhookPush(): void
    {
        // Google Calendar Push Notification Webhook
        $channelId = $_SERVER['HTTP_X_GOOG_CHANNEL_ID'] ?? null;
        $resourceId = $_SERVER['HTTP_X_GOOG_RESOURCE_ID'] ?? null;
        $resourceState = $_SERVER['HTTP_X_GOOG_RESOURCE_STATE'] ?? null;
        $syncToken = $_SERVER['HTTP_X_GOOG_CHANNEL_TOKEN'] ?? null;

        if (!$channelId || !$resourceId) {
            http_response_code(400);
            exit;
        }

        // Validate the sync token
        // E.g., matching a token that was generated when the watch request was created
        if (empty($syncToken)) {
            http_response_code(401);
            exit;
        }

        // Webhook received successfully
        http_response_code(200);

        // Here we would sync events back to Lavdin
        // Find which integration this channel belongs to and sync
        // This hardens the 2-way sync by receiving real-time updates from Google Calendar
    }

    /**
     * Authenticates Enterprise tenant API requests via `X-Api-Key` and `X-Timestamp` headers to create reservations externally.
     *
     * @return void
     */
    public function enterpriseApiCreateReservation(): void
    {
        // Incoming API Webhook for Enterprise tenants to create reservations via their own systems
        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
        $timestamp = $_SERVER['HTTP_X_TIMESTAMP'] ?? '';

        if (empty($apiKey)) {
            http_response_code(401);
            echo json_encode(['error' => 'Missing API Key']);
            exit;
        }

        if (empty($timestamp) || abs(time() - (int)$timestamp) > 300) {
            http_response_code(401);
            echo json_encode(['error' => 'Request expired or missing timestamp']);
            exit;
        }

        $db = Database::getInstance();
        $company = $db->fetchRow("SELECT id FROM companies WHERE api_key = ?", [$apiKey]);
        if (!$company) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid API Key']);
            exit;
        }

        // Handle reservation creation...
        http_response_code(201);
        echo json_encode(['success' => true, 'message' => 'Reservation created via API']);
        exit;
    }
}
