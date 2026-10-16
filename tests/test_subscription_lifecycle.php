<?php

declare(strict_types=1);

namespace App\Core\Classes {
    class MockPDO
    {
        public bool $inTx = false;
        public function inTransaction(): bool
        {
            return $this->inTx;
        }
    }

    class Database
    {
        private static ?Database $instance = null;
        public array $queryLog = [];
        public array $mockData = [];
        private MockPDO $pdo;

        public function __construct()
        {
            $this->pdo = new MockPDO();
        }

        public static function getInstance(): Database
        {
            if (self::$instance === null) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        public function getPDO(): MockPDO
        {
            return $this->pdo;
        }

        public function beginTransaction(): bool
        {
            $this->pdo->inTx = true;
            return true;
        }

        public function commit(): bool
        {
            $this->pdo->inTx = false;
            return true;
        }

        public function rollBack(): bool
        {
            $this->pdo->inTx = false;
            return true;
        }

        public function fetchValue(string $sql, array $params = []): mixed
        {
            $this->queryLog[] = ['type' => 'fetchValue', 'sql' => $sql, 'params' => $params];
            if (isset($this->mockData['fetchValue_callback'])) {
                return ($this->mockData['fetchValue_callback'])($sql, $params);
            }
            if (str_contains($sql, 'SELECT owner_id FROM companies')) {
                return $this->mockData['owner_id'] ?? 42;
            }
            if (str_contains($sql, 'SELECT role FROM users')) {
                return $this->mockData['user_role'] ?? 'company_admin';
            }
            if (str_contains($sql, 'SELECT is_active FROM users')) {
                return $this->mockData['user_is_active'] ?? 1;
            }
            if (str_contains($sql, 'SELECT stripe_subscription_id FROM companies')) {
                return $this->mockData['stripe_subscription_id'] ?? null;
            }
            if (str_contains($sql, 'SELECT subscription_status FROM companies')) {
                return $this->mockData['subscription_status'] ?? 'active';
            }
            if (str_contains($sql, 'SELECT COUNT(*) FROM companies WHERE subdomain')) {
                return 0;
            }
            return null;
        }

        public function fetchRow(string $sql, array $params = []): ?array
        {
            $this->queryLog[] = ['type' => 'fetchRow', 'sql' => $sql, 'params' => $params];
            if (isset($this->mockData['fetchRow_callback'])) {
                return ($this->mockData['fetchRow_callback'])($sql, $params);
            }
            $defaults = [
                'id' => 10,
                'name' => 'Default Co',
                'subdomain' => 'default-co',
                'email' => 'default@example.com',
                'phone' => '123456',
                'street' => 'Street 1',
                'city' => 'Bratislava',
                'category' => 'services',
                'category_id' => 1,
                'subcategory' => 'hair',
                'subcategory_id' => 1,
                'is_verified' => 1,
                'lat' => 48.14,
                'lng' => 17.10,
                'billing_plan' => 'free',
                'subscription_status' => 'active',
                'stripe_subscription_id' => null,
                'trial_ends_at' => null,
                'manual_tier_ends_at' => null,
                'owner_role' => 'company_admin'
            ];
            return isset($this->mockData['row']) ? array_merge($defaults, $this->mockData['row']) : $defaults;
        }

        public function fetchAll(string $sql, array $params = []): array
        {
            $this->queryLog[] = ['type' => 'fetchAll', 'sql' => $sql, 'params' => $params];
            if (isset($this->mockData['fetchAll_callback'])) {
                return ($this->mockData['fetchAll_callback'])($sql, $params);
            }
            return $this->mockData['all'] ?? [];
        }

        public function execute(string $sql, array $params = []): bool
        {
            $this->queryLog[] = ['type' => 'execute', 'sql' => $sql, 'params' => $params];
            if (isset($this->mockData['execute_callback'])) {
                return ($this->mockData['execute_callback'])($sql, $params);
            }
            return true;
        }

        public function lastInsertId(): string
        {
            return "101";
        }
    }
}

namespace {
    use App\Core\Classes\Database;
    use App\Services\BillingGatekeeper;
    use App\Services\SuperAdmin\SuperAdminCompanies;
    use App\Services\SuperAdmin\SuperAdminUsers;

    if (!defined('IN_LAVDIN')) {
        define('IN_LAVDIN', true);
    }
    if (!defined('APP_DOMAIN')) {
        define('APP_DOMAIN', 'lavdin.sk');
    }

    echo "=== Comprehensive Test Suite: Subscription Lifecycle & 30-Day Manual Tier Grants ===\n\n";

    $passed = 0;
    $failed = 0;

    function assert_condition(bool $cond, string $msg): void
    {
        global $passed, $failed;
        if ($cond) {
            echo "  [PASS] $msg\n";
            $passed++;
        } else {
            echo "  [FAIL] $msg\n";
            $failed++;
        }
    }

    function assert_same(mixed $expected, mixed $actual, string $msg): void
    {
        global $passed, $failed;
        if ($expected === $actual) {
            echo "  [PASS] $msg\n";
            $passed++;
        } else {
            echo "  [FAIL] $msg (Expected: " . var_export($expected, true) . ", got: " . var_export($actual, true) . ")\n";
            $failed++;
        }
    }

    $db = Database::getInstance();

    // ─────────────────────────────────────────────────────────────────────────
    // 1. Database Schema & Migration 0021 Verification
    // ─────────────────────────────────────────────────────────────────────────
    echo "1. Testing Migration 0021 Definition and Execution...\n";
    $migrationFile = dirname(__DIR__) . '/app/Core/Migrations/0021_add_manual_tier_ends_at_to_companies.php';
    assert_condition(file_exists($migrationFile), "Migration file 0021 exists");

    $migrationFn = require $migrationFile;
    assert_condition(is_callable($migrationFn), "Migration 0021 returns a callable");

    $db->queryLog = [];
    $migrationFn($db, function () {});
    
    $alterExecuted = false;
    $cleanupExecuted = false;
    $preservedSuspension = false;
    $exemptedSuperadmin = false;

    foreach ($db->queryLog as $q) {
        $sql = $q['sql'];
        if (str_contains($sql, 'ALTER TABLE `companies` ADD COLUMN `manual_tier_ends_at`')) {
            $alterExecuted = true;
        }
        if (str_contains($sql, "UPDATE companies") && str_contains($sql, "billing_plan = 'free'")) {
            $cleanupExecuted = true;
            if (str_contains($sql, "subscription_status = CASE WHEN subscription_status = 'suspended' THEN 'suspended' ELSE 'active' END")) {
                $preservedSuspension = true;
            }
            if (str_contains($sql, "role = 'superadmin'")) {
                $exemptedSuperadmin = true;
            }
        }
    }

    assert_condition($alterExecuted, "Migration 0021 executes ALTER TABLE adding manual_tier_ends_at");
    assert_condition($cleanupExecuted, "Migration 0021 executes legacy ghost accounts cleanup");
    assert_condition($preservedSuspension, "Migration 0021 preserves suspended status during cleanup (does not unsuspend)");
    assert_condition($exemptedSuperadmin, "Migration 0021 strictly exempts superadmin-owned companies");

    require_once dirname(__DIR__) . '/app/Services/SearchIndexService.php';
    require_once dirname(__DIR__) . '/app/Services/SuperAdmin/SuperAdminCompanies.php';
    require_once dirname(__DIR__) . '/app/Services/SuperAdmin/SuperAdminUsers.php';
    require_once dirname(__DIR__) . '/app/Services/BillingGatekeeper.php';

    // ─────────────────────────────────────────────────────────────────────────
    // 2. SuperAdminCompanies::updateCompany Functional Tests
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n2. Testing SuperAdminCompanies::updateCompany Functional Execution...\n";

    // 2A: Set paid plan ('pro') to active company WITHOUT Stripe
    $db->queryLog = [];
    $db->mockData['row'] = ['subscription_status' => 'active', 'stripe_subscription_id' => null];
    $res = SuperAdminCompanies::updateCompany(10, [
        'name' => 'Test Company',
        'subdomain' => 'test-co',
        'email' => 'test@example.com',
        'phone' => '123456789',
        'street' => 'Hlavna 1',
        'city' => 'Bratislava',
        'category' => 'services',
        'subcategory' => 'hair',
        'billing_plan' => 'pro'
    ]);
    assert_condition($res['success'] === true, "updateCompany succeeds for paid plan");
    $updateQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET')) {
            $updateQuery = $q['sql'];
            break;
        }
    }
    assert_condition($updateQuery !== null, "updateCompany executed UPDATE query");
    assert_condition(str_contains($updateQuery, "manual_tier_ends_at = DATE_ADD(NOW(), INTERVAL 30 DAY)"), "updateCompany sets manual_tier_ends_at = DATE_ADD(NOW(), INTERVAL 30 DAY)");
    assert_condition(str_contains($updateQuery, "trial_ends_at = NULL"), "updateCompany clears trial_ends_at = NULL on paid plan grant");
    assert_condition(str_contains($updateQuery, "subscription_status = 'active'"), "updateCompany sets subscription_status = 'active'");

    // 2B: Set paid plan ('pro') to SUSPENDED company WITHOUT Stripe -> must NOT unsuspend!
    $db->queryLog = [];
    $db->mockData['row'] = ['subscription_status' => 'suspended', 'stripe_subscription_id' => null];
    $res = SuperAdminCompanies::updateCompany(10, [
        'name' => 'Suspended Co',
        'subdomain' => 'suspended-co',
        'billing_plan' => 'pro'
    ]);
    $updateSuspendedQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET')) {
            $updateSuspendedQuery = $q['sql'];
            break;
        }
    }
    assert_condition(!str_contains($updateSuspendedQuery, "subscription_status = 'active'"), "updateCompany on suspended company DOES NOT overwrite status to active (preserves suspension)");
    assert_condition(str_contains($updateSuspendedQuery, "manual_tier_ends_at = DATE_ADD(NOW(), INTERVAL 30 DAY)"), "updateCompany on suspended company sets manual_tier_ends_at");

    // 2C: Set paid plan ('pro') to company WITH active Stripe subscription
    $db->queryLog = [];
    $db->mockData['row'] = ['subscription_status' => 'active', 'stripe_subscription_id' => 'sub_real_12345'];
    $res = SuperAdminCompanies::updateCompany(10, [
        'name' => 'Stripe Co',
        'subdomain' => 'stripe-co',
        'billing_plan' => 'pro'
    ]);
    $updateStripeQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET')) {
            $updateStripeQuery = $q['sql'];
            break;
        }
    }
    assert_condition(!str_contains($updateStripeQuery, "DATE_ADD(NOW(), INTERVAL 30 DAY)"), "updateCompany with active Stripe does NOT assign temporary manual grant");
    assert_condition(str_contains($updateStripeQuery, "manual_tier_ends_at = NULL, trial_ends_at = NULL"), "updateCompany with active Stripe clears manual and trial dates to NULL");

    // 2D: Set plan to 'free'
    $db->queryLog = [];
    $db->mockData['subscription_status'] = 'active';
    $res = SuperAdminCompanies::updateCompany(10, [
        'name' => 'Free Co',
        'subdomain' => 'free-co',
        'billing_plan' => 'free'
    ]);
    $updateFreeQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET')) {
            $updateFreeQuery = $q['sql'];
            break;
        }
    }
    assert_condition(str_contains($updateFreeQuery, "manual_tier_ends_at = NULL, trial_ends_at = NULL"), "updateCompany to free clears both manual_tier_ends_at and trial_ends_at");

    // ─────────────────────────────────────────────────────────────────────────
    // 3. SuperAdminCompanies::createCompany Functional Tests
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n3. Testing SuperAdminCompanies::createCompany Functional Execution...\n";
    $db->queryLog = [];
    $res = SuperAdminCompanies::createCompany([
        'name' => 'New Paid Co',
        'subdomain' => 'new-paid-co',
        'email' => 'new@paid.com',
        'phone' => '123456789',
        'street' => 'Street 1',
        'city' => 'Bratislava',
        'category' => 'services',
        'billing_plan' => 'pro',
        'owner_username' => 'owner1',
        'owner_email' => 'owner1@example.com',
        'owner_firstname' => 'John',
        'owner_lastname' => 'Doe',
        'owner_password' => 'password123'
    ]);
    assert_condition($res['success'] === true, "createCompany succeeds for paid plan");
    $insertCompanyQuery = null;
    $insertParams = [];
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'INSERT INTO companies')) {
            $insertCompanyQuery = $q['sql'];
            $insertParams = $q['params'];
            break;
        }
    }
    assert_condition($insertCompanyQuery !== null, "createCompany executed INSERT into companies");
    $grantParam = end($insertParams);
    assert_condition(!empty($grantParam), "createCompany sets manual_tier_ends_at param");
    $diffSec = strtotime($grantParam) - time();
    assert_condition($diffSec >= 29 * 86400 && $diffSec <= 31 * 86400, "createCompany sets manual_tier_ends_at to ~30 days in the future");

    // ─────────────────────────────────────────────────────────────────────────
    // 4. SuperAdminCompanies::activateTrial Functional Tests
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n4. Testing SuperAdminCompanies::activateTrial Functional Execution...\n";
    $db->queryLog = [];
    $res = SuperAdminCompanies::activateTrial(77);
    assert_condition($res === true, "activateTrial returns true");
    $activateQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET')) {
            $activateQuery = $q['sql'];
            break;
        }
    }
    assert_condition($activateQuery !== null, "activateTrial executed UPDATE query");
    assert_condition(str_contains($activateQuery, "subscription_status = 'active'"), "activateTrial sets subscription_status = 'active'");
    assert_condition(str_contains($activateQuery, "trial_ends_at = NULL"), "activateTrial clears trial_ends_at = NULL");
    assert_condition(str_contains($activateQuery, "manual_tier_ends_at = DATE_ADD(NOW(), INTERVAL 30 DAY)"), "activateTrial grants 30 days via manual_tier_ends_at");
    assert_condition(str_contains($activateQuery, "billing_plan = CASE WHEN billing_plan = 'free' THEN 'pro' ELSE billing_plan END"), "activateTrial ensures billing_plan is pro if previously free");
    assert_condition(str_contains($activateQuery, "WHERE id = ? AND subscription_status = 'trial'"), "activateTrial targets only trial status");

    // ─────────────────────────────────────────────────────────────────────────
    // 5. SuperAdminCompanies::toggleCompanyStatus Unsuspend Tests
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n5. Testing SuperAdminCompanies::toggleCompanyStatus Functional Execution...\n";

    // 5A: Unsuspend expired unbacked company -> downgrades to free
    $db->queryLog = [];
    $db->mockData['owner_id'] = 55;
    $db->mockData['row'] = [
        'owner_role' => 'company_admin',
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'trial_ends_at' => date('Y-m-d H:i:s', time() - 86400),
        'manual_tier_ends_at' => date('Y-m-d H:i:s', time() - 86400)
    ];
    SuperAdminCompanies::toggleCompanyStatus(55, 'suspended');
    $unsuspendDowngradeQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET')) {
            $unsuspendDowngradeQuery = $q['sql'];
            break;
        }
    }
    assert_condition(str_contains($unsuspendDowngradeQuery, "billing_plan = 'free'"), "toggleCompanyStatus downgrades expired unbacked company to free on unsuspend");
    assert_condition(str_contains($unsuspendDowngradeQuery, "trial_ends_at = NULL, manual_tier_ends_at = NULL"), "toggleCompanyStatus clears dates on unsuspend downgrade");

    // 5B: Unsuspend company with ACTIVE registration trial -> restores 'trial' status
    $db->queryLog = [];
    $db->mockData['owner_id'] = 56;
    $db->mockData['row'] = [
        'owner_role' => 'company_admin',
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'trial_ends_at' => date('Y-m-d H:i:s', time() + 10 * 86400),
        'manual_tier_ends_at' => null
    ];
    SuperAdminCompanies::toggleCompanyStatus(56, 'suspended');
    $unsuspendTrialParams = [];
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET subscription_status = ?')) {
            $unsuspendTrialParams = $q['params'];
            break;
        }
    }
    assert_same('trial', $unsuspendTrialParams[0] ?? null, "toggleCompanyStatus restores 'trial' status for company with active registration trial");

    // 5C: Unsuspend company with ACTIVE manual grant -> restores 'active' status
    $db->queryLog = [];
    $db->mockData['owner_id'] = 57;
    $db->mockData['row'] = [
        'owner_role' => 'company_admin',
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'trial_ends_at' => null,
        'manual_tier_ends_at' => date('Y-m-d H:i:s', time() + 15 * 86400)
    ];
    SuperAdminCompanies::toggleCompanyStatus(57, 'suspended');
    $unsuspendManualParams = [];
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET subscription_status = ?')) {
            $unsuspendManualParams = $q['params'];
            break;
        }
    }
    assert_same('active', $unsuspendManualParams[0] ?? null, "toggleCompanyStatus restores 'active' status for company with active manual grant");

    // 5D: Superadmin owner exemption on unsuspend
    $db->queryLog = [];
    $db->mockData['owner_id'] = 1;
    $db->mockData['row'] = [
        'owner_role' => 'superadmin',
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'trial_ends_at' => null,
        'manual_tier_ends_at' => null
    ];
    SuperAdminCompanies::toggleCompanyStatus(1, 'suspended');
    $superadminUnsuspendQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies SET')) {
            $superadminUnsuspendQuery = $q['sql'];
            break;
        }
    }
    assert_condition(!str_contains($superadminUnsuspendQuery, "billing_plan = 'free'"), "toggleCompanyStatus exempts superadmin owned company from unsuspend downgrade");

    // ─────────────────────────────────────────────────────────────────────────
    // 6. SuperAdminUsers::unsuspendUser Functional Tests
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n6. Testing SuperAdminUsers::unsuspendUser Functional Execution...\n";

    // 6A: Expired owned company gets downgraded
    $db->queryLog = [];
    $db->mockData['user_role'] = 'company_admin';
    $db->mockData['all'] = [[
        'id' => 88,
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'trial_ends_at' => date('Y-m-d H:i:s', time() - 3600),
        'manual_tier_ends_at' => null
    ]];
    SuperAdminUsers::unsuspendUser(42);
    $userUnsuspendDowngrade = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], "UPDATE companies SET subscription_status = 'active', billing_plan = 'free'")) {
            $userUnsuspendDowngrade = $q['sql'];
            break;
        }
    }
    assert_condition($userUnsuspendDowngrade !== null, "unsuspendUser downgrades expired unbacked company");
    assert_condition(str_contains($userUnsuspendDowngrade, "trial_ends_at = NULL, manual_tier_ends_at = NULL"), "unsuspendUser clears dates on company downgrade");

    // 6B: Active trial owned company gets restored to 'trial'
    $db->queryLog = [];
    $db->mockData['user_role'] = 'company_admin';
    $db->mockData['all'] = [[
        'id' => 89,
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'trial_ends_at' => date('Y-m-d H:i:s', time() + 5 * 86400),
        'manual_tier_ends_at' => null
    ]];
    SuperAdminUsers::unsuspendUser(43);
    $userUnsuspendTrialParams = [];
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], "UPDATE companies SET subscription_status = ?")) {
            $userUnsuspendTrialParams = $q['params'];
            break;
        }
    }
    assert_same('trial', $userUnsuspendTrialParams[0] ?? null, "unsuspendUser restores 'trial' status for owned company with active trial");

    // ─────────────────────────────────────────────────────────────────────────
    // 7. cron_subscriptions.php Functional Execution
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n7. Testing cron_subscriptions.php Downgrade Execution...\n";
    $db->queryLog = [];
    $db->mockData['all'] = [
        ['id' => 101, 'name' => 'Expired Trial Co', 'billing_plan' => 'pro', 'subscription_status' => 'trial'],
        ['id' => 102, 'name' => 'Expired Grant Co', 'billing_plan' => 'starter', 'subscription_status' => 'active'],
        ['id' => 103, 'name' => 'Suspended Ghost Co', 'billing_plan' => 'ultimate', 'subscription_status' => 'suspended']
    ];

    require dirname(__DIR__) . '/app/Cron/cron_subscriptions.php';

    $cronSelect = null;
    $cronUpdate = null;
    $cronUpdateParams = [];
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'fetchAll' && str_contains($q['sql'], 'FROM companies')) {
            $cronSelect = $q['sql'];
        }
        if ($q['type'] === 'execute' && str_contains($q['sql'], 'UPDATE companies')) {
            $cronUpdate = $q['sql'];
            $cronUpdateParams = $q['params'];
        }
    }

    assert_condition($cronSelect !== null, "cron_subscriptions executed selection query");
    assert_condition(str_contains($cronSelect, "role = 'superadmin'"), "cron query strictly exempts superadmin owned companies");
    assert_condition(str_contains($cronSelect, "manual_tier_ends_at IS NOT NULL AND manual_tier_ends_at < NOW()"), "cron query catches expired manual grants");
    assert_condition(str_contains($cronSelect, "subscription_status = 'trial' AND trial_ends_at IS NOT NULL AND trial_ends_at < NOW()"), "cron query catches expired trials");
    assert_condition(str_contains($cronSelect, "billing_plan != 'free'"), "cron query catches unbacked paid tiers");

    assert_condition($cronUpdate !== null, "cron_subscriptions executed downgrade UPDATE query");
    assert_condition(str_contains($cronUpdate, "billing_plan = 'free'"), "cron sets billing_plan = 'free'");
    assert_condition(str_contains($cronUpdate, "trial_ends_at = NULL"), "cron sets trial_ends_at = NULL");
    assert_condition(str_contains($cronUpdate, "manual_tier_ends_at = NULL"), "cron sets manual_tier_ends_at = NULL");
    assert_condition(str_contains($cronUpdate, "subscription_status = CASE WHEN subscription_status = 'suspended' THEN 'suspended' ELSE 'active' END"), "cron preserves 'suspended' subscription status (does not unsuspend)");
    assert_same([101, 102, 103], $cronUpdateParams, "cron passed all expired company IDs to UPDATE");

    // ─────────────────────────────────────────────────────────────────────────
    // 8. BillingGatekeeper::checkAccess & getTrialInfo Functional Execution
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n8. Testing BillingGatekeeper Functional Execution...\n";

    // 8A: checkAccess on expired manual grant company -> downgrades to free
    $db->queryLog = [];
    $_SESSION['company_id'] = 200;
    $GLOBALS['role'] = 'company_admin';
    $GLOBALS['is_superadmin'] = false;
    $_SERVER['REQUEST_URI'] = '/admin/dashboard';

    // Clear gatekeeper static cache via reflection
    $refCache = new \ReflectionProperty(BillingGatekeeper::class, 'cache');
    $refCache->setValue(null, []);

    $db->mockData['row'] = [
        'subscription_status' => 'active',
        'trial_ends_at' => null,
        'manual_tier_ends_at' => date('Y-m-d H:i:s', time() - 3600), // Expired 1 hour ago
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'owner_id' => 99,
        'owner_role' => 'company_admin'
    ];

    BillingGatekeeper::checkAccess();

    $gatekeeperDowngradeQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], "billing_plan = 'free'")) {
            $gatekeeperDowngradeQuery = $q['sql'];
            break;
        }
    }
    assert_condition($gatekeeperDowngradeQuery !== null, "BillingGatekeeper automatically downgrades expired unbacked paid company");
    assert_condition(str_contains($gatekeeperDowngradeQuery, "trial_ends_at = NULL, manual_tier_ends_at = NULL"), "BillingGatekeeper clears dates on downgrade");
    
    // Check in-memory cache was updated
    $cached = $refCache->getValue(null);
    assert_same('free', $cached[200]['billing_plan'] ?? null, "BillingGatekeeper updated in-memory cache to free plan");

    // 8B: checkAccess on SUSPENDED company -> does NOT activate or alter!
    $db->queryLog = [];
    $refCache->setValue(null, []);
    $_SESSION['company_id'] = 201;
    $db->mockData['row'] = [
        'subscription_status' => 'suspended',
        'trial_ends_at' => null,
        'manual_tier_ends_at' => date('Y-m-d H:i:s', time() - 3600),
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'owner_id' => 100,
        'owner_role' => 'company_admin'
    ];

    BillingGatekeeper::checkAccess();
    $suspendedGatekeeperQuery = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], "UPDATE companies SET subscription_status = 'active'")) {
            $suspendedGatekeeperQuery = $q['sql'];
            break;
        }
    }
    assert_condition($suspendedGatekeeperQuery === null, "BillingGatekeeper DOES NOT un-suspend a suspended company");

    // 8C: checkAccess on company with ACTIVE manual grant -> NO downgrade
    $db->queryLog = [];
    $refCache->setValue(null, []);
    $_SESSION['company_id'] = 202;
    $db->mockData['row'] = [
        'subscription_status' => 'active',
        'trial_ends_at' => null,
        'manual_tier_ends_at' => date('Y-m-d H:i:s', time() + 20 * 86400), // Valid for 20 days
        'billing_plan' => 'pro',
        'stripe_subscription_id' => null,
        'owner_id' => 101,
        'owner_role' => 'company_admin'
    ];

    BillingGatekeeper::checkAccess();
    $activeGrantDowngrade = null;
    foreach ($db->queryLog as $q) {
        if ($q['type'] === 'execute' && str_contains($q['sql'], "billing_plan = 'free'")) {
            $activeGrantDowngrade = $q['sql'];
            break;
        }
    }
    assert_condition($activeGrantDowngrade === null, "BillingGatekeeper preserves active manual grant without downgrade");

    // 8D: Testing BillingGatekeeper::getTrialInfo
    echo "\n8D. Testing getTrialInfo Calculation...\n";
    $refCache->setValue(null, []);
    $_SESSION['company_id'] = 203;
    $db->mockData['row'] = [
        'subscription_status' => 'active',
        'trial_ends_at' => null,
        'manual_tier_ends_at' => date('Y-m-d H:i:s', time() + 25 * 86400),
        'billing_plan' => 'ultimate',
        'stripe_subscription_id' => null,
        'owner_id' => 102,
        'owner_role' => 'company_admin'
    ];
    $trialInfo = BillingGatekeeper::getTrialInfo();
    assert_same(true, $trialInfo['is_manual_grant'], "getTrialInfo returns is_manual_grant = true for active manual grant");
    assert_same(25, $trialInfo['manual_days_left'], "getTrialInfo returns manual_days_left = 25");

    // Free plan with old grant timestamp must NOT be is_manual_grant
    $refCache->setValue(null, []);
    $_SESSION['company_id'] = 204;
    $db->mockData['row'] = [
        'subscription_status' => 'active',
        'trial_ends_at' => null,
        'manual_tier_ends_at' => date('Y-m-d H:i:s', time() + 5 * 86400),
        'billing_plan' => 'free',
        'stripe_subscription_id' => null,
        'owner_id' => 103,
        'owner_role' => 'company_admin'
    ];
    $freeTrialInfo = BillingGatekeeper::getTrialInfo();
    assert_same(false, $freeTrialInfo['is_manual_grant'], "getTrialInfo returns is_manual_grant = false when billing_plan is free");

    // ─────────────────────────────────────────────────────────────────────────
    // 9. Webhook & Controller Downgrade Code Verification
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n9. Testing Downgrade Call Site Cleansing...\n";
    $webhookFile = dirname(__DIR__) . '/app/Core/Plugins/stripe-billing/webhook.php';
    $webhookCode = file_get_contents($webhookFile);
    assert_condition(str_contains($webhookCode, "trial_ends_at = NULL, manual_tier_ends_at = NULL"), "Stripe webhook clears trial_ends_at and manual_tier_ends_at on subscription deleted");
    assert_condition(str_contains($webhookCode, "trial_ends_at = NULL, manual_tier_ends_at = NULL"), "Stripe webhook clears trial_ends_at and manual_tier_ends_at on subscription completed");

    $apiCompanyFile = dirname(__DIR__) . '/app/Controllers/Api/ApiCompanyController.php';
    $apiCompanyCode = file_get_contents($apiCompanyFile);
    assert_condition(str_contains($apiCompanyCode, "trial_ends_at = NULL, manual_tier_ends_at = NULL"), "ApiCompanyController downgrade clears trial_ends_at and manual_tier_ends_at");

    // ─────────────────────────────────────────────────────────────────────────
    // 10. SuperAdmin UI & Views Inspection
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n10. Testing UI Badges & Modals...\n";
    $jsFile = dirname(__DIR__) . '/assets/js/modules/superadmin/superadmin_companies.js';
    $jsCode = file_get_contents($jsFile);
    assert_condition(str_contains($jsCode, "manual_tier_ends_at"), "superadmin_companies.js references manual_tier_ends_at");
    assert_condition(str_contains($jsCode, "Dočasné"), "superadmin_companies.js renders Dočasné badge");
    assert_condition(str_contains($jsCode, 'c.billing_plan === "free"'), "superadmin_companies.js does not render Dočasné badge for free plan");
    assert_condition(str_contains($jsCode, "plná verzia aktivovaná na 30 dní"), "superadmin_companies.js toast explicitly states 30 days");

    $modalFile = dirname(__DIR__) . '/app/Views/Modals/Superadmin_companies_modals.php';
    $modalCode = file_get_contents($modalFile);
    assert_condition(str_contains($modalCode, 'id="companyGrantInfo"'), "Modal contains companyGrantInfo container");
    assert_condition(str_contains($modalCode, '30 dní'), "Modal informs admin that manual tier grant lasts 30 days");

    $subscriptionViewFile = dirname(__DIR__) . '/app/Views/Admin/settings_modules/subscription.php';
    $subscriptionViewCode = file_get_contents($subscriptionViewFile);
    assert_condition(str_contains($subscriptionViewCode, 'is_manual_grant'), "subscription.php checks is_manual_grant");
    assert_condition(str_contains($subscriptionViewCode, 'Manuálne udelené predplatné'), "subscription.php displays manual grant banner");

    echo "\n-------------------------------------------------------------\n";
    echo "Results: $passed Passed, $failed Failed\n";
    echo "-------------------------------------------------------------\n";

    if ($failed > 0) {
        exit(1);
    }
}
