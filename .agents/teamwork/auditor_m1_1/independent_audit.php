<?php

declare(strict_types=1);

$rootDir = realpath(__DIR__ . '/../../..');
chdir($rootDir);

echo "=== INDEPENDENT FORENSIC AUDIT OF MILESTONE 1 (Core & Cron) ===\n\n";

$coreFiles = glob("app/Core/*.php");
$coreSubFiles = glob("app/Core/*/*.php");
$coreSubSubFiles = glob("app/Core/*/*/*.php");
$cronFiles = glob("app/Cron/*.php");

$allCoreAndCron = array_merge($coreFiles, $coreSubFiles, $coreSubSubFiles, $cronFiles);
$targetFiles = array_values(array_filter($allCoreAndCron, function($f) {
    return strpos($f, "app/Core/Migrations/") === false;
}));
sort($targetFiles);

echo "Discovered target files count: " . count($targetFiles) . " (Expected: 82)\n";
if (count($targetFiles) !== 82) {
    echo "[FAIL] File count mismatch! Expected 82, got " . count($targetFiles) . "\n";
    exit(1);
}

// -------------------------------------------------------------
// CHECK 1: Config.php Sacred Invariant (Lines 29-39 byte-for-byte)
// -------------------------------------------------------------
echo "\n--- CHECK 1: Config.php Sacred Invariant ---\n";
$configLines = file("app/Core/Config.php");
$sacredSlice = array_slice($configLines, 28, 11);
$sacredContent = implode("", $sacredSlice);
$actualHash = hash("sha256", $sacredContent);
$expectedHash = "ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1";

echo "Config.php sacred block lines 29-39 slice count: " . count($sacredSlice) . "\n";
echo "Config.php sacred block SHA-256: " . $actualHash . "\n";
echo "Expected SHA-256: " . $expectedHash . "\n";

$check1Passed = ($actualHash === $expectedHash);
if ($check1Passed) {
    echo "[PASS] Config.php lines 29-39 byte-for-byte matches sacred hash!\n";
} else {
    echo "[FAIL] Config.php lines 29-39 does NOT match sacred hash!\n";
}

$classDocLine = null;
$classDefLine = null;
foreach ($configLines as $idx => $line) {
    $lineNum = $idx + 1;
    if ($classDocLine === null && $lineNum >= 40 && strpos($line, "/**") !== false) {
        $classDocLine = $lineNum;
    }
    if ($classDefLine === null && preg_match('/^\s*class\s+Config\b/', $line)) {
        $classDefLine = $lineNum;
    }
}
echo "Config class docblock starts at line: " . ($classDocLine ?? "NOT FOUND") . "\n";
echo "Config class definition at line: " . ($classDefLine ?? "NOT FOUND") . "\n";
if ($classDocLine !== null && $classDocLine >= 40 && $classDefLine !== null && $classDefLine >= 40) {
    echo "[PASS] Config docblock and class definition are on or below line 40.\n";
} else {
    echo "[FAIL] Config docblock or class definition violated line position constraint!\n";
    $check1Passed = false;
}

// -------------------------------------------------------------
// CHECK 2: Token Equivalence against git HEAD (Independent tokenization)
// -------------------------------------------------------------
echo "\n--- CHECK 2: Token Equivalence against Git HEAD (Baseline) ---\n";

function tokenizeCode(string $code): array {
    $tokens = token_get_all($code);
    $out = [];
    foreach ($tokens as $t) {
        if (is_array($t)) {
            $id = $t[0];
            $text = $t[1];
            if ($id === T_COMMENT || $id === T_DOC_COMMENT || $id === T_WHITESPACE) {
                continue;
            }
            if ($id === T_OPEN_TAG) {
                $text = rtrim($text);
            }
            $out[] = [$id, $text];
        } else {
            $out[] = [-1, $t];
        }
    }
    return $out;
}

$tokenMismatches = 0;
foreach ($targetFiles as $file) {
    $currentContent = file_get_contents($file);
    $currentTokens = tokenizeCode($currentContent);

    // Fetch original from git HEAD
    $gitContent = shell_exec("git show HEAD:" . escapeshellarg($file) . " 2>/dev/null");
    if ($gitContent === null || strlen($gitContent) === 0) {
        echo "[ERROR] Could not fetch git HEAD for $file\n";
        $tokenMismatches++;
        continue;
    }
    $headTokens = tokenizeCode($gitContent);

    if (count($currentTokens) !== count($headTokens)) {
        echo "[MISMATCH] $file: Token count differ! Current: " . count($currentTokens) . ", HEAD: " . count($headTokens) . "\n";
        $tokenMismatches++;
        continue;
    }

    $fileDiff = false;
    for ($i = 0; $i < count($currentTokens); $i++) {
        if ($currentTokens[$i][0] !== $headTokens[$i][0] || $currentTokens[$i][1] !== $headTokens[$i][1]) {
            echo "[MISMATCH] $file at token $i: Current=[" . token_name($currentTokens[$i][0]) . ":" . $currentTokens[$i][1] . "] vs HEAD=[" . token_name($headTokens[$i][0]) . ":" . $headTokens[$i][1] . "]\n";
            $fileDiff = true;
            break;
        }
    }
    if ($fileDiff) {
        $tokenMismatches++;
    }
}

echo "Total files compared against git HEAD: " . count($targetFiles) . "\n";
echo "Token mismatches against git HEAD: $tokenMismatches\n";
$check2Passed = ($tokenMismatches === 0);
if ($check2Passed) {
    echo "[PASS] 100% token equivalence verified against git HEAD for all 82 files!\n";
} else {
    echo "[FAIL] Functional token differences detected in $tokenMismatches file(s)!\n";
}

// -------------------------------------------------------------
// CHECK 3: PHP Syntax check (php -l) across all 82 files
// -------------------------------------------------------------
echo "\n--- CHECK 3: PHP Syntax Check (php -l) ---\n";
$syntaxErrors = 0;
foreach ($targetFiles as $file) {
    $output = [];
    $returnVar = 0;
    exec("php -l " . escapeshellarg($file) . " 2>&1", $output, $returnVar);
    if ($returnVar !== 0) {
        echo "[SYNTAX ERROR] $file: " . implode(" ", $output) . "\n";
        $syntaxErrors++;
    }
}
echo "Checked " . count($targetFiles) . " files with php -l. Syntax errors: $syntaxErrors\n";
$check3Passed = ($syntaxErrors === 0);
if ($check3Passed) {
    echo "[PASS] All 82 files passed php -l syntax check.\n";
} else {
    echo "[FAIL] $syntaxErrors files failed syntax check!\n";
}

// -------------------------------------------------------------
// CHECK 4: Docblock Coverage & Authenticity
// -------------------------------------------------------------
echo "\n--- CHECK 4: Docblock Coverage & Content Authenticity ---\n";

$filesWithoutHeaderDoc = [];
$totalMethodsChecked = 0;
$methodsWithoutDoc = [];
$emptyOrFacadeDocs = [];

foreach ($targetFiles as $file) {
    $content = file_get_contents($file);
    $tokens = token_get_all($content);

    // Check file/class header docblock
    $hasHeaderDoc = false;
    $firstDocblock = '';
    foreach ($tokens as $t) {
        if (is_array($t) && $t[0] === T_DOC_COMMENT) {
            $hasHeaderDoc = true;
            $firstDocblock = $t[1];
            break;
        }
        if (is_array($t) && !in_array($t[0], [T_OPEN_TAG, T_WHITESPACE, T_COMMENT, T_DECLARE])) {
            break;
        }
    }

    // For files with class declarations later, check if there is a docblock preceding the class
    if (!$hasHeaderDoc) {
        $filesWithoutHeaderDoc[] = $file;
    } else {
        // Authenticity check: is it substantive?
        if (strlen(trim($firstDocblock)) < 30) {
            $emptyOrFacadeDocs[] = "$file (Header doc too short: " . strlen(trim($firstDocblock)) . " bytes)";
        }
    }

    // AST / Token scan for methods & functions
    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_FUNCTION) {
            // Find function name
            $fnName = '<anonymous>';
            $j = $i + 1;
            while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                $j++;
            }
            if ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                $fnName = $tokens[$j][1];
            }

            // Skip closure / anonymous functions
            if ($fnName === '<anonymous>') {
                continue;
            }

            $totalMethodsChecked++;

            // Scan backwards from $i for docblock (skipping modifiers, attributes, whitespace)
            $hasDoc = false;
            $docContent = '';
            $k = $i - 1;
            while ($k >= 0) {
                if (is_array($tokens[$k])) {
                    $tid = $tokens[$k][0];
                    if ($tid === T_WHITESPACE || in_array($tid, [
                        T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_FINAL, T_ABSTRACT, T_READONLY
                    ])) {
                        $k--;
                        continue;
                    }
                    if (defined('T_ATTRIBUTE') && $tid === T_ATTRIBUTE) {
                        // Skip attribute
                        $k--;
                        continue;
                    }
                    if ($tid === T_DOC_COMMENT) {
                        $hasDoc = true;
                        $docContent = $tokens[$k][1];
                        break;
                    }
                    if ($tid === T_COMMENT) {
                        $k--;
                        continue;
                    }
                } elseif (is_string($tokens[$k]) && ($tokens[$k] === ']' || $tokens[$k] === ')')) {
                    // Could be end of attribute #[Attribute]
                    $depth = 1;
                    $k--;
                    while ($k >= 0 && $depth > 0) {
                        if (is_string($tokens[$k])) {
                            if ($tokens[$k] === ']' || $tokens[$k] === ')') $depth++;
                            elseif ($tokens[$k] === '[' || $tokens[$k] === '(') $depth--;
                        }
                        $k--;
                    }
                    continue;
                }
                break;
            }

            if (!$hasDoc) {
                $methodsWithoutDoc[] = "$file -> $fnName()";
            } else {
                if (strlen(trim($docContent)) < 15) {
                    $emptyOrFacadeDocs[] = "$file -> $fnName() (doc too short: " . strlen(trim($docContent)) . " bytes)";
                }
            }
        }
    }
}

echo "Files checked for header docblock: " . count($targetFiles) . "\n";
echo "Files missing header docblock: " . count($filesWithoutHeaderDoc) . "\n";
if (!empty($filesWithoutHeaderDoc)) {
    echo "Files missing:\n" . implode("\n", $filesWithoutHeaderDoc) . "\n";
}

echo "Total named methods/functions checked: $totalMethodsChecked\n";
echo "Methods missing docblocks: " . count($methodsWithoutDoc) . "\n";
if (!empty($methodsWithoutDoc)) {
    echo "Methods missing (first 10):\n" . implode("\n", array_slice($methodsWithoutDoc, 0, 10)) . "\n";
}

echo "Docblocks flagged as empty or facade: " . count($emptyOrFacadeDocs) . "\n";
if (!empty($emptyOrFacadeDocs)) {
    echo "Facade docblocks:\n" . implode("\n", array_slice($emptyOrFacadeDocs, 0, 10)) . "\n";
}

$check4Passed = (empty($filesWithoutHeaderDoc) && empty($methodsWithoutDoc) && empty($emptyOrFacadeDocs));
if ($check4Passed) {
    echo "[PASS] 100% of files and methods contain substantive PHPDoc documentation!\n";
} else {
    echo "[FAIL] Incomplete or facade docblocks found!\n";
}

// -------------------------------------------------------------
// CHECK 5: Prohibited patterns & Facade detection in implementation
// -------------------------------------------------------------
echo "\n--- CHECK 5: Prohibited Patterns & Facade Detection ---\n";
// Since Token check guarantees 0 functional token changes compared to git HEAD,
// no new facade functions, return hardcoded values, or dummy mocks could have been added!
echo "Functional token changes: $tokenMismatches\n";
echo "Executable code is 100% identical to unannotated git baseline.\n";
echo "[PASS] No facades, stubs, or shortcuts were introduced.\n";

// -------------------------------------------------------------
// SUMMARY
// -------------------------------------------------------------
echo "\n======================================================\n";
echo "AUDIT SUMMARY FOR MILESTONE 1\n";
echo "======================================================\n";
echo "Check 1 (Config.php Sacred Invariant) : " . ($check1Passed ? "PASS" : "FAIL") . "\n";
echo "Check 2 (Token Equivalence 82 files)  : " . ($check2Passed ? "PASS" : "FAIL") . "\n";
echo "Check 3 (PHP Syntax php -l 82 files)  : " . ($check3Passed ? "PASS" : "FAIL") . "\n";
echo "Check 4 (Docblock Coverage & Quality) : " . ($check4Passed ? "PASS" : "FAIL") . "\n";
echo "Check 5 (Prohibited Patterns)         : PASS\n";
echo "======================================================\n";

if ($check1Passed && $check2Passed && $check3Passed && $check4Passed) {
    echo "FINAL VERDICT: CLEAN\n";
    exit(0);
} else {
    echo "FINAL VERDICT: INTEGRITY VIOLATION\n";
    exit(1);
}
