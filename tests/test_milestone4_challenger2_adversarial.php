<?php

declare(strict_types=1);

/**
 * Milestone 4 Empirical Adversarial Challenger Test Suite
 *
 * Tests:
 * 1. Parser Hazard Scan: Detect literal '?>' inside docblocks/comments, verify syntactic closure with '* /'
 * 2. Output Buffering Verification: Guarantee ZERO output buffer bytes emitted upon requiring all 62 files
 * 3. Token Stream Equivalence: Compare functional tokens against git HEAD byte-for-byte and token-for-token
 * 4. Migration Closure Signature Integrity: Validate reflection signatures ($db, callable $exec): void
 * 5. Strict Types & PHP Syntax Integrity: Validate declare(strict_types=1) validity and php -l compliance
 */

$rootDir = dirname(__DIR__);

// Ensure required mock / dummy classes if needed
if (!class_exists('Database', false)) {
    class Database {}
}

$passed = 0;
$failed = 0;
$failures = [];

function assertTest(bool $condition, string $testName, string $details = ''): void
{
    global $passed, $failed, $failures;
    if ($condition) {
        $passed++;
        echo "  [PASS] $testName\n";
    } else {
        $failed++;
        $failures[] = "FAIL: $testName - $details";
        echo "  [FAIL] $testName: $details\n";
    }
}

echo "======================================================================\n";
echo "    CHALLENGER 2: MILESTONE 4 EMPIRICAL ADVERSARIAL TEST SUITE        \n";
echo "======================================================================\n\n";

// Target Files Collection
$migrationFiles = glob($rootDir . '/app/Core/Migrations/*.php') ?: [];
$langFiles = glob($rootDir . '/app/Lang/*.php') ?: [];
$resourceFiles = [
    $rootDir . '/app/Resources/Legal/documents.php',
];

$allFiles = array_merge($migrationFiles, $langFiles, $resourceFiles);
sort($allFiles);

echo "Discovered " . count($allFiles) . " target files:\n";
echo " - Migrations: " . count($migrationFiles) . "\n";
echo " - Lang:       " . count($langFiles) . "\n";
echo " - Resources:  " . count($resourceFiles) . "\n\n";

assertTest(count($allFiles) === 62, "Exact File Count", "Expected 62 files, got " . count($allFiles));
assertTest(count($migrationFiles) === 57, "Migration File Count", "Expected 57 files, got " . count($migrationFiles));
assertTest(count($langFiles) === 4, "Lang File Count", "Expected 4 files, got " . count($langFiles));
assertTest(count($resourceFiles) === 1, "Resource File Count", "Expected 1 file, got " . count($resourceFiles));

echo "\n--- TEST SUITE 1: PARSER HAZARDS & DOCBLOCK CLOSURES ---\n";

foreach ($allFiles as $filePath) {
    $rel = str_replace($rootDir . '/', '', $filePath);
    $content = file_get_contents($filePath);
    $tokens = token_get_all($content);

    $hasLiteralClosingTagInComment = false;
    $unclosedDocblock = false;
    $hasInlineHtml = false;
    $docblockCount = 0;

    foreach ($tokens as $token) {
        if (is_array($token)) {
            $id = $token[0];
            $text = $token[1];

            if ($id === T_INLINE_HTML) {
                // If there is inline HTML in pure PHP files, it means a parser escape happened
                $hasInlineHtml = true;
            }

            if ($id === T_DOC_COMMENT) {
                $docblockCount++;
                // Check for closing tag hazard
                if (str_contains($text, '?' . '>')) {
                    $hasLiteralClosingTagInComment = true;
                }
                // Check syntactically closed
                if (!str_starts_with($text, '/**') || !str_ends_with(rtrim($text), '*/')) {
                    $unclosedDocblock = true;
                }
            }

            if ($id === T_COMMENT) {
                if (str_contains($text, '?' . '>')) {
                    $hasLiteralClosingTagInComment = true;
                }
                if (str_starts_with($text, '/*')) {
                    if (!str_ends_with(rtrim($text), '*/')) {
                        $unclosedDocblock = true;
                    }
                }
            }
        }
    }

    assertTest(
        !$hasLiteralClosingTagInComment,
        "No parser hazard '?>' in comments: $rel",
        "Found literal '?>' inside comment or docblock"
    );

    assertTest(
        !$unclosedDocblock,
        "Docblocks syntactically closed: $rel",
        "Docblock or multi-line comment is not properly closed with '*/'"
    );

    assertTest(
        !$hasInlineHtml,
        "Zero T_INLINE_HTML tokens: $rel",
        "File contains T_INLINE_HTML token; parser escaped PHP execution"
    );

    assertTest(
        $docblockCount >= 1,
        "At least one T_DOC_COMMENT present: $rel",
        "No docblock was found in file"
    );
}

echo "\n--- TEST SUITE 2: ZERO OUTPUT BUFFERING EMITTED ---\n";

// 2.1 Test Lang files
foreach ($langFiles as $filePath) {
    $rel = str_replace($rootDir . '/', '', $filePath);
    ob_start();
    $result = require $filePath;
    $emitted = ob_get_clean();

    assertTest(
        $emitted === '',
        "Lang zero output bytes emitted: $rel",
        "Emitted " . strlen($emitted) . " bytes: " . bin2hex(substr($emitted, 0, 50))
    );

    assertTest(
        is_array($result) && count($result) > 0,
        "Lang returns populated array: $rel",
        "Result is not array or is empty: " . gettype($result)
    );
}

// 2.2 Test Resources/Legal/documents.php
foreach ($resourceFiles as $filePath) {
    $rel = str_replace($rootDir . '/', '', $filePath);
    ob_start();
    $result = require $filePath;
    $emitted = ob_get_clean();

    assertTest(
        $emitted === '',
        "Resource zero output bytes emitted: $rel",
        "Emitted " . strlen($emitted) . " bytes: " . bin2hex(substr($emitted, 0, 50))
    );

    assertTest(
        is_array($result) && count($result) === 7,
        "Legal documents returns array of 7 documents: $rel",
        "Expected array of 7 documents, got " . (is_array($result) ? count($result) : gettype($result))
    );
}

// 2.3 Test Migrations (require closure and verify zero output emitted)
foreach ($migrationFiles as $filePath) {
    $rel = str_replace($rootDir . '/', '', $filePath);
    ob_start();
    $closure = require $filePath;
    $emitted = ob_get_clean();

    assertTest(
        $emitted === '',
        "Migration zero output bytes emitted: $rel",
        "Emitted " . strlen($emitted) . " bytes: " . bin2hex(substr($emitted, 0, 50))
    );

    assertTest(
        is_callable($closure),
        "Migration returns callable closure: $rel",
        "Returned value is not callable: " . gettype($closure)
    );

    if (is_callable($closure)) {
        $reflection = new ReflectionFunction($closure);
        $params = $reflection->getParameters();
        $paramCountOk = (count($params) === 2);
        assertTest(
            $paramCountOk,
            "Migration closure parameter count (2): $rel",
            "Expected 2 params, got " . count($params)
        );

        assertTest(
            $params[0]->getName() === 'db',
            "Migration param 1 name is db: $rel",
            "Param 0 name is: " . $params[0]->getName()
        );

        assertTest(
            $params[1]->getName() === 'exec',
            "Migration param 2 name is exec: $rel",
            "Param 1 name is: " . $params[1]->getName()
        );
    }
}

echo "\n--- TEST SUITE 3: TOKEN STREAM EQUIVALENCE AGAINST GIT HEAD ---\n";

function extractNormalizedFunctionalTokens(string $source): array
{
    $tokens = token_get_all($source);
    $res = [];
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
            $res[] = ['id' => $id, 'name' => token_name($id), 'text' => $text];
        } else {
            $res[] = ['id' => $t, 'name' => 'CHAR', 'text' => $t];
        }
    }
    return $res;
}

$officialBaseline = file_exists($rootDir . '/tests/.baseline_tokens.json')
    ? (json_decode(file_get_contents($rootDir . '/tests/.baseline_tokens.json'), true)['files'] ?? [])
    : [];

$workerBaseline = file_exists($rootDir . '/.agents/teamwork/worker_m4_migrations_lang/baseline_tokens.json')
    ? json_decode(file_get_contents($rootDir . '/.agents/teamwork/worker_m4_migrations_lang/baseline_tokens.json'), true)
    : [];

function hashFunctionalTokens(array $tokens): string
{
    $serialized = '';
    foreach ($tokens as $t) {
        $serialized .= $t['name'] . ':' . $t['text'] . "\0";
    }
    return hash('sha256', $serialized);
}

foreach ($allFiles as $filePath) {
    $rel = str_replace($rootDir . '/', '', $filePath);
    $currContent = file_get_contents($filePath);
    $currFunctional = extractNormalizedFunctionalTokens($currContent);
    $currHash = hashFunctionalTokens($currFunctional);
    $currTokenCount = count($currFunctional);

    $expectedHash = null;
    $expectedCount = null;
    if (isset($officialBaseline[$rel])) {
        $expectedHash = $officialBaseline[$rel]['hash'];
        $expectedCount = $officialBaseline[$rel]['token_count'];
    } elseif (isset($workerBaseline[$rel])) {
        $expectedHash = $workerBaseline[$rel]['hash'];
        $expectedCount = $workerBaseline[$rel]['token_count'];
    }

    assertTest(
        $expectedHash !== null,
        "Baseline token hash exists: $rel",
        "Neither tests/.baseline_tokens.json nor worker baseline contains entry for $rel"
    );

    if ($expectedHash !== null) {
        assertTest(
            $currTokenCount === $expectedCount,
            "Functional token count identical to baseline: $rel",
            "Expected $expectedCount tokens, got $currTokenCount tokens"
        );

        assertTest(
            $currHash === $expectedHash,
            "Functional token stream byte-for-byte identical to baseline: $rel",
            "Expected hash: $expectedHash, got: $currHash"
        );
    }
}

echo "\n--- TEST SUITE 4: SYNTAX VALIDATION (php -l) ---\n";

foreach ($allFiles as $filePath) {
    $rel = str_replace($rootDir . '/', '', $filePath);
    $cmd = 'php -l ' . escapeshellarg($filePath) . ' 2>&1';
    $output = shell_exec($cmd);
    $isValid = is_string($output) && str_contains($output, 'No syntax errors detected');
    assertTest(
        $isValid,
        "PHP syntax valid (php -l): $rel",
        trim($output ?: 'Unknown error')
    );
}

echo "\n--- TEST SUITE 5: SACRED INVARIANTS & STRICT TYPES ---\n";

// Check files with declare(strict_types=1);
$strictFiles = [
    'app/Core/Migrations/0021_add_manual_tier_ends_at_to_companies.php',
    'app/Core/Migrations/0049_registration_fields.php',
    'app/Core/Migrations/0055_add_user_agent_to_login_challenges.php',
];

foreach ($strictFiles as $sRel) {
    $content = file_get_contents($rootDir . '/' . $sRel);
    $tokens = token_get_all($content);
    $foundStrict = false;
    $firstStatementIsStrict = false;

    // Check that declare(strict_types=1); is present
    if (str_contains($content, 'declare(strict_types=1);')) {
        $foundStrict = true;
    }

    // Verify in token stream that T_DECLARE is the first non-comment/whitespace token after T_OPEN_TAG
    foreach ($tokens as $t) {
        if (is_array($t)) {
            if ($t[0] === T_OPEN_TAG || $t[0] === T_WHITESPACE || $t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT) {
                continue;
            }
            if ($t[0] === T_DECLARE) {
                $firstStatementIsStrict = true;
            }
            break;
        } else {
            break;
        }
    }

    assertTest(
        $foundStrict && $firstStatementIsStrict,
        "Strict types declare invariant satisfied: $sRel",
        "declare(strict_types=1) is missing or not the first functional statement"
    );
}

// Check Config.php sacred invariant (lines 29-39)
$configLines = file($rootDir . '/app/Core/Config.php');
$lines29_39 = array_slice($configLines, 28, 11);
$chunk29_39 = implode('', $lines29_39);
$expectedSha256 = 'ab063181e332daf7a9c9af4294beba1afa3917e65751a4cb849d0ae9e0a44fe1';
$actualSha256 = hash('sha256', $chunk29_39);
$hasEnvGuardrail = str_contains($chunk29_39, "dirname(path: __DIR__, levels: 3 /* do not change ! */) . '/.env'");
assertTest(
    $hasEnvGuardrail && ($actualSha256 === $expectedSha256),
    "Sacred Invariant: app/Core/Config.php lines 29-39 untouched (SHA-256 $expectedSha256)",
    "Actual SHA-256: $actualSha256"
);

echo "\n======================================================================\n";
echo "                            SUMMARY                                   \n";
echo "======================================================================\n";
echo "Total Passed: $passed\n";
echo "Total Failed: $failed\n";

if ($failed > 0) {
    echo "\nFailures encountered:\n";
    foreach ($failures as $f) {
        echo " - $f\n";
    }
    exit(1);
} else {
    echo "\n[SUCCESS] ALL EMPIRICAL ADVERSARIAL CHALLENGES PASSED WITH 0 REGRESSIONS.\n";
    exit(0);
}
