<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Classes\Database;
use App\Models\Media;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

use function array_key_exists;
use function count;
use function defined;
use function is_array;
use function is_string;

/**
 * Mail Subsystem & Asynchronous Email Transport
 *
 * Core mailing service providing both asynchronous queued email dispatching
 * (via `App\Services\QueueService` and `jobs` table) and direct synchronous SMTP
 * delivery using PHPMailer.
 *
 * Key Capabilities:
 * 1. Asynchronous Queueing: Dispatches emails to `jobs` table with automatic fallback
 *    to synchronous delivery if the queue worker is offline.
 * 2. Rotating SMTP Pool: Dynamically rotates across multiple SMTP credentials defined
 *    in `storage/smtp_accounts.json` with round-robin index persistence.
 * 3. Rate-Limit & Quota Mitigation: Automatically pauses outgoing marketing campaigns
 *    when upstream SMTP provider quotas are detected.
 * 4. Attachment Security: Strictly validates attachment paths against `storage/` directory
 *    to prevent path traversal and arbitrary file read vulnerabilities.
 * 5. Templating Engine: Renders responsive email templates with snake_case to camelCase
 *    data transformations, inline CSS, and brand asset resolution via `App\Models\Media`.
 * 6. GDPR Compliance: Cryptographic unsubscribe token management and fine-grained
 *    category preference verification (`canSendTo`).
 *
 * Architectural Role: Kernel Communication & Mail Infrastructure
 * Upstream Callers:
 *   - Controllers: `ApiReservationController`, `AuthController`, `AdminClientsController`
 *   - Services: `EmailVerificationService`, `PasswordResetService`, `ReservationService`
 *   - Cron Workers: `cron_appointment_reminders.php`, `cron_winback_campaign.php`,
 *     `cron_birthday_greetings.php`, `cron_post_visit_followup.php`, `cron_email_campaign.php`
 * Downstream Dependencies:
 *   - `PHPMailer\PHPMailer\PHPMailer`: Low-level SMTP client
 *   - `App\Core\Classes\Database`: PDO connection for preference checking and fallback queueing
 *   - `App\Services\QueueService`: Primary asynchronous job dispatcher
 *   - `App\Models\Media`: Asset URL resolution
 *   - Storage: `storage/smtp_accounts.json`, `storage/logs/email_delivery.log`
 * Database Tables:
 *   - `jobs`: Asynchronous email task queue
 *   - `email_preferences`: GDPR opt-in/opt-out status and cryptographic unsubscribe tokens
 */
if (!defined('IN_LAVDIN')) {
    return;
}

class Mail
{
    /**
     * Dispatch an email message to the asynchronous queue for background delivery.
     *
     * Attempts to enqueue the email via `App\Services\QueueService`. If QueueService
     * is unavailable, inserts the payload directly into the `jobs` database table.
     * If queueing encounters an exception, gracefully falls back to immediate delivery
     * via `sendNow()`.
     *
     * @param string $to Recipient email address
     * @param string $subject Subject line
     * @param string $body Email content (HTML or plain text)
     * @param bool $isHtml Whether the body content is formatted as HTML (default: true)
     * @param array $attachments Optional array of attachments (file paths or raw string contents)
     * @return bool True if successfully queued or dispatched synchronously
     */
    public static function send(string $to, string $subject, string $body, bool $isHtml = true, array $attachments = []): bool
    {
        try {
            // Consolidated to use jobs queue via QueueService
            if (class_exists(\App\Services\QueueService::class)) {
                return \App\Services\QueueService::dispatch('emails', [
                    'to' => $to,
                    'subject' => $subject,
                    'body' => $body,
                    'isHtml' => $isHtml,
                    'attachments' => $attachments
                ]);
            }

            // Fallback just in case QueueService is not available
            $db = Database::getInstance();
            $payload = json_encode([
                'payload' => [
                    'to' => $to,
                    'subject' => $subject,
                    'body' => $body,
                    'isHtml' => $isHtml,
                    'attachments' => $attachments
                ]
            ]);
            $db->execute(
                "INSERT INTO jobs (queue, payload, status, created_at) VALUES ('emails', ?, 'pending', NOW())",
                [$payload]
            );
            return true;
        } catch (Throwable $e) {
            error_log("Failed to queue email to $to: " . $e->getMessage());
            // Fallback to sending immediately if queue fails
            return self::sendNow($to, $subject, $body, $isHtml, $attachments);
        }
    }

    /**
     * Send an email immediately using synchronous SMTP transport via PHPMailer.
     *
     * Features rotating SMTP server credentials from `storage/smtp_accounts.json`,
     * timeout constraints, attachment verification restricting files to `storage/` directory,
     * delivery logging to `storage/logs/email_delivery.log`, and automatic campaign
     * pause throttling when quota limits are reached.
     *
     * @param string $to Recipient email address
     * @param string $subject Email subject line
     * @param string $body Email content body
     * @param bool $isHtml Whether content is rendered as HTML (default: true)
     * @param array $attachments Array of attachment descriptors (paths or raw string content)
     * @return bool True if message was successfully delivered by SMTP server, false on failure
     */
    public static function sendNow(string $to, string $subject, string $body, bool $isHtml = true, array $attachments = []): bool
    {
        $mail = new PHPMailer(true);

        try {
            if (!defined('SMTP_HOST') && function_exists('define_smtp_constants')) {
                define_smtp_constants();
            }

            $mail->isSMTP();

            $host = SMTP_HOST;
            $user = SMTP_USER;
            $pass = SMTP_PASS;
            $secure = SMTP_SECURE;
            $port = SMTP_PORT;
            $accountFromEmail = null;
            $accountFromName = null;

            $smtpAccountsFile = dirname(__DIR__, 2) . '/storage/smtp_accounts.json';
            if (file_exists($smtpAccountsFile)) {
                $accounts = json_decode(file_get_contents($smtpAccountsFile), true);
                if (is_array($accounts) && !empty($accounts)) {
                    $indexFile = dirname(__DIR__, 2) . '/storage/smtp_index.txt';
                    $currentIndex = 0;
                    if (file_exists($indexFile)) {
                        $currentIndex = (int) @file_get_contents($indexFile);
                    }
                    $currentIndex %= count($accounts);

                    $acc = $accounts[$currentIndex];
                    $host = $acc['host'] ?? $host;
                    $user = $acc['user'] ?? $user;
                    $pass = $acc['pass'] ?? $pass;
                    $secure = $acc['secure'] ?? $secure;
                    $port = $acc['port'] ?? $port;
                    $accountFromEmail = $acc['from_email'] ?? null;
                    $accountFromName = $acc['from_name'] ?? null;

                    // Advance index for next email send
                    @file_put_contents($indexFile, $currentIndex + 1);
                }
            }

            $mail->SMTPDebug = 0; // Disable detailed SMTP debugging
            $mail->Debugoutput = function ($str, $level) use ($user) {
                error_log("SMTP [$user]: $str");
            };

            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $user;
            $mail->Password = $pass;
            $mail->SMTPSecure = ($secure === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) $port;
            $mail->Timeout = 5; // Fast timeout to prevent 524 error
            $mail->CharSet = 'UTF-8';

            $fromEmail = $accountFromEmail ?: (defined('SMTP_FROM_EMAIL') ? constant('SMTP_FROM_EMAIL') : '');
            if (empty($fromEmail) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                if (!empty($user) && filter_var($user, FILTER_VALIDATE_EMAIL)) {
                    $fromEmail = $user;
                } else {
                    $domain = defined('APP_DOMAIN') && APP_DOMAIN !== 'localhost' ? constant('APP_DOMAIN') : 'lavdin.sk';
                    $fromEmail = "noreply@$domain";
                }
            }
            $mail->setFrom($fromEmail, $accountFromName ?: 'Lavdin');
            $mail->addAddress($to);

            if (!empty($attachments)) {
                foreach ($attachments as $attach) {
                    if (isset($attach['content'])) {
                        $mail->addStringAttachment($attach['content'], $attach['filename'] ?? 'attachment.ics');
                    } elseif (isset($attach['path'])) {
                        $realPath = realpath($attach['path']);
                        $allowedDir = realpath(__DIR__ . '/../../storage');
                        if ($realPath && $allowedDir && str_starts_with($realPath, $allowedDir)) {
                            $mail->addAttachment($realPath, $attach['filename'] ?? '');
                        }
                    }
                }
            }

            $mail->isHTML($isHtml);
            $mail->Subject = $subject;
            $mail->Body = $body;

            $mail->send();

            // Add observability logging for successful emails
            $logDir = dirname(__DIR__, 2) . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            @file_put_contents("$logDir/email_delivery.log", "[" . date('Y-m-d H:i:s') . "] SUCCESS: Email sent to $to | Subject: $subject | SMTP User: " . ($user ?? 'unknown') . "\n", FILE_APPEND);

            return true;
        } catch (Exception | Throwable $e) {
            $errorMsg = "{$mail->ErrorInfo} | Exception: " . $e->getMessage();
            $logDir = dirname(__DIR__, 2) . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            @file_put_contents("$logDir/email_errors.log", "[" . date('Y-m-d H:i:s') . "] Email sending failed to $to (User: " . ($user ?? 'unknown') . "): " . $errorMsg . "\n", FILE_APPEND);
            error_log("Email sending failed to $to (User: " . ($user ?? 'unknown') . "): " . $errorMsg);

            if (stripos($errorMsg, 'Exceeded max number of messages') !== false || stripos($errorMsg, 'Daily user sending quota exceeded') !== false) {
                // Pause campaign for 1 hour
                $pauseFile = dirname(__DIR__, 2) . '/storage/cron_campaign/.paused';
                if (!file_exists(dirname($pauseFile))) {
                    @mkdir(dirname($pauseFile), 0777, true);
                }
                @file_put_contents($pauseFile, time() + 3600);
            }

            return false;
        }
    }

    /**
     * Shared font stack for all email templates (inline-safe, no @import).
     */
    private static function fontStack(): string
    {
        return "Inter, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif";
    }

    /**
     * Helper to render a view file using output buffering.
     */
    private static function renderView(string $viewName, array $data = []): string
    {
        // Convert any snake_case keys to camelCase for views expecting camelCase
        foreach ($data as $key => $value) {
            if (is_string($key) && str_contains($key, '_')) {
                $camelKey = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
                if (!array_key_exists($camelKey, $data)) {
                    $data[$camelKey] = $value;
                }
            }
        }

        $logoUrl = Media::getUrl('/assets/images/brand/lavdin-white.png');
        $year = (string) date('Y');
        $font = self::fontStack();
        $domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $couponHtml = '';
        $unsubscribeHtml = '';

        extract($data, EXTR_OVERWRITE);

        ob_start();
        include dirname(__DIR__) . "/Views/emails/{$viewName}.php";
        return ob_get_clean() ?: '';
    }

    /**
     * Get a premium email template.
     * Used for: verification, reservation confirmation/cancellation, activation (non-business).
     */
    public static function getTemplate(string $subject, string $title, string $content, ?string $btnText = null, ?string $btnUrl = null): string
    {
        $buttonHtml = '';
        if ($btnText && $btnUrl) {
            $font = self::fontStack();
            $safeBtnUrl = htmlspecialchars($btnUrl, ENT_QUOTES, 'UTF-8');
            $safeBtnText = htmlspecialchars($btnText, ENT_QUOTES, 'UTF-8');
            $buttonHtml = "
                <table width='100%' border='0' cellspacing='0' cellpadding='0' style='margin: 36px 0 8px;'>
                    <tr>
                        <td align='center'>
                            <table border='0' cellspacing='0' cellpadding='0'>
                                <tr>
                                    <td align='center' style='border-radius: 10px; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 50%, #1e40af 100%);' bgcolor='#2563eb'>
                                        <a href='{$safeBtnUrl}' target='_blank' style='display: inline-block; padding: 16px 40px; font-family: {$font}; font-size: 15px; font-weight: 700; color: #ffffff; text-decoration: none; border-radius: 10px; letter-spacing: 0.3px; mso-padding-alt: 0; text-align: center;'>
                                            {$safeBtnText} &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>";
        }

        return self::renderView('default', [
            'subject' => $subject,
            'title' => $title,
            'content' => $content,
            'buttonHtml' => $buttonHtml
        ]);
    }

    /**
     * Get a specialized password reset email template.
     */
    public static function getPasswordResetTemplate(string $resetLink): string
    {
        return self::renderView('password_reset', ['resetLink' => $resetLink]);
    }

    /**
     * Get a specialized email template for business claiming / pre-done accounts.
     */
    public static function getClaimBusinessTemplate(array $data): string
    {
        $data['companyName'] = htmlspecialchars($data['companyName'] ?? $data['company_name'] ?? $data['name'] ?? 'Vaša prevádzka');
        $data['companyType'] = htmlspecialchars($data['companyType'] ?? $data['company_type'] ?? $data['type'] ?? 'Služba / Prevádzka');
        $data['address'] = htmlspecialchars($data['address'] ?? 'Adresa prevádzky');
        $data['phone'] = htmlspecialchars($data['phone'] ?? 'Telefónne číslo');
        $data['email'] = htmlspecialchars($data['email'] ?? '');
        $data['hours'] = htmlspecialchars($data['hours'] ?? 'Otváracie hodiny');
        $data['popis'] = htmlspecialchars($data['popis'] ?? '');
        $data['tags'] ??= [];
        $data['imageUrl'] ??= $data['image_url'] ?? 'https://' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk') . '/assets/images/placeholder.jpg';
        $data['confirmUrl'] ??= $data['confirm_url'] ?? '#';
        $data['editUrl'] ??= $data['edit_url'] ?? null;
        $data['rejectUrl'] ??= $data['reject_url'] ?? null;
        $data['variant'] ??= ($data['editUrl'] && $data['rejectUrl'] ? 'multi' : 'single');
        $data['customText'] ??= $data['custom_text'] ?? null;

        $font = self::fontStack();
        $tagsHtml = '';
        foreach ($data['tags'] as $tag) {
            $tagsHtml .= "<span style='display: inline-block; padding: 4px 12px; margin: 0 4px 8px 0; background-color: #f4f4f5; color: #3f3f46; font-size: 11px; font-weight: 600; border-radius: 20px; border: 1px solid #e4e4e7; font-family: {$font};'>"
                . htmlspecialchars($tag) . "</span>";
        }
        $data['tagsHtml'] = $tagsHtml;

        $detailsHtml = "<table border='0' cellspacing='0' cellpadding='0' style='font-family: {$font}; font-size: 13px; color: #52525b; line-height: 1.6; margin: 0 auto; width: 100%; max-width: 280px;'>";
        if (!empty($data['address']) && $data['address'] !== '-') {
            $detailsHtml .= "<tr><td align='left' width='70' style='padding-bottom: 8px; color: #a1a1aa; font-weight: 500;'>Adresa:</td><td align='left' style='padding-bottom: 8px; font-weight: 600; color: #18181b;'>{$data['address']}</td></tr>";
        }
        if (!empty($data['phone']) && $data['phone'] !== '-') {
            $detailsHtml .= "<tr><td align='left' width='70' style='padding-bottom: 8px; color: #a1a1aa; font-weight: 500;'>Telefón:</td><td align='left' style='padding-bottom: 8px; font-weight: 600; color: #18181b;'>{$data['phone']}</td></tr>";
        }
        if (!empty($data['email']) && $data['email'] !== '-') {
            $detailsHtml .= "<tr><td align='left' width='70' style='padding-bottom: 8px; color: #a1a1aa; font-weight: 500;'>E-mail:</td><td align='left' style='padding-bottom: 8px; font-weight: 600; color: #18181b;'>{$data['email']}</td></tr>";
        }
        if (!empty($data['hours']) && $data['hours'] !== '-' && $data['hours'] !== 'Flexibilné') {
            $detailsHtml .= "<tr><td align='left' width='70' style='padding-bottom: 8px; color: #a1a1aa; font-weight: 500;'>Otvorené:</td><td align='left' style='padding-bottom: 8px; font-weight: 600; color: #18181b;'>{$data['hours']}</td></tr>";
        }
        if (!empty($data['popis'])) {
            $detailsHtml .= "<tr><td colspan='2' align='left' style='padding-top: 8px; padding-bottom: 8px; color: #52525b; font-style: italic; border-top: 1px solid #e4e4e7;'>{$data['popis']}</td></tr>";
        }
        $detailsHtml .= "</table>";
        $data['detailsHtml'] = $detailsHtml;

        $data['rightColumnHtml'] = ($data['variant'] === 'multi') ? "
<div style='color: #09090b; font-size: 16px; font-weight: 800; margin-bottom: 6px; font-family: {$font}; text-align: center; letter-spacing: -0.3px;'>Ste vlastníkom tejto prevádzky?</div>
<div style='color: #71717a; font-size: 13px; margin-bottom: 24px; font-family: {$font}; text-align: center;'>Potvrďte prosím správnosť údajov nižšie:</div>

<table width='100%' border='0' cellspacing='0' cellpadding='0' style='margin-bottom: 12px;'>
    <tr>
        <td align='center' style='border-radius: 8px; background-color: #2563eb;' bgcolor='#2563eb'>
            <a href='" . htmlspecialchars($data['confirmUrl'], ENT_QUOTES, 'UTF-8') . "' target='_blank' style='display: block; padding: 14px 16px; font-family: {$font}; font-size: 14px; font-weight: 700; color: #ffffff !important; text-decoration: none;'>
                <span style='color: #ffffff !important; text-decoration: none;'>Áno, potvrdiť a aktivovať</span>
            </a>
        </td>
    </tr>
</table>
<div style='text-align: center; font-size: 12px; color: #a1a1aa; margin-bottom: 24px; font-family: {$font}; line-height: 1.5;'>Po potvrdení Vám pošleme prihlasovacie údaje.</div>

<table width='100%' border='0' cellspacing='0' cellpadding='0' style='margin-bottom: 12px;'>
    <tr>
        <td align='center' style='border-radius: 8px; background-color: #f4f4f5;' bgcolor='#f4f4f5'>
            <a href='" . htmlspecialchars($data['editUrl'] ?? '', ENT_QUOTES, 'UTF-8') . "' target='_blank' style='display: block; padding: 12px 16px; font-family: {$font}; font-size: 13px; font-weight: 600; color: #18181b !important; text-decoration: none;'>
                <span style='color: #18181b !important; text-decoration: none;'>Údaje nesedia, chcem ich upraviť</span>
            </a>
        </td>
    </tr>
</table>

<table width='100%' border='0' cellspacing='0' cellpadding='0' style='margin-bottom: 20px;'>
    <tr>
        <td align='center' style='border-radius: 8px; background-color: #fef2f2;' bgcolor='#fef2f2'>
            <a href='" . htmlspecialchars($data['rejectUrl'] ?? '', ENT_QUOTES, 'UTF-8') . "' target='_blank' style='display: block; padding: 12px 16px; font-family: {$font}; font-size: 13px; font-weight: 600; color: #991b1b !important; text-decoration: none;'>
                <span style='color: #991b1b !important; text-decoration: none;'>Nie, prevádzku nechcem pridať</span>
            </a>
        </td>
    </tr>
</table>

<div style='text-align: center; font-family: {$font}; color: #a1a1aa; font-size: 11px;'>Odkaz vyprší za 7 dní.</div>" : "
<div style='padding: 0;'>
<h3 style='margin: 0 0 8px 0; font-size: 16px; font-weight: 800; color: #09090b; font-family: {$font}; letter-spacing: -0.3px; text-align: center;'>Aktivácia prevádzky</h3>
<p style='margin: 0 0 24px 0; font-size: 13px; color: #71717a; line-height: 1.5; font-family: {$font}; text-align: center;'>Kliknutím na tlačidlo nižšie potvrdíte vlastníctvo a profil okamžite aktivujeme.</p>
<table width='100%' border='0' cellspacing='0' cellpadding='0' style='margin-bottom: 12px;'>
    <tr>
        <td align='center' style='border-radius: 8px; background-color: #2563eb;' bgcolor='#2563eb'>
            <a href='" . htmlspecialchars($data['confirmUrl'], ENT_QUOTES, 'UTF-8') . "' target='_blank' style='display: block; padding: 14px 16px; font-family: {$font}; font-size: 14px; font-weight: 700; color: #ffffff !important; text-decoration: none;'>
                <span style='color: #ffffff !important; text-decoration: none;'>Potvrdiť a aktivovať</span>
            </a>
        </td>
    </tr>
</table>
<div style='text-align: center; margin-bottom: 16px;'><span style='font-size: 12px; color: #a1a1aa; font-family: {$font};'>Po potvrdení Vám pošleme prihlasovacie údaje.</span></div>
</div>";

        return self::renderView('claim_business', $data);
    }

    // ═══════════════════════════════════════════════════════════════════
    //  MARKETING AUTOMATION — GDPR HELPERS
    // ═══════════════════════════════════════════════════════════════════

    /**
     * Generate a cryptographic, GDPR-compliant one-click unsubscribe URL.
     *
     * Queries or generates a 64-character hexadecimal security token in `email_preferences`
     * for the recipient email and optional company identifier. Falls back to a deterministic
     * salted SHA256 hash if database persistence encounters an error.
     *
     * @param string $email Recipient email address
     * @param ?int $companyId Optional tenant company scope ID
     * @return string Fully-qualified HTTPS unsubscribe URL
     */
    public static function getUnsubscribeUrl(string $email, ?int $companyId = null): string
    {
        try {
            $db = Database::getInstance();
            $companyClause = $companyId ?: null;

            $existing = $db->fetchRow(
                "SELECT unsubscribe_token FROM email_preferences WHERE email = ? AND (company_id <=> ?)",
                [$email, $companyClause]
            );

            if ($existing) {
                $token = $existing['unsubscribe_token'];
            } else {
                $token = bin2hex(random_bytes(32));
                $db->execute(
                    "INSERT INTO email_preferences (email, company_id, unsubscribe_token) VALUES (?, ?, ?)",
                    [$email, $companyClause, $token]
                );
            }
        } catch (Throwable) {
            $token = hash('sha256', "{$email}lavdin_unsub_salt");
        }

        $domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        return "https://{$domain}/unsubscribe?token=" . urlencode($token);
    }

    /**
     * Verify whether a notification or marketing email is permitted under recipient preferences.
     *
     * Checks if the recipient has activated global opt-out (`unsubscribed_all`)
     * or opted out of specific notification categories: reminder, followup, winback,
     * birthday, or marketing.
     *
     * @param string $email Recipient email address
     * @param string $type Email category type ('reminder', 'followup', 'winback', 'birthday', 'marketing')
     * @param ?int $companyId Optional tenant company ID scope
     * @return bool True if sending is permitted, false if opted out
     */
    public static function canSendTo(string $email, string $type, ?int $companyId = null): bool
    {
        $db = Database::getInstance();
        $companyClause = $companyId ?: null;

        $prefs = $db->fetchRow(
            "SELECT * FROM email_preferences WHERE email = ? AND (company_id <=> ?)",
            [$email, $companyClause]
        );

        if (!$prefs) {
            return true;
        }
        if (!empty($prefs['unsubscribed_all'])) {
            return false;
        }

        $typeMap = [
            'reminder' => 'pref_reminders',
            'followup' => 'pref_followups',
            'winback' => 'pref_winback',
            'birthday' => 'pref_birthday',
            'marketing' => 'pref_marketing',
        ];

        $column = $typeMap[$type] ?? null;
        if ($column && isset($prefs[$column])) {
            return (bool) $prefs[$column];
        }

        return true;
    }

    /**
     * Generates HTML markup for marketing email unsubscribe footer.
     *
     * @param string $email Recipient email address
     * @param int|null $companyId Tenant company identifier
     * @return string Table row HTML containing styled unsubscribe link
     */
    private static function unsubscribeFooterHtml(string $email, ?int $companyId = null): string
    {
        $url = self::getUnsubscribeUrl($email, $companyId);
        $font = self::fontStack();
        return "
            <tr>
                <td style='padding: 0 40px 16px; text-align: center; font-family: {$font};'>
                    <a href='{$url}' style='color: #94a3b8; font-size: 11px; text-decoration: underline;' target='_blank'>
                        Odhlásiť sa z marketingových e-mailov
                    </a>
                </td>
            </tr>";
    }

    /**
     * Generate HTML for discount coupon in email templates.
     */
    private static function buildCouponHtml(?string $couponCode): string
    {
        if (empty($couponCode)) {
            return '';
        }
        $font = self::fontStack();
        $code = htmlspecialchars($couponCode, ENT_QUOTES, 'UTF-8');
        return "
            <tr>
                <td style='padding: 0 40px 28px;' align='center'>
                    <table role='presentation' border='0' cellspacing='0' cellpadding='0' style='width: 100%; max-width: 440px; margin: 0 auto; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border: 2px dashed #93c5fd; border-radius: 8px; text-align: center;'>
                        <tr>
                            <td style='padding: 20px 24px; text-align: center; font-family: {$font};'>
                                <div style='font-size: 11px; font-weight: 700; color: #2563eb; letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 6px;'>
                                    Špeciálny zľavový kód
                                </div>
                                <div style='display: inline-block; padding: 8px 20px; background-color: #ffffff; border: 1px solid #bfdbfe; border-radius: 6px; font-family: monospace; font-size: 20px; font-weight: 800; color: #1e3a5f; letter-spacing: 2px;'>
                                    {$code}
                                </div>
                                <div style='margin-top: 8px; font-size: 12px; color: #64748b;'>
                                    Uplatnite pri Vašej ďalšej online rezervácii
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>";
    }

    // ═══════════════════════════════════════════════════════════════════
    //  MARKETING AUTOMATION — EMAIL TEMPLATES
    // ═══════════════════════════════════════════════════════════════════

    /**
     * Build pre-appointment customer reminder email HTML.
     *
     * Prepares reservation metadata (service, employee, time, pricing, cancellation link)
     * and includes GDPR unsubscribe footer for automated cron notifications.
     *
     * @param array $data Booking details map (recipient_email, customerName, serviceName, date, time, price, cancelUrl)
     * @return string Rendered HTML email body
     */
    public static function getAppointmentReminderTemplate(array $data): string
    {
        $email = $data['recipient_email'] ?? $data['email'] ?? '';
        $companyId = !empty($data['company_id']) ? (int) $data['company_id'] : null;

        $defaults = [
            'companyName'     => $data['companyName'] ?? $data['company_name'] ?? '',
            'customerName'    => $data['customerName'] ?? $data['customer_name'] ?? '',
            'serviceName'     => $data['serviceName'] ?? $data['service_name'] ?? '',
            'employeeName'    => $data['employeeName'] ?? $data['employee_name'] ?? 'Tím',
            'date'            => $data['date'] ?? '',
            'time'            => $data['time'] ?? '',
            'price'           => $data['price'] ?? '',
            'cancelUrl'       => $data['cancelUrl'] ?? $data['cancel_url'] ?? '#',
            'unsubscribeHtml' => $data['unsubscribeHtml'] ?? $data['unsubscribe_html'] ?? (
                !empty($email) ? self::unsubscribeFooterHtml($email, $companyId) : ''
            ),
        ];

        return self::renderView('appointment_reminder', [...$data, ...$defaults]);
    }

    /**
     * Post-Visit Follow-Up & Review Request Email Template.
     * Sent 24h after a completed appointment.
     */
    public static function getFollowUpTemplate(array $data): string
    {
        $email = $data['recipient_email'] ?? $data['email'] ?? '';
        $companyId = !empty($data['company_id']) ? (int) $data['company_id'] : null;
        $couponCode = $data['couponCode'] ?? $data['coupon_code'] ?? null;
        $couponHtml = $data['couponHtml'] ?? $data['coupon_html'] ?? self::buildCouponHtml($couponCode);

        $defaults = [
            'companyName'     => $data['companyName'] ?? $data['company_name'] ?? '',
            'customerName'    => $data['customerName'] ?? $data['customer_name'] ?? '',
            'serviceName'     => $data['serviceName'] ?? $data['service_name'] ?? '',
            'reviewUrl'       => $data['reviewUrl'] ?? $data['review_url'] ?? '#',
            'bookAgainUrl'    => $data['bookAgainUrl'] ?? $data['book_again_url'] ?? '#',
            'couponHtml'      => $couponHtml,
            'unsubscribeHtml' => $data['unsubscribeHtml'] ?? $data['unsubscribe_html'] ?? (
                !empty($email) ? self::unsubscribeFooterHtml($email, $companyId) : ''
            ),
        ];

        return self::renderView('follow_up', [...$data, ...$defaults]);
    }

    /**
     * Win-Back Campaign Email Template.
     * Sent to clients who haven't visited in X days.
     */
    public static function getWinBackTemplate(array $data): string
    {
        $email = $data['recipient_email'] ?? $data['email'] ?? '';
        $companyId = !empty($data['company_id']) ? (int) $data['company_id'] : null;
        $couponCode = $data['couponCode'] ?? $data['coupon_code'] ?? null;
        $couponHtml = $data['couponHtml'] ?? $data['coupon_html'] ?? self::buildCouponHtml($couponCode);

        $defaults = [
            'companyName'     => $data['companyName'] ?? $data['company_name'] ?? '',
            'customerName'    => $data['customerName'] ?? $data['customer_name'] ?? '',
            'daysSince'       => (string) ($data['daysSince'] ?? $data['days_since'] ?? '30'),
            'bookUrl'         => $data['bookUrl'] ?? $data['book_url'] ?? '#',
            'couponHtml'      => $couponHtml,
            'unsubscribeHtml' => $data['unsubscribeHtml'] ?? $data['unsubscribe_html'] ?? (
                !empty($email) ? self::unsubscribeFooterHtml($email, $companyId) : ''
            ),
        ];

        return self::renderView('win_back', [...$data, ...$defaults]);
    }

    /**
     * Birthday Greeting Email Template.
     * Sent on the customer's birthday with an optional coupon.
     */
    public static function getBirthdayTemplate(array $data): string
    {
        $email = $data['recipient_email'] ?? $data['email'] ?? '';
        $companyId = !empty($data['company_id']) ? (int) $data['company_id'] : null;
        $couponCode = $data['couponCode'] ?? $data['coupon_code'] ?? null;
        $couponHtml = $data['couponHtml'] ?? $data['coupon_html'] ?? self::buildCouponHtml($couponCode);

        $defaults = [
            'companyName'     => $data['companyName'] ?? $data['company_name'] ?? '',
            'customerName'    => $data['customerName'] ?? $data['customer_name'] ?? '',
            'bookUrl'         => $data['bookUrl'] ?? $data['book_url'] ?? '#',
            'couponHtml'      => $couponHtml,
            'unsubscribeHtml' => $data['unsubscribeHtml'] ?? $data['unsubscribe_html'] ?? (
                !empty($email) ? self::unsubscribeFooterHtml($email, $companyId) : ''
            ),
        ];

        return self::renderView('birthday', [...$data, ...$defaults]);
    }
}
