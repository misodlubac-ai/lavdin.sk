<?php

declare(strict_types=1);

/**
 * File: app/Models/BookingNotificationTrait.php
 * Role: Domain Trait - Automated Booking Notifications, iCalendar Feeds, and Waitlist Alerts
 *
 * Description:
 * Manages customer and merchant communications triggered by reservation status transitions.
 * On status 'confirmed', dispatches formatted HTML confirmation emails via QueueService with attached
 * .ics calendar invite files and HMAC SHA256 cancellation links.
 * On status 'cancelled', dispatches cancellation notices, synchronizes deletion with Google Calendar,
 * and notifies waiting clients in `waitlists` that a spot has opened.
 *
 * Upstream Callers:
 *   - App\Models\Booking (composes this notification trait)
 *   - App\Controllers\Admin\AdminReservationsController (manual status changes)
 *   - App\Services\Reservation\ReservationService (lifecycle state transitions)
 *
 * Downstream Dependencies:
 *   - App\Core\Mail (HTML email template rendering)
 *   - App\Services\QueueService (asynchronous email queue dispatcher)
 *   - App\Services\NotificationService (in-app notifications for registered users)
 *   - App\Services\Calendar\GoogleCalendarService (external calendar event synchronization)
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `orders` (reservation transactions)
 *   - `appointments` (timeslot schedules)
 *   - `companies` (merchant branding and subdomains)
 *   - `services` (service names)
 *   - `employees` (staff details)
 *   - `waitlists` (waitlist queues)
 */

namespace App\Models;

use App\Core\Mail;
use App\Services\QueueService;

use function count;
use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * BookingNotificationTrait
 *
 * Provides event-driven notification handlers for confirmed and cancelled bookings,
 * generating iCal (.ics) calendar files and broadcasting waitlist availability.
 */
trait BookingNotificationTrait
{
    /**
     * Update the status of a reservation and send email notifications with calendar attachments.
     *
     * On 'confirmed': generates iCal (.ics) attachment and enqueues confirmation email with cancel token.
     * On 'cancelled': sends cancellation alert and deletes appointment event from Google Calendar.
     *
     * @param int $orderId Target order primary key ID
     * @param string $status Target status string ('confirmed', 'cancelled', etc.)
     * @return bool True on success, false if update failed
     */
    public function updateStatusAndNotify(int $orderId, string $status): bool
    {
        if (!$this->updateStatus($orderId, $status)) {
            return false;
        }
        if ($status === 'confirmed') {
            $sql = "SELECT o.user_id, o.email, o.first_name, o.last_name, a.date, a.start_time, a.end_time, c.name as comp_name, s.name as svc_name, e.firstname as emp_fname, e.lastname as emp_lname 
                    FROM orders o 
                    JOIN appointments a ON o.id = a.order_id 
                    JOIN companies c ON o.company_id = c.id
                    JOIN services s ON o.service_id = s.id 
                    LEFT JOIN employees e ON a.employee_id = e.id 
                    WHERE o.id = ?";
            $row = $this->db->fetchRow($sql, [$orderId]);

            if ($row && !empty($row['user_id'])) {
                try {
                    $ns = new \App\Services\NotificationService($this->db);
                    $ns->sendToUser((int)$row['user_id'], 'Rezervácia potvrdená', "Vaša rezervácia v {$row['comp_name']} bola potvrdená.", 'reservation_confirmed', '/user/?view=reservations');
                } catch (\Throwable $e) {
                }
            }

            if ($row && !empty($row['email'])) {
                $subject = "Potvrdenie #$orderId";
                $empName = trim(($row['emp_fname'] ?? '') . ' ' . ($row['emp_lname'] ?? ''));
                if (empty($empName)) {
                    $empName = 'Ktokoľvek';
                }
                $formattedDate = lavdin_date_format($row['date']);
                $formattedTime = date("H:i", strtotime($row['start_time']));

                $content = "
                    <div class='badge' style='background: #dbeafe; color: #1e40af; padding: 4px 12px; border-radius: 5px; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 15px; display: inline-block;'>Potvrdené</div>
                    <p>Dobrý deň, <strong>" . htmlspecialchars($row['first_name']) . "</strong>,</p>
                    <p>Vaša rezervácia v spoločnosti <strong>" . htmlspecialchars($row['comp_name']) . "</strong> bola <strong>potvrdená</strong> a termín je Váš.</p>
                    
                    <div style='background: #f8fafc; padding: 20px; border-radius: 5px; margin: 20px 0;'>
                        <p style='margin: 5px 0;'><strong>Služba:</strong> " . htmlspecialchars($row['svc_name']) . "</p>
                        <p style='margin: 5px 0;'><strong>Termín:</strong> $formattedDate o $formattedTime</p>
                        <p style='margin: 5px 0;'><strong>Pracovník:</strong> " . htmlspecialchars($empName) . "</p>
                    </div>
                    
                    <p>Tešíme sa na Vašu návštevu! V prílohe nájdete súbor pre pridanie termínu do Vášho kalendára.</p>
                ";

                $httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
                $hostUrl = "$protocol://$httpHost";
                $token = hash_hmac('sha256', $orderId . $row['email'], APP_SECRET);
                $cancelUrl = "$hostUrl/cancel-reservation?order_id=$orderId&email=" . urlencode($row['email']) . "&token=$token";

                $template = Mail::getTemplate($subject, "Rezervácia potvrdená", $content, "Zrušiť rezerváciu", $cancelUrl);

                $startTimestamp = strtotime($row['date'] . ' ' . $row['start_time']);
                $endTimestamp = strtotime($row['date'] . ' ' . $row['end_time']);

                $icsData = [
                    'summary' => "Rezervácia: " . $row['svc_name'],
                    'description' => "Rezervácia u " . $row['comp_name'] . "\nSlužba: " . $row['svc_name'] . "\nPracovník: " . $empName,
                    'start' => $startTimestamp,
                    'end' => $endTimestamp,
                    'uid' => "rev-$orderId-" . time()
                ];
                $icsContent = generate_ics_content($icsData);

                $attachments = [
                    ['content' => $icsContent, 'filename' => 'rezervacia.ics']
                ];

                QueueService::dispatch('emails', [
                    'to' => $row['email'],
                    'subject' => $subject,
                    'body' => $template,
                    'template' => $template,
                    'isHtml' => true,
                    'attachments' => $attachments
                ]);
            }
        } elseif ($status === 'cancelled') {
            $sql = "SELECT o.user_id, o.email, o.first_name, o.last_name, a.date, a.start_time, c.name as comp_name, s.name as svc_name 
                    FROM orders o 
                    JOIN appointments a ON o.id = a.order_id 
                    JOIN companies c ON o.company_id = c.id
                    JOIN services s ON o.service_id = s.id 
                    WHERE o.id = ?";
            $row = $this->db->fetchRow($sql, [$orderId]);

            if ($row && !empty($row['user_id'])) {
                try {
                    $ns = new \App\Services\NotificationService($this->db);
                    $ns->sendToUser((int)$row['user_id'], 'Rezervácia zrušená', "Vaša rezervácia v {$row['comp_name']} bola zrušená.", 'reservation_cancelled', '/user/?view=reservations');
                } catch (\Throwable $e) {
                }
            }

            if ($row && !empty($row['email'])) {
                $subject = "Zrušenie rezervácie #$orderId";
                $formattedDate = lavdin_date_format($row['date']);
                $formattedTime = date("H:i", strtotime($row['start_time']));

                $content = "
                    <div class='badge' style='background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 5px; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 15px; display: inline-block;'>Zrušené</div>
                    <p>Dobrý deň, <strong>" . htmlspecialchars($row['first_name']) . "</strong>,</p>
                    <p>Vaša rezervácia v spoločnosti <strong>" . htmlspecialchars($row['comp_name']) . "</strong> bola <strong>zrušená</strong> administrátorom.</p>
                    
                    <div style='background: #f8fafc; padding: 20px; border-radius: 5px; margin: 20px 0;'>
                        <p style='margin: 5px 0;'><strong>Služba:</strong> " . htmlspecialchars($row['svc_name']) . "</p>
                        <p style='margin: 5px 0;'><strong>Termín:</strong> $formattedDate o $formattedTime</p>
                    </div>
                    
                    <p>V prípade akýchkoľvek otázok kontaktujte prevádzkovateľa.</p>
                ";

                $template = Mail::getTemplate($subject, "Rezervácia zrušená", $content);
                QueueService::dispatch('emails', [
                    'to' => $row['email'],
                    'subject' => $subject,
                    'body' => $template,
                    'template' => $template,
                    'isHtml' => true,
                    'attachments' => []
                ]);
            }

            // --- GOOGLE CALENDAR SYNC (DELETE) ---
            $empId = $this->db->fetchValue("SELECT employee_id FROM appointments WHERE order_id = ?", [$orderId]);
            if ($empId) {
                try {
                    $gcal = new \App\Services\Calendar\GoogleCalendarService();
                    $gcal->deleteReservation((int)$empId, $orderId);
                } catch (\Throwable $e) {
                }
            }
        }
        return true;
    }

    /**
     * Notify waitlisted users if a slot opens up following a cancellation.
     *
     * Queries `waitlists` for clients waiting for the exact service and date,
     * sends notification emails with direct booking links, and marks entries as 'notified'.
     *
     * @param int $orderId Target cancelled order ID
     * @return void
     */
    public function notifyWaitlist(int $orderId): void
    {
        try {
            $order = $this->db->fetchRow("SELECT company_id, service_id FROM orders WHERE id = ?", [$orderId]);
            $appt = $this->db->fetchRow("SELECT date FROM appointments WHERE order_id = ?", [$orderId]);

            if ($order && $appt) {
                $company_id = $order['company_id'];
                $service_id = $order['service_id'];
                $date = $appt['date'];

                $waitlisted = $this->db->fetchAll(
                    "SELECT w.id, w.client_email, w.client_name 
                     FROM waitlists w 
                     WHERE w.company_id = ? AND w.service_id = ? AND w.date = ? AND w.status = 'waiting'",
                    [$company_id, $service_id, $date]
                );

                if (count($waitlisted) > 0) {
                    $svcName = $this->db->fetchValue("SELECT name FROM services WHERE id = ?", [$service_id]);
                    $compName = $this->db->fetchValue("SELECT name FROM companies WHERE id = ?", [$company_id]);
                    $company_subdomain = $this->db->fetchValue("SELECT subdomain FROM companies WHERE id = ?", [$company_id]);
                    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
                    $hostUrl = "$protocol://$company_subdomain." . APP_DOMAIN . "/booking";

                    foreach ($waitlisted as $w) {
                        $email = $w['client_email'] ?? '';
                        $name = $w['client_name'] ?? '';

                        if (empty($email)) {
                            continue;
                        }

                        $subject = "Uvoľnil sa termín na Vami sledovaný deň!";
                        $content = "
                            <p>Dobrý deň, <strong>" . htmlspecialchars($name ?? 'zákazník') . "</strong>,</p>
                            <p>Na Vami sledovaný deň (<strong>" . date('d.m.Y', strtotime($date)) . "</strong>) sa práve uvoľnil termín u <strong>" . htmlspecialchars($compName) . "</strong> pre službu <strong>" . htmlspecialchars($svcName) . "</strong>.</p>
                            <p>Poponáhľajte sa a rezervujte si ho skôr, ako ho obsadí niekto iný!</p>
                        ";
                        $template = Mail::getTemplate($subject, "Uvoľnený termín", $content, "Rezervovať teraz", $hostUrl);
                        Mail::send($email, $subject, $template, true);

                        $this->db->execute("UPDATE waitlists SET status = 'notified' WHERE id = ?", [$w['id']]);
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("notifyWaitlist error: " . $e->getMessage());
        }
    }

}
