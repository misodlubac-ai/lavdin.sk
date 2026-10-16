<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use App\Core\Http\Request;
use App\Core\Http\Response;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Controller handling shopping cart items and Stripe checkout initiation.
 */
class ApiCartController extends \App\Core\Classes\BaseController
{
    /**
     * Adds an item to the shopping cart session or increments quantity.
     *
     * @param Request $request
     * @return Response
     */
    public function add(Request $request): Response
    {
        $this->requireCsrf();
        $itemId = (int) $request->post('item_id', 0);
        $type = trim($request->post('type', 'product'));
        $quantity = (int) $request->post('quantity', 1);

        if ($itemId <= 0 || $quantity <= 0) {
            return Response::json(['success' => false, 'message' => 'Neplatné dáta.'], 400);
        }

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $key = "{$type}_$itemId";
        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$key] = [
                'id' => $itemId,
                'type' => $type,
                'quantity' => $quantity
            ];
        }

        $cartCount = array_sum(array_column($_SESSION['cart'], 'quantity'));

        return Response::json(['success' => true, 'cart_count' => $cartCount]);
    }

    /**
     * Processes shopping cart contents and initiates Stripe checkout session.
     *
     * @param Request $request
     * @return void
     */
    public function checkout(Request $request): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $cart = $_SESSION['cart'] ?? [];
        if (empty($cart)) {
            header('Location: /cart?error=empty');
            exit;
        }

        $db = Database::getInstance();
        $lineItems = [];
        $totalPrice = 0.0;
        $orderMetadata = [];

        foreach ($cart as $key => $item) {
            if ($item['type'] === 'product') {
                $product = $db->fetchRow("SELECT * FROM products WHERE id = ?", [$item['id']]);
                if ($product) {
                    $price = (float)$product['price'];
                    $totalPrice += $price * $item['quantity'];

                    $lineItems[] = [
                        'price_data' => [
                            'currency' => 'eur',
                            'product_data' => [
                                'name' => $product['name'],
                                'description' => mb_substr($product['description'] ?? '', 0, 100),
                            ],
                            'unit_amount' => (int)round($price * 100),
                        ],
                        'quantity' => (int)$item['quantity'],
                    ];

                    $orderMetadata[] = $item['id'] . ':' . $item['quantity'];
                }
            }
        }

        if (empty($lineItems)) {
            header('Location: /cart?error=invalid_items');
            exit;
        }

        // Initialize Stripe
        $stripe = new \App\Services\Payment\StripeService();

        $domain = APP_PROTOCOL . APP_DOMAIN;
        $successUrl = "$domain/cart/success?session_id={CHECKOUT_SESSION_ID}";
        $cancelUrl = "$domain/cart?error=cancelled";

        $customerEmail = $_SESSION['email'] ?? '';
        $userId = $_SESSION['user_id'] ?? 0;

        $metadata = [
            'client_reference_id' => 'CART_' . uniqid(),
            'customer_email' => $customerEmail,
            'metadata' => [
                'user_id' => $userId,
                'order_type' => 'cart',
                'items' => implode(',', $orderMetadata)
            ]
        ];

        $checkoutUrl = $stripe->createCheckoutSession($lineItems, $successUrl, $cancelUrl, $metadata);

        if ($checkoutUrl) {
            header("Location: $checkoutUrl");
            exit;
        } else {
            header('Location: /cart?error=stripe_error');
            exit;
        }
    }
}
