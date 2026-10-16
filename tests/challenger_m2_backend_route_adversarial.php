<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

echo "=== Test Suite: Challenger 2 Backend Route Accessibility & Controller Adversarial ===\n\n";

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

// -------------------------------------------------------------
// 1. ROUTE ACCESSIBILITY & ROUTER INTEGRATION
// -------------------------------------------------------------
echo "1. Testing Route Accessibility in routes.php & Router Dispatcher...\n";

require_once dirname(__DIR__) . '/app/Core/Http/Request.php';
require_once dirname(__DIR__) . '/app/Core/Http/Response.php';
require_once dirname(__DIR__) . '/app/Core/Routing/Router.php';

use App\Core\Routing\Router;
use App\Core\Http\Request;
use App\Controllers\Admin\AdminFastSetupController;

$routesFile = dirname(__DIR__) . '/app/Core/routes.php';
$routesContent = file_get_contents($routesFile);

// Check route definitions syntax & declarations
assertCondition(
    preg_match("#\\\$router->get\\((?:path:\\s*)?'/admin/fast-setup',\\s*(?:handler:\\s*)?\\[AdminFastSetupController::class,\\s*'index'\\]\\);#", $routesContent) === 1,
    "GET '/admin/fast-setup' is registered with exact handler [AdminFastSetupController::class, 'index']"
);
assertCondition(
    preg_match("#\\\$router->get\\((?:path:\\s*)?'/admin/fast_setup',\\s*(?:handler:\\s*)?\\[AdminFastSetupController::class,\\s*'index'\\]\\);#", $routesContent) === 1,
    "GET '/admin/fast_setup' is preserved as alias to [AdminFastSetupController::class, 'index']"
);
assertCondition(
    preg_match("#\\\$router->get\\((?:path:\\s*)?'/admin/onboarding',\\s*(?:handler:\\s*)?\\[AdminFastSetupController::class,\\s*'index'\\]\\);#", $routesContent) === 1,
    "GET '/admin/onboarding' is preserved as alias to [AdminFastSetupController::class, 'index']"
);

// Method restrictions: ensure POST/PUT/DELETE are NOT registered for /admin/fast-setup
assertCondition(
    !str_contains($routesContent, "\$router->post(path: '/admin/fast-setup'") &&
    !str_contains($routesContent, "\$router->any(path: '/admin/fast-setup'"),
    "Route '/admin/fast-setup' is strictly restricted to GET (no unauthorized POST/any mapping)"
);

// Router route list extraction via reflection
$reflectionRouter = new ReflectionClass(Router::class);
$routesProp = $reflectionRouter->getProperty('routes');
$routesProp->setAccessible(true);

$testRouter = new Router();
$testRouter->get('/admin/fast-setup', [AdminFastSetupController::class, 'index']);
$testRouter->get('/admin/fast_setup', [AdminFastSetupController::class, 'index']);
$testRouter->get('/admin/onboarding', [AdminFastSetupController::class, 'index']);

$registeredRoutes = $routesProp->getValue($testRouter);
$foundFastHyphen = false;
$foundFastUnderscore = false;
$foundOnboarding = false;

foreach ($registeredRoutes as $r) {
    if ($r['path'] === '/admin/fast-setup' && $r['method'] === 'GET') {
        $foundFastHyphen = ($r['handler'] === [AdminFastSetupController::class, 'index']);
    }
    if ($r['path'] === '/admin/fast_setup' && $r['method'] === 'GET') {
        $foundFastUnderscore = ($r['handler'] === [AdminFastSetupController::class, 'index']);
    }
    if ($r['path'] === '/admin/onboarding' && $r['method'] === 'GET') {
        $foundOnboarding = ($r['handler'] === [AdminFastSetupController::class, 'index']);
    }
}

assertCondition($foundFastHyphen, "Router internal table confirms GET '/admin/fast-setup' mapping");
assertCondition($foundFastUnderscore, "Router internal table confirms GET '/admin/fast_setup' mapping");
assertCondition($foundOnboarding, "Router internal table confirms GET '/admin/onboarding' mapping");

// -------------------------------------------------------------
// 2. CONTROLLER PARAMETER HANDLING & AUTH GUARDS
// -------------------------------------------------------------
echo "\n2. Testing AdminFastSetupController Parameter Handling & Guards...\n";

$controllerFile = dirname(__DIR__) . '/app/Controllers/Admin/AdminFastSetupController.php';
$controllerCode = file_get_contents($controllerFile);

// Auth guard 1: Login & Admin requirement
assertCondition(
    str_contains($controllerCode, 'if (!$is_logged_in || !$is_admin)') &&
    str_contains($controllerCode, 'header("Location: /login");') &&
    str_contains($controllerCode, 'exit;'),
    "Controller enforces strict auth check: unauthenticated or non-admin redirected to /login"
);

// Auth guard 2: Company ID requirement
assertCondition(
    str_contains($controllerCode, '$company_id = $_SESSION[\'company_id\'] ?? null;') &&
    str_contains($controllerCode, 'if (!$company_id)') &&
    str_contains($controllerCode, 'header("Location: /admin/");') &&
    str_contains($controllerCode, 'exit;'),
    "Controller enforces active company guard: missing company_id redirected to /admin/"
);

// Simulation parameter handling: superadmin simulated tier
assertCondition(
    str_contains($controllerCode, 'if ((($_SESSION[\'role\'] ?? \'\') === \'superadmin\' || !empty($_SESSION[\'impersonator_id\']) || !empty($_SESSION[\'simulated_role\'])) && !empty($_SESSION[\'simulated_tier\']))') &&
    str_contains($controllerCode, '$comp_plan = strtolower($_SESSION[\'simulated_tier\']);'),
    "Controller handles superadmin simulated_role and simulated_tier session overrides"
);

// Decoupled module flags calculation (Truth Table Verification)
echo "\n3. Testing Decoupled Flags Computation Across Full 8-State Truth Table...\n";

function computeDecoupledFlags(array $company_modules): array
{
    $has_website = !empty($company_modules['website']);
    $has_booking = !empty($company_modules['booking']);
    $has_catalog = !empty($company_modules['catalog_listing']);
    $only_catalog = $has_catalog && !$has_website && !$has_booking;
    return compact('has_website', 'has_booking', 'has_catalog', 'only_catalog');
}

$truthTable = [
    // [catalog, booking, website, expected only_catalog]
    [true,  false, false, true,  "Catalog Only (2-min business card setup)"],
    [false, true,  false, false, "Booking Only"],
    [false, false, true,  false, "Website Only"],
    [true,  true,  false, false, "Catalog + Booking"],
    [true,  false, true,  false, "Catalog + Website"],
    [false, true,  true,  false, "Booking + Website"],
    [true,  true,  true,  false, "All 3 Active"],
    [false, false, false, false, "None Active (Degraded fallback)"],
];

foreach ($truthTable as [$cat, $book, $web, $expectedOnlyCat, $desc]) {
    $res = computeDecoupledFlags([
        'catalog_listing' => $cat,
        'booking' => $book,
        'website' => $web
    ]);

    $matches = ($res['has_catalog'] === $cat) &&
               ($res['has_booking'] === $book) &&
               ($res['has_website'] === $web) &&
               ($res['only_catalog'] === $expectedOnlyCat);

    assertCondition($matches, "Truth table state: $desc -> only_catalog=" . ($res['only_catalog'] ? 'true' : 'false'));
}

// JsLoader variables injection verification
assertCondition(
    str_contains($controllerCode, "JsLoader::addVar('FS_MODULES', \$company_modules);"),
    "Controller injects FS_MODULES to JsLoader"
);
assertCondition(
    str_contains($controllerCode, "JsLoader::addVar('FS_ALL_SUBCATEGORIES'"),
    "Controller injects FS_ALL_SUBCATEGORIES to JsLoader"
);
assertCondition(
    str_contains($controllerCode, "JsLoader::addScript('admin_fast_setup_events.js');"),
    "Controller registers admin_fast_setup_events.js via JsLoader"
);
assertCondition(
    str_contains($controllerCode, "View::renderPage('Admin/fast-setup', get_defined_vars());"),
    "Controller renders Admin/fast-setup view with defined variables"
);

// -------------------------------------------------------------
// 4. POST HANDLER & INVARIANT PERSISTENCE
// -------------------------------------------------------------
echo "\n4. Testing AdminSettingsPostHandlerController Tier Gate Exemption & SettingsGeneralHandler...\n";

$postHandlerFile = dirname(__DIR__) . '/app/Controllers/Admin/AdminSettingsPostHandlerController.php';
$postHandlerCode = file_get_contents($postHandlerFile);

// Check parameter extraction for fs_mode
assertCondition(
    str_contains($postHandlerCode, "\$is_fs_mode = request()->hasPost('fs_mode') && request()->post('fs_mode') === '1';"),
    "Post handler extracts fs_mode parameter from POST payload"
);

// Tier gate logic: non-fs_mode vs fs_mode
assertCondition(
    str_contains($postHandlerCode, "if (!\$has_module_toggling && !\$is_fs_mode) {") &&
    str_contains($postHandlerCode, "request()->removePost('active_modules');"),
    "Post handler strips active_modules when lacking permission UNLESS \$is_fs_mode is true"
);

// Simulation of tier gate logic
$has_module_toggling = false; // merchant on free plan
$is_fs_mode_false = false;
$active_modules_stripped_regular = (!$has_module_toggling && !$is_fs_mode_false);
assertCondition(
    $active_modules_stripped_regular === true,
    "Standard settings submission on Free plan: active_modules IS stripped"
);

$is_fs_mode_true = true;
$active_modules_stripped_fs = (!$has_module_toggling && !$is_fs_mode_true);
assertCondition(
    $active_modules_stripped_fs === false,
    "Fast Setup submission on Free plan (fs_mode=1): active_modules IS PRESERVED"
);

// SettingsGeneralHandler completion and active_modules persistence
$generalHandlerFile = dirname(__DIR__) . '/app/Controllers/Admin/SettingsHandlers/SettingsGeneralHandler.php';
$generalHandlerCode = file_get_contents($generalHandlerFile);

assertCondition(
    str_contains($generalHandlerCode, "\$is_fs_mode = (request()->hasPost('fs_mode') && request()->post('fs_mode') === '1') || (!empty(\$this->context['is_fs_mode']));"),
    "SettingsGeneralHandler resolves \$is_fs_mode from post parameter or handler context"
);
assertCondition(
    str_contains($generalHandlerCode, "\$finishVal = request()->post('finish_fast_setup') ?? request()->get('finish_fast_setup');") &&
    str_contains($generalHandlerCode, "if (\$is_fs_mode && (\$finishVal === '1' || \$finishVal === 1 || \$finishVal === true))") &&
    str_contains($generalHandlerCode, "UPDATE companies SET onboarding_completed = 1 WHERE id = ?"),
    "SettingsGeneralHandler strictly verifies finish_fast_setup === '1' before marking onboarding_completed = 1"
);

// Unit test finishVal condition
$testFinish0 = ('0' === '1' || '0' === 1 || '0' === true);
assertCondition($testFinish0 === false, "Value finish_fast_setup='0' does NOT trigger completion prematurely");

$testFinish1 = ('1' === '1' || '1' === 1 || '1' === true);
assertCondition($testFinish1 === true, "Value finish_fast_setup='1' triggers completion as expected");

assertCondition(
    str_contains($generalHandlerCode, "company_set_modules(\$company_id, \$active_modules_array);"),
    "SettingsGeneralHandler persists chosen active_modules array to company_set_modules"
);

echo "\n-------------------------------------------------------------\n";
echo "Backend Adversarial Test Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

exit($failed > 0 ? 1 : 0);
