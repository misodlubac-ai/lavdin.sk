<?php

namespace App\Controllers\User;

use App\Models\Client;
use Throwable;
use App\Core\Classes\View;

/**
 * Customer Bookmarked Salons & Favorites Controller
 *
 * Displays the customer's personal collection of saved business profiles, services,
 * and venues, providing an interface to navigate directly to their storefronts or
 * manage bookmarks.
 *
 * HTTP Routing Paths:
 * - ANY /user/favorites
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active session (session user_id)
 * - CSRF verification via verify_csrf_token() on AJAX removal requests
 *
 * Downstream Dependencies:
 * - App\Models\Client: Manages user favorite associations and retrieval
 * - App\Core\Classes\View: Renders 'User/favorites'
 */
class UserFavoritesController
{
    /**
     * Renders favorites listing or processes AJAX bookmark removal.
     *
     * On POST with action 'remove_favorite', validates CSRF token, unlinks the company
     * from customer favorites via Client::removeFavorite(), and responds with JSON.
     * On GET, retrieves all favorited companies and renders the view.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Route: /user/favorites
     * View Template: app/Views/User/favorites.php
     *
     * @return void
     * @throws \App\Core\Exceptions\HttpResponseException On response termination
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);

        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        $page_title = 'Obľúbené salóny - Lavdin';
        $current_page = 'favorites';
        $has_dashboard_layout = true;
        $user_id = $_SESSION['user_id'];

        $client = $GLOBALS['app']->get(Client::class);

        // Handle AJAX Remove
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && request()->hasPost('action') && request()->post('action') === 'remove_favorite') {
            try {
                if (request()->hasPost('csrf_token') && verify_csrf_token(request()->post('csrf_token'))) {
                    $cid = (int) request()->post('company_id');
                    $client->removeFavorite($user_id, $cid);
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit;
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                error_log("favorites POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Vyskytla sa interná chyba.']);
                exit;
            }
        }

        $favorites = $client->getFavorites($user_id, 1000); // effectively no limit
        $extra_style = 'style="color: rgb(255,255,255);"';

        View::renderPage('User/favorites', get_defined_vars());
    }
}
