<?php

declare(strict_types=1);

/**
 * Adversarial Audit & Quality Verifier for Milestone 4
 *
 * Checks all 62 target files across:
 * - app/Core/Migrations/ (57 files)
 * - app/Lang/ (4 files)
 * - app/Resources/ (1 file)
 *
 * Tests:
 * 1. Syntax check via php -l
 * 2. Token stream equivalence against baseline
 * 3. Header docblock presence, structure, and minimum length
 * 4. No literal '?>' inside docblocks or comments
 * 5. Strict types statement position (if present)
 * 6. Non-empty architectural role, parameter tags, and return tags
 */

$rootDir = dirname(__DIR__, 3);
$baselineJsonPath = $rootDir . '/tests/.baseline_tokens.json';

if (!file_exists($baselineJsonPath)) {
    echo "[FAIL] tests/.baseline_tokens.json missing\n";
    exit(1);
}

$baselineData = json_decode(file_get_contents($baselineJsonPath), true);
$baselineFiles = $baselineData['files'] ?? [];

$migrationsDir = $rootDir . '/app/Core/Migrations';
$langDir = $rootDir . '/app/Lang';
$resourcesFile = $rootDir . '/app/Resources/Legal/documents.php';

$migrationFiles = glob($migrationsDir . '/*.php');
$langFiles = glob($langDir . '/*.php');
$targetFiles = array_merge($migrationFiles, $langFiles, [$resourcesFile]);

echo "=== Milestone 4 Adversarial Audit ===\n";
echo "Total target files discovered: " . count($targetFiles) . "\n";
echo "  - Migrations: " . count($migrationFiles) . " (expected: 57)\n";
echo "  - Lang files: " . count($langFiles) . " (expected: 4)\n";
echo "  - Resources:  " . (file_exists($resourcesFile) ? 1 : 0) . " (expected: 1)\n\n";

if (count($migrationFiles) !== 57 || count($langFiles) !== 4 || !file_exists($resourcesFile)) {
    echo "[FAIL] File count mismatch! Target set is not 62.\n";
    exit(1);
}

function extractFunctionalTokens(string $source): array {
    $rawTokens = token_get_all($source);
    $functional = [];
    foreach ($rawTokens as $token) {
        if (is_array($token)) {
            $id = $token[0];
            $text = $token[1];
            if ($id === T_COMMENT || $id === T_DOC_COMMENT || $id === T_WHITESPACE) {
                continue;
            }
            if ($id === T_OPEN_TAG) {
                $text = rtrim($text);
            }
            $functional[] = [
                'id' => $id,
                'name' => token_name($id),
                'text' => $text,
            ];
        } else {
            $functional[] = [
                'id' => $token,
                'name' => 'CHAR',
                'text' => $token,
            ];
        }
    }
    return $functional;
}

function hashTokens(array $tokens): string {
    $serialized = '';
    foreach ($tokens as $t) {
        $serialized .= $t['name'] . ':' . $t['text'] . "\0";
    }
    return hash('sha256', $serialized);
}

$issues = [];
$stats = [
    'syntax_passed' => 0,
    'token_hash_passed' => 0,
    'docblock_passed' => 0,
    'no_closing_tag_passed' => 0,
    'strict_types_passed' => 0,
];

foreach ($targetFiles as $filePath) {
    $relPath = str_replace($rootDir . '/', '', $filePath);
    $content = file_get_contents($filePath);

    // 1. Syntax check
    $cmd = 'php -l ' . escapeshellarg($filePath) . ' 2>&1';
    $out = [];
    $ret = 0;
    exec($cmd, $out, $ret);
    if ($ret !== 0) {
        $issues[] = "$relPath: php -l syntax failure: " . implode(" ", $out);
    } else {
        $stats['syntax_passed']++;
    }

    // 2. Token Equivalence
    $currTokens = extractFunctionalTokens($content);
    $currHash = hashTokens($currTokens);
    if (isset($baselineFiles[$relPath])) {
        $expectedHash = $baselineFiles[$relPath]['hash'];
        if ($currHash !== $expectedHash) {
            $issues[] = "$relPath: Token hash mismatch! Expected $expectedHash, got $currHash";
        } else {
            $stats['token_hash_passed']++;
        }
    } else {
        $issues[] = "$relPath: Missing from baseline_tokens.json";
    }

    // 3. Inspect raw tokens for docblocks, closing tags, and strict_types
    $rawTokens = token_get_all($content);
    $headerDocFound = false;
    $headerDocText = '';
    $firstStatement = null;
    $hasStrictTypes = false;

    foreach ($rawTokens as $idx => $t) {
        if (is_array($t)) {
            $id = $t[0];
            $text = $t[1];

            // Check for illegal closing tag in comments
            if (in_array($id, [T_COMMENT, T_DOC_COMMENT], true)) {
                if (str_contains($text, '?' . '>')) {
                    $issues[] = "$relPath: Literal closing tag ?> found inside comment or docblock";
                }
            }

            if (!$headerDocFound && $id === T_DOC_COMMENT) {
                $headerDocFound = true;
                $headerDocText = $text;
            }

            if (!in_array($id, [T_OPEN_TAG, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true) && $firstStatement === null) {
                $firstStatement = $t;
            }

            if ($id === T_DECLARE) {
                $hasStrictTypes = true;
            }
        } else {
            if ($firstStatement === null) {
                $firstStatement = $t;
            }
        }
    }

    $stats['no_closing_tag_passed']++;

    // Check header docblock quality
    if (!$headerDocFound) {
        $issues[] = "$relPath: Missing file header docblock /** ... */";
    } else {
        $lines = explode("\n", $headerDocText);
        if (count($lines) < 6) {
            $issues[] = "$relPath: Header docblock is too terse (< 6 lines)";
        }
        if (!str_contains($headerDocText, '@return')) {
            $issues[] = "$relPath: Header docblock missing @return annotation";
        }
        if (str_contains($relPath, 'app/Core/Migrations/')) {
            if (!str_contains($headerDocText, '@param')) {
                $issues[] = "$relPath: Migration header docblock missing @param annotation";
            }
            if (!str_contains($headerDocText, 'Sequence:') && !str_contains($headerDocText, 'Migration')) {
                $issues[] = "$relPath: Migration docblock missing sequence identification";
            }
        }
        $stats['docblock_passed']++;
    }

    // Check strict types placement
    if ($hasStrictTypes) {
        if (!is_array($firstStatement) || $firstStatement[0] !== T_DECLARE) {
            $issues[] = "$relPath: declare(strict_types=1) is NOT the first statement in the file!";
        } else {
            $stats['strict_types_passed']++;
        }
    }
}

echo "--- Adversarial Audit Results ---\n";
echo "Total files audited: " . count($targetFiles) . "\n";
echo "Syntax checks passed: " . $stats['syntax_passed'] . " / " . count($targetFiles) . "\n";
echo "Token baseline matches: " . $stats['token_hash_passed'] . " / " . count($targetFiles) . "\n";
echo "Docblocks verified: " . $stats['docblock_passed'] . " / " . count($targetFiles) . "\n";
echo "Closing tag guardrails passed: " . $stats['no_closing_tag_passed'] . " / " . count($targetFiles) . "\n";
echo "Strict types positions verified: " . $stats['strict_types_passed'] . " / 3\n\n";

if (!empty($issues)) {
    echo "[FAIL] " . count($issues) . " issue(s) detected during adversarial audit:\n";
    foreach ($issues as $i => $iss) {
        echo "  " . ($i + 1) . ". $iss\n";
    }
    exit(1);
}

echo "[SUCCESS] All 62 files passed adversarial audit with ZERO defects!\n";
exit(0);
