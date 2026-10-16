<?php

declare(strict_types=1);

/**
 * File: app/Models/Support.php
 * Role: Domain Model - Live Chat Support Widget and Admin Helpdesk
 *
 * Description:
 * Data access and domain model managing real-time visitor live-support conversations,
 * ticket threading by browser session identifier, admin helpdesk response dispatching,
 * IP-based rate limiting, and unread notification tracking.
 *
 * Upstream Callers:
 *   - App\Controllers\Api\ApiSupportController (visitor chat widget AJAX endpoints)
 *   - App\Controllers\Admin\AdminSupportController (merchant helpdesk message threads)
 *   - App\Controllers\Superadmin\SuperadminSupportController (platform support dashboard)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `support_messages` (visitor and agent messages, session IDs, read statuses, thread status)
 */

namespace App\Models;

use App\Core\Classes\Database;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class Support
 *
 * Encapsulates support messaging operations, visitor thread polling, admin replies,
 * conversation status management, and anti-abuse message frequency rate limits.
 */
class Support
{
    /**
     * Fetch chronological support messages for a storefront visitor widget.
     *
     * Retrieves messages for the specified session, supports incremental delta polling
     * via $since_ts, marks any admin replies as read, and counts unread agent messages.
     *
     * @param string $session_id Visitor browser session identifier
     * @param int $since_ts Unix timestamp cutoff for delta message polling
     * @return array{messages: array<int, array<string, mixed>>, max_ts: int, unread_count: int} Thread payload
     */
    public static function fetchForVisitor(string $session_id, int $since_ts = 0): array
    {
        if ($session_id === '') {
            return ['messages' => [], 'max_ts' => 0, 'unread_count' => 0];
        }

        $db = Database::getInstance();
        $params = [$session_id];
        $where_extra = '';

        // If incremental polling timestamp provided, filter for newer messages
        if ($since_ts > 0) {
            $since_dt = date('Y-m-d H:i:s', $since_ts);
            $where_extra = ' AND created_at > ?';
            $params[] = $since_dt;
        }

        $rows = $db->fetchAll(
            "SELECT id, message, sender_type, created_at, is_read
             FROM support_messages
             WHERE session_id = ?{$where_extra}
             ORDER BY created_at ASC
             LIMIT 200",
            $params
        );

        $messages = [];
        $max_ts = $since_ts;

        foreach ($rows as $row) {
            $ts = strtotime($row['created_at']);
            if ($ts > $max_ts) {
                $max_ts = $ts;
            }
            $is_today = date('Y-m-d') === date('Y-m-d', $ts);

            $messages[] = [
                'id' => (int) $row['id'],
                'message' => $row['message'],
                'sender_type' => $row['sender_type'],
                'date' => $is_today ? date('H:i', $ts) : date('d.m. H:i', $ts),
                'timestamp' => $ts,
                'is_read' => (bool) $row['is_read'],
            ];
        }

        // When visitor fetches thread, automatically mark pending admin messages as read
        if (!empty($messages)) {
            $db->execute(
                "UPDATE support_messages SET is_read = 1 WHERE session_id = ? AND sender_type = 'admin' AND is_read = 0",
                [$session_id]
            );
        }

        // Count remaining unread admin messages
        $unread = $db->fetchValue(
            "SELECT COUNT(*) FROM support_messages WHERE session_id = ? AND sender_type = 'admin' AND is_read = 0",
            [$session_id]
        );

        return ['messages' => $messages, 'max_ts' => $max_ts, 'unread_count' => (int) $unread];
    }

    /**
     * Get the count of open support conversations with unread visitor messages for admin badge notifications.
     *
     * @param int|null $company_id Optional merchant company ID filter
     * @return int Number of distinct sessions awaiting administrative response
     */
    public static function getUnreadAdminCount(?int $company_id = null): int
    {
        $db = Database::getInstance();
        $company_filter = '';
        $params = [];
        if ($company_id) {
            $company_filter = ' AND (company_id = ? OR company_id IS NULL)';
            $params[] = $company_id;
        }

        $unread = $db->fetchValue(
            "SELECT COUNT(DISTINCT session_id) FROM support_messages WHERE sender_type = 'visitor' AND is_read = 0 AND status = 'open'$company_filter",
            $params
        );
        return (int) $unread;
    }

    /**
     * List grouped support conversation threads for administrative helpdesk dashboards.
     *
     * Groups messages by session identifier, aggregates visitor metadata, calculates unread counts,
     * and extracts the most recent message snippet.
     *
     * @param string $status Conversation status filter ('open' or 'closed')
     * @param string $search Search query filtering by visitor name, email, or message body
     * @param int|null $company_id Optional tenant company ID filter
     * @return array<int, array<string, mixed>> Summarized conversation threads
     */
    public static function listConversations(string $status, string $search, ?int $company_id = null): array
    {
        $db = Database::getInstance();
        $where = "WHERE sm.status = ?";
        $params = [$status];

        if ($company_id) {
            $where .= " AND (sm.company_id = ? OR sm.company_id IS NULL)";
            $params[] = $company_id;
        }

        if ($search !== '') {
            $where .= " AND (sm.visitor_name LIKE ? OR sm.visitor_email LIKE ? OR sm.message LIKE ?)";
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }

        return $db->fetchAll(
            "SELECT 
                sm.session_id,
                MAX(sm.visitor_name) as visitor_name,
                MAX(sm.visitor_email) as visitor_email,
                MAX(sm.visitor_ip) as visitor_ip,
                MAX(sm.page_url) as page_url,
                MAX(sm.company_id) as company_id,
                MAX(sm.created_at) as last_message_at,
                MIN(sm.created_at) as first_message_at,
                COUNT(*) as total_messages,
                SUM(CASE WHEN sm.sender_type = 'visitor' AND sm.is_read = 0 THEN 1 ELSE 0 END) as unread_count,
                (SELECT message FROM support_messages sub WHERE sub.session_id = sm.session_id ORDER BY sub.created_at DESC LIMIT 1) as last_message,
                (SELECT sender_type FROM support_messages sub WHERE sub.session_id = sm.session_id ORDER BY sub.created_at DESC LIMIT 1) as last_sender
             FROM support_messages sm
             {$where}
             GROUP BY sm.session_id
             ORDER BY last_message_at DESC
             LIMIT 50",
            $params
        );
    }

    /**
     * Retrieve the full conversation thread for an administrator and mark visitor messages as read.
     *
     * @param string $session_id Visitor session identifier
     * @param int $since_ts Optional delta timestamp
     * @return array{messages: array<int, array<string, mixed>>, max_ts: int, visitor_info: array<string, mixed>|null} Thread details
     */
    public static function fetchThread(string $session_id, int $since_ts = 0): array
    {
        if ($session_id === '') {
            return ['messages' => [], 'max_ts' => 0, 'visitor_info' => null];
        }

        $db = Database::getInstance();
        $params = [$session_id];
        $where_extra = '';

        if ($since_ts > 0) {
            $since_dt = date('Y-m-d H:i:s', $since_ts);
            $where_extra = ' AND created_at > ?';
            $params[] = $since_dt;
        }

        $rows = $db->fetchAll(
            "SELECT id, message, sender_type, admin_user_id, is_read, created_at,
                    visitor_name, visitor_email, visitor_ip, page_url, company_id
             FROM support_messages
             WHERE session_id = ?{$where_extra}
             ORDER BY created_at ASC
             LIMIT 500",
            $params
        );

        $messages = [];
        $max_ts = $since_ts;
        $visitor_info = null;

        foreach ($rows as $row) {
            $ts = strtotime($row['created_at']);
            if ($ts > $max_ts) {
                $max_ts = $ts;
            }
            $is_today = date('Y-m-d') === date('Y-m-d', $ts);

            $messages[] = [
                'id' => (int) $row['id'],
                'message' => $row['message'],
                'sender_type' => $row['sender_type'],
                'date' => $is_today ? date('H:i', $ts) : date('d.m. H:i', $ts),
                'timestamp' => $ts,
                'is_read' => (bool) $row['is_read'],
            ];

            if (!$visitor_info && $row['sender_type'] === 'visitor') {
                $visitor_info = [
                    'name' => $row['visitor_name'] ?: 'Návštevník',
                    'email' => $row['visitor_email'] ?: '',
                    'ip' => $row['visitor_ip'] ?: '',
                    'page_url' => $row['page_url'] ?: '',
                    'company_id' => $row['company_id'] ? (int) $row['company_id'] : null,
                ];
            }
        }

        // Mark incoming visitor messages as read upon agent inspection
        $db->execute(
            "UPDATE support_messages SET is_read = 1 WHERE session_id = ? AND sender_type = 'visitor' AND is_read = 0",
            [$session_id]
        );

        return ['messages' => $messages, 'max_ts' => $max_ts, 'visitor_info' => $visitor_info];
    }

    /**
     * Update the lifecycle status of a support conversation thread.
     *
     * @param string $session_id Session identifier of the thread
     * @param string $status New status ('open' or 'closed')
     * @return bool True on success, false on failure
     */
    public static function changeStatus(string $session_id, string $status): bool
    {
        $db = Database::getInstance();
        return $db->execute(
            "UPDATE support_messages SET status = ? WHERE session_id = ?",
            [$status, $session_id]
        ) !== false;
    }

    /**
     * Dispatch an administrative reply into a support conversation thread.
     *
     * Inherits visitor metadata from earlier thread records, inserts the admin message,
     * and marks unread visitor messages as read.
     *
     * @param string $session_id Target visitor session ID
     * @param int $admin_id User ID of the replying administrator/agent
     * @param string $message Text content of the agent reply
     * @return int|false Generated message ID or false if thread does not exist
     */
    public static function reply(string $session_id, int $admin_id, string $message): int|false
    {
        $db = Database::getInstance();
        $visitor_info = $db->fetchRow(
            "SELECT visitor_name, visitor_email, visitor_ip, page_url, company_id
             FROM support_messages WHERE session_id = ? AND sender_type = 'visitor'
             ORDER BY created_at DESC LIMIT 1",
            [$session_id]
        );

        if (!$visitor_info && !$db->fetchValue("SELECT 1 FROM support_messages WHERE session_id = ?", [$session_id])) {
            return false; // thread doesn't exist
        }

        $db->execute(
            "INSERT INTO support_messages (session_id, visitor_name, visitor_email, visitor_ip, page_url, company_id, message, sender_type, admin_user_id, is_read, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'admin', ?, 0, 'open')",
            [
                $session_id,
                $visitor_info['visitor_name'] ?? null,
                $visitor_info['visitor_email'] ?? null,
                $visitor_info['visitor_ip'] ?? null,
                $visitor_info['page_url'] ?? null,
                $visitor_info['company_id'] ?? null,
                $message,
                $admin_id,
            ]
        );
        $new_id = (int) $db->lastInsertId();

        $db->execute(
            "UPDATE support_messages SET is_read = 1 WHERE session_id = ? AND sender_type = 'visitor' AND is_read = 0",
            [$session_id]
        );

        return $new_id;
    }

    /**
     * Verify whether a visitor's IP address has exceeded the live chat rate limit.
     *
     * Rejects visitors submitting more than 5 messages within a 1-minute rolling window.
     *
     * @param string $visitor_ip Client IP address
     * @return bool True if rate limit exceeded, false if allowed
     */
    public static function isRateLimited(string $visitor_ip): bool
    {
        $db = Database::getInstance();
        $recent_count = $db->fetchValue(
            "SELECT COUNT(*) FROM support_messages WHERE visitor_ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)",
            [$visitor_ip]
        );
        return (int) $recent_count >= 5;
    }

    /**
     * Persist an incoming message from a storefront visitor.
     *
     * Inserts the message with sender_type 'visitor' and determines whether this message
     * represents the first message in the session thread to prompt auto-responses.
     *
     * @param string $session_id Browser session identifier
     * @param string $visitor_ip Client IP address
     * @param string $message Text content of the inquiry
     * @param string|null $visitor_name Visitor display name
     * @param string|null $visitor_email Visitor email address
     * @param string|null $page_url URL where inquiry originated
     * @param int|null $company_id Target merchant company ID
     * @return array{id: int, is_first: bool}|null Generated message ID and first-message flag
     */
    public static function sendVisitorMessage(string $session_id, string $visitor_ip, string $message, ?string $visitor_name = null, ?string $visitor_email = null, ?string $page_url = null, ?int $company_id = null): ?array
    {
        $db = Database::getInstance();

        $db->execute(
            "INSERT INTO support_messages (session_id, visitor_name, visitor_email, visitor_ip, page_url, company_id, message, sender_type, is_read)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'visitor', 0)",
            [
                $session_id,
                $visitor_name,
                $visitor_email,
                $visitor_ip,
                $page_url,
                $company_id,
                $message
            ]
        );

        $new_id = (int) $db->lastInsertId();

        $msg_count_in_session = $db->fetchValue(
            "SELECT COUNT(*) FROM support_messages WHERE session_id = ? AND sender_type = 'visitor'",
            [$session_id]
        );

        return ['id' => $new_id, 'is_first' => ((int) $msg_count_in_session === 1)];
    }
}
