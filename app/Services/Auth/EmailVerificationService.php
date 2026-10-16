<?php

declare(strict_types=1);

/**
 * File: app/Services/Auth/EmailVerificationService.php
 * Role: Authentication Service - Email Verification, Account Activation Tokens, and Claim Workflows
 *
 * Description:
 * Manages email address verification workflows and administrative invitation activations.
 * Generates cryptographically secure 256-bit random tokens, handles table creation fallbacks,
 * renders branded email notification templates via Core Mail, validates token expiration timestamps,
 * activates pending user accounts with password hashing, and initializes authenticated sessions
 * via LoginService upon successful verification.
 *
 * Upstream Callers:
 *   - App\Controllers\Auth\AuthController (verification and activation HTTP routes)
 *   - App\Services\Auth\UserRegistrationService (post-registration verification dispatch)
 *   - App\Services\SuperAdmin\SuperAdminMail (claim/invitation emails for pre-created businesses)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Core\Mail (HTML email rendering and SMTP dispatch)
 *   - App\Services\Auth\LoginService (session establishment and default role redirects)
 *   - App\Services\SuperAdmin\SuperAdmin (cascading company deletion on activation rejection)
 *
 * Database Tables:
 *   - `email_verifications` (one-time cryptographic verification tokens and expiration timestamps)
 *   - `users` (account activation state, email_verified_at timestamps, password hashes)
 *   - `companies` (business entity correlation and metadata extraction)
 *   - `automated_campaign_logs` (tracking claimed campaign status conversions)
 */

namespace App\Services\Auth;

use App\Core\Classes\Database;
use App\Core\Mail;
use App\Services\Auth\LoginService;
use App\Services\SuperAdmin\SuperAdmin;
use Throwable;

use function bin2hex;
use function date;
use function defined;
use function error_log;
use function htmlspecialchars;
use function in_array;
use function password_hash;
use function random_bytes;
use function strpos;
use function time;
use function trim;
use function ucfirst;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class EmailVerificationService
 *
 * Handles issuing, verifying, activating, and rejecting cryptographic email confirmation tokens.
 */
class EmailVerificationService
{
    /**
     * Initialize EmailVerificationService with the database singleton.
     *
     * @param Database $db Active database instance
     */
    public function __construct(private Database $db)
    {
        // Property promotion sets $this->db
    }

    /**
     * Send an email verification link to a newly registered user.
     *
     * Generates a 256-bit secure token valid for 24 hours, persists it into `email_verifications`,
     * and dispatches a branded verification email. In local environments, logs the link without sending.
     *
     * @param int $userId Target user primary key ID
     * @param string $email Recipient email address
     * @param string $firstname User's given name for personal salutation
     * @return bool True if token persisted and email successfully queued/sent
     */
    public function sendVerificationEmail(int $userId, string $email, string $firstname): bool
    {
        $token = bin2hex(random_bytes(32)); // 256-bit secure token
        $expires = date('Y-m-d H:i:s', time() + 86400); // 24 hours
        try {
            $this->db->execute("DELETE FROM email_verifications WHERE user_id = ?", [$userId]);
            $success = $this->db->execute("INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)", [$userId, $token, $expires]);
        } catch (Throwable $e) {
            // If table doesn't exist, create it and retry
            $this->db->execute("CREATE TABLE IF NOT EXISTS email_verifications (
                user_id INT PRIMARY KEY,
                token VARCHAR(255) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_token (token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $this->db->execute("DELETE FROM email_verifications WHERE user_id = ?", [$userId]);
            $success = $this->db->execute("INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)", [$userId, $token, $expires]);
        }
        if (!$success) {
            return false;
        }

        $link = "https://" . APP_DOMAIN . "/verify?token=" . $token;

        $subject = 'Overenie e-mailu - Lavdin';
        $title = 'Overenie vašej e-mailovej adresy';
        $content = "Dobrý deň " . htmlspecialchars($firstname) . ",<br><br>
        ďakujeme za registráciu v systéme Lavdin. Kliknutím na tlačidlo nižšie úspešne overíte svoj e-mail a aktivujete svoj účet. Odkaz je platný 24 hodín.";

        $body = Mail::getTemplate($subject, $title, $content, 'Overiť e-mail', $link);

        if (APP_DOMAIN === 'localhost' || strpos(APP_DOMAIN, '127.0.0.1') !== false) {
            error_log("Verification email mocked for $email. Verification link: $link");
            return true;
        }

        return Mail::send($email, $subject, $body);
    }

    /**
     * Verify the email address using a one-time token and automatically log in the user.
     *
     * Validates token existence and expiry, marks user as verified and active, purges the token,
     * initializes an authenticated session via LoginService, and resolves the role redirect URL.
     *
     * @param string $token Cryptographic verification token from URL
     * @return array{success: bool, user_id?: int, redirect?: string, error?: string}
     */
    public function verifyEmailToken(string $token): array
    {
        $verification = $this->db->fetchRow(
            "SELECT * FROM email_verifications WHERE token = ? AND expires_at > NOW() LIMIT 1",
            [$token]
        );

        if (!$verification) {
            return ['success' => false, 'error' => 'Neplatný alebo expirovaný overovací odkaz.'];
        }

        $userId = $verification['user_id'];

        // Mark user as verified and active
        $this->db->execute(
            "UPDATE users SET email_verified_at = NOW(), is_active = 1 WHERE id = ?",
            [$userId]
        );

        // Clean up token
        $this->db->execute(
            "DELETE FROM email_verifications WHERE user_id = ?",
            [$userId]
        );

        // Auto login after verification
        $user = $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]);
        if ($user) {

            $loginService = new LoginService($this->db);
            $loginService->loginSessionInit($user, true);
            return [
                'success' => true,
                'user_id' => $userId,
                'redirect' => $loginService->getDefaultRedirect($user['role'])
            ];
        }

        return ['success' => true, 'user_id' => $userId];
    }

    /**
     * Send an account activation email to a pre-created account or claimed business profile.
     *
     * @param int $userId Target user ID
     * @param string $email Recipient email address
     * @param string $firstname User's given name
     * @param array<string, mixed>|null $companyData Optional pre-populated merchant profile data
     * @return bool True if activation email queued/sent
     */
    public function sendActivationEmail(int $userId, string $email, string $firstname, ?array $companyData = null): bool
    {
        $token = bin2hex(random_bytes(32)); // 256-bit secure token
        $expires = date('Y-m-d H:i:s', time() + 86400 * 60); // 7 days for account activation

        // Clean up any existing tokens
        try {
            $this->db->execute("DELETE FROM email_verifications WHERE user_id = ?", [$userId]);
            $success = $this->db->execute(
                "INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)",
                [$userId, $token, $expires]
            );
        } catch (Throwable $e) {
            $this->db->execute("CREATE TABLE IF NOT EXISTS email_verifications (
                user_id INT PRIMARY KEY,
                token VARCHAR(255) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_token (token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $this->db->execute("DELETE FROM email_verifications WHERE user_id = ?", [$userId]);
            $success = $this->db->execute(
                "INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)",
                [$userId, $token, $expires]
            );
        }

        if (!$success) {
            return false;
        }

        $link = "https://" . APP_DOMAIN . "/activate?token=" . $token;

        $subject = htmlspecialchars($firstname) . ', váš profil na ' . ucfirst(APP_DOMAIN) . ' je pripravený';

        $user = $this->db->fetchRow("SELECT role FROM users WHERE id = ?", [$userId]);
        $target_role = $user['role'] ?? 'user';

        if ($companyData !== null || in_array($target_role, ['company_admin'])) {
            if ($companyData === null) {
                $address = 'Zatiaľ nezadané';
                $phone = 'Zatiaľ nezadané';
                $name = 'Váš nový profil';
                $type = 'Služba / Prevádzka';
                $hours = 'Zatiaľ nezadané';
                $tags = ['Nový profil'];

                if ($target_role === 'company_admin') {
                    $company = $this->db->fetchRow("SELECT * FROM companies WHERE id = (SELECT company_id FROM users WHERE id = ?)", [$userId]);
                    if ($company) {
                        $name = $company['name'];
                        $type = $company['category'] ?: 'Služba / Prevádzka';
                        if (!empty($company['street']) || !empty($company['city'])) {
                            $address = trim(($company['street'] ?? '') . ', ' . ($company['city'] ?? ''), ', ');
                        }
                        if (!empty($company['phone'])) {
                            $phone = $company['phone'];
                        }
                        $tags = [$type];
                    }
                }

                $companyData = [
                    'name' => $name,
                    'type' => $type,
                    'address' => $address,
                    'phone' => $phone,
                    'email' => $email,
                    'hours' => $hours,
                    'tags' => $tags,
                    'image_url' => 'https://' . APP_DOMAIN . '/assets/images/placeholder.jpg',
                    'variant' => 'multi',
                    'edit_url' => "$link&action=edit",
                    'reject_url' => "$link&action=reject"
                ];
            } else {
                if (!isset($companyData['edit_url'])) {
                    $companyData['edit_url'] = "$link&action=edit";
                }
                if (!isset($companyData['reject_url'])) {
                    $companyData['reject_url'] = "$link&action=reject";
                }
            }
            $companyData['confirm_url'] = $link;
            $body = Mail::getClaimBusinessTemplate($companyData);
        } else {
            $title = 'Aktivácia Vášho účtu';
            $content = "Dobrý deň " . htmlspecialchars($firstname) . ",<br><br>
            Váš účet v systéme Lavdin bol úspešne vytvorený administrátorom. Pre jeho aktiváciu a nastavenie Vášho hesla prosím kliknite na tlačidlo nižšie. Odkaz je platný 7 dní.";

            $body = Mail::getTemplate($subject, $title, $content, 'Aktivovať účet', $link);
        }

        if (APP_DOMAIN === 'localhost' || strpos(APP_DOMAIN, '127.0.0.1') !== false) {
            error_log("Activation email mocked for $email. Activation link: $link");
            return true;
        }

        return Mail::send($email, $subject, $body);
    }

    /**
     * Get the user and company info associated with an active activation token.
     *
     * @param string $token Cryptographic token
     * @return array<string, mixed>|null User details or null if token is expired/invalid
     */
    public function getActivationUser(string $token): ?array
    {
        $verification = $this->db->fetchRow(
            "SELECT u.id, u.id as user_id, u.email, u.firstname, u.lastname, u.role, u.company_id FROM email_verifications v JOIN users u ON v.user_id = u.id WHERE v.token = ? AND v.expires_at > NOW() LIMIT 1",
            [$token]
        );
        return $verification ?: null;
    }

    /**
     * Activate the account, set the user's permanent password, and establish login session.
     *
     * Hashes password via bcrypt, marks account as active and email as verified, updates campaign logs
     * to 'claimed' for company administrators, deletes the token, and initializes a login session.
     *
     * @param string $token Cryptographic activation token
     * @param string $password User-chosen plaintext password
     * @return array{success: bool, redirect?: string, error?: string}
     */
    public function activateAccount(string $token, string $password): array
    {
        $verification = $this->db->fetchRow(
            "SELECT * FROM email_verifications WHERE token = ? AND expires_at > NOW() LIMIT 1",
            [$token]
        );

        if (!$verification) {
            return ['success' => false, 'error' => 'Neplatný alebo expirovaný aktivačný odkaz.'];
        }

        $userId = $verification['user_id'];
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Update user to active and set password
        $success = $this->db->execute(
            "UPDATE users SET password = ?, is_active = 1, email_verified_at = NOW() WHERE id = ?",
            [$hash, $userId]
        );

        if ($success) {
            $user = $this->db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]);
            if ($user && $user['role'] === 'company_admin') {
                // Track acquisition campaign success
                $this->db->execute("UPDATE automated_campaign_logs SET status = 'claimed' WHERE email_address = ?", [$user['email']]);
            }

            // Clean up token
            $this->db->execute("DELETE FROM email_verifications WHERE user_id = ?", [$userId]);

            // Auto login after activation
            if ($user) {

                $loginService = new LoginService($this->db);
                $loginService->loginSessionInit($user, true);
                return [
                    'success' => true,
                    'redirect' => $loginService->getDefaultRedirect($user['role'])
                ];
            }

            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Chyba pri aktivácii účtu.'];
    }

    /**
     * Reject an account activation, cascading deletion to the unactivated user and linked company.
     *
     * @param array<string, mixed> $user User record containing 'id' and optional 'company_id'
     * @param string $token Activation token to purge
     * @return bool True on successful removal, false on error
     */
    public function rejectActivation(array $user, string $token): bool
    {
        // UPDATE 2 [CODE-AUTH-REJECT-001]: SuperAdmin is already imported from App\Models; the removed Services/SuperAdmin.php path does not exist.
        $this->db->beginTransaction();
        try {
            if (!empty($user['company_id'])) {
                SuperAdmin::deleteCompany($user['company_id']);
            }
            $this->db->execute("DELETE FROM users WHERE id = ?", [$user['id']]);
            $this->db->execute("DELETE FROM email_verifications WHERE token = ?", [$token]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            error_log("Failed to reject activation: " . $e->getMessage());
            return false;
        }
    }
}
