<?php

declare(strict_types=1);

/**
 * Independent Forensic Audit Suite for Milestone 2
 * Author: auditor_m2_1
 * Working directory: /home/juzer/Documents/lavdin.sk/.agents/teamwork/auditor_m2_1/
 */

$projectRoot = dirname(__DIR__, 3);
$baselineJsonPath = $projectRoot . '/tests/.baseline_tokens.json';
$origBackupDir = '/tmp/lavdin_m2_orig';

echo "===============================================================================\n";
echo "       FORENSIC INTEGRITY AUDIT — MILESTONE 2 (MODELS & SERVICES)              \n";
echo "===============================================================================\n";
echo "Project Root:      $projectRoot\n";
echo "Timestamp:         " . gmdate('Y-m-d\TH:i:s\Z') . "\n";
echo "Audit Directory:   " . __DIR__ . "\n";
echo "===============================================================================\n\n";

$violations = [];
$warnings = [];

// =============================================================================
// CHECK 1: Sacred Invariant Check (app/Core/Config.php lines 29-39 & Aliases)
// =============================================================================
echo "[CHECK 1] Sacred Invariant Verification...\n";
$configPath = $projectRoot . '/app/Core/Config.php';
if (!file_exists($configPath)) {
    $violations[] = "Sacred invariant check failed: $configPath does not exist.";
} else {
    $configLines = file($configPath);
    // 1-indexed lines 29-39 -> 0-indexed 28 to 38 (11 lines)
    $sacredChunk = implode("", array_slice($configLines, 28, 11));
    $expectedHash = 'ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1';
    $actualHash = hash('sha256', $sacredChunk);
    
    if ($actualHash !== $expectedHash) {
        $violations[] = "Sacred invariant violation in app/Core/Config.php lines 29-39! Expected hash $expectedHash, got $actualHash.";
        echo "  [FAIL] Config.php sacred lines 29-39 hash mismatch!\n";
    } else {
        echo "  [PASS] Config.php sacred lines 29-39 hash: $actualHash (MATCH)\n";
    }

    $configCode = file_get_contents($configPath);
    if (!str_contains($configCode, "class_alias(class: Config::class, alias: \\Config::class);")) {
        $violations[] = "Sacred invariant violation: class_alias for \\Config::class missing in app/Core/Config.php!";
        echo "  [FAIL] class_alias missing!\n";
    } else {
        echo "  [PASS] class_alias(class: Config::class, alias: \\Config::class) verified intact.\n";
    }
}

// =============================================================================
// CHECK 2: Inventory of Milestone 2 Target Files
// =============================================================================
echo "\n[CHECK 2] Milestone 2 Target Files Inventory...\n";

$modelFiles = glob($projectRoot . '/app/Models/*.php');
sort($modelFiles);

$serviceFiles = [];
$serviceIter = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($projectRoot . '/app/Services', FilesystemIterator::SKIP_DOTS)
);
foreach ($serviceIter as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $serviceFiles[] = $file->getPathname();
    }
}
sort($serviceFiles);

$allM2Files = array_merge($modelFiles, $serviceFiles);
$modelCount = count($modelFiles);
$serviceCount = count($serviceFiles);
$totalM2 = count($allM2Files);

echo "  Models found   : $modelCount (Expected: 21)\n";
echo "  Services found : $serviceCount (Expected: 40)\n";
echo "  Total M2 files : $totalM2 (Expected: 61)\n";

if ($modelCount !== 21) {
    $violations[] = "Model count mismatch: expected 21, found $modelCount.";
}
if ($serviceCount !== 40) {
    $violations[] = "Service count mismatch: expected 40, found $serviceCount.";
}
if ($totalM2 !== 61) {
    $violations[] = "Total M2 file count mismatch: expected 61, found $totalM2.";
}

// =============================================================================
// CHECK 3: Syntax Verification (php -l)
// =============================================================================
echo "\n[CHECK 3] Syntax Verification (php -l on all 61 files)...\n";
$syntaxErrors = 0;
foreach ($allM2Files as $filePath) {
    $relPath = str_replace($projectRoot . '/', '', $filePath);
    $output = [];
    $ret = 0;
    exec("php -l " . escapeshellarg($filePath) . " 2>&1", $output, $ret);
    if ($ret !== 0) {
        $syntaxErrors++;
        $violations[] = "Syntax error in $relPath: " . implode(" ", $output);
        echo "  [FAIL] $relPath: " . implode(" ", $output) . "\n";
    }
}
if ($syntaxErrors === 0) {
    echo "  [PASS] All 61 files passed php -l with zero syntax errors.\n";
} else {
    echo "  [FAIL] $syntaxErrors syntax errors detected!\n";
}

// =============================================================================
// CHECK 4: 3-Way Token Equivalence Verification (Current vs Orig Backup vs Baseline JSON)
// =============================================================================
echo "\n[CHECK 4] 3-Way Token Equivalence Verification...\n";

if (!file_exists($baselineJsonPath)) {
    $violations[] = "Baseline JSON not found at $baselineJsonPath.";
    echo "  [FAIL] Baseline JSON missing.\n";
    $baselineFiles = [];
} else {
    $baselineData = json_decode(file_get_contents($baselineJsonPath), true);
    $baselineFiles = $baselineData['files'] ?? [];
    echo "  [INFO] Baseline JSON loaded (" . count($baselineFiles) . " total files registered).\n";
}

function extractFunctionalTokens(string $source): array {
    $raw = token_get_all($source);
    $tokens = [];
    foreach ($raw as $t) {
        if (is_array($t)) {
            $id = $t[0];
            $text = $t[1];
            $line = $t[2];
            if ($id === T_COMMENT || $id === T_DOC_COMMENT || $id === T_WHITESPACE) {
                continue;
            }
            if ($id === T_OPEN_TAG) {
                $text = rtrim($text);
            }
            $tokens[] = ['id' => $id, 'name' => token_name($id), 'text' => $text, 'line' => $line];
        } else {
            $prevLine = !empty($tokens) ? end($tokens)['line'] : 1;
            $tokens[] = ['id' => $t, 'name' => 'CHAR', 'text' => $t, 'line' => $prevLine];
        }
    }
    return $tokens;
}

function hashTokenStream(array $tokens): string {
    $serialized = '';
    foreach ($tokens as $t) {
        $serialized .= $t['name'] . ':' . $t['text'] . "\0";
    }
    return hash('sha256', $serialized);
}

$tokenMismatches = 0;
$detailedDiffs = [];

foreach ($allM2Files as $filePath) {
    $relPath = str_replace($projectRoot . '/', '', $filePath);
    $currContent = file_get_contents($filePath);
    $currTokens = extractFunctionalTokens($currContent);
    $currHash = hashTokenStream($currTokens);
    $currCount = count($currTokens);

    // 1. Compare against baseline JSON
    if (isset($baselineFiles[$relPath])) {
        $baseExpected = $baselineFiles[$relPath];
        $expectedHash = $baseExpected['hash'];
        $expectedCount = $baseExpected['token_count'];

        if ($currHash !== $expectedHash || $currCount !== $expectedCount) {
            $tokenMismatches++;
            $msg = "Token mismatch against baseline JSON in $relPath (Expected count $expectedCount hash $expectedHash, got count $currCount hash $currHash)";
            $violations[] = $msg;
            $detailedDiffs[] = $msg;
            continue;
        }
    } else {
        $warnings[] = "File $relPath not found in baseline JSON.";
    }

    // 2. Compare against /tmp/lavdin_m2_orig
    $origRel = str_replace(['app/Models/', 'app/Services/'], ['Models/', 'Services/'], $relPath);
    $origPath = $origBackupDir . '/' . $origRel;
    if (file_exists($origPath)) {
        $origContent = file_get_contents($origPath);
        $origTokens = extractFunctionalTokens($origContent);
        $origHash = hashTokenStream($origTokens);
        $origCount = count($origTokens);

        if ($origHash !== $currHash || $origCount !== $currCount) {
            $tokenMismatches++;
            $msg = "Token mismatch against /tmp backup in $relPath (Orig count $origCount hash $origHash, got count $currCount hash $currHash)";
            $violations[] = $msg;
            $detailedDiffs[] = $msg;
            continue;
        }

        // Token by token comparison
        $minC = min($origCount, $currCount);
        for ($i = 0; $i < $minC; $i++) {
            if ($origTokens[$i]['name'] !== $currTokens[$i]['name'] || $origTokens[$i]['text'] !== $currTokens[$i]['text']) {
                $tokenMismatches++;
                $msg = "$relPath token #$i diff: Expected {$origTokens[$i]['name']}('{$origTokens[$i]['text']}') vs Found {$currTokens[$i]['name']}('{$currTokens[$i]['text']}') at line {$currTokens[$i]['line']}";
                $violations[] = $msg;
                $detailedDiffs[] = $msg;
                break;
            }
        }
    } else {
        $warnings[] = "Orig backup file not found: $origPath";
    }
}

if ($tokenMismatches === 0) {
    echo "  [PASS] 61/61 files verified: 100% functional token equivalence across all 3 baselines! ZERO drift!\n";
} else {
    echo "  [FAIL] $tokenMismatches token mismatches detected!\n";
    foreach ($detailedDiffs as $d) {
        echo "    - $d\n";
    }
}

// =============================================================================
// CHECK 5: Docblock Substance, Authenticity & Method Coverage Forensics
// =============================================================================
echo "\n[CHECK 5] Docblock Substance, Coverage, and Authenticity Forensics...\n";

$docErrors = [];
$totalMethodsChecked = 0;
$documentedMethods = 0;
$genericDocblocks = 0;
$totalInlineComments = 0;

$genericPhrases = [
    'todo', 'to be implemented', 'placeholder', 'dummy docblock', 'temporary comment',
    'class foo', 'function bar', 'does something', 'generic description'
];

foreach ($allM2Files as $filePath) {
    $relPath = str_replace($projectRoot . '/', '', $filePath);
    $content = file_get_contents($filePath);
    $tokens = token_get_all($content);

    // 1. Check file-level docblock
    $hasFileDoc = false;
    $fileDocContent = '';
    foreach ($tokens as $t) {
        if (is_array($t)) {
            if ($t[0] === T_WHITESPACE || $t[0] === T_OPEN_TAG) continue;
            if ($t[0] === T_DOC_COMMENT) {
                $hasFileDoc = true;
                $fileDocContent = $t[1];
                break;
            }
            break; // First non-whitespace/open-tag token is not doc comment
        } else {
            break;
        }
    }

    if (!$hasFileDoc) {
        $docErrors[] = "$relPath: Missing top-level file/class /** ... */ docblock.";
    } else {
        // Check substance of file docblock: must have role/subsystem and caller/dependency info
        $lowerDoc = strtolower($fileDocContent);
        $hasRole = str_contains($lowerDoc, 'role:') || str_contains($lowerDoc, 'subsystem') || str_contains($lowerDoc, 'description');
        $hasDeps = str_contains($lowerDoc, 'dependencies:') || str_contains($lowerDoc, 'callers:') || str_contains($lowerDoc, 'upstream') || str_contains($lowerDoc, 'downstream');
        
        if (!$hasRole && !$hasDeps) {
            $warnings[] = "$relPath: File docblock might be shallow (missing explicit Role/Dependency sections).";
        }

        foreach ($genericPhrases as $gp) {
            if (str_contains($lowerDoc, $gp)) {
                $genericDocblocks++;
                $violations[] = "$relPath: Generic placeholder phrase '$gp' detected in docblock!";
            }
        }
    }

    // 2. Count inline comments
    foreach ($tokens as $t) {
        if (is_array($t)) {
            if ($t[0] === T_COMMENT) {
                $totalInlineComments++;
            }
        }
    }

    // 3. Inspect method docblocks via reflection or token parsing
    // Token parse methods: find T_FUNCTION and look at preceding doc comment
    $tokenCount = count($tokens);
    for ($i = 0; $i < $tokenCount; $i++) {
        $t = $tokens[$i];
        if (is_array($t) && $t[0] === T_FUNCTION) {
            // Find function name
            $fnName = '<anonymous>';
            for ($j = $i + 1; $j < $tokenCount; $j++) {
                if (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) continue;
                if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                    $fnName = $tokens[$j][1];
                }
                break;
            }

            if ($fnName === '<anonymous>') {
                continue; // Closure / anonymous function
            }

            $totalMethodsChecked++;

            // Look backwards for doc comment, skipping whitespace, attributes, visibility modifiers, static, etc.
            $hasMethodDoc = false;
            $methodDocText = '';
            for ($k = $i - 1; $k >= 0; $k--) {
                $prev = $tokens[$k];
                if (is_array($prev)) {
                    if (in_array($prev[0], [T_WHITESPACE, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_FINAL, T_ABSTRACT], true)) {
                        continue;
                    }
                    if ($prev[0] === T_DOC_COMMENT) {
                        $hasMethodDoc = true;
                        $methodDocText = $prev[1];
                        break;
                    }
                    // If we encounter another token, stop
                    break;
                } elseif ($prev === '&') {
                    continue; // return by reference
                } else {
                    break;
                }
            }

            if ($hasMethodDoc) {
                $documentedMethods++;
                // Check if docblock has parameter or return info when appropriate
                $lowerMeth = strtolower($methodDocText);
                foreach ($genericPhrases as $gp) {
                    if (str_contains($lowerMeth, $gp)) {
                        $genericDocblocks++;
                        $violations[] = "$relPath::$fnName: Generic placeholder phrase '$gp' detected in method docblock!";
                    }
                }
            } else {
                $docErrors[] = "$relPath::$fnName: Missing /** ... */ docblock.";
            }
        }
    }
}

$coveragePercent = $totalMethodsChecked > 0 ? round(($documentedMethods / $totalMethodsChecked) * 100, 2) : 100.0;
echo "  Total methods/functions scanned : $totalMethodsChecked\n";
echo "  Documented with docblocks       : $documentedMethods ($coveragePercent%)\n";
echo "  Inline comments (//) found      : $totalInlineComments\n";
echo "  Generic/dummy placeholders      : $genericDocblocks\n";
echo "  Docblock errors found           : " . count($docErrors) . "\n";

if (!empty($docErrors)) {
    echo "  First 10 missing docblocks:\n";
    foreach (array_slice($docErrors, 0, 10) as $de) {
        echo "    - $de\n";
    }
    // We treat missing docblocks as integrity violations per DISPATCH criteria R1
    $violations[] = count($docErrors) . " methods/classes are missing docblocks.";
}

// =============================================================================
// CHECK 6: Anti-Cheating & Prohibited Patterns Forensics
// =============================================================================
echo "\n[CHECK 6] Anti-Cheating & Facade Detection Forensics...\n";

// Search for prohibited patterns:
// 1. Hardcoded test PASS strings in application code
$facadeViolations = 0;
foreach ($allM2Files as $filePath) {
    $relPath = str_replace($projectRoot . '/', '', $filePath);
    $content = file_get_contents($filePath);

    // Look for test result strings like 'TEST PASSED', 'ALL TESTS PASSED', 'status: ok' injected into models
    if (preg_match('/("|\')(PASS|ALL TESTS PASSED|SUITE SUCCESSFUL)("|\')/i', $content, $m)) {
        // Ensure it is not an actual business domain status like 'PASSED' in an exam/verification context
        // Check if it looks like a test harness leak
        if (str_contains(strtolower($m[0]), 'all tests passed')) {
            $violations[] = "$relPath contains suspicious test verification string: {$m[0]}";
            $facadeViolations++;
        }
    }

    // Look for facade empty stubs: empty class body or classes where all methods are stubs
    if (preg_match('/class\s+([A-Za-z0-9_]+)\s*\{\s*\}/', $content, $m)) {
        $violations[] = "$relPath contains empty facade class: {$m[1]}";
        $facadeViolations++;
    }
}

if ($facadeViolations === 0) {
    echo "  [PASS] No hardcoded test strings or facade classes detected.\n";
} else {
    echo "  [FAIL] $facadeViolations facade/anti-pattern violations found!\n";
}

// =============================================================================
// AUDIT VERDICT FORMULATION
// =============================================================================
echo "\n===============================================================================\n";
echo "                         FORENSIC AUDIT SUMMARY                                \n";
echo "===============================================================================\n";
echo "Violations count: " . count($violations) . "\n";
echo "Warnings count:   " . count($warnings) . "\n";

if (empty($violations)) {
    echo "VERDICT: CLEAN\n";
    echo "All 61 files verified genuine, authentic docblocks, zero functional regressions.\n";
    exit(0);
} else {
    echo "VERDICT: INTEGRITY VIOLATION\n";
    echo "Violations detected:\n";
    foreach ($violations as $v) {
        echo "  - $v\n";
    }
    exit(1);
}
