<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Mail;
use App\Core\PusherLite;
use App\Models\Support;
use Throwable;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Live Support Chat API Controller handling visitor messages, admin thread management, and real-time Pusher notifications.
 *
 * Depends on:
 * - `App\Models\Support`, `App\Core\PusherLite`, `App\Core\Mail`, `App\Core\PermissionGuard`
 * - Tables: `support_conversations`, `support_messages`
 */
class ApiSupportController extends \App\Core\Classes\BaseController
{
    /**
     * Polls or fetches support chat messages, unread counts, conversation lists, or thread details based on `mode`.
     *
     * Modes: `visitor`, `stats` / `summary`, `list`, `thread`.
     *
     * @return void
     */
    public function fetch(): void
    {
        $this->requireMethod('GET');

        $mode = trim(request()->get('mode') ?? 'visitor');

        if ($mode === 'visitor') {
            $session_id = trim(request()->get('session_id') ?? '');
            $since_ts = (int) (request()->get('since_ts') ?? 0);

            $data = Support::fetchForVisitor($session_id, $since_ts);

            $this->jsonResponse(true, [
                'messages' => $data['messages'],
                'max_ts' => $data['max_ts'],
                'unread_count' => $data['unread_count'],
            ]);
        }

        $userId = $this->requireAuth();
        $guard = new \App\Core\PermissionGuard();
        $hasSupport = $guard->hasPermission($userId, 'manage_support');

        if ($mode === 'stats' || $mode === 'summary') {
            if (!$hasSupport) {
                $this->jsonResponse(true, ['unread_count' => 0]);
            }

            $user_role = $_SESSION['role'] ?? '';
            $company_id = ($user_role === 'company_admin' && !empty($_SESSION['company_id'])) ? (int) $_SESSION['company_id'] : null;
            session_write_close();

            $unread = Support::getUnreadAdminCount($company_id);
            $this->jsonResponse(true, ['unread_count' => $unread]);
        }

        if (!$hasSupport) {
            $this->jsonResponse(false, [], "Nemáte oprávnenie pre túto akciu (manage_support).", 403);
        }

        $user_role = $_SESSION['role'] ?? '';
        $company_id = ($user_role === 'company_admin' && !empty($_SESSION['company_id'])) ? (int) $_SESSION['company_id'] : null;
        session_write_close();

        if ($mode === 'list') {
            $status_filter = trim(request()->get('status') ?? 'open');
            $search = trim(request()->get('search') ?? '');

            $conversations = Support::listConversations($status_filter, $search, $company_id);
            $this->jsonResponse(true, ['conversations' => $conversations]);
        }

        if ($mode === 'thread') {
            $session_id = trim(request()->get('session_id') ?? '');
            $since_ts = (int) (request()->get('since_ts') ?? 0);

            if ($session_id === '') {
                $this->jsonResponse(false, [], 'Missing session_id', 400);
            }

            $data = Support::fetchThread($session_id, $since_ts);

            $this->jsonResponse(true, [
                'messages' => $data['messages'],
                'max_ts' => $data['max_ts'],
                'visitor_info' => $data['visitor_info'],
                'session_id' => $session_id,
            ]);
        }

        $this->jsonResponse(false, [], 'Invalid mode', 400);
    }

    /**
     * Sends an admin reply to a support thread (or closes/reopens the conversation) and broadcasts via Pusher.
     *
     * @return void
     */
    public function reply(): void
    {
        $this->requireMethod('POST');
        $this->requirePermission('manage_support');
        $this->requireCsrf();

        $user_role = $_SESSION['role'] ?? '';

        $session_id = trim(request()->post('session_id') ?? '');
        $message = trim(request()->post('message') ?? '');
        $action = trim(request()->post('action') ?? 'reply');

        if ($action === 'close' && $session_id !== '') {
            Support::changeStatus($session_id, 'closed');
            $this->jsonResponse(true, ['action' => 'closed']);
        }

        if ($action === 'reopen' && $session_id !== '') {
            Support::changeStatus($session_id, 'open');
            $this->jsonResponse(true, ['action' => 'reopened']);
        }

        if ($session_id === '') {
            $this->jsonResponse(false, [], 'Missing session_id', 400);
        }

        if ($message === '') {
            $this->jsonResponse(false, [], 'Správa je prázdna.', 400);
        }

        if (mb_strlen($message) > 5000) {
            $this->jsonResponse(false, [], 'Správa je príliš dlhá (max 5000 znakov).', 400);
        }

        $admin_id = (int) $_SESSION['user_id'];

        try {
            $new_id = Support::reply($session_id, $admin_id, $message);
            if ($new_id === false) {
                $this->jsonResponse(false, [], 'Konverzácia neexistuje.', 404);
            }

            if (defined('PUSHER_APP_ID') && PUSHER_APP_ID && PUSHER_APP_ID !== 'amnesia') {
                try {
                    $pusher = new PusherLite(PUSHER_APP_ID, PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_CLUSTER);

                    $pusher->trigger('support-' . $session_id, 'admin_reply', [
                        'id' => $new_id,
                        'message' => $message,
                        'sender_type' => 'admin',
                        'date' => date('H:i'),
                        'timestamp' => time(),
                    ]);

                    $pusher->trigger('support-admin', 'admin_reply_sent', [
                        'session_id' => $session_id,
                        'message' => mb_substr($message, 0, 100),
                    ]);
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (Throwable $e) {
                    error_log("[Support Chat] Pusher reply error: " . $e->getMessage());
                }
            }

            $now_ts = time();
            $this->jsonResponse(true, [
                'message' => [
                    'id' => $new_id,
                    'message' => $message,
                    'sender_type' => 'admin',
                    'date' => date('H:i', $now_ts),
                    'timestamp' => $now_ts,
                    'is_read' => false,
                ]
            ]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("[Support Chat] Reply error: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Nepodarilo sa odoslať odpoveď.', 500);
        }
    }

    /**
     * Handles incoming support chat messages from public visitors with honeypot and IP rate-limit checks.
     *
     * @return void
     */
    public function send(): void
    {
        $this->requireMethod('POST');

        $honeypot = trim(request()->post('website_url') ?? '');
        if ($honeypot !== '') {
            $this->jsonResponse(true, ['message_id' => 0]);
        }

        $visitor_ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $visitor_ip = explode(',', $visitor_ip)[0];

        if (Support::isRateLimited($visitor_ip)) {
            $this->jsonResponse(false, [], 'Príliš veľa správ. Počkajte chvíľu.', 429);
        }

        $message = trim(request()->post('message') ?? '');
        $visitor_name = trim(request()->post('visitor_name') ?? '');
        $visitor_email = trim(request()->post('visitor_email') ?? '');
        $page_url = trim(request()->post('page_url') ?? '');
        $session_id = trim(request()->post('session_id') ?? '');
        $company_id = !empty(request()->post('company_id')) ? (int) request()->post('company_id') : null;

        if ($message === '') {
            $this->jsonResponse(false, [], 'Správa je prázdna.', 400);
        }

        if (mb_strlen($message) > 2000) {
            $this->jsonResponse(false, [], 'Správa je príliš dlhá (max 2000 znakov).', 400);
        }

        if ($visitor_name !== '' && mb_strlen($visitor_name) > 100) {
            $visitor_name = mb_substr($visitor_name, 0, 100);
        }

        if ($visitor_email !== '' && !filter_var($visitor_email, FILTER_VALIDATE_EMAIL)) {
            $visitor_email = '';
        }

        if (mb_strlen($page_url) > 500) {
            $page_url = mb_substr($page_url, 0, 500);
        }

        if ($session_id === '' || strlen($session_id) > 64) {
            $session_id = bin2hex(random_bytes(16));
        }

        try {
            $result = Support::sendVisitorMessage($session_id, $visitor_ip, $message, $visitor_name ?: null, $visitor_email ?: null, $page_url ?: null, $company_id);
            $new_id = $result['id'];
            $is_first = $result['is_first'];

            if (defined('PUSHER_APP_ID') && PUSHER_APP_ID && PUSHER_APP_ID !== 'amnesia') {
                try {
                    $pusher = new PusherLite(PUSHER_APP_ID, PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_CLUSTER);
                    $pusher->trigger('support-admin', 'new_support_message', [
                        'id' => $new_id,
                        'session_id' => $session_id,
                        'visitor_name' => $visitor_name ?: 'Návštevník',
                        'message' => mb_substr($message, 0, 100),
                        'page_url' => $page_url,
                        'company_id' => $company_id,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (Throwable $e) {
                    error_log("[Support Chat] Pusher error: " . $e->getMessage());
                }
            }

            if ($is_first) {
                try {
                    $admin_email = get_option('contact_email', 'info@' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk'));
                    $subject = 'Nová správa od návštevníka — ' . ($visitor_name ?: 'Anonymný');
                    $body = "<div style='font-family:Inter,sans-serif;max-width:600px;margin:0 auto;'>"
                        . "<h2 style='color:#1e293b;'>Nová správa z podpory</h2>"
                        . "<p><strong>Meno:</strong> " . htmlspecialchars($visitor_name ?: 'Neuvedené') . "</p>"
                        . "<p><strong>Email:</strong> " . htmlspecialchars($visitor_email ?: 'Neuvedený') . "</p>"
                        . "<p><strong>Stránka:</strong> " . htmlspecialchars($page_url ?: 'Neznáma') . "</p>"
                        . "<hr style='border:none;border-top:1px solid #e2e8f0;margin:16px 0;'>"
                        . "<p style='background:#f1f5f9;padding:16px;border-radius:8px;color:#334155;'>" . nl2br(htmlspecialchars($message)) . "</p>"
                        . "<p style='margin-top:20px;'><a href='https://" . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk') . "/admin/support_inbox.php' "
                        . "style='display:inline-block;background:#2563eb;color:white;padding:10px 24px;border-radius:6px;text-decoration:none;font-weight:600;'>"
                        . "Otvoriť podporu</a></p>"
                        . "</div>";

                    // UPDATE 2 [CODE-SUPPORT-MAIL-001]: check the imported namespaced Mail class, not a non-existent global Mail class.
                    if (class_exists(Mail::class)) {
                        Mail::send($admin_email, $subject, $body, true);
                    }
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (Throwable $e) {
                    error_log("[Support Chat] Email notification error: " . $e->getMessage());
                }
            }

            $this->jsonResponse(true, [
                'message_id' => $new_id,
                'session_id' => $session_id,
                'created_at' => date('H:i'),
            ]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("[Support Chat] Insert error: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Nepodarilo sa odoslať správu.', 500);
        }
    }
}
