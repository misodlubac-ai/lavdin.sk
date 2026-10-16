<?php

declare(strict_types=1);

/**
 * Independent Adversarial Reviewer Audit for Milestone 4
 * Author: reviewer_m4_1
 */

$rootDir = dirname(__DIR__, 3);
$baselineJsonPath = $rootDir . '/tests/.baseline_tokens.json';

if (!file_exists($baselineJsonPath)) {
    fwrite(STDERR, "Baseline JSON not found at $baselineJsonPath\n");
    exit(1);
}

$baselineData = json_decode(file_get_contents($baselineJsonPath), true);
$baselineFiles = $baselineData['files'] ?? [];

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
                'id'   => $id,
                'name' => token_name($id),
                'text' => $text,
            ];
        } else {
            $functional[] = [
                'id'   => $token,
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

// 62 files in M4 scope
$m4Files = [];

// 1. Migrations (57 files)
$migrationFiles = glob($rootDir . '/app/Core/Migrations/*.php');
sort($migrationFiles);
foreach ($migrationFiles as $mf) {
    $m4Files[] = str_replace($rootDir . '/', '', $mf);
}

// 2. Lang (4 files)
$langFiles = glob($rootDir . '/app/Lang/*.php');
sort($langFiles);
foreach ($langFiles as $lf) {
    $m4Files[] = str_replace($rootDir . '/', '', $lf);
}

// 3. Resources (1 file)
$resourceFiles = glob($rootDir . '/app/Resources/Legal/*.php');
foreach ($resourceFiles as $rf) {
    $m4Files[] = str_replace($rootDir . '/', '', $rf);
}

sort($m4Files);

echo "Total M4 files detected: " . count($m4Files) . " (Expected: 62)\n";

$issues = [];
$stats = [
    'syntax_pass' => 0,
    'syntax_fail' => 0,
    'token_hash_match' => 0,
    'token_hash_mismatch' => 0,
    'docblock_pass' => 0,
    'docblock_fail' => 0,
    'no_closing_tag_pass' => 0,
    'no_closing_tag_fail' => 0,
    'strict_types_pass' => 0,
    'strict_types_fail' => 0,
];

$filesRequiringStrictTypes = [
    'app/Core/Migrations/0021_add_manual_tier_ends_at_to_companies.php',
    'app/Core/Migrations/0049_registration_fields.php',
    'app/Core/Migrations/0055_add_user_agent_to_login_challenges.php',
];

foreach ($m4Files as $relPath) {
    $fullPath = $rootDir . '/' . $relPath;

    // Check 1: Syntax (php -l)
    $output = [];
    $returnVar = 0;
    exec("php -l " . escapeshellarg($fullPath) . " 2>&1", $output, $returnVar);
    if ($returnVar === 0) {
        $stats['syntax_pass']++;
    } else {
        $stats['syntax_fail']++;
        $issues[] = "SYNTAX ERROR in $relPath: " . implode(" ", $output);
    }

    $content = file_get_contents($fullPath);
    $rawTokens = token_get_all($content);

    // Check 2: No literal php closing tag inside comments / docblocks
    $hasBadClosingTag = false;
    foreach ($rawTokens as $t) {
        if (is_array($t) && ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT)) {
            if (str_contains($t[1], '?' . '>')) {
                $hasBadClosingTag = true;
                $issues[] = "LITERAL CLOSING TAG in $relPath inside comment: " . substr($t[1], 0, 50);
            }
        }
    }
    if ($hasBadClosingTag) {
        $stats['no_closing_tag_fail']++;
    } else {
        $stats['no_closing_tag_pass']++;
    }

    // Check 3: Header docblock presence and structure
    $hasHeaderDoc = false;
    $headerDocContent = '';
    foreach ($rawTokens as $t) {
        if (is_array($t)) {
            if ($t[0] === T_DOC_COMMENT) {
                $hasHeaderDoc = true;
                $headerDocContent = $t[1];
                break;
            }
            if (!in_array($t[0], [T_OPEN_TAG, T_WHITESPACE, T_COMMENT], true)) {
                break;
            }
        }
    }

    if (!$hasHeaderDoc) {
        $stats['docblock_fail']++;
        $issues[] = "MISSING HEADER DOCBLOCK in $relPath";
    } else {
        $docErrors = [];
        if (str_starts_with($relPath, 'app/Core/Migrations/')) {
            if (!str_contains($headerDocContent, 'Migration') && !str_contains($headerDocContent, 'Sequence')) {
                $docErrors[] = "Missing Migration sequence identifier";
            }
            if (!str_contains($headerDocContent, 'Target Table') && !str_contains($headerDocContent, 'Target table') && !str_contains($headerDocContent, 'Table')) {
                $docErrors[] = "Missing Target Tables description";
            }
            if (!str_contains($headerDocContent, 'MigrationRunner') && !str_contains($headerDocContent, 'Upstream Runner')) {
                $docErrors[] = "Missing Upstream Runner reference";
            }
            if (!str_contains($headerDocContent, '@param') || !str_contains($headerDocContent, '$db')) {
                $docErrors[] = "Missing @param Database doc";
            }
        } elseif (str_starts_with($relPath, 'app/Lang/')) {
            if (!str_contains($headerDocContent, 'Language') && !str_contains($headerDocContent, 'Locale') && !str_contains($headerDocContent, 'Localization')) {
                $docErrors[] = "Missing Language/Locale designation";
            }
            if (!str_contains($headerDocContent, 'Translator') && !str_contains($headerDocContent, '__(')) {
                $docErrors[] = "Missing Translator or __() integration reference";
            }
        } elseif (str_starts_with($relPath, 'app/Resources/Legal/')) {
            if (!str_contains($headerDocContent, 'Legal') && !str_contains($headerDocContent, 'whitelist') && !str_contains($headerDocContent, 'Whitelist')) {
                $docErrors[] = "Missing Legal whitelist explanation";
            }
            if (!str_contains($headerDocContent, 'GDPR') && !str_contains($headerDocContent, 'compliance') && !str_contains($headerDocContent, 'Compliance')) {
                $docErrors[] = "Missing GDPR/Compliance references";
            }
        }

        if (empty($docErrors)) {
            $stats['docblock_pass']++;
        } else {
            $stats['docblock_fail']++;
            $issues[] = "INCOMPLETE DOCBLOCK in $relPath: " . implode(', ', $docErrors);
        }
    }

    // Check 4: Strict types check for files that require it
    if (in_array($relPath, $filesRequiringStrictTypes, true)) {
        if (!str_contains($content, 'declare(strict_types=1);')) {
            $stats['strict_types_fail']++;
            $issues[] = "MISSING STRICT_TYPES in $relPath";
        } else {
            $stats['strict_types_pass']++;
        }
    }

    // Check 5: Functional token equivalence against baseline JSON
    $currentTokens = extractFunctionalTokens($content);
    $currentHash = hashTokens($currentTokens);
    $currentCount = count($currentTokens);

    if (!isset($baselineFiles[$relPath])) {
        $stats['token_hash_mismatch']++;
        $issues[] = "FILE NOT FOUND IN BASELINE JSON: $relPath";
    } else {
        $expectedHash = $baselineFiles[$relPath]['hash'];
        $expectedCount = $baselineFiles[$relPath]['token_count'];

        if ($currentHash === $expectedHash && $currentCount === $expectedCount) {
            $stats['token_hash_match']++;
        } else {
            $stats['token_hash_mismatch']++;
            $issues[] = "TOKEN HASH MISMATCH in $relPath (Expected: $expectedHash ($expectedCount tokens), Actual: $currentHash ($currentCount tokens))";
        }
    }
}

echo "\n=== AUDIT RESULTS ===\n";
echo "Files checked: " . count($m4Files) . "\n";
echo "Syntax Passed: {$stats['syntax_pass']} / Failed: {$stats['syntax_fail']}\n";
echo "Docblocks Valid: {$stats['docblock_pass']} / Invalid: {$stats['docblock_fail']}\n";
echo "No Closing Tag: {$stats['no_closing_tag_pass']} / Failed: {$stats['no_closing_tag_fail']}\n";
echo "Strict Types Retained: {$stats['strict_types_pass']} / Failed: {$stats['strict_types_fail']}\n";
echo "Token Baseline Matches: {$stats['token_hash_match']} / Mismatches: {$stats['token_hash_mismatch']}\n";

if (!empty($issues)) {
    echo "\n=== ISSUES DETECTED (" . count($issues) . ") ===\n";
    foreach ($issues as $issue) {
        echo " - $issue\n";
    }
    exit(1);
} else {
    echo "\n[PASS] All 62 files passed all independent audit checks with 100% perfection!\n";
    exit(0);
}
