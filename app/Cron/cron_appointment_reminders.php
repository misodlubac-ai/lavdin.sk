<?php

use App\Core\Classes\Database;
use App\Core\Mail;

/**
 * Appointment Reminder Cron Script
 * Sends reminder emails to customers with upcoming appointments.
 *
 * Usage: php app/Core/engine/cron_appointment_reminders.php
 * Recommended: Run every 15 minutes via crontab
 */
// Crontab: */15 * * * * php /path/to/app/Core/engine/cron_appointment_reminders.php >> /var/log/lavdin_reminders.log 2>&1

require_once dirname(__DIR__) . '/Core/init.php';

$db = Database::getInstance();

echo "[" . date('Y-m-d H:i:s') . "] Starting appointment reminder cron...\n";

// Get all companies with reminder_enabled
$companies = $db->fetchAll("
    SELECT ms.company_id, ms.reminder_hours_before, c.name as company_name, c.subdomain, c.billing_plan
    FROM marketing_settings ms
    JOIN companies c ON c.id = ms.company_id
    WHERE ms.reminder_enabled = 1
      AND c.subscription_status != 'suspended'
");

// Also include companies without marketing_settings (use defaults: reminder_enabled=1, 24h before)
$companiesWithSettings = array_column($companies, 'company_id');
$defaultCompanies = $db->fetchAll("
    SELECT c.id as company_id, c.name as company_name, c.subdomain, c.billing_plan
    FROM companies c
    WHERE c.subscription_status != 'suspended'
      AND c.id NOT IN (SELECT company_id FROM marketing_settings)
");
foreach ($defaultCompanies as &$dc) {
    $dc['reminder_hours_before'] = 24;
}
$companies = [...$companies, ...$defaultCompanies];

$sent_count = 0;
$skipped_count = 0;

foreach ($companies as $company) {
    $company_id = (int) $company['company_id'];

    // Check if plan has email_reminders feature
    if (!plan_has_feature($company['billing_plan'] ?? 'free', 'email_reminders')) {
        continue;
    }

    $hours_before = max(1, intval($company['reminder_hours_before'] ?? 24));
    $company_name = $company['company_name'];
    $subdomain = $company['subdomain'] ?? '';

    // Find appointments starting within the reminder window that haven't been reminded yet
    $appointments = $db->fetchAll("
        SELECT o.id as order_id, o.first_name, o.last_name, o.email, o.phone,
               o.service_id, o.final_price,
               a.date, a.start_time, a.end_time, a.employee_id,
               s.name as service_name,
               COALESCE(CONCAT(e.firstname, ' ', e.lastname), 'Tím') as employee_name
        FROM orders o
        JOIN appointments a ON a.order_id = o.id
        JOIN services s ON o.service_id = s.id
        LEFT JOIN employees e ON a.employee_id = e.id
        WHERE o.status = 'confirmed'
          AND o.company_id = ?
          AND CONCAT(a.date, ' ', a.start_time) BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL ? HOUR)
          AND o.id NOT IN (
              SELECT reference_id FROM email_automation_log 
              WHERE campaign_type = 'reminder' AND reference_id IS NOT NULL
          )
        ORDER BY a.date ASC, a.start_time ASC
    ", [$company_id, $hours_before]);

    foreach ($appointments as $apt) {
        $email = trim($apt['email']);
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }

        // Check GDPR consent
        if (!Mail::canSendTo($email, 'reminder', $company_id)) {
            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['reminder', $apt['order_id'], $company_id, $email, $apt['first_name'], 'Skipped', 'skipped', 'User opted out of reminders']
            );
            $skipped_count++;
            continue;
        }

        $formattedDate = date('d.m.Y', strtotime($apt['date']));
        $formattedTime = date('H:i', strtotime($apt['start_time']));
        $price = $apt['final_price'] > 0 ? number_format($apt['final_price'], 2) . ' €' : '';

        // Build cancel URL
        $companyUrl = get_company_url($subdomain);
        $token = hash_hmac('sha256', $apt['order_id'] . $email, APP_SECRET);
        $cancelUrl = "{$companyUrl}/cancel-reservation?order_id={$apt['order_id']}&email=" . urlencode($email) . "&token={$token}";

        $templateData = [
            'customer_name'   => $apt['first_name'],
            'customerName'    => $apt['first_name'],
            'service_name'    => $apt['service_name'],
            'serviceName'     => $apt['service_name'],
            'employee_name'   => $apt['employee_name'],
            'employeeName'    => $apt['employee_name'],
            'company_name'    => $company_name,
            'companyName'     => $company_name,
            'date'            => $formattedDate,
            'time'            => $formattedTime,
            'price'           => $price,
            'cancel_url'      => $cancelUrl,
            'cancelUrl'       => $cancelUrl,
            'recipient_email' => $email,
            'company_id'      => $company_id,
        ];

        $subject = "Pripomenutie: {$apt['service_name']} — {$formattedDate} o {$formattedTime}";
        $htmlBody = Mail::getAppointmentReminderTemplate($templateData);

        try {
            $result = Mail::send($email, $subject, $htmlBody, true);
            $status = $result ? 'sent' : 'failed';
            $error = $result ? null : 'SMTP error';

            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['reminder', $apt['order_id'], $company_id, $email, $apt['first_name'], $subject, $status, $error]
            );

            if ($result) {
                $sent_count++;
                echo "  ✓ Reminder sent to {$email} for order #{$apt['order_id']}\n";
            } else {
                echo "  ✗ Failed to send reminder to {$email}\n";
            }
        } catch (Throwable $e) {
            $db->execute(
                "INSERT INTO email_automation_log (campaign_type, reference_id, company_id, recipient_email, recipient_name, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                ['reminder', $apt['order_id'], $company_id, $email, $apt['first_name'], $subject, 'failed', $e->getMessage()]
            );
            echo "  ✗ Error for {$email}: " . $e->getMessage() . "\n";
        }
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Reminder cron finished. Sent: {$sent_count}, Skipped: {$skipped_count}\n";
