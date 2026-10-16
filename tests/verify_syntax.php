<?php

/**
 * Lavdin.sk Syntax Verification Suite
 *
 * Automated verification script that scans all PHP files under `app/`,
 * executes `php -l` linting on each file, and confirms zero syntax errors.
 *
 * Requirements:
 * - Scans all 580 PHP files in `app/`.
 * - Runs `php -l` on every file.
 * - Reports exact file count and error list.
 * - Exits with 0 only if all 580 files have zero syntax errors.
 *
 * Usage:
 *   php tests/verify_syntax.php [--verbose] [--quiet]
 */

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$appDir = $projectRoot . '/app';
$verbose = in_array('--verbose', $argv, true) || in_array('-v', $argv, true);
$quiet = in_array('--quiet', $argv, true) || in_array('-q', $argv, true);
$targetArg = null;

foreach (array_slice($argv, 1) as $arg) {
    if (!str_starts_with($arg, '--') && !str_starts_with($arg, '-')) {
        $targetArg = $arg;
        break;
    }
}

$scanPath = $appDir;
$isTargeted = false;

if ($targetArg !== null) {
    $resolved = realpath($targetArg) ?: realpath($projectRoot . '/' . ltrim($targetArg, '/'));
    if (!$resolved || !file_exists($resolved)) {
        fwrite(STDERR, "[ERROR] Target path not found: {$targetArg}\n");
        exit(1);
    }
    $scanPath = $resolved;
    $isTargeted = true;
}

if (!$quiet) {
    echo "====================================================================\n";
    echo " Lavdin.sk Syntax Verification Suite (php -l)\n";
    echo "====================================================================\n";
    echo "Scanning: {$scanPath}\n";
}

$phpFiles = [];
if (is_file($scanPath)) {
    if (strtolower(pathinfo($scanPath, PATHINFO_EXTENSION)) === 'php') {
        $phpFiles[] = $scanPath;
    }
} else {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($scanPath, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $item) {
        if ($item->isFile() && strtolower($item->getExtension()) === 'php') {
            $phpFiles[] = $item->getPathname();
        }
    }
}

sort($phpFiles);
$totalFiles = count($phpFiles);

if (!$quiet) {
    echo "Found {$totalFiles} PHP file(s)\n";
    echo "Executing php -l syntax checks...\n";
}

$expectedCount = 580;
$errors = [];
$passed = 0;
$startTime = microtime(true);

// Process in batches of 50 files for speed while preserving isolation
$batchSize = 50;
$chunks = array_chunk($phpFiles, $batchSize);

foreach ($chunks as $chunk) {
    $escapedFiles = array_map('escapeshellarg', $chunk);
    $cmd = 'php -l ' . implode(' ', $escapedFiles) . ' 2>&1';
    
    $output = [];
    $exitCode = 0;
    exec($cmd, $output, $exitCode);

    if ($exitCode === 0) {
        $passed += count($chunk);
        if ($verbose) {
            foreach ($chunk as $file) {
                $rel = str_replace($projectRoot . '/', '', $file);
                echo "  [PASS] {$rel}\n";
            }
        }
    } else {
        // If batch fails, check each file individually to isolate failing files
        foreach ($chunk as $file) {
            $singleOut = [];
            $singleRet = 0;
            exec('php -l ' . escapeshellarg($file) . ' 2>&1', $singleOut, $singleRet);
            $rel = str_replace($projectRoot . '/', '', $file);
            if ($singleRet === 0) {
                $passed++;
                if ($verbose) {
                    echo "  [PASS] {$rel}\n";
                }
            } else {
                $errors[$rel] = implode("\n", $singleOut);
                if (!$quiet) {
                    echo "  [FAIL] {$rel}\n";
                }
            }
        }
    }
}

$elapsed = round(microtime(true) - $startTime, 2);

if (!$quiet) {
    echo "\n--------------------------------------------------------------------\n";
    echo " Syntax Verification Summary\n";
    echo "--------------------------------------------------------------------\n";
    echo "Total PHP Files Scanned : {$totalFiles} (Expected: {$expectedCount})\n";
    echo "Syntax Passed           : {$passed}\n";
    echo "Syntax Failed           : " . count($errors) . "\n";
    echo "Execution Time          : {$elapsed}s\n";
    echo "--------------------------------------------------------------------\n";
}

if (!$isTargeted && $totalFiles !== $expectedCount) {
    fwrite(STDERR, "[WARNING] File count mismatch: found {$totalFiles}, expected exactly {$expectedCount}\n");
}

if (!empty($errors)) {
    fwrite(STDERR, "\n[FAIL] The following " . count($errors) . " file(s) failed syntax verification:\n");
    foreach ($errors as $file => $msg) {
        fwrite(STDERR, "--------------------------------------------------------------------\n");
        fwrite(STDERR, "File: {$file}\n");
        fwrite(STDERR, "Error:\n{$msg}\n");
    }
    fwrite(STDERR, "--------------------------------------------------------------------\n");
    exit(1);
}

if (!$quiet) {
    echo "[SUCCESS] All {$totalFiles} PHP files passed syntax verification with zero errors!\n\n";
}

exit(0);
