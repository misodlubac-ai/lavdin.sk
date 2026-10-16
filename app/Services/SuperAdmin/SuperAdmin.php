<?php

declare(strict_types=1);

/**
 * Lavdin Platform - SuperAdmin Unified Facade
 *
 * @package   App\Services\SuperAdmin
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\SuperAdmin\* (All superadmin controllers use SuperAdmin facade for unified access)
 * - Downstream Subsystem Services:
 *   - SuperAdminUsers: User lookup, creation, role modification, suspension, email verification
 *   - SuperAdminStats: Platform metrics, registration trends, recent activity logs, system health
 *   - SuperAdminCompanies: Company search, activation, cascading deletion, profile updates
 *   - SuperAdminMail: SMTP dispatch, mailbox history, tracking pixel injection
 * - Database Tables:
 *   - None directly accessed (delegates to underlying specialized domain services)
 */

namespace App\Services\SuperAdmin;

use BadMethodCallException;

use function call_user_func_array;
use function defined;
use function method_exists;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * SuperAdmin Facade
 *
 * Provides a single static entrypoint routing calls dynamically to underlying specialized
 * SuperAdmin subsystem services (Users, Stats, Companies, Mail).
 *
 * @method static array getAllRoles()
 * @method static array getPlatformStats()
 * @method static array getSystemHealth()
 * @method static array getRecentActivityLogs(int $limit = 5)
 * @method static array searchUsers(string $search = '', string $roleFilter = '', string $sort = 'newest', int $page = 1, int $limit = 50, string $statusFilter = 'all', string $verifiedFilter = 'all')
 * @method static array deleteUser(int $targetUserId, int $currentUserId)
 * @method static bool suspendUser(int $userId)
 * @method static bool unsuspendUser(int $userId)
 * @method static ?array getUserForImpersonation(int $userId)
 * @method static bool verifyUserEmail(int $userId)
 * @method static bool unverifyUserEmail(int $userId)
 * @method static array searchCompanies(string $search = '')

 * @method static bool toggleCompanyStatus(int $companyId, string $currentStatus, ?string $reason = null)
 * @method static array deleteCompany(int $companyId, ?int $currentUserId = null, ?int $sessionCompanyId = null)
 * @method static array getRegistrationTrends(int $days = 8)
 * @method static array createUser(array $data)
 * @method static array createCompany(array $data)

 * @method static array sendEmail(int $senderId, string $senderUsername, string $recipientEmail, string $recipientName, string $subject, string $bodyContent, bool $isRawHtml = false)
 * @method static array getSentEmails(int $limit = 50, int $offset = 0)
 * @method static ?array getEmailById(int $id)
 * @method static bool deleteEmail(int $id)
 * @method static ?array getUserDetail(int $userId)
 * @method static array updateUserRole(int $userId, string $newRole)
 * @method static array updateUserFields(int $userId, array $fields)
 * @method static array getUserStats()
 */
class SuperAdmin
{
    /**
     * Registered underlying domain services checked sequentially for method resolution.
     *
     * @var array<int, class-string>
     */
    private static array $services = [
        SuperAdminUsers::class,
        SuperAdminStats::class,
        SuperAdminCompanies::class,
        SuperAdminMail::class
    ];

    /**
     * Magic static call handler delegating to the first matching service implementation.
     *
     * @param string $name      Method name invoked
     * @param array  $arguments Arguments passed to the method
     * @return mixed Return value from the delegated service method
     * @throws BadMethodCallException If method is not implemented by any registered service
     */
    public static function __callStatic(string $name, array $arguments)
    {
        // Iterate through registered services and dispatch to first match
        foreach (self::$services as $service) {
            if (method_exists($service, $name)) {
                return call_user_func_array([$service, $name], $arguments);
            }
        }

        // Throw exception if method cannot be resolved
        throw new BadMethodCallException("Method {$name} does not exist in any SuperAdmin service.");
    }
}
