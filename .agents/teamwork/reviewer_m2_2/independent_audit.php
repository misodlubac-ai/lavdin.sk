<?php

declare(strict_types=1);

$rootDir = '/home/juzer/Documents/lavdin.sk';
$baselineJsonPath = $rootDir . '/tests/.baseline_tokens.json';

if (!file_exists($baselineJsonPath)) {
    fwrite(STDERR, "Baseline tokens json not found!\n");
    exit(1);
}

$baselineData = json_decode(file_get_contents($baselineJsonPath), true);
$baselineFiles = $baselineData['files'] ?? [];

$m2Files = array_merge(
    glob($rootDir . '/app/Models/*.php'),
    glob($rootDir . '/app/Services/*.php'),
    glob($rootDir . '/app/Services/*/*.php')
);
sort($m2Files);

echo "Found " . count($m2Files) . " M2 files.\n\n";

function getSignificantTokens(string $code): array {
    $tokens = token_get_all($code);
    $sig = [];
    foreach ($tokens as $t) {
        if (is_array($t)) {
            $id = $t[0];
            $text = $t[1];
            if ($id !== T_WHITESPACE && $id !== T_COMMENT && $id !== T_DOC_COMMENT) {
                if ($id === T_OPEN_TAG) {
                    $text = rtrim($text);
                }
                $sig[] = [
                    'id' => $id,
                    'name' => token_name($id),
                    'text' => $text,
                ];
            }
        } else {
            $sig[] = [
                'id' => $t,
                'name' => 'CHAR',
                'text' => $t,
            ];
        }
    }
    return $sig;
}

function computeTokenHash(array $tokens): string {
    $serialized = '';
    foreach ($tokens as $t) {
        $serialized .= $t['name'] . ':' . $t['text'] . "\0";
    }
    return hash('sha256', $serialized);
}

$tokenMismatches = [];
$baselineHashMismatches = [];
$closingTagIssues = [];
$removedComments = [];

foreach ($m2Files as $absPath) {
    $relPath = str_replace($rootDir . '/', '', $absPath);
    $origPath = str_replace(['app/Models/', 'app/Services/'], ['/tmp/lavdin_m2_orig/Models/', '/tmp/lavdin_m2_orig/Services/'], $relPath);

    $curCode = file_get_contents($absPath);
    $origCode = file_exists($origPath) ? file_get_contents($origPath) : null;

    // Check closing tag in docblocks or comments
    $allCurTokens = token_get_all($curCode);
    foreach ($allCurTokens as $tok) {
        if (is_array($tok) && ($tok[0] === T_COMMENT || $tok[0] === T_DOC_COMMENT)) {
            if (str_contains($tok[1], '?' . '>')) {
                $closingTagIssues[] = [
                    'file' => $relPath,
                    'line' => $tok[2],
                    'comment' => substr($tok[1], 0, 80)
                ];
            }
        }
    }

    // Check against baseline JSON
    $curSig = getSignificantTokens($curCode);
    $curHash = computeTokenHash($curSig);
    $curCount = count($curSig);

    if (isset($baselineFiles[$relPath])) {
        $expHash = $baselineFiles[$relPath]['hash'];
        $expCount = $baselineFiles[$relPath]['token_count'];
        if ($curHash !== $expHash || $curCount !== $expCount) {
            $baselineHashMismatches[] = [
                'file' => $relPath,
                'expected_hash' => $expHash,
                'actual_hash' => $curHash,
                'expected_count' => $expCount,
                'actual_count' => $curCount,
            ];
        }
    } else {
        $baselineHashMismatches[] = [
            'file' => $relPath,
            'expected_hash' => 'N/A',
            'actual_hash' => $curHash,
            'expected_count' => -1,
            'actual_count' => $curCount,
        ];
    }

    // Check against /tmp/lavdin_m2_orig/
    if ($origCode !== null) {
        $origSig = getSignificantTokens($origCode);
        if (count($origSig) !== count($curSig)) {
            $tokenMismatches[] = [
                'file' => $relPath,
                'error' => "Token count mismatch: Orig " . count($origSig) . " vs Cur " . count($curSig),
            ];
        } else {
            for ($i = 0; $i < count($origSig); $i++) {
                if ($origSig[$i]['id'] !== $curSig[$i]['id'] || $origSig[$i]['text'] !== $curSig[$i]['text']) {
                    $tokenMismatches[] = [
                        'file' => $relPath,
                        'error' => "Token mismatch at pos $i: Orig [" . $origSig[$i]['name'] . ", " . $origSig[$i]['text'] . "] vs Cur [" . $curSig[$i]['name'] . ", " . $curSig[$i]['text'] . "]",
                    ];
                    break;
                }
            }
        }

        // Check if pre-existing comments were preserved
        $origRawTokens = token_get_all($origCode);
        $curRawTokens = token_get_all($curCode);
        $curComments = [];
        foreach ($curRawTokens as $ct) {
            if (is_array($ct) && ($ct[0] === T_COMMENT || $ct[0] === T_DOC_COMMENT)) {
                $curComments[] = trim($ct[1]);
            }
        }
        $curCommentsBlob = implode("\n", $curComments);

        foreach ($origRawTokens as $ot) {
            if (is_array($ot) && $ot[0] === T_COMMENT) {
                $text = trim($ot[1]);
                if (strlen($text) > 8) {
                    $clean = trim(ltrim($text, "/#*-= \t"));
                    if (strlen($clean) > 8 && !str_contains($curCommentsBlob, $clean)) {
                        $removedComments[] = [
                            'file' => $relPath,
                            'line' => $ot[2],
                            'comment' => $text,
                        ];
                    }
                }
            }
        }
    }
}

echo "=== AUDIT SUMMARY ===\n";
echo "Total M2 files examined: " . count($m2Files) . "\n";
echo "Baseline Hash Mismatches: " . count($baselineHashMismatches) . "\n";
foreach ($baselineHashMismatches as $b) {
    echo "  - {$b['file']}: Exp count {$b['expected_count']}, Cur count {$b['actual_count']}\n";
    echo "    Exp hash: {$b['expected_hash']}\n";
    echo "    Act hash: {$b['actual_hash']}\n";
}

echo "Direct Orig Token Mismatches: " . count($tokenMismatches) . "\n";
foreach ($tokenMismatches as $tm) {
    echo "  - {$tm['file']}: {$tm['error']}\n";
}

echo "Literal '?>' in Comments/Docblocks: " . count($closingTagIssues) . "\n";
foreach ($closingTagIssues as $ct) {
    echo "  - {$ct['file']}: line {$ct['line']}: {$ct['comment']}\n";
}

echo "Potentially Removed Developer Comments: " . count($removedComments) . "\n";
foreach ($removedComments as $rc) {
    echo "  - {$rc['file']}: line {$rc['line']}: {$rc['comment']}\n";
}
