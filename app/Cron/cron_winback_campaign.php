<?php

use App\Core\Classes\Database;
use App\Core\Mail;

/**
 * Win-Back Campaign Cron Script
 * Sends "We miss you!" emails to clients who haven't booked in X days.
 *
 * Usage: php app/Core/engine/cron_winback_campaign.php
 * Recommended: Run weekly on Monday at 9:00 AM
 *
 * 0 9 * * 1 php /path/to/app/Core/engine/cron_winback_campaign.php >> /var/log/lavdin_winback.log 2>&1
 */

require_once dirname(__DIR__) . '/Core/init.php';

$db = Database::getInstance();

echo "[" . date('Y-m-d H:i:s') . "] Starting win-back campaign cron...\n";

// Only process companies that explicitly enabled win-back
$companies = $db->fetchAll("
    SELECT ms.company_id, ms.winback_days_threshold, ms.winback_coupon_code,
           c.name as company_name, c.subdomain
    FROM marketing_settings ms
    JOIN companies c ON c.id = ms.company_id
    WHERE ms.winback_enabled = 1
      AND c.subscription_status != 'suspended'
");

$sent_count = 0;
$skipped_count = 0;

foreach ($companies as $company) {
    $company_id = (int) $company['company_id'];
    $days_threshold = max(14, intval($company['winback_days_threshold'] ?? 60));
    $company_name = $company['company_name'];
    $subdomain = $company['subdomain'] ?? '';
    $coupon_code = $company['winback_coupon_code'] ?? null;

    // Find customers whose last visit was more than X days ago
    // and who haven't received a win-back email in the last 90 days
    $inactive_customers = $db->fetchAll("
        SELECT o.email, o.first_name, 
               MAX(a.date) as last_visit,
               DATEDIFF(CURDATE(), MAX(a.date)) as days_since
        FROM orders o
        JOIN appointments a ON a.order_id = o.id
        WHERE o.status IN ('confirmed', 'completed')
          AND o.company_id = ?
          AND o.email IS NOT NULL
          AND o.email != ''
        GROUP BY o.email, o.first_name
        HAVING last_visit < DATE_SUB(CURDATE(), INTERVAL ? DAY)
           AND o.email NOT IN (
               SELECT recipient_email FROM email_automation_log 
               WHERE campaign_type = 'winback' 
                 AND company_id = ?
                 AND created_at > DATE_SUB(NOW(), INTERVAL 90 DAY)
           )
        ORDER BY last_visit ASC
        LIMIT 30
    ", [$company_id, $days_threshold, $company_id]);

    foreach ($inactive_customers as $customer) {
        $email = trim($customer['email']);
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }

        // Check GDPR consent
        if (!Mail::canSendTo($email, 'winback', $company_id)) {
            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['winback', null, $company_id, $email, $customer['first_name'], 'Skipped', 'skipped', 'User opted out of win-back emails']
            );
            $skipped_count++;
            continue;
        }

        $bookUrl = "https://" . APP_DOMAIN . "/booking?company=" . urlencode($subdomain);

        $templateData = [
            'customer_name'   => $customer['first_name'],
            'customerName'    => $customer['first_name'],
            'company_name'    => $company_name,
            'companyName'     => $company_name,
            'days_since'      => $customer['days_since'],
            'daysSince'       => $customer['days_since'],
            'book_url'        => $bookUrl,
            'bookUrl'         => $bookUrl,
            'coupon_code'     => $coupon_code,
            'recipient_email' => $email,
            'company_id'      => $company_id,
        ];

        $subject = "Chýbate nám v {$company_name}!";
        $htmlBody = Mail::getWinBackTemplate($templateData);

        try {
            $result = Mail::send($email, $subject, $htmlBody, true);
            $status = $result ? 'sent' : 'failed';
            $error = $result ? null : 'SMTP error';

            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['winback', null, $company_id, $email, $customer['first_name'], $subject, $status, $error]
            );

            if ($result) {
                $sent_count++;
                echo "  ✓ Win-back sent to {$email} ({$customer['days_since']} days since last visit)\n";
            } else {
                echo "  ✗ Failed to send win-back to {$email}\n";
            }
        } catch (Throwable $e) {
            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['winback', null, $company_id, $email, $customer['first_name'], $subject, 'failed', $e->getMessage()]
            );
            echo "  ✗ Error for {$email}: " . $e->getMessage() . "\n";
        }
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Win-back cron finished. Sent: {$sent_count}, Skipped: {$skipped_count}\n";
