<?php

/**
 * Lavdin Platform - Google Ads Conversion Tracking Service
 *
 * @package   App\Services\GoogleAds
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\Reservation\ReservationService (uploading offline purchase conversions upon order completion)
 *   - App\Services\Payment\StripeService (confirming paid checkout conversions with GCLID attribution)
 * - Downstream Dependencies:
 *   - Google Ads API v25 SDK (ConversionUploadServiceClient, ClickConversion, UploadClickConversionsRequest)
 *   - App\Services\GoogleAds\GoogleAdsService: Factory for authenticated API client
 * - Database Tables:
 *   - None directly accessed (GCLIDs tracked in orders / sessions)
 */

namespace App\Services\GoogleAds;

use Exception;
use DateTime;

namespace App\Services\GoogleAds;

use Google\Ads\GoogleAds\Lib\V25\GoogleAdsClient;
use Google\Ads\GoogleAds\V25\Services\ClickConversion;
use Google\Ads\GoogleAds\V25\Services\UploadClickConversionsRequest;
use Google\ApiCore\ApiException;

/**
 * Service managing offline click conversion uploads to Google Ads.
 *
 * Transmits confirmed transactions with corresponding Google Click IDs (GCLID),
 * conversion timestamp, monetary value, and currency code back to Google Ads for ROAS tracking.
 */
class GoogleAdsConversionService
{
    /**
     * Authenticated Google Ads client.
     *
     * @var GoogleAdsClient
     */
    private GoogleAdsClient $client;

    /**
     * Target Google Ads Customer Account ID.
     *
     * @var string
     */
    private string $customerId;

    /**
     * GoogleAdsConversionService constructor.
     *
     * @param GoogleAdsService $service    Base Google Ads client factory service
     * @param string|null      $customerId Optional customer ID override
     * @throws Exception If customer ID is missing
     */
    public function __construct(GoogleAdsService $service, string $customerId = null)
    {
        $this->client = $service->getClient();
        $this->customerId = $customerId ?? $service->getBaseCustomerId();

        if (!$this->customerId) {
            throw new \Exception("Customer ID is required for GoogleAdsConversionService.");
        }
    }

    /**
     * Uploads an offline click conversion using GCLID.
     *
     * Builds a ClickConversion instance linking the conversion action resource name
     * with the recorded click ID, timestamp, and monetary value, uploading it via
     * ConversionUploadServiceClient with partial failure handling enabled.
     *
     * @param string $conversionActionId The ID of the conversion action in Google Ads
     * @param string $gclid The Google Click ID from the URL
     * @param string $conversionDateTime Format YYYY-MM-DD HH:MM:SS+HH:MM
     * @param float $conversionValue The value of the conversion
     * @param string $currencyCode E.g. 'EUR'
     * @return bool True if successful, False otherwise.
     */
    public function uploadClickConversion(
        string $conversionActionId,
        string $gclid,
        string $conversionDateTime,
        float $conversionValue,
        string $currencyCode = 'EUR'
    ): bool {
        $conversionUploadServiceClient = $this->client->getConversionUploadServiceClient();

        // The conversion action resource name
        $conversionActionResourceName = "customers/{$this->customerId}/conversionActions/{$conversionActionId}";

        $clickConversion = new ClickConversion([
            'conversion_action' => $conversionActionResourceName,
            'gclid' => $gclid,
            'conversion_date_time' => $conversionDateTime,
            'conversion_value' => $conversionValue,
            'currency_code' => $currencyCode
        ]);

        $request = new UploadClickConversionsRequest([
            'customer_id' => $this->customerId,
            'conversions' => [$clickConversion],
            'partial_failure' => true
        ]);

        try {
            $response = $conversionUploadServiceClient->uploadClickConversions($request);

            if ($response->hasPartialFailureError()) {
                error_log("Google Ads Conversion Partial Failure: " . $response->getPartialFailureError()->getMessage());
                return false;
            }

            return true;

        } catch (ApiException $e) {
            error_log("Google Ads API Exception (Conversion Upload): " . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            error_log("Google Ads Conversion Error: " . $e->getMessage());
            return false;
        }
    }
}
