<?php

namespace App\Controllers\User;

use App\Core\Classes\Database;
use Exception;

/**
 * Customer Review Submission Controller
 *
 * Handles customer rating and feedback submissions for merchant companies, enforcing
 * single-review-per-company constraints and recalculating aggregated review ratings.
 *
 * HTTP Routing Paths:
 * - POST /user/add_review
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Enforces HTTP POST method
 * - Requires CSRF token verification via verify_csrf_token()
 * - Requires authenticated session (session user_id)
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries existing reviews and inserts new review records
 * - App\Models\Review: Recalculates cached average rating via syncRating()
 */
class UserAddReviewController
{
    /**
     * Processes customer review submission.
     *
     * Validates input fields (rating, comment, company_id), checks whether the customer
     * has previously submitted feedback for this tenant, inserts review record into
     * company_reviews table, synchronizes rating averages, and redirects with flash message.
     *
     * HTTP Method: POST
     * Upstream Route: /user/add_review
     *
     * @return void
     * @throws \App\Core\Exceptions\HttpResponseException On response termination
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'add-review';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: /");
            exit;
        }

        if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            http_response_code(403);
            exit('Neplatný bezpečnostný token.');
        }

        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        $username = $_SESSION['username'] ?? 'Používateľ';
        $company_id = request()->post('company_id') ?? 0;
        $rating = (int) (request()->post('rating') ?? 5);
        $comment = trim(request()->post('comment') ?? '');

        if (!$company_id || empty($comment)) {
            $_SESSION['flash_error'] = "Vyplňte všetky polia.";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit;
        }
        // Zistíme či už používateľ hodnotil túto firmu
        $db = Database::getInstance();
        if ($db->fetchRow("SELECT id FROM company_reviews WHERE company_id = ? AND user_name = ?", [$company_id, $username])) {
            $_SESSION['flash_error'] = "Pre túto firmu ste už pridali hodnotenie.";
        } else {
            $user_id = $_SESSION['user_id'];
            try {
                $db->execute(
                    "INSERT INTO company_reviews (company_id, user_id, user_name, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, NOW())",
                    [$company_id, $user_id, $username, $rating, $comment]
                );

                // Update global rating cache
                \App\Models\Review::syncRating($company_id);

                $_SESSION['flash_success'] = "Vaše hodnotenie bolo úspešne pridané!";
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (\Exception $e) {
                $_SESSION['flash_error'] = "Nastala chyba pri ukladaní hodnotenia.";
            }
        }

        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    }
}
