<?php

namespace App\Controllers\Public;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Public Gift Cards Online Storefront Controller
 *
 * Renders the customer-facing digital gift voucher purchase interface, presenting
 * customizable denominations, recipient dedication options, and merchant branding.
 *
 * HTTP Routing Paths:
 * - GET /gift-cards
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Public guest and customer access
 * - Requires valid company query parameter; redirects to home page if omitted
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries company profile and branding metadata
 * - App\Core\Classes\JsLoader: Enqueues /assets/js/modules/pages/page_public_ecommerce_gift_cards.js
 * - App\Core\Classes\View: Renders 'Public/ECommerce/gift_cards'
 */
class PublicECommerceGiftCardStoreController
{
    /**
     * Renders digital gift voucher catalog and purchase configurator.
     *
     * Validates target merchant company, queries business branding, enqueues
     * gift card checkout scripts, and renders the purchase view.
     *
     * HTTP Method: GET
     * Upstream Route: /gift-cards
     * View Template: app/Views/Public/ECommerce/gift_cards.php
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        $company_id = request()->get('company') ?? null;

        if (!$company_id) {
            header('Location: /');
            exit;
        }

        $db = Database::getInstance();
        $company = $db->fetchRow("
            SELECT c.id, c.name, cp.about_logo as logo, c.subdomain 
            FROM companies c
            LEFT JOIN company_profile cp ON c.id = cp.company_id
            WHERE c.id = ?
        ", [$company_id]);

        if (!$company) {
            header('Location: /');
            exit;
        }

        $page_title = 'Kúpiť darčekovú poukážku - ' . htmlspecialchars($company['name']);

        JsLoader::addScript('/assets/js/modules/pages/page_public_ecommerce_gift_cards.js');
        View::renderPage('Public/ECommerce/gift_cards', get_defined_vars());
    }
}
