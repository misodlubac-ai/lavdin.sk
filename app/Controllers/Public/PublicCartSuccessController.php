<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Classes\View;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Public E-Commerce Checkout Success Controller
 *
 * Handles post-checkout return navigation from Stripe payments, clearing session
 * cart contents and presenting order receipt and fulfillment instructions.
 *
 * HTTP Routing Paths:
 * - GET /cart/success
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires presence of Stripe session_id in query parameters
 * - Redirects to home page if accessed without valid payment session
 *
 * Downstream Dependencies:
 * - App\Core\Classes\View: Renders 'Public/ECommerce/cart_success'
 */
class PublicCartSuccessController extends \App\Core\Classes\BaseController
{
    /**
     * Renders post-checkout confirmation view and clears session cart.
     *
     * Validates session_id query parameter, clears $_SESSION['cart'], and renders the view.
     *
     * HTTP Method: GET
     * Upstream Route: /cart/success
     * View Template: app/Views/Public/ECommerce/cart_success.php
     *
     * @return void
     */
    public function index(): void
    {
        extract($GLOBALS, EXTR_SKIP);
        $page_title = 'Úspešná platba - Lavdin';

        $sessionId = request()->get('session_id');
        if (empty($sessionId)) {
            header('Location: /');
            exit;
        }

        // Empty cart upon success
        unset($_SESSION['cart']);

        View::renderPage('Public/ECommerce/cart_success', get_defined_vars());
    }
}
