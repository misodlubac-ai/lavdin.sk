<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\SuperAdmin\SuperAdminCategories;
use Exception;
use App\Core\Classes\SimpleContainer;

use function defined;
use function intval;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Controller handling company category CRUD operations for superadmins.
 */
class ApiCategoryController extends \App\Core\Classes\BaseController
{
    private SuperAdminCategories $categoryService;

    /**
     * Initializes controller with container and verifies category management permissions.
     *
     * @param SimpleContainer $container
     */
    public function __construct(SimpleContainer $container)
    {
        parent::__construct($container);
        $this->requireAuth();
        // Secure it with RBAC
        $this->requirePermission('manage_categories');

        $this->categoryService = new SuperAdminCategories();
    }

    /**
     * Creates a new business category.
     *
     * @return void
     */
    public function create(): void
    {
        $input = $this->getJsonInput();

        if (empty($input['csrf_token']) || !verify_csrf_token($input['csrf_token'])) {
            $this->jsonResponse(false, [], 'Platnosť stránky vypršala. Obnovte ju a skúste znova.');
        }

        try {
            $result = $this->categoryService->create($input);
            $this->jsonResponse(true, $result, 'Kategória bola úspešne vytvorená.');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
            $this->jsonResponse(false, [], $e->getMessage());
        }
    }

    /**
     * Updates an existing category definition and attributes.
     *
     * @return void
     */
    public function update(): void
    {
        $input = $this->getJsonInput();

        if (empty($input['csrf_token']) || !verify_csrf_token($input['csrf_token'])) {
            $this->jsonResponse(false, [], 'Platnosť stránky vypršala. Obnovte ju a skúste znova.');
        }

        try {
            $id = intval($input['id'] ?? 0);
            $this->categoryService->update($id, $input);
            $this->jsonResponse(true, [], 'Kategória bola úspešne upravená.');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
            $this->jsonResponse(false, [], $e->getMessage());
        }
    }

    /**
     * Deletes a category by identifier.
     *
     * @return void
     */
    public function delete(): void
    {
        $input = $this->getJsonInput();

        if (empty($input['csrf_token']) || !verify_csrf_token($input['csrf_token'])) {
            $this->jsonResponse(false, [], 'Platnosť stránky vypršala. Obnovte ju a skúste znova.');
        }

        try {
            $id = intval($input['id'] ?? 0);
            $this->categoryService->delete($id);
            $this->jsonResponse(true, [], 'Kategória bola zmazaná.');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
            $this->jsonResponse(false, [], $e->getMessage());
        }
    }
}
