<?php

/**
 * Lavdin Platform - Google Ads Performance Reporting Service
 *
 * @package   App\Services\GoogleAds
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Admin\MarketingController: Campaign performance graphs and summary stats
 *   - App\Cron\GoogleAdsSyncCron: Daily metrics synchronization into database
 * - Downstream Dependencies:
 *   - Google Ads API v25 SDK: GoogleAdsServiceClient, SearchGoogleAdsRequest
 *   - App\Services\GoogleAds\GoogleAdsService: Authenticated client provider
 * - Database Tables:
 *   - None directly accessed (metrics cached into campaign tables by callers)
 */

namespace App\Services\GoogleAds;

use Exception;

namespace App\Services\GoogleAds;

use Google\Ads\GoogleAds\Lib\V25\GoogleAdsClient;
use Google\ApiCore\ApiException;

/**
 * Service managing performance reporting and analytics extraction from Google Ads.
 *
 * Executes Google Ads Query Language (GAQL) queries with built-in exponential backoff
 * and retry logic for transient API and networking failures (HTTP 500/502/503, gRPC codes 13/14).
 */
class GoogleAdsReportingService
{
    /**
     * Authenticated Google Ads client.
     *
     * @var GoogleAdsClient
     */
    private GoogleAdsClient $client;

    /**
     * Target Google Ads Customer ID.
     *
     * @var string
     */
    private string $customerId;

    /**
     * GoogleAdsReportingService constructor.
     *
     * @param GoogleAdsService $service    Base Google Ads client factory service
     * @param string|null      $customerId Optional customer account ID override
     * @throws Exception If customer ID is missing
     */
    public function __construct(GoogleAdsService $service, ?string $customerId = null)
    {
        $this->client = $service->getClient();
        $this->customerId = $customerId ?? $service->getBaseCustomerId();

        if (!$this->customerId) {
            throw new \Exception("Customer ID is required for GoogleAdsReportingService.");
        }
    }

    /**
     * Fetches daily metrics for a specific campaign over a date range.
     *
     * Queries daily clicks, impressions, cost in micros, and conversions using GAQL.
     * Implements up to 3 retry attempts with exponential backoff for transient failures.
     *
     * @param string $campaignId The Google Ads Campaign ID.
     * @param string $startDate Format YYYY-MM-DD
     * @param string $endDate Format YYYY-MM-DD
     * @return array Array of metrics keyed by date.
     */
    public function getCampaignMetrics(string $campaignId, string $startDate, string $endDate): array
    {
        $googleAdsServiceClient = $this->client->getGoogleAdsServiceClient();

        // GAQL Query
        $query = "
            SELECT 
                segments.date,
                metrics.clicks, 
                metrics.impressions, 
                metrics.cost_micros, 
                metrics.conversions 
            FROM campaign 
            WHERE campaign.id = {$campaignId} 
              AND segments.date >= '{$startDate}' 
              AND segments.date <= '{$endDate}'
            ORDER BY segments.date ASC
        ";

        $metrics = [];
        $maxRetries = 3;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                // Issue a search request.
                $request = (new \Google\Ads\GoogleAds\V25\Services\SearchGoogleAdsRequest())
                    ->setCustomerId($this->customerId)
                    ->setQuery($query);
                $response = $googleAdsServiceClient->search($request);

                // Iterate over all rows in all pages.
                foreach ($response->iterateAllElements() as $googleAdsRow) {
                    $date = $googleAdsRow->getSegments()->getDate();
                    $clicks = $googleAdsRow->getMetrics()->getClicks();
                    $impressions = $googleAdsRow->getMetrics()->getImpressions();
                    $costMicros = $googleAdsRow->getMetrics()->getCostMicros();
                    $conversions = $googleAdsRow->getMetrics()->getConversions();

                    $metrics[$date] = [
                        'clicks' => $clicks,
                        'impressions' => $impressions,
                        'cost_micros' => $costMicros,
                        'conversions' => $conversions
                    ];
                }

                // Break out of retry loop on success
                break;
            } catch (ApiException $e) {
                $attempt++;
                $isTransient = false;

                // Parse message to see if it's a transient code like 13 (INTERNAL) or 14 (UNAVAILABLE)
                $messageJson = json_decode($e->getMessage(), true);
                if ($messageJson && isset($messageJson['code']) && in_array($messageJson['code'], [13, 14])) {
                    $isTransient = true;
                }

                if ($isTransient && $attempt < $maxRetries) {
                    // Exponential backoff
                    sleep(pow(2, $attempt - 1));
                    continue;
                }

                error_log("Google Ads API Exception (Reporting): " . $e->getMessage());
                break;
            } catch (\Exception $e) {
                $attempt++;
                $msg = $e->getMessage();

                // Retry on transient HTTP/OAuth errors
                $isTransient = strpos($msg, '500 Internal Server Error') !== false ||
                               strpos($msg, 'internal_failure') !== false ||
                               strpos($msg, '502 Bad Gateway') !== false ||
                               strpos($msg, '503 Service Unavailable') !== false;

                if ($isTransient && $attempt < $maxRetries) {
                    sleep(pow(2, $attempt - 1));
                    continue;
                }

                error_log("Google Ads Reporting Error: " . $msg);
                break;
            }
        }

        return $metrics;
    }
}
