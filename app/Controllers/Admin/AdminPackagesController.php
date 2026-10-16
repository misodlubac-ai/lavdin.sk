<?php

namespace App\Controllers\Admin;

use App\Core\Classes\BaseController;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Tenant admin service packages and bundles management controller.
 *
 * Configures multi-service bundle packages, discount rates, included services,
 * and purchase availability for client packages.
 *
 * HTTP Endpoints:
 * - GET /admin/packages
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - JsLoader & View::renderPage()
 */
class AdminPackagesController extends BaseController
{
    /**
     * Renders service packages management dashboard with bundled service items.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $user_id = $_SESSION['user_id'] ?? null;
        if (!$user_id) {
            header('Location: /login');
            exit;
        }

        $db = Database::getInstance();
        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /admin/fast_setup');
            exit;
        }
        $company = $db->fetchRow("SELECT id, subscription_status FROM companies WHERE id = ?", [$company_id]);

        if (!$company) {
            header('Location: /admin/fast_setup');
            exit;
        }

        $packages = $db->fetchAll("
            SELECT * FROM company_packages 
            WHERE company_id = ? 
            ORDER BY created_at DESC
        ", [$company_id]);

        $services = $db->fetchAll("SELECT id, name FROM services WHERE company_id = ? AND is_active = 1", [$company_id]);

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

        $current_page = 'packages';
        $page_title = 'Balíčky služieb';
        JsLoader::addScript('/assets/js/modules/pages/page_admin_packages.js');
        View::renderPage('Admin/packages', get_defined_vars());
    }
}
