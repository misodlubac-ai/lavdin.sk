<?php

declare(strict_types=1);

function extractTokens(string $source): array {
    $raw = token_get_all($source);
    $tokens = [];
    foreach ($raw as $t) {
        if (is_array($t)) {
            $id = $t[0];
            $text = $t[1];
            $line = $t[2];
            if ($id === T_COMMENT || $id === T_DOC_COMMENT || $id === T_WHITESPACE) {
                continue;
            }
            if ($id === T_OPEN_TAG) {
                $text = rtrim($text);
            }
            $tokens[] = ['id' => $id, 'name' => token_name($id), 'text' => $text, 'line' => $line];
        } else {
            $prevLine = !empty($tokens) ? end($tokens)['line'] : 1;
            $tokens[] = ['id' => $t, 'name' => 'CHAR', 'text' => $t, 'line' => $prevLine];
        }
    }
    return $tokens;
}

$files = [
    'app/Services/SuperAdmin/SuperAdminDebug.php',
    'app/Services/SuperAdmin/SuperAdminUsers.php',
];

$baselineData = json_decode(file_get_contents('tests/.baseline_tokens.json'), true);

foreach ($files as $relPath) {
    echo "=== Investigating $relPath ===\n";
    $origPath = str_replace('app/Services/', '/tmp/lavdin_m2_orig/Services/', $relPath);
    
    $origTokens = extractTokens(file_get_contents($origPath));
    $currTokens = extractTokens(file_get_contents($relPath));
    $baseEntry = $baselineData['files'][$relPath] ?? null;

    echo "Baseline JSON: token_count=" . ($baseEntry['token_count'] ?? 'N/A') . " hash=" . ($baseEntry['hash'] ?? 'N/A') . "\n";
    echo "Orig /tmp:     token_count=" . count($origTokens) . "\n";
    echo "Curr app:      token_count=" . count($currTokens) . "\n";

    // Compare Orig vs Curr
    if (count($origTokens) !== count($currTokens)) {
        echo "MISMATCH BETWEEN ORIG AND CURR!\n";
    } else {
        echo "Orig /tmp and Curr app token counts are IDENTICAL (" . count($origTokens) . ").\n";
        $diff = false;
        for ($i = 0; $i < count($origTokens); $i++) {
            if ($origTokens[$i]['name'] !== $currTokens[$i]['name'] || $origTokens[$i]['text'] !== $currTokens[$i]['text']) {
                echo "Token mismatch at #$i: Orig=" . $origTokens[$i]['name'] . "('" . $origTokens[$i]['text'] . "') vs Curr=" . $currTokens[$i]['name'] . "('" . $currTokens[$i]['text'] . "')\n";
                $diff = true;
                break;
            }
        }
        if (!$diff) {
            echo "Orig /tmp and Curr app are 100% BYTE-FOR-BYTE TOKEN EQUIVALENT!\n";
        }
    }
    echo "\n";
}
