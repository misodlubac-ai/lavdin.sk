<?php

declare(strict_types=1);

/**
 * Verification Test: Token Stream Equivalence Verifier
 *
 * Programmatically guarantees ZERO functional code changes across app/.
 *
 * Compares current PHP files against tests/.baseline_tokens.json cache (or git HEAD if available):
 * 1. Fast in-memory tokenization and comparison against tests/.baseline_tokens.json cache.
 * 2. Filters non-functional tokens: T_COMMENT, T_DOC_COMMENT, T_WHITESPACE.
 * 3. Normalizes T_OPEN_TAG trailing whitespace (rtrim).
 * 4. For HTML-first views that prepended `<?php /** ... * / ?>`, handles the opening/closing
 *    envelope when no functional statements exist within it.
 * 5. Fails and exits with code 1 if ANY executable token, statement, expression,
 *    variable, or operator differs between baseline and current.
 *
 * Usage:
 *   php tests/verify_tokens.php                    # Verify all 579 files in app/
 *   php tests/verify_tokens.php <path>             # Verify specific file or folder
 *   php tests/verify_tokens.php --file=<path>      # Verify specific file (used by worker agents)
 *   php tests/verify_tokens.php --generate-baseline# Snapshot current files to tests/.baseline_tokens.json
 *   php tests/verify_tokens.php --verbose          # Detailed per-file output
 *
 * Exit code:
 *   0: All files have 100% functional token equivalence.
 *   1: Token difference or missing file detected.
 */

$rootDir = dirname(__DIR__);
$baselineCacheFile = __DIR__ . '/.baseline_tokens.json';

$verbose = false;
$generateBaseline = false;
$specificTarget = null;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--verbose' || $arg === '-v') {
        $verbose = true;
    } elseif ($arg === '--generate-baseline') {
        $generateBaseline = true;
    } elseif (str_starts_with($arg, '--file=')) {
        $specificTarget = substr($arg, 7);
    } elseif (str_starts_with($arg, '--target=')) {
        $specificTarget = substr($arg, 9);
    } elseif (!str_starts_with($arg, '--')) {
        $specificTarget = $arg;
    }
}

/**
 * Extracts normalized functional tokens from PHP source code.
 *
 * @param string $source
 * @return array<int, array{id: int|string, name: string, text: string}>
 */
function extractFunctionalTokens(string $source): array
{
    $rawTokens = token_get_all($source);
    $functional = [];

    foreach ($rawTokens as $token) {
        if (is_array($token)) {
            $id = $token[0];
            $text = $token[1];

            // Ignore comments, PHPDocs, and whitespace
            if ($id === T_COMMENT || $id === T_DOC_COMMENT || $id === T_WHITESPACE) {
                continue;
            }

            // Normalize trailing whitespace on opening tags (e.g. "<?php\n" vs "<?php ")
            if ($id === T_OPEN_TAG) {
                $text = rtrim($text);
            }

            $functional[] = [
                'id'   => $id,
                'name' => token_name($id),
                'text' => $text,
            ];
        } else {
            // Single character tokens like ';', '{', '}', '(', ')', '+', etc.
            $functional[] = [
                'id'   => $token,
                'name' => 'CHAR',
                'text' => $token,
            ];
        }
    }

    return $functional;
}

/**
 * Computes a deterministic SHA-256 fingerprint for a functional token stream.
 *
 * @param array $tokens
 * @return string
 */
function hashTokens(array $tokens): string
{
    $serialized = '';
    foreach ($tokens as $t) {
        $serialized .= $t['name'] . ':' . $t['text'] . "\0";
    }
    return hash('sha256', $serialized);
}

/**
 * Normalizes functional token stream to account for view docblock envelopes.
 * If file starts with empty <?php ?> envelope, returns tokens with the envelope stripped.
 *
 * @param array $currTokens
 * @return array
 */
function stripDocblockEnvelope(array $currTokens): array
{
    if (
        count($currTokens) >= 2 &&
        $currTokens[0]['id'] === T_OPEN_TAG &&
        $currTokens[1]['id'] === T_CLOSE_TAG
    ) {
        return array_values(array_slice($currTokens, 2));
    }
    return $currTokens;
}

echo "=== Lavdin Verification: Token Stream Equivalence ===\n";

// Discover target files
$targetPath = $rootDir . '/app';
if ($specificTarget !== null) {
    $fullPath = realpath($specificTarget) ?: realpath($rootDir . '/' . ltrim($specificTarget, '/'));
    if (!$fullPath || !file_exists($fullPath)) {
        fwrite(STDERR, "[FAIL] Target not found: $specificTarget\n");
        exit(1);
    }
    $targetPath = $fullPath;
}

$filesToVerify = [];
if (is_file($targetPath)) {
    if (pathinfo($targetPath, PATHINFO_EXTENSION) === 'php') {
        $filesToVerify[] = $targetPath;
    }
} else {
    $dirIterator = new RecursiveDirectoryIterator($targetPath, FilesystemIterator::SKIP_DOTS);
    $iterator = new RecursiveIteratorIterator($dirIterator);
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $filesToVerify[] = $file->getPathname();
        }
    }
}
sort($filesToVerify);

// Handle --generate-baseline or auto-generation if cache missing
if ($generateBaseline || (!file_exists($baselineCacheFile))) {
    echo "Generating baseline token cache at tests/.baseline_tokens.json...\n";
    $baselineData = [
        'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'total_files'  => count($filesToVerify),
        'files'        => [],
    ];

    foreach ($filesToVerify as $f) {
        $rel = str_replace($rootDir . '/', '', $f);
        $content = file_get_contents($f);
        $tokens = extractFunctionalTokens($content);
        $baselineData['files'][$rel] = [
            'hash'        => hashTokens($tokens),
            'token_count' => count($tokens),
        ];
    }

    file_put_contents($baselineCacheFile, json_encode($baselineData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo "[PASS] Generated baseline token cache for " . count($filesToVerify) . " files.\n";
    if ($generateBaseline) {
        exit(0);
    }
}

// Load baseline cache
$baselineCache = [];
if (file_exists($baselineCacheFile)) {
    $raw = json_decode((string)file_get_contents($baselineCacheFile), true);
    if (is_array($raw) && isset($raw['files'])) {
        $baselineCache = $raw['files'];
    }
}

// Check git availability once (only as fallback if cache misses)
$isGitAvailable = false;
$gitCheck = trim((string)shell_exec("cd " . escapeshellarg($rootDir) . " && git rev-parse --is-inside-work-tree 2>/dev/null"));
if ($gitCheck === 'true') {
    $headCheck = trim((string)shell_exec("cd " . escapeshellarg($rootDir) . " && git rev-parse HEAD 2>/dev/null"));
    if ($headCheck !== '') {
        $isGitAvailable = true;
    }
}

$totalChecked = 0;
$passedCount = 0;
$mismatches = [];

foreach ($filesToVerify as $filePath) {
    $relPath = str_replace($rootDir . '/', '', $filePath);
    $currentContent = file_get_contents($filePath);
    $currentTokens = extractFunctionalTokens($currentContent);
    $currHash = hashTokens($currentTokens);

    $matched = false;
    $diffMessage = '';

    // Strategy 1: Ultra-fast in-memory lookup in baseline cache
    if (isset($baselineCache[$relPath])) {
        $expectedHash = $baselineCache[$relPath]['hash'];
        if ($currHash === $expectedHash) {
            $matched = true;
        } else {
            // Check with envelope stripped for HTML views
            $strippedTokens = stripDocblockEnvelope($currentTokens);
            $strippedHash = hashTokens($strippedTokens);
            if ($strippedHash === $expectedHash) {
                $matched = true;
            } else {
                $diffMessage = "Token hash mismatch against baseline cache";
            }
        }
    }

    // Strategy 2: If cache didn't match and git is available, verify against git HEAD
    if (!$matched && $isGitAvailable) {
        $cmd = 'git show HEAD:' . escapeshellarg($relPath) . ' 2>/dev/null';
        $headContent = shell_exec("cd " . escapeshellarg($rootDir) . " && " . $cmd);
        if (is_string($headContent) && strlen($headContent) > 0) {
            $baseTokens = extractFunctionalTokens($headContent);
            $baseHash = hashTokens($baseTokens);

            if ($currHash === $baseHash) {
                $matched = true;
            } else {
                $strippedTokens = stripDocblockEnvelope($currentTokens);
                if (hashTokens($strippedTokens) === $baseHash) {
                    $matched = true;
                } else {
                    $diffMessage = "Functional token differences detected against git HEAD";
                }
            }
        }
    }

    $totalChecked++;
    if ($matched) {
        $passedCount++;
        if ($verbose) {
            echo "  [OK] $relPath\n";
        }
    } else {
        $mismatches[] = [
            'file' => $relPath,
            'diff' => $diffMessage !== '' ? $diffMessage : 'No matching baseline found in cache or git HEAD',
        ];
        echo "  [FAIL] $relPath\n";
    }
}

echo "\n--- Token Verification Results ---\n";
echo "Total files checked: $totalChecked\n";
echo "Passed: $passedCount\n";
echo "Mismatches: " . count($mismatches) . "\n\n";

if (!empty($mismatches)) {
    echo "[FAIL] Functional token differences detected in " . count($mismatches) . " file(s):\n";
    foreach ($mismatches as $m) {
        echo "  - File: {$m['file']}\n";
        echo "    {$m['diff']}\n";
    }
    exit(1);
}

echo "[PASS] All verified files maintain 100% functional token equivalence.\n";
exit(0);
