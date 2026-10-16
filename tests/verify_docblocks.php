<?php

declare(strict_types=1);

/**
 * Verification Test: PHPDoc Documentation Coverage Scanner
 *
 * Programmatically verifies 100% documentation coverage across all 579 PHP files in app/:
 * 1. 100% of files in app/ must have a top-level file or class /** ... * / docblock.
 * 2. 100% of functions and methods in app/Core/ (excl. Migrations), app/Models/, app/Services/,
 *    app/Controllers/, and app/Cron/ must have /** ... * / docblocks.
 * 3. 100% of files in app/Views/, app/Core/Migrations/, app/Lang/, and app/Resources/ must have
 *    a file header docblock explaining purpose and dependencies.
 *
 * Usage:
 *   php tests/verify_docblocks.php                 # Strict mode: exits 0 ONLY if 100% documented
 *   php tests/verify_docblocks.php <target>        # Verify specific file or subsystem directory
 *   php tests/verify_docblocks.php --allow-partial # Report current coverage metrics without exiting 1
 *   php tests/verify_docblocks.php --verbose       # List exact files/methods missing documentation
 *   php tests/verify_docblocks.php --json          # Output summary metrics in JSON format
 *
 * Exit code:
 *   0: 100% documented (or partial allowed via --allow-partial)
 *   1: Incomplete documentation detected (in strict mode)
 */

$rootDir = dirname(__DIR__);
$targetPath = $rootDir . '/app';
$verbose = false;
$allowPartial = false;
$jsonOutput = false;
$specificTarget = null;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--verbose' || $arg === '-v') {
        $verbose = true;
    } elseif ($arg === '--allow-partial') {
        $allowPartial = true;
    } elseif ($arg === '--json') {
        $jsonOutput = true;
    } elseif (!str_starts_with($arg, '--')) {
        $specificTarget = $arg;
    }
}

if ($specificTarget !== null) {
    $fullPath = realpath($specificTarget) ?: realpath($rootDir . '/' . $specificTarget);
    if (!$fullPath || !file_exists($fullPath)) {
        fwrite(STDERR, "[FAIL] Target not found: $specificTarget\n");
        exit(1);
    }
    $targetPath = $fullPath;
}

/**
 * Determines subsystem classification for a given relative path.
 *
 * @param string $relPath
 * @return string
 */
function classifySubsystem(string $relPath): string
{
    if (str_starts_with($relPath, 'app/Core/Migrations/')) {
        return 'Core/Migrations';
    }
    if (str_starts_with($relPath, 'app/Core/')) {
        return 'Core';
    }
    if (str_starts_with($relPath, 'app/Models/')) {
        return 'Models';
    }
    if (str_starts_with($relPath, 'app/Services/')) {
        return 'Services';
    }
    if (str_starts_with($relPath, 'app/Controllers/')) {
        return 'Controllers';
    }
    if (str_starts_with($relPath, 'app/Cron/')) {
        return 'Cron';
    }
    if (str_starts_with($relPath, 'app/Views/')) {
        return 'Views';
    }
    if (str_starts_with($relPath, 'app/Lang/')) {
        return 'Lang';
    }
    if (str_starts_with($relPath, 'app/Resources/')) {
        return 'Resources';
    }
    return 'Other';
}

/**
 * Whether the subsystem requires function and method-level docblocks.
 *
 * @param string $subsystem
 * @return bool
 */
function requiresMethodDocblocks(string $subsystem): bool
{
    return in_array($subsystem, ['Core', 'Models', 'Services', 'Controllers', 'Cron'], true);
}

/**
 * Analyzes a PHP file and returns documentation metrics.
 *
 * @param string $filePath
 * @param string $subsystem
 * @return array{
 *     has_file_header: bool,
 *     total_methods: int,
 *     documented_methods: int,
 *     missing_methods: list<string>
 * }
 */
function analyzeFileDocumentation(string $filePath, string $subsystem): array
{
    $content = file_get_contents($filePath);
    $tokens = token_get_all($content);
    $tokenCount = count($tokens);

    $hasFileHeader = false;
    $totalMethods = 0;
    $documentedMethods = 0;
    $missingMethods = [];

    // Check for top-level file header docblock or class docblock
    for ($i = 0; $i < $tokenCount; $i++) {
        $t = $tokens[$i];
        if (is_array($t)) {
            if ($t[0] === T_DOC_COMMENT) {
                $hasFileHeader = true;
                break;
            }
            // If we hit class, interface, trait, check if it has a preceding docblock
            if (in_array($t[0], [T_CLASS, T_INTERFACE, T_TRAIT], true)) {
                for ($j = $i - 1; $j >= 0; $j--) {
                    if (is_array($tokens[$j])) {
                        if ($tokens[$j][0] === T_DOC_COMMENT) {
                            $hasFileHeader = true;
                            break;
                        }
                        if ($tokens[$j][0] !== T_WHITESPACE && $tokens[$j][0] !== T_COMMENT && $tokens[$j][0] !== T_FINAL && $tokens[$j][0] !== T_ABSTRACT) {
                            break;
                        }
                    }
                }
                break;
            }
        }
    }

    // Check methods and functions if subsystem requires it
    if (requiresMethodDocblocks($subsystem)) {
        for ($i = 0; $i < $tokenCount; $i++) {
            $t = $tokens[$i];
            if (is_array($t) && $t[0] === T_FUNCTION) {
                // Check if preceded by T_USE (i.e. "use function ...")
                $isUseFunction = false;
                for ($j = $i - 1; $j >= 0; $j--) {
                    if (is_array($tokens[$j])) {
                        if ($tokens[$j][0] === T_USE) {
                            $isUseFunction = true;
                            break;
                        }
                        if ($tokens[$j][0] !== T_WHITESPACE) {
                            break;
                        }
                    }
                }
                if ($isUseFunction) {
                    continue;
                }

                // Get function name
                $funcName = null;
                for ($k = $i + 1; $k < $tokenCount; $k++) {
                    $nextT = $tokens[$k];
                    if (is_array($nextT)) {
                        if ($nextT[0] === T_STRING) {
                            $funcName = $nextT[1];
                            break;
                        }
                        if ($nextT[0] !== T_WHITESPACE && $nextT[0] !== T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG && $nextT[0] !== T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG) {
                            break;
                        }
                    } elseif (is_string($nextT) && $nextT === '&') {
                        continue;
                    } else {
                        break;
                    }
                }

                // Skip anonymous closures
                if ($funcName === null) {
                    continue;
                }

                $totalMethods++;

                // Check backward for docblock
                $hasDoc = false;
                $modifierTokens = [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_FINAL, T_ABSTRACT, T_READONLY];
                for ($j = $i - 1; $j >= 0; $j--) {
                    $prevT = $tokens[$j];
                    if (is_array($prevT)) {
                        if ($prevT[0] === T_DOC_COMMENT) {
                            $hasDoc = true;
                            break;
                        }
                        if ($prevT[0] !== T_WHITESPACE && $prevT[0] !== T_COMMENT && !in_array($prevT[0], $modifierTokens, true)) {
                            // Hit a non-modifier token before finding doc comment
                            break;
                        }
                    } elseif (is_string($prevT) && !in_array($prevT, ['&', ' '], true)) {
                        break;
                    }
                }

                if ($hasDoc) {
                    $documentedMethods++;
                } else {
                    $missingMethods[] = $funcName;
                }
            }
        }
    }

    return [
        'has_file_header'    => $hasFileHeader,
        'total_methods'      => $totalMethods,
        'documented_methods' => $documentedMethods,
        'missing_methods'    => $missingMethods,
    ];
}

// Collect target files
$phpFiles = [];
if (is_file($targetPath)) {
    if (pathinfo($targetPath, PATHINFO_EXTENSION) === 'php') {
        $phpFiles[] = $targetPath;
    }
} else {
    $dirIterator = new RecursiveDirectoryIterator($targetPath, FilesystemIterator::SKIP_DOTS);
    $iterator = new RecursiveIteratorIterator($dirIterator);
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $phpFiles[] = $file->getPathname();
        }
    }
}
sort($phpFiles);

// Aggregation by subsystem
$subsystems = [
    'Core'            => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
    'Core/Migrations' => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
    'Models'          => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
    'Services'        => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
    'Controllers'     => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
    'Cron'            => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
    'Views'           => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
    'Lang'            => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
    'Resources'       => ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []],
];

foreach ($phpFiles as $file) {
    $relPath = str_replace($rootDir . '/', '', $file);
    $subsystem = classifySubsystem($relPath);

    if (!isset($subsystems[$subsystem])) {
        $subsystems[$subsystem] = ['files' => 0, 'headers' => 0, 'methods_total' => 0, 'methods_doc' => 0, 'missing_files' => [], 'missing_methods' => []];
    }

    $analysis = analyzeFileDocumentation($file, $subsystem);

    $subsystems[$subsystem]['files']++;
    if ($analysis['has_file_header']) {
        $subsystems[$subsystem]['headers']++;
    } else {
        $subsystems[$subsystem]['missing_files'][] = $relPath;
    }

    $subsystems[$subsystem]['methods_total'] += $analysis['total_methods'];
    $subsystems[$subsystem]['methods_doc'] += $analysis['documented_methods'];

    if (!empty($analysis['missing_methods'])) {
        $subsystems[$subsystem]['missing_methods'][$relPath] = $analysis['missing_methods'];
    }
}

// Compute global totals
$totalFiles = 0;
$totalHeaders = 0;
$totalMethods = 0;
$totalDocMethods = 0;

foreach ($subsystems as $s => $data) {
    $totalFiles += $data['files'];
    $totalHeaders += $data['headers'];
    $totalMethods += $data['methods_total'];
    $totalDocMethods += $data['methods_doc'];
}

$headerCoveragePct = $totalFiles > 0 ? round(($totalHeaders / $totalFiles) * 100, 1) : 0.0;
$methodCoveragePct = $totalMethods > 0 ? round(($totalDocMethods / $totalMethods) * 100, 1) : 100.0;
$totalElements = $totalFiles + $totalMethods;
$totalDocElements = $totalHeaders + $totalDocMethods;
$overallCoveragePct = $totalElements > 0 ? round(($totalDocElements / $totalElements) * 100, 1) : 0.0;

$isComplete = ($totalHeaders === $totalFiles && $totalDocMethods === $totalMethods);

if ($jsonOutput) {
    echo json_encode([
        'target'           => $targetPath,
        'total_files'      => $totalFiles,
        'total_headers'    => $totalHeaders,
        'header_coverage'  => $headerCoveragePct,
        'total_methods'    => $totalMethods,
        'doc_methods'      => $totalDocMethods,
        'method_coverage'  => $methodCoveragePct,
        'overall_coverage' => $overallCoveragePct,
        'is_complete'      => $isComplete,
        'subsystems'       => $subsystems,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit($isComplete || $allowPartial ? 0 : 1);
}

echo "=== Lavdin Verification: PHPDoc Documentation Coverage ===\n";
echo "Target: " . str_replace($rootDir . '/', '', $targetPath) . "\n\n";

printf(
    "%-18s | %6s | %10s | %8s | %10s | %10s\n",
    "Subsystem",
    "Files",
    "Header Doc",
    "Methods",
    "Method Doc",
    "Coverage"
);
echo str_repeat('-', 78) . "\n";

foreach ($subsystems as $name => $data) {
    if ($data['files'] === 0) {
        continue;
    }
    $hPct = round(($data['headers'] / $data['files']) * 100, 1);
    $mPct = $data['methods_total'] > 0 ? round(($data['methods_doc'] / $data['methods_total']) * 100, 1) : 100.0;

    $subTotal = $data['files'] + $data['methods_total'];
    $subDoc = $data['headers'] + $data['methods_doc'];
    $subPct = round(($subDoc / $subTotal) * 100, 1);

    printf(
        "%-18s | %6d | %4d (%4.1f%%) | %8d | %4d (%4.1f%%) | %7.1f%%\n",
        $name,
        $data['files'],
        $data['headers'],
        $hPct,
        $data['methods_total'],
        $data['methods_doc'],
        $mPct,
        $subPct
    );
}

echo str_repeat('=', 78) . "\n";
printf(
    "%-18s | %6d | %4d (%4.1f%%) | %8d | %4d (%4.1f%%) | %7.1f%%\n\n",
    "TOTAL",
    $totalFiles,
    $totalHeaders,
    $headerCoveragePct,
    $totalMethods,
    $totalDocMethods,
    $methodCoveragePct,
    $overallCoveragePct
);

if ($verbose) {
    echo "--- Verbose Breakdown: Missing Documentation ---\n";
    foreach ($subsystems as $name => $data) {
        if (!empty($data['missing_files'])) {
            echo "\n[$name] Files missing file/class header docblock (" . count($data['missing_files']) . "):\n";
            foreach ($data['missing_files'] as $f) {
                echo "  - $f\n";
            }
        }
        if (!empty($data['missing_methods'])) {
            echo "\n[$name] Methods/Functions missing docblocks:\n";
            foreach ($data['missing_methods'] as $f => $mList) {
                echo "  - $f: " . implode(', ', $mList) . "\n";
            }
        }
    }
    echo "\n";
}

if ($isComplete) {
    echo "[PASS] 100% PHPDoc documentation coverage achieved across all files and methods.\n";
    exit(0);
} elseif ($allowPartial) {
    echo "[INFO] Partial coverage allowed via --allow-partial. Current coverage: $overallCoveragePct%.\n";
    exit(0);
} else {
    echo sprintf(
        "[FAIL] Documentation incomplete: %d file header(s) missing, %d method docblock(s) missing.\n" .
        "       Run with --verbose to list missing items or --allow-partial during active development.\n",
        $totalFiles - $totalHeaders,
        $totalMethods - $totalDocMethods
    );
    exit(1);
}
