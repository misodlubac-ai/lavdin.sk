<?php

declare(strict_types=1);

/**
 * File: app/Services/Auth/LoginService.php
 * Role: Authentication Service - User Credentials, Rate Limiting, Device Challenges, PGP 2FA, and Sessions
 *
 * Description:
 * Core user authentication engine implementing secure password verification with timing-attack mitigation,
 * dual-tier brute force lockout (per IP and per target account username), new device verification challenges
 * with 6-digit email confirmation codes, administrative PGP 2FA challenges, legacy company auto-provisioning
 * for vendor migrations, persistent remember-me token generation with SHA256 hashed validators,
 * Google OAuth profile matching, and session role redirection.
 *
 * Upstream Callers:
 *   - App\Controllers\Auth\AuthController (web login, PGP challenge submission, 2FA code verification)
 *   - App\Controllers\Api\ApiAuthController (REST API login endpoint)
 *   - App\Services\Auth\OAuthService (Google OAuth post-authentication session initialization)
 *   - App\Services\Auth\EmailVerificationService (auto-login upon successful email verification)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Core\Mail (dispatching device verification codes)
 *   - App\Core\SessionManager (registering active sessions and multi-device concurrency)
 *   - App\Models\Company (auto-generating company profile and seeding default roles)
 *
 * Database Tables:
 *   - `users` (credentials, account statuses, PGP keys, session tracking)
 *   - `login_attempts` (IP and username attempt counters with sliding window timestamps)
 *   - `companies` (tenant verification and fallback provisioning)
 *   - `user_devices` (fingerprinted recognized client devices)
 *   - `login_challenges` (temporary 6-digit confirmation codes)
 *   - `user_tokens` (persistent 'remember me' selector/validator pairs)
 */

namespace App\Services\Auth;

use App\Core\Classes\Database;
use App\Core\Mail;
use App\Core\SessionManager;
use App\Models\Company;
use Exception;
use Throwable;

use function bin2hex;
use function ceil;
use function class_exists;
use function date;
use function defined;
use function error_log;
use function filter_var;
use function get_option;
use function hash;
use function header;
use function htmlspecialchars;
use function in_array;
use function md5;
use function password_verify;
use function random_bytes;
use function random_int;
use function session_id;
use function session_regenerate_id;
use function session_start;
use function session_status;
use function setcookie;
use function sprintf;
use function str_contains;
use function stripos;
use function strpos;
use function strtotime;
use function substr;
use function time;
use function trim;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class LoginService
 *
 * Provides authentication methods, brute-force mitigation, multi-factor challenges,
 * and authenticated session initialization.
 */
class LoginService
{
    /**
     * Initialize LoginService with database dependency injection.
     *
     * @param Database $db Active database instance
     */
    public function __construct(private Database $db)
    {
        // Property promotion sets $this->db
    }

    /**
     * Authenticate a user by username/email and password with rate limiting and 2FA.
     *
     * Verifies rate limits, executes dummy hash verification on nonexistent users to eliminate
     * timing attacks, validates password bcrypt hash, checks account/company suspension states,
     * triggers device verification challenges if logging in from an unrecognized device,
     * checks mandatory PGP 2FA policies, and initializes session state.
     *
     * @param string $login Username or email address
     * @param string $password Plaintext password
     * @param bool $remember Whether to issue a 30-day persistent cookie
     * @return array<string, mixed> Result payload containing success status, role, user_id, redirect URL, or challenge details
     */
    public function authenticate(string $login, string $password, bool $remember = false): array
    {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        if ($rateLimitError = $this->checkRateLimit($ip_address, $login)) {
            return $rateLimitError;
        }

        $user = $this->db->fetchRow("SELECT * FROM users WHERE username = ? OR email = ?", [$login, $login]);

        if (!$user) {
            // Mitigate timing attack user enumeration by hashing a dummy string
            password_verify($password, '$2y$10$abcdefghijklmnopqrstuveABCDEFGHIJKLMNOPQRSTUVWXYZ1234');
            $this->recordFailedAttempt($ip_address, $login);
            return ['success' => false, 'error' => "Chybné prihlasovacie údaje.", 'code' => 401];
        }

        if (!password_verify($password, $user['password'])) {
            $this->recordFailedAttempt($ip_address, $login);
            return ['success' => false, 'error' => "Chybné prihlasovacie údaje.", 'code' => 401];
        }

        if (isset($user['is_active']) && $user['is_active'] == 0 && $user['role'] !== 'superadmin') {
            return ['success' => false, 'error' => "Tento účet bol pozastavený administrátorom.", 'code' => 403];
        }

        if (isset($user['account_status']) && $user['account_status'] === 'pending_deletion') {
            return ['success' => false, 'error' => "Tento účet je v procese trvalého zmazania. Ak ho chcete obnoviť, kontaktujte podporu.", 'code' => 403];
        }

        if ($user['company_id']) {
            $companyStatus = $this->db->fetchValue("SELECT account_status FROM companies WHERE id = ?", [$user['company_id']]);
            if ($companyStatus === 'pending_deletion' && $user['role'] !== 'superadmin') {
                return ['success' => false, 'error' => "Firma, pod ktorú tento účet patrí, je v procese trvalého zmazania.", 'code' => 403];
            }
        }

        if (empty($user['email_verified_at'])) {
            return [
                'success' => false,
                'error' => "Váš e-mail nie je overený. Skontrolujte si schránku alebo kliknite na odkaz pre znovuzaslanie.",
                'code' => 403,
                'unverified' => true,
                'email' => $user['email'],
                'user_id' => $user['id']
            ];
        }

        $this->clearFailedAttempts($login);

        // Watchdog for legacy vendors -> company admins
        $this->ensureCompanyAdminHasCompany($user);

        // New Device Verification Challenge
        if ($deviceChallenge = $this->handleDeviceVerification($user, $ip_address, $remember)) {
            return $deviceChallenge;
        }

        // Global System Policy & PGP 2FA Check
        if ($twoFactorChallenge = $this->checkTwoFactorAuth($user, $remember)) {
            return $twoFactorChallenge;
        }

        $this->loginSessionInit($user, $remember);

        return [
            'success' => true,
            'role' => $user['role'],
            'user_id' => $user['id'],
            'redirect' => $this->getDefaultRedirect($user['role'])
        ];
    }

    /**
     * Inspect sliding-window failed login attempt thresholds for the given IP and username.
     *
     * Locks account logins for 15 minutes if 10 consecutive failed attempts occur.
     *
     * @param string $ip_address Client remote IP address
     * @param string $login Target username or email
     * @return array{success: bool, error: string, code: int}|null Rate limit error response or null if clear
     */
    private function checkRateLimit(string $ip_address, string $login): ?array
    {
        $lockout_mins = 15;
        $max_attempts = 10;

        $account_attempts = $this->db->fetchRow("SELECT SUM(attempts) as total_attempts, MAX(last_attempt) as last_attempt FROM login_attempts WHERE username = ?", [$login]);
        if ($account_attempts && $account_attempts['total_attempts'] >= $max_attempts) {
            $last = strtotime((string)$account_attempts['last_attempt']);
            $diff = time() - $last;
            if ($diff < $lockout_mins * 60) {
                return [
                    'success' => false,
                    'error' => "Príliš veľa neúspešných pokusov. Skúste to o " . ceil($lockout_mins - $diff / 60) . " minút.",
                    'code' => 429
                ];
            }
        }

        $attempt_data = $this->db->fetchRow("SELECT attempts, last_attempt FROM login_attempts WHERE ip_address = ? AND username = ?", [$ip_address, $login]);
        if ($attempt_data) {
            $attempts = $attempt_data['attempts'];
            $last = strtotime((string)$attempt_data['last_attempt']);
            $diff = time() - $last;
            if ($attempts >= $max_attempts && $diff < $lockout_mins * 60) {
                return [
                    'success' => false,
                    'error' => "Príliš veľa neúspešných pokusov. Skúste to o " . ceil($lockout_mins - $diff / 60) . " minút.",
                    'code' => 429
                ];
            }
        }
        return null;
    }

    /**
     * Increment the failed login counter for an IP and username pair.
     *
     * @param string $ip_address Client IP
     * @param string $login Username or email attempted
     * @return void
     */
    private function recordFailedAttempt(string $ip_address, string $login): void
    {
        $this->db->execute("INSERT INTO login_attempts (ip_address, username, attempts) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()", [$ip_address, $login]);
    }

    /**
     * Purge recorded failed attempts for a username upon successful authentication.
     *
     * @param string $login Username or email
     * @return void
     */
    private function clearFailedAttempts(string $login): void
    {
        $this->db->execute("DELETE FROM login_attempts WHERE username = ?", [$login]);
    }

    /**
     * Ensure legacy company_admin accounts possess an active company record, auto-provisioning one if missing.
     *
     * @param array<string, mixed> $user Reference to user record
     * @return void
     */
    private function ensureCompanyAdminHasCompany(array &$user): void
    {
        if ($user['role'] !== 'company_admin') {
            return;
        }

        $company_exists = false;
        if (!empty($user['company_id'])) {
            $company_exists = (bool)$this->db->fetchValue("SELECT 1 FROM companies WHERE id = ?", [$user['company_id']]);
        }

        if (!$company_exists) {
            try {
                $name = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
                if (empty($name)) {
                    $name = 'Nová firma';
                }

                $subdomain = 'firma-' . $user['id'] . '-' . substr(md5((string)time()), 0, 5);

                $subcheck = $this->db->fetchValue("SELECT id FROM companies WHERE subdomain = ?", [$subdomain]);
                if ($subcheck) {
                    $subdomain = "$subdomain-" . substr(md5((string)time()), 0, 4);
                }

                $email = $user['email'];

                $success = $this->db->execute(
                    "INSERT INTO companies (name, subdomain, email, billing_plan, subscription_status, owner_id) VALUES (?, ?, ?, 'free', 'active', ?)",
                    [$name, $subdomain, $email, $user['id']]
                );

                if ($success) {
                    $new_company_id = (int) $this->db->lastInsertId();

                    if ($new_company_id > 0) {
                        $this->db->execute("UPDATE users SET company_id = ? WHERE id = ?", [$new_company_id, $user['id']]);
                        $user['company_id'] = $new_company_id;

                        // UPDATE 2 [CODE-AUTH-COMPANY-001]: Company is already imported from App\Models and autoloaded; the old Services/Company.php path does not exist.
                        if (class_exists(Company::class)) {
                            Company::seedDefaultRoles($new_company_id, $this->db);
                        }
                    }
                }
            } catch (Exception $e) {
                error_log("Failed to auto-generate company for user {$user['id']}: " . $e->getMessage());
            }
        }
    }

    /**
     * Check if client device is recognized; if not and confirmation is enabled, issue email challenge code.
     *
     * @param array<string, mixed> $user User record
     * @param string $ip_address Remote IP address
     * @param bool $remember Remember me preference
     * @throws Throwable If database challenge insertion fails
     * @return array<string, mixed>|null Challenge payload or null if device is recognized/exempt
     */
    private function handleDeviceVerification(array $user, string $ip_address, bool $remember): ?array
    {
        $is_recognized_device = false;
        if (isset($_COOKIE['device_token'])) {
            $device_token = $_COOKIE['device_token'];
            $device_check = $this->db->fetchRow("SELECT id FROM user_devices WHERE user_id = ? AND device_token = ?", [$user['id'], $device_token]);
            if ($device_check) {
                $is_recognized_device = true;
                $this->db->execute("UPDATE user_devices SET last_used_at = NOW(), ip_address = ? WHERE id = ?", [$ip_address, $device_check['id']]);
            }
        }

        if (!empty($user['login_confirmation_enabled']) && !$is_recognized_device) {
            $code = sprintf("%06d", random_int(100000, 999999));
            $challenge_token = bin2hex(random_bytes(32));
            $created = date('Y-m-d H:i:s');
            $expires = date('Y-m-d H:i:s', time() + 900); // 15 mins

            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

            try {
                $this->db->execute(
                    "INSERT INTO login_challenges (user_id, token, code, ip_address, user_agent, status, created_at, expires_at) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)",
                    [$user['id'], $challenge_token, $code, $ip_address, $user_agent, $created, $expires]
                );
            } catch (Throwable $e) {
                if (stripos($e->getMessage(), 'user_agent') !== false || str_contains($e->getMessage(), '1054') || $e->getCode() === '42S22' || (string) $e->getCode() === '1054') {
                    $this->db->execute(
                        "INSERT INTO login_challenges (user_id, token, code, ip_address, status, created_at, expires_at) VALUES (?, ?, ?, ?, 'pending', ?, ?)",
                        [$user['id'], $challenge_token, $code, $ip_address, $created, $expires]
                    );
                } else {
                    throw $e;
                }
            }

            // Send email
            $subject = 'Overenie nového zariadenia - Lavdin';
            $content = "Dobrý deň " . htmlspecialchars($user['firstname']) . ",<br><br>Zaznamenali sme prihlásenie z nového zariadenia. Pre pokračovanie zadajte tento overovací kód:<br><br><h2 style='text-align:center;color:#2563eb;letter-spacing:5px;'>{$code}</h2><br>Kód je platný 15 minút.";
            $body = Mail::getTemplate($subject, 'Overenie nového zariadenia', $content, '', '');

            if (APP_DOMAIN !== 'localhost' && strpos(APP_DOMAIN, '127.0.0.1') === false) {
                if (!Mail::sendNow($user['email'], $subject, $body)) {
                    Mail::send($user['email'], $subject, $body);
                }
            } else {
                error_log("Mocked Device Verification for {$user['email']}: Code {$code}");
            }

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['login_challenge_pending_user_id'] = $user['id'];
            $_SESSION['login_challenge_pending_remember'] = $remember;

            return [
                'success' => true,
                'login_challenge' => true,
                'challenge_token' => $challenge_token
            ];
        }
        return null;
    }

    /**
     * Enforce system-wide administrative 2FA mandates and PGP cryptographic challenge checks.
     *
     * @param array<string, mixed> $user User record
     * @param bool $remember Remember me preference
     * @return array<string, mixed>|null Challenge payload or null if 2FA satisfied/not required
     */
    private function checkTwoFactorAuth(array $user, bool $remember): ?array
    {
        // Global System Policy: Force 2FA for administrators
        if (in_array($user['role'], ['superadmin', 'company_admin']) && get_option('sec_force_2fa', '0') === '1') {
            if (empty($user['pgp_public_key'])) {
                return [
                    'success' => false,
                    'error_type' => '2fa_required_setup',
                    'message' => 'Systém vyžaduje nastavené dvojfázové overenie (2FA) pre administrátorov. Kontaktujte podporu pre nastavenie.'
                ];
            }
        }

        // PGP 2FA Check for Superadmin
        if ($user['role'] === 'superadmin' && !empty($user['pgp_public_key'])) {
            $challenge = "Lavdin PGP Auth Challenge: " . bin2hex(random_bytes(32)) . "\nDate: " . date('Y-m-d H:i:s');
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['pgp_challenge'] = $challenge;
            $_SESSION['pgp_pending_user_id'] = $user['id'];
            $_SESSION['pgp_pending_remember'] = $remember;
            return [
                'success' => true,
                'pgp_required' => true,
                'challenge' => $challenge
            ];
        }
        return null;
    }

    /**
     * Initialize the user session after successful authentication.
     *
     * Regenerates PHP session ID to prevent session fixation, populates $_SESSION variables,
     * updates user presence flags in MySQL, registers with SessionManager, and sets 30-day
     * 'remember_me' cookie if requested.
     *
     * @param array<string, mixed> $user Authenticated user attributes
     * @param bool $remember Issue persistent remember-me cookie
     * @param bool $regenerate Regenerate session ID (default: true)
     * @return void
     */
    public function loginSessionInit(array $user, bool $remember = false, bool $regenerate = true): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($regenerate) {
            session_regenerate_id(true);
        }
        $_SESSION["loggedin"] = true;
        $_SESSION["user_id"] = $user['id'];
        $_SESSION["role"] = $user['role'];
        $_SESSION["username"] = $user['username'];
        $_SESSION["email"] = $user['email'];
        $_SESSION["company_id"] = ($user['role'] === 'superadmin') ? null : ($user['company_id'] ?? null);
        $_SESSION["name"] = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
        $_SESSION["firstname"] = $user['firstname'] ?? '';
        $_SESSION["lastname"] = $user['lastname'] ?? '';
        $_SESSION["id"] = $user['id']; // Legacy
        $_SESSION["meno"] = $_SESSION["firstname"]; // Legacy
        $_SESSION["priezvisko"] = $_SESSION["lastname"]; // Legacy
        $_SESSION['last_active'] = date('Y-m-d H:i:s');
        $_SESSION['session_id'] = session_id();
        $_SESSION['last_active_update'] = time();
        if (isset($user['tutorial_completed']) && (int) $user['tutorial_completed'] === 0 && ($user['role'] ?? '') === 'company_admin') {
            $_SESSION['start_tutorial'] = true;
        }
        $this->db->execute("UPDATE users SET session_id = ?, is_online = 1, last_active = ? WHERE id = ?", [session_id(), date('Y-m-d H:i:s'), $user['id']]);

        // Register session for multi-device tracking
        try {
            if (class_exists('SessionManager')) {
                SessionManager::registerSession((int) $user['id']);
            }
        } catch (Throwable $e) {
            error_log("SessionManager::registerSession failed: " . $e->getMessage());
        }

        if ($remember) {
            $selector = bin2hex(random_bytes(16));
            $validator = bin2hex(random_bytes(32));
            $hashed_validator = hash('sha256', $validator);
            $expires = date('Y-m-d H:i:s', time() + 86400 * 30);
            $this->db->execute(
                "INSERT INTO user_tokens (user_id, role, selector, hashed_validator, expires) VALUES (?, ?, ?, ?, ?)",
                [$user['id'], $user['role'], $selector, $hashed_validator, $expires]
            );
            $cookie_domain = '.' . APP_DOMAIN;
            if (strpos(APP_DOMAIN, 'localhost') !== false || filter_var(APP_DOMAIN, FILTER_VALIDATE_IP)) {
                $cookie_domain = '';
            }
            setcookie('remember_me', "$selector:$validator", time() + 86400 * 30, '/', $cookie_domain, isset($_SERVER['HTTPS']), true);
        }
    }

    /**
     * Resolve the default landing dashboard URL based on user role.
     *
     * @param string $role User role string ('superadmin', 'company_admin', 'employee', 'user')
     * @return string Relative dashboard route URL
     */
    public function getDefaultRedirect(string $role): string
    {
        return match ($role) {
            'superadmin' => '/superadmin/',
            'company_admin' => '/admin/',
            'employee' => '/employee/',
            'user' => '/user/',
            default => '/logout/'
        };
    }

    /**
     * Authenticate an existing user or request setup for a new account via Google OAuth payload.
     *
     * @param array<string, mixed> $googleUser Google user profile (email, given_name, family_name)
     * @return array<string, mixed> Authentication or setup_required response payload
     */
    public function loginWithGoogle(array $googleUser): array
    {
        $email = $googleUser['email'] ?? '';
        $firstname = $googleUser['given_name'] ?? '';
        $lastname = $googleUser['family_name'] ?? '';

        if (empty($email)) {
            return ['success' => false, 'error' => "Nepodarilo sa získať email od Googlu."];
        }

        // Check if user exists
        $user = $this->db->fetchRow("SELECT * FROM users WHERE email = ?", [$email]);

        if ($user) {
            // User exists, check standard gates
            if (isset($user['is_active']) && $user['is_active'] == 0 && $user['role'] !== 'superadmin') {
                return ['success' => false, 'error' => "Tento účet bol pozastavený administrátorom.", 'code' => 403];
            }

            if (isset($user['account_status']) && $user['account_status'] === 'pending_deletion') {
                return ['success' => false, 'error' => "Tento účet je v procese trvalého zmazania. Ak ho chcete obnoviť, kontaktujte podporu.", 'code' => 403];
            }

            if ($user['company_id']) {
                $companyStatus = $this->db->fetchValue("SELECT account_status FROM companies WHERE id = ?", [$user['company_id']]);
                if ($companyStatus === 'pending_deletion' && $user['role'] !== 'superadmin') {
                    return ['success' => false, 'error' => "Firma, pod ktorú tento účet patrí, je v procese trvalého zmazania.", 'code' => 403];
                }
            }

            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $remember = true;

            $this->ensureCompanyAdminHasCompany($user);

            // New Device Verification Challenge bypassed for Google Auth since they just authenticated via Google
            // if ($deviceChallenge = $this->handleDeviceVerification($user, $ip_address, $remember)) {
            //     return $deviceChallenge;
            // }

            // Global System Policy & PGP 2FA Check
            if ($twoFactorChallenge = $this->checkTwoFactorAuth($user, $remember)) {
                return $twoFactorChallenge;
            }

            $this->loginSessionInit($user, $remember); // Log in and remember them

            return [
                'success' => true,
                'role' => $user['role'],
                'user_id' => $user['id'],
                'redirect' => $this->getDefaultRedirect($user['role'])
            ];
        }

        // User does not exist, require setup
        return [
            'success' => true,
            'setup_required' => true,
            'google_user' => [
                'email' => $email,
                'firstname' => $firstname,
                'lastname' => $lastname
            ]
        ];
    }

    /**
     * Redirect already authenticated users away from public login/registration views to their role dashboard.
     *
     * @return void
     */
    public function redirectLoggedInUser(): void
    {
        if (!empty($_SESSION['loggedin'])) {
            $r = $_SESSION['role'] ?? '';
            $redirect = $this->getDefaultRedirect($r);

            if ($r === '') {
                error_log("Unknown role for logged in user: $r");
                header('Location: /logout/');
            } else {
                header("Location: $redirect");
            }
            exit;
        }
    }
}
