<?php

use App\Core\Classes\Database;
use App\Services\GoogleAds\GoogleAdsReportingService;
use App\Services\GoogleAds\GoogleAdsService;

/**
 * Cron: Sync Google Ads Metrics
 * Fetches clicks, impressions, and cost for active campaigns.
 * Syncs the last 30 days of data for all non-removed campaigns.
 * Intended to be run daily.
 */

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
    require_once dirname(__DIR__, 2) . '/app/Core/Config.php';
    \Config::boot();
    require_once dirname(__DIR__, 2) . '/app/Core/Classes/Database.php';
    require_once dirname(__DIR__, 3) . '/vendor/autoload.php';
}

try {
    $db = Database::getInstance();
    $service = new GoogleAdsService();
    $reporting = new GoogleAdsReportingService($service);

    // Fetch all non-removed campaigns (ENABLED + PAUSED to keep historical data)
    $campaigns = $db->fetchAll("SELECT * FROM google_ads_campaigns WHERE status != 'REMOVED'");

    if (empty($campaigns)) {
        echo "No campaigns to sync.\n";
        return;
    }

    // Sync last 30 days of data to catch any gaps
    $startDate = date('Y-m-d', strtotime('-30 days'));
    $endDate = date('Y-m-d', strtotime('-1 day')); // Yesterday (today still accumulating)

    foreach ($campaigns as $campaign) {
        $campaignId = $campaign['campaign_id'];

        echo "Fetching metrics for campaign {$campaignId} ({$startDate} to {$endDate})...\n";

        $metrics = $reporting->getCampaignMetrics($campaignId, $startDate, $endDate);

        if (!empty($metrics)) {
            foreach ($metrics as $date => $data) {
                $db->execute("
                    INSERT INTO google_ads_metrics (campaign_id, date, clicks, impressions, cost_micros, conversions)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                        clicks = VALUES(clicks), 
                        impressions = VALUES(impressions), 
                        cost_micros = VALUES(cost_micros), 
                        conversions = VALUES(conversions)
                ", [
                    $campaignId,
                    $date,
                    $data['clicks'],
                    $data['impressions'],
                    $data['cost_micros'],
                    $data['conversions']
                ]);
            }
            $dayCount = count($metrics);
            echo "Synced campaign {$campaignId}: {$dayCount} days of data.\n";
        } else {
            echo "No data found for campaign {$campaignId} in the date range.\n";
        }
    }

    echo "Sync complete.\n";

} catch (\Throwable $e) {
    error_log("Google Ads Metrics Sync Cron Error: " . $e->getMessage());
    echo "Error: " . $e->getMessage() . "\n";
}
