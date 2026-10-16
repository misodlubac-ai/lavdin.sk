<?php

namespace App\Controllers\Api;

use App\Core\Classes\BaseController;
use App\Core\Classes\Database;

/**
 * Point-of-Sale (POS) API Controller for fetching active inventory and recording in-person checkouts.
 *
 * Depends on:
 * - `App\Core\Classes\BaseController`, `App\Core\Classes\Database`
 * - Tables: `services`, `products`, `pos_transactions`, `pos_transaction_items`
 * - Called by: `app/Views/Admin/pos.php` frontend POS register via AJAX.
 */
class ApiPosController extends BaseController
{
    /**
     * Returns active services and retail products for the current company's POS terminal.
     *
     * @return void
     */
    public function getInventory()
    {
        $this->requireMethod('GET');
        header('Content-Type: application/json');

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            echo json_encode(['success' => false, 'error' => 'Not authenticated']);
            return;
        }

        $db = Database::getInstance();

        // Fetch services
        $services = $db->fetchAll(
            "SELECT id, name, price, duration, description FROM services 
            WHERE company_id = ? AND is_active = 1 
            ORDER BY category_id, name",
            [$company_id]
        );

        // Fetch retail products
        $products = $db->fetchAll(
            "SELECT id, name, price, stock_quantity, image FROM products 
            WHERE company_id = ? AND type = 'retail' AND is_active = 1 
            ORDER BY name",
            [$company_id]
        );

        echo json_encode([
            'success' => true,
            'data' => [
                'services' => $services,
                'products' => $products
            ]
        ]);
    }

    /**
     * Processes a POS cart checkout inside a database transaction and decrements finite product stock.
     *
     * @return void
     */
    public function checkout()
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        header('Content-Type: application/json');

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            echo json_encode(['success' => false, 'error' => 'Not authenticated']);
            return;
        }

        $input = ($GLOBALS['JSON_INPUT'] ?? json_decode(($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input")), true));
        if (!$input) {
            $input = request()->getPostArray();
        }

        $cart = $input['cart'] ?? [];
        $payment_method = $input['payment_method'] ?? 'cash';
        $tip_amount = isset($input['tip_amount']) ? floatval($input['tip_amount']) : 0.00;

        if (empty($cart)) {
            echo json_encode(['success' => false, 'error' => 'Košík je prázdny.']);
            return;
        }

        $db = Database::getInstance();
        $total_price = 0;

        foreach ($cart as $item) {
            $total_price += ($item['price'] * $item['quantity']);
        }

        // PAY-002: Prevent zero-amount checkout with cash/card payment methods
        if ($total_price <= 0 && $tip_amount <= 0) {
            if (in_array($payment_method, ['cash', 'card', 'hotovost', 'karta'])) {
                echo json_encode([
                    'success' => false,
                    'error'   => 'Celková suma je 0 €. Nie je možné spracovať platbu kartou ani hotovosťou pre nulový účet.'
                ]);
                return;
            }
            // Allow zero-amount as "free" / complimentary
            $payment_method = 'free';
        }

        try {
            $db->execute("BEGIN");

            // Create Transaction
            $db->execute(
                "INSERT INTO pos_transactions (company_id, total_price, tip_amount, payment_method, status) VALUES (?, ?, ?, ?, 'completed')",
                [$company_id, $total_price, $tip_amount, $payment_method]
            );
            $transaction_id = $db->lastInsertId();

            // Insert Items and deduct inventory
            foreach ($cart as $item) {
                $db->execute(
                    "INSERT INTO pos_transaction_items (transaction_id, item_type, item_id, quantity, price) VALUES (?, ?, ?, ?, ?)",
                    [$transaction_id, $item['type'], $item['id'], $item['quantity'], $item['price']]
                );

                if ($item['type'] === 'product') {
                    // Deduct stock if not unlimited (-1), ensuring sufficient quantity
                    $affected = $db->execute(
                        "UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ? AND company_id = ? AND stock_quantity >= ?",
                        [$item['quantity'], $item['id'], $company_id, $item['quantity']]
                    );
                    if ($affected === 0) {
                        // Check if the product has unlimited stock (-1)
                        $currentStock = $db->fetchValue(
                            "SELECT stock_quantity FROM products WHERE id = ? AND company_id = ?",
                            [$item['id'], $company_id]
                        );
                        if ($currentStock !== null && (int)$currentStock !== -1) {
                            $db->execute("ROLLBACK");
                            echo json_encode([
                                'success' => false,
                                'error' => 'Nedostatok produktu na sklade: ' . ($item['name'] ?? 'ID ' . $item['id'])
                            ]);
                            return;
                        }
                    }
                }
            }

            $db->execute("COMMIT");
            // UPDATE 3 [UX-POS-PAYMENT]: return authoritative receipt fields so the UI can confirm what was actually recorded.
            /* OLD CODE (Update 3)
            echo json_encode(['success' => true, 'transaction_id' => $transaction_id]);
            DÔVOD: Pôvodná odpoveď neobsahovala sumu, spôsob ani stav; UI po úspechu iba vyprázdnilo košík a používateľ nemal dôkaz, čo sa zaevidovalo.
            KEDY VRÁTIŤ: Nie je potrebné pri súčasnom POS; extra JSON polia sú spätne kompatibilné.
            */
            echo json_encode([
                'success' => true,
                'transaction_id' => $transaction_id,
                'total_price' => round($total_price + $tip_amount, 2),
                'tip_amount' => round($tip_amount, 2),
                'payment_method' => $payment_method,
                'status' => 'completed',
            ]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            $db->execute("ROLLBACK");
            echo json_encode(['success' => false, 'error' => 'Nastala chyba pri spracovaní platby.']);
        }
    }
}
