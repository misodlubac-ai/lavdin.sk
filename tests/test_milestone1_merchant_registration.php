<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

echo "=== Test Suite: Milestone 1 - Intent-Based Merchant Registration (R1) ===\n\n";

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

// 1. Slug Generator Unit Tests
echo "1. Testing Company::generateUniqueSlug Transliteration & Logic...\n";
require_once dirname(__DIR__) . '/app/Core/Classes/Database.php';
require_once dirname(__DIR__) . '/app/Models/Company.php';
require_once dirname(__DIR__) . '/app/Core/Helpers/product_modules.php';

// Test Slovak diacritics transliteration
$slug1 = \App\Models\Company::generateUniqueSlug("Kaderníctvo Krása & Štýl");
assertCondition($slug1 === "kadernictvo-krasa-styl", "Accented 'Kaderníctvo Krása & Štýl' produces 'kadernictvo-krasa-styl' (got: $slug1)");

// Test reserved keyword avoidance
$slugAdmin = \App\Models\Company::generateUniqueSlug("Admin");
assertCondition($slugAdmin === "admin-1", "Reserved keyword 'Admin' produces 'admin-1' (got: $slugAdmin)");

$slugWww = \App\Models\Company::generateUniqueSlug("www");
assertCondition($slugWww === "www-1", "Reserved keyword 'www' produces 'www-1' (got: $slugWww)");

$slugApi = \App\Models\Company::generateUniqueSlug("API");
assertCondition($slugApi === "api-1", "Reserved keyword 'API' produces 'api-1' (got: $slugApi)");

// Test spaces and punctuation
$slugPunc = \App\Models\Company::generateUniqueSlug("  Môj Salón - Krása  ");
assertCondition($slugPunc === "moj-salon-krasa", "Whitespace & hyphens trimmed: 'moj-salon-krasa' (got: $slugPunc)");

// Test empty / special characters fallback
$slugEmpty = \App\Models\Company::generateUniqueSlug("!@#$%^&*()");
assertCondition($slugEmpty === "podnik", "Non-alphanumeric only input falls back to 'podnik' (got: $slugEmpty)");

// Test database collision handling via mock Database
echo "\n2. Testing Company::generateUniqueSlug Database Collision Resolution...\n";
class MockDatabase extends \App\Core\Classes\Database
{
    private array $existingSubdomains;

    public function __construct(array $existingSubdomains)
    {
        $this->existingSubdomains = $existingSubdomains;
    }

    public function fetchRow(string $query, array $params = []): ?array
    {
        $subdomain = $params[0] ?? '';
        if (in_array($subdomain, $this->existingSubdomains, true)) {
            return ['id' => 123, 'subdomain' => $subdomain];
        }
        return null;
    }
}

$mockDb1 = new MockDatabase(['test-salon']);
$slugCol1 = \App\Models\Company::generateUniqueSlug("Test Salon", $mockDb1);
assertCondition($slugCol1 === "test-salon-2", "Existing 'test-salon' collision advances to 'test-salon-2' (got: $slugCol1)");

$mockDb2 = new MockDatabase(['test-salon', 'test-salon-2']);
$slugCol2 = \App\Models\Company::generateUniqueSlug("Test Salon", $mockDb2);
assertCondition($slugCol2 === "test-salon-3", "Existing 'test-salon' and 'test-salon-2' advances to 'test-salon-3' (got: $slugCol2)");

$mockDbAdmin = new MockDatabase(['admin-1']);
$slugColAdmin = \App\Models\Company::generateUniqueSlug("Admin", $mockDbAdmin);
assertCondition($slugColAdmin === "admin-2", "Reserved keyword 'Admin' with existing 'admin-1' advances to 'admin-2' (got: $slugColAdmin)");

// 3. Company::register Requirement Validation
echo "\n3. Testing Company::register Conditional Subdomain & Active Modules Validation...\n";
class RegistrationMockDb extends \App\Core\Classes\Database
{
    public function __construct()
    {
    }
    public function fetchRow(string $query, array $params = []): ?array
    {
        return null;
    }
}

$regDb = new RegistrationMockDb();
$companyModel = new \App\Models\Company($regDb);

// A: Website active + empty subdomain => MUST fail with subdomain required error
$resWebReq = $companyModel->register([
    'name' => 'Krása Salón',
    'email' => 'test@example.com',
    'password' => 'Password123!',
    'subdomain' => '',
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 1',
    'city' => 'Bratislava',
    'zip' => '81101',
    'phone' => '+421900123456',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => true],
]);
assertCondition($resWebReq['success'] === false && str_contains($resWebReq['error'], "subdomain"), "Company::register requires subdomain when website module is active");

// B: Website inactive + empty subdomain => auto-generates slug and proceeds past subdomain check
$resWebOpt = $companyModel->register([
    'name' => 'Krása Salón',
    'email' => 'invalid-email-format', // intentionally invalid email to catch at email validation step after slug auto-generation
    'password' => 'Password123!',
    'subdomain' => '',
    'firstname' => 'Ján',
    'lastname' => 'Novák',
    'street' => 'Hlavná 1',
    'city' => 'Bratislava',
    'zip' => '81101',
    'phone' => '+421900123456',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false],
]);
assertCondition($resWebOpt['success'] === false && str_contains($resWebOpt['error'], "email"), "Company::register auto-generates slug when website is inactive and proceeds past subdomain check");

// 4. View Structure & Intent Checkboxes
echo "\n4. Testing app/Views/Auth/register.php View Elements...\n";
$viewContent = file_get_contents(dirname(__DIR__) . '/app/Views/Auth/register.php');

assertCondition(str_contains($viewContent, 'id="intent_catalog"'), "register.php contains #intent_catalog");
assertCondition(str_contains($viewContent, 'name="active_modules[catalog_listing]"'), "register.php contains name='active_modules[catalog_listing]'");
assertCondition(str_contains($viewContent, 'id="intent_booking"'), "register.php contains #intent_booking");
assertCondition(str_contains($viewContent, 'name="active_modules[booking]"'), "register.php contains name='active_modules[booking]'");
assertCondition(str_contains($viewContent, 'id="intent_website"'), "register.php contains #intent_website");
assertCondition(str_contains($viewContent, 'name="active_modules[website]"'), "register.php contains name='active_modules[website]'");
assertCondition(str_contains($viewContent, 'id="subdomain_required_star"'), "register.php contains #subdomain_required_star indicator");
assertCondition(str_contains($viewContent, 'id="subdomain_help"'), "register.php contains #subdomain_help helper text");

// 5. Stylesheet Integration
echo "\n5. Testing assets/css/pages/auth_register.css Styling Rules...\n";
$cssContent = file_get_contents(dirname(__DIR__) . '/assets/css/pages/auth_register.css');
assertCondition(str_contains($cssContent, '.product-intent-card'), "auth_register.css defines .product-intent-card");
assertCondition(str_contains($cssContent, '.product-intent-checkbox'), "auth_register.css defines .product-intent-checkbox");
assertCondition(str_contains($cssContent, ':has(input[type="checkbox"]:checked)'), "auth_register.css defines active checked card styling");

// 6. JavaScript Wizard Module Validation
echo "\n6. Testing assets/js/modules/auth/registration_wizard.js Logic...\n";
$jsContent = file_get_contents(dirname(__DIR__) . '/assets/js/modules/auth/registration_wizard.js');

assertCondition(str_contains($jsContent, 'intent_catalog') && str_contains($jsContent, 'intent_booking') && str_contains($jsContent, 'intent_website'), "registration_wizard.js inspects all 3 intent checkboxes");
assertCondition(str_contains($jsContent, 'updateSubdomainRequirement'), "registration_wizard.js implements updateSubdomainRequirement function");
assertCondition(str_contains($jsContent, 'domainEl.setAttribute("required", "required")'), "registration_wizard.js dynamically sets required when website is active");
assertCondition(str_contains($jsContent, 'domainEl.removeAttribute("required")'), "registration_wizard.js dynamically removes required when website is inactive");
assertCondition(str_contains($jsContent, 'active_modules:'), "registration_wizard.js serializes active_modules in POST payload");
assertCondition(str_contains($jsContent, 'target.dataset.asyncInvalid = "false"'), "registration_wizard.js resets asyncInvalid when domain is empty and optional");

// 7. Controllers Integration
echo "\n7. Testing Controllers Integration (ApiAuthController & AuthAuthController)...\n";
$apiAuthContent = file_get_contents(dirname(__DIR__) . '/app/Controllers/Api/ApiAuthController.php');
assertCondition(str_contains($apiAuthContent, "'active_modules' => \$input['active_modules'] ?? null"), "ApiAuthController extracts active_modules and includes in \$compData");

require_once dirname(__DIR__) . '/app/Controllers/Auth/AuthController.php';
$authReflection = new ReflectionClass(\App\Controllers\Auth\AuthController::class);
assertCondition($authReflection->hasMethod('register'), "AuthAuthController defines public method register(array \$data = [])");

$authAuthContent = file_get_contents(dirname(__DIR__) . '/app/Controllers/Auth/AuthController.php');
assertCondition(str_contains($authAuthContent, "'active_modules' => \$data['active_modules']"), "AuthAuthController::register extracts and passes active_modules");

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
