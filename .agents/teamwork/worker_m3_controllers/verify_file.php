<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 3);
$baselineJsonPath = $projectRoot . '/tests/.baseline_tokens.json';

if (!file_exists($baselineJsonPath)) {
    fwrite(STDERR, "Baseline JSON not found at $baselineJsonPath\n");
    exit(1);
}

$baselineData = json_decode(file_get_contents($baselineJsonPath), true)['files'];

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

$targetFiles = [];
if ($argc > 1) {
    for ($i = 1; $i < $argc; $i++) {
        $arg = $argv[$i];
        if (str_starts_with($arg, '/')) {
            $targetFiles[] = $arg;
        } else {
            $targetFiles[] = $projectRoot . '/' . $arg;
        }
    }
} else {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($projectRoot . '/app/Controllers', FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $item) {
        if ($item->isFile() && $item->getExtension() === 'php') {
            $targetFiles[] = $item->getPathname();
        }
    }
    sort($targetFiles);
}

$errors = 0;
foreach ($targetFiles as $file) {
    $relPath = str_replace($projectRoot . '/', '', $file);
    if (!file_exists($file)) {
        echo "[ERROR] File not found: $relPath\n";
        $errors++;
        continue;
    }

    // 1. Lint syntax
    $cmd = 'php -l ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $output, $code);
    if ($code !== 0) {
        echo "[LINT FAIL] $relPath: " . implode("\n", $output) . "\n";
        $errors++;
        continue;
    }

    // 2. Token equivalence
    if (!isset($baselineData[$relPath])) {
        echo "[WARN] No baseline entry for $relPath\n";
        continue;
    }

    $source = file_get_contents($file);
    $tokens = extractFunctionalTokens($source);
    $hash = hashTokens($tokens);
    $count = count($tokens);

    $expectedHash = $baselineData[$relPath]['hash'];
    $expectedCount = $baselineData[$relPath]['token_count'];

    if ($hash !== $expectedHash || $count !== $expectedCount) {
        echo "[TOKEN MISMATCH] $relPath: Expected {$expectedCount} tokens ({$expectedHash}) vs Current {$count} tokens ({$hash})\n";
        $errors++;
    } else {
        echo "[OK] $relPath ($count tokens, hash match)\n";
    }
}

if ($errors > 0) {
    echo "\nVerification FAILED with $errors error(s).\n";
    exit(1);
} else {
    echo "\nAll " . count($targetFiles) . " target file(s) verified successfully!\n";
    exit(0);
}
