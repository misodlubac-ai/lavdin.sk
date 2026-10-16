<?php

use App\Core\Classes\Database;
use App\Core\Mail;

/**
 * Birthday Greetings Cron Script
 * Sends happy birthday emails to users whose birthday is today.
 *
 * Usage: php app/Core/engine/cron_birthday_greetings.php
 * Recommended: Run daily at 8:00 AM
 *
 * 0 8 * * * php /path/to/app/Core/engine/cron_birthday_greetings.php >> /var/log/lavdin_birthday.log 2>&1
 */

require_once dirname(__DIR__) . '/Core/init.php';

$db = Database::getInstance();

echo "[" . date('Y-m-d H:i:s') . "] Starting birthday greetings cron...\n";

// Get companies with birthday enabled
$companies = $db->fetchAll("
    SELECT ms.company_id, ms.birthday_coupon_code,
           c.name as company_name, c.subdomain
    FROM marketing_settings ms
    JOIN companies c ON c.id = ms.company_id
    WHERE ms.birthday_enabled = 1
      AND c.subscription_status != 'suspended'
");

$sent_count = 0;
$skipped_count = 0;
$today_month = date('m');
$today_day = date('d');

foreach ($companies as $company) {
    $company_id = (int) $company['company_id'];
    $company_name = $company['company_name'];
    $subdomain = $company['subdomain'] ?? '';
    $coupon_code = $company['birthday_coupon_code'] ?? null;

    // Find users who have booked with this company AND have a birthday today
    // We look at orders table to find customers of this company
    $birthday_customers = $db->fetchAll("
        SELECT DISTINCT u.id as user_id, u.firstname, u.lastname, u.email, u.date_of_birth
        FROM users u
        JOIN orders o ON o.user_id = u.id
        WHERE o.company_id = ?
          AND u.date_of_birth IS NOT NULL
          AND MONTH(u.date_of_birth) = ?
          AND DAY(u.date_of_birth) = ?
          AND o.status IN ('confirmed', 'completed')
          AND u.email IS NOT NULL
          AND u.email != ''
          AND u.id NOT IN (
              SELECT reference_id FROM email_automation_log 
              WHERE campaign_type = 'birthday'
                AND company_id = ?
                AND YEAR(created_at) = YEAR(CURDATE())
                AND reference_id IS NOT NULL
          )
    ", [$company_id, $today_month, $today_day, $company_id]);

    // Also check guest orders (users without accounts) using orders table
    $guest_birthdays = $db->fetchAll("
        SELECT DISTINCT o.email, o.first_name
        FROM orders o
        JOIN users u ON u.email = o.email
        WHERE o.company_id = ?
          AND u.date_of_birth IS NOT NULL
          AND MONTH(u.date_of_birth) = ?
          AND DAY(u.date_of_birth) = ?
          AND o.status IN ('confirmed', 'completed')
          AND o.user_id IS NULL
          AND o.email NOT IN (
              SELECT recipient_email FROM email_automation_log 
              WHERE campaign_type = 'birthday'
                AND company_id = ?
                AND YEAR(created_at) = YEAR(CURDATE())
          )
    ", [$company_id, $today_month, $today_day, $company_id]);

    $all_customers = [];
    foreach ($birthday_customers as $bc) {
        $all_customers[] = [
            'email' => $bc['email'],
            'name' => $bc['firstname'],
            'reference_id' => $bc['user_id'],
        ];
    }
    foreach ($guest_birthdays as $gb) {
        $all_customers[] = [
            'email' => $gb['email'],
            'name' => $gb['first_name'],
            'reference_id' => null,
        ];
    }

    foreach ($all_customers as $customer) {
        $email = trim($customer['email']);
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }

        // Check GDPR consent
        if (!Mail::canSendTo($email, 'birthday', $company_id)) {
            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['birthday', $customer['reference_id'], $company_id, $email, $customer['name'], 'Skipped', 'skipped', 'User opted out of birthday emails']
            );
            $skipped_count++;
            continue;
        }

        $bookUrl = "https://" . APP_DOMAIN . "/booking?company=" . urlencode($subdomain);

        $templateData = [
            'customer_name'   => $customer['name'],
            'customerName'    => $customer['name'],
            'company_name'    => $company_name,
            'companyName'     => $company_name,
            'book_url'        => $bookUrl,
            'bookUrl'         => $bookUrl,
            'coupon_code'     => $coupon_code,
            'recipient_email' => $email,
            'company_id'      => $company_id,
        ];

        $subject = "Všetko najlepšie k narodeninám od {$company_name}!";
        $htmlBody = Mail::getBirthdayTemplate($templateData);

        try {
            $result = Mail::send($email, $subject, $htmlBody, true);
            $status = $result ? 'sent' : 'failed';
            $error = $result ? null : 'SMTP error';

            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['birthday', $customer['reference_id'], $company_id, $email, $customer['name'], $subject, $status, $error]
            );

            if ($result) {
                $sent_count++;
                echo "  ✓ Birthday greeting sent to {$email}\n";
            } else {
                echo "  ✗ Failed to send birthday greeting to {$email}\n";
            }
        } catch (Throwable $e) {
            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['birthday', $customer['reference_id'], $company_id, $email, $customer['name'], $subject, 'failed', $e->getMessage()]
            );
            echo "  ✗ Error for {$email}: " . $e->getMessage() . "\n";
        }
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Birthday cron finished. Sent: {$sent_count}, Skipped: {$skipped_count}\n";
