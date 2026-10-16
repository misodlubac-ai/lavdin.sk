<?php

declare(strict_types=1);

/**
 * PermissionGuard Authorization & Tier-Gatekeeper Subsystem
 *
 * Enforces fine-grained Role-Based Access Control (RBAC) and Subscription Feature Gating:
 * 1. Superadmin Privilege: Unconditionally bypasses checks, unless impersonating or simulating a role.
 * 2. Subscription Tier Limits: Validates whether the tenant company's billing plan
 *    (free, standard, premium, ultimate) includes the requested permission feature.
 * 3. Trial Boost Exceptions: Permits trial tenants to access selected trial boost modules.
 * 4. Company Admin Privilege: Default owners (`admin` or `company_admin` without custom role)
 *    inherit full access to all features provided by their subscription tier.
 * 5. Custom Staff Roles: Inspects JSON permission matrices defined in `company_roles.permissions`.
 * 6. In-Memory Request Caching: Memoizes resolved queries to eliminate duplicate database hits.
 *
 * Architectural Role: Kernel Authorization & Access Control
 * Upstream Callers:
 *   - Controllers: Admin dashboard and settings controllers, API endpoints.
 *   - Middleware: `RoleMiddleware`, `AuthMiddleware`.
 *   - Views: Navigation menus, module visibility toggles (`user_can()`, `user_has_permission()`).
 * Downstream Dependencies:
 *   - `App\Core\Classes\Database`: PDO connection.
 *   - Helpers: `company_has_module()`, `plan_has_feature()`, `is_module_active()`, `lavdin_active_simulated_tier()`.
 * Database Tables:
 *   - `users`: User role and tenant association.
 *   - `companies`: Subscription plan and trial status.
 *   - `company_roles`: Granular staff permission definitions.
 */
namespace App\Core;

use App\Core\Classes\Database;

use function array_key_exists;
use function company_has_module;
use function defined;
use function function_exists;
use function in_array;
use function is_array;
use function is_module_active;
use function json_decode;
use function lavdin_active_simulated_tier;
use function plan_has_feature;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Access control evaluator determining user and tenant feature authorization.
 */
class PermissionGuard
{
    /**
     * Database singleton instance.
     *
     * @var Database
     */
    private Database $db;

    // Cache for the current request
    /** @var array<int, array<string, bool>> Cached permission evaluation results per user */
    private array $userPermissionsCache = [];
    /** @var array<int, ?array> Cached user entity metadata */
    private array $userContextCache = [];
    /** @var array<int, ?array> Cached company tier and subscription records */
    private array $companyCache = [];
    /** @var array<string, ?array> Cached decoded JSON permissions per company role */
    private array $rolePermissionsCache = [];

    /**
     * Instantiate PermissionGuard and bind database handle.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Check if a given user ID has a specific permission key.
     *
     * Evaluates permission against simulated session roles, superadmin privileges,
     * tenant billing tier boundaries, and custom role permissions.
     *
     * @param int $userId Authenticated user primary key
     * @param string $permissionKey Feature or capability slug (e.g. 'website', 'clients', 'pos')
     * @return bool True if authorized, false otherwise
     */
    public function hasPermission(int $userId, string $permissionKey): bool
    {
        if (isset($this->userPermissionsCache[$userId]) && array_key_exists($permissionKey, $this->userPermissionsCache[$userId])) {
            return $this->userPermissionsCache[$userId][$permissionKey];
        }

        if (!array_key_exists($userId, $this->userContextCache)) {
            $this->userContextCache[$userId] = $this->db->fetchRow(sql: "SELECT role, company_role_id, company_id FROM users WHERE id = ?", params: [$userId]);
        }
        $user = $this->userContextCache[$userId];

        if (!$user) {
            $this->userPermissionsCache[$userId][$permissionKey] = false;
            return false;
        }

        $baseRole = $user['role'] ?? '';
        $companyRoleId = $user['company_role_id'] ? (int) $user['company_role_id'] : null;
        $companyId = $user['company_id'] ? (int) $user['company_id'] : null;

        // Respect simulated role
        if ($baseRole === 'superadmin' && !empty($_SESSION['simulated_role'])) {
            $baseRole = $_SESSION['simulated_role'];
            if (empty($companyId) && !empty($_SESSION['simulated_company_id'])) {
                $companyId = (int) $_SESSION['simulated_company_id'];
            }
        }

        // Superadmins bypass all permission checks
        if ($baseRole === 'superadmin') {
            $this->userPermissionsCache[$userId][$permissionKey] = true;
            return true;
        }

        $superadmin_reimpersonate = !empty($_SESSION['impersonator_id']);
        if ($superadmin_reimpersonate && $permissionKey === 'superadmin_reimpersonate') {
            $this->userPermissionsCache[$userId][$permissionKey] = true;
            return true;
        }

        // Feature / Plan gating for companies
        if ($companyId) {
            if (!array_key_exists($companyId, $this->companyCache)) {
                $this->companyCache[$companyId] = $this->db->fetchRow(sql: "SELECT billing_plan, subscription_status FROM companies WHERE id = ?", params: [$companyId]);
            }
            $company = $this->companyCache[$companyId];
            $plan = $company['billing_plan'] ?? 'free';
            if (function_exists('lavdin_active_simulated_tier') && $sim = lavdin_active_simulated_tier()) {
                $plan = $sim;
            }
            $status = $company['subscription_status'] ?? 'free';
            $is_trial = $status === 'trial';

            // Special strict lock: Website permission is strictly locked to whether customer purchased at least standard tier (premium)
            if ($permissionKey === 'website' || $permissionKey === 'own_web') {
                $is_premium = $plan !== 'free' && !empty($plan);
                if (!$is_premium) {
                    $this->userPermissionsCache[$userId][$permissionKey] = false;
                    return false;
                }
                // Enforce module customization: Has the company disabled the website module?
                if (function_exists('company_has_module') && !company_has_module($companyId, 'website')) {
                    $this->userPermissionsCache[$userId][$permissionKey] = false;
                    return false;
                }
                if (in_array($baseRole, ['company_admin', 'admin'], true) && $companyRoleId === null) {
                    $this->userPermissionsCache[$userId][$permissionKey] = true;
                    return true;
                }
            }

            $has_feature = function_exists(function: 'plan_has_feature') ? plan_has_feature(plan: $plan, permission: $permissionKey) : true;

            // 1. Enforce Tier Limits
            if (!$has_feature) {
                // If it's a trial, they might have picked this feature as a "Boost"
                if ($is_trial) {
                    if ($permissionKey === 'module_toggling') {
                        // Allowed explicitly so they can manage their boosts!
                    } elseif (function_exists(function: 'is_module_active') && is_module_active(companyId: $companyId, module: $permissionKey)) {
                        // Allowed via Boost! Let them through.
                    } else {
                        $this->userPermissionsCache[$userId][$permissionKey] = false;
                        return false;
                    }
                } else {
                    $this->userPermissionsCache[$userId][$permissionKey] = false;
                    return false;
                }
            } else {
                // 2. Enforce Module Customization: Has the Ultimate user disabled this UI module?
                if (function_exists(function: 'is_module_active') && !is_module_active(companyId: $companyId, module: $permissionKey)) {
                    $this->userPermissionsCache[$userId][$permissionKey] = false;
                    return false;
                }
            }
        }

        // If the user is the main company owner/admin and has no custom role applied, they have full access (to whatever their tier allows).
        if (in_array($baseRole, ['company_admin', 'admin']) && $companyRoleId === null) {
            $this->userPermissionsCache[$userId][$permissionKey] = true;
            return true;
        }

        // If the user has a custom role, fetch permissions from company_roles scoped to their company
        if ($companyRoleId && $companyId) {
            $cacheKey = "{$companyId}:{$companyRoleId}";
            if (!array_key_exists($cacheKey, $this->rolePermissionsCache)) {
                $roleData = $this->db->fetchRow("SELECT permissions FROM company_roles WHERE id = ? AND company_id = ?", [$companyRoleId, $companyId]);
                $decoded = ($roleData && !empty($roleData['permissions'])) ? json_decode($roleData['permissions'], true) : null;
                $this->rolePermissionsCache[$cacheKey] = is_array($decoded) ? $decoded : null;
            }
            $permissions = $this->rolePermissionsCache[$cacheKey];
            if (is_array($permissions)) {
                $hasIt = in_array($permissionKey, $permissions, true) || $permissionKey === 'website' && in_array('own_web', $permissions, true) || $permissionKey === 'own_web' && in_array('website', $permissions, true);
                $this->userPermissionsCache[$userId][$permissionKey] = $hasIt;
                return $hasIt;
            }
        }

        $this->userPermissionsCache[$userId][$permissionKey] = false;
        return false;
    }
}
