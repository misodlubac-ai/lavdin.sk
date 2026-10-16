<?php

/**
 * Pusher Diagnostics Endpoint
 * Tests both server-side Pusher API connectivity and returns diagnostic info.
 * Access: /api/diagnostics/pusher (superadmin only)
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use Throwable;
use App\Core\PusherLite;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Controller providing real-time Pusher connectivity and DNS/HTTPS diagnostics for superadmins.
 *
 * Depends on: `App\Core\PusherLite`, `App\Core\Classes\BaseController`, Pusher constants from `Config`.
 * Called by: `Router` (`GET /api/diagnostics/pusher`).
 */
class ApiPusherDiagnosticsController extends \App\Core\Classes\BaseController
{
    /**
     * Runs server-side Pusher configuration, DNS, test trigger, and outbound HTTPS checks.
     *
     * @return void
     */
    public function index(): void
    {
        $this->requireMethod('GET');
        $this->requireAuth();

        if (($_SESSION['role'] ?? '') !== 'superadmin') {
            $this->jsonResponse(false, [], 'Access denied', 403);
            return;
        }

        $diagnostics = [];

        // 1. Check Pusher constants
        $diagnostics['constants'] = [
            'PUSHER_APP_ID' => defined('PUSHER_APP_ID') ? (PUSHER_APP_ID ? 'SET (' . strlen(PUSHER_APP_ID) . ' chars)' : 'EMPTY') : 'NOT DEFINED',
            'PUSHER_APP_KEY' => defined('PUSHER_APP_KEY') ? (PUSHER_APP_KEY ? 'SET (' . strlen(PUSHER_APP_KEY) . ' chars)' : 'EMPTY') : 'NOT DEFINED',
            'PUSHER_APP_SECRET' => defined('PUSHER_APP_SECRET') ? (PUSHER_APP_SECRET ? 'SET (' . strlen(PUSHER_APP_SECRET) . ' chars)' : 'EMPTY') : 'NOT DEFINED',
            'PUSHER_APP_CLUSTER' => defined('PUSHER_APP_CLUSTER') ? PUSHER_APP_CLUSTER : 'NOT DEFINED',
            'APP_SECRET' => defined('APP_SECRET') ? 'SET (' . strlen(APP_SECRET) . ' chars)' : 'NOT DEFINED',
        ];

        // UPDATE 2 [CODE-NOTIFY-PUSH-001]: resolve the imported namespaced PusherLite class in diagnostics as well.
        // 2. Check PusherLite class availability
        $diagnostics['pusher_lite_class'] = class_exists(PusherLite::class) ? 'AVAILABLE' : 'NOT FOUND';

        // 3. Check curl availability
        $diagnostics['curl_available'] = function_exists('curl_init') ? 'YES' : 'NO';
        $diagnostics['curl_version'] = function_exists('curl_version') ? curl_version()['version'] : 'N/A';

        // 4. Test DNS resolution for Pusher API
        $cluster = defined('PUSHER_APP_CLUSTER') ? PUSHER_APP_CLUSTER : 'eu';
        $pusherHost = "api-{$cluster}.pusher.com";
        $dns = @gethostbyname($pusherHost);
        $diagnostics['dns_resolution'] = [
            'host' => $pusherHost,
            'resolved_ip' => $dns !== $pusherHost ? $dns : 'FAILED',
        ];

        // 5. Test Pusher API connectivity (send a test event to a non-existent channel)
        if (defined('PUSHER_APP_ID') && PUSHER_APP_ID && class_exists(PusherLite::class)) {
            try {
                $pusher = new PusherLite(PUSHER_APP_ID, PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_CLUSTER);
                $testChannel = 'diagnostics-test-' . time();
                $result = $pusher->trigger($testChannel, 'test_event', [
                    'message' => 'Pusher diagnostics test',
                    'timestamp' => time(),
                ]);
                $diagnostics['api_test'] = [
                    'status' => 'SENT',
                    'channel' => $testChannel,
                    'response' => $result,
                ];
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $diagnostics['api_test'] = [
                    'status' => 'ERROR',
                    'error' => $e->getMessage(),
                ];
            }
        } else {
            $diagnostics['api_test'] = [
                'status' => 'SKIPPED',
                'reason' => 'Pusher constants not defined or PusherLite class not found',
            ];
        }

        // 6. Channel info for current user
        $username = $_SESSION['username'] ?? '';
        if ($username && defined('APP_SECRET')) {
            $diagnostics['current_user_channel'] = 'chat-' . hash("sha256", (string)$_SESSION["user_id"] . APP_SECRET);
        }

        // 7. Check outbound HTTPS connectivity
        $ch = curl_init("https://$pusherHost");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $diagnostics['outbound_https'] = [
            'target' => "https://$pusherHost",
            'http_code' => $httpCode,
            'error' => $curlError ?: null,
        ];

        $this->jsonResponse(true, $diagnostics);
    }
}
