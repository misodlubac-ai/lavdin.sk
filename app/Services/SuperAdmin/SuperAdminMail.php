<?php

declare(strict_types=1);

/**
 * Lavdin Platform - SuperAdmin Direct Email & Mailbox Service
 *
 * @package   App\Services\SuperAdmin
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\SuperAdmin\MailboxController (sent items folder, email composition, direct messaging)
 *   - App\Controllers\Api\MarketingApiController (email read tracking beacon)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: Database singleton for email logs and schema self-healing
 *   - App\Core\Mail: Low-level SMTP client and branded HTML template wrapper
 * - Database Tables:
 *   - superadmin_emails: Stores sent email ledger, status, delivery errors, tracking hashes, opened timestamps
 */

namespace App\Services\SuperAdmin;

use App\Core\Classes\Database;
use App\Core\Mail;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing direct email dispatches, audit logging, and read tracking for superadmin communications.
 *
 * Provides automatic table initialization (schema self-healing), branded HTML formatting,
 * transparent tracking pixel injection, and sent mailbox history.
 */
class SuperAdminMail
{
    /**
     * Ensure the superadmin_emails table exists (auto-create if migrations haven't run).
     *
     * Validates schema and adds missing tracking columns/indexes if needed.
     *
     * @return void
     */
    private static function ensureEmailTable(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db = Database::getInstance();
        try {
            $db->execute("CREATE TABLE IF NOT EXISTS superadmin_emails (
                id INT AUTO_INCREMENT PRIMARY KEY,
                sender_id INT NOT NULL,
                sender_username VARCHAR(255) NOT NULL,
                recipient_email VARCHAR(255) NOT NULL,
                recipient_name VARCHAR(255) NULL,
                subject VARCHAR(500) NOT NULL,
                body TEXT NOT NULL,
                status ENUM('sent', 'failed', 'draft') DEFAULT 'sent',
                error_message TEXT NULL,
                tracking_hash VARCHAR(64) NULL,
                opened_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (sender_id),
                INDEX (recipient_email),
                INDEX (status),
                INDEX (tracking_hash),
                INDEX (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", []);

            $colExists = $db->fetchAll("SHOW COLUMNS FROM superadmin_emails LIKE 'tracking_hash'");
            if (empty($colExists)) {
                $db->execute("ALTER TABLE superadmin_emails ADD COLUMN tracking_hash VARCHAR(64) NULL AFTER error_message, ADD COLUMN opened_at TIMESTAMP NULL AFTER tracking_hash, ADD INDEX(tracking_hash)");
            }
        } catch (\Exception $e) {
            error_log("SuperAdmin::ensureEmailTable error: " . $e->getMessage());
        }
    }


    /**
     * Send a real email via SMTP and log it to the superadmin_emails table.
     *
     * Generates a 16-byte random tracking hash, injects a tracking pixel into the HTML body,
     * dispatches via SMTP, and records the delivery result into superadmin_emails.
     *
     * @param int    $senderId       Superadmin user ID sending the message
     * @param string $senderUsername Superadmin username
     * @param string $recipientEmail Target email address
     * @param string $recipientName  Target recipient name
     * @param string $subject        Email subject line
     * @param string $bodyContent    Plaintext message body or raw HTML
     * @param bool   $isRawHtml      True if bodyContent is already fully structured HTML
     * @return array{success: bool, status: string, error: string|null}
     */
    public static function sendEmail(int $senderId, string $senderUsername, string $recipientEmail, string $recipientName, string $subject, string $bodyContent, bool $isRawHtml = false): array
    {
        self::ensureEmailTable();
        $db = Database::getInstance();

        $trackingHash = bin2hex(random_bytes(16));
        $trackingUrl = 'https://' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk') . '/api/marketing/track-email?hash=' . $trackingHash;
        $trackingPixel = "<div style=\"text-align: center; padding: 20px 0;\"><img src=\"$trackingUrl\" style=\"max-width: 150px; height: auto;\" alt=\"Logo\" /></div>";

        // Build the HTML body using the premium Lavdin email template (if not raw HTML)
        $htmlBody = $isRawHtml ? $bodyContent : Mail::getTemplate($subject, $subject, nl2br(htmlspecialchars($bodyContent)));

        // Inject tracking pixel
        if (stripos($htmlBody, '</body>') !== false) {
            $htmlBody = str_ireplace('</body>', $trackingPixel . '</body>', $htmlBody);
        } else {
            $htmlBody .= $trackingPixel;
        }

        // Attempt to send via Mail service
        $sent = Mail::send($recipientEmail, $subject, $htmlBody, true);

        $status = $sent ? 'sent' : 'failed';
        $errorMsg = $sent ? null : 'SMTP delivery failed. Check server logs.';

        // Log to database
        try {
            $db->execute(
                "INSERT INTO superadmin_emails (sender_id, sender_username, recipient_email, recipient_name, subject, body, status, error_message, tracking_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [$senderId, $senderUsername, $recipientEmail, $recipientName, $subject, $bodyContent, $status, $errorMsg, $trackingHash]
            );
        } catch (\Exception $e) {
            error_log("SuperAdmin::sendEmail log error: " . $e->getMessage());
        }

        return ['success' => $sent, 'status' => $status, 'error' => $errorMsg];
    }


    /**
     * Get all sent emails (for the mailbox sent folder).
     *
     * @param int $limit  Maximum number of rows to return
     * @param int $offset Pagination offset
     * @return array<int, array<string, mixed>> List of sent email records ordered newest first
     */
    public static function getSentEmails(int $limit = 50, int $offset = 0): array
    {
        self::ensureEmailTable();
        $db = Database::getInstance();
        try {
            $safeLimit = max(1, (int) $limit);
            $safeOffset = max(0, (int) $offset);
            return $db->fetchAll(
                "SELECT * FROM superadmin_emails ORDER BY created_at DESC LIMIT {$safeLimit} OFFSET {$safeOffset}",
                []
            );
        } catch (\Exception $e) {
            error_log("SuperAdmin::getSentEmails error: " . $e->getMessage());
            return [];
        }
    }


    /**
     * Get a single email by ID.
     *
     * @param int $id Primary key of email log
     * @return array<string, mixed>|null Email record or null if not found
     */
    public static function getEmailById(int $id): ?array
    {
        self::ensureEmailTable();
        $db = Database::getInstance();
        try {
            $rows = $db->fetchAll("SELECT * FROM superadmin_emails WHERE id = ?", [$id]);
            return $rows[0] ?? null;
        } catch (\Exception $e) {
            error_log("SuperAdmin::getEmailById error: " . $e->getMessage());
            return null;
        }
    }


    /**
     * Delete an email log entry.
     *
     * @param int $id Primary key of email entry to delete
     * @return bool True on success
     */
    public static function deleteEmail(int $id): bool
    {
        $db = Database::getInstance();
        try {
            $db->execute("DELETE FROM superadmin_emails WHERE id = ?", [$id]);
            return true;
        } catch (\Exception $e) {
            error_log("SuperAdmin::deleteEmail error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark an email as opened by tracking hash
     *
     * Records timestamp in opened_at for the matching tracking_hash if not already opened.
     *
     * @param string $hash 32-character hex tracking hash
     * @return bool True if row was updated
     */
    public static function markOpened(string $hash): bool
    {
        $db = Database::getInstance();
        return $db->execute("UPDATE superadmin_emails SET opened_at = NOW() WHERE tracking_hash = ? AND opened_at IS NULL", [$hash]) !== false;
    }
}
