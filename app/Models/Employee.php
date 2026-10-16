<?php

declare(strict_types=1);

/**
 * File: app/Models/Employee.php
 * Role: Domain Model - Staff Management, Service Assignments, and Internal Roles
 *
 * Description:
 * Data access and domain logic entity managing tenant staff members in the `employees` table.
 * Handles employee creation and editing within database transactions, enforces subscription quota
 * limits on employee headcount via App\Core\Plans, links optional login accounts in the `users` table,
 * maps assigned service capabilities in `employee_services`, updates avatar assets via Media,
 * and tracks invitation tokens.
 *
 * Upstream Callers:
 *   - App\Controllers\Admin\AdminEmployeesController (merchant staff management interface)
 *   - App\Controllers\Admin\SettingsHandlers\SettingsEmployeesHandler (settings tab updates)
 *   - App\Controllers\Api\ApiReservationController (staff selection for bookings)
 *   - App\Services\Reservation\AvailabilityService (slot availability by employee)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Core\Plans (subscription tier quota enforcement)
 *   - App\Models\Media (profile photo file deletions and storage)
 *
 * Database Tables:
 *   - `employees` (staff attributes, positions, phone, status, role links)
 *   - `users` (linked login credentials for employee portal)
 *   - `employee_services` (many-to-many relationship with available services)
 *   - `services` (service validation and tenant ownership checks)
 *   - `company_roles` (custom permission roles for employees)
 *   - `companies` (tenant billing plan checks)
 *   - `employee_invites` (onboarding invitation tracking)
 */

namespace App\Models;

use App\Models\Media;
use App\Core\Classes\Database;

use function count;
use function defined;
use function is_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Modern Employee Service Class
 *
 * Encapsulates tenant staff operations, quota verifications, atomic account creation,
 * service assignment synchronization, and profile picture modifications.
 */
class Employee
{
    /**
     * Add a new employee to a company within an atomic transaction.
     *
     * Validates employee names, enforces subscription headcount limits, optionally provisions
     * a login user account in the `users` table, persists employee details, and associates
     * assigned services in `employee_services`.
     *
     * @param int $company_id Target merchant company ID
     * @param array<string, mixed> $data Employee attributes (firstname, lastname, email, password, position, services, etc.)
     * @return array{success: bool, employee_id?: int, error?: string} Result payload
     */
    public static function add(int $company_id, array $data): array
    {
        $db = Database::getInstance();

        // UPDATE 2 [TEAM-001]: normalize names before validation and storage; whitespace-only values are not names.
        $data['firstname'] = trim((string) ($data['firstname'] ?? ''));
        $data['lastname'] = trim((string) ($data['lastname'] ?? ''));
        if ($data['firstname'] === '' || $data['lastname'] === '') {
            return ['success' => false, 'error' => "Meno a priezvisko sú povinné."];
        }

        // Verify company subscription plan limits for maximum allowed staff headcount
        $planName = $db->fetchValue("SELECT billing_plan FROM companies WHERE id = ?", [$company_id]) ?: 'free';
        $planConfig = \App\Core\Plans::getPlan($planName);
        if ($planConfig && $planConfig['max_employees'] !== -1) {
            $currentCount = self::getCount($company_id);
            if ($currentCount >= $planConfig['max_employees']) {
                return ['success' => false, 'error' => "Dosiahli ste maximálny počet zamestnancov pre váš aktuálny balík."];
            }
        }

        // Begin transaction for combined user, employee, and service mapping insertion
        $db->beginTransaction();
        try {
            $user_id = null;
            // Optionally provision portal login account if credentials requested
            if (!empty($data['create_access']) && !empty($data['password']) && !empty($data['email'])) {
                $pass = password_hash($data['password'], PASSWORD_DEFAULT);
                $db->execute(
                    "INSERT INTO users (username, password, email, firstname, lastname, role, company_id) VALUES (?, ?, ?, ?, ?, 'employee', ?)",
                    [$data['email'], $pass, $data['email'], $data['firstname'], $data['lastname'], $company_id]
                );
                $user_id = (int) $db->lastInsertId();
            }

            $pos = $data['position'] ?? 'Staff';
            $phone = $data['phone'] ?? '';
            $desc = $data['description'] ?? '';
            $img = $data['profile_image'] ?? '';
            $display_title = $data['display_title'] ?? null;

            // Validate company role assignment if specified
            $company_role_id = empty($data['company_role_id']) ? null : (int) $data['company_role_id'];
            if ($company_role_id !== null) {
                $valid_role = $db->fetchValue("SELECT id FROM company_roles WHERE id = ? AND company_id = ?", [$company_role_id, $company_id]);
                if (!$valid_role) {
                    $company_role_id = null;
                }
            }

            $is_active = isset($data['is_active']) ? (int) $data['is_active'] : 1;

            if ($user_id !== null && $company_role_id !== null) {
                $db->execute("UPDATE users SET company_role_id = ?, display_title = ? WHERE id = ?", [$company_role_id, $display_title, $user_id]);
            }

            // Insert primary employee record
            $db->execute(
                "INSERT INTO employees (company_id, user_id, firstname, lastname, email, phone, position, description, profile_image, is_active, display_title, company_role_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$company_id, $user_id, $data['firstname'], $data['lastname'], $data['email'], $phone, $pos, $desc, $img, $is_active, $display_title, $company_role_id]
            );
            $new_id = (int) $db->lastInsertId();

            // Insert assigned service relationships
            if (!empty($data['services']) && is_array($data['services'])) {
                $sids = array_filter(array_map('intval', $data['services']));
                if (!empty($sids)) {
                    $placeholders = implode(',', array_fill(0, count($sids), '?'));
                    $valid_sids = $db->fetchAll("SELECT id FROM services WHERE company_id = ? AND id IN ($placeholders)", [$company_id, ...$sids]);
                    $valid_sids = array_column($valid_sids, 'id');

                    if (!empty($valid_sids)) {
                        $values = [];
                        $params = [];
                        foreach ($valid_sids as $sid) {
                            $values[] = "(?, ?)";
                            $params[] = $new_id;
                            $params[] = (int) $sid;
                        }
                        $db->execute(
                            "INSERT INTO employee_services (employee_id, service_id) VALUES " . implode(', ', $values),
                            $params
                        );
                    }
                }
            }

            $db->commit();
            return ['success' => true, 'employee_id' => $new_id];
        } catch (\Throwable $e) {
            $db->rollBack();
            $msg = $e->getMessage();
            if (strpos($msg, 'Duplicate entry') !== false || strpos($msg, '1062') !== false) {
                return ['success' => false, 'error' => "Používateľ s týmto e-mailom už v systéme existuje."];
            }
            return ['success' => false, 'error' => $msg];
        }
    }

    /**
     * Get all employees for a company.
     *
     * @param int $company_id Target merchant company ID
     * @return array<int, array<string, mixed>> List of employee records ordered by surname and firstname
     */
    public static function getAll(int $company_id): array
    {
        return Database::getInstance()->fetchAll("SELECT * FROM employees WHERE company_id = ? ORDER BY lastname, firstname", [$company_id]);
    }

    /**
     * Get the service IDs assigned to an employee.
     *
     * @param int $emp_id Employee ID
     * @return array<int> List of assigned service IDs
     */
    public static function getServiceIds(int $emp_id): array
    {
        try {
            $rows = Database::getInstance()->fetchAll("SELECT service_id FROM employee_services WHERE employee_id = ?", [$emp_id]);
            return array_column($rows, 'service_id');
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Edit an existing employee.
     *
     * Atomically updates employee details, links user account credentials if requested,
     * updates user role and display title, and resynchronizes assigned services.
     *
     * @param int $company_id Company ID
     * @param int $emp_id Employee ID to update
     * @param array<string, mixed> $data Updated employee attributes
     * @return array{success: bool, error?: string} Result payload
     */
    public static function edit(int $company_id, int $emp_id, array $data): array
    {
        $db = Database::getInstance();
        // UPDATE 2 [TEAM-001]: apply the same trim/required rule on edit.
        $data['firstname'] = trim((string) ($data['firstname'] ?? ''));
        $data['lastname'] = trim((string) ($data['lastname'] ?? ''));
        if ($data['firstname'] === '' || $data['lastname'] === '') {
            return ['success' => false, 'error' => "Meno a priezvisko sú povinné."];
        }

        $db->beginTransaction();
        try {
            $pos = $data['position'] ?? 'Staff';
            $phone = $data['phone'] ?? '';
            $desc = $data['description'] ?? '';
            $img = $data['profile_image'] ?? '';
            $display_title = $data['display_title'] ?? null;

            $company_role_id = empty($data['company_role_id']) ? null : (int) $data['company_role_id'];
            if ($company_role_id !== null) {
                $valid_role = $db->fetchValue("SELECT id FROM company_roles WHERE id = ? AND company_id = ?", [$company_role_id, $company_id]);
                if (!$valid_role) {
                    $company_role_id = null;
                }
            }

            $is_active = isset($data['is_active']) ? (int) $data['is_active'] : 1;

            $existing_user_id = $db->fetchValue("SELECT user_id FROM employees WHERE id = ?", [$emp_id]);
            if (!empty($data['create_access']) && !empty($data['password']) && !empty($data['email'])) {
                if (!$existing_user_id) {
                    $pass = password_hash($data['password'], PASSWORD_DEFAULT);
                    $db->execute(
                        "INSERT INTO users (username, password, email, firstname, lastname, role, company_id) VALUES (?, ?, ?, ?, ?, 'employee', ?)",
                        [$data['email'], $pass, $data['email'], $data['firstname'], $data['lastname'], $company_id]
                    );
                    $data['user_id'] = (int) $db->lastInsertId();
                    $existing_user_id = $data['user_id'];
                }
            }

            if ($existing_user_id) {
                $db->execute("UPDATE users SET company_role_id = ?, display_title = ? WHERE id = ?", [$company_role_id, $display_title, $existing_user_id]);
            }

            $fields = "firstname=?, lastname=?, email=?, phone=?, position=?, description=?, profile_image=?, is_active=?, display_title=?, company_role_id=?";
            $params = [$data['firstname'], $data['lastname'], $data['email'], $phone, $pos, $desc, $img, $is_active, $display_title, $company_role_id];

            if (isset($data['user_id'])) {
                $fields .= ", user_id=?";
                $params[] = (int) $data['user_id'];
            }

            $params[] = $emp_id;
            $params[] = $company_id;

            $db->execute(
                "UPDATE employees SET $fields WHERE id=? AND company_id=?",
                $params
            );

            // Resynchronize assigned service associations
            $db->execute("DELETE FROM employee_services WHERE employee_id = ?", [$emp_id]);
            if (!empty($data['services']) && is_array($data['services'])) {
                $sids = array_filter(array_map('intval', $data['services']));
                if (!empty($sids)) {
                    $placeholders = implode(',', array_fill(0, count($sids), '?'));
                    $valid_sids = $db->fetchAll("SELECT id FROM services WHERE company_id = ? AND id IN ($placeholders)", [$company_id, ...$sids]);
                    $valid_sids = array_column($valid_sids, 'id');

                    if (!empty($valid_sids)) {
                        $values = [];
                        $params = [];
                        foreach ($valid_sids as $sid) {
                            $values[] = "(?, ?)";
                            $params[] = $emp_id;
                            $params[] = (int) $sid;
                        }
                        $db->execute(
                            "INSERT INTO employee_services (employee_id, service_id) VALUES " . implode(', ', $values),
                            $params
                        );
                    }
                }
            }

            $db->commit();
            return ['success' => true];
        } catch (\Throwable $e) {
            $db->rollBack();
            $msg = $e->getMessage();
            if (strpos($msg, 'Duplicate entry') !== false || strpos($msg, '1062') !== false) {
                return ['success' => false, 'error' => "Používateľ s týmto e-mailom už v systéme existuje."];
            }
            return ['success' => false, 'error' => $msg];
        }
    }

    /**
     * Delete an employee and purge their uploaded profile image.
     *
     * @param int $company_id Company ID
     * @param int $emp_id Employee ID to delete
     * @return array{success: bool, error?: string} Result payload
     */
    public static function delete(int $company_id, int $emp_id): array
    {
        $db = Database::getInstance();
        $path = $db->fetchValue("SELECT profile_image FROM employees WHERE id=? AND company_id=?", [$emp_id, $company_id]);
        if ($path) {
            Media::delete(ltrim($path, '/'));
        }

        if ($db->execute("DELETE FROM employees WHERE id=? AND company_id=?", [$emp_id, $company_id])) {
            return ['success' => true];
        }
        return ['success' => false, 'error' => "Nepodarilo sa vymazať zamestnanca."];
    }

    /**
     * Get the total count of employees for a company.
     *
     * @param int $company_id Merchant company ID
     * @return int Total employee count
     */
    public static function getCount(int $company_id): int
    {
        return (int) Database::getInstance()->fetchValue("SELECT COUNT(*) FROM employees WHERE company_id = ?", [$company_id]);
    }

    /**
     * Get avatar path for an employee.
     *
     * @param int $emp_id Employee ID
     * @param int $company_id Company ID
     * @return string|null Profile picture path or null
     */
    public static function getAvatarPath(int $emp_id, int $company_id): ?string
    {
        return Database::getInstance()->fetchValue("SELECT profile_image FROM employees WHERE id = ? AND company_id = ?", [$emp_id, $company_id]);
    }

    /**
     * Get avatar path by linked user id.
     *
     * @param int $user_id User ID
     * @param int $company_id Company ID
     * @return string|null Profile picture path or null
     */
    public static function getAvatarPathByUserId(int $user_id, int $company_id): ?string
    {
        return Database::getInstance()->fetchValue("SELECT profile_image FROM employees WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);
    }

    /**
     * Update employee avatar and sync to linked user profile.
     *
     * @param int $emp_id Employee ID
     * @param int $company_id Company ID
     * @param string $path New image asset path
     * @return bool True on success
     */
    public static function updateAvatar(int $emp_id, int $company_id, string $path): bool
    {
        $db = Database::getInstance();
        $success = $db->execute("UPDATE employees SET profile_image = ? WHERE id = ? AND company_id = ?", [$path, $emp_id, $company_id]);
        if ($success) {
            $user_id = $db->fetchValue("SELECT user_id FROM employees WHERE id = ?", [$emp_id]);
            if ($user_id) {
                $db->execute("UPDATE users SET user_profile = ? WHERE id = ?", [$path, $user_id]);
            }
        }
        return $success !== false;
    }

    /**
     * Update employee avatar by linked user id.
     *
     * @param int $user_id Linked user ID
     * @param int $company_id Company ID
     * @param string $path New image asset path
     * @return bool True on success
     */
    public static function updateAvatarByUserId(int $user_id, int $company_id, string $path): bool
    {
        $db = Database::getInstance();
        $success = $db->execute("UPDATE employees SET profile_image = ? WHERE user_id = ? AND company_id = ?", [$path, $user_id, $company_id]);
        if ($success) {
            $db->execute("UPDATE users SET user_profile = ? WHERE id = ?", [$path, $user_id]);
        }
        return $success !== false;
    }

    /**
     * Mark an employee invite token as used.
     *
     * @param string $token Cryptographic onboarding token
     * @return bool True on successful timestamp update
     */
    public static function markInviteAsUsed(string $token): bool
    {
        return Database::getInstance()->execute("UPDATE employee_invites SET used_at = NOW() WHERE token = ?", [$token]) !== false;
    }
}
