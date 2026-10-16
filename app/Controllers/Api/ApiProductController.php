<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Models\Product;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * API Controller for listing, creating, updating, and deleting company catalog products.
 *
 * Depends on:
 * - `App\Models\Product`, `App\Core\Classes\Database`, `App\Core\Http\Request`, `App\Core\Http\Response`
 * - Enforces `manage_products` permission and CSRF validation on mutating endpoints.
 */
class ApiProductController extends \App\Core\Classes\BaseController
{
    /**
     * Lists active products for a given `company_id`.
     *
     * @param Request $request
     * @return Response
     */
    public function list(Request $request): Response
    {
        $companyId = (int) $request->get('company_id', 0);
        if ($companyId <= 0) {
            return Response::json(['success' => false, 'message' => 'Invalid company ID'], 400);
        }

        $products = Product::where('company_id', $companyId);

        // Filter out inactive manually or add advanced where clauses in BaseModel
        $activeProducts = array_filter($products, function ($p) {
            return (int) $p['is_active'] === 1;
        });

        return Response::json(['success' => true, 'data' => array_values($activeProducts)]);
    }

    /**
     * Creates a new product for the authenticated tenant after validating price, stock, and slug uniqueness.
     *
     * @param Request $request
     * @return Response
     */
    public function create(Request $request): Response
    {
        $this->requireCsrf();
        $this->requirePermission('manage_products');

        $companyId = (int) ($_SESSION['company_id'] ?? 0);
        $name = trim($request->post('name', ''));
        $description = trim($request->post('description', ''));
        $price = (float) $request->post('price', 0.0);
        $stock = (int) $request->post('stock', -1);
        $slug = trim($request->post('slug', ''));
        $status = trim($request->post('status', 'active'));
        if (!in_array($status, ['active', 'paused', 'concept'])) {
            $status = 'active';
        }

        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        } else {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug), '-'));
        }

        if (empty($name) || $companyId <= 0) {
            return Response::json(['success' => false, 'message' => 'Missing required fields'], 400);
        }
        // UPDATE 2 [PROD-VALID-001]: -1 is the documented unlimited-stock sentinel; lower values and negative prices are invalid.
        if ($price < 0 || $stock < -1) {
            return Response::json(['success' => false, 'message' => 'Cena nemôže byť záporná a sklad nemôže byť menší ako -1.'], 422);
        }
        // UPDATE 2 [PROD-SLUG-001]: reject a duplicate company-local slug before INSERT so the UI gets a usable error instead of a DB exception.
        if ($slug !== '' && Database::getInstance()->fetchValue('SELECT id FROM products WHERE company_id = ? AND slug = ? LIMIT 1', [$companyId, $slug])) {
            return Response::json(['success' => false, 'message' => 'Produkt s týmto URL identifikátorom už existuje.'], 409);
        }

        $id = Product::create([
            'company_id' => $companyId,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'stock' => $stock,
            'slug' => $slug,
            'is_active' => $status === 'active' ? 1 : 0
        ]);

        return Response::json([
            'success' => true,
            'data' => ['id' => $id],
            'message' => 'Product created successfully'
        ]);
    }

    /**
     * Updates an existing company product after verifying tenant ownership and slug uniqueness.
     *
     * @param Request $request
     * @return Response
     */
    public function update(Request $request): Response
    {
        $this->requireCsrf();
        $this->requirePermission('manage_products');

        $id = (int) $request->post('id', 0);
        $companyId = (int) ($_SESSION['company_id'] ?? 0);
        $name = trim($request->post('name', ''));
        $description = trim($request->post('description', ''));
        $price = (float) $request->post('price', 0.0);
        $stock = (int) $request->post('stock', -1);
        $slug = trim($request->post('slug', ''));
        $status = trim($request->post('status', 'active'));
        if (!in_array($status, ['active', 'paused', 'concept'])) {
            $status = 'active';
        }

        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        } else {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug), '-'));
        }

        if ($id <= 0 || $companyId <= 0 || empty($name)) {
            return Response::json(['success' => false, 'message' => 'Missing required fields'], 400);
        }
        // UPDATE 2 [PROD-VALID-001/PROD-SLUG-001]: validate value range, ownership and company-local slug uniqueness before UPDATE.
        if ($price < 0 || $stock < -1) {
            return Response::json(['success' => false, 'message' => 'Cena nemôže byť záporná a sklad nemôže byť menší ako -1.'], 422);
        }
        $db = Database::getInstance();
        if (!$db->fetchValue('SELECT id FROM products WHERE id = ? AND company_id = ? LIMIT 1', [$id, $companyId])) {
            return Response::json(['success' => false, 'message' => 'Produkt sa nenašiel.'], 404);
        }
        if ($slug !== '' && $db->fetchValue('SELECT id FROM products WHERE company_id = ? AND slug = ? AND id <> ? LIMIT 1', [$companyId, $slug, $id])) {
            return Response::json(['success' => false, 'message' => 'Produkt s týmto URL identifikátorom už existuje.'], 409);
        }

        Product::update($id, [
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'stock' => $stock,
            'slug' => $slug,
            'is_active' => $status === 'active' ? 1 : 0
        ]);

        return Response::json(['success' => true, 'message' => 'Product updated successfully']);
    }

    /**
     * Deletes a product record by ID.
     *
     * @param Request $request
     * @return Response
     */
    public function delete(Request $request): Response
    {
        $this->requireCsrf();
        $this->requirePermission('manage_products');

        $id = (int) $request->post('id', 0);
        $companyId = (int) ($_SESSION['company_id'] ?? 0);

        if ($id <= 0 || $companyId <= 0) {
            return Response::json(['success' => false, 'message' => 'Missing required fields'], 400);
        }

        Product::delete($id);

        return Response::json(['success' => true, 'message' => 'Product deleted successfully']);
    }
}
