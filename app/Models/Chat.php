<?php

declare(strict_types=1);

/**
 * File: app/Models/Chat.php
 * Role: Domain Model - Direct User Messaging and Real-Time Chat
 *
 * Description:
 * Manages peer-to-peer and customer-to-merchant chat communications.
 * Provides unread message counters, read receipt updates, message dispatch persistence,
 * and chronological conversation retrieval with delta-polling support.
 *
 * Upstream Callers:
 *   - App\Controllers\Api\ApiChatController (AJAX message delivery and delta polling)
 *   - App\Controllers\User\UserChatController (user inbox interface)
 *   - App\Controllers\Admin\AdminChatController (merchant customer communications)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `users_chat` (message payloads, sender/receiver usernames, timestamps, read status)
 *   - `users` (sender identity joins)
 */

namespace App\Models;

use App\Core\Classes\Database;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class Chat
 *
 * Static domain entity managing chat message storage, unread notifications,
 * status transitions, and conversation thread history.
 */
class Chat
{
    /**
     * Get the count of unread incoming messages for a specific user.
     *
     * Queries `users_chat` joined with `users` to confirm the sender exists,
     * counting only unread records where the recipient matches the target username.
     *
     * @param string $username Recipient's username
     * @return int Number of unread incoming messages
     */
    public static function getUnreadCount(string $username): int
    {
        // Query database for unread records addressed to the specified username
        return (int) Database::getInstance()->fetchValue(
            "SELECT COUNT(uc.id) FROM users_chat uc 
             INNER JOIN users u ON u.username = uc.sender_username 
             WHERE uc.reciever_username = ? AND uc.msg_status = 'unread'",
            [$username]
        );
    }

    /**
     * Mark all unread messages from a specific sender to a receiver as read.
     *
     * Updates the message status flag to 'read' for the conversation between the two parties.
     *
     * @param string $sender Username who sent the messages
     * @param string $receiver Username who received and opened the messages
     * @return bool True on successful query execution, false on failure
     */
    public static function markAsRead(string $sender, string $receiver): bool
    {
        // Execute status update to mark matching unread chat messages as read
        return Database::getInstance()->execute(
            "UPDATE users_chat SET msg_status='read' WHERE sender_username = ? AND reciever_username = ? AND msg_status = 'unread'",
            [$sender, $receiver]
        ) !== false;
    }

    /**
     * Persist a new chat message between two users.
     *
     * Inserts a new record into `users_chat` with status set to 'unread' and timestamp NOW().
     *
     * @param string $sender Username initiating the message
     * @param string $receiver Username of intended recipient
     * @param string $content Text body of the message
     * @return int|false Generated message ID on success, or false on execution failure
     */
    public static function sendMessage(string $sender, string $receiver, string $content): int|false
    {
        $db = Database::getInstance();
        // Insert parameterized chat record
        $success = $db->execute(
            "INSERT INTO users_chat (sender_username, reciever_username, msg_content, msg_status, msg_date) VALUES (?, ?, ?, 'unread', NOW())",
            [$sender, $receiver, $content]
        );
        return $success ? (int) $db->lastInsertId() : false;
    }

    /**
     * List chronological messages exchanged between two users, supporting incremental polling.
     *
     * Queries messages where either user is sender or receiver. If $since_ts is provided,
     * only messages with timestamp strictly greater than that timestamp are returned,
     * enabling lightweight real-time polling loops.
     *
     * @param string $user1 Active viewing user username
     * @param string $user2 Counterpart conversation participant username
     * @param int $since_ts Unix timestamp cutoff for delta updates (default: 0 for full history)
     * @return array{messages: array<int, array<string, mixed>>, max_ts: int} Message list and newest timestamp
     */
    public static function listMessages(string $user1, string $user2, int $since_ts = 0): array
    {
        $db = Database::getInstance();
        $params = [];
        $where_extra = '';

        // If incremental polling timestamp provided, constrain query to newer messages
        if ($since_ts > 0) {
            $since_dt = date('Y-m-d H:i:s', $since_ts);
            $where_extra = 'msg_date > ? AND ';
            $params[] = $since_dt;
        }

        // Bidirectional filter: user1 -> user2 OR user2 -> user1
        $params = [...$params, $user1, $user2, $user2, $user1];

        $rows = $db->fetchAll(
            "SELECT * FROM users_chat
             WHERE {$where_extra}
               ((sender_username = ? AND reciever_username = ?)
                OR (sender_username = ? AND reciever_username = ?))
             ORDER BY msg_date ASC",
            $params
        );

        $messages = [];
        $max_ts = $since_ts;
        $fake_idx = $since_ts * 1000;

        foreach ($rows as $row) {
            $msg_ts = strtotime($row['msg_date']);
            // Track highest timestamp observed for client-side delta sync
            if ($msg_ts > $max_ts) {
                $max_ts = $msg_ts;
            }

            // Human-readable date presentation formatting
            $is_today = date('Y-m-d') === date('Y-m-d', $msg_ts);
            $date_disp = $is_today ? date('H:i', $msg_ts) : date('d.m. H:i', $msg_ts);
            $msg_id = isset($row['id']) ? (int) $row['id'] : ++$fake_idx;

            $messages[] = [
                'id' => $msg_id,
                'sender' => $row['sender_username'],
                'content' => $row['msg_content'],
                'date' => $date_disp,
                'timestamp' => $msg_ts,
                'is_sent' => (strcasecmp(trim($user1), trim($row['sender_username'])) === 0),
                'status' => $row['msg_status'] ?? 'read',
            ];
        }

        return ['messages' => $messages, 'max_ts' => $max_ts];
    }
}
