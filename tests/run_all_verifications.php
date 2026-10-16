<?php

declare(strict_types=1);

/**
 * Master Verification Test Suite Runner
 *
 * Executes the complete programmatic verification pipeline for Lavdin.sk:
 * 1. tests/verify_syntax.php           - Syntax integrity across all 580 PHP files (php -l)
 * 2. tests/verify_sacred_invariants.php - Byte-for-byte sacred .env loader and class aliases
 * 3. tests/verify_tokens.php           - Token stream equivalence (zero functional code drift)
 * 4. tests/verify_docblocks.php        - PHPDoc documentation coverage across all subsystems
 *
 * Usage:
 *   php tests/run_all_verifications.php                 # Strict mode: requires 100% doc coverage
 *   php tests/run_all_verifications.php --allow-partial # Permissive mode for active development milestones
 *   php tests/run_all_verifications.php --verbose       # Detailed output for each verifier
 *
 * Exit code:
 *   0: All verifiers passed successfully.
 *   1: One or more verifiers failed.
 */

$rootDir = dirname(__DIR__);
$testsDir = __DIR__;

$allowPartial = false;
$verbose = false;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--allow-partial') {
        $allowPartial = true;
    } elseif ($arg === '--verbose' || $arg === '-v') {
        $verbose = true;
    }
}

echo "===============================================================================\n";
echo "            LAVDIN.SK MASTER AUTOMATED VERIFICATION SUITE                      \n";
echo "===============================================================================\n";
echo "Root directory:  $rootDir\n";
echo "Mode:            " . ($allowPartial ? "Development (Partial Docblocks Allowed)" : "Strict Acceptance (100% Docblocks Required)") . "\n";
echo "Timestamp:       " . gmdate('Y-m-d\TH:i:s\Z') . "\n";
echo "PHP Version:     " . PHP_VERSION . " (" . PHP_SAPI . ")\n";
echo "===============================================================================\n\n";

$verifiers = [
    [
        'id'          => 'syntax',
        'title'       => 'Syntax Integrity Linter (php -l on 580 files)',
        'script'      => 'verify_syntax.php',
        'args'        => $verbose ? ['--verbose'] : [],
    ],
    [
        'id'          => 'sacred_invariants',
        'title'       => 'Sacred Invariants (Config.php lines 29-39 & Aliases)',
        'script'      => 'verify_sacred_invariants.php',
        'args'        => [],
    ],
    [
        'id'          => 'tokens',
        'title'       => 'Token Stream Equivalence (Zero Functional Code Changes)',
        'script'      => 'verify_tokens.php',
        'args'        => $verbose ? ['--verbose'] : [],
    ],
    [
        'id'          => 'docblocks',
        'title'       => 'PHPDoc Documentation Coverage',
        'script'      => 'verify_docblocks.php',
        'args'        => array_merge(
            $allowPartial ? ['--allow-partial'] : [],
            $verbose ? ['--verbose'] : []
        ),
    ],
];

$results = [];
$totalStart = microtime(true);
$allPassed = true;

foreach ($verifiers as $index => $v) {
    $num = $index + 1;
    $scriptPath = $testsDir . '/' . $v['script'];
    echo ">>> Running [$num/4]: {$v['title']}...\n";

    $argStr = !empty($v['args']) ? ' ' . implode(' ', array_map('escapeshellarg', $v['args'])) : '';
    $cmd = 'php ' . escapeshellarg($scriptPath) . $argStr . ' 2>&1';

    $stepStart = microtime(true);
    $outputLines = [];
    $exitCode = 0;

    // Use exec() with 2>&1 to prevent OS pipe buffer deadlocks
    exec("cd " . escapeshellarg($rootDir) . " && " . $cmd, $outputLines, $exitCode);

    $duration = microtime(true) - $stepStart;
    $passed = ($exitCode === 0);
    if (!$passed) {
        $allPassed = false;
    }

    $combinedOutput = implode("\n", $outputLines);
    if ($verbose || !$passed) {
        echo $combinedOutput . "\n";
    } else {
        // Show last meaningful line
        $nonEmpty = array_values(array_filter($outputLines, fn($l) => trim($l) !== ''));
        $lastLine = end($nonEmpty) ?: ($passed ? '[PASS]' : '[FAIL]');
        echo "    $lastLine\n";
    }

    echo "    " . ($passed ? "[PASS]" : "[FAIL]") . " completed in " . round($duration, 2) . "s\n\n";

    $results[] = [
        'num'      => $num,
        'title'    => $v['title'],
        'passed'   => $passed,
        'duration' => $duration,
        'output'   => $combinedOutput,
    ];
}

$totalDuration = microtime(true) - $totalStart;

echo "===============================================================================\n";
echo "                      VERIFICATION SUITE SUMMARY                               \n";
echo "===============================================================================\n";
printf("%-4s | %-52s | %-8s | %-8s\n", "#", "Verification Suite", "Status", "Duration");
echo str_repeat('-', 79) . "\n";

foreach ($results as $res) {
    printf(
        "%-4d | %-52s | %-8s | %6.2fs\n",
        $res['num'],
        $res['title'],
        $res['passed'] ? 'PASS' : 'FAIL',
        $res['duration']
    );
}

echo str_repeat('=', 79) . "\n";
echo "Total Execution Time: " . round($totalDuration, 2) . "s\n";
echo "Final Verdict:        " . ($allPassed ? "[PASS] ALL VERIFICATIONS PASSED" : "[FAIL] VERIFICATION FAILURES DETECTED") . "\n";
echo "===============================================================================\n\n";

exit($allPassed ? 0 : 1);
