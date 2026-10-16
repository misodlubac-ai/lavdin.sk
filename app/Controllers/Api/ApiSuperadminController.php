<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\SimpleContainer;
use App\Services\SuperAdmin\SuperAdmin;
use App\Services\SuperAdmin\SuperAdminCompanies;
use Throwable;

/**
 * Superadmin AJAX API Controller for managing platform users, companies, and billing tier simulations.
 *
 * Depends on:
 * - `App\Services\SuperAdmin\SuperAdmin`, `App\Services\SuperAdmin\SuperAdminCompanies`
 * - `App\Core\Classes\BaseController`, `App\Core\Classes\SimpleContainer`
 * - Enforces `superadmin_reimpersonate` permission and CSRF validation.
 */
class ApiSuperadminController extends \App\Core\Classes\BaseController
{
    /**
     * Initializes the Superadmin API controller with the DI container.
     *
     * @param SimpleContainer $container
     */
    public function __construct(SimpleContainer $container)
    {
        parent::__construct($container);
    }

    /**
     * Dispatches user management actions (`search`, `get_detail`, `update_role`, `update_user`, `verify_email`, `suspend`, `delete`, `create`, bulk actions, `get_stats`).
     *
     * @return never
     */
    public function manageUsers(): never
    {
        $this->requireMethod(method: 'POST');
        // We use permission instead of role so impersonating superadmins can reimpersonate
        $this->requirePermission(permissionKey: 'superadmin_reimpersonate');

        $this->requireCsrf();

        $action = request()->post('action') ?? '';
        $currentUserId = $this->requireAuth();

        try {
            $response = match ($action) {
                'search' => (function () {
                    $search = trim(request()->post('search') ?? '');
                    $roleFilter = trim(request()->post('role') ?? '');
                    $sort = trim(request()->post('sort') ?? 'newest');
                    $page = max(1, intval(request()->post('page') ?? 1));
                    $limit = min(100, max(10, intval(request()->post('limit') ?? 30)));
                    $statusFilter = trim(request()->post('status') ?? 'all');
                    $verifiedFilter = trim(request()->post('verified') ?? 'all');

                    $result = SuperAdmin::searchUsers($search, $roleFilter, $sort, $page, $limit, $statusFilter, $verifiedFilter);

                    // Sanitize sensitive fields from results
                    foreach ($result['data'] as &$user) {
                        unset($user['password']);
                        $user['is_verified'] = !empty($user['email_verified_at']);
                        $user['is_active'] = (int) ($user['is_active'] ?? 1);
                        $user['avatar_url'] = !empty($user['avatar'])
                            ? '/storage/uploads/avatars/' . $user['avatar']
                            : '';
                    }
                    unset($user);

                    return ['success' => true, 'data' => $result];
                })(),

                'get_detail' => (function () {
                    $userId = intval(request()->post('user_id') ?? 0);
                    if ($userId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }

                    $user = SuperAdmin::getUserDetail($userId);
                    if (!$user) {
                        return ['success' => false, 'error' => 'not_found'];
                    }

                    $user['is_verified'] = !empty($user['email_verified_at']);
                    $user['is_active'] = (int) ($user['is_active'] ?? 1);
                    $user['avatar_url'] = !empty($user['avatar']) ? '/storage/uploads/avatars/' . $user['avatar'] : '';

                    return ['success' => true, 'data' => $user];
                })(),

                'update_role' => (function () use ($currentUserId) {
                    $userId = intval(request()->post('user_id') ?? 0);
                    $newRole = trim(request()->post('role') ?? '');
                    if ($userId <= 0 || empty($newRole)) {
                        return ['success' => false, 'error' => 'missing_params'];
                    }
                    if ($userId === $currentUserId) {
                        return ['success' => false, 'error' => 'self_action'];
                    }

                    return SuperAdmin::updateUserRole($userId, $newRole);
                })(),

                'update_user' => (function () use ($currentUserId) {
                    $userId = intval(request()->post('user_id') ?? 0);
                    if ($userId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }

                    $fields = [];
                    foreach (['username', 'email', 'firstname', 'lastname'] as $f) {
                        if (request()->hasPost($f)) {
                            $fields[$f] = request()->post($f);
                        }
                    }

                    $roleMessages = [];
                    $newRole = trim(request()->post('role') ?? '');
                    if (!empty($newRole) && $userId !== $currentUserId) {
                        $roleResult = SuperAdmin::updateUserRole($userId, $newRole);
                        if (!$roleResult['success']) {
                            return $roleResult;
                        }
                        $roleMessages = $roleResult['messages'] ?? [];
                    }

                    if (!empty($fields)) {
                        $result = SuperAdmin::updateUserFields($userId, $fields);
                        if (!empty($roleMessages)) {
                            $result['messages'] = $roleMessages;
                        }
                        return $result;
                    }
                    return ['success' => true, 'messages' => $roleMessages];
                })(),

                'verify_email' => (function () {
                    $userId = intval(request()->post('user_id') ?? 0);
                    if ($userId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    return ['success' => SuperAdmin::verifyUserEmail($userId)];
                })(),

                'unverify_email' => (function () {
                    $userId = intval(request()->post('user_id') ?? 0);
                    if ($userId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    return ['success' => SuperAdmin::unverifyUserEmail($userId)];
                })(),

                'suspend' => (function () use ($currentUserId) {
                    $userId = intval(request()->post('user_id') ?? 0);
                    if ($userId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    if ($userId === $currentUserId) {
                        return ['success' => false, 'error' => 'self_action'];
                    }
                    return ['success' => SuperAdmin::suspendUser($userId)];
                })(),

                'unsuspend' => (function () {
                    $userId = intval(request()->post('user_id') ?? 0);
                    if ($userId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    return ['success' => SuperAdmin::unsuspendUser($userId)];
                })(),

                'delete' => (function () use ($currentUserId) {
                    $userId = intval(request()->post('user_id') ?? 0);
                    if ($userId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    if ($userId === $currentUserId) {
                        return ['success' => false, 'error' => 'self_action'];
                    }
                    return SuperAdmin::deleteUser($userId, $currentUserId);
                })(),

                'create' => (function () {
                    $data = [
                        'username' => trim(request()->post('username') ?? ''),
                        'email' => trim(request()->post('email') ?? ''),
                        'password' => request()->post('password') ?? '',
                        'role' => trim(request()->post('role') ?? 'user'),
                        'firstname' => trim(request()->post('firstname') ?? ''),
                        'lastname' => trim(request()->post('lastname') ?? ''),
                        'send_activation' => !empty(request()->post('send_activation')),
                    ];
                    return SuperAdmin::createUser($data);
                })(),

                'bulk_suspend' => (function () use ($currentUserId) {
                    $ids = json_decode(request()->post('user_ids') ?? '[]', true);
                    if (!is_array($ids) || empty($ids)) {
                        return ['success' => false, 'error' => 'no_ids'];
                    }
                    $success = 0;
                    $failed = 0;
                    foreach ($ids as $id) {
                        $id = intval($id);
                        if ($id <= 0 || $id === $currentUserId) {
                            $failed++;
                            continue;
                        }
                        if (SuperAdmin::suspendUser($id)) {
                            $success++;
                        } else {
                            $failed++;
                        }
                    }
                    return ['success' => true, 'suspended' => $success, 'failed' => $failed];
                })(),

                'bulk_delete' => (function () use ($currentUserId) {
                    $ids = json_decode(request()->post('user_ids') ?? '[]', true);
                    if (!is_array($ids) || empty($ids)) {
                        return ['success' => false, 'error' => 'no_ids'];
                    }
                    $success = 0;
                    $failed = 0;
                    foreach ($ids as $id) {
                        $id = intval($id);
                        if ($id <= 0 || $id === $currentUserId) {
                            $failed++;
                            continue;
                        }
                        $r = SuperAdmin::deleteUser($id, $currentUserId);
                        if ($r['success']) {
                            $success++;
                        } else {
                            $failed++;
                        }
                    }
                    return ['success' => true, 'deleted' => $success, 'failed' => $failed];
                })(),

                'get_stats' => (function () {
                    return ['success' => true, 'data' => SuperAdmin::getUserStats()];
                })(),

                default => ['success' => false, 'error' => 'unknown_action']
            };

            $this->jsonResponse($response['success'] ?? false, $response['data'] ?? $response, $response['error'] ?? '');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("SuperadminApiController::manageUsers error: " . $e->getMessage());
            $this->jsonResponse(false, [], 'server_error', 500);
        }
    }

    /**
     * Dispatches company management actions (`search`, `get_detail`, `toggle_status`, `activate_trial`, `delete`, `create`, `update`, `get_stats`).
     *
     * @return never
     */
    public function manageCompanies(): never
    {
        $this->requireMethod('POST');
        $this->requirePermission(permissionKey: 'superadmin_reimpersonate');
        $this->requireCsrf();

        $action = request()->post('action') ?? '';
        $currentUserId = $this->requireAuth();

        try {
            $response = match ($action) {
                'search' => (function () {
                    $search = trim(request()->post('search') ?? '');
                    $allCompanies = SuperAdminCompanies::searchCompanies($search);

                    $statusFilter = trim(request()->post('status') ?? 'all');
                    $sort = trim(request()->post('sort') ?? 'newest');
                    $page = max(1, intval(request()->post('page') ?? 1));
                    $limit = min(100, max(10, intval(request()->post('limit') ?? 30)));

                    if ($statusFilter !== 'all') {
                        $allCompanies = array_filter($allCompanies, function ($c) use ($statusFilter) {
                            $status = $c['subscription_status'] ?? 'active';
                            return $status === $statusFilter;
                        });
                    }

                    usort($allCompanies, function ($a, $b) use ($sort) {
                        if ($sort === 'oldest') {
                            return strtotime($a['created_at']) <=> strtotime($b['created_at']);
                        }
                        if ($sort === 'alpha') {
                            return strcasecmp($a['name'], $b['name']);
                        }
                        return strtotime($b['created_at']) <=> strtotime($a['created_at']);
                    });

                    $totalRecords = count($allCompanies);
                    $totalPages = ceil($totalRecords / $limit);
                    $offset = ($page - 1) * $limit;
                    $data = array_slice($allCompanies, $offset, $limit);

                    return ['success' => true, 'data' => [
                        'data' => array_values($data),
                        'total_records' => $totalRecords,
                        'total_pages' => $totalPages,
                        'current_page' => $page
                    ]];
                })(),

                'get_detail' => (function () {
                    $companyId = intval(request()->post('company_id') ?? 0);
                    if ($companyId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }

                    $companies = SuperAdminCompanies::searchCompanies('');
                    $company = null;
                    foreach ($companies as $c) {
                        if ((int) $c['id'] === $companyId) {
                            $company = $c;
                            break;
                        }
                    }
                    if (!$company) {
                        return ['success' => false, 'error' => 'not_found'];
                    }
                    return ['success' => true, 'data' => $company];
                })(),

                'toggle_status' => (function () {
                    $companyId = intval(request()->post('company_id') ?? 0);
                    $currentStatus = request()->post('current_status') ?? 'active';
                    if ($companyId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    return ['success' => SuperAdminCompanies::toggleCompanyStatus($companyId, $currentStatus)];
                })(),

                'activate_trial' => (function () {
                    $companyId = intval(request()->post('company_id') ?? 0);
                    if ($companyId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    return ['success' => SuperAdminCompanies::activateTrial($companyId)];
                })(),

                'delete' => (function () use ($currentUserId) {
                    $companyId = intval(request()->post('company_id') ?? 0);
                    if ($companyId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    $sessionCompanyId = $_SESSION['company_id'] ?? null;
                    return SuperAdminCompanies::deleteCompany($companyId, $currentUserId, $sessionCompanyId);
                })(),

                'create' => (function () {
                    $data = [
                        'name' => trim(request()->post('name') ?? ''),
                        'subdomain' => trim(request()->post('subdomain') ?? ''),
                        'email' => trim(request()->post('email') ?? ''),
                        'phone' => trim(request()->post('phone') ?? ''),
                        'category' => trim(request()->post('category') ?? ''),
                        'subcategory' => trim(request()->post('subcategory') ?? ''),
                        'theme_layout' => trim(request()->post('theme_layout') ?? ''),
                        'billing_plan' => trim(request()->post('billing_plan') ?? ''),
                        'owner_name' => trim(request()->post('owner_name') ?? ''),
                        'owner_email' => trim(request()->post('owner_email') ?? ''),
                        'send_activation' => !empty(request()->post('send_activation')),
                    ];
                    return SuperAdminCompanies::createCompany($data);
                })(),

                'update' => (function () {
                    $companyId = intval(request()->post('company_id') ?? 0);
                    if ($companyId <= 0) {
                        return ['success' => false, 'error' => 'invalid_id'];
                    }
                    $data = [
                        'name' => trim(request()->post('name') ?? ''),
                        'subdomain' => trim(request()->post('subdomain') ?? ''),
                        'email' => trim(request()->post('email') ?? ''),
                        'phone' => trim(request()->post('phone') ?? ''),
                        'category' => trim(request()->post('category') ?? ''),
                        'subcategory' => trim(request()->post('subcategory') ?? ''),
                        'city' => trim(request()->post('city') ?? ''),
                        'billing_plan' => trim(request()->post('billing_plan') ?? ''),
                    ];
                    return SuperAdminCompanies::updateCompany($companyId, $data);
                })(),

                'get_stats' => (function () {
                    return ['success' => true, 'data' => SuperAdminCompanies::getCompanyStats()];
                })(),

                default => ['success' => false, 'error' => 'unknown_action']
            };

            $this->jsonResponse($response['success'] ?? false, $response['data'] ?? $response, $response['error'] ?? '');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("SuperadminApiController::manageCompanies error: " . $e->getMessage());
            $this->jsonResponse(false, [], 'server_error', 500);
        }
    }

    /**
     * Overrides `$_SESSION['simulated_tier']` so a superadmin or impersonator can preview subscription tier gating.
     *
     * @return never
     */
    public function simulateTier(): never
    {
        $this->requireMethod('POST');
        $this->requireAuth();

        // Custom auth check to allow both superadmin and impersonating users
        $role = $_SESSION['role'] ?? '';
        $isSuperAdmin = ($role === 'superadmin');
        $isImpersonating = !empty($_SESSION['impersonator_id']) || !empty($_SESSION['simulated_role']);

        if (!$isSuperAdmin && !$isImpersonating) {
            $this->jsonResponse(false, [], 'unauthorized', 403);
        }

        if (request()->hasPost('tier')) {
            $_SESSION['simulated_tier'] = request()->post('tier');
            $this->jsonResponse(true);
        }

        $this->jsonResponse(false, [], 'missing tier', 400);
    }
}
