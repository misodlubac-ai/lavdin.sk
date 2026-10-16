<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

/**
 * Tenant admin gift cards and vouchers management controller.
 *
 * Displays issued gift card codes, redemption statuses, initial versus remaining balances,
 * and aggregate active voucher liabilities.
 *
 * HTTP Endpoints:
 * - GET /admin/gift_cards
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - JsLoader & View::renderPage()
 */
class AdminGiftCardsController
{
    /**
     * Renders issued gift cards list and balance summary statistics.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        /** @var bool $is_admin */
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin) {
            header('Location: /login');
            exit;
        }

        $page_title = 'Darčekové poukážky - Lavdin';
        $current_page = 'gift-cards';
        $has_dashboard_layout = true;

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /logout');
            exit;
        }

        $db = Database::getInstance();

        // Fetch gift cards
        $gift_cards = $db->fetchAll("
            SELECT * FROM gift_cards 
            WHERE company_id = ? 
            ORDER BY created_at DESC
        ", [$company_id]);

        // Calculate stats
        $stats = [
            'total_active' => 0,
            'total_value' => 0,
            'total_remaining' => 0
        ];

        foreach ($gift_cards as $gc) {
            if ($gc['status'] === 'active') {
                $stats['total_active']++;
                $stats['total_value'] += (float)$gc['initial_value'];
                $stats['total_remaining'] += (float)$gc['remaining_balance'];
            }
        }

        JsLoader::addScript('/assets/js/modules/pages/page_admin_gift_cards.js');
        View::renderPage('Admin/gift_cards', get_defined_vars());
    }
}
