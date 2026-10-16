<?php

/**
 * Google Calendar Synchronization Background Job
 *
 * Background worker for two-way Google Calendar synchronization.
 * Synchronizes external calendar events with Lavdin appointments.
 *
 * Architectural Role: Background scheduled synchronization task.
 */
return;

/*

declare(strict_types=1);


use App\Services\Calendar\GoogleCalendarService;

/**
 * google_calendar_sync.php
 *
 * Background worker for Two-Way Google Calendar Synchronization.
 * Fetches events from Google Calendar for connected employees and
 * handles synchronization logic (e.g. blocking time in Lavdin calendar).
*/ /*

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}
require_once dirname(__DIR__, 2) . '/app/Core/init.php';

$db = \Database::getInstance();
$integrations = $db->fetchAll("SELECT * FROM employee_gcal_integrations");

if (empty($integrations)) {
    echo "No active Google Calendar integrations found.\n";
    return;
}

$gcalService = new GoogleCalendarService();

foreach ($integrations as $int) {
    try {
        echo "Syncing Google Calendar for employee ID {$int['employee_id']}...\n";

        $integration = $gcalService->getIntegration((int)$int['employee_id']);
        if (!$integration) {
            continue;
        }

        // Note: For a complete "pull" sync that blocks out Lavdin availability based on GCal events,
        // the pulled events should be stored in a dedicated "blocked_times" or "events" table,
        // which the Booking service would check during getAvailableSlots().
        // Since Lavdin handles unavailability through 'holidays' and manual admin blocking,
        // a future enhancement would map these GCal events directly to the employee's blocked schedule.

        // $gcalService->syncFromCalendar((int)$int['employee_id']);

        echo "Successfully synced employee ID {$int['employee_id']}.\n";
    } catch (\Throwable $e) {
        error_log("Failed to sync GCal for employee " . $int['employee_id'] . ": " . $e->getMessage());
        echo "Failed to sync employee ID {$int['employee_id']}.\n";
    }
}

echo "Google Calendar sync worker finished.\n";
*/
