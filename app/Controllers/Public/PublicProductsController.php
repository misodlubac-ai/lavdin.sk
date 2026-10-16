<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Classes\BaseController;
use App\Core\Classes\Database;
use App\Core\Classes\RequestContext;
use App\Core\Classes\SessionContext;
use App\Core\Classes\View;
use App\Core\Classes\TenantDataProvider;
use App\Core\Classes\JsLoader;

/**
 * Public products and tenant e-shop controller.
 *
 * Routes product catalog browsing between global marketplace products
 * and tenant-specific online shops based on current subdomain context.
 *
 * HTTP Endpoints:
 * - GET /eshop
 *
 * Authorization:
 * - Public guest access allowed.
 *
 * Dependencies:
 * - Database (fetch products and tenant companies)
 * - RequestContext / SessionContext
 * - TenantDataProvider (tenant metadata and branding)
 * - JsLoader
 * - View::renderPage()
 */
class PublicProductsController extends BaseController
{
    /**
     * Dispatches product view based on whether request is on tenant subdomain or main domain.
     *
     * @return void
     */
    public function index(): void
    {
        $requestContext = $this->container->get(RequestContext::class);
        $subdomain = $requestContext->getCurrentSubdomain();

        if ($subdomain) {
            $this->tenantEshop($subdomain);
        } else {
            $this->globalProducts();
        }
    }

    /**
     * Renders global marketplace product directory.
     *
     * @return void
     */
    private function globalProducts(): void
    {
        $db = Database::getInstance();

        $search = trim(request()->get('q') ?? '');
        $params = [];

        $sql = "SELECT p.*, c.name as company_name, c.subdomain, c.city 
                FROM products p 
                JOIN companies c ON p.company_id = c.id 
                WHERE p.is_active = 1";

        if (!empty($search)) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $sql .= " ORDER BY p.created_at DESC LIMIT 50";

        $products = $db->fetchAll($sql, $params);
        $page_title = 'Katalóg produktov - Lavdin';
        $is_katalog_page = true;

        extract($GLOBALS, EXTR_SKIP);
        $has_dashboard_layout = true;
        View::renderPage('Public/ECommerce/global_products', get_defined_vars());
    }

    /**
     * Renders tenant-specific e-shop view for a subdomain.
     *
     * @param string $subdomain Business subdomain slug
     * @return void
     */
    private function tenantEshop(string $subdomain): void
    {
        $db = Database::getInstance();
        $company = $db->fetchRow("SELECT * FROM companies WHERE subdomain = ?", [$subdomain]);
        if (!$company) {
            header("Location: /");
            exit;
        }

        $company_id = (int)$company['id'];
        $tenantData = TenantDataProvider::getTenantData($company_id, false);
        extract($tenantData);

        $products = $db->fetchAll("SELECT * FROM products WHERE company_id = ? AND is_active = 1 ORDER BY name ASC", [$company_id]);

        $page_title = 'E-shop - ' . $company['name'];
        extract($GLOBALS, EXTR_SKIP);
        $is_tenant_page = true;

        JsLoader::addScript('tenant_eshop.js');

        View::renderPage('Tenant/eshop', get_defined_vars());
    }
}
