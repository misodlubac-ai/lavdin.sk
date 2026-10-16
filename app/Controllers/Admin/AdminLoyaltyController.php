<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Tenant admin customer loyalty points program and history controller.
 *
 * Tracks points accrual, redemption transactions, expired balances,
 * and outstanding points liabilities across registered customers.
 *
 * HTTP Endpoints:
 * - GET /admin/loyalty-history
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - View::renderPage()
 */
class AdminLoyaltyController
{
    /**
     * Renders customer loyalty program points ledger and distribution metrics.
     *
     * @return void
     */
    public function index(): void
    {
        extract($GLOBALS, EXTR_SKIP);

        global $is_admin, $is_c_admin, $is_employee, $is_logged_in;

        if (!$is_logged_in || !$is_c_admin && !$is_admin) {
            header('Location: /login');
            exit;
        }

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /login');
            exit;
        }

        $page_title = 'Vernostný program (História) - Lavdin';
        $current_page = 'loyalty-history';
        $has_dashboard_layout = true;

        $db = Database::getInstance();

        $history = $db->fetchAll("
            SELECT lh.*, u.firstname, u.lastname, u.email 
            FROM loyalty_points_history lh
            LEFT JOIN users u ON lh.user_id = u.id
            WHERE lh.company_id = ?
            ORDER BY lh.created_at DESC
            LIMIT 500
        ", [$company_id]);

        $settings = $db->fetchRow("SELECT * FROM loyalty_settings WHERE company_id = ?", [$company_id]);

        $stats = $db->fetchRow("
            SELECT 
                SUM(CASE WHEN points_changed > 0 THEN points_changed ELSE 0 END) as total_distributed,
                SUM(CASE WHEN points_changed < 0 AND reason LIKE '%uplatnenie%' THEN ABS(points_changed) ELSE 0 END) as total_redeemed,
                SUM(CASE WHEN points_changed < 0 AND reason LIKE '%expirácia%' THEN ABS(points_changed) ELSE 0 END) as total_expired
            FROM loyalty_points_history
            WHERE company_id = ?
        ", [$company_id]);

        $outstanding = $db->fetchValue("SELECT SUM(balance) FROM user_loyalty_balances WHERE company_id = ?", [$company_id]) ?: 0;

        View::renderPage('Admin/loyalty_history', get_defined_vars());
    }
}
