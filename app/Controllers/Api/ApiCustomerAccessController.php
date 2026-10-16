<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use Exception;
use App\Core\Classes\BaseController;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Controller handling customer product ordering, course enrollments, and lesson progress tracking.
 */
class ApiCustomerAccessController extends \App\Core\Classes\BaseController
{
    /**
     * Creates a customer product purchase order and order line items.
     *
     * @return void
     */
    public function orderProduct(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $this->jsonResponse(false, [], 'Unauthorized', 401);
        }

        $data = $this->getJsonInput();
        $items = $data['items'] ?? [];

        // Backwards compatibility for single product orders (just in case)
        if (empty($items) && isset($data['product_id'])) {
            $items = [
                ['product_id' => $data['product_id'], 'quantity' => $data['quantity'] ?? 1]
            ];
        }

        if (empty($items) || !is_array($items)) {
            $this->jsonResponse(false, [], 'Váš košík je prázdny.', 400);
        }

        $db = Database::getInstance();
        $user = $db->fetchRow("SELECT firstname, lastname, email FROM users WHERE id = ?", [$userId]);
        $customerName = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
        $customerEmail = $user['email'] ?? '';

        // Group items by company since a user might somehow submit mixed items,
        // though typically this is from a single tenant page.
        // For simplicity and correctness, we ensure all products belong to the same company for a single order.

        $orderCompanyId = 0;
        $totalPrice = 0.0;
        $validItems = [];

        foreach ($items as $item) {
            $productId = (int)($item['product_id'] ?? 0);
            $qty = (int)($item['quantity'] ?? 1);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }

            $product = $db->fetchRow("SELECT id, company_id, price FROM products WHERE id = ?", [$productId]);
            if (!$product) {
                continue;
            }

            if ($orderCompanyId === 0) {
                $orderCompanyId = (int)$product['company_id'];
            } elseif ($orderCompanyId !== (int)$product['company_id']) {
                $this->jsonResponse(false, [], 'Nemožno kombinovať produkty z rôznych podnikov v jednej objednávke.', 400);
            }

            $validItems[] = [
                'product_id' => $productId,
                'quantity' => $qty,
                'price' => (float)$product['price']
            ];
            $totalPrice += ((float)$product['price'] * $qty);
        }

        if (empty($validItems)) {
            $this->jsonResponse(false, [], 'Produkty neboli nájdené alebo sú neplatné.', 400);
        }

        try {
            $db->execute(
                "INSERT INTO product_orders (company_id, customer_name, customer_email, total_price, status) VALUES (?, ?, ?, ?, 'pending')",
                [$orderCompanyId, $customerName, $customerEmail, $totalPrice]
            );
            $orderId = $db->lastInsertId();

            foreach ($validItems as $vi) {
                $db->execute(
                    "INSERT INTO product_order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)",
                    [$orderId, $vi['product_id'], $vi['quantity'], $vi['price']]
                );
            }

            $this->jsonResponse(true, ['order_id' => $orderId], 'Objednávka bola úspešne vytvorená.');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->jsonResponse(false, [], 'Failed to create order', 500);
        }
    }

    /**
     * Enrolls the current authenticated user into an educational knowledge course.
     *
     * @return void
     */
    public function enrollKnowledge(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $this->jsonResponse(false, [], 'Unauthorized', 401);
        }

        $data = $this->getJsonInput();
        $knowledgeId = (int) ($data['knowledge_id'] ?? 0);

        if ($knowledgeId <= 0) {
            $this->jsonResponse(false, [], 'Missing or invalid fields', 400);
        }

        $db = Database::getInstance();

        $knowledge = $db->fetchRow("SELECT * FROM knowledges WHERE id = ?", [$knowledgeId]);
        if (!$knowledge) {
            $this->jsonResponse(false, [], 'Knowledge not found', 404);
        }

        $user = $db->fetchRow("SELECT email FROM users WHERE id = ?", [$userId]);
        $customerEmail = $user['email'] ?? '';

        $existing = $db->fetchRow("SELECT id FROM knowledge_enrollments WHERE knowledge_id = ? AND customer_email = ?", [$knowledgeId, $customerEmail]);
        if ($existing) {
            $this->jsonResponse(false, [], 'V tomto kurze ste už zapísaný.', 400);
        }

        // For this MVP, we assume free enrollment or payment handled separately
        $db->execute(
            "INSERT INTO knowledge_enrollments (knowledge_id, customer_email, status) VALUES (?, ?, 'active')",
            [$knowledgeId, $customerEmail]
        );

        $this->jsonResponse(true, ['enrollment_id' => $db->lastInsertId()], 'Enrolled successfully');
    }

    /**
     * Marks a specific course lesson/lecture as completed for the authenticated customer.
     *
     * @return void
     */
    public function markLectionComplete(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $this->jsonResponse(false, [], 'Unauthorized', 401);
        }

        $data = $this->getJsonInput();
        $lectionId = (int) ($data['lection_id'] ?? 0);
        if ($lectionId <= 0) {
            $this->jsonResponse(false, [], 'Invalid lection', 400);
        }

        $db = Database::getInstance();
        $user = $db->fetchRow("SELECT email FROM users WHERE id = ?", [$userId]);
        $customerEmail = $user['email'] ?? '';

        if (empty($customerEmail)) {
            $this->jsonResponse(false, [], 'User email not found', 400);
        }

        // Verify the lection exists and the user is enrolled in its parent knowledge (course)
        $enrollmentCheck = $db->fetchRow("
            SELECT ke.id 
            FROM practice_lections pl
            JOIN knowledge_enrollments ke ON pl.knowledge_id = ke.knowledge_id
            WHERE pl.id = ? AND ke.customer_email = ? AND ke.status = 'active'
        ", [$lectionId, $customerEmail]);

        if (!$enrollmentCheck) {
            $this->jsonResponse(false, [], 'You do not have active access to this course', 403);
        }

        try {
            $db->execute(
                "INSERT IGNORE INTO knowledge_progress (customer_email, lection_id) VALUES (?, ?)",
                [$customerEmail, $lectionId]
            );
            $this->jsonResponse(true, [], 'Lection marked as complete');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->jsonResponse(false, [], 'Failed to update progress', 500);
        }
    }
}
