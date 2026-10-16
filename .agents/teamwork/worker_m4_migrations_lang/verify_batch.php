<?php

function verify_file(string $file, array $baseline): array {
    // 1. php -l
    $out = [];
    $ret = 0;
    exec("php -l " . escapeshellarg($file) . " 2>&1", $out, $ret);
    if ($ret !== 0) {
        return ["status" => false, "error" => "Syntax error: " . implode(" ", $out)];
    }

    $content = file_get_contents($file);

    // 2. Docblock existence at beginning of file
    $tokens = token_get_all($content);
    $hasHeaderDoc = false;
    foreach ($tokens as $idx => $t) {
        if (is_array($t)) {
            if ($t[0] === T_DOC_COMMENT) {
                $hasHeaderDoc = true;
                break;
            }
            if (!in_array($t[0], [T_OPEN_TAG, T_WHITESPACE, T_COMMENT], true)) {
                // Encountered code before any doc comment
                break;
            }
        }
    }
    if (!$hasHeaderDoc) {
        return ["status" => false, "error" => "Missing header docblock /** ... */"];
    }

    // 3. No literal closing php tag inside any comment or docblock
    $badSeq = "?" . ">";
    foreach ($tokens as $t) {
        if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            if (str_contains($t[1], $badSeq)) {
                return ["status" => false, "error" => "Literal closing tag found inside comment/docblock!"];
            }
        }
    }

    // 4. Functional tokens match baseline identically
    $func = [];
    foreach ($tokens as $t) {
        $id = is_array($t) ? $t[0] : null;
        $text = is_array($t) ? $t[1] : $t;
        if (in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        if ($id === T_OPEN_TAG) {
            $text = rtrim($text);
        }
        $func[] = [$id, $text];
    }
    $h = hash("sha256", serialize($func));
    if (!isset($baseline[$file])) {
        return ["status" => false, "error" => "File not in baseline: $file"];
    }
    if ($h !== $baseline[$file]["hash"]) {
        return ["status" => false, "error" => "Functional token hash mismatch! Expected: " . $baseline[$file]["hash"] . " Got: " . $h];
    }

    return ["status" => true];
}

$baselineFile = __DIR__ . '/baseline_tokens.json';
if (!file_exists($baselineFile)) {
    echo "Error: baseline_tokens.json missing\n";
    exit(1);
}
$baseline = json_decode(file_get_contents($baselineFile), true);

$targets = $argv;
array_shift($targets); // remove script name

if (empty($targets)) {
    // Check all files in baseline
    $targets = array_keys($baseline);
}

$passed = 0;
$failed = 0;
$errors = [];

foreach ($targets as $f) {
    $res = verify_file($f, $baseline);
    if ($res["status"]) {
        $passed++;
    } else {
        $failed++;
        $errors[$f] = $res["error"];
    }
}

echo "Verification summary: Passed: $passed, Failed: $failed\n";
if (!empty($errors)) {
    echo "Failures:\n";
    foreach ($errors as $f => $err) {
        echo "  - $f: $err\n";
    }
    exit(1);
}

exit(0);
