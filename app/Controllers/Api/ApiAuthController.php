<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Classes\BaseController;
use App\Core\Classes\Database;
use App\Core\Exceptions\HttpResponseException;
use App\Core\PgpVerifier;
use App\Core\SessionManager;
use App\Models\Company;
use App\Services\LegalAcceptanceService;
use Throwable;

use function count;
use function defined;
use function is_array;
use function strlen;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Controller handling API authentication endpoints, user registration, 2FA, PGP, and session management.
 */
class ApiAuthController extends BaseController
{
    /**
     * Authenticates user credentials and initiates sessions or 2FA/PGP challenges.
     *
     * @return void
     */
    public function login(): void
    {
        $this->requireMethod('POST');

        $login = trim(request()->post('username') ?? request()->post('login') ?? '');
        $password = trim(request()->post('password') ?? request()->post('heslo') ?? '');
        $remember = request()->hasPost('remember') && request()->post('remember') === 'on';

        if (empty($login) || empty($password)) {
            $this->jsonResponse(false, [], "Vyplňte všetky polia.", 400);
        }

        $res = $this->container->get(Auth::class)->authenticate($login, $password, $remember);

        if ($res['success']) {
            if (!empty($res['login_challenge'])) {
                $this->jsonResponse(true, [
                    "login_challenge" => true,
                    "challenge_token" => $res['challenge_token'] ?? ''
                ]);
            } elseif (!empty($res['pgp_required'])) {
                $this->jsonResponse(true, [
                    "pgp_required" => true,
                    "challenge" => $res['challenge'] ?? ''
                ]);
            } else {
                log_action("Login success (" . ucfirst($res['role']) . ")", $res['user_id']);
                $this->jsonResponse(true, [
                    "role" => $res['role'],
                    "redirect" => $res['redirect'],
                    "user_id" => $res['user_id']
                ]);
            }
        } else {
            log_action("Login failed", null, ["login" => $login, "error" => $res['error']]);
            $data = [];
            if (!empty($res['unverified'])) {
                $data['unverified'] = true;
                $data['email'] = $res['email'] ?? '';
                $data['redirect'] = '/verify?email=' . urlencode($res['email'] ?? '');
            }
            $this->jsonResponse(false, $data, $res['error'], $res['code'] ?? 200);
        }
    }

    /**
     * Handles self-service user registration with rate limiting and company assignment.
     *
     * @return void
     */
    public function register(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        ini_set('display_errors', '0');

        try {
            // IP-based rate limiting
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $rateLimitKey = 'reg_attempts_' . md5($ip);

            if (!isset($_SESSION[$rateLimitKey])) {
                $_SESSION[$rateLimitKey] = [
                    'count' => 0,
                    'last_attempt' => time()
                ];
            }

            $attempts = &$_SESSION[$rateLimitKey];
            if ($attempts['count'] > 5 && time() - $attempts['last_attempt'] < 300) {
                $this->jsonResponse(false, [], 'Príliš veľa pokusov o registráciu. Skúste to znova o 5 minút.', 429);
            }
            $attempts['count']++;
            $attempts['last_attempt'] = time();

            $input = $GLOBALS['JSON_INPUT'] ?? ($GLOBALS['JSON_INPUT'] ?? json_decode($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"), true)) ?? [];

            $type = $input['type'] ?? '';
            $legalAcceptance = is_array($input['legal_acceptance'] ?? null) ? $input['legal_acceptance'] : [];

            // Disposable email check
            $email = strtolower(trim($type === 'company' ? ($input['company']['email'] ?? '') : ($input['email'] ?? '')));
            if (!empty($email) && preg_match('/@(tempmail|guerrillamail|10minutemail|mailinator|yopmail|temp-mail|throwawaymail)\./i', $email)) {
                $this->jsonResponse(false, [], 'Použitie dočasných (disposable) emailových adries nie je povolené.', 400);
            }

            if ($type === 'user' && empty($legalAcceptance['platform_terms'])) {
                $this->jsonResponse(false, [], 'Pre registráciu je potrebné prijať Podmienky používania platformy.', 400);
            }
            if ($type === 'company' && (
                empty($legalAcceptance['platform_terms']) ||
                empty($legalAcceptance['business_terms']) ||
                empty($legalAcceptance['dpa'])
            )) {
                $this->jsonResponse(false, [], 'Pre registráciu firmy je potrebné prijať Podmienky používania platformy, Obchodné podmienky pre firmy a DPA.', 400);
            }

            if ($type === 'user') {
                $res = $this->container->get(Auth::class)->registerCustomer([
                    'firstname' => $input['firstname'] ?? '',
                    'lastname' => $input['lastname'] ?? '',
                    'email' => $email,
                    'password' => $input['password'] ?? '',
                    'phone' => $input['phone'] ?? ''
                ]);
                if ($res['success']) {
                    $_SESSION['reg_attempts'] = 0; // reset on success

                    LegalAcceptanceService::recordAcceptance((int)$res['user_id'], null, 'platform', 'customer_registration');

                    $_SESSION['gtm_fire_customer_registration'] = $res['user_id'];

                    $this->container->get(Auth::class)->sendVerificationEmail($res['user_id'], $email, $input['firstname'] ?? '');
                    $this->jsonResponse(true, [
                        'redirect' => '/verify?registered=true&email=' . urlencode($email),
                        'gtm_event' => ['role' => 'user', 'user_id' => $res['user_id']]
                    ]);
                } else {
                    $this->jsonResponse(false, [], $res['error']);
                }
            } elseif ($type === 'company') {
                $compData = [
                    'name' => $input['company']['name'] ?? '',
                    'subdomain' => $input['company']['domain'] ?? '',
                    'email' => $email,
                    'password' => $input['company']['password'] ?? '',
                    'firstname' => $input['contact']['firstname'] ?? '',
                    'lastname' => $input['contact']['lastname'] ?? '',
                    'street' => $input['contact']['street'] ?? '',
                    'city' => $input['contact']['city'] ?? '',
                    'zip' => $input['contact']['zip'] ?? '',
                    'phone' => $input['contact']['phone'] ?? '',
                    'billing_plan' => $input['billing_plan'] ?? 'starter',
                    'marketing_source' => $input['marketing_source'] ?? null,
                    'active_modules' => $input['active_modules'] ?? null,
                ];

                $res = $this->container->get(Company::class)->register($compData);
                if (!$res['success']) {
                    $this->jsonResponse(false, [], $res['error']);
                }

                $_SESSION['reg_attempts'] = 0; // reset on success

                $companyId = $res['company_id'];
                if (!empty($compData['active_modules']) && function_exists('company_set_modules')) {
                    company_set_modules((int) $companyId, (array) $compData['active_modules']);
                }
                $newUserId = $res['user_id'] ?? null;

                if ($newUserId) {
                    $_SESSION['gtm_fire_provider_registration'] = $newUserId;
                }

                $uId = $newUserId !== null ? (int)$newUserId : null;
                $cId = $companyId !== null ? (int)$companyId : null;
                LegalAcceptanceService::recordAcceptance($uId, $cId, 'platform', 'business_registration');
                LegalAcceptanceService::recordAcceptance($uId, $cId, 'business', 'business_registration');
                LegalAcceptanceService::recordAcceptance($uId, $cId, 'dpa', 'business_registration');

                $profileUpdate = [];
                if (!empty($input['description'])) {
                    $profileUpdate['about_text'] = $input['description'];
                }

                $profileUpdate['contact_address'] = ($input['contact']['street'] ?? '') . ', ' . ($input['contact']['city'] ?? '') . ' ' . ($input['contact']['zip'] ?? '');
                $profileUpdate['contact_phone'] = $input['contact']['phone'] ?? '';
                $profileUpdate['contact_email'] = $input['company']['email'] ?? '';

                if (!empty($input['lat'])) {
                    $profileUpdate['lat'] = $input['lat'];
                }
                if (!empty($input['lng'])) {
                    $profileUpdate['lng'] = $input['lng'];
                }
                if (!empty($input['category'])) {
                    $profileUpdate['category'] = $input['category'];
                }
                if (!empty($input['subcategory'])) {
                    $profileUpdate['subcategory'] = $input['subcategory'];
                }

                $this->container->get(Company::class)->updateProfile($companyId, $profileUpdate);

                // Set onboarding as incomplete
                $db = Database::getInstance();
                $db->execute("UPDATE companies SET onboarding_completed = 0 WHERE id = ?", [$companyId]);

                if ($newUserId) {

                    if (isset($_SESSION['google_setup']) && $_SESSION['google_setup']['email'] === $compData['email']) {
                        $db = Database::getInstance();
                        $db->execute("UPDATE users SET email_verified_at = NOW() WHERE id = ?", [$newUserId]);

                        $newUser = $db->fetchRow("SELECT * FROM users WHERE id = ?", [$newUserId]);
                        $this->container->get(Auth::class)->loginSessionInit($newUser, true);
                        unset($_SESSION['google_setup']);

                        if (function_exists('get_stripe_setup_url')) {
                            $base_url = "https://" . ($_SERVER['HTTP_HOST'] ?? 'lavdin.sk');
                            $success_url = "$base_url/admin/onboarding?registered=true&email=";
                            $cancel_url = "$base_url/login";
                            $setup_url = get_stripe_setup_url($companyId, $success_url, $cancel_url);
                            if ($setup_url) {
                                $this->jsonResponse(true, [
                                    'redirect' => $setup_url,
                                    'gtm_event' => $newUserId ? ['role' => 'company', 'user_id' => $newUserId] : null
                                ]);
                            }
                        }

                        $this->jsonResponse(true, [
                            'redirect' => '/admin/onboarding',
                            'gtm_event' => $newUserId ? ['role' => 'company', 'user_id' => $newUserId] : null
                        ]);
                    } else {
                        $verifyMethod = $input['verify_method'] ?? 'card';
                        $forceStripe = function_exists('get_stripe_setup_url') && ($compData['billing_plan'] !== 'free' || $verifyMethod === 'card');

                        if ($forceStripe) {
                            $_SESSION['pending_verification_user'] = [
                                'id' => $newUserId,
                                'email' => $compData['email'],
                                'firstname' => $compData['firstname']
                            ];

                            $base_url = "https://" . ($_SERVER['HTTP_HOST'] ?? 'lavdin.sk');
                            $success_url = "$base_url/verify?stripe_success=1";
                            $cancel_url = "$base_url/register";

                            $setup_url = get_stripe_setup_url($companyId, $success_url, $cancel_url);
                            if ($setup_url) {
                                // Always send verification email even if Stripe is forced!
                                $this->container->get(Auth::class)->sendVerificationEmail($newUserId, $compData['email'], $compData['firstname']);
                                $this->jsonResponse(true, [
                                    'redirect' => $setup_url,
                                    'gtm_event' => $newUserId ? ['role' => 'company', 'user_id' => $newUserId] : null
                                ]);
                            }
                        }

                        $this->container->get(Auth::class)->sendVerificationEmail($newUserId, $compData['email'], $compData['firstname']);
                        $this->jsonResponse(true, [
                            'redirect' => '/verify?registered=true&email=' . urlencode($compData['email']),
                            'gtm_event' => $newUserId ? ['role' => 'company', 'user_id' => $newUserId] : null
                        ]);
                    }
                } else {
                    $this->jsonResponse(true, ['redirect' => '/login']);
                }
            } else {
                $this->jsonResponse(false, [], 'Unknown registration type.');
            }
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in AuthController@register: $e");
            $this->jsonResponse(false, [], 'An unexpected error occurred: ' . $e->getMessage());
        }
    }

    /**
     * Sends password reset email instructions if the account exists.
     *
     * @return void
     */
    public function forgotPassword(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        log_action("Forgot password - processing POST", null, ["host" => $_SERVER['HTTP_HOST']]);

        $email = filter_var(request()->post('email') ?? '', FILTER_SANITIZE_EMAIL);

        if (empty($email)) {
            $this->jsonResponse(false, [], 'Zadajte email.', 400);
        }

        $res = $this->container->get(Auth::class)->processForgotPassword($email);

        if ($res['success']) {
            log_action("Forgot password - success/processed");
            $this->jsonResponse(true, isset($res['message']) ? ['message' => $res['message']] : []);
        } else {
            log_action("Forgot password - failed");
            $this->jsonResponse(false, [], $res['error'] ?? 'Nepodarilo sa odoslať email.', $res['code'] ?? 500);
        }
    }

    /**
     * Validates password reset token and updates the user's password.
     *
     * @return void
     */
    public function resetPassword(): void
    {
        $this->requireMethod('POST');

        $token = trim(request()->post("token") ?? '');
        $rawPassword = trim(request()->post("newPassword") ?? '');

        $field_errors = [];
        if (empty($rawPassword)) {
            $field_errors['newPassword'] = "Nové heslo je povinné.";
        } elseif (strlen($rawPassword) < 8) {
            $field_errors['newPassword'] = "Vaše nové heslo je príliš krátke. Musí mať aspoň 8 znakov.";
        }

        if (!empty($field_errors)) {
            $this->jsonResponse(false, $field_errors, "Prosím opravte chyby vo formulári.", 400);
        }

        $res = $this->container->get(Auth::class)->resetPassword($token, $rawPassword);

        if ($res['success']) {
            log_action("Reset password - Success");
            $this->jsonResponse(true, [], "Vaše heslo bolo úspešne zmenené. Teraz sa môžete prihlásiť.");
        } else {
            log_action("Reset password - Failed", null, ["error" => $res['error'] ?? '']);
            $this->jsonResponse(false, [], $res['error'] ?? "Nepodarilo sa aktualizovať heslo.", $res['code'] ?? 500);
        }
    }

    /**
     * Validates one-time 2FA login verification code or challenge token.
     *
     * @return void
     */
    public function verifyLoginCode(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $token = trim(request()->post('token') ?? '');
        $code = trim(request()->post('code') ?? '');

        if (empty($token) || empty($code) || empty($_SESSION['login_challenge_pending_user_id'])) {
            $this->jsonResponse(false, [], 'Chýbajú povinné údaje.');
        }

        $db = Database::getInstance();
        $userId = (int) $_SESSION['login_challenge_pending_user_id'];
        $remember = $_SESSION['login_challenge_pending_remember'] ?? false;

        $challenge = $db->fetchRow("SELECT * FROM login_challenges WHERE token = ? AND user_id = ? AND status = 'pending'", [$token, $userId]);

        if (!$challenge) {
            $this->jsonResponse(false, [], 'Neplatný alebo neexistujúci challenge.');
        }

        if (strtotime($challenge['expires_at']) < time()) {
            $db->execute("UPDATE login_challenges SET status = 'timeout' WHERE id = ?", [$challenge['id']]);
            $this->jsonResponse(false, [], 'Tento kód vypršal.');
        }

        if ($challenge['code'] !== $code) {
            $this->jsonResponse(false, [], 'Zadaný kód je nesprávny.');
        }

        $db->execute("UPDATE login_challenges SET status = 'approved' WHERE id = ?", [$challenge['id']]);

        $device_token = $_COOKIE['device_token'] ?? bin2hex(random_bytes(64));
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $existing = $db->fetchRow("SELECT id FROM user_devices WHERE user_id = ? AND device_token = ?", [$userId, $device_token]);
        if (!$existing) {
            $db->execute(
                "INSERT INTO user_devices (user_id, device_token, ip_address) VALUES (?, ?, ?)",
                [$userId, $device_token, $ip_address]
            );
        }

        $cookie_domain = '.' . APP_DOMAIN;
        if (strpos(APP_DOMAIN, 'localhost') !== false || filter_var(APP_DOMAIN, FILTER_VALIDATE_IP)) {
            $cookie_domain = '';
        }
        setcookie('device_token', $device_token, time() + 86400 * 365, '/', $cookie_domain, isset($_SERVER['HTTPS']), true);

        $user = $db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]);
        if ($user) {
            $auth = $this->container->get(Auth::class);

            if ($user['role'] === 'superadmin' && !empty($user['pgp_public_key'])) {
                $pgp_challenge = "Lavdin PGP Auth Challenge: " . bin2hex(random_bytes(32)) . "\nDate: " . date('Y-m-d H:i:s');
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['pgp_challenge'] = $pgp_challenge;
                $_SESSION['pgp_pending_user_id'] = $user['id'];
                $_SESSION['pgp_pending_remember'] = $remember;

                $this->jsonResponse(true, [
                    'pgp_required' => true,
                    'challenge' => $pgp_challenge
                ]);
            } else {
                $auth->loginSessionInit($user, (bool) $remember);

                unset($_SESSION['login_challenge_pending_user_id']);
                unset($_SESSION['login_challenge_pending_remember']);

                $this->jsonResponse(true, [
                    'redirect' => $auth->getDefaultRedirect($user['role'])
                ]);
            }
        } else {
            $this->jsonResponse(false, [], 'Účet nebol nájdený.');
        }
    }

    /**
     * Verifies cryptographic PGP challenge signature for passwordless login.
     *
     * @return void
     */
    public function verifyPgpLogin(): void
    {
        $this->requireMethod('POST');

        if (empty($_SESSION['pgp_pending_user_id']) || empty($_SESSION['pgp_challenge'])) {
            $this->jsonResponse(false, [], "Neplatná alebo expirovaná požiadavka na prihlásenie.", 400);
        }

        $signature = trim(request()->post('signature') ?? '');
        if (empty($signature)) {
            $this->jsonResponse(false, [], "Chýba PGP podpis.", 400);
        }

        $userId = $_SESSION['pgp_pending_user_id'];
        $db = Database::getInstance();
        $user = $db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]);

        if (!$user || empty($user['pgp_public_key'])) {
            $this->jsonResponse(false, [], "Používateľ nemá nastavený PGP kľúč.", 400);
        }

        $signedText = '';
        $verified = false;
        /** @var string $plaintext */
        if (extension_loaded('gnupg')) {
            $gnupgClass = '\gnupg';
            /** @var mixed $res */
            $res = new $gnupgClass();
            $info = $res->import($user['pgp_public_key']);
            $verify = $res->verify($signature, false, $plaintext);
            if ($verify && $plaintext !== false) {
                $signedText = trim($plaintext);
                $verified = true;
            }
        }

        if (!$verified && function_exists('sodium_crypto_sign_verify_detached')) {
            $result = PgpVerifier::verifyClearsigned($signature, $user['pgp_public_key']);

            if ($result['valid']) {
                $signedText = trim($result['text']);
                $verified = true;
            } else {
                error_log("[PGP Verify] Pure PHP verification failed: " . ($result['error'] ?? 'unknown'));
            }
        }

        if (!$verified && function_exists('exec')) {
            $gnupgHome = sys_get_temp_dir() . '/gnupg_' . uniqid();
            @mkdir($gnupgHome, 0700);
            putenv("GNUPGHOME=$gnupgHome");

            $pubKeyFile = "$gnupgHome/pubkey.asc";
            file_put_contents($pubKeyFile, $user['pgp_public_key']);
            @exec("gpg --import " . escapeshellarg($pubKeyFile) . " 2>/dev/null", $out, $ret);

            if ($ret === 0) {
                $sigFile = "$gnupgHome/sig.asc";
                file_put_contents($sigFile, $signature);

                $command = "gpg --decrypt " . escapeshellarg($sigFile) . " 2>/dev/null";
                $signedText = trim(shell_exec($command) ?? '');

                exec("gpg --verify " . escapeshellarg($sigFile) . " 2>/dev/null", $outVerify, $retVerify);
                $verified = $retVerify === 0 && !empty($signedText);

                @unlink($pubKeyFile);
                @unlink($sigFile);
                array_map(function ($f) {
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }, glob("$gnupgHome/*"));
                @rmdir($gnupgHome);
            } else {
                @unlink($pubKeyFile);
                array_map(function ($f) {
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }, glob("$gnupgHome/*"));
                @rmdir($gnupgHome);
            }
        }

        if (!$verified) {
            $this->jsonResponse(false, [], "Neplatný PGP podpis. Overenie zlyhalo všetkými dostupnými metódami.", 401);
        }

        $expectedChallenge = trim(str_replace("\r\n", "\n", $_SESSION['pgp_challenge']));
        $actualChallenge = trim(str_replace("\r\n", "\n", $signedText));

        if ($actualChallenge !== $expectedChallenge) {
            error_log("[PGP Verify] Challenge mismatch. Expected: " . json_encode($expectedChallenge) . " Got: " . json_encode($actualChallenge));
            $this->jsonResponse(false, [], "Podpísaný text sa nezhoduje s výzvou (challenge).", 401);
        }

        $remember = $_SESSION['pgp_pending_remember'] ?? false;

        unset($_SESSION['pgp_challenge']);
        unset($_SESSION['pgp_pending_user_id']);
        unset($_SESSION['pgp_pending_remember']);

        $this->container->get(Auth::class)->loginSessionInit($user, $remember);

        log_action("Login success via PGP 2FA (" . ucfirst($user['role']) . ")", $user['id']);

        $this->jsonResponse(true, [
            "role" => $user['role'],
            "redirect" => $this->container->get(Auth::class)->getDefaultRedirect($user['role']),
            "user_id" => $user['id']
        ]);
    }

    /**
     * Checks email availability during registration or account updates.
     *
     * @return void
     */
    public function checkEmail(): void
    {
        $this->requireMethod('GET');

        $email = request()->get('email') ?? '';

        if (empty($email)) {
            $this->jsonResponse(false, ['available' => false], 'Email je povinný');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(false, ['available' => false], 'Neplatný formát emailu');
        }

        $db = $this->container->get(Database::class);

        $exists_in_users = $db->fetchValue("SELECT 1 FROM users WHERE email = ? OR username = ?", [$email, $email]);
        $exists_in_companies = $db->fetchValue("SELECT 1 FROM companies WHERE email = ?", [$email]);

        $is_available = !($exists_in_users || $exists_in_companies);

        $this->jsonResponse(true, ['available' => (bool) $is_available]);
    }

    /**
     * Revokes a specific session device or all other active sessions for user.
     *
     * @return void
     */
    public function revokeSession(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $user_id = $this->requireAuth();

        $content_type = $_SERVER['CONTENT_TYPE'] ?? '';
        $input = (strpos($content_type, 'application/json') !== false) ?
        $GLOBALS['JSON_INPUT'] ?? ($GLOBALS['JSON_INPUT'] ?? json_decode($GLOBALS['RAW_INPUT'] ??
        file_get_contents("php://input"), true)) ?? [] : request()->getPostArray();

        $action = trim($input['action'] ?? '');

        try {
            if ($action === 'revoke_all') {
                $count = SessionManager::revokeAllOtherSessions($user_id);
                log_action("Sessions - Revoked all other ($count)", $user_id);
                $this->jsonResponse(true, [
                    'revoked_count' => $count,
                    'message' => $count > 0
                        ? "Úspešne odhlásené zo $count " . ($count === 1 ? 'zariadenia' : 'zariadení') . '.'
                        : 'Žiadne ďalšie relácie na odhlásenie.'
                ]);
            } elseif ($action === 'revoke_one') {
                $session_row_id = (int) ($input['session_id'] ?? 0);
                if ($session_row_id <= 0) {
                    $this->jsonResponse(false, [], 'Neplatné ID relácie.', 400);
                }

                $success = SessionManager::revokeSession($user_id, $session_row_id);
                if ($success) {
                    log_action("Session - Revoked #$session_row_id", $user_id);
                    $this->jsonResponse(true, ['message' => 'Zariadenie bolo úspešne odhlásené.']);
                } else {
                    $this->jsonResponse(false, [], 'Nepodarilo sa odhlásiť zariadenie. Nemôžete odhlásiť aktuálne zariadenie.', 400);
                }
            } else {
                $this->jsonResponse(false, [], 'Neznáma akcia.', 400);
            }
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log(message: "AuthController@revokeSession API error: " . $e->getMessage());
            $this->jsonResponse(false, [], message: 'Chyba pri odhlasovaní zariadenia.', statusCode: 500);
        }
    }

    /**
     * Lists active user login sessions and device metadata.
     *
     * @return void
     */
    public function getSessions(): void
    {
        $this->requireMethod('GET');
        $user_id = $this->requireAuth();
        session_write_close();

        try {
            $sessions = SessionManager::getUserSessions($user_id);
            $total_count = count($sessions);
            $active_count = SessionManager::getActiveSessionCount($user_id);

            $this->jsonResponse(true, [
                'sessions' => $sessions,
                'total_count' => $total_count,
                'active_count' => $active_count,
                'is_multi_device' => $total_count > 1
            ]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("AuthController@getSessions API error: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Chyba pri načítaní relácií.', 500);
        }
    }
}
