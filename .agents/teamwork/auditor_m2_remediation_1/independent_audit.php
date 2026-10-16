<?php

declare(strict_types=1);

/**
 * Independent Forensic Audit Script for Milestone 2 Remediation
 * Agent: auditor_m2_remediation_1
 */

$projectRoot = dirname(__DIR__, 3);
$baselineJsonPath = $projectRoot . '/tests/.baseline_tokens.json';
$origBasePath = '/tmp/lavdin_m2_orig';

if (!file_exists($baselineJsonPath)) {
    fwrite(STDERR, "[FAIL] Baseline JSON missing: $baselineJsonPath\n");
    exit(1);
}
if (!is_dir($origBasePath)) {
    fwrite(STDERR, "[FAIL] Baseline /tmp directory missing: $origBasePath\n");
    exit(1);
}

$baselineData = json_decode((string)file_get_contents($baselineJsonPath), true);
if (!isset($baselineData['files'])) {
    fwrite(STDERR, "[FAIL] Baseline JSON invalid structure\n");
    exit(1);
}

function extractFunctionalTokens(string $source): array
{
    $raw = token_get_all($source);
    $functional = [];
    foreach ($raw as $t) {
        if (is_array($t)) {
            $id = $t[0];
            $text = $t[1];
            if ($id === T_COMMENT || $id === T_DOC_COMMENT || $id === T_WHITESPACE) {
                continue;
            }
            if ($id === T_OPEN_TAG) {
                $text = rtrim($text);
            }
            $functional[] = [
                'id'   => $id,
                'name' => token_name($id),
                'text' => $text,
            ];
        } else {
            $functional[] = [
                'id'   => $t,
                'name' => 'CHAR',
                'text' => $t,
            ];
        }
    }
    return $functional;
}

function hashTokens(array $tokens): string
{
    $serialized = '';
    foreach ($tokens as $t) {
        $serialized .= $t['name'] . ':' . $t['text'] . "\0";
    }
    return hash('sha256', $serialized);
}

// Collect all files in app/Models and app/Services
$files = [];
$iterators = [
    new RecursiveIteratorIterator(new RecursiveDirectoryIterator($projectRoot . '/app/Models')),
    new RecursiveIteratorIterator(new RecursiveDirectoryIterator($projectRoot . '/app/Services')),
];

foreach ($iterators as $it) {
    foreach ($it as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
sort($files);

echo "=== Milestone 2 Remediation: Independent Forensic Token & Hash Audit ===\n";
echo "Total target files found: " . count($files) . "\n\n";

$syntaxErrors = [];
$tokenMismatches = [];
$hashMismatches = [];
$origMismatches = [];

foreach ($files as $filePath) {
    $relPath = str_replace($projectRoot . '/', '', $filePath);

    // 1. Syntax check
    $cmd = 'php -l ' . escapeshellarg($filePath) . ' 2>&1';
    exec($cmd, $lOut, $lCode);
    if ($lCode !== 0) {
        $syntaxErrors[] = "$relPath: " . implode(" ", $lOut);
    }
    unset($lOut);

    // 2. Token extraction
    $content = (string)file_get_contents($filePath);
    $tokens = extractFunctionalTokens($content);
    $tokenCount = count($tokens);
    $tokenHash = hashTokens($tokens);

    // 3. Baseline JSON comparison
    if (!isset($baselineData['files'][$relPath])) {
        $tokenMismatches[] = "$relPath: Missing from tests/.baseline_tokens.json";
    } else {
        $expectedCount = (int)$baselineData['files'][$relPath]['token_count'];
        $expectedHash = (string)$baselineData['files'][$relPath]['hash'];

        if ($tokenCount !== $expectedCount) {
            $tokenMismatches[] = "$relPath: Count mismatch! Baseline: $expectedCount, Current: $tokenCount";
        }
        if ($tokenHash !== $expectedHash) {
            $hashMismatches[] = "$relPath: Hash mismatch! Baseline: $expectedHash, Current: $tokenHash";
        }
    }

    // 4. Comparison against /tmp/lavdin_m2_orig
    $origPath = str_replace(
        [$projectRoot . '/app/Models/', $projectRoot . '/app/Services/'],
        [$origBasePath . '/Models/', $origBasePath . '/Services/'],
        $filePath
    );

    if (!file_exists($origPath)) {
        $origMismatches[] = "$relPath: Missing in $origBasePath";
    } else {
        $origContent = (string)file_get_contents($origPath);
        $origTokens = extractFunctionalTokens($origContent);
        $origCount = count($origTokens);
        $origHash = hashTokens($origTokens);

        if ($origCount !== $tokenCount) {
            $origMismatches[] = "$relPath: Count mismatch against /tmp! Orig: $origCount, Current: $tokenCount";
        } elseif ($origHash !== $tokenHash) {
            $origMismatches[] = "$relPath: Hash mismatch against /tmp! Orig: $origHash, Current: $tokenHash";
        } else {
            // Byte-for-byte token inspection
            for ($i = 0; $i < $origCount; $i++) {
                if ($origTokens[$i]['name'] !== $tokens[$i]['name'] || $origTokens[$i]['text'] !== $tokens[$i]['text']) {
                    $origMismatches[] = "$relPath: Token diff at #$i: Orig {$origTokens[$i]['name']}('{$origTokens[$i]['text']}') vs Curr {$tokens[$i]['name']}('{$tokens[$i]['text']}')";
                    break;
                }
            }
        }
    }
}

echo "1. Syntax Errors: " . count($syntaxErrors) . "\n";
if (!empty($syntaxErrors)) {
    foreach ($syntaxErrors as $e) echo "   [FAIL] $e\n";
} else {
    echo "   [PASS] 0 syntax errors across all " . count($files) . " files\n";
}

echo "\n2. Baseline JSON Token Count Mismatches: " . count($tokenMismatches) . "\n";
if (!empty($tokenMismatches)) {
    foreach ($tokenMismatches as $e) echo "   [FAIL] $e\n";
} else {
    echo "   [PASS] 0 token count mismatches against baseline cache\n";
}

echo "\n3. Baseline JSON SHA-256 Hash Mismatches: " . count($hashMismatches) . "\n";
if (!empty($hashMismatches)) {
    foreach ($hashMismatches as $e) echo "   [FAIL] $e\n";
} else {
    echo "   [PASS] 0 hash mismatches against baseline cache\n";
}

echo "\n4. Comparison Against /tmp/lavdin_m2_orig: " . count($origMismatches) . "\n";
if (!empty($origMismatches)) {
    foreach ($origMismatches as $e) echo "   [FAIL] $e\n";
} else {
    echo "   [PASS] 100% token equivalence against /tmp/lavdin_m2_orig across all " . count($files) . " files\n";
}

// Special inspection of the two remediation files
echo "\n=== Detailed Check: SuperAdminDebug.php & SuperAdminUsers.php ===\n";
$f1 = 'app/Services/SuperAdmin/SuperAdminDebug.php';
$f2 = 'app/Services/SuperAdmin/SuperAdminUsers.php';

foreach ([$f1, $f2] as $target) {
    $abs = $projectRoot . '/' . $target;
    $toks = extractFunctionalTokens(file_get_contents($abs));
    $cnt = count($toks);
    $h = hashTokens($toks);
    $expCnt = $baselineData['files'][$target]['token_count'];
    $expH = $baselineData['files'][$target]['hash'];

    echo "File: $target\n";
    echo "  Token count: $cnt (expected: $expCnt) -> " . ($cnt === $expCnt ? "PASS" : "FAIL") . "\n";
    echo "  Token hash:  $h\n";
    echo "  Expected:    $expH\n";
    echo "  Hash match:  " . ($h === $expH ? "PASS" : "FAIL") . "\n\n";
}

if (empty($syntaxErrors) && empty($tokenMismatches) && empty($hashMismatches) && empty($origMismatches)) {
    echo "[AUDIT RESULT] CLEAN — All 61 files are 100% token equivalent to baseline.\n";
    exit(0);
} else {
    echo "[AUDIT RESULT] INTEGRITY VIOLATION DETECTED!\n";
    exit(1);
}
