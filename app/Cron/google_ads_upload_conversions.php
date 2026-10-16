<?php

use App\Core\Classes\Database;
use App\Services\GoogleAds\GoogleAdsService;
use App\Services\GoogleAds\GoogleAdsConversionService;

/**
 * Cron: Upload Google Ads Conversions
 * Pushes offline conversions to Google Ads API.
 * Intended to be run periodically (e.g. hourly).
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
    $conversionService = new GoogleAdsConversionService($service);

    // Fetch pending conversions
    $conversions = $db->fetchAll("SELECT * FROM google_ads_conversions WHERE status = 'pending' LIMIT 50");

    if (empty($conversions)) {
        echo "No pending conversions to upload.\n";
        return;
    }

    echo "Uploading " . count($conversions) . " conversions...\n";

    foreach ($conversions as $conv) {
        // Here we assume conversion_name maps to the Action ID or we fetch the action ID from DB.
        // For this implementation, we assume `conversion_name` stores the actual Google Ads Conversion Action ID
        // (e.g., "123456789") that we configured when setting up the account.
        $actionId = $conv['conversion_name'];
        $gclid = $conv['gclid'];

        // Format datetime to yyyy-mm-dd hh:mm:ss+|-hh:mm as required by Google Ads
        $dateTimeStr = date('Y-m-d H:i:sP', strtotime($conv['conversion_time']));

        $success = $conversionService->uploadClickConversion(
            $actionId,
            $gclid,
            $dateTimeStr,
            (float) $conv['conversion_value'],
            $conv['currency_code']
        );

        if ($success) {
            $db->execute("UPDATE google_ads_conversions SET status = 'synced' WHERE id = ?", [$conv['id']]);
            echo "Successfully uploaded conversion ID: {$conv['id']}\n";
        } else {
            $db->execute("UPDATE google_ads_conversions SET status = 'failed' WHERE id = ?", [$conv['id']]);
            echo "Failed to upload conversion ID: {$conv['id']}\n";
        }
    }

} catch (\Throwable $e) {
    error_log("Google Ads Conversion Cron Error: " . $e->getMessage());
    echo "Error: " . $e->getMessage() . "\n";
}
