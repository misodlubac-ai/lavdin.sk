<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Classes\Database;
use App\Core\Classes\View;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Public E-Commerce Shopping Cart Controller
 *
 * Manages the shopping cart view, reading active cart contents from session storage,
 * aggregating products across merchant vendors, calculating subtotals, and displaying
 * the cart checkout summary.
 *
 * HTTP Routing Paths:
 * - GET /cart
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Public guest and customer access
 * - Currently restricted to superadmin inspection during WIP phase, falling back to errors/wip
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries product details and company vendor names
 * - App\Core\Classes\View: Renders 'Public/ECommerce/cart_detail' or 'errors/wip'
 */
class PublicCartController extends \App\Core\Classes\BaseController
{
    /**
     * Renders shopping cart line items and order totals.
     *
     * Iterates session cart items, verifies product availability and pricing,
     * computes total order valuation, and renders the cart template.
     *
     * HTTP Method: GET
     * Upstream Route: /cart
     * View Template: app/Views/Public/ECommerce/cart_detail.php
     *
     * @return void
     */
    public function index(): void
    {
        extract($GLOBALS, EXTR_SKIP);
        $page_title = 'Nákupný košík - Lavdin';
        $cart = $_SESSION['cart'] ?? [];

        $db = Database::getInstance();
        $cartItems = [];
        $totalPrice = 0.0;

        if (empty($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
            $wip_feature_name = 'Nákupný košík';
            View::renderPage('errors/wip', get_defined_vars());
            return;
        }

        foreach ($cart as $key => $item) {
            $itemId = (int)$item['id'];
            $type = $item['type'];
            $quantity = (int)$item['quantity'];

            if ($type === 'product') {
                $product = $db->fetchRow("SELECT p.*, c.name as company_name FROM products p JOIN companies c ON p.company_id = c.id WHERE p.id = ?", [$itemId]);
                if ($product) {
                    $price = (float)$product['price'];
                    $subtotal = $price * $quantity;
                    $totalPrice += $subtotal;

                    $cartItems[] = [
                        'key' => $key,
                        'name' => $product['name'],
                        'company_name' => $product['company_name'],
                        'price' => $price,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                        'type' => 'Produkt'
                    ];
                }
            }
        }

        View::renderPage('Public/ECommerce/cart_detail', get_defined_vars());
    }
}
