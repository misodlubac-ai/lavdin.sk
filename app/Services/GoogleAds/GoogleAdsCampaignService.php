<?php

/**
 * Lavdin Platform - Google Ads Campaign Management Service
 *
 * @package   App\Services\GoogleAds
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Admin\MarketingController: Campaign creation, status toggles, metrics dashboard
 *   - App\Cron\GoogleAdsSyncCron: Periodic status and spend synchronization
 * - Downstream Dependencies:
 *   - Google Ads API v25 SDK:
 *     - Services: CampaignServiceClient, CampaignBudgetServiceClient, AdGroupServiceClient,
 *       AdGroupAdServiceClient, CampaignCriterionServiceClient, AdGroupCriterionServiceClient, GoogleAdsServiceClient
 *     - Entities: Campaign, CampaignBudget, AdGroup, ResponsiveSearchAd, KeywordInfo
 *   - App\Core\Classes\Database: Local DB persistence for campaign statuses
 * - Database Tables:
 *   - google_ads_campaigns: Reads campaign IDs; updates status ('ENABLED', 'PAUSED', 'REMOVED')
 */

namespace App\Services\GoogleAds;

use Exception;
use App\Core\Classes\Database;
use Google\Ads\GoogleAds\Lib\V25\GoogleAdsClient;
use Google\Ads\GoogleAds\V25\Common\AdTextAsset;
use Google\Ads\GoogleAds\V25\Common\KeywordInfo;
use Google\Ads\GoogleAds\V25\Common\LanguageInfo;
use Google\Ads\GoogleAds\V25\Common\LocationInfo;
use Google\Ads\GoogleAds\V25\Common\ResponsiveSearchAdInfo;
use Google\Ads\GoogleAds\V25\Enums\AdGroupAdStatusEnum\AdGroupAdStatus;
use Google\Ads\GoogleAds\V25\Enums\AdGroupCriterionStatusEnum\AdGroupCriterionStatus;
use Google\Ads\GoogleAds\V25\Enums\AdGroupStatusEnum\AdGroupStatus;
use Google\Ads\GoogleAds\V25\Enums\AdGroupTypeEnum\AdGroupType;
use Google\Ads\GoogleAds\V25\Enums\AdvertisingChannelTypeEnum\AdvertisingChannelType;
use Google\Ads\GoogleAds\V25\Enums\BudgetDeliveryMethodEnum\BudgetDeliveryMethod;
use Google\Ads\GoogleAds\V25\Enums\CampaignStatusEnum\CampaignStatus;
use Google\Ads\GoogleAds\V25\Enums\EuPoliticalAdvertisingStatusEnum\EuPoliticalAdvertisingStatus;
use Google\Ads\GoogleAds\V25\Enums\KeywordMatchTypeEnum\KeywordMatchType;
use Google\Ads\GoogleAds\V25\Resources\Ad;
use Google\Ads\GoogleAds\V25\Resources\AdGroup;
use Google\Ads\GoogleAds\V25\Resources\AdGroupAd;
use Google\Ads\GoogleAds\V25\Resources\AdGroupCriterion;
use Google\Ads\GoogleAds\V25\Resources\Campaign;
use Google\Ads\GoogleAds\V25\Resources\CampaignBudget;
use Google\Ads\GoogleAds\V25\Resources\CampaignCriterion;
use Google\Ads\GoogleAds\V25\Services\AdGroupAdOperation;
use Google\Ads\GoogleAds\V25\Services\AdGroupCriterionOperation;
use Google\Ads\GoogleAds\V25\Services\AdGroupOperation;
use Google\Ads\GoogleAds\V25\Services\CampaignBudgetOperation;
use Google\Ads\GoogleAds\V25\Services\CampaignCriterionOperation;
use Google\Ads\GoogleAds\V25\Services\CampaignOperation;
use Google\Ads\GoogleAds\V25\Services\MutateAdGroupAdsRequest;
use Google\Ads\GoogleAds\V25\Services\MutateAdGroupCriteriaRequest;
use Google\Ads\GoogleAds\V25\Services\MutateAdGroupsRequest;
use Google\Ads\GoogleAds\V25\Services\MutateCampaignBudgetsRequest;
use Google\Ads\GoogleAds\V25\Services\MutateCampaignCriteriaRequest;
use Google\Ads\GoogleAds\V25\Services\MutateCampaignsRequest;

/**
 * Service managing Google Ads Search campaigns, budgets, ad groups, responsive search ads, and keywords.
 *
 * Automates end-to-end campaign creation adhering to Google Ads v25 API requirements,
 * including geo-targeting (Slovakia), language restrictions, negative keyword exclusions,
 * Responsive Search Ad generation, and bi-directional status synchronization.
 */
class GoogleAdsCampaignService
{
    /**
     * Authenticated Google Ads Client instance.
     *
     * @var GoogleAdsClient
     */
    private GoogleAdsClient $client;

    /**
     * Google Ads Customer ID without dashes.
     *
     * @var string
     */
    private string $customerId;

    /**
     * GoogleAdsCampaignService constructor.
     *
     * @param GoogleAdsService $service    Base Google Ads client factory service
     * @param string|null      $customerId Optional Google Ads customer ID override
     * @throws Exception If customer ID cannot be resolved
     */
    public function __construct(GoogleAdsService $service, ?string $customerId = null)
    {
        $this->client = $service->getClient();
        $this->customerId = $customerId ?? $service->getBaseCustomerId();

        if (!$this->customerId) {
            throw new \Exception("Customer ID is required for GoogleAdsCampaignService.");
        }
    }

    /**
     * Creates a new Search campaign for a company.
     *
     * Executes the full provisioning pipeline:
     * 1. Creates daily campaign budget (in micros).
     * 2. Creates Search campaign entity (paused by default).
     * 3. Configures geographic targeting (Slovakia) and language (Slovak).
     * 4. Adds default negative keywords (free, cheap, discounts).
     * 5. Creates standard Search AdGroup.
     * 6. Generates Responsive Search Ad with rotating headlines and descriptions.
     * 7. Configures EXACT and PHRASE keyword match types.
     *
     * @param string $campaignName       Name for the campaign
     * @param int    $dailyBudgetMicros  Daily budget in micros (e.g. 5,000,000 = 5.00 EUR)
     * @param string $keywordsRaw        Comma-separated keywords
     * @param string $finalUrl           Landing page destination URL
     * @return string|null The created Campaign ID, or null on failure.
     * @throws Exception On Google Ads API mutation failure
     */
    public function createCampaign(string $campaignName, int $dailyBudgetMicros = 5000000, string $keywordsRaw = '', string $finalUrl = 'https://lavdin.sk'): ?string
    {
        try {
            // Step 1: Create Budget
            $budgetResourceName = $this->createBudget($campaignName, $dailyBudgetMicros);
            // Step 2: Create Campaign Entity
            $campaignResourceName = $this->createCampaignEntity($campaignName, $budgetResourceName);

            // Step 3: Location and Language Criteria
            $this->createCampaignTargeting($campaignResourceName);
            // Step 4: Exclude unwanted search terms
            $this->createNegativeKeywords($campaignResourceName);

            // Extract numeric campaign ID from resource name
            $parts = explode('/', $campaignResourceName);
            $campaignId = end($parts);

            // Step 5: Create Ad Group
            $adGroupResourceName = $this->createAdGroup($campaignName, $campaignResourceName);
            // Step 6: Create RSA Ad
            $this->createResponsiveSearchAd($campaignName, $adGroupResourceName, $keywordsRaw, $finalUrl);

            // Step 7: Create Bidded Keywords
            if (!empty(trim($keywordsRaw))) {
                $this->createKeywords($keywordsRaw, $adGroupResourceName);
            }

            return $campaignId;
        } catch (\Throwable $e) {
            throw new \Exception("Error on line " . $e->getLine() . " in " . basename($e->getFile()) . ": " . $e->getMessage());
        }
    }

    /**
     * Creates a standard CampaignBudget resource in Google Ads.
     *
     * @param string $campaignName      Associated campaign label
     * @param int    $dailyBudgetMicros Budget amount in micros (currency * 1,000,000)
     * @return string Resource name of newly created budget
     */
    private function createBudget(string $campaignName, int $dailyBudgetMicros): string
    {
        $budgetServiceClient = $this->client->getCampaignBudgetServiceClient();

        $budget = new CampaignBudget();
        $budget->setName("Budget for $campaignName #" . uniqid());
        $budget->setDeliveryMethod(BudgetDeliveryMethod::STANDARD);
        $budget->setAmountMicros($dailyBudgetMicros);

        $budgetOperation = new CampaignBudgetOperation();
        $budgetOperation->setCreate($budget);

        $budgetRequest = new MutateCampaignBudgetsRequest();
        $budgetRequest->setCustomerId($this->customerId);
        $budgetRequest->setOperations([$budgetOperation]);

        $budgetResponse = $budgetServiceClient->mutateCampaignBudgets($budgetRequest);
        return $budgetResponse->getResults()[0]->getResourceName();
    }

    /**
     * Creates a Campaign entity configured for Google Search network with Manual CPC.
     *
     * @param string $campaignName       Unique campaign display name
     * @param string $budgetResourceName Associated budget resource name
     * @return string Resource name of newly created campaign
     */
    private function createCampaignEntity(string $campaignName, string $budgetResourceName): string
    {
        $campaignServiceClient = $this->client->getCampaignServiceClient();

        $campaign = new Campaign();
        $campaign->setName($campaignName);
        $campaign->setAdvertisingChannelType(AdvertisingChannelType::SEARCH);
        $campaign->setStatus(CampaignStatus::PAUSED);
        $campaign->setCampaignBudget($budgetResourceName);
        $campaign->setContainsEuPoliticalAdvertising(EuPoliticalAdvertisingStatus::DOES_NOT_CONTAIN_EU_POLITICAL_ADVERTISING);

        // Target Google Search and Search Network partners only
        $networkSettings = new \Google\Ads\GoogleAds\V25\Resources\Campaign\NetworkSettings();
        $networkSettings->setTargetGoogleSearch(true);
        $networkSettings->setTargetSearchNetwork(true);
        $networkSettings->setTargetContentNetwork(false);
        $networkSettings->setTargetPartnerSearchNetwork(false);
        $campaign->setNetworkSettings($networkSettings);

        $manualCpc = new \Google\Ads\GoogleAds\V25\Common\ManualCpc();
        $campaign->setManualCpc($manualCpc);

        $campaignOperation = new CampaignOperation();
        $campaignOperation->setCreate($campaign);

        $campaignRequest = new MutateCampaignsRequest();
        $campaignRequest->setCustomerId($this->customerId);
        $campaignRequest->setOperations([$campaignOperation]);

        $campaignResponse = $campaignServiceClient->mutateCampaigns($campaignRequest);
        return $campaignResponse->getResults()[0]->getResourceName();
    }

    /**
     * Attaches Slovakia geographic targeting (constant 2703) and Slovak language (constant 1026).
     *
     * @param string $campaignResourceName Target campaign resource name
     * @return void
     */
    private function createCampaignTargeting(string $campaignResourceName): void
    {
        $campaignCriterionServiceClient = $this->client->getCampaignCriterionServiceClient();
        $operations = [];

        // Geo target constant for Slovakia: 2703
        $locationInfo = new LocationInfo();
        $locationInfo->setGeoTargetConstant('geoTargetConstants/2703');

        $locationCriterion = new CampaignCriterion();
        $locationCriterion->setCampaign($campaignResourceName);
        $locationCriterion->setLocation($locationInfo);

        $locationOperation = new CampaignCriterionOperation();
        $locationOperation->setCreate($locationCriterion);
        $operations[] = $locationOperation;

        // Language constant for Slovak: 1026
        $languageInfo = new LanguageInfo();
        $languageInfo->setLanguageConstant('languageConstants/1026');

        $languageCriterion = new CampaignCriterion();
        $languageCriterion->setCampaign($campaignResourceName);
        $languageCriterion->setLanguage($languageInfo);

        $languageOperation = new CampaignCriterionOperation();
        $languageOperation->setCreate($languageCriterion);
        $operations[] = $languageOperation;

        $request = new MutateCampaignCriteriaRequest();
        $request->setCustomerId($this->customerId);
        $request->setOperations($operations);

        $campaignCriterionServiceClient->mutateCampaignCriteria($request);
    }

    /**
     * Adds broad negative keywords to prevent advertising against irrelevant search queries.
     *
     * @param string $campaignResourceName Target campaign resource name
     * @return void
     */
    private function createNegativeKeywords(string $campaignResourceName): void
    {
        $campaignCriterionServiceClient = $this->client->getCampaignCriterionServiceClient();
        $operations = [];

        // List of unwanted low-intent terms
        $negativeKeywords = ['zadarmo', 'zdarma', 'free', 'lacné', 'zľava', 'bazos', 'bazoš'];

        foreach ($negativeKeywords as $word) {
            $keywordInfo = new KeywordInfo();
            $keywordInfo->setText($word);
            $keywordInfo->setMatchType(KeywordMatchType::BROAD);

            $campaignCriterion = new CampaignCriterion();
            $campaignCriterion->setCampaign($campaignResourceName);
            $campaignCriterion->setKeyword($keywordInfo);
            $campaignCriterion->setNegative(true);

            $operation = new CampaignCriterionOperation();
            $operation->setCreate($campaignCriterion);
            $operations[] = $operation;
        }

        $request = new MutateCampaignCriteriaRequest();
        $request->setCustomerId($this->customerId);
        $request->setOperations($operations);

        $campaignCriterionServiceClient->mutateCampaignCriteria($request);
    }

    /**
     * Creates an active standard search ad group with default 1.00 EUR CPC bid.
     *
     * @param string $campaignName         Campaign name prefix
     * @param string $campaignResourceName Target campaign resource name
     * @return string Resource name of created AdGroup
     */
    private function createAdGroup(string $campaignName, string $campaignResourceName): string
    {
        $adGroupServiceClient = $this->client->getAdGroupServiceClient();

        $adGroup = new AdGroup();
        $adGroup->setName("Ad Group for $campaignName");
        $adGroup->setCampaign($campaignResourceName);
        $adGroup->setType(AdGroupType::SEARCH_STANDARD);
        $adGroup->setStatus(AdGroupStatus::ENABLED);
        $adGroup->setCpcBidMicros(1000000);

        $adGroupOperation = new AdGroupOperation();
        $adGroupOperation->setCreate($adGroup);

        $adGroupRequest = new MutateAdGroupsRequest();
        $adGroupRequest->setCustomerId($this->customerId);
        $adGroupRequest->setOperations([$adGroupOperation]);

        $adGroupResponse = $adGroupServiceClient->mutateAdGroups($adGroupRequest);
        return $adGroupResponse->getResults()[0]->getResourceName();
    }

    /**
     * Creates a Responsive Search Ad (RSA) with dynamic headlines and descriptions.
     *
     * @param string $campaignName        Campaign name for default headlines
     * @param string $adGroupResourceName Target ad group resource name
     * @param string $keywordsRaw         Comma-delimited keywords incorporated into headlines
     * @param string $finalUrl            Final landing URL
     * @return void
     */
    private function createResponsiveSearchAd(string $campaignName, string $adGroupResourceName, string $keywordsRaw = '', string $finalUrl = 'https://lavdin.sk'): void
    {
        $adGroupAdServiceClient = $this->client->getAdGroupAdServiceClient();

        // Baseline Slovak headline pool
        $headlineTexts = [
            mb_substr($campaignName, 0, 30),
            'Lavdin - rezervačný systém',
            'Online rezervácie jednoducho',
            'Šetrite svoj drahocenný čas',
            'Vyskúšajte systém ešte dnes',
            'Moderný rezervačný systém',
            'Spravujte termíny efektívne',
            'Získajte viac zákazníkov',
            'Rýchle a spoľahlivé riešenie',
            'Rezervácie 24 hodín denne',
            'Zlepšite chod vašej firmy',
            'Prejdite na online rezervácie'
        ];

        // Format and prepend user keywords to headline pool
        $keywords = array_filter(array_map('trim', explode(',', $keywordsRaw)));
        foreach ($keywords as $kw) {
            $kw = trim(str_replace(['[', ']', '"', '\''], '', $kw)); // Clean up match types
            $kw = mb_substr(ucfirst(mb_strtolower($kw)), 0, 30);
            if (!empty($kw) && !in_array($kw, $headlineTexts)) {
                array_unshift($headlineTexts, $kw); // Put keywords at the beginning
            }
        }

        $headlines = [];
        $addedTexts = [];
        foreach (array_filter($headlineTexts) as $text) {
            if (count($headlines) >= 15) {
                break;
            } // Max 15 headlines allowed
            if (!in_array($text, $addedTexts)) {
                $asset = new AdTextAsset();
                $asset->setText($text);
                $headlines[] = $asset;
                $addedTexts[] = $text;
            }
        }

        // Standard 90-character description pool
        $descriptionTexts = [
            'Vyskúšajte náš moderný rezervačný systém. Ušetrite čas a spravujte termíny online.',
            'Získajte prehľad vo svojich rezerváciách. Rýchle a jednoduché objednanie pre každého.',
            'Objednajte sa online kedykoľvek a odkiaľkoľvek. Sme tu pre vás s najlepšími službami.',
            'Profesionálny prístup a jednoduché rezervácie. Zarezervujte si svoj termín ešte dnes.'
        ];

        $descriptions = [];
        foreach ($descriptionTexts as $text) {
            $asset = new AdTextAsset();
            $asset->setText(mb_substr($text, 0, 90));
            $descriptions[] = $asset;
        }

        $responsiveSearchAdInfo = new ResponsiveSearchAdInfo();
        $responsiveSearchAdInfo->setHeadlines($headlines);
        $responsiveSearchAdInfo->setDescriptions($descriptions);

        $ad = new Ad();
        $ad->setResponsiveSearchAd($responsiveSearchAdInfo);
        $ad->setFinalUrls([$finalUrl]);

        $adGroupAd = new AdGroupAd();
        $adGroupAd->setAdGroup($adGroupResourceName);
        $adGroupAd->setStatus(AdGroupAdStatus::ENABLED);
        $adGroupAd->setAd($ad);

        $adGroupAdOperation = new AdGroupAdOperation();
        $adGroupAdOperation->setCreate($adGroupAd);

        $adGroupAdRequest = new MutateAdGroupAdsRequest();
        $adGroupAdRequest->setCustomerId($this->customerId);
        $adGroupAdRequest->setOperations([$adGroupAdOperation]);

        $adGroupAdServiceClient->mutateAdGroupAds($adGroupAdRequest);
    }

    /**
     * Binds keywords to an Ad Group in both EXACT and PHRASE match types.
     *
     * @param string $keywordsRaw         Comma-separated keyword string
     * @param string $adGroupResourceName Target ad group resource name
     * @return void
     */
    private function createKeywords(string $keywordsRaw, string $adGroupResourceName): void
    {
        $keywordOperations = [];
        $keywords = array_filter(array_map('trim', explode(',', $keywordsRaw)));

        $matchTypes = [KeywordMatchType::EXACT, KeywordMatchType::PHRASE];

        foreach ($keywords as $keywordText) {
            if (empty($keywordText)) {
                continue;
            }

            foreach ($matchTypes as $matchType) {
                $keywordInfo = new KeywordInfo();
                $keywordInfo->setText($keywordText);
                $keywordInfo->setMatchType($matchType);

                $adGroupCriterion = new AdGroupCriterion();
                $adGroupCriterion->setAdGroup($adGroupResourceName);
                $adGroupCriterion->setStatus(AdGroupCriterionStatus::ENABLED);
                $adGroupCriterion->setKeyword($keywordInfo);

                $operation = new AdGroupCriterionOperation();
                $operation->setCreate($adGroupCriterion);

                $keywordOperations[] = $operation;
            }
        }

        if (!empty($keywordOperations)) {
            $adGroupCriterionServiceClient = $this->client->getAdGroupCriterionServiceClient();

            $adGroupCriteriaRequest = new MutateAdGroupCriteriaRequest();
            $adGroupCriteriaRequest->setCustomerId($this->customerId);
            $adGroupCriteriaRequest->setOperations($keywordOperations);

            $adGroupCriterionServiceClient->mutateAdGroupCriteria($adGroupCriteriaRequest);
        }
    }

    /**
     * Fetch Ads for a given campaign ID via GAQL.
     *
     * Queries GoogleAdsService for RSA ad details, then issues a secondary query
     * to populate performance metrics (clicks, impressions, cost).
     *
     * @param string $campaignId The ID of the campaign.
     * @return array
     */
    public function getAdsForCampaign(string $campaignId): array
    {
        $googleAdsServiceClient = $this->client->getGoogleAdsServiceClient();

        // Fetch ads without metrics to ensure zero-metric ads are not filtered out by GAQL
        $queryAds = "SELECT 
                    ad_group_ad.ad.id,
                    ad_group_ad.status,
                    ad_group_ad.ad.type,
                    ad_group_ad.ad.responsive_search_ad.headlines, 
                    ad_group_ad.ad.responsive_search_ad.descriptions 
                  FROM ad_group_ad 
                  WHERE campaign.id = {$campaignId} 
                  AND ad_group_ad.status != 'REMOVED'";

        $requestAds = new \Google\Ads\GoogleAds\V25\Services\SearchGoogleAdsRequest()
            ->setCustomerId($this->customerId)
            ->setQuery($queryAds);

        $responseAds = $googleAdsServiceClient->search($requestAds);

        $ads = [];
        $adIds = [];
        foreach ($responseAds->iterateAllElements() as $googleAdsRow) {
            /** @var AdGroupAd $adGroupAd */
            $adGroupAd = $googleAdsRow->getAdGroupAd();
            $ad = $adGroupAd->getAd();

            if ($ad->getResponsiveSearchAd()) {
                $rsa = $ad->getResponsiveSearchAd();

                $headlines = [];
                foreach ($rsa->getHeadlines() as $headlineInfo) {
                    $headlines[] = $headlineInfo->getText();
                }

                $descriptions = [];
                foreach ($rsa->getDescriptions() as $descInfo) {
                    $descriptions[] = $descInfo->getText();
                }

                $adId = $ad->getId();
                $adIds[] = $adId;

                $ads[$adId] = [
                    'id' => $adId,
                    'headlines' => $headlines,
                    'descriptions' => $descriptions,
                    'clicks' => 0,
                    'impressions' => 0,
                    'cost' => 0
                ];
            }
        }

        // Fetch metrics separately if there are ads
        if (!empty($adIds)) {
            $queryMetrics = "SELECT 
                                ad_group_ad.ad.id, 
                                metrics.clicks,
                                metrics.impressions,
                                metrics.cost_micros
                             FROM ad_group_ad 
                             WHERE campaign.id = {$campaignId}";

            $requestMetrics = new \Google\Ads\GoogleAds\V25\Services\SearchGoogleAdsRequest()
                ->setCustomerId($this->customerId)
                ->setQuery($queryMetrics);

            try {
                $responseMetrics = $googleAdsServiceClient->search($requestMetrics);

                foreach ($responseMetrics->iterateAllElements() as $row) {
                    $adId = $row->getAdGroupAd()->getAd()->getId();
                    $metrics = $row->getMetrics();

                    if (isset($ads[$adId]) && $metrics) {
                        $ads[$adId]['clicks'] = $metrics->getClicks();
                        $ads[$adId]['impressions'] = $metrics->getImpressions();
                        $ads[$adId]['cost'] = $metrics->getCostMicros() / 1000000;
                    }
                }
            } catch (\Exception $e) {
                // If fetching metrics fails for some reason, we at least have the ads
                error_log("Failed to fetch Google Ads metrics for campaign {$campaignId}: " . $e->getMessage());
            }
        }

        return array_values($ads);
    }

    /**
     * Creates an ad for an existing campaign (backwards compatibility).
     * Automatically creates an Ad Group if none exists for the campaign.
     *
     * @param string $campaignId
     * @param string $campaignName
     * @param string $keywordsRaw
     * @return void
     */
    public function createAdForExistingCampaign(string $campaignId, string $campaignName, string $keywordsRaw = '', string $finalUrl = 'https://lavdin.sk'): void
    {
        $googleAdsServiceClient = $this->client->getGoogleAdsServiceClient();

        $query = "SELECT ad_group.id, ad_group.resource_name FROM ad_group WHERE campaign.id = {$campaignId} LIMIT 1";

        $request = new \Google\Ads\GoogleAds\V25\Services\SearchGoogleAdsRequest()
            ->setCustomerId($this->customerId)
            ->setQuery($query);

        $response = $googleAdsServiceClient->search($request);

        $adGroupResourceName = null;
        foreach ($response->iterateAllElements() as $googleAdsRow) {
            $adGroupResourceName = $googleAdsRow->getAdGroup()->getResourceName();
            break;
        }

        $campaignResourceName = "customers/{$this->customerId}/campaigns/{$campaignId}";

        if (!$adGroupResourceName) {
            $adGroupResourceName = $this->createAdGroup($campaignName, $campaignResourceName);

            if (!empty(trim($keywordsRaw))) {
                $this->createKeywords($keywordsRaw, $adGroupResourceName);
            }
        }

        $this->createResponsiveSearchAd($campaignName, $adGroupResourceName, $keywordsRaw, $finalUrl);
    }

    /**
     * Syncs campaign statuses from Google Ads API to the local database.
     *
     * @param array $campaignIds List of campaign IDs to sync.
     * @return void
     */
    public function syncCampaignStatuses(array $campaignIds): void
    {
        if (empty($campaignIds)) {
            return;
        }

        $googleAdsServiceClient = $this->client->getGoogleAdsServiceClient();

        $idsString = implode(',', array_map('intval', $campaignIds));

        $query = "SELECT campaign.id, campaign.status FROM campaign WHERE campaign.id IN ({$idsString})";

        $request = new \Google\Ads\GoogleAds\V25\Services\SearchGoogleAdsRequest()
            ->setCustomerId($this->customerId)
            ->setQuery($query);

        $response = $googleAdsServiceClient->search($request);

        $db = \Database::getInstance();

        foreach ($response->iterateAllElements() as $googleAdsRow) {
            $campaign = $googleAdsRow->getCampaign();
            $id = $campaign->getId();

            $statusName = CampaignStatus::name($campaign->getStatus());

            if ($statusName) {
                $db->execute("UPDATE google_ads_campaigns SET status = ? WHERE campaign_id = ?", [$statusName, $id]);
            }
        }
    }

    /**
     * Updates the status of an existing campaign.
     *
     * @param string $campaignId
     * @param string $status 'ENABLED', 'PAUSED', or 'REMOVED'
     * @return void
     */
    public function updateCampaignStatus(string $campaignId, string $status): void
    {
        $campaignServiceClient = $this->client->getCampaignServiceClient();

        $resourceName = "customers/{$this->customerId}/campaigns/{$campaignId}";
        $campaignOperation = new CampaignOperation();

        if ($status === 'REMOVED') {
            $campaignOperation->setRemove($resourceName);
        } else {
            $campaign = new Campaign();
            $campaign->setResourceName($resourceName);

            if ($status === 'ENABLED') {
                $campaign->setStatus(CampaignStatus::ENABLED);
            } elseif ($status === 'PAUSED') {
                $campaign->setStatus(CampaignStatus::PAUSED);
            } else {
                throw new \Exception("Invalid status provided. Use ENABLED, PAUSED, or REMOVED.");
            }

            $campaignOperation->setUpdate($campaign);
            $campaignOperation->setUpdateMask(\Google\Ads\GoogleAds\Util\FieldMasks::allSetFieldsOf($campaign));
        }

        $request = new MutateCampaignsRequest();
        $request->setCustomerId($this->customerId);
        $request->setOperations([$campaignOperation]);

        $campaignServiceClient->mutateCampaigns($request);

        $db = \Database::getInstance();
        $db->execute("UPDATE google_ads_campaigns SET status = ? WHERE campaign_id = ?", [$status, $campaignId]);
    }
}
