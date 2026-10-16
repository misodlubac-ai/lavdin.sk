<?php

/**
 * Lavdin Platform - Google Ads Audience Service
 *
 * @package   App\Services\GoogleAds
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\GoogleAds\GoogleAdsCampaignService (targeting custom audiences)
 *   - App\Controllers\Admin\MarketingController (audience list synchronization)
 * - Downstream Dependencies:
 *   - Google Ads API v25 SDK (UserList, UserListServiceClient, MutateUserListsRequest)
 *   - App\Services\GoogleAds\GoogleAdsService: Client factory and base customer context
 * - Database Tables:
 *   - None directly accessed (audience resource names referenced in company marketing settings)
 */

namespace App\Services\GoogleAds;

use Exception;
use Google\Ads\GoogleAds\Lib\V25\GoogleAdsClient;
use Google\Ads\GoogleAds\V25\Common\CrmBasedUserListInfo;
use Google\Ads\GoogleAds\V25\Common\CustomerMatchUserListMetadata;
use Google\Ads\GoogleAds\V25\Common\UserData;
use Google\Ads\GoogleAds\V25\Common\UserIdentifier;
use Google\Ads\GoogleAds\V25\Enums\CustomerMatchUploadKeyTypeEnum\CustomerMatchUploadKeyType;
use Google\Ads\GoogleAds\V25\Enums\OfflineUserDataJobTypeEnum\OfflineUserDataJobType;
use Google\Ads\GoogleAds\V25\Resources\OfflineUserDataJob;
use Google\Ads\GoogleAds\V25\Resources\UserList;
use Google\Ads\GoogleAds\V25\Services\OfflineUserDataJobOperation;
use Google\Ads\GoogleAds\V25\Services\UserListOperation;
use Google\Ads\GoogleAds\V25\Services\MutateUserListsRequest;
use Google\ApiCore\ApiException;

/**
 * Service managing Google Ads Customer Match user list audiences.
 *
 * Provisions CRM-based user lists for remarketing campaigns via Google Ads API v25.
 */
class GoogleAdsAudienceService
{
    /**
     * Authenticated Google Ads Client.
     *
     * @var GoogleAdsClient
     */
    private GoogleAdsClient $client;

    /**
     * Target Google Ads Customer Account ID (10 digits without dashes).
     *
     * @var string
     */
    private string $customerId;

    /**
     * GoogleAdsAudienceService constructor.
     *
     * @param GoogleAdsService $service    Base Google Ads service providing authenticated client
     * @param string|null      $customerId Optional target customer account ID override
     * @throws Exception If no valid customer account ID can be resolved
     */
    public function __construct(GoogleAdsService $service, ?string $customerId = null)
    {
        $this->client = $service->getClient();
        $this->customerId = $customerId ?? $service->getBaseCustomerId();

        if (!$this->customerId) {
            throw new \Exception("Customer ID is required for GoogleAdsAudienceService.");
        }
    }

    /**
     * Creates a new Customer Match User List.
     *
     * Configures a CRM contact-info user list with 10,000 days membership lifespan
     * and sends a MutateUserListsRequest to the Google Ads API.
     *
     * @param string $listName Name of the audience list.
     * @return string|null The resource name of the created User List, or null on failure.
     */
    public function createCustomerMatchList(string $listName): ?string
    {
        $userListServiceClient = $this->client->getUserListServiceClient();

        // Configure UserList resource with contact info key type
        $userList = new UserList([
            'name' => $listName . ' #' . uniqid(),
            'description' => 'A list of customers created from Lavdin platform.',
            'crm_based_user_list' => new CrmBasedUserListInfo([
                'upload_key_type' => CustomerMatchUploadKeyType::CONTACT_INFO
            ]),
            'membership_life_span' => 10000 // In days
        ]);

        $operation = new UserListOperation(['create' => $userList]);

        try {
            // Dispatch mutation request to API endpoint
            $request = new MutateUserListsRequest([
                'customer_id' => $this->customerId,
                'operations' => [$operation]
            ]);
            $response = $userListServiceClient->mutateUserLists($request);
            return $response->getResults()[0]->getResourceName();
        } catch (ApiException $e) {
            error_log("Google Ads API Exception (User List Creation): " . $e->getMessage());
            return null;
        } catch (\Exception $e) {
            error_log("Google Ads Audience Error: " . $e->getMessage());
            return null;
        }
    }
}
