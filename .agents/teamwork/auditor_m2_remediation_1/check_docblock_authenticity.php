<?php

declare(strict_types=1);

/**
 * Forensic Docblock Authenticity & Substance Verifier
 * Agent: auditor_m2_remediation_1
 */

$projectRoot = dirname(__DIR__, 3);
$files = array_merge(
    glob($projectRoot . '/app/Models/*.php'),
    glob($projectRoot . '/app/Services/*.php'),
    glob($projectRoot . '/app/Services/*/*.php')
);
sort($files);

echo "=== Forensic Docblock Authenticity & Substance Audit ===\n";
echo "Files to check: " . count($files) . "\n\n";

$issues = [];
$emptyDocblocks = 0;
$placeholderDocblocks = 0;
$missingUpstream = 0;
$missingDownstream = 0;
$totalDocblocks = 0;
$totalMethods = 0;
$documentedMethods = 0;

$placeholders = ['TODO', 'FIXME', 'stub', 'placeholder', 'dummy doc', 'asdf'];

foreach ($files as $file) {
    $rel = str_replace($projectRoot . '/', '', $file);
    $content = file_get_contents($file);
    $tokens = token_get_all($content);
    $tokenCount = count($tokens);

    $fileDoc = null;
    $hasHeader = false;

    // Find file header docblock
    for ($i = 0; $i < $tokenCount; $i++) {
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_DOC_COMMENT) {
            $fileDoc = $tokens[$i][1];
            $hasHeader = true;
            break;
        }
        if (is_array($tokens[$i]) && in_array($tokens[$i][0], [T_CLASS, T_INTERFACE, T_TRAIT], true)) {
            break;
        }
    }

    if (!$hasHeader || $fileDoc === null) {
        $issues[] = "$rel: Missing file/class header docblock!";
    } else {
        $totalDocblocks++;
        // Check for Upstream Callers and Downstream Dependencies in header
        if (stripos($fileDoc, 'upstream') === false) {
            $missingUpstream++;
            $issues[] = "$rel: File header missing 'Upstream Callers' documentation!";
        }
        if (stripos($fileDoc, 'downstream') === false && stripos($fileDoc, 'dependencies') === false) {
            $missingDownstream++;
            $issues[] = "$rel: File header missing 'Downstream Dependencies' documentation!";
        }
    }

    // Check all method docblocks
    for ($i = 0; $i < $tokenCount; $i++) {
        $t = $tokens[$i];
        if (is_array($t) && $t[0] === T_DOC_COMMENT) {
            $docText = $t[1];
            $clean = trim(preg_replace('/[\/*\s]+/', ' ', $docText));
            if (strlen($clean) < 15) {
                $emptyDocblocks++;
                $issues[] = "$rel (line {$t[2]}): Suspiciously short docblock: '$docText'";
            }
            foreach ($placeholders as $ph) {
                if (stripos($clean, $ph) !== false) {
                    $placeholderDocblocks++;
                    $issues[] = "$rel (line {$t[2]}): Placeholder '$ph' found in docblock!";
                }
            }
        }

        if (is_array($t) && $t[0] === T_FUNCTION) {
            // Check if use function
            $isUse = false;
            for ($j = $i - 1; $j >= 0; $j--) {
                if (is_array($tokens[$j])) {
                    if ($tokens[$j][0] === T_USE) {
                        $isUse = true;
                        break;
                    }
                    if ($tokens[$j][0] !== T_WHITESPACE) break;
                }
            }
            if ($isUse) continue;

            $funcName = null;
            for ($k = $i + 1; $k < $tokenCount; $k++) {
                if (is_array($tokens[$k]) && $tokens[$k][0] === T_STRING) {
                    $funcName = $tokens[$k][1];
                    break;
                }
                if (is_array($tokens[$k]) && $tokens[$k][0] !== T_WHITESPACE) break;
            }
            if ($funcName === null) continue;

            $totalMethods++;

            // Check if documented
            $hasMethodDoc = false;
            for ($j = $i - 1; $j >= 0; $j--) {
                if (is_array($tokens[$j])) {
                    if ($tokens[$j][0] === T_DOC_COMMENT) {
                        $hasMethodDoc = true;
                        break;
                    }
                    if ($tokens[$j][0] !== T_WHITESPACE && $tokens[$j][0] !== T_COMMENT && !in_array($tokens[$j][0], [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_FINAL, T_ABSTRACT, T_READONLY], true)) {
                        break;
                    }
                }
            }

            if ($hasMethodDoc) {
                $documentedMethods++;
            } else {
                $issues[] = "$rel: Undocumented function/method '$funcName' on line {$t[2]}";
            }
        }
    }
}

echo "Total methods analyzed: $totalMethods\n";
echo "Documented methods:     $documentedMethods (" . round($documentedMethods / max(1, $totalMethods) * 100, 1) . "%)\n";
echo "Empty/Short docblocks:  $emptyDocblocks\n";
echo "Placeholder docblocks:  $placeholderDocblocks\n";
echo "Missing upstream info:  $missingUpstream\n";
echo "Missing downstream info:$missingDownstream\n";
echo "Total issues detected:  " . count($issues) . "\n\n";

if (!empty($issues)) {
    echo "--- Detected Issues ---\n";
    foreach (array_slice($issues, 0, 30) as $iss) {
        echo "  [WARN/FAIL] $iss\n";
    }
    if (count($issues) > 30) {
        echo "  ... and " . (count($issues) - 30) . " more issues.\n";
    }
    exit(1);
} else {
    echo "[PASS] 100% of docblocks are authentic, substantial, and properly structured.\n";
    exit(0);
}
