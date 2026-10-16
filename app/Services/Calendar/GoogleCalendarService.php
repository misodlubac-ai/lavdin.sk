<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Google Calendar Integration Service
 *
 * @package   App\Services\Calendar
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Integrations\GoogleCalendarController (OAuth callback and settings)
 *   - App\Services\Reservation\ReservationService (pushing/canceling reservations to GCal)
 *   - App\Services\Reservation\AvailabilityService (querying busy ranges to prevent double-booking)
 * - Downstream Dependencies:
 *   - Google API Client (Google\Client, Google\Service\Calendar, Event, EventDateTime, FreeBusyRequest)
 *   - App\Core\Classes\Database: Singleton DB connection
 * - Database Tables:
 *   - employee_gcal_integrations / user_gcal_integrations (stores OAuth tokens and expiration)
 *   - gcal_event_mappings / user_gcal_event_mappings (correlates internal reservation_id with external google_event_id)
 * - Environment & Global Constants:
 *   - GOOGLE_CALENDAR_CLIENT_ID, GOOGLE_CALENDAR_CLIENT_SECRET
 *   - APP_PROTOCOL, APP_DOMAIN
 */

namespace App\Services\Calendar;

use App\Core\Classes\Database;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;

use function defined;

if (!defined('IN_LAVDIN')) {
    return;
}

/**
 * Service managing bi-directional synchronization with Google Calendar.
 *
 * Provides OAuth2 credential management, automatic token refreshing, calendar event
 * creation/updating/deletion for reservations, and free/busy query resolution
 * to incorporate external calendar events into booking availability calculation.
 */
class GoogleCalendarService
{
    /**
     * Google API Client instance.
     *
     * @var Client
     */
    private Client $client;

    /**
     * Database singleton instance.
     *
     * @var Database
     */
    private Database $db;

    /**
     * In-memory cache for busy time ranges per entity and date.
     *
     * Format: ['entityType:entityId:date' => array<int, array{start: string, end: string}>]
     *
     * @var array<string, array<int, array{start: string, end: string}>>
     */
    private static array $busyRangesCache = [];

    /**
     * GoogleCalendarService constructor.
     *
     * Initializes database handle, Google Client, and configures OAuth client credentials,
     * callback redirect URI, and required offline calendar scopes if environment keys exist.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->client = new Client();

        $clientId = env('GOOGLE_CALENDAR_CLIENT_ID');
        $clientSecret = env('GOOGLE_CALENDAR_CLIENT_SECRET');

        if (!empty($clientId) && !empty($clientSecret)) {
            $this->client->setClientId($clientId);
            $this->client->setClientSecret($clientSecret);
            $this->client->setRedirectUri(APP_PROTOCOL . APP_DOMAIN . '/integrations/google-calendar/callback');
            $this->client->addScope(Calendar::CALENDAR);
            $this->client->setAccessType('offline');
            $this->client->setPrompt('consent');
        }
    }

    /**
     * Checks if Google Calendar API credentials are configured in the environment.
     *
     * @return bool True if both client ID and client secret are non-empty
     */
    public function isConfigured(): bool
    {
        return !empty(env('GOOGLE_CALENDAR_CLIENT_ID')) && !empty(env('GOOGLE_CALENDAR_CLIENT_SECRET'));
    }

    /**
     * Generates Google OAuth authorization URL for linking a user or employee calendar.
     *
     * Encodes the entity type and ID into the state parameter for verification upon callback.
     *
     * @param int    $entityId   Employee ID or User ID requesting authorization
     * @param string $entityType Entity type ('employee' or 'user')
     * @return string Fully qualified Google OAuth authorization URL
     */
    public function getAuthUrl(int $entityId, string $entityType = 'employee'): string
    {
        $this->client->setState("{$entityType}_$entityId");
        return $this->client->createAuthUrl();
    }

    /**
     * Exchanges an authorization code for access and refresh tokens and stores the integration.
     *
     * @param string $code       Authorization code received from Google callback
     * @param int    $entityId   Employee or User ID
     * @param string $entityType Entity type ('employee' or 'user')
     * @return array<string, mixed> Result array with 'success' (bool) and optional 'error' (string)
     */
    public function authenticate(string $code, int $entityId, string $entityType = 'employee'): array
    {
        try {
            $token = $this->client->fetchAccessTokenWithAuthCode($code);
            if (isset($token['error'])) {
                return ['success' => false, 'error' => $token['error_description'] ?? 'Unknown error'];
            }

            // Save tokens to database
            $this->saveIntegration($entityId, $token, $entityType);
            return ['success' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Revokes Google OAuth token and removes integration credentials and event mappings from database.
     *
     * @param int    $entityId   Employee or User ID
     * @param string $entityType Entity type ('employee' or 'user')
     * @return bool Always returns true on completion
     */
    public function disconnect(int $entityId, string $entityType = 'employee'): bool
    {
        $integration = $this->getIntegration($entityId, $entityType);
        if ($integration) {
            try {
                $this->client->revokeToken($integration['access_token']);
            } catch (\Exception $e) {
            }

            if ($entityType === 'user') {
                $this->db->execute("DELETE FROM user_gcal_integrations WHERE user_id = ?", [$entityId]);
                $this->db->execute("DELETE FROM user_gcal_event_mappings WHERE user_id = ?", [$entityId]);
            } else {
                $this->db->execute("DELETE FROM employee_gcal_integrations WHERE employee_id = ?", [$entityId]);
                $this->db->execute("DELETE FROM gcal_event_mappings WHERE employee_id = ?", [$entityId]);
            }
        }
        return true;
    }

    /**
     * Persists or updates OAuth token data for an employee or user integration record.
     *
     * @param int                  $entityId   Employee or User ID
     * @param array<string, mixed> $tokenData  Token response containing access_token, refresh_token, expires_in
     * @param string               $entityType Entity type ('employee' or 'user')
     * @return void
     */
    private function saveIntegration(int $entityId, array $tokenData, string $entityType = 'employee'): void
    {
        $accessToken = $tokenData['access_token'];
        $refreshToken = $tokenData['refresh_token'] ?? '';
        $expiresIn = $tokenData['expires_in'] ?? 3600;
        $expiresAt = time() + $expiresIn;

        $existing = $this->getIntegration($entityId, $entityType);
        $refresh = $existing ? ($refreshToken ?: $existing['refresh_token']) : $refreshToken;

        if ($entityType === 'user') {
            if ($existing) {
                $this->db->execute(
                    "UPDATE user_gcal_integrations SET access_token = ?, refresh_token = ?, expires_at = ? WHERE user_id = ?",
                    [$accessToken, $refresh, $expiresAt, $entityId]
                );
            } else {
                $this->db->execute(
                    "INSERT INTO user_gcal_integrations (user_id, access_token, refresh_token, expires_at) VALUES (?, ?, ?, ?)",
                    [$entityId, $accessToken, $refreshToken, $expiresAt]
                );
            }
        } else {
            if ($existing) {
                $this->db->execute(
                    "UPDATE employee_gcal_integrations SET access_token = ?, refresh_token = ?, expires_at = ? WHERE employee_id = ?",
                    [$accessToken, $refresh, $expiresAt, $entityId]
                );
            } else {
                $this->db->execute(
                    "INSERT INTO employee_gcal_integrations (employee_id, access_token, refresh_token, expires_at) VALUES (?, ?, ?, ?)",
                    [$entityId, $accessToken, $refreshToken, $expiresAt]
                );
            }
        }
    }

    /**
     * Retrieves stored Google Calendar integration details for an entity, refreshing token if near expiration.
     *
     * @param int    $entityId   Employee or User ID
     * @param string $entityType Entity type ('employee' or 'user')
     * @return array<string, mixed>|null Integration row array or null if not linked
     */
    public function getIntegration(int $entityId, string $entityType = 'employee'): ?array
    {
        if ($entityType === 'user') {
            $row = $this->db->fetchRow("SELECT * FROM user_gcal_integrations WHERE user_id = ?", [$entityId]);
        } else {
            $row = $this->db->fetchRow("SELECT * FROM employee_gcal_integrations WHERE employee_id = ?", [$entityId]);
        }

        if (!$row) {
            return null;
        }

        // Auto refresh if expired
        if ($row['expires_at'] < time() + 300) {
            if (!empty($row['refresh_token'])) {
                $this->client->refreshToken($row['refresh_token']);
                $newToken = $this->client->getAccessToken();
                if ($newToken) {
                    $this->saveIntegration($entityId, $newToken, $entityType);
                    $row['access_token'] = $newToken['access_token'];
                    $row['expires_at'] = time() + ($newToken['expires_in'] ?? 3600);
                }
            }
        }

        $this->client->setAccessToken($row['access_token']);
        return $row;
    }

    /**
     * Push a new or updated reservation to Google Calendar
     *
     * Creates or updates the calendar event on the target entity's primary calendar
     * and records the remote event ID mapping in the database.
     *
     * @param int                  $entityId    Employee or User ID
     * @param array<string, mixed> $reservation Reservation details (id, service_name, client_name, client_phone, start_time, end_time, date, time)
     * @param string               $entityType  Entity type ('employee' or 'user')
     * @return string|null Google Calendar Event ID or null on failure
     */
    public function pushReservation(int $entityId, array $reservation, string $entityType = 'employee'): ?string
    {
        $integration = $this->getIntegration($entityId, $entityType);
        if (!$integration) {
            return null;
        }

        $service = new Calendar($this->client);
        $calendarId = $integration['calendar_id'] ?: 'primary';

        $title = "Lavdin: " . ($reservation['service_name'] ?? 'Booking') . " - " . ($reservation['client_name'] ?? 'Client');
        $desc = "Client: " . ($reservation['client_name'] ?? '') . "\nPhone: " . ($reservation['client_phone'] ?? '');

        // Format dates correctly for Google Calendar (RFC3339)
        $startStr = $reservation['start_time'] ?? $reservation['date'] . ' ' . $reservation['time'];
        $endStr = $reservation['end_time'] ?? '';

        $tz = 'Europe/Bratislava'; // Fallback

        $start = new EventDateTime();
        $start->setDateTime(date(\DateTime::RFC3339, strtotime($startStr)));
        $start->setTimeZone($tz);

        $end = new EventDateTime();
        $end->setDateTime(date(\DateTime::RFC3339, strtotime($endStr)));
        $end->setTimeZone($tz);

        $event = new Event();
        $event->setSummary($title);
        $event->setDescription($desc);
        $event->setStart($start);
        $event->setEnd($end);

        if ($entityType === 'user') {
            $mapping = $this->db->fetchRow("SELECT google_event_id FROM user_gcal_event_mappings WHERE reservation_id = ?", [$reservation['id']]);
        } else {
            $mapping = $this->db->fetchRow("SELECT google_event_id FROM gcal_event_mappings WHERE reservation_id = ?", [$reservation['id']]);
        }

        try {
            if ($mapping) {
                // Update
                $eventId = $mapping['google_event_id'];
                $updatedEvent = $service->events->update($calendarId, $eventId, $event);
                return $updatedEvent->getId();
            } else {
                // Create
                $createdEvent = $service->events->insert($calendarId, $event);
                if ($entityType === 'user') {
                    $this->db->execute(
                        "INSERT INTO user_gcal_event_mappings (reservation_id, google_event_id, user_id) VALUES (?, ?, ?)",
                        [$reservation['id'], $createdEvent->getId(), $entityId]
                    );
                } else {
                    $this->db->execute(
                        "INSERT INTO gcal_event_mappings (reservation_id, google_event_id, employee_id) VALUES (?, ?, ?)",
                        [$reservation['id'], $createdEvent->getId(), $entityId]
                    );
                }
                return $createdEvent->getId();
            }
        } catch (\Exception $e) {
            error_log("Google Calendar push failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Delete reservation from Google Calendar
     *
     * Deletes the event from Google Calendar and removes the local mapping record.
     *
     * @param int    $entityId      Employee or User ID
     * @param int    $reservationId Internal reservation ID
     * @param string $entityType    Entity type ('employee' or 'user')
     * @return void
     */
    public function deleteReservation(int $entityId, int $reservationId, string $entityType = 'employee'): void
    {
        $integration = $this->getIntegration($entityId, $entityType);
        if (!$integration) {
            return;
        }

        if ($entityType === 'user') {
            $mapping = $this->db->fetchRow("SELECT google_event_id FROM user_gcal_event_mappings WHERE reservation_id = ?", [$reservationId]);
        } else {
            $mapping = $this->db->fetchRow("SELECT google_event_id FROM gcal_event_mappings WHERE reservation_id = ?", [$reservationId]);
        }

        if (!$mapping) {
            return;
        }

        $service = new Calendar($this->client);
        $calendarId = $integration['calendar_id'] ?: 'primary';

        try {
            $service->events->delete($calendarId, $mapping['google_event_id']);
            if ($entityType === 'user') {
                $this->db->execute("DELETE FROM user_gcal_event_mappings WHERE reservation_id = ?", [$reservationId]);
            } else {
                $this->db->execute("DELETE FROM gcal_event_mappings WHERE reservation_id = ?", [$reservationId]);
            }
        } catch (\Exception $e) {
            error_log("Google Calendar delete failed: " . $e->getMessage());
        }
    }

    /**
     * Get busy time ranges from Google Calendar for a specific date
     * (Typically only used for employees, but signature supports entityType just in case)
     *
     * Queries Google FreeBusy API between 00:00:00 and 23:59:59 on the specified date,
     * caching the result in-memory for the current request.
     *
     * @param int    $entityId   Employee or User ID
     * @param string $date       Date string in Y-m-d format
     * @param string $entityType Entity type ('employee' or 'user')
     * @return array<int, array{start: string, end: string}> List of busy time slots with start and end datetime strings
     */
    public function getBusyTimeRanges(int $entityId, string $date, string $entityType = 'employee'): array
    {
        $cacheKey = "{$entityType}:{$entityId}:{$date}";
        if (isset(self::$busyRangesCache[$cacheKey])) {
            return self::$busyRangesCache[$cacheKey];
        }

        $integration = $this->getIntegration($entityId, $entityType);
        if (!$integration) {
            self::$busyRangesCache[$cacheKey] = [];
            return [];
        }

        $service = new Calendar($this->client);
        $calendarId = $integration['calendar_id'] ?: 'primary';

        $tz = 'Europe/Bratislava';

        $timeMin = date(\DateTime::RFC3339, strtotime("$date 00:00:00"));
        $timeMax = date(\DateTime::RFC3339, strtotime("$date 23:59:59"));

        $freebusyReq = new \Google\Service\Calendar\FreeBusyRequest();
        $freebusyReq->setTimeMin($timeMin);
        $freebusyReq->setTimeMax($timeMax);
        $freebusyReq->setTimeZone($tz);

        $item = new \Google\Service\Calendar\FreeBusyRequestItem();
        $item->setId($calendarId);
        $freebusyReq->setItems([$item]);

        try {
            $freebusyRes = $service->freebusy->query($freebusyReq);
            $calendars = $freebusyRes->getCalendars();

            if (isset($calendars[$calendarId])) {
                $busySlots = $calendars[$calendarId]->getBusy();
                $busyRanges = [];
                foreach ($busySlots as $slot) {
                    $busyRanges[] = [
                        'start' => date('Y-m-d H:i:s', strtotime($slot->getStart())),
                        'end' => date('Y-m-d H:i:s', strtotime($slot->getEnd()))
                    ];
                }
                self::$busyRangesCache[$cacheKey] = $busyRanges;
                return $busyRanges;
            }
        } catch (\Exception $e) {
            error_log("Google Calendar freebusy failed: " . $e->getMessage());
        }

        self::$busyRangesCache[$cacheKey] = [];
        return [];
    }
}
