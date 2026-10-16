<?php

use App\Core\Classes\Database;
use App\Core\Mail;

/**
 * Post-Visit Follow-Up & Review Request Cron Script
 * Sends follow-up emails after completed appointments asking for reviews.
 *
 * Usage: php app/Core/engine/cron_post_visit_followup.php
 * Recommended: Run daily at 10:00 AM
 *
 * 0 10 * * * php /path/to/app/Core/engine/cron_post_visit_followup.php >> /var/log/lavdin_followup.log 2>&1
 */

require_once dirname(__DIR__) . '/Core/init.php';

$db = Database::getInstance();

echo "[" . date('Y-m-d H:i:s') . "] Starting post-visit follow-up cron...\n";

// Get companies with followup enabled (or defaults)
$companies = $db->fetchAll("
    SELECT ms.company_id, ms.followup_hours_after, ms.followup_coupon_code,
           c.name as company_name, c.subdomain, c.billing_plan
    FROM marketing_settings ms
    JOIN companies c ON c.id = ms.company_id
    WHERE ms.followup_enabled = 1
      AND c.subscription_status != 'suspended'
");

// Include companies without settings (default: enabled, 24h after)
$defaultCompanies = $db->fetchAll("
    SELECT c.id as company_id, c.name as company_name, c.subdomain, c.billing_plan
    FROM companies c
    WHERE c.subscription_status != 'suspended'
      AND c.id NOT IN (SELECT company_id FROM marketing_settings)
");
foreach ($defaultCompanies as &$dc) {
    $dc['followup_hours_after'] = 24;
    $dc['followup_coupon_code'] = null;
}
$companies = [...$companies, ...$defaultCompanies];

$sent_count = 0;
$skipped_count = 0;

foreach ($companies as $company) {
    $company_id = (int) $company['company_id'];

    // Check if plan has email_feedback feature
    if (!plan_has_feature($company['billing_plan'] ?? 'free', 'email_feedback')) {
        continue;
    }

    $hours_after = max(1, intval($company['followup_hours_after'] ?? 24));
    $company_name = $company['company_name'];
    $subdomain = $company['subdomain'] ?? '';
    $coupon_code = $company['followup_coupon_code'] ?? null;

    // Find appointments that ended within the follow-up window
    // e.g., ended 24-48 hours ago (to avoid sending too early or too late)
    $appointments = $db->fetchAll("
        SELECT o.id as order_id, o.first_name, o.last_name, o.email,
               o.service_id, s.name as service_name
        FROM orders o
        JOIN appointments a ON a.order_id = o.id
        JOIN services s ON o.service_id = s.id
        WHERE o.status IN ('confirmed', 'completed')
          AND o.company_id = ?
          AND CONCAT(a.date, ' ', a.end_time) BETWEEN DATE_SUB(NOW(), INTERVAL 48 HOUR) AND DATE_SUB(NOW(), INTERVAL ? HOUR)
          AND o.id NOT IN (
              SELECT reference_id FROM email_automation_log 
              WHERE campaign_type = 'followup' AND reference_id IS NOT NULL
          )
        ORDER BY a.date DESC
        LIMIT 50
    ", [$company_id, $hours_after]);

    foreach ($appointments as $apt) {
        $email = trim($apt['email']);
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }

        // Check GDPR consent
        if (!Mail::canSendTo($email, 'followup', $company_id)) {
            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['followup', $apt['order_id'], $company_id, $email, $apt['first_name'], 'Skipped', 'skipped', 'User opted out of follow-ups']
            );
            $skipped_count++;
            continue;
        }

        // Build review URL
        $reviewUrl = "https://{$subdomain}." . APP_DOMAIN . "/#reviews";
        $bookAgainUrl = "https://" . APP_DOMAIN . "/booking?company=" . urlencode($subdomain);

        $templateData = [
            'customer_name'  => $apt['first_name'],
            'customerName'   => $apt['first_name'],
            'service_name'   => $apt['service_name'],
            'serviceName'    => $apt['service_name'],
            'company_name'   => $company_name,
            'companyName'    => $company_name,
            'review_url'     => $reviewUrl,
            'reviewUrl'      => $reviewUrl,
            'book_again_url' => $bookAgainUrl,
            'bookAgainUrl'   => $bookAgainUrl,
            'coupon_code'    => $coupon_code,
            'recipient_email' => $email,
            'company_id'     => $company_id,
        ];

        $subject = "Ako sa Vám páčilo u {$company_name}?";
        $htmlBody = Mail::getFollowUpTemplate($templateData);

        try {
            $result = Mail::send($email, $subject, $htmlBody, true);
            $status = $result ? 'sent' : 'failed';
            $error = $result ? null : 'SMTP error';

            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['followup', $apt['order_id'], $company_id, $email, $apt['first_name'], $subject, $status, $error]
            );

            if ($result) {
                $sent_count++;
                echo "  ✓ Follow-up sent to {$email} for order #{$apt['order_id']}\n";
            } else {
                echo "  ✗ Failed to send follow-up to {$email}\n";
            }
        } catch (Throwable $e) {
            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['followup', $apt['order_id'], $company_id, $email, $apt['first_name'], $subject, 'failed', $e->getMessage()]
            );
            echo "  ✗ Error for {$email}: " . $e->getMessage() . "\n";
        }
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Follow-up cron finished. Sent: {$sent_count}, Skipped: {$skipped_count}\n";
