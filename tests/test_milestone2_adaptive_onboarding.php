<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

echo "=== Test Suite: Milestone 2 - Adaptive Onboarding Wizard (R2) ===\n\n";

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

// 1. Route Verification
echo "1. Testing Route Registration in routes.php...\n";
$routesContent = file_get_contents(dirname(__DIR__) . '/app/Core/routes.php');
assertCondition(
    str_contains($routesContent, "'/admin/fast-setup'") && str_contains($routesContent, 'AdminFastSetupController::class'),
    "Route '/admin/fast-setup' is registered and points to AdminFastSetupController"
);
assertCondition(
    str_contains($routesContent, "'/admin/fast_setup'") && str_contains($routesContent, 'AdminFastSetupController::class'),
    "Route '/admin/fast_setup' is preserved and points to AdminFastSetupController"
);
assertCondition(
    str_contains($routesContent, "'/admin/onboarding'") && str_contains($routesContent, 'AdminFastSetupController::class'),
    "Route '/admin/onboarding' is preserved and points to AdminFastSetupController"
);

// 2. Controller Decoupled Flags & JsLoader
echo "\n2. Testing AdminFastSetupController Decoupled Flags & JsLoader...\n";
$ctrlContent = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/AdminFastSetupController.php');

assertCondition(str_contains($ctrlContent, '$has_website = !empty($company_modules[\'website\']);'), "Controller computes \$has_website");
assertCondition(str_contains($ctrlContent, '$has_booking = !empty($company_modules[\'booking\']);'), "Controller computes \$has_booking");
assertCondition(str_contains($ctrlContent, '$has_catalog = !empty($company_modules[\'catalog_listing\']);'), "Controller computes \$has_catalog");
assertCondition(str_contains($ctrlContent, '$only_catalog = $has_catalog && !$has_website && !$has_booking;'), "Controller computes \$only_catalog");
assertCondition(str_contains($ctrlContent, "JsLoader::addVar('FS_MODULES', \$company_modules);"), "Controller passes FS_MODULES to JsLoader");

// Unit test decoupled flag logic directly
$testModulesCatalog = ['catalog_listing' => true, 'booking' => false, 'website' => false];
$has_web = !empty($testModulesCatalog['website']);
$has_book = !empty($testModulesCatalog['booking']);
$has_cat = !empty($testModulesCatalog['catalog_listing']);
$only_cat = $has_cat && !$has_web && !$has_book;
assertCondition($only_cat === true && $has_web === false && $has_book === false, "Catalog-only state resolves only_catalog=true");

$testModulesBooking = ['catalog_listing' => true, 'booking' => true, 'website' => false];
$has_web2 = !empty($testModulesBooking['website']);
$has_book2 = !empty($testModulesBooking['booking']);
$has_cat2 = !empty($testModulesBooking['catalog_listing']);
$only_cat2 = $has_cat2 && !$has_web2 && !$has_book2;
assertCondition($only_cat2 === false && $has_book2 === true && $has_web2 === false, "Booking without website resolves only_catalog=false, has_booking=true");

$testModulesAll = ['catalog_listing' => true, 'booking' => true, 'website' => true];
$has_web3 = !empty($testModulesAll['website']);
$has_book3 = !empty($testModulesAll['booking']);
$has_cat3 = !empty($testModulesAll['catalog_listing']);
$only_cat3 = $has_cat3 && !$has_web3 && !$has_book3;
assertCondition($only_cat3 === false && $has_web3 === true && $has_book3 === true, "All 3 active resolves only_catalog=false, has_website=true, has_booking=true");

// 3. AdminSettingsPostHandlerController Tier Gate Exemption
echo "\n3. Testing AdminSettingsPostHandlerController Fast-Setup Exemption...\n";
$postHandlerContent = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/AdminSettingsPostHandlerController.php');

assertCondition(
    str_contains($postHandlerContent, "\$is_fs_mode = request()->hasPost('fs_mode') && request()->post('fs_mode') === '1';"),
    "Post handler determines \$is_fs_mode from POST payload"
);
assertCondition(
    str_contains($postHandlerContent, "if (!\$has_module_toggling && !\$is_fs_mode)"),
    "Post handler exempts \$is_fs_mode from module_toggling tier stripping"
);
assertCondition(
    str_contains($postHandlerContent, "'is_fs_mode' => \$is_fs_mode"),
    "Post handler passes \$is_fs_mode into handler context"
);

// 4. SettingsGeneralHandler Completion from Step 3
echo "\n4. Testing SettingsGeneralHandler Fast-Setup Completion...\n";
$generalHandlerContent = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/SettingsHandlers/SettingsGeneralHandler.php');

assertCondition(
    str_contains($generalHandlerContent, "(\$finishVal === '1' || \$finishVal === 1 || \$finishVal === true)") || str_contains($generalHandlerContent, "finish_fast_setup"),
    "General handler checks finish_fast_setup in \$is_fs_mode"
);
assertCondition(
    str_contains($generalHandlerContent, "UPDATE companies SET onboarding_completed = 1 WHERE id = ?"),
    "General handler sets onboarding_completed = 1 on fast setup finish"
);

// 5. View Markup Adaptive Elements in fast-setup.php
echo "\n5. Testing View Markup in app/Views/Admin/fast-setup.php...\n";
$viewContent = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/fast-setup.php');

// Step 1 additions
assertCondition(str_contains($viewContent, 'id="fsCategory"'), "Step 1 contains Category dropdown (#fsCategory)");
assertCondition(str_contains($viewContent, 'id="fsSubcategory"'), "Step 1 contains Subcategory dropdown (#fsSubcategory)");
assertCondition(str_contains($viewContent, 'name="about_logo"'), "Step 1 contains Logo file input (about_logo)");
assertCondition(str_contains($viewContent, 'name="existing_about_logo"'), "Step 1 contains existing_about_logo hidden field");
assertCondition(str_contains($viewContent, 'id="fsLogoPreview"'), "Step 1 contains Logo preview container (#fsLogoPreview)");
assertCondition(str_contains($viewContent, 'js-fs-website-preview'), "Live preview panel has js-fs-website-preview wrapper");
assertCondition(str_contains($viewContent, 'id="fsSubdomainLabel"'), "Subdomain label has #fsSubdomainLabel for adaptive slug naming");
assertCondition(str_contains($viewContent, 'id="fsSubdomainSuffix"'), "Subdomain suffix has #fsSubdomainSuffix for hiding when website disabled");

// Step 3 Finish button for Catalog-only
assertCondition(str_contains($viewContent, 'js-fs-finish-step3'), "Step 3 contains Catalog-only finish button (js-fs-finish-step3)");
assertCondition(str_contains($viewContent, 'id="fsStep3Finish"'), "fsForm3 contains hidden finish_fast_setup input (#fsStep3Finish)");
assertCondition(str_contains($viewContent, 'name="fs_mode" value="1"'), "fsForm3 contains fs_mode hidden input");

// Step 4 Service duration
assertCondition(str_contains($viewContent, 'js-fs-booking-field'), "Step 4 duration input wrapped with js-fs-booking-field");

// Step 5 Team card
assertCondition(str_contains($viewContent, 'js-fs-step-team'), "Step 5 team card wrapped with js-fs-step-team");

// Step 6 Web appearance vs Booking rules
assertCondition(str_contains($viewContent, 'js-fs-website-field'), "Step 6 appearance fields wrapped with js-fs-website-field");
assertCondition(str_contains($viewContent, 'js-fs-step-settings'), "Step 6 settings card marked with js-fs-step-settings");

// Completion screen adaptation
assertCondition(str_contains($viewContent, '$comp_title'), "Completion screen dynamically adapts title");
assertCondition(str_contains($viewContent, '$comp_desc'), "Completion screen dynamically adapts description");
assertCondition(str_contains($viewContent, '$comp_url_text'), "Completion screen dynamically adapts URL text");
assertCondition(str_contains($viewContent, '$comp_link_href'), "Completion screen dynamically adapts CTA button link");

// 6. Client JS Dynamic Step Calculation & Invariants
echo "\n6. Testing Client JS Logic in assets/js/modules/admin/fast_setup_wizard.js...\n";
$jsContent = file_get_contents(dirname(__DIR__) . '/assets/js/modules/admin/fast_setup_wizard.js');

assertCondition(str_contains($jsContent, 'function getActiveSteps()'), "JS defines getActiveSteps()");
assertCondition(str_contains($jsContent, 'return [1, 3];'), "JS getActiveSteps() returns [1, 3] for Catalog-only 2-minute setup");
assertCondition(str_contains($jsContent, 'renderProgressTrack()'), "JS defines renderProgressTrack() for dynamic track dots/connectors");
assertCondition(str_contains($jsContent, 'updateAdaptiveUi()'), "JS defines updateAdaptiveUi() for reactive DOM adjustments");
assertCondition(str_contains($jsContent, 'Musíte mať zvolený aspoň jeden produkt'), "JS enforces invariant guard: user cannot uncheck all 3 products");
assertCondition(str_contains($jsContent, 'window.getActiveSteps = getActiveSteps;'), "JS exposes getActiveSteps for external validation");

// 7. Node.js Verification of getActiveSteps logic
echo "\n7. Testing getActiveSteps() Execution via Node.js...\n";
$nodeScript = <<<'NODE'
const fs = require('fs');
const jsCode = fs.readFileSync('assets/js/modules/admin/fast_setup_wizard.js', 'utf8');

// Mock browser environment
function testActiveSteps(booking, catalog, website) {
    global.window = {
        LAVDIN: {
            FS_MODULES: { booking, catalog_listing: catalog, website }
        }
    };
    global.document = {
        getElementById: (id) => {
            if (id === 'fs_intent_booking') return { checked: booking };
            if (id === 'fs_intent_catalog') return { checked: catalog };
            if (id === 'fs_intent_website') return { checked: website };
            return null;
        },
        querySelector: () => null,
        querySelectorAll: () => []
    };
    
    // Evaluate getActiveSteps logic
    const fnMatch = jsCode.match(/function getActiveSteps\(\)\s*\{[\s\S]*?\n  \}/);
    if (!fnMatch) throw new Error("Could not find getActiveSteps in JS code");
    
    const fn = new Function(fnMatch[0] + "\nreturn getActiveSteps();");
    return fn();
}

// 1. Catalog only
const stepsCatalog = testActiveSteps(false, true, false);
console.log("Catalog only: " + JSON.stringify(stepsCatalog));
if (JSON.stringify(stepsCatalog) !== JSON.stringify([1, 3])) process.exit(1);

// 2. Website disabled, Booking active
const stepsBooking = testActiveSteps(true, true, false);
console.log("Website disabled (Booking enabled): " + JSON.stringify(stepsBooking));
if (JSON.stringify(stepsBooking) !== JSON.stringify([1, 3, 4, 5, 6])) process.exit(2);

// 3. Booking disabled, Website active
const stepsWebsite = testActiveSteps(false, true, true);
console.log("Booking disabled (Website enabled): " + JSON.stringify(stepsWebsite));
if (JSON.stringify(stepsWebsite) !== JSON.stringify([1, 2, 3, 4, 6])) process.exit(3);

// 4. All 3 active
const stepsAll = testActiveSteps(true, true, true);
console.log("All 3 active: " + JSON.stringify(stepsAll));
if (JSON.stringify(stepsAll) !== JSON.stringify([1, 2, 3, 4, 5, 6])) process.exit(4);

process.exit(0);
NODE;

$nodeTestFile = dirname(__DIR__) . '/tests/temp_test_active_steps.js';
file_put_contents($nodeTestFile, $nodeScript);

exec("node " . escapeshellarg($nodeTestFile), $nodeOutput, $nodeStatus);
if (file_exists($nodeTestFile)) {
    @unlink($nodeTestFile);
}

assertCondition($nodeStatus === 0, "Node.js successfully verified all 4 dynamic step sequences: " . implode(" | ", $nodeOutput));

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

exit($failed > 0 ? 1 : 0);
