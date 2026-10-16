<?php

declare(strict_types=1);

/**
 * File: app/Models/Analytics.php
 * Role: Domain Model - Web Analytics, Event Telemetry, and Session Tracking
 *
 * Description:
 * Data access and domain model managing visitor telemetry, page impression lifecycles,
 * client engagement heartbeats, and custom interaction events across tenant storefronts.
 * Implements concurrent upsert safeguards and fallback insertion heuristics for beacon endpoints.
 *
 * Upstream Callers:
 *   - App\Controllers\Api\ApiAnalyticsController (telemetry beacon and event capture endpoints)
 *   - App\Controllers\Admin\AdminAnalyticsController (merchant visitor traffic dashboards)
 *   - App\Controllers\Superadmin\SuperadminAnalyticsController (platform-wide telemetry reports)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `analytics_events` (fine-grained interaction events, categories, and labels)
 *   - `page_analytics` (session pageviews, durations, exit destinations, UTM tags, click maps)
 */

namespace App\Models;

use App\Core\Classes\Database;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class Analytics
 *
 * Static persistence interface recording web analytics events, pageview entries,
 * exit durations, UTM attribution data, and beacon heartbeats.
 */
class Analytics
{
    /**
     * Record a custom interaction or conversion event.
     *
     * Persists telemetry events such as button clicks, checkout initiations, or category filters
     * into the `analytics_events` table with associated session and user identifiers.
     *
     * @param array<string, mixed> $data Event attributes (session_id, company_id, user_id, event_category, event_action, event_label, event_value, page_url, ip_address, user_agent)
     * @return bool True on successful insert, false on failure
     */
    public static function trackEvent(array $data): bool
    {
        $db = Database::getInstance();
        // Insert event record into analytics_events table
        return $db->execute(
            "INSERT INTO analytics_events 
            (session_id, company_id, user_id, event_category, event_action, event_label, event_value, page_url, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['session_id'],
                $data['company_id'],
                $data['user_id'],
                $data['event_category'],
                $data['event_action'],
                $data['event_label'],
                $data['event_value'],
                $data['page_url'],
                $data['ip_address'],
                $data['user_agent']
            ]
        ) !== false;
    }

    /**
     * Record a pageview entry or update an existing page view record.
     *
     * Checks if the page view record already exists. If not, attempts to insert a new row
     * with entry timestamp NOW(). If insertion collides due to concurrency, gracefully falls back
     * to updating the exit timestamp and user ID.
     *
     * @param array<string, mixed> $data Pageview payload (page_view_id, session_id, company_id, user_id, page_url, page_title, referrer, duration, ip_address, user_agent, clicks_data, utm_source, utm_medium, utm_campaign)
     * @return bool Always returns true on handled completion
     */
    public static function trackEnter(array $data): bool
    {
        $db = Database::getInstance();
        // Check if page view record is already present in page_analytics
        $exists = $db->fetchValue("SELECT COUNT(*) FROM page_analytics WHERE page_view_id = ?", [$data['page_view_id']]);

        if (!$exists) {
            try {
                // Insert initial pageview entry record with current timestamp
                $db->execute(
                    "INSERT INTO page_analytics 
                    (page_view_id, session_id, company_id, user_id, page_url, page_title, referrer, entry_time, exit_time, duration, ip_address, user_agent, clicks_data, utm_source, utm_medium, utm_campaign) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $data['page_view_id'],
                        $data['session_id'],
                        $data['company_id'],
                        $data['user_id'],
                        $data['page_url'],
                        $data['page_title'],
                        $data['referrer'],
                        $data['duration'],
                        $data['ip_address'],
                        $data['user_agent'],
                        $data['clicks_data'],
                        $data['utm_source'],
                        $data['utm_medium'],
                        $data['utm_campaign']
                    ]
                );
            } catch (\Throwable $e) {
                // Concurrent insert fallback
                $db->execute(
                    "UPDATE page_analytics SET exit_time = NOW(), user_id = COALESCE(user_id, ?) WHERE page_view_id = ?",
                    [$data['user_id'], $data['page_view_id']]
                );
            }
        } else {
            // Record exists; update exit time and associate user_id if newly authenticated
            $db->execute(
                "UPDATE page_analytics SET exit_time = NOW(), user_id = COALESCE(user_id, ?) WHERE page_view_id = ?",
                [$data['user_id'], $data['page_view_id']]
            );
        }
        return true;
    }

    /**
     * Record a pageview exit event when the user navigates away or closes the tab.
     *
     * Captures total session duration, recorded click heatmap coordinates, and outbound destination URL.
     * If the entry record was not registered previously (e.g. adblocker timing), performs a fallback insert.
     *
     * @param array<string, mixed> $data Exit payload (page_view_id, duration, clicks_data, exit_destination, user_id, etc.)
     * @return bool Always returns true on handled execution
     */
    public static function trackExit(array $data): bool
    {
        $db = Database::getInstance();
        $exists = $db->fetchValue("SELECT COUNT(*) FROM page_analytics WHERE page_view_id = ?", [$data['page_view_id']]);

        if ($exists) {
            // Update existing record with final exit metrics
            $db->execute(
                "UPDATE page_analytics SET 
                    exit_time = NOW(), 
                    duration = ?, 
                    clicks_data = ?, 
                    exit_destination = ?, 
                    user_id = COALESCE(user_id, ?) 
                WHERE page_view_id = ?",
                [$data['duration'], $data['clicks_data'], $data['exit_destination'], $data['user_id'], $data['page_view_id']]
            );
        } else {
            // Entry was missed; insert synthetic record using DATE_SUB duration
            self::fallbackInsert($db, $data);
        }
        return true;
    }

    /**
     * Process periodic client-side activity heartbeat to record ongoing engagement.
     *
     * Periodically updates duration and clicks without closing the session.
     *
     * @param array<string, mixed> $data Heartbeat payload (page_view_id, duration, clicks_data, user_id)
     * @return bool Always returns true
     */
    public static function trackHeartbeat(array $data): bool
    {
        $db = Database::getInstance();
        $exists = $db->fetchValue("SELECT COUNT(*) FROM page_analytics WHERE page_view_id = ?", [$data['page_view_id']]);

        if ($exists) {
            // Refresh exit time and cumulative duration
            $db->execute(
                "UPDATE page_analytics SET 
                    exit_time = NOW(), 
                    duration = ?, 
                    clicks_data = ?, 
                    user_id = COALESCE(user_id, ?) 
                WHERE page_view_id = ?",
                [$data['duration'], $data['clicks_data'], $data['user_id'], $data['page_view_id']]
            );
        } else {
            // Execute fallback insert if heartbeat arrived before enter record
            self::fallbackInsert($db, $data);
        }
        return true;
    }

    /**
     * Fallback insert mechanism when exit or heartbeat arrives before entry.
     *
     * Computes entry time by subtracting duration seconds from NOW().
     *
     * @param Database $db Active database instance
     * @param array<string, mixed> $data Telemetry payload
     * @return void
     */
    private static function fallbackInsert(Database $db, array $data): void
    {
        try {
            // Insert synthetic row calculating entry_time retrospectively
            $db->execute(
                "INSERT INTO page_analytics 
                (page_view_id, session_id, company_id, user_id, page_url, page_title, referrer, entry_time, exit_time, duration, exit_destination, clicks_data, ip_address, user_agent, utm_source, utm_medium, utm_campaign) 
                VALUES (?, ?, ?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? SECOND), NOW(), ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $data['page_view_id'],
                    $data['session_id'],
                    $data['company_id'],
                    $data['user_id'],
                    $data['page_url'],
                    $data['page_title'],
                    $data['referrer'],
                    $data['duration'],
                    $data['duration'],
                    $data['exit_destination'],
                    $data['clicks_data'],
                    $data['ip_address'],
                    $data['user_agent'],
                    $data['utm_source'],
                    $data['utm_medium'],
                    $data['utm_campaign']
                ]
            );
        } catch (\Throwable $e) {
            error_log("[Silent Catch in " . __FILE__ . ":" . __LINE__ . "] " . $e->getMessage());
        }
    }
}
