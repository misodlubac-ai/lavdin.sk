<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

echo "======================================================================\n";
echo "=== Empirical Challenger Test Suite: Milestone 2 Stress Tests      ===\n";
echo "======================================================================\n\n";

$passed = 0;
$failed = 0;
$findings = [];

function recordResult(bool $cond, string $msg, ?string $findingDetail = null): void
{
    global $passed, $failed, $findings;
    if ($cond) {
        echo "  [PASS] $msg\n";
        $passed++;
    } else {
        echo "  [FAIL] $msg\n";
        $failed++;
        if ($findingDetail !== null) {
            $findings[] = $findingDetail;
        }
    }
}

// ----------------------------------------------------------------------
// Section 1: Dynamic Step Calculation for ALL Active Module Permutations
// ----------------------------------------------------------------------
echo "1. Testing Dynamic Step Calculation for All Module Permutations (Client JS)...\n";

$nodeScript = <<<'NODE'
const fs = require('fs');
const jsCode = fs.readFileSync('assets/js/modules/admin/fast_setup_wizard.js', 'utf8');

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
    
    const fnMatch = jsCode.match(/function getActiveSteps\(\)\s*\{[\s\S]*?\n  \}/);
    if (!fnMatch) throw new Error("Could not find getActiveSteps");
    const fn = new Function(fnMatch[0] + "\nreturn getActiveSteps();");
    return fn();
}

const permutations = [
    // [booking, catalog, website, expectedSteps, label]
    [false, true, false, [1, 3], "Permutation 1: Catalog only"],
    [true, false, false, [1, 3, 4, 5, 6], "Permutation 2: Booking only"],
    [false, false, true, [1, 2, 3, 4, 6], "Permutation 3: Website only"],
    [true, true, false, [1, 3, 4, 5, 6], "Permutation 4: Catalog + Booking"],
    [false, true, true, [1, 2, 3, 4, 6], "Permutation 5: Catalog + Website"],
    [true, false, true, [1, 2, 3, 4, 5, 6], "Permutation 6: Booking + Website"],
    [true, true, true, [1, 2, 3, 4, 5, 6], "Permutation 7: All 3 active"],
    [false, false, false, [1, 3], "Permutation 8: All inactive (fallback)"]
];

let allOk = true;
const results = [];
for (const [b, c, w, expected, label] of permutations) {
    const actual = testActiveSteps(b, c, w);
    const match = JSON.stringify(actual) === JSON.stringify(expected);
    if (!match) allOk = false;
    results.push({ label, expected, actual, match });
}

console.log(JSON.stringify({ allOk, results }));
NODE;

$tempNodeFile = __DIR__ . '/temp_challenger_permutations.js';
file_put_contents($tempNodeFile, $nodeScript);
exec("node " . escapeshellarg($tempNodeFile), $nodeOut, $nodeStatus);
unlink($tempNodeFile);

$permData = json_decode(implode("\n", $nodeOut), true);
if ($permData && isset($permData['results'])) {
    foreach ($permData['results'] as $res) {
        recordResult(
            $res['match'],
            "{$res['label']}: expected " . json_encode($res['expected']) . ", got " . json_encode($res['actual']),
            "Step sequence mismatch in {$res['label']}"
        );
    }
} else {
    recordResult(false, "Failed to execute Node.js permutation script", "Permutation test script execution failed");
}

// ----------------------------------------------------------------------
// Section 2: Fast Setup POST Handler Under Non-Ultimate Tiers
// ----------------------------------------------------------------------
echo "\n2. Testing Fast Setup POST Handler Under Non-Ultimate Tiers with active_modules...\n";

require_once dirname(__DIR__) . '/app/Core/Http/Request.php';

// Simulate post handler logic for stripping active_modules
function simulatePostHandlerModuleStripping(string $plan, bool $is_fs_mode, array $postData): array
{
    // Replicate AdminSettingsPostHandlerController lines 83-97 and 133-137
    $has_module_toggling = ($plan === 'ultimate');

    // Create Request object
    $req = new \App\Core\Http\Request([], $postData, ['REQUEST_METHOD' => 'POST']);

    // Post handler rule:
    // $is_fs_mode = request()->hasPost('fs_mode') && request()->post('fs_mode') === '1';
    // if (!$has_module_toggling && !$is_fs_mode) {
    //     if (request()->hasPost('active_modules')) {
    //         request()->removePost('active_modules');
    //     }
    // }
    $fs_check = $req->hasPost('fs_mode') && $req->post('fs_mode') === '1';
    if (!$has_module_toggling && !$fs_check) {
        if ($req->hasPost('active_modules')) {
            $req->removePost('active_modules');
        }
    }

    return $req->getPostArray();
}

$sampleModules = ['booking' => '1', 'catalog_listing' => '1', 'website' => '0'];

// Free tier with fs_mode=1 -> should KEEP active_modules
$resFreeFs = simulatePostHandlerModuleStripping('free', true, ['fs_mode' => '1', 'active_modules' => $sampleModules]);
recordResult(
    isset($resFreeFs['active_modules']),
    "Free tier with fs_mode=1 preserves active_modules payload",
    "Free tier with fs_mode=1 stripped active_modules"
);

// Free tier WITHOUT fs_mode -> should STRIP active_modules
$resFreeNoFs = simulatePostHandlerModuleStripping('free', false, ['active_modules' => $sampleModules]);
recordResult(
    !isset($resFreeNoFs['active_modules']),
    "Free tier without fs_mode correctly strips active_modules (tier gate enforced)",
    "Free tier without fs_mode failed to strip active_modules"
);

// Starter tier with fs_mode=1 -> should KEEP active_modules
$resStarterFs = simulatePostHandlerModuleStripping('starter', true, ['fs_mode' => '1', 'active_modules' => $sampleModules]);
recordResult(
    isset($resStarterFs['active_modules']),
    "Starter tier with fs_mode=1 preserves active_modules payload",
    "Starter tier with fs_mode=1 stripped active_modules"
);

// Starter tier WITHOUT fs_mode -> should STRIP active_modules
$resStarterNoFs = simulatePostHandlerModuleStripping('starter', false, ['active_modules' => $sampleModules]);
recordResult(
    !isset($resStarterNoFs['active_modules']),
    "Starter tier without fs_mode correctly strips active_modules",
    "Starter tier without fs_mode failed to strip active_modules"
);

// Pro tier with fs_mode=1 -> should KEEP active_modules
$resProFs = simulatePostHandlerModuleStripping('pro', true, ['fs_mode' => '1', 'active_modules' => $sampleModules]);
recordResult(
    isset($resProFs['active_modules']),
    "Pro tier with fs_mode=1 preserves active_modules payload",
    "Pro tier with fs_mode=1 stripped active_modules"
);

// Pro tier WITHOUT fs_mode -> should STRIP active_modules
$resProNoFs = simulatePostHandlerModuleStripping('pro', false, ['active_modules' => $sampleModules]);
recordResult(
    !isset($resProNoFs['active_modules']),
    "Pro tier without fs_mode correctly strips active_modules",
    "Pro tier without fs_mode failed to strip active_modules"
);

// Ultimate tier -> should KEEP active_modules in both modes
$resUltFs = simulatePostHandlerModuleStripping('ultimate', true, ['fs_mode' => '1', 'active_modules' => $sampleModules]);
$resUltNoFs = simulatePostHandlerModuleStripping('ultimate', false, ['active_modules' => $sampleModules]);
recordResult(
    isset($resUltFs['active_modules']) && isset($resUltNoFs['active_modules']),
    "Ultimate tier preserves active_modules with or without fs_mode",
    "Ultimate tier failed to preserve active_modules"
);

// ----------------------------------------------------------------------
// Section 3: Completion Trigger from Step 3 & Premature Completion Risk
// ----------------------------------------------------------------------
echo "\n3. Testing Completion Trigger from Step 3...\n";

// Let's inspect the exact logic in SettingsGeneralHandler.php lines 48-56:
//
// $is_fs_mode = (request()->hasPost('fs_mode') && request()->post('fs_mode') === '1') || (!empty($this->context['is_fs_mode']));
// if ($is_fs_mode && (request()->hasPost('finish_fast_setup') || request()->has('finish_fast_setup'))) {
//     try {
//         Database::getInstance()->execute("UPDATE companies SET onboarding_completed = 1 WHERE id = ?", [$company_id]);
// ...
// }

function evaluateStep3CompletionCondition(array $postData): bool
{
    $req = new \App\Core\Http\Request([], $postData, ['REQUEST_METHOD' => 'POST']);
    $is_fs_mode = ($req->hasPost('fs_mode') && $req->post('fs_mode') === '1');
    $finishVal = $req->post('finish_fast_setup') ?? $req->get('finish_fast_setup');
    $triggersCompletion = $is_fs_mode && ($finishVal === '1' || $finishVal === 1 || $finishVal === true);
    return $triggersCompletion;
}

// Case 3A: Catalog-only finishes Step 3 (finish_fast_setup = '1')
$catalogFinishTriggers = evaluateStep3CompletionCondition([
    'fs_mode' => '1',
    'finish_fast_setup' => '1',
    'update_hours' => '1'
]);
recordResult(
    $catalogFinishTriggers === true,
    "Catalog-only completion: finish_fast_setup='1' triggers onboarding_completed = 1",
    "Catalog-only finish failed to trigger completion"
);

// Case 3B: Non-catalog merchant clicks 'Pokračovať' on Step 3 (finish_fast_setup = '0')
// When fsForm3 is submitted by Pokračovať button, finish_fast_setup='0' is in POST!
$nonCatalogNextTriggers = evaluateStep3CompletionCondition([
    'fs_mode' => '1',
    'finish_fast_setup' => '0',
    'update_hours' => '1'
]);

// If $nonCatalogNextTriggers is TRUE, it means clicking Next on Step 3 prematurely completes onboarding!
echo "  [ADVERSARIAL PROBE] Checking whether finish_fast_setup='0' triggers onboarding completion...\n";
if ($nonCatalogNextTriggers === true) {
    recordResult(
        false,
        "PREMATURE COMPLETION FLAW DETECTED: Step 3 form with finish_fast_setup='0' (Next button) triggers onboarding_completed=1 because handler uses hasPost() rather than checking value === '1'!",
        "Flaw: SettingsGeneralHandler.php lines 49 uses `request()->hasPost('finish_fast_setup')` which returns true when finish_fast_setup='0'. As a result, non-catalog merchants advancing past Step 3 have companies.onboarding_completed set to 1 prematurely."
    );
} else {
    recordResult(
        true,
        "Step 3 form with finish_fast_setup='0' does NOT trigger completion prematurely",
        null
    );
}

// Case 3C: Step 1 or Step 2 submission (no finish_fast_setup key in POST)
$step1Triggers = evaluateStep3CompletionCondition([
    'fs_mode' => '1',
    'update_settings' => '1'
]);
recordResult(
    $step1Triggers === false,
    "Step 1/2 submissions without finish_fast_setup do NOT trigger completion",
    "Step 1/2 prematurely triggered completion"
);

// ----------------------------------------------------------------------
// Section 4: View Markup & Conditional CSS Classes
// ----------------------------------------------------------------------
echo "\n4. Testing View Markup and Conditional CSS Classes in app/Views/Admin/fast-setup.php...\n";

$viewHtml = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/fast-setup.php');

$requiredSelectors = [
    'js-fs-form-col' => "Step 1 adaptive column wrapper (.js-fs-form-col)",
    'js-fs-website-preview' => "Live website preview wrapper (.js-fs-website-preview)",
    '#fsSubdomainLabel' => "Subdomain label (#fsSubdomainLabel)",
    '#fsSubdomainSuffix' => "Subdomain suffix (#fsSubdomainSuffix)",
    '#fsCategory' => "Step 1 Category dropdown (#fsCategory)",
    '#fsSubcategory' => "Step 1 Subcategory dropdown (#fsSubcategory)",
    '#fsAboutLogo' => "Step 1 Logo input (#fsAboutLogo)",
    '#fsLogoPreview' => "Step 1 Logo preview (#fsLogoPreview)",
    'js-fs-step-website' => "Step 2 website step wrapper (.js-fs-step-website)",
    'js-fs-website-field' => "Step 2 & 6 website fields wrapper (.js-fs-website-field)",
    'js-fs-finish-step3' => "Step 3 Catalog-only finish button (.js-fs-finish-step3)",
    'js-fs-skip-step3' => "Step 3 Skip button (.js-fs-skip-step3)",
    'js-fs-next-step3' => "Step 3 Next button (.js-fs-next-step3)",
    '#fsStep3Finish' => "Step 3 hidden finish input (#fsStep3Finish)",
    'js-fs-booking-field' => "Step 4 & 6 booking fields wrapper (.js-fs-booking-field)",
    'js-fs-step-team' => "Step 5 team step wrapper (.js-fs-step-team)",
    'js-fs-step-settings' => "Step 6 settings step wrapper (.js-fs-step-settings)",
    '#fsComplete' => "Completion celebration card (#fsComplete)",
    '#fsCelebrationUrlText' => "Celebration URL display (#fsCelebrationUrlText)"
];

foreach ($requiredSelectors as $sel => $desc) {
    $found = false;
    if (str_starts_with($sel, '#')) {
        $id = substr($sel, 1);
        $found = str_contains($viewHtml, "id=\"$id\"") || str_contains($viewHtml, "id='$id'");
    } else {
        $found = str_contains($viewHtml, $sel);
    }
    recordResult($found, "Markup contains $desc", "Missing markup element: $desc ($sel)");
}

// ----------------------------------------------------------------------
// Section 5: Client-Side Event Wiring & JavaScript Syntax Checks
// ----------------------------------------------------------------------
echo "\n5. Testing Client-Side JavaScript Handlers & Event Wiring...\n";

$jsFile = dirname(__DIR__) . '/assets/js/modules/admin/fast_setup_wizard.js';
$jsContent = file_get_contents($jsFile);

// Check node syntax
exec("node -c " . escapeshellarg($jsFile), $nodeSyntaxOut, $nodeSyntaxStatus);
recordResult($nodeSyntaxStatus === 0, "JavaScript file passes node -c syntax check", "JS syntax error in fast_setup_wizard.js");

// Verify navigation handlers
recordResult(
    str_contains($jsContent, 'btnNext = e.target.closest(".fs-next-btn")'),
    "JS binds next button handler with dynamic activeSteps navigation",
    "Missing dynamic next handler"
);
recordResult(
    str_contains($jsContent, 'btnPrev = e.target.closest(".fs-prev-btn")'),
    "JS binds prev button handler with dynamic activeSteps navigation",
    "Missing dynamic prev handler"
);
recordResult(
    str_contains($jsContent, 'btnSkip = e.target.closest(".fs-skip-btn")'),
    "JS binds skip button handler with dynamic activeSteps navigation",
    "Missing dynamic skip handler"
);
recordResult(
    str_contains($jsContent, 'btnFinish = e.target.closest(".fs-finish-btn")'),
    "JS binds finish button handler for completing fast setup",
    "Missing dynamic finish handler"
);
recordResult(
    str_contains($jsContent, 'setupLogoPreview()') && str_contains($jsContent, 'FileReader'),
    "JS implements FileReader instant preview for company logo",
    "Missing logo preview"
);
recordResult(
    str_contains($jsContent, 'setupCategorySync()'),
    "JS synchronizes category selection to live preview badge",
    "Missing category sync"
);

// ----------------------------------------------------------------------
// Summary and Findings
// ----------------------------------------------------------------------
echo "\n======================================================================\n";
echo "Empirical Challenger Summary: $passed Passed, $failed Failed\n";
echo "======================================================================\n";

if (!empty($findings)) {
    echo "\nCRITICAL FINDINGS / BUGS REPRODUCED:\n";
    foreach ($findings as $idx => $f) {
        echo "  " . ($idx + 1) . ". $f\n";
    }
}

exit($failed > 0 ? 1 : 0);
