<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use App\Models\Review;

use function defined;
use function intval;
use function is_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * API Controller for submitting and paginating customer reviews on company profiles.
 *
 * Depends on:
 * - `App\Models\Review`, `App\Services\LegalAcceptanceService`, `App\Core\Classes\Database`
 * - Helpers: `verify_csrf_token()`, `log_action()`, `request()`
 * - Tables: `company_reviews`, `users`
 */
class ApiReviewController extends \App\Core\Classes\BaseController
{
    /**
     * Validates and submits a customer review for a company.
     *
     * Enforces authentication, Community Rules acceptance (`LegalAcceptanceService`), self-review prevention
     * for company admins, CSRF token validation, and daily per-company duplicate rate limiting.
     *
     * @return void
     */
    public function submit(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        // UPDATE 1 VERIFIED: review creation is already login-only on the backend.
        $user_id = $_SESSION['user_id'] ?? null;
        if ($user_id) {
            if (!\App\Services\LegalAcceptanceService::hasAccepted((int)$user_id, 'community')) {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'community_acceptance_required' => true, 'error' => 'community_acceptance_required', 'error_code' => 'COMMUNITY_RULES_REQUIRED', 'message' => 'Pred pridaním recenzie je potrebné prijať Pravidlá komunity.']);
                exit;
            }
        }
        // Do not require a Lavdin booking for every review and do not add an "Overená rezervácia" badge until real verification exists.

        $role = $_SESSION['role'] ?? '';
        $is_admin = $role === 'company_admin' || $role === 'superadmin';
        $is_admin_on_own_page = false;

        $raw = ($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"));
        $data = json_decode($raw, true) ?: request()->getPostArray();

        if ($is_admin) {
            $req_company_id = intval($data['company_id'] ?? 0);
            if ($req_company_id && isset($_SESSION['company_id']) && $req_company_id === intval($_SESSION['company_id'])) {
                $is_admin_on_own_page = true;
            }
        }

        if ($is_admin && $is_admin_on_own_page) {
            log_action("Review - LaketHned");
            $this->jsonResponse(false, [], 'Prístup odmietnutý.', 403);
        }

        if (!is_array($data)) {
            log_action("Review - Invalid Data");
            $this->jsonResponse(false, [], 'Neplatný formát dát.', 400);
        }

        if (!isset($data['csrf_token']) || !verify_csrf_token($data['csrf_token'])) {
            log_action("Review blocked (CSRF failure)");
            $this->jsonResponse(false, [], 'Neplatná požiadavka (CSRF).', 403);
        }

        $company_id = intval($data['company_id'] ?? 0);
        $rating = intval($data['rating'] ?? 5);
        $comment = trim($data['comment'] ?? '');
        $user_id = $_SESSION['user_id'];
        $user_name = trim($_SESSION['name'] ?? ($_SESSION['meno'] ?? '') . ' ' . ($_SESSION['priezvisko'] ?? ''));

        if (empty($user_name) && !empty($user_id)) {
            $db_user = Database::getInstance()->fetchRow("SELECT firstname, lastname FROM users WHERE id = ?", [$user_id]);
            if ($db_user) {
                $user_name = trim($db_user['firstname'] . ' ' . $db_user['lastname']);
                $_SESSION['name'] = $user_name;
                $_SESSION['meno'] = $db_user['firstname'];
                $_SESSION['priezvisko'] = $db_user['lastname'];
            }
        }

        if (empty($user_name)) {
            log_action("Review blocked (Missing Name)", $user_id);
            $this->jsonResponse(false, [], 'Pre pridanie recenzie musíte mať vyplnené meno v profile.', 401);
        }

        if (!$company_id || empty($comment) || $rating < 1 || $rating > 5) {
            log_action("Review - Validation failed", null, ["company_id" => $company_id, "rating" => $rating]);
            $this->jsonResponse(false, [], 'Vyplňte všetky polia správne.', 400);
        }

        if (Review::hasReviewedToday($company_id, $user_id)) {
            log_action("Review - Duplicate blocked", $user_id, ["company_id" => $company_id]);
            $this->jsonResponse(false, [], 'Dnes ste už pridali recenziu pre túto firmu.', 429);
        }

        $success = Review::addReview($company_id, $user_id, $user_name, $rating, $comment);

        if ($success) {
            log_action("Review - Success", null, ["company_id" => $company_id]);
            $this->jsonResponse(true, [], 'Recenzia bola úspešne pridaná!');
        } else {
            log_action("Review - Insert failed", null, ["company_id" => $company_id]);
            $this->jsonResponse(false, [], 'Chyba pri ukladaní do databázy.', 500);
        }
    }

    /**
     * Fetches paginated reviews and total count for a specified company.
     *
     * @return void
     */
    public function get(): void
    {
        $this->requireMethod('GET');

        $company_id = intval(request()->get('company_id') ?? 0);
        $offset = intval(request()->get('offset') ?? 3);
        $limit = 5;

        if (!$company_id) {
            $this->jsonResponse(false, [], 'Missing company_id', 400);
        }

        $reviews = Review::getCompanyReviews($company_id, $limit, $offset);
        $total = Review::getTotalReviews($company_id);

        $this->jsonResponse(true, [
            'reviews' => $reviews,
            'has_more' => $offset + $limit < $total,
            'total' => $total
        ]);
    }
}
