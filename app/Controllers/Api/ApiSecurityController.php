<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Classes\Database;
use Throwable;

use function count;
use function defined;
use function in_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * API Controller for multi-device login challenge verification, session security alerts, and CSP violation reporting.
 *
 * Depends on:
 * - `App\Core\Auth`, `App\Core\SessionManager`, `App\Core\Classes\Database`, `App\Core\Classes\BaseController`
 * - Tables: `login_challenges`, `user_devices`, `user_sessions`, `users`
 */
class ApiSecurityController extends \App\Core\Classes\BaseController
{
    /**
     * Polls the status of a pending multi-device login challenge token and initializes the session once approved.
     *
     * Also triggers a secondary PGP signature challenge if the user is a `superadmin` with a configured PGP public key.
     *
     * @return void
     */
    public function deviceStatus(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $token = trim(request()->post('token') ?? '');

        if (empty($token) || empty($_SESSION['login_challenge_pending_user_id'])) {
            $this->jsonResponse(false, [], 'Chýbajú povinné údaje.', 400);
        }

        $db = Database::getInstance();
        $userId = (int) $_SESSION['login_challenge_pending_user_id'];
        $remember = $_SESSION['login_challenge_pending_remember'] ?? false;

        $challenge = $db->fetchRow("SELECT * FROM login_challenges WHERE token = ? AND user_id = ?", [$token, $userId]);

        if (!$challenge) {
            $this->jsonResponse(false, [], 'Neplatný alebo neexistujúci challenge.', 404);
        }

        if ($challenge['status'] === 'rejected') {
            unset($_SESSION['login_challenge_pending_user_id']);
            unset($_SESSION['login_challenge_pending_remember']);
            $this->jsonResponse(false, ['rejected' => true], 'Prihlásenie bolo zamietnuté z iného zariadenia.', 403);
        }

        if ($challenge['status'] === 'timeout' || strtotime($challenge['expires_at']) < time()) {
            $db->execute("UPDATE login_challenges SET status = 'timeout' WHERE id = ?", [$challenge['id']]);
            $this->jsonResponse(false, ['timeout' => true], 'Tento kód vypršal.', 403);
        }

        if ($challenge['status'] !== 'approved') {
            $this->jsonResponse(true, ['status' => 'pending']);
        }

        $db->execute("UPDATE login_challenges SET status = 'completed' WHERE id = ?", [$challenge['id']]);

        $device_token = $_COOKIE['device_token'] ?? bin2hex(random_bytes(64));
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $existing = $db->fetchRow("SELECT id FROM user_devices WHERE user_id = ? AND device_token = ?", [$userId, $device_token]);
        if (!$existing) {
            $db->execute(
                "INSERT INTO user_devices (user_id, device_token, ip_address) VALUES (?, ?, ?)",
                [$userId, $device_token, $ip_address]
            );
        }

        $cookie_domain = '.' . APP_DOMAIN;
        if (strpos(APP_DOMAIN, 'localhost') !== false || filter_var(APP_DOMAIN, FILTER_VALIDATE_IP)) {
            $cookie_domain = '';
        }
        setcookie('device_token', $device_token, time() + 86400 * 365, '/', $cookie_domain, isset($_SERVER['HTTPS']), true);

        $user = $db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]);
        if ($user) {
            $auth = $this->container->get(Auth::class);

            if ($user['role'] === 'superadmin' && !empty($user['pgp_public_key'])) {
                $pgp_challenge = "Lavdin PGP Auth Challenge: " . bin2hex(random_bytes(32)) . "\nDate: " . date('Y-m-d H:i:s');
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['pgp_challenge'] = $pgp_challenge;
                $_SESSION['pgp_pending_user_id'] = $user['id'];
                $_SESSION['pgp_pending_remember'] = $remember;

                $this->jsonResponse(true, [
                    'status' => 'approved',
                    'pgp_required' => true,
                    'challenge' => $pgp_challenge
                ]);
            } else {
                $auth->loginSessionInit($user, (bool) $remember);

                unset($_SESSION['login_challenge_pending_user_id']);
                unset($_SESSION['login_challenge_pending_remember']);

                $this->jsonResponse(true, [
                    'status' => 'approved',
                    'redirect' => $auth->getDefaultRedirect($user['role'])
                ]);
            }
        } else {
            $this->jsonResponse(false, [], 'Účet nebol nájdený.', 404);
        }
    }

    /**
     * Approves or rejects a pending login challenge from an already-authenticated trusted session.
     *
     * @return void
     */
    public function deviceApprove(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        $this->requireCsrf();

        file_put_contents(dirname(__DIR__, 3) . '/storage/logs/device_approve.log', date('Y-m-d H:i:s') . ' - POST_RAW: ' . json_encode(request()->getPostArray()) . "\n", FILE_APPEND);

        $challenge_id = (int) (request()->post('challenge_id') ?? 0);
        $action = request()->post('action') ?? '';
        if ($action === 'deny') {
            $action = 'reject';
        }

        if (!$challenge_id || !in_array($action, ['approve', 'reject'])) {
            $this->jsonResponse(false, [], 'Chýbajúce alebo neplatné parametre.', 400);
        }

        $db = Database::getInstance();
        $userId = (int) $_SESSION['user_id'];

        $challenge = $db->fetchRow("SELECT * FROM login_challenges WHERE id = ? AND user_id = ? AND status = 'pending'", [$challenge_id, $userId]);

        if (!$challenge) {
            $this->jsonResponse(false, [], 'Požiadavka už nie je aktívna.', 404);
        }

        $new_status = ($action === 'approve') ? 'approved' : 'rejected';

        $db->execute("UPDATE login_challenges SET status = ? WHERE id = ?", [$new_status, $challenge_id]);

        $db->execute("UPDATE login_challenges SET status = 'timeout' WHERE user_id = ? AND status = 'pending' AND id != ?", [$userId, $challenge_id]);

        $this->jsonResponse(true, []);
    }

    /**
     * Fetches the latest active pending login challenge for the authenticated user.
     *
     * @return void
     */
    public function pendingChallenges(): void
    {
        $this->requireMethod('GET');
        $this->requireAuth();

        session_write_close();

        $db = Database::getInstance();
        $userId = (int) $_SESSION['user_id'];

        $current_time = date('Y-m-d H:i:s');
        $challenge = null;
        try {
            $challenge = $db->fetchRow(
                "SELECT id, ip_address, user_agent, created_at, expires_at FROM login_challenges WHERE user_id = ? AND status = 'pending' AND expires_at > ? ORDER BY created_at DESC LIMIT 1",
                [$userId, $current_time]
            );
        } catch (\Throwable $e) {
            if (stripos($e->getMessage(), 'user_agent') !== false || str_contains($e->getMessage(), '1054') || $e->getCode() === '42S22' || (string) $e->getCode() === '1054') {
                try {
                    $challenge = $db->fetchRow(
                        "SELECT id, ip_address, created_at, expires_at FROM login_challenges WHERE user_id = ? AND status = 'pending' AND expires_at > ? ORDER BY created_at DESC LIMIT 1",
                        [$userId, $current_time]
                    );
                    if ($challenge) {
                        $challenge['user_agent'] = null;
                    }
                } catch (\Throwable $e2) {
                    $challenge = null;
                }
            } else {
                $challenge = null;
            }
        }

        if ($challenge) {
            $browserOs = 'Neznáme zariadenie';
            if (!empty($challenge['user_agent'])) {
                $uaInfo = \App\Core\SessionManager::parseUserAgent($challenge['user_agent']);
                $browser = $uaInfo['browser'] ?? '';
                $os = $uaInfo['os'] ?? '';
                $browserOs = trim("$browser na $os") ?: 'Neznáme zariadenie';
            }

            $challengeData = [
                'id' => (int) $challenge['id'],
                'challenge_id' => (int) $challenge['id'],
                'ip_address' => $challenge['ip_address'] ?? '0.0.0.0',
                'browser_os' => $browserOs,
                'created_at' => $challenge['created_at']
            ];

            $this->jsonResponse(true, [
                'has_challenge' => true,
                'challenge_id' => (int) $challenge['id'],
                'ip_address' => $challenge['ip_address'] ?? '0.0.0.0',
                'browser_os' => $browserOs,
                'created_at' => $challenge['created_at'],
                'challenges' => [$challengeData]
            ]);
        } else {
            $this->jsonResponse(true, [
                'has_challenge' => false,
                'challenges' => []
            ]);
        }
    }

    /**
     * Returns unnotified concurrent login sessions (`user_sessions`) as security alerts.
     *
     * @return void
     */
    public function alerts(): void
    {
        $this->requireMethod('GET');
        $this->requireAuth();

        $currentSid = session_id();
        session_write_close();

        $db = Database::getInstance();
        $userId = (int) $_SESSION['user_id'];



        try {
            $newSessions = $db->fetchAll(
                "SELECT id, ip_address, device_type, browser, os, created_at 
                 FROM user_sessions 
                 WHERE user_id = ? AND session_id != ? AND is_notified = 0 
                 ORDER BY created_at DESC",
                [$userId, $currentSid]
            );
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $newSessions = [];
        }

        $alerts = [];
        foreach ($newSessions as $session) {
            $alerts[] = [
                'id' => $session['id'],
                'type' => 'new_session',
                'title' => 'Nové prihlásenie',
                'message' => "Bolo zaznamenané nové prihlásenie z " . htmlspecialchars(($session['browser'] ?? 'Neznáme') . ' na ' . ($session['os'] ?? 'Neznáme')),
                'ip_address' => $session['ip_address'],
                'device_type' => $session['device_type'],
                'date' => date('d.m.Y H:i', strtotime($session['created_at'] ?? 'now'))
            ];
        }

        $this->jsonResponse(true, [
            'has_alerts' => count($alerts) > 0,
            'alerts' => $alerts
        ]);
    }

    /**
     * Marks one or all new-session security alerts as notified (`is_notified = 1`).
     *
     * @return void
     */
    public function dismissAlerts(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $this->requireAuth();

        $db = Database::getInstance();
        $userId = (int)$_SESSION['user_id'];

        $alertId = request()->hasPost('alert_id') ? (int)request()->post('alert_id') : null;

        try {
            if ($alertId) {
                $db->execute(
                    "UPDATE user_sessions SET is_notified = 1 WHERE id = ? AND user_id = ?",
                    [$alertId, $userId]
                );
            } else {
                $db->execute(
                    "UPDATE user_sessions SET is_notified = 1 WHERE user_id = ? AND is_notified = 0",
                    [$userId]
                );
            }
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("[Silent Catch in " . __FILE__ . ":" . __LINE__ . "] " . $e->getMessage());
        }

        $this->jsonResponse(true, []);
    }

    /**
     * Receives browser Content-Security-Policy (CSP) violation reports and logs them to the security log.
     *
     * @return void
     */
    public function cspReport(): void
    {
        $this->requireMethod('POST');

        $body = ($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"));
        if (!empty($body)) {
            dashboard_log("CSP Violation from [" . ($_SERVER['REMOTE_ADDR'] ?? '?') . "]: " . $body, "security");
        }

        http_response_code(204);
        exit;
    }
}
