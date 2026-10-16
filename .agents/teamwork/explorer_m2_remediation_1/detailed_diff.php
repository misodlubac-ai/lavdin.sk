<?php
declare(strict_types=1);

function getSignificantTokens(string $code): array {
    $tokens = token_get_all($code);
    $sig = [];
    foreach ($tokens as $idx => $t) {
        if (is_array($t)) {
            if ($t[0] !== T_WHITESPACE && $t[0] !== T_COMMENT && $t[0] !== T_DOC_COMMENT) {
                $sig[] = [
                    'id' => $t[0],
                    'name' => token_name($t[0]),
                    'text' => $t[1],
                    'line' => $t[2],
                ];
            }
        } else {
            $prevLine = !empty($sig) ? $sig[count($sig) - 1]['line'] : 1;
            $sig[] = [
                'id' => ord($t),
                'name' => 'CHAR',
                'text' => $t,
                'line' => $prevLine,
            ];
        }
    }
    return $sig;
}

function fullDiff(string $fileName): void {
    echo "========================================================\n";
    echo "FULL TOKEN DIFF FOR $fileName\n";
    echo "========================================================\n";
    $origFile = "/tmp/lavdin_m2_orig/Services/SuperAdmin/$fileName";
    $curFile = "app/Services/SuperAdmin/$fileName";

    $origTokens = getSignificantTokens(file_get_contents($origFile));
    $curTokens = getSignificantTokens(file_get_contents($curFile));

    $origDump = array_map(fn($t) => $t['name'] . ' ' . json_encode($t['text']), $origTokens);
    $curDump = array_map(fn($t) => $t['name'] . ' ' . json_encode($t['text']), $curTokens);

    file_put_contents("/tmp/{$fileName}_orig_tokens.txt", implode("\n", $origDump));
    file_put_contents("/tmp/{$fileName}_cur_tokens.txt", implode("\n", $curDump));

    $diff = shell_exec("diff -u -d /tmp/{$fileName}_orig_tokens.txt /tmp/{$fileName}_cur_tokens.txt");
    file_put_contents("/tmp/{$fileName}_diff.patch", $diff);
    echo "Diff size: " . strlen($diff) . " bytes\n";
}

fullDiff('SuperAdminDebug.php');
fullDiff('SuperAdminUsers.php');
