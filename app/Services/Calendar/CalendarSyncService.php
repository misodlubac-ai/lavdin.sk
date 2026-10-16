<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Calendar Synchronization Service
 *
 * @package   App\Services\Calendar
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\NotificationService (attaching calendar invites to client/employee emails)
 *   - App\Core\Mail (sending booking confirmations with iCalendar .ics attachments)
 *   - App\Controllers\Booking\BookingController (direct .ics download endpoints)
 * - Downstream Dependencies:
 *   - Native PHP filesystem & date functions: gmdate(), tempnam(), sys_get_temp_dir(), file_put_contents()
 *   - RFC 5545 iCalendar specification
 * - Database Tables:
 *   - None directly accessed (receives normalized reservation arrays)
 */

namespace App\Services\Calendar;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * CalendarSyncService
 *
 * Handles generation of ICS files for calendar sync.
 *
 * Provides RFC 5545 compliant iCalendar (.ics) generation, converting reservation
 * entity structures into universal calendar event formats compatible with Google Calendar,
 * Apple Calendar, Microsoft Outlook, and mobile devices.
 */
class CalendarSyncService
{
    /**
     * CalendarSyncService constructor.
     */
    public function __construct()
    {
    }

    /**
     * Generates .ics calendar file content from a reservation array
     *
     * Formats timestamps to UTC Zulu format (Ymd\THis\Z) and escapes newline characters in descriptions.
     *
     * @param array $reservation Associative array containing event details (summary, description, start, end, uid)
     * @return string Formatted VCALENDAR/VEVENT payload with CRLF line endings
     */
    public function generateIcsContent(array $reservation): string
    {
        // Extract and assign default event metadata
        $summary = $reservation['summary'] ?? 'Rezervácia';
        $description = $reservation['description'] ?? '';
        $start = $reservation['start'] ?? time();
        $end = $reservation['end'] ?? time() + 3600;
        $uid = $reservation['uid'] ?? uniqid('res_');

        // Convert start and end times to UTC Zulu format
        $dtstart = gmdate("Ymd\THis\Z", (int) $start);
        $dtend = gmdate("Ymd\THis\Z", (int) $end);
        $dtstamp = gmdate("Ymd\THis\Z");

        // Escape line breaks for iCalendar spec compliance
        $description = str_replace("\n", "\\n", $description);

        // Assemble VCALENDAR v2.0 text payload
        $ics = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "PRODID:-//Lavdin//Booking//EN\r\n";
        $ics .= "BEGIN:VEVENT\r\n";
        $ics .= "UID:{$uid}\r\n";
        $ics .= "DTSTAMP:{$dtstamp}\r\n";
        $ics .= "DTSTART:{$dtstart}\r\n";
        $ics .= "DTEND:{$dtend}\r\n";
        $ics .= "SUMMARY:{$summary}\r\n";
        $ics .= "DESCRIPTION:{$description}\r\n";
        $ics .= "END:VEVENT\r\n";
        $ics .= "END:VCALENDAR\r\n";

        return $ics;
    }

    /**
     * Creates temp file with ICS content, returns path
     *
     * Designed for attaching calendar invitations to outgoing PHPMailer / Mail instances.
     * The caller is responsible for deleting the temp file after dispatch.
     *
     * @param array $reservation
     * @return string|null Absolute path to the generated temporary file, or null on failure
     */
    public function buildIcsAttachmentPath(array $reservation): ?string
    {
        try {
            // Generate raw ICS content
            $content = $this->generateIcsContent($reservation);
            // Create temporary file path in system temp directory
            $tmpPath = tempnam(sys_get_temp_dir(), 'ics_');
            if ($tmpPath && file_put_contents($tmpPath, $content) !== false) {
                return $tmpPath;
            }
        } catch (\Throwable $e) {
            // Log failure when creating attachment file
            error_log("CalendarSyncService: Failed to build ICS attachment. " . $e->getMessage());
        }

        return null;
    }
}
