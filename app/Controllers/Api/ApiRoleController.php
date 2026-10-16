<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\CRM;
use App\Core\Classes\Database;
use App\Core\Classes\BaseController;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * API Controller for managing tenant-scoped RBAC roles (`company_roles`) and permission assignments.
 *
 * Depends on:
 * - `App\Core\Classes\BaseController`, `App\Core\Classes\Database`
 * - Tables: `company_roles`, `employees`, `users`
 * - Strictly scopes all queries by both `id` and `company_id` per `.agents/rules/core-architecture-guardrails.md`.
 */
class ApiRoleController extends \App\Core\Classes\BaseController
{
    private const array AVAILABLE_PERMISSIONS =
        [
            'manage_products' => 'Správa produktov',
            'manage_employees' => 'Správa zamestnancov',
            'manage_billing' => 'Správa fakturácie',
            'view_analytics' => 'Zobraziť analytiku',
            'manage_reservations' => 'Správa rezervácií',
            'manage_settings' => 'Nastavenia profilu',
            'view_marketing' => 'Správa marketingu',
            'manage_company' => 'Správa firemného profilu',
            'manage_messages' => 'Správa správ',
            'manage_support' => 'Správa podpory',
            'manage_reviews' => 'Správa recenzií'
        ];

    /**
     * Lists all custom RBAC roles and available permission keys for the authenticated company.
     *
     * @return void
     */
    public function list(): void
    {
        $this->requireMethod('GET');
        $this->requireRole('company_admin');

        $companyId = (int) ($_SESSION['company_id'] ?? 0);
        if ($companyId <= 0) {
            $this->jsonResponse(false, [], 'Neplatná firma', 400);
        }

        $db = Database::getInstance();
        $roles = $db->fetchAll("SELECT * FROM company_roles WHERE company_id = ? ORDER BY id DESC", [$companyId]);

        foreach ($roles as &$role) {
            $role['permissions'] = json_decode($role['permissions'] ?? '[]', true) ?: [];
        }

        $this->jsonResponse(true, [
            'roles' => $roles,
            'available_permissions' => self::AVAILABLE_PERMISSIONS
        ]);
    }

    /**
     * Creates a new tenant role with an allowlisted set of permission keys.
     *
     * @return void
     */
    public function create(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $this->requireRole('company_admin');

        $companyId = (int) ($_SESSION['company_id'] ?? 0);
        $data = $this->getJsonInput();
        $name = trim($data['name'] ?? '');
        $permissions = $data['permissions'] ?? [];

        if (empty($name) || $companyId <= 0) {
            $this->jsonResponse(false, [], 'Názov role je povinný', 400);
        }

        // Filter out invalid permissions
        $validPermissions = array_intersect($permissions, array_keys(self::AVAILABLE_PERMISSIONS));

        $db = Database::getInstance();
        $db->execute(
            "INSERT INTO company_roles (company_id, name, permissions) VALUES (?, ?, ?)",
            [$companyId, $name, json_encode(array_values($validPermissions))]
        );

        $this->jsonResponse(true, ['id' => $db->lastInsertId()], 'Rola bola úspešne vytvorená');
    }

    /**
     * Updates an existing tenant role's name and permission array, scoped by `id` and `company_id`.
     *
     * @return void
     */
    public function update(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $this->requireRole('company_admin');

        $companyId = (int) ($_SESSION['company_id'] ?? 0);
        $data = $this->getJsonInput();
        $id = (int) ($data['id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $permissions = $data['permissions'] ?? [];

        if ($id <= 0 || empty($name) || $companyId <= 0) {
            $this->jsonResponse(false, [], 'Neplatné údaje', 400);
        }

        $validPermissions = array_intersect($permissions, array_keys(self::AVAILABLE_PERMISSIONS));

        $db = Database::getInstance();
        $db->execute(
            "UPDATE company_roles SET name = ?, permissions = ? WHERE id = ? AND company_id = ?",
            [$name, json_encode(array_values($validPermissions)), $id, $companyId]
        );

        $this->jsonResponse(true, [], 'Rola bola úspešne upravená');
    }

    /**
     * Unassigns a tenant role from `employees` and `users` and deletes it from `company_roles`.
     *
     * @return void
     */
    public function delete(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $this->requireRole('company_admin');

        $companyId = (int) ($_SESSION['company_id'] ?? 0);
        $data = $this->getJsonInput();
        $id = (int) ($data['id'] ?? 0);

        if ($id <= 0 || $companyId <= 0) {
            $this->jsonResponse(false, [], 'Neplatné ID', 400);
        }

        $db = Database::getInstance();

        // Before deleting, nullify company_role_id in employees and users to avoid constraint/logic errors
        $db->execute("UPDATE employees SET company_role_id = NULL WHERE company_role_id = ? AND company_id = ?", [$id, $companyId]);
        $db->execute("UPDATE users SET company_role_id = NULL WHERE company_role_id = ? AND company_id = ?", [$id, $companyId]);

        $db->execute("DELETE FROM company_roles WHERE id = ? AND company_id = ?", [$id, $companyId]);

        $this->jsonResponse(true, [], 'Rola bola odstránená');
    }
}
