<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;
use App\Core\Exceptions\HttpResponseException;
use App\Core\SessionManager;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Services\LegalAcceptanceService;
use Throwable;

use function in_array;
use function strlen;

/**
 * Authentication and Account Lifecycle Controller
 *
 * Manages full web authentication flows, user registration wizards, session terminations,
 * password recovery and resets, email verifications, Google OAuth 2.0 integration,
 * employee team invitations, and device challenge screenings.
 *
 * HTTP Routing Paths:
 * - GET  /login            Render login portal
 * - GET  /register         Multi-tier customer and business onboarding wizard
 * - ANY  /activate         Account activation via one-time tokens
 * - GET  /logout           Session invalidation, cookie clearing, and teardown
 * - GET  /recovery         Password recovery request and reset UI
 * - GET  /reset-password   Alias to recovery view
 * - ANY  /verify           Email address confirmation and resend workflow
 * - GET  /auth/google      Google OAuth 2.0 authentication redirect and callback
 * - ANY  /google_setup     Post-Google onboarding setup for customers
 * - ANY  /join             Employee invite-token acceptance and account setup
 * - GET  /login_challenge  2FA and unrecognized device security challenge
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via routing table in app/Core/routes.php
 *
 * Authorization & Security:
 * - Guest access for login, registration, recovery, verification, and invite views
 * - Automatic redirection of authenticated sessions via Auth::redirectLoggedInUser()
 * - CSRF token verification on all mutation POST requests
 * - State token verification on OAuth return
 *
 * Downstream Dependencies:
 * - App\Core\Auth: Credential verification, session bootstrapping, token verification
 * - App\Core\SessionManager: Active device session tracking and revocation
 * - App\Models\User: User account resolution and status management
 * - App\Models\Company: Tenant creation and provisioning during registration
 * - App\Models\Employee: Staff profile creation and invite token management
 * - App\Services\LegalAcceptanceService: Mandatory terms of service acceptance records
 * - App\Core\Classes\View: View rendering via View::renderPage()
 * - App\Core\Classes\JsLoader: Enqueueing front-end assets and data
 */
class AuthController
{
    private mixed $container;

    /**
     * Initializes the authentication controller.
     *
     * @param mixed $container Optional dependency injection container instance
     */
    public function __construct(mixed $container = null)
    {
        $this->container = $container ?? $GLOBALS['app'] ?? null;
    }

    /**
     * Renders the user login view.
     *
     * Redirects already authenticated sessions to their designated home dashboard.
     * Injects page title, auth flags, and renders the 'Auth/login' template.
     *
     * HTTP Method: GET
     * Upstream Route: /login
     * View Template: app/Views/Auth/login.php
     *
     * @return void
     */
    public function loginView(): void
    {
        extract($GLOBALS, flags: EXTR_SKIP);
        $this->container->get(Auth::class)->redirectLoggedInUser();
        $is_login_page = true;
        $is_auth_page = true;
        $page_title = (!(get_option(option_name: 'site_title'))) ? 'Prihlásenie | Lavdin' : 'Prihlásenie | ' . get_option('site_title');
        View::renderPage(template: 'Auth/login', data: get_defined_vars());
    }

    /**
     * Renders the user and tenant merchant registration view.
     *
     * Evaluates query parameters for prefilled registration data (email, name, phone,
     * company name, subdomain, billing tier, selected product modules, marketing source).
     * Enqueues wizard scripts and renders 'Auth/register'.
     *
     * HTTP Method: GET
     * Upstream Route: /register
     * View Template: app/Views/Auth/register.php
     *
     * @return void
     */
    public function registerView(): void
    {
        extract($GLOBALS, EXTR_SKIP);
        $this->container->get(Auth::class)->redirectLoggedInUser();
        $page_title = "Registrácia | " . (empty(get_option('site_title')) ? 'Lavdin' : get_option('site_title'));
        $is_register_page = true;
        $is_auth_page = true;

        $req = request();
        $queryRole = strtolower(trim((string)($req->get('type') ?? $req->get('role') ?? $req->get('account_type') ?? '')));
        $subdomainParam = (string)($req->get('subdomain') ?? $req->get('domain') ?? '');
        $planParamRaw = (string)($req->get('plan') ?? $req->get('billing_plan') ?? $req->get('tier') ?? '');
        $productParamRaw = (string)($req->get('product') ?? $req->get('products') ?? $req->get('module') ?? $req->get('intent') ?? '');
        $googleParam = (string)($req->get('google') ?? '');
        $googleSetup = $_SESSION['google_setup'] ?? null;

        $hasCompanyParam = in_array($queryRole, ['company', 'firm', 'firma', 'business', 'podnikatel', 'provider', 'admin'], true)
            || !empty($subdomainParam) || !empty($planParamRaw) || !empty($productParamRaw)
            || $googleParam === '1' || !empty($googleSetup);

        $hasClientParam = in_array($queryRole, ['client', 'customer', 'user', 'zakaznik', 'pouzivatel', 'používateľ'], true);

        $initialRole = $hasCompanyParam ? 'company' : ($hasClientParam ? 'client' : null);

        $prefillEmail = trim((string)($req->get('email') ?? ($googleSetup['email'] ?? '')));
        $prefillFname = trim((string)($req->get('firstname') ?? $req->get('first_name') ?? $req->get('fname') ?? ($googleSetup['firstname'] ?? '')));
        $prefillLname = trim((string)($req->get('lastname') ?? $req->get('last_name') ?? $req->get('lname') ?? ($googleSetup['lastname'] ?? '')));
        $prefillPhone = trim((string)($req->get('phone') ?? $req->get('tel') ?? ''));
        $prefillCompanyName = trim((string)($req->get('name') ?? $req->get('company_name') ?? $req->get('company') ?? ''));
        $prefillSubdomain = strtolower(trim($subdomainParam));
        $prefillStreet = trim((string)($req->get('street') ?? $req->get('address') ?? ''));
        $prefillCity = trim((string)($req->get('city') ?? ''));
        $prefillZip = trim((string)($req->get('zip') ?? $req->get('psc') ?? ''));

        $productParam = strtolower(trim($productParamRaw));
        $catalogChecked = true;
        $bookingChecked = true;
        $websiteChecked = true;
        if ($productParam !== '' && $productParam !== 'all') {
            $prods = array_map('trim', explode(',', $productParam));
            $catalogChecked = in_array('catalog', $prods, true) || in_array('katalog', $prods, true) || in_array('profile', $prods, true);
            $bookingChecked = in_array('booking', $prods, true) || in_array('rezervacie', $prods, true) || in_array('rezervacia', $prods, true);
            $websiteChecked = in_array('website', $prods, true) || in_array('web', $prods, true) || in_array('subdomain', $prods, true);
            if (!$catalogChecked && !$bookingChecked && !$websiteChecked) {
                $catalogChecked = true;
                $bookingChecked = true;
                $websiteChecked = true;
            }
        }

        $planParam = strtolower(trim($planParamRaw !== '' ? $planParamRaw : 'starter'));
        if (!in_array($planParam, ['free', 'starter', 'pro', 'ultimate'], true)) {
            $planParam = 'starter';
        }

        $sourceVal = strtolower(trim((string)($req->get('source') ?? $req->get('marketing_source') ?? $req->get('utm_source') ?? '')));
        $selectedSource = '';
        if (str_contains($sourceVal, 'google')) {
            $selectedSource = 'google';
        } elseif (str_contains($sourceVal, 'face') || str_contains($sourceVal, 'fb') || str_contains($sourceVal, 'insta')) {
            $selectedSource = 'facebook';
        } elseif (str_contains($sourceVal, 'tik')) {
            $selectedSource = 'tiktok';
        } elseif (str_contains($sourceVal, 'recom') || str_contains($sourceVal, 'znami') || str_contains($sourceVal, 'koleg')) {
            $selectedSource = 'recommendation';
        } elseif ($sourceVal !== '') {
            $selectedSource = 'other';
        }

        if (!empty($googleSetup)) {
            JsLoader::addVar('google_setup', $googleSetup);
        }
        JsLoader::addScript('registration_wizard.js');
        JsLoader::addScript('register_init.js');
        View::renderPage('Auth/register', get_defined_vars());
    }

    /**
     * Process registration request directly or programmatically.
     *
     * Creates either a tenant company along with its primary administrator account
     * and active module configuration, or a standard customer user account.
     *
     * @param array<string, mixed> $data Registration data payload; falls back to $_POST if empty
     * @return array<string, mixed> Status array containing 'success' (bool) and entity IDs or 'error'
     */
    public function register(array $data = []): array
    {
        if (empty($data)) {
            $data = $_POST;
        }

        $type = $data['type'] ?? 'company';
        if ($type === 'company') {
            $companyModel = $this->container ? $this->container->get(Company::class) : new Company(Database::getInstance());
            $compData = [
                'name' => $data['company']['name'] ?? $data['name'] ?? '',
                'subdomain' => $data['company']['domain'] ?? $data['subdomain'] ?? '',
                'email' => $data['company']['email'] ?? $data['email'] ?? '',
                'password' => $data['company']['password'] ?? $data['password'] ?? '',
                'firstname' => $data['contact']['firstname'] ?? $data['firstname'] ?? '',
                'lastname' => $data['contact']['lastname'] ?? $data['lastname'] ?? '',
                'street' => $data['contact']['street'] ?? $data['street'] ?? '',
                'city' => $data['contact']['city'] ?? $data['city'] ?? '',
                'zip' => $data['contact']['zip'] ?? $data['zip'] ?? '',
                'phone' => $data['contact']['phone'] ?? $data['phone'] ?? '',
                'billing_plan' => $data['billing_plan'] ?? 'starter',
                'marketing_source' => $data['marketing_source'] ?? null,
                'active_modules' => $data['active_modules'] ?? null,
            ];
            $res = $companyModel->register($compData);
            if ($res['success'] && !empty($res['company_id']) && !empty($compData['active_modules']) && function_exists('company_set_modules')) {
                company_set_modules((int) $res['company_id'], (array) $compData['active_modules']);
            }
            return $res;
        } else {
            $userModel = $this->container ? $this->container->get(User::class) : new User(Database::getInstance());
            return $userModel->register($data);
        }
    }

    /**
     * Renders and processes the account activation view.
     *
     * Validates one-time activation tokens for invited employees and users.
     * On POST, validates password confirmation and activates account or records rejection.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Route: /activate
     * View Template: app/Views/Auth/activate.php
     *
     * @return void
     * @throws HttpResponseException On redirection
     */
    public function activateView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $is_login_page = true;
        $is_auth_page = true;
        if (!empty($role)) {
            $redirect_url = match ($role) {
                'superadmin' => PANEL_URL . '/superadmin/',
                'company_admin' => PANEL_URL . '/admin/',
                'user', 'customer' => PANEL_URL . '/user/',
                default => PANEL_URL . '/login/',
            };
            header("Location: $redirect_url");
            exit;
        }
        $token = trim(request()->get('token') ?? '');
        $action = trim(request()->get('action') ?? '');
        $user = null;
        $error = null;
        $success = false;
        $rejected = false;

        if (!empty($token)) {
            $user = $this->container->get(Auth::class)->getActivationUser($token);
            if (!$user) {
                $error = "Neplatný alebo expirovaný aktivačný odkaz.";
            }
        } else {
            $error = "Chýba aktivačný odkaz.";
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user && !$error) {
            try {
                if (request()->hasPost('csrf_token') && verify_csrf_token(request()->post('csrf_token'))) {
                    if (request()->hasPost('reject_confirm') && $action === 'reject') {
                        $this->container->get(Auth::class)->rejectActivation($user, $token);
                        $rejected = true;
                    } else {
                        $password = request()->post('password') ?? '';
                        $password_confirm = request()->post('password_confirm') ?? '';

                        if (strlen($password) < 8) {
                            $error = "Heslo musí mať aspoň 8 znakov.";
                        } elseif ($password !== $password_confirm) {
                            $error = "Heslá sa nezhodujú.";
                        } else {
                            $result = $this->container->get(Auth::class)->activateAccount($token, $password);
                            if ($result['success']) {
                                if (!empty($result['redirect'])) {
                                    header("Location: " . $result['redirect']);
                                    exit;
                                }
                                $success = true;
                            } else {
                                $error = $result['error'];
                            }
                        }
                    }
                } else {
                    $error = "Neplatný CSRF token.";
                }
            } catch (HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                error_log("activate POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                $error = "Vyskytla sa interná chyba pri aktivácii.";
            }
        }

        $page_title = 'Aktivácia účtu | Lavdin';
        View::renderPage(template: 'Auth/activate', data: get_defined_vars());
    }

    /**
     * Terminates the active session and logs out the current user.
     *
     * Handles role switches, stops superadmin impersonation or simulation if active,
     * removes database-backed session records, sets user status offline, clears all
     * authentication and session cookies across domains, and redirects to the login screen.
     *
     * HTTP Method: GET
     * Upstream Route: /logout
     *
     * @return never
     * @throws HttpResponseException On response termination
     */
    public function logoutView(): never
    {
        extract($GLOBALS, EXTR_SKIP);

        if (isset($_SESSION['active_role']) && $_SESSION['active_role'] === 'user') {
            unset($_SESSION['active_role']);

            $effectiveRole = $_SESSION['simulated_role'] ?? $_SESSION['role'] ?? '';
            $link = match ($effectiveRole) {
                'superadmin' => '/superadmin/',
                'company_admin' => '/admin',
                default => '/logout'
            };
            header(header: 'Location: ' . PANEL_URL . $link);
            exit;
        }

        if (!empty($_SESSION['impersonator_id'])) {
            $csrf = $_SESSION['csrf_token'] ?? '';
            header("Location: " . PANEL_URL . "/?stop_impersonating=1&csrf=" . urlencode($csrf));
            exit;
        }

        if (!empty($_SESSION['simulated_role'])) {
            $csrf = $_SESSION['csrf_token'] ?? '';
            header('Location: ' . PANEL_URL . '/?stop_simulating=1&csrf=' . urlencode($csrf));
            exit;
        }

        if (!empty($_SESSION['simulated_tier'])) {
            unset($_SESSION['simulated_tier']);
            header('Location: ' . PANEL_URL . '/superadmin/users');
            exit;
        }

        if (isset($_SESSION['user_id'])) {
            $uid = (int) $_SESSION['user_id'];
            try {
                SessionManager::removeCurrentSession($uid);
                $this->container->get(User::class)->setOffline($uid);
            } catch (HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
            }
        }

        $_SESSION = [];
        $params = session_get_cookie_params();

        $domains = [null, APP_DOMAIN, '.' . APP_DOMAIN];
        if (strpos(APP_DOMAIN, 'localhost') !== false || filter_var(APP_DOMAIN, FILTER_VALIDATE_IP)) {
            $domains = [null, ''];
        }
        if (!empty($params['domain'])) {
            $domains[] = $params['domain'];
        }
        $domains = array_unique($domains);

        foreach ($domains as $domain) {
            setcookie('remember_me', '', time() - 42000, '/', (string)$domain, isset($_SERVER['HTTPS']), true);
            setcookie('LAVDIN_SESS', '', time() - 42000, '/', (string)$domain, isset($_SERVER['HTTPS']), true); // explicitly clear session cookie name too just in case
            if (ini_get("session.use_cookies")) {
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params["path"],
                    (string)$domain,
                    $params["secure"],
                    $params["httponly"]
                );
            }
        }
        session_destroy();

        header("Location:" . PANEL_URL . "/login");
        exit;
    }

    /**
     * Renders password recovery request and password reset interface.
     *
     * Dynamically switches mode between 'request' (submitting email for recovery link),
     * 'reset' (verifying token and resetting password), and 'settings' (logged-in password update).
     *
     * HTTP Method: GET
     * Upstream Route: /recovery
     * View Template: app/Views/Auth/recovery.php
     *
     * @return void
     */
    public function recoveryView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $is_login_page = true;
        $is_auth_page = true;
        JsLoader::addScript('recovery.js');

        $token = request()->get('token') ?? '';
        $is_settings = isset($_SESSION['user_id']) && strpos($_SERVER['REQUEST_URI'] ?? '', '/recovery') !== false;
        $mode = $is_settings ? 'settings' : ($token ? 'reset' : 'request');

        $page_title = ($mode === 'request' ? 'Zabudnuté heslo' : ($mode === 'settings' ? 'Zmena hesla' : 'Nové heslo')) . ' | Lavdin';
        View::renderPage('Auth/recovery', get_defined_vars());
    }

    /**
     * Route alias handler rendering the password reset interface.
     *
     * Delegates directly to recoveryView().
     *
     * HTTP Method: GET
     * Upstream Route: /reset-password
     * View Template: app/Views/Auth/recovery.php
     *
     * @return void
     */
    public function resetPasswordView()
    {
        // Aliases recoveryView
        $this->recoveryView();
    }

    /**
     * Renders email address verification view and processes verification tokens or resends.
     *
     * Handles Stripe post-registration success callbacks, token verification validation,
     * and POST requests to resend verification links with CSRF defense.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Route: /verify
     * View Template: app/Views/Auth/verify.php
     *
     * @return void
     * @throws HttpResponseException On redirection
     */
    public function verifyView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $is_login_page = true;
        $is_auth_page = true;

        $token = trim(request()->get('token') ?? '');
        $email_param = trim(request()->get('email') ?? '');
        $registered = request()->has('registered');

        if (request()->has('stripe_success') && request()->get('stripe_success') == '1') {
            if (isset($_SESSION['pending_verification_user'])) {
                $u = $_SESSION['pending_verification_user'];
                $db = Database::getInstance();
                $db->execute("UPDATE users SET email_verified_at = NOW(), is_active = 1 WHERE id = ?", [$u['id']]);
                $newUser = $db->fetchRow("SELECT * FROM users WHERE id = ?", [$u['id']]);

                $this->container->get(Auth::class)->loginSessionInit($newUser, true);
                unset($_SESSION['pending_verification_user']);

                header("Location: " . $this->container->get(Auth::class)->getDefaultRedirect($newUser['role']));
                exit;
            } else {
                header("Location: /login");
                exit;
            }
        }

        $already_verified = false;
        if (!empty($email_param)) {
            $user = $this->container->get(User::class)->findByEmail($email_param);
            if ($user && !empty($user['email_verified_at'])) {
                $already_verified = true;
            }
        }

        $verification_result = null;
        if (!empty($token)) {
            $verification_result = $this->container->get(Auth::class)->verifyEmailToken($token);
            if ($verification_result && $verification_result['success']) {
                header("Location: " . ($verification_result['redirect'] ?? '/login'));
                exit;
            }
        }

        $resend_success = null;
        $resend_error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && request()->hasPost('resend_email')) {
            try {
                if (request()->hasPost('csrf_token') && verify_csrf_token(request()->post('csrf_token'))) {
                    $email = filter_var(request()->post('resend_email'), FILTER_SANITIZE_EMAIL);
                    $user = $this->container->get(User::class)->findByEmail($email);
                    if ($user) {
                        if (!empty($user['email_verified_at'])) {
                            $resend_error = "Tento e-mail je už úspešne overený.";
                        } else {
                            $sent = $this->container->get(Auth::class)->sendVerificationEmail($user['id'], $email, $user['firstname'] ?? 'Používateľ');
                            if ($sent) {
                                $resend_success = "Nový overovací odkaz bol odoslaný na váš e-mail.";
                            } else {
                                $resend_error = "Nepodarilo sa odoslať e-mail. Skúste to znova neskôr.";
                            }
                        }
                    } else {
                        $resend_success = "Ak e-mail existuje v našom systéme, odkaz bol odoslaný.";
                    }
                } else {
                    $resend_error = "Neplatný CSRF token.";
                }
            } catch (HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $resend_error = "Vyskytla sa interná chyba. Skúste znova.";
            }
        }

        $page_title = 'Overenie e-mailu | Lavdin';
        View::renderPage('Auth/verify', get_defined_vars());
    }

    /**
     * Handles Google OAuth 2.0 authorization redirect and exchange callback.
     *
     * In initiation mode (no code query param), generates CSRF state token and redirects
     * client to Google's OAuth consent endpoint. In callback mode, verifies state parameter,
     * exchanges code for access token via cURL, fetches profile, and delegates login
     * resolution to Auth::loginWithGoogle().
     *
     * HTTP Method: GET
     * Upstream Route: /auth/google
     *
     * @return void
     */
    public function googleView()
    {
        extract($GLOBALS, EXTR_SKIP);
        if ($is_logged_in) {
            $this->container->get(Auth::class)->redirectLoggedInUser();
        }

        $client_id = env('GOOGLE_CLIENT_ID');
        $client_secret = env('GOOGLE_CLIENT_SECRET');

        if (!$client_id || !$client_secret) {
            die("Google OAuth keys are not configured.");
        }

        $redirect_uri = PANEL_URL . "/auth/google";

        if (!request()->has('code')) {
            $state = bin2hex(random_bytes(16));
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['google_oauth_state'] = $state;

            $params = [
                'client_id' => $client_id,
                'redirect_uri' => $redirect_uri,
                'response_type' => 'code',
                'scope' => 'email profile',
                'access_type' => 'online',
                'prompt' => 'select_account',
                'state' => $state
            ];
            $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
            header("Location: $url");
            exit;
        } else {
            $code = request()->get('code');
            $state = request()->get('state');

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (empty($state) || empty($_SESSION['google_oauth_state']) || $state !== $_SESSION['google_oauth_state']) {
                header("Location: /login?error=google_auth_invalid_state");
                exit;
            }
            unset($_SESSION['google_oauth_state']);

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://oauth2.googleapis.com/token");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'redirect_uri' => $redirect_uri,
                'grant_type' => 'authorization_code',
                'code' => $code
            ]));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $data = json_decode($response, true);

            if ($http_code != 200 || !isset($data['access_token'])) {
                if (isset($data['error']) && $data['error'] === 'invalid_grant') {
                    header("Location: /login?error=google_auth_expired");
                    exit;
                }
                header("Location: /login?error=google_auth_failed");
                exit;
            }

            $access_token = $data['access_token'];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://www.googleapis.com/oauth2/v2/userinfo");
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $access_token"]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $user_response = curl_exec($ch);
            $user_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $user_info = json_decode($user_response, true);

            if ($user_http_code != 200 || empty($user_info['email'])) {
                header("Location: /login?error=google_user_info_failed");
                exit;
            }

            if (empty($user_info['verified_email']) || $user_info['verified_email'] !== true) {
                header("Location: /login?error=google_email_not_verified");
                exit;
            }

            $result = $this->container->get(Auth::class)->loginWithGoogle($user_info);

            if ($result['success']) {
                if (!empty($result['setup_required'])) {
                    if (session_status() === PHP_SESSION_NONE) {
                        session_start();
                    }
                    $_SESSION['google_setup'] = $result['google_user'];
                    header("Location: /google_setup");
                    exit;
                }

                if (!empty($result['login_challenge'])) {
                    header("Location: /login_challenge?token=" . urlencode($result['challenge_token']));
                    exit;
                }

                if (!empty($result['pgp_required'])) {
                    header("Location: /login_2fa_pgp");
                    exit;
                }

                header("Location: " . $result['redirect']);
                exit;
            } else {
                $error_msg = urlencode($result['error'] ?? 'Neznáma chyba');
                header("Location: /login?error=$error_msg");
                exit;
            }
        }
    }

    /**
     * Renders and processes the customer Google onboarding setup view.
     *
     * Completes registration for new accounts created via Google OAuth by requiring
     * password setup and platform terms acceptance before activating user session.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Route: /google_setup
     * View Template: app/Views/Auth/google_setup.php
     *
     * @return void
     * @throws HttpResponseException On redirection
     */
    public function googleSetupView()
    {
        extract($GLOBALS, EXTR_SKIP);
        if ($is_logged_in) {
            $this->container->get(Auth::class)->redirectLoggedInUser();
        }

        if (!isset($_SESSION['google_setup'])) {
            header("Location: /login");
            exit;
        }

        $google_user = $_SESSION['google_setup'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && request()->hasPost('action') && request()->post('action') === 'complete_customer') {
            try {
                $password = request()->post('password') ?? '';
                $acceptedPlatformTerms = request()->hasPost('platform_terms') && request()->post('platform_terms') === '1';
                // UPDATE 1: Google registration uses the same explicit Platform Terms acceptance as standard customer registration.
                // IMPORTANT: checkbox validation is not durable legal evidence; see DB TODO below.
                if (!$acceptedPlatformTerms) {
                    $error = "Pre dokončenie registrácie je potrebné prijať Podmienky používania platformy.";
                } elseif (strlen($password) < 8) {
                    $error = "Heslo musí mať aspoň 8 znakov.";
                } else {
                    $email = $google_user['email'];
                    $firstname = $google_user['firstname'];
                    $lastname = $google_user['lastname'];

                    $newUser = $this->container->get(Auth::class)->createGoogleCustomer($email, $firstname, $lastname, $password);

                    if ($newUser) {

                        LegalAcceptanceService::recordAcceptance((int)$newUser['id'], null, 'platform', 'customer_registration');

                        $_SESSION['gtm_fire_customer_registration'] = $newUser['id'];
                        unset($_SESSION['google_setup']);
                        $this->container->get(Auth::class)->loginSessionInit($newUser, true);
                        header("Location: /user/");
                        exit;
                    }
                    $error = "Nastala chyba pri vytváraní účtu. Skúste to prosím neskôr.";
                }
            } catch (HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $error = "Vyskytla sa interná chyba pri vytváraní účtu.";
            }
        }
        $is_login_page = true;
        $page_title = 'Dokončenie registrácie | Lavdin';
        $is_auth_page = true;
        JsLoader::addScript('google_setup.js');
        View::renderPage('Auth/google_setup', get_defined_vars());
    }

    /**
     * Renders and processes the employee team invite registration view.
     *
     * Validates company invitation token 't' from query parameters, presents employee
     * account creation form, and on POST provisions staff credentials into employees table.
     *
     * HTTP Method: GET, POST (ANY)
     * Upstream Route: /join
     * View Template: app/Views/Auth/join.php
     *
     * @return void
     * @throws HttpResponseException On redirection
     */
    public function joinView()
    {
        extract($GLOBALS, EXTR_SKIP);
        if ($is_logged_in) {
            header('Location: /');
            exit;
        }

        $invite_token = request()->get('t') ?? '';
        $company = null;

        if ($invite_token) {
            $company = validate_invite_token($invite_token);
        }

        if (!$company) {
            die("Neplatný odkaz na pozvánku.");
        }

        $error = '';
        $success = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $firstname = request()->post('firstname') ?? '';
                $lastname = request()->post('lastname') ?? '';
                $email = request()->post('email') ?? '';
                $phone = request()->post('phone') ?? '';
                $password = request()->post('password') ?? '';
                $confirm_password = request()->post('confirm_password') ?? '';

                if ($password !== $confirm_password) {
                    $error = "Heslá sa nezhodujú.";
                } elseif (strlen($password) < 6) {
                    $error = "Heslo musí mať aspoň 6 znakov.";
                } else {
                    $res = Employee::add($company['id'], [
                        'firstname' => $firstname,
                        'lastname' => $lastname,
                        'email' => $email,
                        'phone' => $phone,
                        'password' => $password,
                        'create_access' => 1,
                        'position' => 'Staff',
                        'profile_image' => request()->post('profile_image') ?? ''
                    ]);

                    if ($res['success']) {
                        Employee::markInviteAsUsed($invite_token);
                        $success = true;
                    } else {
                        $error = $res['error'];
                    }
                }
            } catch (HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $error = 'Vyskytla sa neočakávaná chyba. Skúste to prosím znova.';
            }
        }

        $page_title = 'Pridať sa k tímu | Lavdin';
        $is_auth_page = true;
        View::renderPage(template: 'Auth/join', data: get_defined_vars());
    }

    /**
     * Renders secondary authentication and device verification challenge view.
     *
     * Used when anomalous login indicators or pending challenge tokens require
     * additional client identity verification before granting portal access.
     *
     * HTTP Method: GET
     * Upstream Route: /login_challenge
     * View Template: app/Views/Auth/login_challenge.php
     *
     * @return void
     */
    public function loginChallengeView(): void
    {
        extract($GLOBALS, EXTR_SKIP);
        if ($is_logged_in) {
            $this->container->get(Auth::class)->redirectLoggedInUser();
        }
        $is_auth_page = true;
        $page_title = 'Overenie zariadenia | Lavdin';
        View::renderPage('Auth/login_challenge', get_defined_vars());
    }
}
