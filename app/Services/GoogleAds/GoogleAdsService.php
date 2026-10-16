<?php

/**
 * Lavdin Platform - Google Ads Core Integration Service
 *
 * @package   App\Services\GoogleAds
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\GoogleAds\GoogleAdsCampaignService
 *   - App\Services\GoogleAds\GoogleAdsAudienceService
 *   - App\Services\GoogleAds\GoogleAdsConversionService
 *   - App\Services\GoogleAds\GoogleAdsReportingService
 * - Downstream Dependencies:
 *   - Google Ads API v25 SDK: OAuth2TokenBuilder, GoogleAdsClientBuilder, GoogleAdsClient
 *   - Global env() helper: GOOGLE_ADS_DEVELOPER_TOKEN, GOOGLE_ADS_CLIENT_ID, GOOGLE_ADS_CLIENT_SECRET, GOOGLE_ADS_REFRESH_TOKEN, GOOGLE_ADS_LOGIN_CUSTOMER_ID, GOOGLE_ADS_CUSTOMER_ID
 * - Database Tables:
 *   - None directly accessed (infrastructure credential factory)
 */

namespace App\Services\GoogleAds;

use Google\Ads\GoogleAds\Lib\OAuth2TokenBuilder;
use Google\Ads\GoogleAds\Lib\V25\GoogleAdsClient;
use Google\Ads\GoogleAds\Lib\V25\GoogleAdsClientBuilder;
use Exception;

/**
 * Service to manage Google Ads API integrations.
 *
 * Serves as the central factory configuring and instantiating authenticated GoogleAdsClient instances
 * using OAuth2 credentials and developer tokens.
 */
class GoogleAdsService
{
    /**
     * Cached GoogleAdsClient instance.
     *
     * @var GoogleAdsClient|null
     */
    private ?GoogleAdsClient $client = null;

    /**
     * Get the authenticated Google Ads Client.
     *
     * Validates required environment variables and constructs client with OAuth credentials.
     *
     * @return GoogleAdsClient
     * @throws Exception If required environment variables are missing.
     */
    public function getClient(): GoogleAdsClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        // Check if environment variables are set
        $developerToken = env('GOOGLE_ADS_DEVELOPER_TOKEN');
        $clientId = env('GOOGLE_ADS_CLIENT_ID');
        $clientSecret = env('GOOGLE_ADS_CLIENT_SECRET');
        $refreshToken = env('GOOGLE_ADS_REFRESH_TOKEN');
        $loginCustomerId = env('GOOGLE_ADS_LOGIN_CUSTOMER_ID'); // Optional for MCC

        if (!$developerToken || !$clientId || !$clientSecret || !$refreshToken) {
            throw new Exception("Missing one or more Google Ads API credentials in .env");
        }

        $oAuth2Credential = (new OAuth2TokenBuilder())
            ->withClientId($clientId)
            ->withClientSecret($clientSecret)
            ->withRefreshToken($refreshToken)
            ->build();

        $builder = (new GoogleAdsClientBuilder())
            ->withOAuth2Credential($oAuth2Credential)
            ->withDeveloperToken($developerToken);

        if ($loginCustomerId) {
            $cleanId = (int) str_replace('-', '', $loginCustomerId);
            $builder->withLoginCustomerId($cleanId);
        }

        $this->client = $builder->build();

        return $this->client;
    }

    /**
     * Get the base customer ID from env and format it (strip hyphens).
     * @return string|null
     */
    public function getBaseCustomerId(): ?string
    {
        $id = env('GOOGLE_ADS_CUSTOMER_ID');
        return $id ? $this->formatCustomerId($id) : null;
    }

    /**
     * Format a customer ID by removing any hyphens.
     * @param string $customerId
     * @return string
     */
    public function formatCustomerId(string $customerId): string
    {
        return str_replace('-', '', $customerId);
    }
}
