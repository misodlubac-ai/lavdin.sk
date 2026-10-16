<?php

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use Throwable;

/**
 * Controller handling Google Ads integration, campaign management, and ad reporting.
 */
class ApiGoogleAdsController extends \App\Core\Classes\BaseController
{
    private Database $db;

    /**
     * Initializes database connection instance.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new campaign for Lavdin.
     * Expects POST with `campaign_name` and `daily_budget`.
     */
    public function createCampaign()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
            $this->jsonResponse(false, [], 'Unauthorized. Superadmin only.', 401);
            exit;
        }

        $input = ($GLOBALS['JSON_INPUT'] ?? json_decode(($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input")), true)) ?? request()->getPostArray();

        $companyId = null; // null represents Lavdin itself in the context of Google Ads
        $campaignName = $input['campaign_name'] ?? 'Campaign ' . date('Y-m-d');
        $keywordsRaw = $input['keywords'] ?? 'online rezervácie, rezervačný systém, lavdin';
        $budget = (int) ($input['daily_budget'] ?? 5000000); // default 5 EUR (in micros)
        $finalUrl = $input['final_url'] ?? 'https://lavdin.sk';

        try {
            $service = new \App\Services\GoogleAds\GoogleAdsService();
            $campaignService = new \App\Services\GoogleAds\GoogleAdsCampaignService($service);

            $campaignId = $campaignService->createCampaign($campaignName, $budget, $keywordsRaw, $finalUrl);

            if ($campaignId) {
                // Ensure account entry exists
                $baseCustId = $service->getBaseCustomerId();
                $this->db->execute("
                    INSERT IGNORE INTO google_ads_accounts (company_id, google_customer_id) 
                    VALUES (?, ?)
                ", [$companyId, $baseCustId]);

                if ($companyId === null) {
                    $account = $this->db->fetchRow("SELECT id FROM google_ads_accounts WHERE company_id IS NULL");
                } else {
                    $account = $this->db->fetchRow("SELECT id FROM google_ads_accounts WHERE company_id = ?", [$companyId]);
                }

                if (!$account || empty($account['id'])) {
                    throw new \Exception("Google Ads account mapping not found. Cannot associate campaign.");
                }

                $this->db->execute("
                    INSERT INTO google_ads_campaigns (company_id, account_id, campaign_id, name, daily_budget_micros)
                    VALUES (?, ?, ?, ?, ?)
                ", [$companyId, $account['id'], $campaignId, $campaignName, $budget]);

                $this->jsonResponse(true, ['campaign_id' => $campaignId], 'Campaign created successfully');
            } else {
                $this->jsonResponse(false, [], 'Failed to create campaign via API', 500);
            }
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Fetch metrics for campaigns.
     */
    public function getMetrics()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
            $this->jsonResponse(false, [], 'Unauthorized', 401);
            exit;
        }

        $metrics = $this->db->fetchAll("
            SELECT m.*, c.name as campaign_name, comp.name as company_name 
            FROM google_ads_metrics m
            JOIN google_ads_campaigns c ON m.campaign_id = c.campaign_id
            LEFT JOIN companies comp ON c.company_id = comp.id
            ORDER BY m.date ASC
        ");

        $this->jsonResponse(true, $metrics, 'Metrics fetched');
    }

    /**
     * Fetch aggregated historical chart data for the last 30 days.
     */
    public function getChartData()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
            $this->jsonResponse(false, [], 'Unauthorized', 401);
            exit;
        }

        $data = $this->db->fetchAll("
            SELECT 
                date,
                SUM(clicks) as total_clicks,
                SUM(impressions) as total_impressions,
                SUM(cost_micros) / 1000000 as total_cost,
                SUM(conversions) as total_conversions
            FROM google_ads_metrics
            WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY date
            ORDER BY date ASC
        ");

        $labels = [];
        $clicks = [];
        $impressions = [];
        $costs = [];
        $conversions = [];

        foreach ($data as $row) {
            $labels[] = date('d.m.', strtotime($row['date']));
            $clicks[] = (int) $row['total_clicks'];
            $impressions[] = (int) $row['total_impressions'];
            $costs[] = (float) $row['total_cost'];
            $conversions[] = (float) $row['total_conversions'];
        }

        $this->jsonResponse(true, [
            'labels' => $labels,
            'clicks' => $clicks,
            'impressions' => $impressions,
            'costs' => $costs,
            'conversions' => $conversions
        ], 'Chart data fetched');
    }

    /**
     * Fetch ads for a specific campaign.
     */
    public function getCampaignAds()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
            $this->jsonResponse(false, [], 'Unauthorized. Superadmin only.', 401);
            exit;
        }

        $campaignId = request()->get('campaign_id') ?? null;
        if (!$campaignId) {
            $this->jsonResponse(false, [], 'Campaign ID is required.', 400);
            exit;
        }

        try {
            $service = new \App\Services\GoogleAds\GoogleAdsService();
            $campaignService = new \App\Services\GoogleAds\GoogleAdsCampaignService($service);

            $ads = $campaignService->getAdsForCampaign($campaignId);

            $this->jsonResponse(true, ['ads' => $ads], 'Ads fetched successfully');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Create an ad for an existing campaign (backwards compatibility).
     */
    public function createAd()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
            $this->jsonResponse(false, [], 'Unauthorized. Superadmin only.', 401);
            exit;
        }

        $input = ($GLOBALS['JSON_INPUT'] ?? json_decode(($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input")), true)) ?? request()->getPostArray();

        $campaignId = $input['campaign_id'] ?? null;
        $campaignName = $input['campaign_name'] ?? 'Kampan';
        $keywordsRaw = $input['keywords'] ?? 'online rezervácie, rezervačný systém, lavdin';
        $finalUrl = $input['final_url'] ?? 'https://lavdin.sk';

        if (!$campaignId) {
            $this->jsonResponse(false, [], 'Campaign ID is required.', 400);
            exit;
        }

        try {
            $service = new \App\Services\GoogleAds\GoogleAdsService();
            $campaignService = new \App\Services\GoogleAds\GoogleAdsCampaignService($service);

            $campaignService->createAdForExistingCampaign($campaignId, $campaignName, $keywordsRaw, $finalUrl);

            $this->jsonResponse(true, [], 'Ad created successfully for the existing campaign');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Update the status of an existing campaign.
     */
    public function updateStatus()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
            $this->jsonResponse(false, [], 'Unauthorized. Superadmin only.', 401);
            exit;
        }

        $input = ($GLOBALS['JSON_INPUT'] ?? json_decode(($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input")), true)) ?? request()->getPostArray();

        $campaignId = $input['campaign_id'] ?? null;
        $status = $input['status'] ?? null;

        if (!$campaignId || !$status) {
            $this->jsonResponse(false, [], 'Campaign ID and status are required.', 400);
            exit;
        }

        try {
            $service = new \App\Services\GoogleAds\GoogleAdsService();
            $campaignService = new \App\Services\GoogleAds\GoogleAdsCampaignService($service);

            $campaignService->updateCampaignStatus($campaignId, $status);

            $this->jsonResponse(true, [], 'Campaign status updated successfully');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Manually trigger a full metrics sync for all campaigns (last 30 days).
     */
    public function syncMetrics()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
            $this->jsonResponse(false, [], 'Unauthorized. Superadmin only.', 401);
            exit;
        }

        try {
            $service = new \App\Services\GoogleAds\GoogleAdsService();
            $reporting = new \App\Services\GoogleAds\GoogleAdsReportingService($service);

            $campaigns = $this->db->fetchAll("SELECT * FROM google_ads_campaigns WHERE status != 'REMOVED'");

            if (empty($campaigns)) {
                $this->jsonResponse(true, ['synced' => 0], 'No campaigns to sync.');
                return;
            }

            $startDate = date('Y-m-d', strtotime('-30 days'));
            $endDate = date('Y-m-d'); // Include today for the most up-to-date data

            $totalSynced = 0;

            foreach ($campaigns as $campaign) {
                $campaignId = $campaign['campaign_id'];
                $metrics = $reporting->getCampaignMetrics($campaignId, $startDate, $endDate);

                if (!empty($metrics)) {
                    foreach ($metrics as $date => $data) {
                        $this->db->execute("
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
                    $totalSynced += count($metrics);
                }
            }

            $this->jsonResponse(true, ['synced' => $totalSynced], "Synced {$totalSynced} metric records.");
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }
}
