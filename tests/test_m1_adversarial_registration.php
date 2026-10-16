<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

echo "=== Test Suite: Milestone 1 Adversarial Registration & Module Persistence ===\n\n";

$passed = 0;
$failed = 0;

function assertCondition(bool $cond, string $msg): void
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

// Ensure sessions active
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
$_SESSION = [];

// Load core files
require_once dirname(__DIR__) . '/app/Core/Classes/Database.php';
require_once dirname(__DIR__) . '/app/Core/Classes/SimpleContainer.php';
require_once dirname(__DIR__) . '/app/Core/Classes/Security.php';
if (!class_exists('Security', false)) {
    class_alias(\App\Core\Classes\Security::class, 'Security');
}
if (!class_exists('Database', false)) {
    class_alias(\App\Core\Classes\Database::class, 'Database');
}
require_once dirname(__DIR__) . '/app/Core/Http/Request.php';
require_once dirname(__DIR__) . '/app/Core/Http/Response.php';
require_once dirname(__DIR__) . '/app/Core/Exceptions/HttpResponseException.php';
require_once dirname(__DIR__) . '/app/Core/Classes/BaseController.php';
require_once dirname(__DIR__) . '/app/Core/aliases.php';
require_once dirname(__DIR__) . '/app/Core/Helpers/product_modules.php';
require_once dirname(__DIR__) . '/app/Core/Helpers/utils.php';
require_once dirname(__DIR__) . '/app/Core/FileCache.php';
require_once dirname(__DIR__) . '/app/Core/Helpers/options.php';
require_once dirname(__DIR__) . '/app/Services/SearchIndexService.php';
require_once dirname(__DIR__) . '/app/Services/LegalAcceptanceService.php';
require_once dirname(__DIR__) . '/app/Models/Company.php';
require_once dirname(__DIR__) . '/app/Controllers/Api/ApiAuthController.php';
require_once dirname(__DIR__) . '/app/Controllers/Auth/AuthController.php';

// Mock in-memory options store for testing options helper
$mockOptionsStore = [
    'sec_strong_passwords' => '0',
];
function test_get_option(string $key, mixed $default = null): mixed
{
    global $mockOptionsStore;
    return $mockOptionsStore[$key] ?? $default;
}
if (!function_exists('get_option')) {
    function get_option(string $key, mixed $default = null): mixed
    {
        return test_get_option($key, $default);
    }
}
if (!function_exists('update_option')) {
    function update_option(string $key, mixed $value): bool
    {
        global $mockOptionsStore;
        $mockOptionsStore[$key] = $value;
        return true;
    }
}

class AdversarialMockPDO extends \PDO
{
    public function __construct()
    {
    }
    public function prepare(string $query, array $options = []): \PDOStatement|false
    {
        return new class () extends \PDOStatement {
            public function execute(?array $params = null): bool
            {
                return true;
            }
        };
    }
}

// Mock Database with memory tables for companies and users
class AdversarialMockDatabase extends \App\Core\Classes\Database
{
    public array $companies = [];
    public array $users = [];
    public array $executedQueries = [];
    public int $lastId = 100;
    private bool $inTransaction = false;

    private ?\PDO $mockPdo = null;

    public function __construct()
    {
    }

    public function getPDO(): \PDO
    {
        if ($this->mockPdo === null) {
            $this->mockPdo = new AdversarialMockPDO();
        }
        return $this->mockPdo;
    }

    public function beginTransaction(): bool
    {
        $this->inTransaction = true;
        return true;
    }

    public function commit(): bool
    {
        $this->inTransaction = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->inTransaction = false;
        return true;
    }

    public function lastInsertId(): string|false
    {
        return (string) $this->lastId;
    }

    public function execute(string $sql, array $params = []): \PDOStatement|false
    {
        $this->executedQueries[] = ['query' => $sql, 'params' => $params];

        if (str_starts_with($sql, "INSERT INTO companies")) {
            $this->lastId++;
            // Parse params based on query structure
            $name = $params[0] ?? '';
            $email = $params[1] ?? '';
            $subdomain = $params[2] ?? '';
            $active_modules = $params[11] ?? json_encode(company_default_modules());

            $this->companies[$this->lastId] = [
                'id' => $this->lastId,
                'name' => $name,
                'email' => $email,
                'subdomain' => $subdomain,
                'active_modules' => $active_modules,
            ];
            return false;
        }

        if (str_starts_with($sql, "INSERT INTO users")) {
            $this->lastId++;
            $this->users[$this->lastId] = [
                'id' => $this->lastId,
                'email' => $params[0] ?? '',
                'company_id' => $params[6] ?? null,
            ];
            return false;
        }

        if (str_starts_with($sql, "UPDATE companies SET active_modules = ? WHERE id = ?")) {
            $cid = (int) $params[1];
            if (isset($this->companies[$cid])) {
                $this->companies[$cid]['active_modules'] = $params[0];
            }
            return false;
        }

        if (str_starts_with($sql, "UPDATE companies SET owner_id = ? WHERE id = ?")) {
            $cid = (int) $params[1];
            if (isset($this->companies[$cid])) {
                $this->companies[$cid]['owner_id'] = $params[0];
            }
            return new class () extends \PDOStatement {};
        }

        return new class () extends \PDOStatement {};
    }

    public function fetchRow(string $query, array $params = []): ?array
    {
        $this->executedQueries[] = ['query' => $query, 'params' => $params];

        if (str_contains($query, "FROM companies WHERE subdomain = ? OR email = ?")) {
            $subdomain = $params[0] ?? '';
            $email = $params[1] ?? '';
            foreach ($this->companies as $c) {
                if ($c['subdomain'] === $subdomain || $c['email'] === $email) {
                    return $c;
                }
            }
            return null;
        }

        if (str_contains($query, "FROM companies WHERE subdomain = ?")) {
            $subdomain = $params[0] ?? '';
            foreach ($this->companies as $c) {
                if ($c['subdomain'] === $subdomain) {
                    return $c;
                }
            }
            return null;
        }

        if (str_contains($query, "FROM companies WHERE id = ?")) {
            $id = (int) ($params[0] ?? 0);
            return $this->companies[$id] ?? null;
        }

        return null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $this->executedQueries[] = ['query' => $sql, 'params' => $params];
        if (str_contains($sql, "FROM options")) {
            return [
                ['option_name' => 'sec_strong_passwords', 'option_value' => '0']
            ];
        }
        return [];
    }

    public function fetchValue(string $query, array $params = []): mixed
    {
        $this->executedQueries[] = ['query' => $query, 'params' => $params];

        if (str_contains($query, "SELECT option_value FROM lavdin_options")) {
            $opt = $params[0] ?? '';
            if ($opt === 'sec_strong_passwords') {
                return '0';
            }
            return null;
        }

        if (str_contains($query, "SELECT active_modules FROM companies WHERE id = ?")) {
            $id = (int) ($params[0] ?? 0);
            return $this->companies[$id]['active_modules'] ?? null;
        }

        return null;
    }
}

// -------------------------------------------------------------
// SECTION 1: Adversarial Module Edge Cases & Fallback to catalog_listing
// -------------------------------------------------------------
echo "1. Testing Active Modules Edge Cases & Fallback to catalog_listing...\n";

$mockDb = new AdversarialMockDatabase();
// Pre-populate an existing company to test collision
$mockDb->companies[1] = [
    'id' => 1,
    'name' => 'Existujuci Podnik',
    'email' => 'used@lavdin.sk',
    'subdomain' => 'existujuci-podnik',
    'active_modules' => json_encode(company_default_modules()),
];

$dbConstants = [
    'DB_SERVER' => 'localhost',
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => '',
    'DB_NAME' => 'lavdin',
    'DB_PORT' => 3306,
];
foreach ($dbConstants as $k => $v) {
    if (!defined($k)) {
        define($k, $v);
    }
}
$refDb = new ReflectionClass(\App\Core\Classes\Database::class);
$propInstances = $refDb->getProperty('instances');
$propInstances->setAccessible(true);
$defaultDbKey = md5(DB_SERVER . ':' . DB_PORT . ':' . DB_NAME . ':' . DB_USERNAME);
$propInstances->setValue(null, [$defaultDbKey => $mockDb]);

$companyService = new \App\Models\Company($mockDb);

// 1.1 All 3 core modules unchecked: [catalog_listing => false, booking => false, website => false]
$resAllFalse = $companyService->register([
    'name' => 'Všetko Vypnuté Salón',
    'email' => 'allfalse@test.sk',
    'password' => 'Secret123',
    'subdomain' => '',
    'firstname' => 'Peter',
    'lastname' => 'Kováč',
    'street' => 'Obchodná 5',
    'city' => 'Bratislava',
    'zip' => '81106',
    'phone' => '+421901234567',
    'active_modules' => ['catalog_listing' => false, 'booking' => false, 'website' => false],
]);

assertCondition($resAllFalse['success'] === true, "Company::register succeeds when all 3 modules are unchecked");
assertCondition(!empty($resAllFalse['subdomain']), "Slug was auto-generated when subdomain was empty: " . ($resAllFalse['subdomain'] ?? ''));
$cidAllFalse = (int) $resAllFalse['company_id'];
$storedJson = $mockDb->companies[$cidAllFalse]['active_modules'];
$storedModules = json_decode($storedJson, true);
assertCondition(isset($storedModules['catalog_listing']) && $storedModules['catalog_listing'] === true, "companies.active_modules persists fallback catalog_listing = true");
assertCondition(isset($storedModules['booking']) && $storedModules['booking'] === false, "booking remains false");
assertCondition(isset($storedModules['website']) && $storedModules['website'] === false, "website remains false");

// 1.2 All 3 core modules falsy: [catalog_listing => 0, booking => '0', website => '']
$resFalsy = $companyService->register([
    'name' => 'Falsy Hodnoty Salón',
    'email' => 'falsy@test.sk',
    'password' => 'Secret123',
    'subdomain' => '',
    'firstname' => 'Peter',
    'lastname' => 'Kováč',
    'street' => 'Obchodná 6',
    'city' => 'Bratislava',
    'zip' => '81106',
    'phone' => '+421901234568',
    'active_modules' => ['catalog_listing' => 0, 'booking' => '0', 'website' => ''],
]);
assertCondition($resFalsy['success'] === true, "Company::register succeeds when modules are falsy (0, '0', '')");
$cidFalsy = (int) $resFalsy['company_id'];
$storedFalsyModules = json_decode($mockDb->companies[$cidFalsy]['active_modules'], true);
assertCondition($storedFalsyModules['catalog_listing'] === true, "Falsy values trigger fallback catalog_listing = true");

// 1.3 Empty active_modules array: [] -> defaults to all true
$resEmptyArr = $companyService->register([
    'name' => 'Prázdne Pole Salón',
    'email' => 'emptyarr@test.sk',
    'password' => 'Secret123',
    'subdomain' => 'prazdne-pole',
    'firstname' => 'Peter',
    'lastname' => 'Kováč',
    'street' => 'Obchodná 7',
    'city' => 'Bratislava',
    'zip' => '81106',
    'phone' => '+421901234569',
    'active_modules' => [],
]);
assertCondition($resEmptyArr['success'] === true, "Company::register succeeds with empty active_modules []");
$cidEmptyArr = (int) $resEmptyArr['company_id'];
$storedEmptyArrModules = json_decode($mockDb->companies[$cidEmptyArr]['active_modules'], true);
assertCondition($storedEmptyArrModules['catalog_listing'] === true && $storedEmptyArrModules['booking'] === true && $storedEmptyArrModules['website'] === true, "Empty array preserves default modules (all 3 true)");

// 1.4 Only add-on module enabled, all core modules false: [pos => true, catalog_listing => false, booking => false, website => false]
$resOnlyPos = $companyService->register([
    'name' => 'Iba POS Salón',
    'email' => 'onlypos@test.sk',
    'password' => 'Secret123',
    'subdomain' => '',
    'firstname' => 'Peter',
    'lastname' => 'Kováč',
    'street' => 'Obchodná 8',
    'city' => 'Bratislava',
    'zip' => '81106',
    'phone' => '+421901234570',
    'active_modules' => ['pos' => true, 'catalog_listing' => false, 'booking' => false, 'website' => false],
]);
assertCondition($resOnlyPos['success'] === true, "Company::register succeeds when only add-on module is enabled");
$cidOnlyPos = (int) $resOnlyPos['company_id'];
$storedPosModules = json_decode($mockDb->companies[$cidOnlyPos]['active_modules'], true);
assertCondition($storedPosModules['pos'] === true, "Add-on module pos is true");
assertCondition($storedPosModules['catalog_listing'] === true, "catalog_listing fallback activated because all 3 core products were false");

// 1.5 Adversarial post-registration deactivation via company_set_modules
// Try to deactivate all 3 products on an existing company
company_set_modules($cidOnlyPos, ['catalog_listing' => false, 'booking' => false, 'website' => false]);
$afterDeact = json_decode($mockDb->companies[$cidOnlyPos]['active_modules'], true);
assertCondition($afterDeact['catalog_listing'] === true, "company_set_modules guard enforces fallback to catalog_listing = true when all core products disabled");

// -------------------------------------------------------------
// SECTION 2: Subdomain Requirement & Collision Avoidance Edge Cases
// -------------------------------------------------------------
echo "\n2. Testing Subdomain Requirement & Collision Resolution...\n";

// 2.1 Website module active without subdomain -> MUST FAIL
$resWebNoSub = $companyService->register([
    'name' => 'Web Bez Subdomény',
    'email' => 'webnosub@test.sk',
    'password' => 'Secret123',
    'subdomain' => '',
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 1',
    'city' => 'Košice',
    'zip' => '04001',
    'phone' => '+421900111222',
    'active_modules' => ['website' => true],
]);
assertCondition($resWebNoSub['success'] === false, "Registration fails when website is active and subdomain is omitted");
assertCondition(str_contains($resWebNoSub['error'] ?? '', "subdomain"), "Error message specifies subdomain is required");

// 2.2 Website module inactive with explicit subdomain provided -> MUST USE explicit subdomain
$resWebFalseExplicitSub = $companyService->register([
    'name' => 'Vlastná Subdoména Bez Webu',
    'email' => 'explicitsub@test.sk',
    'password' => 'Secret123',
    'subdomain' => 'moja-vlastna-subdomena',
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 2',
    'city' => 'Košice',
    'zip' => '04001',
    'phone' => '+421900111223',
    'active_modules' => ['website' => false, 'catalog_listing' => true],
]);
assertCondition($resWebFalseExplicitSub['success'] === true, "Registration succeeds when website is inactive and explicit subdomain is given");
assertCondition($resWebFalseExplicitSub['subdomain'] === 'moja-vlastna-subdomena', "Explicit subdomain preserved when website is inactive");

// 2.3 Invalid subdomain format (spaces, dots, underscores, special characters)
$resInvalidSub1 = $companyService->register([
    'name' => 'Neplatná Subdoména',
    'email' => 'invalidsub1@test.sk',
    'password' => 'Secret123',
    'subdomain' => 'moja_firma', // underscore
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 3',
    'city' => 'Košice',
    'zip' => '04001',
    'phone' => '+421900111224',
    'active_modules' => ['website' => true],
]);
assertCondition($resInvalidSub1['success'] === false && str_contains($resInvalidSub1['error'] ?? '', "Neplatný formát subdomény"), "Subdomain with underscore rejected");

$resInvalidSub2 = $companyService->register([
    'name' => 'Neplatná Subdoména',
    'email' => 'invalidsub2@test.sk',
    'password' => 'Secret123',
    'subdomain' => 'moja firma', // space
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 3',
    'city' => 'Košice',
    'zip' => '04001',
    'phone' => '+421900111224',
    'active_modules' => ['website' => true],
]);
assertCondition($resInvalidSub2['success'] === false && str_contains($resInvalidSub2['error'] ?? '', "Neplatný formát subdomény"), "Subdomain with space rejected");

$resInvalidSub3 = $companyService->register([
    'name' => 'Neplatná Subdoména',
    'email' => 'invalidsub3@test.sk',
    'password' => 'Secret123',
    'subdomain' => 'moja.firma', // dot
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 3',
    'city' => 'Košice',
    'zip' => '04001',
    'phone' => '+421900111224',
    'active_modules' => ['website' => true],
]);
assertCondition($resInvalidSub3['success'] === false && str_contains($resInvalidSub3['error'] ?? '', "Neplatný formát subdomény"), "Subdomain with dot rejected");

// 2.4 Reserved subdomain keyword
$resReserved = $companyService->register([
    'name' => 'Admin Panel',
    'email' => 'reserved@test.sk',
    'password' => 'Secret123',
    'subdomain' => 'admin', // reserved
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 4',
    'city' => 'Košice',
    'zip' => '04001',
    'phone' => '+421900111225',
    'active_modules' => ['website' => true],
]);
assertCondition($resReserved['success'] === false && str_contains($resReserved['error'] ?? '', "rezervovaná"), "Reserved keyword 'admin' rejected");

// 2.5 Duplicate existing subdomain in database
$resDuplicateSub = $companyService->register([
    'name' => 'Existujuci Podnik Duplikát',
    'email' => 'unique_email@test.sk',
    'password' => 'Secret123',
    'subdomain' => 'existujuci-podnik', // already in mockDb
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 5',
    'city' => 'Košice',
    'zip' => '04001',
    'phone' => '+421900111226',
    'active_modules' => ['website' => true],
]);
assertCondition($resDuplicateSub['success'] === false && str_contains($resDuplicateSub['error'] ?? '', "sa už používa"), "Duplicate subdomain in DB rejected");

// 2.6 Auto-slug collision resolution with existing company
// When website is false and name would conflict with 'existujuci-podnik'
$resCollisionResolved = $companyService->register([
    'name' => 'Existujúci Podnik', // transliterates to 'existujuci-podnik'
    'email' => 'collision_new@test.sk',
    'password' => 'Secret123',
    'subdomain' => '',
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 6',
    'city' => 'Košice',
    'zip' => '04001',
    'phone' => '+421900111227',
    'active_modules' => ['website' => false],
]);
assertCondition($resCollisionResolved['success'] === true, "Auto-generation resolves collision with existing company");
assertCondition($resCollisionResolved['subdomain'] === 'existujuci-podnik-2', "Auto-generated slug advanced to 'existujuci-podnik-2' (got: " . ($resCollisionResolved['subdomain'] ?? '') . ")");

// -------------------------------------------------------------
// SECTION 3: Validation Failures in ApiAuthController
// -------------------------------------------------------------
echo "\n3. Testing Validation Failures in ApiAuthController...\n";

$container = new \App\Core\Classes\SimpleContainer();
$container->set(\App\Models\Company::class, $companyService);
$mockAuth = new class () {
    public function sendVerificationEmail($userId, $email, $firstname)
    {
        return true;
    }
    public function registerCustomer($data)
    {
        return ['success' => true, 'user_id' => 999];
    }
};
$container->set(\App\Core\Auth::class, $mockAuth);

$apiAuthController = new \App\Controllers\Api\ApiAuthController($container);

// Helper to simulate request to ApiAuthController::register and catch HttpResponseException
function invokeApiRegister(\App\Core\Classes\SimpleContainer $container, array $payload, string $method = 'POST', ?string $csrfToken = null): array
{
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    // Set CSRF token in session and payload
    if ($csrfToken !== null) {
        $GLOBALS['JSON_INPUT'] = array_merge($payload, ['csrf_token' => $csrfToken]);
    } else {
        $GLOBALS['JSON_INPUT'] = $payload;
    }

    $request = new \App\Core\Http\Request($_GET, $_POST, $_SERVER);
    $container->set(\App\Core\Http\Request::class, $request);
    $controller = new \App\Controllers\Api\ApiAuthController($container);

    try {
        $controller->register();
        return ['status' => 200, 'body' => []];
    } catch (\App\Core\Exceptions\HttpResponseException $e) {
        $response = $e->getResponse();
        $refResp = new ReflectionClass($response);
        $propStatus = $refResp->getProperty('statusCode');
        $propStatus->setAccessible(true);
        $status = (int) $propStatus->getValue($response);
        $propContent = $refResp->getProperty('content');
        $propContent->setAccessible(true);
        $body = json_decode((string) $propContent->getValue($response), true) ?? [];
        return ['status' => $status, 'body' => $body];
    }
}

// 3.1 Non-POST request rejection
$csrfToken = \App\Core\Classes\Security::generateCsrfToken();
$resGet = invokeApiRegister($container, [], 'GET', $csrfToken);
assertCondition($resGet['status'] === 405, "GET request to ApiAuthController::register returns 405 Method Not Allowed");

// 3.2 Missing / Invalid CSRF Token
$resNoCsrf = invokeApiRegister($container, ['type' => 'company'], 'POST', null);
assertCondition($resNoCsrf['status'] === 403, "Missing CSRF token returns 403 Forbidden");

$resInvalidCsrf = invokeApiRegister($container, ['type' => 'company'], 'POST', 'invalid_csrf_token');
assertCondition($resInvalidCsrf['status'] === 403, "Invalid CSRF token returns 403 Forbidden");

// 3.3 Rate Limiting: > 5 attempts in 300s
$rateKey = 'reg_attempts_' . md5('127.0.0.1');
$_SESSION[$rateKey] = [
    'count' => 6,
    'last_attempt' => time() - 10
];
$resRateLimit = invokeApiRegister($container, ['type' => 'company'], 'POST', $csrfToken);
assertCondition($resRateLimit['status'] === 429, "Rate limiter returns 429 Too Many Requests after > 5 attempts");
// Reset rate limit
unset($_SESSION[$rateKey]);

// 3.4 Disposable Email Rejection
$resDisposable = invokeApiRegister($container, [
    'type' => 'company',
    'company' => ['email' => 'merchant@mailinator.com', 'name' => 'Firma', 'domain' => 'firma', 'password' => 'Secret123'],
    'legal_acceptance' => ['platform_terms' => true, 'business_terms' => true, 'dpa' => true]
], 'POST', $csrfToken);
assertCondition($resDisposable['status'] === 400 && str_contains($resDisposable['body']['error'] ?? '', "disposable"), "Disposable email @mailinator.com rejected with 400 Bad Request");

$resDisposable2 = invokeApiRegister($container, [
    'type' => 'company',
    'company' => ['email' => 'merchant@tempmail.com', 'name' => 'Firma', 'domain' => 'firma', 'password' => 'Secret123'],
    'legal_acceptance' => ['platform_terms' => true, 'business_terms' => true, 'dpa' => true]
], 'POST', $csrfToken);
assertCondition($resDisposable2['status'] === 400 && str_contains($resDisposable2['body']['error'] ?? '', "disposable"), "Disposable email @tempmail.com rejected with 400 Bad Request");

// 3.5 Missing Legal Terms Acceptance
$resNoTerms = invokeApiRegister($container, [
    'type' => 'company',
    'company' => ['email' => 'merchant@valid.sk', 'name' => 'Firma', 'domain' => 'firma', 'password' => 'Secret123'],
    'legal_acceptance' => ['platform_terms' => true, 'business_terms' => false, 'dpa' => true]
], 'POST', $csrfToken);
assertCondition($resNoTerms['status'] === 400 && str_contains($resNoTerms['body']['error'] ?? '', "podmienky"), "Company registration without business_terms rejected with 400");

$resNoDpa = invokeApiRegister($container, [
    'type' => 'company',
    'company' => ['email' => 'merchant@valid.sk', 'name' => 'Firma', 'domain' => 'firma', 'password' => 'Secret123'],
    'legal_acceptance' => ['platform_terms' => true, 'business_terms' => true, 'dpa' => false]
], 'POST', $csrfToken);
assertCondition($resNoDpa['status'] === 400 && str_contains($resNoDpa['body']['error'] ?? '', "DPA"), "Company registration without DPA rejected with 400");

// 3.6 Unknown Registration Type
$resUnknownType = invokeApiRegister($container, [
    'type' => 'invalid_type',
    'legal_acceptance' => ['platform_terms' => true, 'business_terms' => true, 'dpa' => true]
], 'POST', $csrfToken);
assertCondition($resUnknownType['body']['success'] === false && str_contains($resUnknownType['body']['error'] ?? '', "Unknown registration type"), "Invalid registration type rejected");

// 3.7 Forwarding Active Modules to Company::register & Module Persistence
$validCompanyPayload = [
    'type' => 'company',
    'company' => [
        'name' => 'Api Test Salón',
        'domain' => '',
        'email' => 'api_test@lavdin.sk',
        'password' => 'Secret123'
    ],
    'contact' => [
        'firstname' => 'Eva',
        'lastname' => 'Kováčová',
        'street' => 'Kvetná 1',
        'city' => 'Bratislava',
        'zip' => '81105',
        'phone' => '+421900123456'
    ],
    'active_modules' => [
        'catalog_listing' => 0,
        'booking' => 0,
        'website' => 0
    ],
    'billing_plan' => 'free',
    'legal_acceptance' => [
        'platform_terms' => true,
        'business_terms' => true,
        'dpa' => true
    ]
];

$resApiCompany = invokeApiRegister($container, $validCompanyPayload, 'POST', $csrfToken);
assertCondition($resApiCompany['body']['success'] === true, "ApiAuthController successfully registers company with all modules unchecked");
$newComp = end($mockDb->companies);
$newCompModules = json_decode($newComp['active_modules'], true);
assertCondition($newCompModules['catalog_listing'] === true, "ApiAuthController registration persists fallback catalog_listing = true");
assertCondition($newCompModules['website'] === false, "ApiAuthController registration persists website = false");
assertCondition(!empty($newComp['subdomain']), "ApiAuthController auto-generates subdomain slug: " . $newComp['subdomain']);

// -------------------------------------------------------------
// SECTION 4: Validation Failures in AuthAuthController
// -------------------------------------------------------------
echo "\n4. Testing Validation Failures in AuthAuthController...\n";

$authAuthController = new \App\Controllers\Auth\AuthController($container);

// 4.1 Missing required field in AuthAuthController::register
$resAuthMissingName = $authAuthController->register([
    'type' => 'company',
    'company' => ['name' => '', 'domain' => '', 'email' => 'missingname@test.sk', 'password' => 'Secret123'],
    'contact' => ['firstname' => 'Ján', 'lastname' => 'Novák', 'street' => 'Hlavná', 'city' => 'Košice', 'zip' => '04001', 'phone' => '+421900123'],
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false]
]);
assertCondition($resAuthMissingName['success'] === false && str_contains($resAuthMissingName['error'] ?? '', "name"), "AuthAuthController fails when business name is empty");

// 4.2 Weak password in AuthAuthController::register
$resAuthWeakPass = $authAuthController->register([
    'type' => 'company',
    'company' => ['name' => 'Firma', 'domain' => '', 'email' => 'weakpass@test.sk', 'password' => 'short'],
    'contact' => ['firstname' => 'Ján', 'lastname' => 'Novák', 'street' => 'Hlavná', 'city' => 'Košice', 'zip' => '04001', 'phone' => '+421900123'],
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false]
]);
assertCondition($resAuthWeakPass['success'] === false && str_contains($resAuthWeakPass['error'] ?? '', "Heslo"), "AuthAuthController fails when password is < 8 characters");

// 4.3 Website active without subdomain in AuthAuthController::register
$resAuthWebNoSub = $authAuthController->register([
    'type' => 'company',
    'company' => ['name' => 'Web Firma', 'email' => 'webnosub_auth@test.sk', 'password' => 'Secret123', 'domain' => ''],
    'contact' => ['firstname' => 'Ján', 'lastname' => 'Novák', 'street' => 'Hlavná', 'city' => 'Košice', 'zip' => '04001', 'phone' => '+421900123'],
    'active_modules' => ['website' => true]
]);
assertCondition($resAuthWebNoSub['success'] === false && str_contains($resAuthWebNoSub['error'] ?? '', "subdomain"), "AuthAuthController fails when website is active and subdomain is missing");

// 4.4 All modules unchecked in AuthAuthController::register -> fallback to catalog_listing
$resAuthAllUnchecked = $authAuthController->register([
    'type' => 'company',
    'company' => ['name' => 'Auth All Unchecked', 'email' => 'auth_unchecked@test.sk', 'password' => 'Secret123', 'domain' => ''],
    'contact' => ['firstname' => 'Ján', 'lastname' => 'Novák', 'street' => 'Hlavná', 'city' => 'Košice', 'zip' => '04001', 'phone' => '+421900123'],
    'active_modules' => ['catalog_listing' => false, 'booking' => false, 'website' => false]
]);
assertCondition($resAuthAllUnchecked['success'] === true, "AuthAuthController succeeds with all modules unchecked");
$cidAuthUnchecked = (int) $resAuthAllUnchecked['company_id'];
$modulesAuthUnchecked = json_decode($mockDb->companies[$cidAuthUnchecked]['active_modules'], true);
assertCondition($modulesAuthUnchecked['catalog_listing'] === true, "AuthAuthController persists fallback catalog_listing = true");
assertCondition($modulesAuthUnchecked['website'] === false, "AuthAuthController persists website = false");

// -------------------------------------------------------------
// SECTION 5: Client-Side JS Invariants & HTML Step Attributes
// -------------------------------------------------------------
echo "\n5. Testing Client-Side Registration JS Invariants & HTML Step Attributes...\n";

$registerHtml = file_get_contents(dirname(__DIR__) . '/app/Views/Auth/register.php');
$wizardJs = file_get_contents(dirname(__DIR__) . '/assets/js/modules/auth/registration_wizard.js');

// 5.1 HTML Step Structure
assertCondition(str_contains($registerHtml, 'id="cstep-1"') && str_contains($registerHtml, 'class="company-step active"'), "register.php defines #cstep-1 initialized with active class");
assertCondition(str_contains($registerHtml, 'id="cstep-2"') && str_contains($registerHtml, 'class="company-step"'), "register.php defines #cstep-2 with class company-step");
assertCondition(str_contains($registerHtml, 'id="cstep-3"') && str_contains($registerHtml, 'class="company-step"'), "register.php defines #cstep-3 with class company-step");
assertCondition(str_contains($registerHtml, 'id="ci-1"') && str_contains($registerHtml, 'id="ci-2"') && str_contains($registerHtml, 'id="ci-3"'), "register.php defines stepper indicators #ci-1, #ci-2, #ci-3");

// 5.2 Navigation buttons and attributes
assertCondition(str_contains($registerHtml, 'data-next="2"'), "Step 1 contains button with data-next='2'");
assertCondition(str_contains($registerHtml, 'data-prev="1"'), "Step 2 contains button with data-prev='1'");
assertCondition(str_contains($registerHtml, 'btn-finish-reg'), "Final step contains btn-finish-reg button");

// 5.3 Product Intent Checkboxes initial state
assertCondition(preg_match('/<input[^>]+id="intent_catalog"[^>]+checked/i', $registerHtml) === 1, "#intent_catalog is checked by default in HTML");
assertCondition(preg_match('/<input[^>]+id="intent_booking"[^>]+checked/i', $registerHtml) === 1, "#intent_booking is checked by default in HTML");
assertCondition(preg_match('/<input[^>]+id="intent_website"[^>]+checked/i', $registerHtml) === 1, "#intent_website is checked by default in HTML");

// 5.4 Subdomain field attributes
assertCondition(preg_match('/<input[^>]+id="company_domain"[^>]+required/i', $registerHtml) === 1, "#company_domain has required attribute initially in HTML");
assertCondition(str_contains($registerHtml, 'id="subdomain_required_star"'), "register.php contains #subdomain_required_star");
assertCondition(str_contains($registerHtml, 'id="subdomain_help"'), "register.php contains #subdomain_help");

// 5.5 JS Invariant: validateStep(1) enforces at least one product
assertCondition(str_contains($wizardJs, '!catChecked && !bookChecked && !webChecked'), "validateStep(1) in registration_wizard.js checks that at least one product is checked");
assertCondition(str_contains($wizardJs, 'Musíte vybrať aspoň jeden produkt'), "validateStep(1) alerts user if all products are unchecked");

// 5.6 JS Invariant: Checkbox listener prevents unchecking all products
assertCondition(str_contains($wizardJs, 'const anyChecked = intentCheckboxes.some'), "registration_wizard.js verifies anyChecked in checkbox change listener");
assertCondition(str_contains($wizardJs, 'e.target.checked = true;'), "registration_wizard.js automatically re-checks last box if user tries to uncheck all");
assertCondition(str_contains($wizardJs, 'Musí zostať aktivovaný aspoň jeden produkt'), "registration_wizard.js displays warning when user attempts to uncheck all products");

// 5.7 JS Invariant: updateSubdomainRequirement dynamically toggles required
assertCondition(str_contains($wizardJs, 'domainEl.setAttribute("required", "required")'), "updateSubdomainRequirement sets required attribute when website is checked");
assertCondition(str_contains($wizardJs, 'domainEl.removeAttribute("required")'), "updateSubdomainRequirement removes required attribute when website is unchecked");
assertCondition(str_contains($wizardJs, 'starEl.textContent = "(Voliteľné)"'), "updateSubdomainRequirement changes star text to '(Voliteľné)' when website is unchecked");
assertCondition(str_contains($wizardJs, 'starEl.textContent = "*"'), "updateSubdomainRequirement restores star text '*' when website is checked");

// 5.8 JS Invariant: validateField ignores empty subdomain when optional
assertCondition(str_contains($wizardJs, 'id === "company_domain" && !val && !input.hasAttribute("required")'), "validateField ignores empty company_domain when not required");

// 5.9 JS Invariant: submitRegistration serializes active_modules payload
assertCondition(str_contains($wizardJs, 'active_modules: {'), "submitRegistration serializes active_modules dictionary");
assertCondition(str_contains($wizardJs, 'catalog_listing: document.getElementById("intent_catalog")?.checked ? 1 : 0'), "active_modules includes catalog_listing boolean/integer");
assertCondition(str_contains($wizardJs, 'booking: document.getElementById("intent_booking")?.checked ? 1 : 0'), "active_modules includes booking boolean/integer");
assertCondition(str_contains($wizardJs, 'website: document.getElementById("intent_website")?.checked ? 1 : 0'), "active_modules includes website boolean/integer");

echo "\n-------------------------------------------------------------\n";
echo "Adversarial Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
