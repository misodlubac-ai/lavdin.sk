<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Classes\Database;
use BadMethodCallException;

use function call_user_func_array;
use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Auth Unified Facade Subsystem
 *
 * Provides a consolidated single-entry-point API for all authentication, registration,
 * credential recovery, account activation, email verification, session validation,
 * and superadmin tenant impersonation workflows across the platform.
 *
 * Dynamically instantiates and proxies calls to domain services:
 * - UserRegistrationService: Customer, merchant, and Google OAuth account provisioning.
 * - LoginService: Credential checks, session bootstrapping, role-based redirects.
 * - PasswordResetService: Recovery token generation and validation.
 * - EmailVerificationService: Token-based email and account activation.
 * - ImpersonationService: Session masquerading for superadministrators.
 *
 * Architectural Role: Core Authentication Facade & Service Proxy
 * Upstream Callers:
 *   - Controllers (`ApiAuthController`, `AuthController`, `Admin*`, `Superadmin*`)
 *   - Middleware (`AuthMiddleware`, `RoleMiddleware`)
 *   - Application Bootstrap (`AppDispatcher`, `App::boot`)
 * Downstream Dependencies:
 *   - `App\Core\Classes\Database`: Database connection passed into sub-services.
 *   - `App\Services\Auth\*`: Encapsulated auth domain services.
 * Database Tables:
 *   - `users`, `companies`, `email_verifications`, `password_resets`, `action_logs`
 *
 * @method array registerCustomer(array $data)
 * @method array registerCompany(array $data)
 * @method ?array createGoogleCustomer(string $email, string $firstname, string $lastname, string $password)
 * @method array authenticate(string $login, string $password, bool $remember = false)
 * @method void loginSessionInit(array $user, bool $remember = false)
 * @method string getDefaultRedirect(string $role)
 * @method array loginWithGoogle(array $googleUser)
 * @method void redirectLoggedInUser()
 * @method array processForgotPassword(string $email)
 * @method array resetPassword(string $token, string $rawPassword)
 * @method bool sendVerificationEmail(int $userId, string $email, string $firstname)
 * @method array verifyEmailToken(string $token)
 * @method bool sendActivationEmail(int $userId, string $email, string $firstname, ?array $companyData = null)
 * @method ?array getActivationUser(string $token)
 * @method array activateAccount(string $token, string $password)
 * @method bool rejectActivation(array $user, string $token)
 * @method ?array getCurrentUser()
 * @method void validateActiveSession(bool $isAjax)
 * @method void updateUserActivityTimestamp()
 * @method void checkSuperAdminAccess(\App\Core\Classes\RequestContext $requestContext)
 * @method bool isAdminOnOwnPage(int $company_id)
 */
class Auth
{
    /**
     * Cache of instantiated lazy-loaded auth sub-services.
     *
     * @var array<string, object>
     */
    private array $services = [];

    /**
     * Construct the Auth facade.
     *
     * @param Database $db Shared database connection instance injected from container
     */
    public function __construct(private Database $db)
    {
    }

    /**
     * Lazily resolve and instantiate an authentication service instance.
     *
     * Injects the shared database instance into the newly constructed domain service
     * and caches it internally for subsequent calls within the request lifecycle.
     *
     * @param string $class Unqualified class name under App\Services\Auth\
     * @return object Instantiated authentication domain service
     */
    private function getService(string $class): object
    {
        if (!isset($this->services[$class])) {
            $namespacedClass = "\\App\\Services\\Auth\\$class";
            $this->services[$class] = new $namespacedClass($this->db);
        }
        return $this->services[$class];
    }

    /**
     * Handle incoming tenant impersonation requests.
     *
     * Explicitly declared to preserve pass-by-reference semantics for the session array,
     * which cannot be safely transparently delegated through __call.
     *
     * @param array $get Query string parameters ($_GET)
     * @param array $post Form POST payload ($_POST)
     * @param array &$session Reference to global session storage ($_SESSION)
     * @return void
     */
    // Keep methods with pass-by-reference parameters explicit
    public function handleImpersonationRequests(array $get, array $post, array &$session): void
    {
        $this->getService('ImpersonationService')->handleImpersonationRequests($get, $post, $session);
    }

    /**
     * Dynamically dispatch method calls to registered authentication domain services.
     *
     * Iterates through service candidates in priority order and forwards the call
     * to the first service that implements the requested method.
     *
     * @param string $name Method name being invoked
     * @param array $arguments Indexed array of invocation parameters
     * @return mixed Return value produced by the underlying service method
     * @throws BadMethodCallException If none of the registered services implement the requested method
     */
    public function __call(string $name, array $arguments)
    {
        $serviceClasses = [
            'UserRegistrationService',
            'LoginService',
            'PasswordResetService',
            'EmailVerificationService',
            'ImpersonationService'
        ];

        // Search through registered auth service classes for the matching method
        foreach ($serviceClasses as $class) {
            $service = $this->getService($class);
            if (method_exists($service, $name)) {
                return call_user_func_array([$service, $name], $arguments);
            }
        }

        throw new BadMethodCallException("Method {$name} does not exist in any Auth service.");
    }
}
