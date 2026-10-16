<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 3);

function getFiles(string $dir, ?string $exclude = null): array {
    $files = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $f) {
        if ($f->isFile() && $f->getExtension() === 'php') {
            $p = $f->getPathname();
            if ($exclude && str_starts_with($p, $exclude)) {
                continue;
            }
            $files[] = $p;
        }
    }
    return $files;
}

$coreFiles = getFiles($projectRoot . '/app/Core', $projectRoot . '/app/Core/Migrations');
$cronFiles = getFiles($projectRoot . '/app/Cron');
$allFiles = array_merge($coreFiles, $cronFiles);
sort($allFiles);

echo "Total target files: " . count($allFiles) . " (" . count($coreFiles) . " Core, " . count($cronFiles) . " Cron)\n";

$hazards = [];
$unexpectedCloseTags = [];

foreach ($allFiles as $file) {
    $rel = str_replace($projectRoot . '/', '', $file);
    $content = file_get_contents($file);
    $tokens = token_get_all($content);

    // 1. Inspect raw comment blocks via regex
    // Multi-line comments
    if (preg_match_all('/\/\*[\s\S]*?\*\//', $content, $matches, PREG_OFFSET_CAPTURE)) {
        foreach ($matches[0] as $match) {
            $commentText = $match[0];
            $offset = $match[1];
            if (str_contains($commentText, '?' . '>')) {
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                $hazards[] = [
                    'file' => $rel,
                    'line' => $line,
                    'type' => 'block_comment',
                    'snippet' => substr($commentText, 0, 80),
                ];
            }
        }
    }

    // Single-line comments
    if (preg_match_all('/\/\/.*/', $content, $matches, PREG_OFFSET_CAPTURE)) {
        foreach ($matches[0] as $match) {
            $commentText = $match[0];
            $offset = $match[1];
            if (str_contains($commentText, '?' . '>')) {
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                $hazards[] = [
                    'file' => $rel,
                    'line' => $line,
                    'type' => 'line_comment',
                    'snippet' => substr($commentText, 0, 80),
                ];
            }
        }
    }

    // 2. Tokenizer check: verify if any T_CLOSE_TAG exists in pure PHP files
    // In Core and Cron, all files are expected to be pure PHP files (psr-12 / standard PHP classes/scripts with no closing tag).
    foreach ($tokens as $idx => $t) {
        if (is_array($t) && $t[0] === T_CLOSE_TAG) {
            $unexpectedCloseTags[] = [
                'file' => $rel,
                'line' => $t[2],
            ];
        }
    }
}

echo "\n--- HAZARD SCAN RESULTS ---\n";
echo "Literal '?' . '>' in comments: " . count($hazards) . "\n";
if (!empty($hazards)) {
    foreach ($hazards as $h) {
        echo "  [FAIL] {$h['file']}:{$h['line']} ({$h['type']}): {$h['snippet']}\n";
    }
} else {
    echo "  [PASS] Zero literal '?' . '>' hazards found in any comments or docblocks across all 82 files.\n";
}

echo "\nUnexpected T_CLOSE_TAG tokens: " . count($unexpectedCloseTags) . "\n";
if (!empty($unexpectedCloseTags)) {
    foreach ($unexpectedCloseTags as $u) {
        echo "  [NOTICE] T_CLOSE_TAG at {$u['file']}:{$u['line']}\n";
    }
} else {
    echo "  [PASS] Zero T_CLOSE_TAG tokens found (all files are pure PHP with open tag only).\n";
}

if (!empty($hazards)) {
    exit(1);
}
exit(0);
