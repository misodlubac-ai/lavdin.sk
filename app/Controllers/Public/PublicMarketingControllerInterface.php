<?php

namespace App\Controllers\Public;

/**
 * Interface contract for public marketing, landing pages, and campaign controllers.
 */
interface PublicMarketingControllerInterface
{
    /**
     * Renders welcome view for mobile app users.
     *
     * @return mixed
     */
    public function appWelcomeView();

    /**
     * Renders B2B marketing landing page for business prospects.
     *
     * @return mixed
     */
    public function b2bLandingView();

    /**
     * Renders marketing campaign 1 landing page.
     *
     * @return mixed
     */
    public function campaign1View();

    /**
     * Renders marketing campaign 2 landing page.
     *
     * @return mixed
     */
    public function campaign2View();

    /**
     * Renders marketing campaign 3 landing page.
     *
     * @return mixed
     */
    public function campaign3View();

    /**
     * Renders marketing campaign 4 landing page.
     *
     * @return mixed
     */
    public function campaign4View();

    /**
     * Renders custom website ordering landing page.
     *
     * @return mixed
     */
    public function CustomWebsiteOrderView();

    /**
     * Renders platform main public marketing landing page.
     *
     * @return mixed
     */
    public function landingView();

    /**
     * Handles newsletter unsubscription request.
     *
     * @return mixed
     */
    public function newsletterUnsubscribeView();

    /**
     * Renders voucher/promo code redemption view.
     *
     * @return mixed
     */
    public function redeemView();

    /**
     * Handles general notification unsubscription view.
     *
     * @return mixed
     */
    public function unsubscribeView();
}
