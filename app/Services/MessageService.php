<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Direct & Support Messaging Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Api\ChatApiController (REST API endpoints for sending, polling, and reading direct messages)
 *   - App\Controllers\Support\SupportController (live visitor chat widget backend)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB wrapper for message tables and contact associations
 *   - App\Core\PusherLite: WebSocket trigger client for real-time bidirectional delivery
 *   - App\Services\NotificationService: Dispatches web push notifications to recipients via Pusher Beams
 *   - App\Models\Chat, Support, User, Media: Domain models for message persistence and avatar resolution
 * - Database Tables:
 *   - users_chat: Direct chat messages between registered platform accounts
 *   - support_messages: Live support conversation threads between guests and superadmins
 *   - user_contacts: Contact relationship verification before permitting direct messaging
 *   - users: Recipient identification and active presence detection
 */

namespace App\Services;

use App\Core\Classes\Database;
use App\Core\PusherLite;
use App\Models\Chat;
use App\Models\Media;
use App\Models\Support;
use App\Models\User;
use Exception;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing user-to-user direct messages and real-time live support chat.
 *
 * Enforces role-based communication boundaries (e.g. clients cannot message other clients unless verified contacts),
 * handles live visitor support messaging, coordinates Pusher WebSocket broadcasting, and triggers push notifications.
 */
class MessageService
{
    /**
     * MessageService constructor.
     *
     * @param Database $db Injected database service
     */
    public function __construct(private Database $db)
    {
    }

    /**
     * Validates and routes an outgoing chat message to either support or direct messaging handlers.
     *
     * @param int    $senderId         Acting sender user ID
     * @param string $senderUsername   Acting sender username
     * @param string $senderRole       Acting sender role ('superadmin', 'company_admin', 'employee', 'user')
     * @param string $receiverUsername Target recipient username (or 'support_<sessionId>')
     * @param string $content          Message text payload (max 5000 chars)
     * @return array<string, mixed> Formatted message payload array
     * @throws Exception If content is empty/too long, recipient missing, or self-messaging attempted
     */
    public function handleSendMessage(int $senderId, string $senderUsername, string $senderRole, string $receiverUsername, string $content): array
    {
        if ($content === '') {
            throw new Exception('Prázdna správa', 400);
        }
        if (mb_strlen($content) > 5000) {
            throw new Exception('Správa je príliš dlhá (max 5000 znakov).', 400);
        }
        if ($receiverUsername === '') {
            throw new Exception('Chýba príjemca', 400);
        }
        if ($receiverUsername === $senderUsername) {
            throw new Exception('Nemôžete posielať správy sami sebe.', 400);
        }

        // Support chat logic
        if (strpos($receiverUsername, 'support_') === 0) {
            return $this->handleSupportMessage($senderId, $senderUsername, $senderRole, $receiverUsername, $content);
        }

        // Normal chat logic
        return $this->handleUserMessage($senderId, $senderUsername, $senderRole, $receiverUsername, $content);
    }

    /**
     * Handles superadmin response to an active support session thread.
     *
     * @param int    $senderId         Superadmin user ID
     * @param string $senderUsername   Superadmin username
     * @param string $senderRole       Role verifying superadmin authorization
     * @param string $receiverUsername Target support recipient identifier ('support_<sessionId>')
     * @param string $content          Message text payload
     * @return array<string, mixed>
     * @throws Exception If unauthorized, conversation not found, or DB error
     */
    private function handleSupportMessage(int $senderId, string $senderUsername, string $senderRole, string $receiverUsername, string $content): array
    {
        if ($senderRole !== 'superadmin') {
            throw new Exception('Access denied', 403);
        }

        $sessionId = substr($receiverUsername, 8);
        $v_row = $this->db->fetchRow("SELECT visitor_name, visitor_email, visitor_ip, page_url, company_id FROM support_messages WHERE session_id = ? AND sender_type = 'visitor' ORDER BY created_at DESC LIMIT 1", [$sessionId]);

        if (!$v_row) {
            throw new Exception('Konverzácia neexistuje', 404);
        }

        try {
            $this->db->execute(
                "INSERT INTO support_messages (session_id, visitor_name, visitor_email, visitor_ip, page_url, company_id, message, sender_type, admin_user_id, is_read, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'admin', ?, 0, 'open')",
                [$sessionId, $v_row['visitor_name'], $v_row['visitor_email'], $v_row['visitor_ip'], $v_row['page_url'], $v_row['company_id'], $content, $senderId]
            );
            $new_id = (int) $this->db->lastInsertId();
        } catch (Exception $e) {
            throw new Exception('Chyba databázy', 500);
        }

        $this->db->execute("UPDATE support_messages SET is_read = 1 WHERE session_id = ? AND sender_type = 'visitor' AND is_read = 0", [$sessionId]);

        $now_ts = time();
        $message_data = [
            'id' => $new_id,
            'sender' => $senderUsername,
            'receiver' => $receiverUsername,
            'content' => $content,
            'date' => date('H:i', $now_ts),
            'timestamp' => $now_ts,
            'is_sent' => false,
            'status' => 'unread',
        ];

        if (defined('PUSHER_APP_ID') && PUSHER_APP_ID && class_exists(PusherLite::class)) {
            try {
                $pusher = new PusherLite(PUSHER_APP_ID, PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_CLUSTER);
                $pusher->trigger("support-$sessionId", 'admin_reply', [
                    'id' => $new_id,
                    'message' => $content,
                    'sender_type' => 'admin',
                    'date' => date('H:i', $now_ts),
                    'timestamp' => $now_ts,
                ]);
                $pusher->trigger('support-admin', 'admin_reply_sent', [
                    'session_id' => $sessionId,
                    'message' => mb_substr($content, 0, 100),
                ]);

                $message_data['is_sent'] = true;
                $pusher->trigger('chat-' . hash('sha256', (string)$senderId . APP_SECRET), 'new_message', $message_data);
            } catch (\Throwable $e) {
                error_log("[Silent Catch in MessageService] " . $e->getMessage());
            }
        }

        $message_data['is_sent'] = true;
        return $message_data;
    }

    /**
     * Handles peer-to-peer user messaging, enforcing contact permissions and broadcasting notifications.
     *
     * @param int    $senderId         Sender user ID
     * @param string $senderUsername   Sender username
     * @param string $senderRole       Sender role
     * @param string $receiverUsername Target recipient username
     * @param string $content          Message text payload
     * @return array<string, mixed>
     * @throws Exception If recipient does not exist or user permission policy is violated
     */
    private function handleUserMessage(int $senderId, string $senderUsername, string $senderRole, string $receiverUsername, string $content): array
    {
        $r_row = $this->db->fetchRow("SELECT role, company_id FROM users WHERE username = ?", [$receiverUsername]);

        if (!$r_row) {
            throw new Exception('Príjemca neexistuje', 404);
        }

        $receiverRole = $r_row['role'] ?? 'user';
        $receiverCompanyId = $r_row['company_id'] ?? null;

        if ($senderRole === 'user') {
            if ($receiverRole === 'user') {
                throw new Exception('Nemôžete posielať správy iným klientom.', 403);
            }

            if ($receiverCompanyId) {
                $is_contact = (bool) $this->db->fetchRow("SELECT 1 FROM user_contacts WHERE user_id = ? AND company_id = ?", [$senderId, $receiverCompanyId]);

                if (!$is_contact) {
                    $has_incoming = (bool) $this->db->fetchRow("SELECT 1 FROM users_chat WHERE sender_username = ? AND reciever_username = ? LIMIT 1", [$receiverUsername, $senderUsername]);

                    if (!$has_incoming) {
                        throw new Exception('Musíte si pridať firmu do kontaktov, aby ste im mohli poslať správu.', 403);
                    }
                }
            }
        }

        if (!class_exists(Chat::class)) {
            throw new Exception('Interná chyba chatu', 500);
        }

        $new_id = Chat::sendMessage($senderUsername, $receiverUsername, $content);

        if ($new_id === false) {
            if (function_exists('log_action')) {
                log_action("Message send failed (DB error)", $senderId, ["receiver" => $receiverUsername]);
            }
            throw new Exception('Chyba databázy pri ukladaní správy', 500);
        }

        if (function_exists('log_action')) {
            log_action("Message sent", $senderId, ["to" => $receiverUsername, "msg_id" => $new_id]);
        }

        $now_ts = time();
        $message_data = [
            'id' => $new_id,
            'sender' => $senderUsername,
            'receiver' => $receiverUsername,
            'content' => $content,
            'date' => date('H:i', $now_ts),
            'timestamp' => $now_ts,
            'is_sent' => false,
            'status' => 'unread',
        ];

        try {
            $receiverIdRow = $this->db->fetchRow("SELECT id FROM users WHERE username = ?", [$receiverUsername]);
            $receiverId = $receiverIdRow ? (int)$receiverIdRow['id'] : 0;

            if (defined('PUSHER_APP_ID') && PUSHER_APP_ID && class_exists(PusherLite::class)) {
                $pusher = new PusherLite(PUSHER_APP_ID, PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_CLUSTER);

                if ($receiverId) {
                    $pusher->trigger('chat-' . hash('sha256', (string)$receiverId . APP_SECRET), 'new_message', $message_data);
                }

                $message_data['is_sent'] = true;
                $pusher->trigger('chat-' . hash('sha256', (string)$senderId . APP_SECRET), 'new_message', $message_data);
            }
        } catch (\Throwable $e) {
            error_log("[MessageService] Pusher trigger failed for chat message from '$senderUsername' to '$receiverUsername': " . $e->getMessage());
        }

        try {
            if (!empty($receiverId)) {
                file_put_contents(dirname(__DIR__, 2) . '/storage/logs/push.log', date('[Y-m-d H:i:s] ') . "[MessageService] Found user ID {$receiverId} for {$receiverUsername}\n", FILE_APPEND);
                require_once __DIR__ . '/NotificationService.php';
                $ns = new \App\Services\NotificationService($this->db);
                $pushContent = trim(preg_replace('/\[FILE:[^:]+:([^\]]+)\]/', '📎 $1', $content));
                if ($pushContent === '') {
                    $pushContent = '📎 Príloha';
                }
                $ns->dispatchPushNotification($receiverId, null, "Nová správa od {$senderUsername}", $pushContent, "/chat");
            } else {
                file_put_contents(dirname(__DIR__, 2) . '/storage/logs/push.log', date('[Y-m-d H:i:s] ') . "[MessageService] User ID not found for {$receiverUsername}!\n", FILE_APPEND);
            }
        } catch (\Throwable $e) {
            file_put_contents(dirname(__DIR__, 2) . '/storage/logs/push.log', date('[Y-m-d H:i:s] ') . "[MessageService] Beams Push failed: " . $e->getMessage() . "\n", FILE_APPEND);
        }

        $message_data['is_sent'] = true;
        return $message_data;
    }

    /**
     * Fetches message history with a peer or support thread since a given timestamp.
     *
     * @param int    $myId        Acting user ID
     * @param string $currentUser Acting username
     * @param string $otherUser   Peer username or 'support_<sessionId>'
     * @param int    $sinceTs     Unix timestamp cutoff for delta updates
     * @param bool   $markRead    Whether to mark incoming messages as read
     * @param mixed  $container   Global service container for dependency resolution
     * @return array<string, mixed> Thread state, message list, avatars, online status, Pusher credentials
     * @throws Exception If recipient is unspecified or chat module missing
     */
    public function handleFetch(int $myId, string $currentUser, string $otherUser, int $sinceTs, bool $markRead, mixed $container): array
    {
        if (!$otherUser) {
            throw new Exception('No recipient specified', 400);
        }

        if (strpos($otherUser, 'support_') === 0) {
            $sessionId = substr($otherUser, 8);
            if (!class_exists(Support::class)) {
                throw new Exception('Podpora nie je dostupná', 500);
            }
            $thread = Support::fetchThread($sessionId, $sinceTs);
            $messages = [];
            foreach ($thread['messages'] as $m) {
                $messages[] = [
                    'id' => $m['id'],
                    'sender' => ($m['sender_type'] === 'admin') ? $currentUser : $otherUser,
                    'content' => $m['message'],
                    'date' => $m['date'],
                    'timestamp' => $m['timestamp'],
                    'is_sent' => ($m['sender_type'] === 'admin'),
                    'status' => $m['is_read'] ? 'read' : 'unread',
                ];
            }
            $max_ts = $thread['max_ts'];

            $target_avatar = class_exists(Media::class) ? Media::getUrl('', '/assets/images/avatars/prof1.png') : '/assets/images/avatars/prof1.png';
            $current_avatar = $container->get(User::class)->getAvatarPath($myId) ?: '/assets/images/avatars/prof1.png';
            $current_avatar = class_exists(Media::class) ? Media::getUrl($current_avatar) : $current_avatar;

            return [
                'messages' => $messages,
                'max_ts' => $max_ts,
                'current_user' => $currentUser,
                'current_avatar' => $current_avatar,
                'target_avatar' => $target_avatar,
                'target_user_id' => 0,
                'target_online' => true,
                'target_status' => 'Live Chat',
                'target_role' => 'visitor',
                'target_company_id' => 0,
                'target_is_contact' => false,
                'pusher_app_key' => defined('PUSHER_APP_KEY') ? PUSHER_APP_KEY : '',
                'pusher_cluster' => defined('PUSHER_APP_CLUSTER') ? PUSHER_APP_CLUSTER : '',
                'pusher_channel' => 'chat-' . hash('sha256', (string)$myId . (defined('APP_SECRET') ? APP_SECRET : '')),
            ];
        }

        if (!class_exists(Chat::class)) {
            throw new Exception('Interná chyba chatu', 500);
        }

        if ($markRead) {
            Chat::markAsRead($otherUser, $currentUser);
        }

        $chatData = Chat::listMessages($currentUser, $otherUser, $sinceTs);
        $messages = $chatData['messages'];
        $max_ts = $chatData['max_ts'];

        $target_avatar = class_exists(Media::class) ? Media::getUrl('', '/assets/images/avatars/prof1.png') : '/assets/images/avatars/prof1.png';
        $target_online = false;
        $target_status = 'Offline';
        $target_role = '';
        $target_company_id = 0;
        $target_is_contact = false;
        $target_user_id = 0;

        $t_row = $this->db->fetchRow("SELECT u.id, u.user_profile, u.last_active, u.role, u.company_id,
                         (SELECT 1 FROM user_contacts uc WHERE uc.user_id = ? AND uc.company_id = u.company_id LIMIT 1) as is_contact
                         FROM users u WHERE u.username = ?", [$myId, $otherUser]);

        if ($t_row) {
            $target_avatar = class_exists(Media::class) ? Media::getUrl($t_row['user_profile'] ?? '', '/assets/images/avatars/prof1.png') : ($t_row['user_profile'] ?? '/assets/images/avatars/prof1.png');
            $target_role = $t_row['role'] ?? '';
            $target_company_id = (int) ($t_row['company_id'] ?? 0);
            $target_is_contact = (bool) ($t_row['is_contact'] ?? false);
            $target_user_id = (int) ($t_row['id'] ?? 0);
            if (function_exists('is_user_online') && is_user_online($target_user_id, $t_row['last_active'])) {
                $target_online = true;
                $target_status = 'Active now';
            }
        }

        $current_avatar = $container->get(User::class)->getAvatarPath($myId) ?: '/assets/images/avatars/prof1.png';
        $current_avatar = class_exists(Media::class) ? Media::getUrl($current_avatar) : $current_avatar;

        return [
            'messages' => $messages,
            'max_ts' => $max_ts,
            'current_user' => $currentUser,
            'current_avatar' => $current_avatar,
            'target_avatar' => $target_avatar,
            'target_user_id' => $target_user_id,
            'target_online' => $target_online,
            'target_status' => $target_status,
            'target_role' => $target_role,
            'target_company_id' => $target_company_id,
            'target_is_contact' => $target_is_contact,
            'pusher_app_key' => defined('PUSHER_APP_KEY') ? PUSHER_APP_KEY : '',
            'pusher_cluster' => defined('PUSHER_APP_CLUSTER') ? PUSHER_APP_CLUSTER : '',
            'pusher_channel' => 'chat-' . hash('sha256', (string)$myId . (defined('APP_SECRET') ? APP_SECRET : '')),
        ];
    }

    /**
     * Computes unread direct message count for navigation counters.
     *
     * @param string $currentUser Acting username
     * @return array{unread_count: int}
     */
    public function handleSummary(string $currentUser): array
    {
        if (!class_exists(Chat::class)) {
            throw new Exception('Interná chyba chatu', 500);
        }
        $total_unread = Chat::getUnreadCount($currentUser);
        return ['unread_count' => $total_unread];
    }
}
