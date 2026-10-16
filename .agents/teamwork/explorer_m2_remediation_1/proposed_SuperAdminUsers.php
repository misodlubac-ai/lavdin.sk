<?php

declare(strict_types=1);

/**
 * Lavdin Platform - SuperAdmin User Management Service
 *
 * @package   App\Services\SuperAdmin
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\SuperAdmin\UsersController (search, user detail, suspension, deletion, role promotion)
 *   - App\Services\SuperAdmin\SuperAdmin (Facade delegation)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB wrapper for user queries and transactional updates
 *   - App\Core\Auth: Dispatches user activation emails
 *   - App\Services\SuperAdmin\SuperAdminCompanies: Cascading cleanup if deleted user owns a tenant company
 * - Database Tables:
 *   - users: Core credentials, verification dates, active status, role ('user', 'employee', 'company_admin', 'superadmin')
 *   - roles: Role taxonomy reference
 *   - companies: Auto-provisions tenant companies when users are promoted to company_admin
 *   - login_history: Recent security and session audit events
 */

namespace App\Services\SuperAdmin;

use Exception;
use PDO;
use App\Core\Classes\Database;
use App\Services\SuperAdmin\SuperAdmin;
use App\Core\Auth;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing user lifecycle, administration, security states, and role promotions.
 *
 * Provides paginated search across user profiles, suspension toggling, email verification overrides,
 * auto-provisioning of companies upon company_admin role transition, and clean cascading deletions.
 */
class SuperAdminUsers
{
    /**
     * Get all roles from the database.
     *
     * @return array<int, array<string, mixed>> List of role rows
     */
    public static function getAllRoles(): array
    {
        try {
            return Database::getInstance()->fetchAll("SELECT * FROM roles ORDER BY id ASC");
        } catch (\Exception $e) {
            error_log("SuperAdmin::getAllRoles error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Search users with optional role, status, and verification filters.
     *
     * Performs multi-token text search over username, email, full names, and associated company name.
     * Returns paginated results with total counts and pagination metadata.
     *
     * @param string $search          Search query tokens
     * @param string $roleFilter      Role filter ('all', 'user', 'employee', 'company_admin', 'superadmin')
     * @param string $sort            Sorting mode ('newest', 'oldest', 'unverified', 'verified', 'inactive', 'alpha', 'last_active')
     * @param int    $page            Current page (1-based)
     * @param int    $limit           Records per page
     * @param string $statusFilter    Status filter ('all', 'active', 'suspended')
     * @param string $verifiedFilter  Email verification filter ('all', 'verified', 'unverified')
     * @return array{data: array, total_pages: int, current_page: int, total_records: int}
     */
    public static function searchUsers(
        string $search = '',
        string $roleFilter = '',
        string $sort = 'newest',
        int $page = 1,
        int $limit = 50,
        string $statusFilter = 'all',
        string $verifiedFilter = 'all'
    ): array {
        $db = Database::getInstance();
        $baseSql = "FROM users u LEFT JOIN companies c ON u.company_id = c.id WHERE 1=1";
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $tokens = preg_split('/\s+/', $search);
            foreach ($tokens as $token) {
                $term = "%{$token}%";
                $baseSql .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.firstname LIKE ? OR u.lastname LIKE ? OR CONCAT(u.firstname, ' ', u.lastname) LIKE ? OR c.name LIKE ?)";
                array_push($params, $term, $term, $term, $term, $term, $term);
            }
        }

        if (!empty($roleFilter) && $roleFilter !== 'all') {
            $baseSql .= " AND u.role = ?";
            $params[] = $roleFilter;
        }

        if ($statusFilter === 'active') {
            $baseSql .= " AND u.is_active = 1";
        } elseif ($statusFilter === 'suspended') {
            $baseSql .= " AND u.is_active = 0";
        }

        if ($verifiedFilter === 'verified') {
            $baseSql .= " AND u.email_verified_at IS NOT NULL";
        } elseif ($verifiedFilter === 'unverified') {
            $baseSql .= " AND u.email_verified_at IS NULL";
        }

        $countSql = "SELECT COUNT(*) " . $baseSql;
        $totalRecords = (int) $db->fetchValue($countSql, $params);
        $totalPages = max(1, (int) ceil($totalRecords / $limit));

        $sql = "SELECT u.*, c.name as company_name " . $baseSql;

        $sql .= match ($sort) {
            'oldest' => " ORDER BY u.created_at ASC",
            'unverified' => " ORDER BY (u.email_verified_at IS NULL) DESC, u.created_at DESC",
            'verified' => " ORDER BY (u.email_verified_at IS NOT NULL) DESC, u.created_at DESC",
            'inactive' => " ORDER BY u.is_active ASC, u.created_at DESC",
            'alpha' => " ORDER BY u.username ASC",
            'last_active' => " ORDER BY u.last_active DESC",
            default => " ORDER BY u.created_at DESC",
        };

        $offset = ($page - 1) * $limit;
        $sql .= " LIMIT $limit OFFSET $offset";

        $data = $db->fetchAll($sql, $params);

        return [
            'data' => $data,
            'total_pages' => $totalPages,
            'current_page' => $page,
            'total_records' => $totalRecords
        ];
    }


    /**
     * Delete a non-superadmin user.
     *
     * Prevents self-deletion and superadmin deletion. Cleans up owned companies,
     * removes employee associations, purges auxiliary tables, and drops user record.
     *
     * @param int $targetUserId  User ID to be deleted
     * @param int $currentUserId ID of acting superadmin
     * @return array{success: bool, error?: string} Result status
     */
    public static function deleteUser(int $targetUserId, int $currentUserId): array
    {
        if ($targetUserId === $currentUserId) {
            return ['success' => false, 'error' => 'self_action'];
        }

        $db = Database::getInstance();

        try {
            $user = $db->fetchRow("SELECT id, role, company_id FROM users WHERE id = ?", [$targetUserId]);
            if (!$user) {
                return ['success' => false, 'error' => 'not_found'];
            }
            if ($user['role'] === 'superadmin') {
                return ['success' => false, 'error' => 'is_superadmin'];
            }

            // Cleanup companies if applicable (if they have a company linked)
            if (!empty($user['company_id']) && $user['role'] === 'company_admin') {
                SuperAdmin::deleteCompany($user['company_id']);
                // Note: deleteCompany also deletes the users within it, including this targetUserId
                // but we will still proceed with the rest to clean up their personal data just in case.
            } elseif (!empty($user['company_id'])) {
                // If they are just a regular user under a company, just remove them from employees
                $db->execute("DELETE FROM employees WHERE user_id = ?", [$targetUserId]);
            }



            // Attempt to clean up other user-related tables that might not have CASCADE
            $tables_to_clean = [
                'email_verifications',
                'login_history',
                'user_tokens',
                'user_contacts',
                'user_favorites'
            ];
            foreach ($tables_to_clean as $tbl) {
                try {
                    $db->execute("DELETE FROM `$tbl` WHERE user_id = ?", [$targetUserId]);
                } catch (\Exception $e) {
                    // Ignore missing table/column errors gracefully
                }
            }

            // Finally, delete the user itself
            $db->execute("DELETE FROM users WHERE id = ?", [$targetUserId]);
            return ['success' => true];
        } catch (\Exception $e) {
            error_log("SuperAdmin::deleteUser error: " . $e->getMessage());
            return ['success' => false, 'error' => 'delete_failed'];
        }
    }


    /**
     * Suspend a user.
     *
     * Sets user is_active to 0 and suspends any tenant companies owned by this user.
     *
     * @param int $userId Target user ID
     * @return bool True on success
     */
    public static function suspendUser(int $userId): bool
    {
        try {
            $db = Database::getInstance();
            $db->beginTransaction();
            $success = $db->execute(
                "UPDATE users SET is_active = 0 WHERE id = ? AND role != 'superadmin'",
                [$userId]
            ) !== false;
            if ($success) {
                $db->execute("UPDATE companies SET subscription_status = 'suspended', suspension_reason = 'owner_suspended' WHERE owner_id = ?", [$userId]);
            }
            $db->commit();
            return $success;
        } catch (\Exception $e) {
            if (isset($db) && $db->getPDO()->inTransaction()) {
                $db->rollBack();
            }
            error_log("SuperAdmin::suspendUser error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Unsuspend a user.
    *
    * Re-enables user active state and restores owned company subscriptions according to plan validity.
    *
    * @param int $userId Target user ID
    * @return bool True on success
    */
    public static function unsuspendUser(int $userId): bool
    {
        try {
            $db = Database::getInstance();
            $db->beginTransaction();
            $success = $db->execute(
                "UPDATE users SET is_active = 1 WHERE id = ?",
                [$userId]
            ) !== false;
            if ($success) {
                $userRole = $db->fetchValue("SELECT role FROM users WHERE id = ?", [$userId]);
                $isSuperadmin = ($userRole === 'superadmin');

                $ownedCompanies = $db->fetchAll(
                    "SELECT id, billing_plan, stripe_subscription_id, trial_ends_at, manual_tier_ends_at FROM companies WHERE owner_id = ?",
                    [$userId]
                );

                foreach ($ownedCompanies as $comp) {
                    $compId = (int)$comp['id'];
                    $billingPlan = $comp['billing_plan'] ?? 'free';
                    $stripeId = $comp['stripe_subscription_id'] ?? null;
                    $hasStripe = !empty($stripeId) && !str_starts_with((string)$stripeId, 'mock_');

                    $shouldDowngrade = false;
                    if (!$isSuperadmin && $billingPlan !== 'free' && !$hasStripe) {
                        $trialValid = !empty($comp['trial_ends_at']) && strtotime($comp['trial_ends_at']) > time();
                        $manualValid = !empty($comp['manual_tier_ends_at']) && strtotime($comp['manual_tier_ends_at']) > time();
                        if (!$trialValid && !$manualValid) {
                            $shouldDowngrade = true;
                        }
                    }

                    if ($shouldDowngrade) {
                        $db->execute(
                            "UPDATE companies SET subscription_status = 'active', billing_plan = 'free', trial_ends_at = NULL, manual_tier_ends_at = NULL, suspension_reason = NULL WHERE id = ?",
                            [$compId]
                        );
                    } else {
                        $targetStatus = 'active';
                        if ($trialValid && !$manualValid && !$hasStripe) {
                            $targetStatus = 'trial';
                        }
                        $db->execute(
                            "UPDATE companies SET subscription_status = ?, suspension_reason = NULL WHERE id = ?",
                            [$targetStatus, $compId]
                        );
                    }
                }
            }
            $db->commit();
            return $success;
        } catch (\Exception $e) {
            if (isset($db) && $db->getPDO()->inTransaction()) {
                $db->rollBack();
            }
            error_log("SuperAdmin::unsuspendUser error: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Toggle a user's active status (active ↔ suspended).
     *
     * @param int $userId Target user ID
     * @return bool True on success
     */
    public static function toggleUserStatus(int $userId): bool
    {
        $db = Database::getInstance();
        $isActive = (int) $db->fetchValue("SELECT is_active FROM users WHERE id = ?", [$userId]);
        return $isActive === 1 ? self::suspendUser($userId) : self::unsuspendUser($userId);
    }


    /**
     * Get a user's details for impersonation.
     *
     * Disallows impersonation of superadmin accounts.
     *
     * @param int $userId Target user ID
     * @return array<string, mixed>|null User row or null
     */
    public static function getUserForImpersonation(int $userId): ?array
    {
        try {
            $user = Database::getInstance()->fetchRow(
                "SELECT * FROM users WHERE id = ? AND role != 'superadmin'",
                [$userId]
            );
            return $user ?: null;
        } catch (\Exception $e) {
            error_log("SuperAdmin::getUserForImpersonation error: " . $e->getMessage());
            return null;
        }
    }


    /**
     * Manually verify a user's email.
     *
     * Sets email_verified_at to NOW().
     *
     * @param int $userId Target user ID
     * @return bool True on success
     */
    public static function verifyUserEmail(int $userId): bool
    {
        try {
            return Database::getInstance()->execute(
                "UPDATE users SET email_verified_at = NOW() WHERE id = ?",
                [$userId]
            ) !== false;
        } catch (\Exception $e) {
            error_log("SuperAdmin::verifyUserEmail error: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Revoke a user's email verification.
     *
     * Resets email_verified_at to NULL.
     *
     * @param int $userId Target user ID
     * @return bool True on success
     */
    public static function unverifyUserEmail(int $userId): bool
    {
        try {
            return Database::getInstance()->execute(
                "UPDATE users SET email_verified_at = NULL WHERE id = ?",
                [$userId]
            ) !== false;
        } catch (\Exception $e) {
            error_log("SuperAdmin::unverifyUserEmail error: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Create a new user from SuperAdmin panel.
     *
     * Generates credentials, checks username/email uniqueness, hashes password,
     * and optionally dispatches account activation invitation.
     *
     * @param array<string, mixed> $data Form payload (username, email, password, role, firstname, lastname, send_activation)
     * @return array{success: bool, error?: string}
     */
    public static function createUser(array $data): array
    {
        $db = Database::getInstance();
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $sendActivation = !empty($data['send_activation']);
        $role = $data['role'] ?? 'user';
        $firstname = trim($data['firstname'] ?? '');
        $lastname = trim($data['lastname'] ?? '');

        if ($sendActivation) {
            $password = bin2hex(random_bytes(16)); // Dummy password
        } else {
            $password = $data['password'] ?? '';
        }

        if (empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'error' => 'Missing required fields'];
        }

        // Check if username or email exists
        if ($db->fetchValue("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?", [$username, $email]) > 0) {
            return ['success' => false, 'error' => 'Username or Email already exists'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $isActive = $sendActivation ? 0 : 1;
        $emailVerifiedAt = $sendActivation ? null : date('Y-m-d H:i:s');

        try {
            $db->execute(
                "INSERT INTO users (username, email, password, role, firstname, lastname, created_at, email_verified_at, is_active) 
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?)",
                [$username, $email, $hash, $role, $firstname, $lastname, $emailVerifiedAt, $isActive]
            );

            $userId = (int) $db->lastInsertId();

            if ($sendActivation) {
                $GLOBALS["app"]->get(Auth::class)->sendActivationEmail($userId, $email, $firstname ?: $username);
            }

            return ['success' => true];
        } catch (\Exception $e) {
            error_log("SuperAdmin::createUser error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Database error'];
        }
    }


    /**
     * Get detailed user information including company associations.
     *
     * Strips password hash and attaches up to 10 recent login events.
     *
     * @param int $userId Target user ID
     * @return array<string, mixed>|null User details array or null
     */
    public static function getUserDetail(int $userId): ?array
    {
        $db = Database::getInstance();
        try {
            $user = $db->fetchRow(
                "SELECT u.*, c.name as company_name, c.subdomain as company_subdomain, c.subscription_status
                 FROM users u
                 LEFT JOIN companies c ON u.company_id = c.id
                 WHERE u.id = ?",
                [$userId]
            );
            if (!$user) {
                return null;
            }



            // Get recent login history (last 10)
            try {
                $user['login_history'] = $db->fetchAll(
                    "SELECT ip_address, user_agent, created_at FROM login_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 10",
                    [$userId]
                );
            } catch (\Exception $e) {
                $user['login_history'] = [];
            }

            // Remove sensitive fields
            unset($user['password']);

            return $user;
        } catch (\Exception $e) {
            error_log("SuperAdmin::getUserDetail error: " . $e->getMessage());
            return null;
        }
    }


    /**
     * Update a user's role.
     *
     * When upgrading to 'company_admin' without an existing company association,
     * automatically provisions a new company and profile for the user.
     *
     * @param int    $userId  Target user ID
     * @param string $newRole New role ('user', 'employee', 'company_admin', 'superadmin')
     * @return array{success: bool, error?: string, messages?: string[]}
     */
    public static function updateUserRole(int $userId, string $newRole): array
    {
        $allowedRoles = ['user', 'employee', 'company_admin', 'superadmin'];
        if (!in_array($newRole, $allowedRoles)) {
            return ['success' => false, 'error' => 'invalid_role'];
        }

        $db = Database::getInstance();
        try {
            $user = $db->fetchRow("SELECT id, role, company_id, username, email, firstname, lastname FROM users WHERE id = ?", [$userId]);
            if (!$user) {
                return ['success' => false, 'error' => 'not_found'];
            }

            $oldRole = $user['role'];
            $messages = [];

            // ── Transition: * → company_admin (auto-create company if needed) ──
            if ($newRole === 'company_admin' && empty($user['company_id'])) {
                $displayName = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
                if (empty($displayName)) {
                    $displayName = $user['username'];
                }

                // Generate a unique subdomain from username
                $baseSlug = preg_replace('/[^a-z0-9-]/', '', strtolower($user['username']));
                if (empty($baseSlug)) {
                    $baseSlug = 'firma-' . $userId;
                }
                $subdomain = $baseSlug;
                $counter = 1;
                while ($db->fetchValue("SELECT COUNT(*) FROM companies WHERE subdomain = ?", [$subdomain]) > 0) {
                    $subdomain = $baseSlug . '-' . $counter++;
                }

                // Create company
                $db->execute(
                    "INSERT INTO companies (owner_id, name, subdomain, email, subscription_status, created_at) VALUES (?, ?, ?, ?, 'active', NOW())",
                    [$userId, $displayName, $subdomain, $user['email']]
                );
                $companyId = (int) $db->lastInsertId();

                // Create empty company_profile
                $db->execute(
                    "INSERT INTO company_profile (company_id, contact_email) VALUES (?, ?)",
                    [$companyId, $user['email']]
                );

                // Link user to company
                $db->execute("UPDATE users SET company_id = ? WHERE id = ?", [$companyId, $userId]);

                $messages[] = 'Firma "' . $displayName . '" (' . $subdomain . ') bola automaticky vytvorená.';
            }



            // ── Apply the role change ──
            $db->execute("UPDATE users SET role = ? WHERE id = ?", [$newRole, $userId]);

            return [
                'success' => true,
                'messages' => $messages
            ];
        } catch (\Exception $e) {
            error_log("SuperAdmin::updateUserRole error: " . $e->getMessage());
            return ['success' => false, 'error' => 'update_failed'];
        }
    }


    /**
     * Update user's basic profile fields.
     *
     * Validates uniqueness of modified email or username before applying changes.
     *
     * @param int                  $userId Target user ID
     * @param array<string, mixed> $fields Associative fields (username, email, firstname, lastname)
     * @return array{success: bool, error?: string}
     */
    public static function updateUserFields(int $userId, array $fields): array
    {
        $allowedFields = ['username', 'email', 'firstname', 'lastname'];
        $db = Database::getInstance();

        try {
            $user = $db->fetchRow("SELECT id FROM users WHERE id = ?", [$userId]);
            if (!$user) {
                return ['success' => false, 'error' => 'not_found'];
            }

            $setClauses = [];
            $params = [];

            foreach ($fields as $key => $value) {
                if (!in_array($key, $allowedFields)) {
                    continue;
                }
                $value = trim($value);
                if ($value === '') {
                    continue;
                }

                // Check uniqueness for username and email
                if ($key === 'username') {
                    $existing = $db->fetchValue("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?", [$value, $userId]);
                    if ($existing > 0) {
                        return ['success' => false, 'error' => 'username_taken'];
                    }
                }
                if ($key === 'email') {
                    $existing = $db->fetchValue("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?", [$value, $userId]);
                    if ($existing > 0) {
                        return ['success' => false, 'error' => 'email_taken'];
                    }
                }

                $setClauses[] = "`$key` = ?";
                $params[] = $value;
            }

            if (empty($setClauses)) {
                return ['success' => false, 'error' => 'no_changes'];
            }

            $params[] = $userId;
            $sql = "UPDATE users SET " . implode(', ', $setClauses) . " WHERE id = ?";
            $db->execute($sql, $params);
            return ['success' => true];
        } catch (\Exception $e) {
            error_log("SuperAdmin::updateUserFields error: " . $e->getMessage());
            return ['success' => false, 'error' => 'update_failed'];
        }
    }
}
