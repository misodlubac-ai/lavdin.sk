<?php

/**
 * Lavdin.sk Sacred Invariants Verification Suite
 *
 * Programmatically verifies that all sacred architectural invariants remain
 * 100% intact, including:
 * 1. Byte-for-byte exact content of lines 29–39 in `app/Core/Config.php`.
 * 2. SHA-256 checksum of lines 29–39 is `ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1`.
 * 3. Sacred line positions (starts at line 29, ends at line 39).
 * 4. `class Config` declaration and docblocks placed on or below line 40.
 * 5. Global namespace preservation in `app/Core/Config.php` (no `namespace` keyword).
 * 6. Dual class aliases:
 *    - `class_alias(class: Config::class, alias: \Config::class)` in `Config.php`.
 *    - `class_alias(\Config::class, 'App\Core\Config')` in `app/Core/aliases.php`.
 *
 * Usage:
 *   php tests/verify_sacred_invariants.php [--verbose] [--quiet]
 */

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$configPath = $projectRoot . '/app/Core/Config.php';
$aliasesPath = $projectRoot . '/app/Core/aliases.php';

$verbose = in_array('--verbose', $argv, true) || in_array('-v', $argv, true);
$quiet = in_array('--quiet', $argv, true) || in_array('-q', $argv, true);

if (!$quiet) {
    echo "====================================================================\n";
    echo " Lavdin.sk Sacred Invariants Verification Suite\n";
    echo "====================================================================\n";
}

$failures = [];
$checksCount = 0;
$passedCount = 0;

function recordCheck(string $title, bool $success, string $errorDetails = ''): void {
    global $checksCount, $passedCount, $failures, $quiet;
    $checksCount++;
    if ($success) {
        $passedCount++;
        if (!$quiet) {
            echo "  [PASS] {$title}\n";
        }
    } else {
        $failures[] = [
            'title' => $title,
            'details' => $errorDetails
        ];
        if (!$quiet) {
            echo "  [FAIL] {$title}\n";
        }
    }
}

// Check 1: Existence of Config.php
if (!file_exists($configPath)) {
    fwrite(STDERR, "[CRITICAL] File not found: {$configPath}\n");
    exit(1);
}

$configLines = file($configPath);
$totalConfigLines = count($configLines);

// Check 2: Lines 29-39 slice extraction
$expectedSha256 = 'ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1';

if ($totalConfigLines < 40) {
    recordCheck('Config.php has minimum required line length (>= 40 lines)', false, "File only has {$totalConfigLines} lines");
} else {
    // 1-indexed lines 29 to 39 -> 0-indexed indices 28 to 38 (11 lines)
    $lines29_39 = array_slice($configLines, 28, 11);
    $chunk29_39 = implode('', $lines29_39);
    $actualSha256 = hash('sha256', $chunk29_39);

    $hashMatch = ($actualSha256 === $expectedSha256);
    recordCheck(
        "Config.php lines 29-39 SHA-256 checksum ({$expectedSha256})",
        $hashMatch,
        "Actual SHA-256: {$actualSha256}\nActual lines 29-39:\n{$chunk29_39}"
    );

    // Check exact strings within lines 29-39
    $expectedPattern = "dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'";
    $containsEnvPattern = str_contains($chunk29_39, $expectedPattern);
    recordCheck(
        "Config.php lines 29-39 contains sacred .env loader expression",
        $containsEnvPattern,
        "Expression missing from chunk: {$expectedPattern}"
    );

    $containsWarning = str_contains($chunk29_39, 'DO NOT TOUCH, IT IS SET UP EXACTLY HOW IT SHOULD BE !!!');
    recordCheck(
        "Config.php lines 29-39 contains sacred warning banners",
        $containsWarning,
        "Sacred warning banner missing from chunk"
    );
}

// Check 3: Line boundary integrity - class Config declaration position
$classConfigLine = 0;
foreach ($configLines as $idx => $line) {
    if (preg_match('/^\s*class\s+Config\b/', $line)) {
        $classConfigLine = $idx + 1; // 1-indexed
        break;
    }
}

$classPositionValid = ($classConfigLine >= 40);
recordCheck(
    "class Config declaration is on or below line 40 (found at line {$classConfigLine})",
    $classPositionValid,
    "class Config was found at line {$classConfigLine}, which is above line 40 and may displace lines 29-39!"
);

// Check 4: No namespace statement in Config.php (must reside in global namespace)
$hasNamespace = false;
$namespaceLine = 0;
foreach ($configLines as $idx => $line) {
    if (preg_match('/^\s*namespace\s+[A-Za-z0-9_\\\\]+;/', $line)) {
        $hasNamespace = true;
        $namespaceLine = $idx + 1;
        break;
    }
}

recordCheck(
    "Config.php resides strictly in the global namespace (no namespace declaration)",
    !$hasNamespace,
    $hasNamespace ? "Found namespace declaration at line {$namespaceLine}: {$configLines[$namespaceLine - 1]}" : ""
);

// Check 5: Class alias \Config in Config.php
$configContent = file_get_contents($configPath);
$aliasPattern1 = '/class_alias\s*\(\s*(?:class\s*:\s*)?Config::class\s*,\s*(?:alias\s*:\s*)?\\\\Config::class\s*\)/';
$hasGlobalAlias = (bool) preg_match($aliasPattern1, $configContent);
recordCheck(
    "Config.php defines global class alias class_alias(Config::class, \\Config::class)",
    $hasGlobalAlias,
    "Global class alias definition missing or altered in Config.php"
);

// Check 6: Class alias App\Core\Config in aliases.php
if (!file_exists($aliasesPath)) {
    recordCheck("app/Core/aliases.php existence", false, "File not found: {$aliasesPath}");
} else {
    $aliasesContent = file_get_contents($aliasesPath);
    $hasNamespacedAlias = str_contains($aliasesContent, "class_alias(\\Config::class, 'App\\\\Core\\\\Config')")
        || (bool) preg_match('/class_alias\s*\(\s*\\\\Config::class\s*,\s*[\'"]App\\\\\\\\Core\\\\\\\\Config[\'"]\s*\)/', $aliasesContent);
    recordCheck(
        "aliases.php defines namespaced alias class_alias(\\Config::class, 'App\\Core\\Config')",
        $hasNamespacedAlias,
        "Namespaced class alias definition missing or altered in app/Core/aliases.php"
    );
}

// Summary
if (!$quiet) {
    echo "--------------------------------------------------------------------\n";
    echo " Sacred Invariants Summary\n";
    echo "--------------------------------------------------------------------\n";
    echo "Total Checks : {$checksCount}\n";
    echo "Passed       : {$passedCount}\n";
    echo "Failed       : " . count($failures) . "\n";
    echo "--------------------------------------------------------------------\n";
}

if (!empty($failures)) {
    fwrite(STDERR, "\n[FAIL] Sacred invariant violations detected:\n");
    foreach ($failures as $f) {
        fwrite(STDERR, "--------------------------------------------------------------------\n");
        fwrite(STDERR, "Invariant: {$f['title']}\n");
        if (!empty($f['details'])) {
            fwrite(STDERR, "Details:\n{$f['details']}\n");
        }
    }
    fwrite(STDERR, "--------------------------------------------------------------------\n");
    exit(1);
}

if (!$quiet) {
    echo "[SUCCESS] All sacred invariants verified 100% intact!\n\n";
}

exit(0);
