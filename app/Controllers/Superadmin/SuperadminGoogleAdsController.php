<?php

namespace App\Controllers\Superadmin;

use App\Core\Classes\Database;
use App\Core\Classes\View;
use App\Core\Classes\JsLoader;

/**
 * Superadmin Google Ads integration and campaign monitoring controller.
 *
 * Aggregates platform-wide Google Ads metrics (clicks, impressions, cost, conversions),
 * syncs remote campaign statuses, and visualizes cross-tenant advertising performance.
 *
 * HTTP Endpoints:
 * - GET /superadmin/google_ads
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - GoogleAdsService & GoogleAdsCampaignService
 * - JsLoader & View::renderPage()
 */
class SuperadminGoogleAdsController
{
    /**
     * Renders platform-wide Google Ads overview and syncs live campaign statuses.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        if (!isset($_SESSION['user_id']) || ($role ?? '') !== 'superadmin') {
            header('Location: /login');
            exit;
        }

        $page_title = 'Google Ads Integrácia - Superadmin';
        $current_page = 'superadmin/google_ads';
        $has_dashboard_layout = true;

        $db = Database::getInstance();

        // Fetch all campaigns across all companies with aggregated metrics
        $campaignsQuery = "
            SELECT gac.*, c.name as company_name,
                   COALESCE(SUM(m.clicks), 0) as total_clicks,
                   COALESCE(SUM(m.impressions), 0) as total_impressions,
                   COALESCE(SUM(m.cost_micros) / 1000000, 0) as total_cost,
                   COALESCE(SUM(m.conversions), 0) as total_conversions
            FROM google_ads_campaigns gac
            LEFT JOIN companies c ON gac.company_id = c.id
            LEFT JOIN google_ads_metrics m ON gac.campaign_id = m.campaign_id
            WHERE gac.status != 'REMOVED'
            GROUP BY gac.id
            ORDER BY gac.created_at DESC
        ";
        $campaigns = $db->fetchAll($campaignsQuery);

        // Sync statuses with Google Ads API
        if (!empty($campaigns)) {
            try {
                $googleAdsService = new \App\Services\GoogleAds\GoogleAdsService();
                $googleAdsCampaignService = new \App\Services\GoogleAds\GoogleAdsCampaignService($googleAdsService);

                $campaignIds = array_column($campaigns, 'campaign_id');
                $googleAdsCampaignService->syncCampaignStatuses($campaignIds);

                // Refetch updated campaigns
                $campaigns = $db->fetchAll($campaignsQuery);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (\Throwable $e) {
                error_log("Failed to sync campaign statuses: " . $e->getMessage());
            }
        }

        // Calculate platform-wide totals
        $totals = $db->fetchRow("
            SELECT 
                SUM(clicks) as total_clicks,
                SUM(impressions) as total_impressions,
                SUM(cost_micros) / 1000000 as total_cost,
                SUM(conversions) as total_conversions
            FROM google_ads_metrics
        ");

        JsLoader::addScript('https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js');
        JsLoader::addScript('ads_google.js');

        View::renderPage('Superadmin/google_ads', get_defined_vars());
    }
}
