<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use Exception;
use Throwable;
use App\Models\Media;
use App\Models\User;
use App\Models\CRM;
use App\Models\Company;

if (!defined('IN_LAVDIN')) {
    exit;
}


/**
 * CRM & Social Contact API Controller for managing user-to-company contacts, favorites, chat user lookups, and client notes.
 *
 * Depends on:
 * - `App\Models\CRM`, `App\Models\User`, `App\Models\Company`, `App\Models\Media`
 * - `App\Core\Classes\Database`, `App\Core\Classes\BaseController`
 * - Tables: `users`, `companies`, `user_contacts`, `user_favorites`, `client_notes`
 */
class ApiCrmController extends \App\Core\Classes\BaseController
{
    /**
     * Adds a company to the authenticated user's contact list and redirects to the internal chat with the company admin.
     *
     * @return void
     */
    public function addContact(): void
    {
        $this->requireMethod('GET');

        if (!isset($_SESSION['user_id'])) {
            $curr_uri = $_SERVER['REQUEST_URI'] ?? '/';
            header("Location: /login?auth_redirect=1&return_to=" . urlencode($curr_uri));
            exit();
        }

        $userId = $_SESSION['user_id'];
        $companyId = request()->get('company_id') ?? null;

        if (!$companyId) {
            die("Firma nebola špecifikovaná.");
        }

        if (!Database::getInstance()->fetchValue("SELECT name FROM companies WHERE id = ?", [$companyId])) {
            die("Firma nebola nájdená.");
        }

        $this->container->get(User::class)->addContact($userId, $companyId);

        $admin = Database::getInstance()->fetchRow("SELECT username FROM users WHERE company_id = ? AND role = 'company_admin' LIMIT 1", [$companyId]);

        if ($admin) {
            header("Location: /chat?user_name=" . urlencode($admin['username']));
        } else {
            header("Location: /chat");
        }
        exit();
    }

    /**
     * Searches users and company staff for the internal chat friend finder via AJAX.
     *
     * @return void
     */
    public function findFriends(): void
    {
        $this->requireMethod('GET');

        if (!isset($_SESSION['user_id'])) {
            $this->jsonResponse(false, [], 'Not logged in', 401);
        }

        if (!request()->has('ajax') || request()->get('ajax') !== '1') {
            header('Location: /chat');
            exit;
        }

        $q = trim(request()->get('q') ?? '');
        if ($q === '') {
            $this->jsonResponse(true, ['results' => []]);
        }

        try {
            $db = Database::getInstance();
            $results = $this->search_users_local($q, $db);
            $this->jsonResponse(true, ['results' => $results]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in CrmController@findFriends: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Search failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Executes a role-filtered SQL search over `users` and formats online status, role badge, and avatar URLs.
     *
     * @param string $query
     * @param Database $db
     * @return array
     */
    private function search_users_local(string $query, Database $db): array
    {
        $me = $_SESSION['username'];
        $role = $_SESSION['role'] ?? 'user';
        $search = "%$query%";
        $userId = $_SESSION['user_id'];

        $rows = ($role === 'user') ? $db->fetchAll(
            "SELECT u.id, u.username, u.user_profile, u.role, u.last_active, u.company_id,
                     (SELECT 1 FROM user_contacts uc WHERE uc.user_id = ? AND uc.company_id = u.company_id LIMIT 1) as is_contact
                     FROM users u
                     WHERE u.username != ?
                       AND u.role IN ('superadmin','company_admin','employee')
                       AND (u.username LIKE ? OR u.firstname LIKE ? OR u.lastname LIKE ? OR u.email LIKE ?)
                     ORDER BY u.username ASC LIMIT 30",
            [$userId, $me, $search, $search, $search, $search]
        ) : $db->fetchAll(
            "SELECT u.id, u.username, u.user_profile, u.role, u.last_active, u.company_id,
                     (SELECT 1 FROM user_contacts uc WHERE uc.user_id = ? AND uc.company_id = u.company_id LIMIT 1) as is_contact
                     FROM users u
                     WHERE u.username != ?
                       AND (u.username LIKE ? OR u.firstname LIKE ? OR u.lastname LIKE ? OR u.email LIKE ?)
                     ORDER BY u.username ASC LIMIT 30",
            [$userId, $me, $search, $search, $search, $search]
        );

        $results = [];
        foreach ($rows as $r) {
            $is_online = is_user_online($r['id'] ?? 0, $r['last_active']);

            $display = trim(($r['firstname'] ?? '') . ' ' . ($r['lastname'] ?? '')) ?: $r['username'];
            $badge = '';
            if ($r['role'] === 'superadmin') {
                $display = 'Lavdin Podpora';
                $badge = 'support';
            } elseif ($r['role'] === 'company_admin') {
                $badge = 'admin';
            } elseif ($r['role'] === 'employee') {
                $badge = 'employee';
            }

            $results[] = [
                'id' => $r['id'],
                'username' => $r['username'],
                'display_name' => $display,
                'avatar' => Media::getUrl($r['user_profile'] ?? '', '/assets/images/avatars/prof1.png'),
                'is_online' => $is_online,
                'role' => $r['role'],
                'badge' => $badge,
                'company_id' => $r['company_id'],
                'is_contact' => (bool) $r['is_contact'],
            ];
        }
        return $results;
    }

    /**
     * Retrieves detailed CRM profile and booking history for a user by username (`CRM::getUserData()`).
     *
     * @return void
     */
    public function getUser(): void
    {
        $this->requireMethod('GET');

        if (!isset($_SESSION['username'])) {
            $this->jsonResponse(false, [], 'Not logged in', 401);
        }

        $role = $_SESSION['role'] ?? 'user';
        if ($role !== 'company_admin' && $role !== 'superadmin' && $role !== 'employee') {
            $this->jsonResponse(false, [], 'Unauthorized', 403);
        }

        $company_id = (int) ($_SESSION['company_id'] ?? 0);
        $username = trim(request()->get('username') ?? '');

        if ($username === '') {
            $this->jsonResponse(false, [], 'Username is required', 400);
        }

        try {
            $data = CRM::getUserData($username, $company_id);

            if (!$data) {
                $this->jsonResponse(false, [], 'User not found', 404);
            }

            $this->jsonResponse(true, $data);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in CrmController@getUser: " . $e->getMessage());
            $this->jsonResponse(false, [], "Server error", 500);
        }
    }

    /**
     * Checks whether the authenticated user has saved a given company as a contact (`Company::isContact()`).
     *
     * @return void
     */
    public function isContact(): void
    {
        $this->requireMethod('GET');

        $userId = $_SESSION['user_id'] ?? null;
        $companyId = request()->get('company_id') ?? null;

        if (!$userId || !$companyId) {
            $this->jsonResponse(true, ['is_contact' => false]);
        }

        $companyModel = new Company(Database::getInstance());
        $is_contact = $companyModel->isContact($userId, $companyId);

        $this->jsonResponse(true, ['is_contact' => $is_contact]);
    }

    /**
     * Toggles the contact relationship between the authenticated user and a company (`User::toggleContact()`).
     *
     * @return void
     */
    public function toggleContact(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        // Use $GLOBALS['JSON_INPUT'] — php://input was already consumed by Security::init()
        $data = $GLOBALS['JSON_INPUT'] ?? ($GLOBALS['JSON_INPUT'] ?? json_decode(($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input")), true)) ?? [];
        $userId = $_SESSION['user_id'] ?? null;
        $companyId = (int) ($data['company_id'] ?? 0);

        if (!$userId || !$companyId) {
            if (function_exists('log_action')) {
                log_action("Contact - Missing credentials", $userId, ["company_id" => $companyId]);
            } else {
                // Ensure Database class is loaded which defines log_action at the bottom
                if (class_exists(Database::class) && function_exists('log_action')) {
                    log_action("Contact - Missing credentials", $userId, ["company_id" => $companyId]);
                }
            }
            $this->jsonResponse(false, [], 'Pre túto akciu sa musíte prihlásiť.', 401);
        }

        $userModel = new User(Database::getInstance());
        $status = $userModel->toggleContact($userId, $companyId);
        $this->jsonResponse(true, ['status' => $status]);
    }

    /**
     * Checks whether the authenticated user has favorited a given company (`Company::isFavorited()`).
     *
     * @return void
     */
    public function isFavorite(): void
    {
        $this->requireMethod('GET');

        $userId = $_SESSION['user_id'] ?? null;
        $companyId = (int) (request()->get('company_id') ?? 0);

        if (!$userId || !$companyId) {
            $this->jsonResponse(true, ['is_favorite' => false]);
        }

        $companyModel = new Company(Database::getInstance());
        $is_fav = $companyModel->isFavorited($userId, $companyId);

        $this->jsonResponse(true, ['is_favorite' => $is_fav]);
    }

    /**
     * Toggles the favorite status of a company for the authenticated user (`User::toggleFavorite()`).
     *
     * @return void
     */
    public function toggleFavorite(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        // Use $GLOBALS['JSON_INPUT'] — php://input was already consumed by Security::init()
        $data = $GLOBALS['JSON_INPUT'] ?? ($GLOBALS['JSON_INPUT'] ?? json_decode(($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input")), true)) ?? [];
        $userId = $_SESSION['user_id'] ?? null;
        $companyId = (int) ($data['company_id'] ?? 0);

        if (!$userId || !$companyId) {
            if (function_exists('log_action')) {
                log_action("Favorite - Missing credentials", $userId, ["company_id" => $companyId]);
            } else {
                if (class_exists(Database::class) && function_exists('log_action')) {
                    log_action("Favorite - Missing credentials", $userId, ["company_id" => $companyId]);
                }
            }
            $this->jsonResponse(false, [], 'Pre túto akciu sa musíte prihlásiť.', 401);
        }

        $userModel = new User(Database::getInstance());
        $status = $userModel->toggleFavorite($userId, $companyId);
        $this->jsonResponse(true, ['status' => $status]);
    }

    /**
     * Updates the internal CRM note attached to a client for the active company (`CRM::updateClientNote()`).
     *
     * @return void
     */
    public function updateClientNote(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $company_id = (int) ($_SESSION['company_id'] ?? 0);
        $client_key = trim(request()->post('client_key') ?? '');
        $note = trim(request()->post('note') ?? '');

        if (!$company_id || $client_key === '') {
            $this->jsonResponse(false, [], "Chýbajúce parametre.", 400);
        }

        try {
            if (CRM::updateClientNote($company_id, $client_key, $note)) {
                $this->jsonResponse(true, [], "Poznámka bola uložená.");
            } else {
                throw new Exception("Chyba databázy pri príprave dotazu.");
            }
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in CrmController@updateClientNote: " . $e->getMessage());
            $this->jsonResponse(false, [], "Chyba na serveri", 500);
        }
    }


}
