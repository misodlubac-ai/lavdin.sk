<?php

namespace App\Controllers\Superadmin;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;

use function in_array;
use function intval;

/**
 * Superadmin roles and RBAC permissions management controller.
 *
 * Manages platform role definitions, assigned user counts, permission matrix
 * updates, and role deletion guards.
 *
 * HTTP Endpoints:
 * - ANY /superadmin/roles
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - Database (PDO wrapper for querying and updating roles and role_permissions)
 * - JsLoader & View::renderPage()
 */
class SuperadminRolesController
{
    /**
     * Renders role definitions & permission matrix and handles role CRUD submissions.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/roles';

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        $page_title = 'Správa Rolí a Oprávnení';

        // Auth Check
        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header("location: /login");
            exit;
        }

        $db = Database::getInstance();
        $action = request()->post('action') ?? '';

        // Handle actions
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($action === 'create_role') {
                $name = trim(request()->post('name') ?? '');
                $display_name = trim(request()->post('display_name') ?? '');
                $description = trim(request()->post('description') ?? '');

                if (!empty($name) && !empty($display_name)) {
                    try {
                        $db->execute("INSERT INTO roles (name, display_name, description) VALUES (?, ?, ?)", [$name, $display_name, $description]);
                        $_SESSION['flash_success'] = 'Rola bola úspešne vytvorená.';
                    } catch (\App\Core\Exceptions\HttpResponseException $e) {
                        throw $e;
                    } catch (\Exception $e) {
                        $_SESSION['flash_error'] = 'Chyba pri vytváraní roly: Rola už pravdepodobne existuje.';
                    }
                }
            } elseif ($action === 'delete_role') {
                $role_id = intval(request()->post('role_id') ?? 0);
                $role = $db->fetchRow("SELECT name FROM roles WHERE id = ?", [$role_id]);
                if ($role && !in_array($role['name'], ['superadmin', 'company_admin', 'employee', 'user'])) {
                    $userCount = $db->fetchValue("SELECT COUNT(*) FROM users WHERE role = ?", [$role['name']]);
                    if ($userCount > 0) {
                        $_SESSION['flash_error'] = "Rolu nie je možné zmazať, pretože k nej je priradených $userCount používateľov.";
                    } else {
                        try {
                            $db->execute("DELETE FROM roles WHERE id = ?", [$role_id]);
                            $_SESSION['flash_success'] = 'Rola bola zmazaná.';
                        } catch (\App\Core\Exceptions\HttpResponseException $e) {
                            throw $e;
                        } catch (\Throwable $e) {
                            $_SESSION['flash_error'] = 'Chyba pri mazaní roly: ' . $e->getMessage();
                        }
                    }
                } else {
                    $_SESSION['flash_error'] = 'Túto systémovú rolu nie je možné zmazať.';
                }
            } elseif ($action === 'update_permissions') {
                $role_id = intval(request()->post('role_id') ?? 0);
                $perms = request()->post('permissions') ?? [];

                try {
                    $db->execute("DELETE FROM role_permissions WHERE role_id = ?", [$role_id]);
                    foreach ($perms as $p_id) {
                        $db->execute("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)", [$role_id, intval($p_id)]);
                    }
                    $_SESSION['flash_success'] = 'Oprávnenia pre rolu boli aktualizované.';
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (\Throwable $e) {
                    $_SESSION['flash_error'] = 'Chyba pri aktualizácii oprávnení: ' . $e->getMessage();
                }
            }

            header("Location: /superadmin/roles");
            exit;
        }
        $has_dashboard_layout = true;
        $roles = $db->fetchAll("SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role = r.name) as user_count FROM roles r ORDER BY id ASC");
        $permissions = $db->fetchAll("SELECT * FROM permissions ORDER BY group_name ASC, id ASC");

        // Group permissions by group_name
        $grouped_permissions = [];
        foreach ($permissions as $p) {
            $grouped_permissions[$p['group_name']][] = $p;
        }
        JsLoader::addScript('/assets/js/modules/pages/page_superadmin_roles.js');
        View::renderPage('Superadmin/roles', get_defined_vars());
    }
}
