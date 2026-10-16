<?php

declare(strict_types=1);

/**
 * Lavdin Platform - User Registration Service
 *
 * @package   App\Services\Auth
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Auth\RegisterController: Standard customer registration flows
 *   - App\Controllers\Auth\OAuthController: Creation of new customer accounts via Google OAuth callback
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: Database abstraction for uniqueness checks and user insertion
 * - Database Tables:
 *   - users: Reads user records for email uniqueness; inserts new user records with hashed passwords
 * - Configuration Options:
 *   - sec_strong_passwords: Enforces extended password complexity (length >= 10, uppercase, digit, special char)
 */

namespace App\Services\Auth;

use App\Core\Classes\Database;

use function defined;
use function filter_var;
use function get_option;
use function password_hash;
use function preg_match;
use function strlen;
use function strpos;
use function strtolower;
use function trim;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing customer account registration and automated provisioning.
 *
 * Enforces email validation, configurable password complexity policies, email uniqueness,
 * secure password hashing (BCrypt default), and initial user role assignment.
 */
class UserRegistrationService
{
    /**
     * Database service instance.
     *
     * @var Database
     */
    public function __construct(private Database $db)
    {
    }

    /**
     * Register a new customer user.
     *
     * Sanitizes inputs, validates email format and password strength rules, verifies that
     * the email is not already taken, hashes the password, and inserts a new 'user' role record.
     *
     * @param array<string, mixed> $data Input payload containing:
     *                                   - 'email' (string): Required user email
     *                                   - 'password' (string): Required plaintext password
     *                                   - 'firstname' (string, optional): First name
     *                                   - 'lastname' (string, optional): Last name
     *                                   - 'phone' (string, optional): Contact telephone number
     * @return array<string, mixed> Result array with keys:
     *                              - 'success' (bool): True if registration succeeded
     *                              - 'user_id' (int, optional): ID of newly created user
     *                              - 'error' (string, optional): Localized error message on validation/DB failure
     */
    public function registerCustomer(array $data): array
    {
        // Sanitize email and names
        $email = strtolower(trim($data['email'] ?? ''));
        $firstname = trim($data['firstname'] ?? '');
        $lastname = trim($data['lastname'] ?? '');

        // Verify required fields
        if (empty($email) || empty($data['password'])) {
            return ['success' => false, 'error' => "Email a heslo sú povinné."];
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => "Neplatný formát emailu."];
        }

        // Validate password complexity against system configuration
        if (get_option('sec_strong_passwords', '0') === '1') {
            if (strlen($data['password']) < 10 || !preg_match('/[A-Z]/', $data['password']) || !preg_match('/[0-9]/', $data['password']) || !preg_match('/[^a-zA-Z0-9]/', $data['password'])) {
                return ['success' => false, 'error' => "Heslo musí mať aspoň 10 znakov a obsahovať veľké písmeno, číslo a špeciálny znak."];
            }
        } else {
            if (strlen($data['password']) < 8) {
                return ['success' => false, 'error' => "Heslo musí mať aspoň 8 znakov."];
            }
            if (!preg_match('/[A-Za-z]/', $data['password']) || !preg_match('/[0-9]/', $data['password'])) {
                return ['success' => false, 'error' => "Heslo musí obsahovať aspoň jedno písmeno a jedno číslo."];
            }
        }

        // Prohibit spaces inside passwords
        if (strpos($data['password'], ' ') !== false) {
            return ['success' => false, 'error' => "Heslo nesmie obsahovať medzery."];
        }

        // Check if email already exists in users table
        $check = $this->db->fetchValue("SELECT id FROM users WHERE email = ? LIMIT 1", [$email]);
        if ($check) {
            return ['success' => false, 'error' => "Tento email sa už používa."];
        }

        // Hash plaintext password using standard algorithm
        $pass = password_hash($data['password'], PASSWORD_DEFAULT);
        $phone = trim($data['phone'] ?? '');

        // Insert new customer record with default role 'user'
        $success = $this->db->execute(
            "INSERT INTO users (firstname, lastname, email, username, password, phone, role) VALUES (?, ?, ?, ?, ?, ?, 'user')",
            [$firstname, $lastname, $email, $email, $pass, $phone]
        );

        if ($success) {
            return ['success' => true, 'user_id' => (int) $this->db->lastInsertId()];
        }

        return ['success' => false, 'error' => "Registrácia zlyhala. Skúste to prosím neskôr."];
    }



    /**
     * Create a new verified customer user from Google OAuth.
     *
     * Automatically sets email_verified_at to NOW() and activates the account,
     * returning the full user row upon completion.
     *
     * @param string $email     Verified Google account email address
     * @param string $firstname User first name extracted from Google profile
     * @param string $lastname  User last name extracted from Google profile
     * @param string $password  Randomly generated password string to hash
     * @return array<string, mixed>|null The newly created user record, or null on insert failure
     */
    public function createGoogleCustomer(string $email, string $firstname, string $lastname, string $password): ?array
    {
        // Hash temporary or random password
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Insert user record with active status and immediate email verification
        $success = $this->db->execute(
            "INSERT INTO users (username, password, email, email_verified_at, firstname, lastname, role, is_active) VALUES (?, ?, ?, NOW(), ?, ?, 'user', 1)",
            [$email, $hash, $email, $firstname, $lastname]
        );

        if ($success) {
            $userId = $this->db->lastInsertId();
            return $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]) ?: null;
        }
        return null;
    }
}
