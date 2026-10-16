<?php

declare(strict_types=1);

/**
 * Lavdin Platform - In-App & Push Notification Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\Reservation\ReservationService (booking created/cancelled/rescheduled alerts)
 *   - App\Services\MessageService (new incoming chat message push alerts)
 *   - App\Controllers\Admin\* (administrative broadcast notifications)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB wrapper for notifications table insertion
 *   - App\Core\PusherLite: WebSocket trigger client for real-time browser badge updates
 *   - Pusher Beams REST API (https://{instanceId}.pushnotifications.pusher.com): Mobile/Web push via FCM/WebPush
 * - Database Tables:
 *   - notifications: In-app notification queue (user_id, company_id, title, message, type, link, created_at)
 */

namespace App\Services;

use App\Core\PusherLite;
use App\Core\Classes\Database;
use Exception;

use function defined;

/**
 * Service managing platform notifications across database storage, WebSockets, and Web Push.
 *
 * Dispatches targeted notifications to specific client users or merchant companies,
 * emits real-time WebSocket events via Pusher Channels, and publishes native mobile/browser
 * push notifications via Pusher Beams.
 */
class NotificationService
{
    /**
     * Database service instance.
     *
     * @var Database
     */
    private Database $db;

    /**
     * NotificationService constructor.
     *
     * @param Database $db Injected database service
     */
    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Send a notification to a specific user (Client)
     *
     * @param int         $userId  Target user ID
     * @param string      $title   Notification headline
     * @param string      $message Notification description text
     * @param string      $type    Notification type category ('booking', 'message', 'system')
     * @param string|null $link    Optional relative or absolute redirect destination
     * @return bool True if persisted and broadcast successfully
     */
    public function sendToUser(int $userId, string $title, string $message, string $type, ?string $link = null): bool
    {
        return $this->saveAndTrigger($userId, null, $title, $message, $type, $link);
    }

    /**
     * Send a notification to a specific company (Admin)
     *
     * @param int         $companyId Target tenant company ID
     * @param string      $title     Notification headline
     * @param string      $message   Notification description text
     * @param string      $type      Notification type category ('booking', 'order', 'review')
     * @param string|null $link      Optional relative or absolute redirect destination
     * @return bool True if persisted and broadcast successfully
     */
    public function sendToCompany(int $companyId, string $title, string $message, string $type, ?string $link = null): bool
    {
        return $this->saveAndTrigger(null, $companyId, $title, $message, $type, $link);
    }

    /**
     * Save the notification in the DB and trigger Pusher
     *
     * Persists row into notifications, triggers real-time WebSocket event via PusherLite
     * on dedicated channel, and invokes Beams push notification delivery.
     *
     * @param int|null    $userId    User ID or null
     * @param int|null    $companyId Company ID or null
     * @param string      $title     Headline
     * @param string      $message   Body text
     * @param string      $type      Type tag
     * @param string|null $link      Destination URI
     * @return bool True on success
     */
    private function saveAndTrigger(?int $userId, ?int $companyId, string $title, string $message, string $type, ?string $link): bool
    {
        try {
            $this->db->execute(
                "INSERT INTO notifications (user_id, company_id, title, message, type, link, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())",
                [$userId, $companyId, $title, $message, $type, $link]
            );
            $new_id = (int) $this->db->lastInsertId();

            // UPDATE 2 [CODE-NOTIFY-PUSH-001]: resolve the imported namespaced PusherLite class and emit one realtime event per stored notification.
            if (defined('PUSHER_APP_ID') && PUSHER_APP_ID && class_exists(PusherLite::class)) {
                $pusher = new PusherLite(PUSHER_APP_ID, PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_CLUSTER);

                $data = [
                    'id' => $new_id,
                    'title' => $title,
                    'message' => $message,
                    'type' => $type,
                    'link' => $link,
                    'created_at' => date('Y-m-d H:i:s')
                ];

                $channel = $companyId
                    ? 'notifications-company-' . hash("sha256", (string)$companyId . APP_SECRET)
                    : 'notifications-user-' . hash("sha256", (string)$userId . APP_SECRET);
                $pusher->trigger($channel, 'new_notification', $data);
            }

            // Trigger Web Push Notification
            $this->dispatchPushNotification($userId, $companyId, $title, $message, $link ?? '');

            return true;
        } catch (Exception $e) {
            error_log("Notification Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Publishes push notifications to Pusher Beams service targeting interest channels (user-*, company-*).
     *
     * @param int|null $userId    Target user ID
     * @param int|null $companyId Target company ID
     * @param string   $title     Push notification title
     * @param string   $message   Push notification body
     * @param string   $link      Destination deep link URL
     * @return void
     */
    public function dispatchPushNotification(?int $userId, ?int $companyId, string $title, string $message, string $link = ''): void
    {
        $instanceId = env('PUSHER_BEAMS_INSTANCE_ID');
        $secretKey = env('PUSHER_BEAMS_SECRET_KEY');

        if (!$instanceId || !$secretKey) {
            file_put_contents(dirname(__DIR__, 2) . '/storage/logs/push.log', date('[Y-m-d H:i:s] ') . "Pusher Beams Push aborted: Missing credentials in env!\n", FILE_APPEND);
            return;
        }

        $interests = ['hello']; // Temporarily keep 'hello' so older Android APKs still receive it
        if ($userId) {
            $interests[] = "user-$userId";
        }
        if ($companyId) {
            $interests[] = "company-$companyId";
        }

        $fullLink = $link ?: '/chat';
        if (strpos($fullLink, 'http') !== 0) {
            $protocol = defined('APP_PROTOCOL') ? APP_PROTOCOL : 'https://';
            $domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
            $fullLink = $protocol . $domain . $fullLink;
        }

        $payload = [
            'interests' => $interests,
            'web' => [
                'notification' => [
                    'title' => $title,
                    'body' => $message,
                    'deep_link' => $fullLink
                ]
            ],
            'fcm' => [
                'notification' => [
                    'title' => $title,
                    'body' => $message
                ],
                'data' => [
                    'link' => $fullLink
                ]
            ]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://{$instanceId}.pushnotifications.pusher.com/publish_api/v1/instances/{$instanceId}/publishes");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            "Authorization: Bearer $secretKey"
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $logFile = dirname(__DIR__, 2) . '/storage/logs/push.log';
        if (curl_errno($ch)) {
            file_put_contents($logFile, date('[Y-m-d H:i:s] ') . 'Pusher Beams Error: ' . curl_error($ch) . "\n", FILE_APPEND);
        } else {
            file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "Pusher Beams Response ($httpCode): $response\n", FILE_APPEND);
        }
    }
}
