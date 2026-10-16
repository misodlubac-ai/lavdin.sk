<?php

declare(strict_types=1);

define('IN_LAVDIN', true);

if (!function_exists('env')) {
    function env(string $key, $default = null): mixed
    {
        return $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
}

require_once __DIR__ . '/../app/Core/Classes/JsLoader.php';

use App\Core\Classes\JsLoader;

echo "1. Baseline Unfiltered Preloads Test...\n";
$preloads = JsLoader::renderPreloads();
echo "Preloads baseline length: " . strlen($preloads) . "\n";
assert(strlen($preloads) > 0, "Preloads should not be empty");

echo "2. Baseline Unfiltered Main Render Test...\n";
$main = JsLoader::render('main');
echo "Main baseline length: " . strlen($main) . "\n";
assert(strlen($main) > 0, "Main should not be empty");

echo "3. Testing with is_landing_page = true...\n";
JsLoader::reset();
$GLOBALS['is_landing_page'] = true;
$preloads = JsLoader::renderPreloads();
echo "Preloads landing length: " . strlen($preloads) . "\n";
$main = JsLoader::render('main');
echo "Main landing length: " . strlen($main) . "\n";

echo "4. Testing with is_katalog_page = true...\n";
JsLoader::reset();
$GLOBALS['is_katalog_page'] = true;
$preloads = JsLoader::renderPreloads();
echo "Preloads katalog length: " . strlen($preloads) . "\n";
$main = JsLoader::render('main');
echo "Main katalog length: " . strlen($main) . "\n";

echo "5. Testing with is_logged_in = true and role = company_admin...\n";
JsLoader::reset();
$GLOBALS['is_logged_in'] = true;
$GLOBALS['role'] = 'company_admin';
$preloads = JsLoader::renderPreloads();
echo "Preloads admin length: " . strlen($preloads) . "\n";
$main = JsLoader::render('main');
echo "Main admin length: " . strlen($main) . "\n";

echo "6. Testing with role = superadmin...\n";
JsLoader::reset();
$GLOBALS['is_logged_in'] = true;
$GLOBALS['role'] = 'superadmin';
$preloads = JsLoader::renderPreloads();
echo "Preloads superadmin length: " . strlen($preloads) . "\n";
$main = JsLoader::render('main');
echo "Main superadmin length: " . strlen($main) . "\n";

echo "7. Testing with role = employee...\n";
JsLoader::reset();
$GLOBALS['is_logged_in'] = true;
$GLOBALS['role'] = 'employee';
$preloads = JsLoader::renderPreloads();
echo "Preloads employee length: " . strlen($preloads) . "\n";
$main = JsLoader::render('main');
echo "Main employee length: " . strlen($main) . "\n";

echo "8. Testing with role = user...\n";
JsLoader::reset();
$GLOBALS['is_logged_in'] = true;
$GLOBALS['role'] = 'user';
$preloads = JsLoader::renderPreloads();
echo "Preloads user length: " . strlen($preloads) . "\n";
$main = JsLoader::render('main');
echo "Main user length: " . strlen($main) . "\n";

echo "9. Testing with is_tenant_page = true...\n";
JsLoader::reset();
$GLOBALS['is_tenant_page'] = true;
$preloads = JsLoader::renderPreloads();
echo "Preloads tenant length: " . strlen($preloads) . "\n";
$main = JsLoader::render('main');
echo "Main tenant length: " . strlen($main) . "\n";

echo "ALL JS LOADER TESTS PASSED SUCCESSFULLY!\n";

echo "10. Testing TENANT_SCRIPTS, aliases, and helper methods...\n";
assert(is_array(JsLoader::TENANT_SCRIPTS), "TENANT_SCRIPTS must be an array");
assert(JsLoader::TENANT_SCRIPTS === ['core/core.js', 'public/lavdin_reviews.js', 'tenant/custom_landing.js'], "TENANT_SCRIPTS items mismatch");
assert(JsLoader::TENANT_PAGE_SCRIPTS === JsLoader::TENANT_SCRIPTS, "TENANT_PAGE_SCRIPTS alias must match TENANT_SCRIPTS");
assert(JsLoader::TENANT === JsLoader::TENANT_SCRIPTS, "TENANT alias must match TENANT_SCRIPTS");
assert(JsLoader::TENANT_PAGE === JsLoader::TENANT_SCRIPTS, "TENANT_PAGE alias must match TENANT_SCRIPTS");
assert(JsLoader::BOOKING === JsLoader::BOOKING_SCRIPTS, "BOOKING alias must match BOOKING_SCRIPTS");
assert(JsLoader::BOOKING_PAGE_SCRIPTS === JsLoader::BOOKING_SCRIPTS, "BOOKING_PAGE_SCRIPTS alias must match BOOKING_SCRIPTS");
assert(JsLoader::PUBLIC_PAGE_SCRIPTS === JsLoader::PUBLIC_SCRIPTS, "PUBLIC_PAGE_SCRIPTS alias must match PUBLIC_SCRIPTS");
assert(JsLoader::getTenantScripts() === JsLoader::TENANT_SCRIPTS, "getTenantScripts() must match TENANT_SCRIPTS");
assert(JsLoader::getTenantPageScripts() === JsLoader::TENANT_SCRIPTS, "getTenantPageScripts() must match TENANT_SCRIPTS");

// Test addTenantScripts() outputs scripts in renderLateScripts()
JsLoader::reset();
JsLoader::addTenantScripts();
$lateScripts = JsLoader::renderLateScripts();
assert(str_contains($lateScripts, 'core.js'), "Late scripts must contain core.js");
assert(str_contains($lateScripts, 'lavdin_reviews.js'), "Late scripts must contain lavdin_reviews.js");
assert(str_contains($lateScripts, 'custom_landing.js'), "Late scripts must contain custom_landing.js");

// Test addTenantPageScripts() outputs scripts in renderLateScripts()
JsLoader::reset();
JsLoader::addTenantPageScripts();
$latePageScripts = JsLoader::renderLateScripts();
assert(str_contains($latePageScripts, 'core.js'), "addTenantPageScripts must contain core.js");
assert(str_contains($latePageScripts, 'lavdin_reviews.js'), "addTenantPageScripts must contain lavdin_reviews.js");
assert(str_contains($latePageScripts, 'custom_landing.js'), "addTenantPageScripts must contain custom_landing.js");

// Test clean tenant page bundle resolution and preloading
JsLoader::reset();
unset($GLOBALS['is_landing_page'], $GLOBALS['is_katalog_page'], $GLOBALS['is_logged_in'], $GLOBALS['role']);
$GLOBALS['is_tenant_page'] = true;
$tenantPreloads = JsLoader::renderPreloads();
assert(str_contains($tenantPreloads, 'state_tenant'), "Tenant page preloads should preload state_tenant bundle");
$tenantMain = JsLoader::render('main');
assert(str_contains($tenantMain, 'state_tenant'), "Tenant page main render should contain state_tenant bundle");

echo "ALL TENANT_SCRIPTS TESTS PASSED SUCCESSFULLY!\n";
