<?php

namespace App\Controllers\Public;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Public e-commerce package store controller.
 *
 * Displays available service packages/bundles for purchase for a specified company.
 *
 * HTTP Endpoints:
 * - GET /balicky?company={id}
 *
 * Authorization:
 * - Public guest access allowed.
 *
 * Dependencies:
 * - Database (fetch company and active packages)
 * - JsLoader
 * - View::renderPage()
 */
class PublicECommercePackageStoreController
{
    /**
     * Renders the package store page for a given company.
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
        $company = $db->fetchRow("SELECT id, name, description, logo, cover_image, subdomain FROM companies WHERE id = ?", [$company_id]);

        if (!$company) {
            header('Location: /');
            exit;
        }

        // Fetch active packages for this company
        $packages = $db->fetchAll("
            SELECT * FROM company_packages 
            WHERE company_id = ? AND status = 'active'
            ORDER BY price ASC
        ", [$company_id]);

        if (!empty($packages)) {
            $pkg_ids = array_column($packages, 'id');
            $placeholders = implode(',', array_fill(0, count($pkg_ids), '?'));

            $all_items = $db->fetchAll("
                SELECT cps.*, s.name as service_name 
                FROM company_package_services cps
                JOIN services s ON s.id = cps.service_id
                WHERE cps.package_id IN ($placeholders)
            ", $pkg_ids);

            $items_by_pkg = [];
            foreach ($all_items as $item) {
                $items_by_pkg[$item['package_id']][] = $item;
            }

            foreach ($packages as &$pkg) {
                $pkg['items'] = $items_by_pkg[$pkg['id']] ?? [];
            }
        }

        $page_title = 'Kúpiť balíček služieb - ' . htmlspecialchars($company['name']);

        JsLoader::addScript('/assets/js/modules/pages/page_public_ecommerce_packages.js');
        View::renderPage('Public/ECommerce/packages', get_defined_vars());
    }
}
