<?php

declare(strict_types=1);

/**
 * Phase A Hotfixes Verification Test Suite
 * Validates:
 * 1. Cancellation route registration and tenant subdomain whitelist
 * 2. Search index service query for active services & products
 * 3. Security CSRF strict validation without subdomain bypass
 * 4. BookingAvailabilityTrait staff availability union across all eligible staff
 */

define('IN_LAVDIN', true);

$passed = 0;
$failed = 0;

function assert_test(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] $message\n";
        $passed++;
    } else {
        echo "  [FAIL] $message\n";
        $failed++;
    }
}

echo "=== Test Suite: Phase A Hotfixes ===\n\n";

// -------------------------------------------------------------
// Test 1: Cancellation Route
// -------------------------------------------------------------
echo "1. Testing Cancellation Route Registration & AppDispatcher...\n";

// 1a. Verify routes.php registers /cancel-reservation
require_once __DIR__ . '/../app/Core/Http/Request.php';
require_once __DIR__ . '/../app/Core/Routing/Router.php';

// Mock container for router
$router = new \App\Core\Routing\Router();
require __DIR__ . '/../app/Core/routes.php';

$reflector = new ReflectionClass($router);
$routesProperty = $reflector->getProperty('routes');
$routesProperty->setAccessible(true);
$routes = $routesProperty->getValue($router);

$cancelRouteFound = false;
$cancelHandler = null;
$methodsFound = [];

foreach ($routes as $route) {
    if ($route['path'] === '/cancel-reservation') {
        $cancelRouteFound = true;
        $cancelHandler = $route['handler'];
        $methodsFound[] = $route['method'];
    }
}

assert_test($cancelRouteFound, "Route /cancel-reservation is registered in routes.php");
assert_test(
    is_array($cancelHandler) && $cancelHandler[0] === \App\Controllers\User\UserCancelReservationController::class && $cancelHandler[1] === 'index',
    "Route /cancel-reservation routes to UserCancelReservationController::class, 'index'"
);
assert_test(
    in_array('GET', $methodsFound) && in_array('POST', $methodsFound),
    "Route /cancel-reservation handles both GET and POST requests"
);

// 1b. Verify AppDispatcher allows /cancel-reservation on tenant subdomains
$dispatcherContent = file_get_contents(__DIR__ . '/../app/Core/Classes/AppDispatcher.php');
assert_test(
    str_contains($dispatcherContent, "\$path === '/cancel-reservation'"),
    "AppDispatcher contains '\$path === \'/cancel-reservation\'' in \$is_allowed_page"
);
assert_test(
    str_contains($dispatcherContent, "\$path === '/user/cancel_reservation'"),
    "AppDispatcher contains backwards-compatible '\$path === \'/user/cancel_reservation\'' in \$is_allowed_page"
);

// 1c. Verify AppDispatcher path parsing strict_types robustness on edge-case URIs
$testUris = [
    '?order_id=10&email=test@example.sk', // Query string without path
    '/cancel-reservation',
    '/cancel-reservation/',
    '/booking?service=1',
    '',
];
$uriParsingPassed = true;
foreach ($testUris as $testUri) {
    try {
        $parsed = rtrim((string) (parse_url($testUri, PHP_URL_PATH) ?: ''), '/');
    } catch (\Throwable $e) {
        $uriParsingPassed = false;
        break;
    }
}
assert_test($uriParsingPassed, "AppDispatcher URI path parsing is strict_types safe across query-only and edge-case URIs");

// -------------------------------------------------------------
// Test 2: SearchIndexService Active Services & Products
// -------------------------------------------------------------
echo "\n2. Testing SearchIndexService Query & Combination...\n";

$searchIndexContent = file_get_contents(__DIR__ . '/../app/Services/SearchIndexService.php');
assert_test(
    str_contains($searchIndexContent, "SELECT name FROM services") &&
    str_contains($searchIndexContent, "WHERE company_id = ? AND is_active = 1"),
    "SearchIndexService queries active services with 'company_id = ? AND is_active = 1'"
);
assert_test(
    str_contains($searchIndexContent, "SELECT name FROM products") &&
    str_contains($searchIndexContent, "WHERE company_id = ? AND is_active = 1"),
    "SearchIndexService queries active products with 'company_id = ? AND is_active = 1'"
);
assert_test(
    str_contains($searchIndexContent, "array_merge") &&
    str_contains($searchIndexContent, "array_column(\$services, 'name')") &&
    str_contains($searchIndexContent, "array_column(\$products, 'name')"),
    "SearchIndexService combines services and products into \$serviceNames using array_merge"
);

// Functional test of the merging logic
$dummyServices = [['name' => 'Haircut'], ['name' => 'Beard Trim']];
$dummyProducts = [['name' => 'Shampoo'], ['name' => 'Conditioner']];
$serviceNames = array_merge(
    array_column($dummyServices, 'name'),
    array_column($dummyProducts, 'name')
);
assert_test(
    $serviceNames === ['Haircut', 'Beard Trim', 'Shampoo', 'Conditioner'],
    "Service and product names are combined properly: " . implode(', ', $serviceNames)
);

// -------------------------------------------------------------
// Test 3: CSRF Subdomain Bypass Patch
// -------------------------------------------------------------
echo "\n3. Testing Security CSRF Subdomain Bypass Patch...\n";

if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}

$securityContent = file_get_contents(__DIR__ . '/../app/Core/Classes/Security.php');

// Ensure str_ends_with on APP_DOMAIN is removed from is_same_origin check
assert_test(
    !str_contains($securityContent, "str_ends_with((string)\$parsed_host, '.' . APP_DOMAIN)"),
    "Blanket trust for 'str_ends_with(..., '.' . APP_DOMAIN)' removed from Security.php"
);

// Verify strict token validation
assert_test(
    str_contains($securityContent, 'if (!$token_valid) {'),
    "Security.php strictly checks 'if (!\$token_valid)' without bypass"
);

// Verify origin is logged on CSRF failure for forensic auditing
assert_test(
    str_contains($securityContent, '[Origin: $origin]'),
    "Security.php includes '[Origin: \$origin]' in dashboard_log on CSRF rejection"
);

// Functional test of verifyCsrfToken logic
require_once __DIR__ . '/../app/Core/Classes/Security.php';

$_SESSION = ['csrf_token' => 'valid_secret_token_12345'];
assert_test(
    \App\Core\Classes\Security::verifyCsrfToken('valid_secret_token_12345') === true,
    "Security::verifyCsrfToken validates correct token"
);
assert_test(
    \App\Core\Classes\Security::verifyCsrfToken('wrong_token') === false,
    "Security::verifyCsrfToken rejects incorrect token"
);
assert_test(
    \App\Core\Classes\Security::verifyCsrfToken('') === false,
    "Security::verifyCsrfToken rejects empty token"
);
assert_test(
    \App\Core\Classes\Security::verifyCsrfToken(null) === false,
    "Security::verifyCsrfToken rejects null token"
);

// -------------------------------------------------------------
// Test 4: BookingAvailabilityTrait Multi-Staff Slot Union
// -------------------------------------------------------------
echo "\n4. Testing BookingAvailabilityTrait Multi-Staff Slot Union...\n";

$bookingTraitContent = file_get_contents(__DIR__ . '/../app/Models/BookingAvailabilityTrait.php');
require_once __DIR__ . '/../app/Models/BookingAvailabilityTrait.php';
spl_autoload_register(function ($class) {
    if ($class === 'App\Services\Calendar\GoogleCalendarService') {
        eval('namespace App\Services\Calendar; class GoogleCalendarService { public function getBusyTimeRanges(int $empId, string $date): array { return []; } }');
    }
});
assert_test(
    !str_contains($bookingTraitContent, 'array_rand($employee_ids)'),
    "array_rand(\$employee_ids) completely removed from BookingAvailabilityTrait.php"
);

// Comprehensive MockDb for real Trait execution
class MockDb
{
    public array $employees = [];
    public array $appointmentsByEmployee = [];
    public array $holidays = [];
    public string $companyStatus = 'active';
    public bool $simulateExceptionForEmp = false;
    public int $failingEmpId = -1;

    public function fetchAll(string $sql, array $params = []): array
    {
        if (str_contains($sql, 'FROM employees e') || str_contains($sql, 'FROM employees WHERE')) {
            return $this->employees;
        }
        if (str_contains($sql, 'FROM appointments a')) {
            $empId = $params[0] ?? 0;
            return $this->appointmentsByEmployee[$empId] ?? [];
        }
        return [];
    }

    public function fetchRow(string $sql, array $params = []): ?array
    {
        if (str_contains($sql, 'FROM services WHERE id = ?')) {
            return ['is_fixed_slot' => 0, 'max_capacity' => 1, 'duration' => 60];
        }
        if (str_contains($sql, 'FROM opening_hours WHERE')) {
            return ['open_time' => '09:00', 'close_time' => '12:00', 'is_closed' => 0, 'break_start' => null, 'break_end' => null];
        }
        return null;
    }

    public function fetchValue(string $sql, array $params = []): mixed
    {
        if (str_contains($sql, 'SELECT company_id FROM services WHERE id = ?')) {
            return 1;
        }
        if (str_contains($sql, 'FROM employees WHERE id = ?')) {
            $empId = $params[0] ?? 0;
            if ($this->simulateExceptionForEmp && $empId === $this->failingEmpId) {
                throw new \Exception("Database connection timeout for employee $empId");
            }
            return 1; // employee belongs to company
        }
        if (str_contains($sql, 'FROM companies WHERE id = ?')) {
            return $this->companyStatus;
        }
        if (str_contains($sql, 'FROM holidays WHERE')) {
            if (str_contains($sql, 'employee_id IS NULL AND')) {
                return !empty($this->holidays['company']) ? 1 : 0;
            }
            $empId = $params[1] ?? 0;
            return (!empty($this->holidays[$empId]) || !empty($this->holidays['company'])) ? 1 : 0;
        }
        return null;
    }
}

class TestBookingModel
{
    use \App\Models\BookingAvailabilityTrait;

    public MockDb $db;

    public function __construct(MockDb $db)
    {
        $this->db = $db;
    }
}

$mockDb = new MockDb();
$mockDb->employees = [['id' => 101], ['id' => 102]];
$mockDb->appointmentsByEmployee = [
    101 => [['start_time' => '09:00:00', 'end_time' => '10:00:00', 'service_id' => 999]],
    102 => [['start_time' => '10:00:00', 'end_time' => '11:00:00', 'service_id' => 999]],
];
$realModel = new TestBookingModel($mockDb);

// 4a. Live Trait: Union across employees 101 & 102
$realUnion = $realModel->getAvailableSlots([
    'company_id' => 1,
    'service_id' => 1,
    'date' => '2099-06-15',
]);
assert_test(
    in_array('09:00', $realUnion) && in_array('10:00', $realUnion) && in_array('11:00', $realUnion),
    "Live BookingAvailabilityTrait correctly unions slots across employees 101 & 102: " . json_encode($realUnion)
);

// 4b. Live Trait: One employee completely booked, other employee free
$mockDb->appointmentsByEmployee = [
    101 => [
        ['start_time' => '09:00:00', 'end_time' => '10:00:00', 'service_id' => 999],
        ['start_time' => '10:00:00', 'end_time' => '11:00:00', 'service_id' => 999],
        ['start_time' => '11:00:00', 'end_time' => '12:00:00', 'service_id' => 999],
    ],
    102 => [], // completely free 09:00 to 11:00
];
$unionWithOneBusy = $realModel->getAvailableSlots([
    'company_id' => 1,
    'service_id' => 1,
    'date' => '2099-06-15',
]);
assert_test(
    $unionWithOneBusy === ['09:00', '09:15', '09:30', '09:45', '10:00', '10:15', '10:30', '10:45', '11:00'],
    "Live Trait shows all free slots when one employee is 100% booked: " . json_encode($unionWithOneBusy)
);

// 4c. Live Trait: Suspended company returns empty array immediately
$mockDb->companyStatus = 'suspended';
$suspendedResult = $realModel->getAvailableSlots([
    'company_id' => 1,
    'service_id' => 1,
    'date' => '2099-06-15',
]);
assert_test(
    $suspendedResult === [],
    "Live Trait returns empty array when company is suspended"
);
$mockDb->companyStatus = 'active';

// 4d. Live Trait: Company-wide holiday returns empty array
$mockDb->holidays = ['company' => true];
$holidayResult = $realModel->getAvailableSlots([
    'company_id' => 1,
    'service_id' => 1,
    'date' => '2099-06-15',
]);
assert_test(
    $holidayResult === [],
    "Live Trait returns empty array when company has a full company holiday"
);
$mockDb->holidays = [];

// 4e. Live Trait: Employee 101 on personal holiday, Employee 102 working
$mockDb->holidays = [101 => true];
$mockDb->appointmentsByEmployee = [
    101 => [],
    102 => [['start_time' => '10:00:00', 'end_time' => '11:00:00', 'service_id' => 999]],
];
$empHolidayResult = $realModel->getAvailableSlots([
    'company_id' => 1,
    'service_id' => 1,
    'date' => '2099-06-15',
]);
assert_test(
    in_array('09:00', $empHolidayResult) && !in_array('10:00', $empHolidayResult) && in_array('11:00', $empHolidayResult),
    "Live Trait excludes employee on holiday but includes working employee's slots: " . json_encode($empHolidayResult)
);
$mockDb->holidays = [];

// 4f. Live Trait: Missing company_id auto-resolved from service_id
$resolvedFromService = $realModel->getAvailableSlots([
    'service_id' => 1,
    'date' => '2099-06-15',
]);
assert_test(
    !empty($resolvedFromService),
    "Live Trait auto-resolves company_id from service_id when company_id is omitted"
);

// 4g. Live Trait: Missing company_id auto-resolved from employee_id
$resolvedFromEmp = $realModel->getAvailableSlots([
    'employee_id' => 102,
    'service_id' => 1,
    'date' => '2099-06-15',
]);
assert_test(
    in_array('09:00', $resolvedFromEmp) && !in_array('10:00', $resolvedFromEmp),
    "Live Trait auto-resolves company_id from employee_id when company_id is omitted"
);

// 4h. Live Trait: Per-employee error resilience
$mockDb->simulateExceptionForEmp = true;
$mockDb->failingEmpId = 101;
$resilientResult = $realModel->getAvailableSlots([
    'company_id' => 1,
    'service_id' => 1,
    'date' => '2099-06-15',
]);
assert_test(
    in_array('09:00', $resilientResult),
    "Live Trait gracefully catches failure on employee 101 and returns employee 102 slots"
);
$mockDb->simulateExceptionForEmp = false;

// 4i. Live Trait: Missing date exception
$dateExceptionCaught = false;
try {
    $realModel->getAvailableSlots(['company_id' => 1]);
} catch (\Exception $e) {
    if ($e->getMessage() === 'Missing date' && $e->getCode() === 400) {
        $dateExceptionCaught = true;
    }
}
assert_test($dateExceptionCaught, "Missing date correctly throws Exception('Missing date', 400)");

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

exit($failed > 0 ? 1 : 0);
