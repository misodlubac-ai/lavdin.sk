<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Password Reset Service
 *
 * @package   App\Services\Auth
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Auth\PasswordResetController (handles HTTP forgot password & reset actions)
 *   - App\Controllers\Auth\AuthController
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: PDO wrapper for token queries, transaction handling, and password updates
 *   - App\Core\Mail: Email dispatch with password reset link template
 *   - DateTime / Throwable: Native PHP time parsing and exception handling
 * - Database Tables:
 *   - users: Reads user ID/role by email/username; updates password hash
 *   - user_tokens: Inserts reset token selector & sha256 validator; deletes consumed token
 * - Constants & Options:
 *   - PANEL_URL: Base URL for administrative/client panel reset links
 *   - APP_DOMAIN: Detection of localhost/development environments
 *   - sec_strong_passwords: Global security option enforcing length/complexity rules
 */

namespace App\Services\Auth;

use App\Core\Classes\Database;
use App\Core\Mail;
use DateTime;
use Throwable;

use function bin2hex;
use function date;
use function defined;
use function error_log;
use function explode;
use function get_option;
use function hash;
use function password_hash;
use function preg_match;
use function random_bytes;
use function strlen;
use function strpos;
use function strtotime;
use function usleep;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing user password recovery and token-based password reset procedures.
 *
 * Implements secure selector/validator split-token architecture (preventing timing attacks),
 * rate limiting on pending tokens, password complexity enforcement, and transactional updates.
 */
class PasswordResetService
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
     * Process a forgotten password request and send an email.
     *
     * Validates user existence (without leaking timing information), enforces token rate limits,
     * generates a cryptographically secure split-token, stores the hashed validator in the database,
     * and dispatches a password reset email via Mail service.
     *
     * @param string $email User email or username requesting password reset
     * @return array<string, mixed> Result array with keys:
     *                              - 'success' (bool): True if request accepted or simulated
     *                              - 'error' (string, optional): Human-readable error message
     *                              - 'code' (int, optional): HTTP status code recommendation
     *                              - 'message' (string, optional): Informational note (e.g. dev mock)
     */
    public function processForgotPassword(string $email): array
    {
        // Lookup user ID by username or email address
        $userId = $this->db->fetchValue("SELECT id FROM users WHERE username = ? OR email = ?", [$email, $email]);

        if (!$userId) {
            // Mitigate timing attack by delaying slightly or just returning success
            usleep(200000); // 200ms delay to simulate hash/email time
            return ['success' => true]; // Don't reveal existence
        }

        // Rate limit: Max 3 active reset tokens per user
        $activeTokens = (int) $this->db->fetchValue("SELECT COUNT(*) FROM user_tokens WHERE user_id = ? AND expires > NOW() AND expires <= DATE_ADD(NOW(), INTERVAL 2 HOUR)", [$userId]);
        if ($activeTokens >= 3) {
            return ['success' => true]; // Silently rate limit to prevent email spam
        }

        // Generate split token components (selector: lookup key, validator: secret bearer key)
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $hashed_validator = hash('sha256', $validator);
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // Fetch user role for authorization context
        $role = $this->db->fetchValue("SELECT role FROM users WHERE id = ?", [$userId]) ?: 'user';

        // Persist token record with hashed secret
        $success = $this->db->execute(
            "INSERT INTO user_tokens (user_id, role, selector, hashed_validator, expires) VALUES (?, ?, ?, ?, ?)",
            [$userId, $role, $selector, $hashed_validator, $expires]
        );

        if (!$success) {
            return ['success' => false, 'error' => 'Chyba databázy.', 'code' => 500];
        }

        // Construct reset link containing selector:validator
        $token = "$selector:$validator";
        $link = PANEL_URL . "/reset-password?token=" . $token;

        $subject = 'Obnova hesla - Lavdin';
        $body = Mail::getPasswordResetTemplate($link);

        // Bypass actual email transmission on local/development hosts
        if (APP_DOMAIN === 'localhost' || strpos(APP_DOMAIN, '127.0.0.1') !== false) {
            error_log("Mocked forgot password for $email: $link");
            return ['success' => true, 'message' => 'Email mocked.'];
        }

        // Transmit reset email
        if (Mail::send($email, $subject, $body)) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Nepodarilo sa odoslať email.', 'code' => 500];
    }

    /**
     * Reset a user's password using a token.
     *
     * Validates split-token format and expiration against user_tokens, validates password
     * complexity policy according to system configuration, hashes the new password with bcrypt,
     * and executes a transaction updating the password and removing the consumed token.
     *
     * @param string $token       Combined split token string in "selector:validator" format
     * @param string $rawPassword New plaintext password submitted by user
     * @return array<string, mixed> Result array with keys:
     *                              - 'success' (bool): True if password successfully updated
     *                              - 'error' (string, optional): Error message describing failure reason
     *                              - 'code' (int, optional): HTTP status code recommendation (400, 401, 404, 500)
     */
    public function resetPassword(string $token, string $rawPassword): array
    {
        // Validate token format containing colon separator
        if (empty($token) || strpos($token, ':') === false) {
            return ['success' => false, 'error' => "Neplatný alebo expirovaný overovací odkaz.", 'code' => 400];
        }

        // Deconstruct selector and validator, computing hash of validator
        [$selector, $validator] = explode(':', $token);
        $hashed_validator = hash('sha256', $validator);

        // Retrieve token record matching selector and hashed validator
        $row = $this->db->fetchRow("SELECT user_id, expires FROM user_tokens WHERE selector = ? AND hashed_validator = ? LIMIT 1", [$selector, $hashed_validator]);

        if (!$row) {
            return ['success' => false, 'error' => "Neplatný overovací odkaz.", 'code' => 404];
        }

        $userId = $row['user_id'];
        $expires = new DateTime($row['expires']);
        $now = new DateTime();

        // Enforce token expiration deadline
        if ($expires <= $now) {
            return ['success' => false, 'error' => "Platnosť tohto odkazu už vypršala. Požiadajte o nový.", 'code' => 401];
        }

        // Validate password complexity rules based on system settings
        if (get_option('sec_strong_passwords', '0') === '1') {
            if (strlen($rawPassword) < 10 || !preg_match('/[A-Z]/', $rawPassword) || !preg_match('/[0-9]/', $rawPassword)) {
                return ['success' => false, 'error' => "Heslo musí mať aspoň 10 znakov, obsahovať veľké písmeno a číslo.", 'code' => 400];
            }
        } elseif (strlen($rawPassword) < 8) {
            return ['success' => false, 'error' => "Heslo musí mať aspoň 8 znakov.", 'code' => 400];
        }

        // Generate strong password hash
        $newPasswordHash = password_hash($rawPassword, PASSWORD_DEFAULT);

        // Transactionally update password and purge consumed token
        $this->db->beginTransaction();
        try {
            $this->db->execute("UPDATE users SET password = ? WHERE id = ?", [$newPasswordHash, $userId]);
            $this->db->execute("DELETE FROM user_tokens WHERE selector = ?", [$selector]);
            $this->db->commit();
            return ['success' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['success' => false, 'error' => "Nepodarilo sa aktualizovať heslo.", 'code' => 500];
        }
    }
}
