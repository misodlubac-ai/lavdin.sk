<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;

/**
 * Tenant admin customer reviews and feedback management controller.
 *
 * Displays client review submissions, calculates average rating scores,
 * allows rating filtering, and handles review deletion with rating synchronization.
 *
 * HTTP Endpoints:
 * - ANY /admin/reviews
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 * - POST actions verify CSRF token.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Review model (rating sync)
 * - View::renderPage()
 */
class AdminReviewsController
{
    /**
     * Renders customer reviews dashboard and processes review deletion.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);



        // Ensure user is admin
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin) {
            header("Location: /login");
            exit;
        }
        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /login');
            exit;
        }

        // Handle Delete Action
        if (request()->hasPost('action') && request()->post('action') === 'delete_review' && request()->hasPost('review_id')) {
            if (request()->hasPost('csrf_token') && verify_csrf_token(request()->post('csrf_token'))) {
                $review_id = (int) request()->post('review_id');
                Database::getInstance()->execute("DELETE FROM company_reviews WHERE id = ? AND company_id = ?", [$review_id, $company_id]);

                // Update global rating cache
                \App\Models\Review::syncRating($company_id);

                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Hodnotenie bolo odstránené.'];
                header("Location: reviews");
                exit;
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'message' => 'Neplatná požiadavka (CSRF). Skúste to znova.'];
                header("Location: reviews");
                exit;
            }
        }
        $has_dashboard_layout = true;

        // Stats
        $stats = Database::getInstance()->fetchRow("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM company_reviews WHERE company_id = ?", [$company_id]);
        $avg_rating = round($stats['avg_rating'] ?? 0, 1);
        $total_reviews = $stats['count'] ?? 0;

        // Filter
        $rating_filter = request()->has('rating') ? (int) request()->get('rating') : 0;
        $where_clause = "company_id = ?";
        $params = [$company_id];
        $types = "i";

        if ($rating_filter > 0 && $rating_filter <= 5) {
            $where_clause .= " AND rating = ?";
            $params[] = $rating_filter;
            $types .= "i";
        }

        $reviews = Database::getInstance()->fetchAll("SELECT * FROM company_reviews WHERE $where_clause ORDER BY created_at DESC", $params);

        $page_title = 'Hodnotenia klientov - Lavdin';
        $current_page = 'reviews';
        View::renderPage('Admin/reviews', get_defined_vars());
    }
}
