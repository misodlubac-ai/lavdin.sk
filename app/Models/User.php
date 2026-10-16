<?php

declare(strict_types=1);

/**
 * File: app/Models/User.php
 * Role: Domain Model - User Identity, Accounts, and Customer Relations
 *
 * Description:
 * Core domain entity managing customer and staff user records in the `users` table.
 * Handles new account provisioning via the Auth service, personal profile updates,
 * password rotations with bcrypt verification, GDPR account deletion workflows (30-day grace period),
 * merchant contacts, bookmarking favorites, avatar management, and presence tracking.
 *
 * Upstream Callers:
 *   - App\Controllers\Auth\AuthController (customer login and registration handlers)
 *   - App\Controllers\User\UserProfileController (customer profile modifications and settings)
 *   - App\Controllers\User\UserSecurityController (password change and account termination)
 *   - App\Services\Auth\LoginService (session credential verification and online state)
 *   - App\Services\Auth\UserRegistrationService (tenant and customer onboarding)
 *
 * Downstream Dependencies:
 *   - App\Core\Auth (core authentication module for password hashing and validation)
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `users` (primary account identity and profile metadata)
 *   - `employees` (staff records synchronized on profile update)
 *   - `user_contacts` (merchant contacts list)
 *   - `user_favorites` (bookmarked merchant companies)
 */

namespace App\Models;

use App\Core\Auth;
use App\Core\Classes\Database;

use function defined;
use function in_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Modern User Model
 *
 * Represents an individual customer, staff member, or administrator in the system.
 * Provides account lifecycle methods, security validations, and relationship toggles.
 */
class User
{
    /**
     * Initialize the User model with the active database connection.
     *
     * @param Database $db Shared database connection instance
     */
    public function __construct(private Database $db)
    {
        // Property promotion sets $this->db
    }

    /**
     * Register a new customer user.
     *
     * Extracts customer credentials and forwards registration to the Core Auth service.
     *
     * @param array<string, mixed> $data Registration input fields (firstname, lastname, email, password, phone)
     * @return array<string, mixed> Result array containing success flag, user record, or error messages
     */
    public function register(array $data): array
    {
        $userData = [
            'firstname' => $data['firstname'] ?? $data['cust-fname'] ?? '',
            'lastname' => $data['lastname'] ?? $data['cust-lname'] ?? '',
            'email' => $data['email'] ?? $data['cust-email'] ?? '',
            'password' => $data['password'] ?? $data['cust-pass'] ?? '',
            'phone' => $data['phone'] ?? $data['cust-phone'] ?? '',
        ];

        // Resolve Auth service from container or instantiate directly
        $auth = ($GLOBALS['app'] ?? null) ? $GLOBALS['app']->get(Auth::class) : new Auth($this->db);
        return $auth->registerCustomer($userData);
    }

    /**
     * Update user personal information and synchronize linked employee profile.
     *
     * Enforces email uniqueness across other accounts. When a user is also an employee,
     * propagates updated personal details to the `employees` table.
     *
     * @param int $userId Target user ID
     * @param array<string, mixed> $data Updated user attributes (firstname, lastname, email, phone)
     * @return array<string, mixed> Response indicating success or validation error details
     */
    public function updateProfile(int $userId, array $data): array
    {
        $db = $this->db;
        $firstname = trim($data['firstname'] ?? '');
        $lastname = trim($data['lastname'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');

        // Check email uniqueness
        $existing = $db->fetchValue("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $userId]);
        if ($existing) {
            return ['success' => false, 'error' => 'Tento email je už používaný iným účtom.', 'code' => 409, 'field_errors' => ['email' => 'Email je už registrovaný.']];
        }

        $success = $db->execute("UPDATE users SET firstname=?, lastname=?, email=?, phone=? WHERE id=?", [$firstname, $lastname, $email, $phone, $userId]);

        if ($success) {
            // Also sync employee table if linked
            $emp_check = $db->fetchRow("SELECT id, company_id FROM employees WHERE user_id = ?", [$userId]);
            if ($emp_check) {
                $db->execute("UPDATE employees SET firstname=?, lastname=?, email=?, phone=? WHERE user_id=?", [$firstname, $lastname, $email, $phone, $userId]);
            }
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Chyba pri aktualizácii profilu.', 'code' => 500];
    }

    /**
     * Change user password after verifying the existing password.
     *
     * @param int $userId Target user ID
     * @param string $currentPassword Plaintext current password for verification
     * @param string $newPassword Plaintext new password to hash and store
     * @return array<string, mixed> Success or failure payload
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        $db = $this->db;
        $pwd_hash = $db->fetchValue("SELECT password FROM users WHERE id = ?", [$userId]);

        // Verify current password against database bcrypt hash
        if (!password_verify($currentPassword, $pwd_hash)) {
            return ['success' => false, 'error' => 'Súčasné heslo je nesprávne.', 'code' => 403, 'field_errors' => ['current_password' => 'Nesprávne heslo.']];
        }

        // Hash new password using DEFAULT algorithm (bcrypt)
        $new_hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $success = $db->execute("UPDATE users SET password=? WHERE id=?", [$new_hash, $userId]);

        if ($success) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Chyba pri zmene hesla.', 'code' => 500];
    }

    /**
     * Deactivate user account and initiate 30-day GDPR deletion grace period.
     *
     * Prevents deletion of merchant company administrators and platform superadmins.
     *
     * @param int $userId Target user ID
     * @param string $password Current password confirmation
     * @return array<string, mixed> Success or failure payload
     */
    public function deactivateAccount(int $userId, string $password): array
    {
        $db = $this->db;
        $user = $db->fetchRow("SELECT password, role FROM users WHERE id = ?", [$userId]);

        // Verify password confirmation before initiating deletion
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'error' => 'Nesprávne heslo.', 'code' => 403, 'field_errors' => ['password' => 'Nesprávne heslo.']];
        }

        // Administrative roles cannot be self-deleted; must contact platform support
        if (in_array($user['role'], ['company_admin', 'superadmin'])) {
            return ['success' => false, 'error' => 'Administrátorské účty nie je možné zmazať. Kontaktujte podporu.', 'code' => 403];
        }

        // Set status to pending_deletion and schedule termination 30 days into future
        $success = $db->execute("UPDATE users SET account_status = 'pending_deletion', deletion_requested_at = NOW(), termination_at = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE id = ?", [$userId]);

        if ($success) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Nepodarilo sa deaktivovať účet.', 'code' => 500];
    }

    /**
     * Mark welcome or onboarding popup as shown for user.
     *
     * @param int $userId Target user ID
     * @return bool True on success, false on failure
     */
    public function markPopupShown(int $userId): bool
    {
        $db = $this->db;
        return $db->execute("UPDATE users SET popup_shown = 1 WHERE id = ?", [$userId]) !== false;
    }

    /**
     * Add a company to user's contacts list.
     *
     * @param int $userId Target user ID
     * @param int $companyId Merchant company ID to add
     * @return bool True if added, false if already present
     */
    public function addContact(int $userId, int $companyId): bool
    {
        $db = $this->db;
        $check = $db->fetchValue("SELECT 1 FROM user_contacts WHERE user_id = ? AND company_id = ?", [$userId, $companyId]);
        if (!$check) {
            $db->execute("INSERT INTO user_contacts (user_id, company_id) VALUES (?, ?)", [$userId, $companyId]);
            if (function_exists('log_action')) {
                log_action("Contact - Added (via Profile)", $userId, ["company_id" => $companyId]);
            }
            return true;
        }
        return false;
    }

    /**
     * Remove a company from user's contacts.
     *
     * @param int $userId Target user ID
     * @param int $companyId Merchant company ID to remove
     * @return bool True on execution
     */
    public function removeContact(int $userId, int $companyId): bool
    {
        $db = $this->db;
        $db->execute("DELETE FROM user_contacts WHERE user_id = ? AND company_id = ?", [$userId, $companyId]);
        if (function_exists('log_action')) {
            log_action("Contact - Removed", $userId, ["company_id" => $companyId]);
        }
        return true;
    }

    /**
     * Toggle contact status between added and removed.
     *
     * @param int $userId Target user ID
     * @param int $companyId Target merchant company ID
     * @return string 'removed' if was in contacts, 'added' if was newly added
     */
    public function toggleContact(int $userId, int $companyId): string
    {
        $db = $this->db;
        $exists = $db->fetchValue("SELECT 1 FROM user_contacts WHERE user_id = ? AND company_id = ?", [$userId, $companyId]);
        if ($exists) {
            $this->removeContact($userId, $companyId);
            return 'removed';
        } else {
            $this->addContact($userId, $companyId);
            return 'added';
        }
    }

    /**
     * Add a company to user's favorites list.
     *
     * @param int $userId Target user ID
     * @param int $companyId Merchant company ID to bookmark
     * @return bool True if bookmarked, false if already a favorite
     */
    public function addFavorite(int $userId, int $companyId): bool
    {
        $db = $this->db;
        $check = $db->fetchValue("SELECT 1 FROM user_favorites WHERE user_id = ? AND company_id = ?", [$userId, $companyId]);
        if (!$check) {
            $db->execute("INSERT INTO user_favorites (user_id, company_id) VALUES (?, ?)", [$userId, $companyId]);
            if (function_exists('log_action')) {
                log_action("Favorite - Added", $userId, ["company_id" => $companyId]);
            }
            return true;
        }
        return false;
    }

    /**
     * Remove a company from user's favorites list.
     *
     * @param int $userId Target user ID
     * @param int $companyId Merchant company ID to remove
     * @return bool True on execution
     */
    public function removeFavorite(int $userId, int $companyId): bool
    {
        $db = $this->db;
        $db->execute("DELETE FROM user_favorites WHERE user_id = ? AND company_id = ?", [$userId, $companyId]);
        if (function_exists('log_action')) {
            log_action("Favorite - Removed", $userId, ["company_id" => $companyId]);
        }
        return true;
    }

    /**
     * Toggle favorite bookmark status for a company.
     *
     * @param int $userId Target user ID
     * @param int $companyId Target merchant company ID
     * @return string 'removed' if was favorite, 'added' if newly added
     */
    public function toggleFavorite(int $userId, int $companyId): string
    {
        $db = $this->db;
        $exists = $db->fetchValue("SELECT 1 FROM user_favorites WHERE user_id = ? AND company_id = ?", [$userId, $companyId]);
        if ($exists) {
            $this->removeFavorite($userId, $companyId);
            return 'removed';
        } else {
            $this->addFavorite($userId, $companyId);
            return 'added';
        }
    }

    /**
     * Get avatar image relative storage path.
     *
     * @param int $user_id Target user ID
     * @return string|null Path to profile picture or null if unset
     */
    public function getAvatarPath(int $user_id): ?string
    {
        return $this->db->fetchValue("SELECT user_profile FROM users WHERE id = ?", [$user_id]);
    }

    /**
     * Update user avatar file storage path.
     *
     * @param int $user_id Target user ID
     * @param string $path Relative path to avatar asset
     * @return bool True on success, false on failure
     */
    public function updateAvatar(int $user_id, string $path): bool
    {
        return $this->db->execute("UPDATE users SET user_profile = ? WHERE id = ?", [$path, $user_id]) !== false;
    }

    /**
     * Mark the user as offline and clear their session ID on logout or session expiry.
     *
     * @param int $userId Target user ID
     * @return bool True on execution success, false on failure
     */
    public function setOffline(int $userId): bool
    {
        return $this->db->execute("UPDATE users SET is_online = 0, session_id = NULL WHERE id = ?", [$userId]) !== false;
    }

    /**
     * Find a user record by exact email address match.
     *
     * @param string $email Case-sensitive email string
     * @return array<string, mixed>|null Associative array of user attributes, or null if not found
     */
    public function findByEmail(string $email): ?array
    {
        return $this->db->fetchRow("SELECT * FROM users WHERE email = ? LIMIT 1", [$email]) ?: null;
    }
}
