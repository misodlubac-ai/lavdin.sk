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

foreach (['SuperAdminDebug.php', 'SuperAdminUsers.php'] as $f) {
    echo "========================================================\n";
    echo "INVENTORY OF DIFFERENCES: $f\n";
    echo "========================================================\n";
    $origFile = "/tmp/lavdin_m2_orig/Services/SuperAdmin/$f";
    $curFile = "app/Services/SuperAdmin/$f";

    $origTokens = getSignificantTokens(file_get_contents($origFile));
    $curTokens = getSignificantTokens(file_get_contents($curFile));

    $i = 0;
    $j = 0;
    $mismatches = 0;

    // Use token dumps diff
    $origDump = array_map(fn($t) => $t['name'] . ' ' . $t['text'], $origTokens);
    $curDump = array_map(fn($t) => $t['name'] . ' ' . $t['text'], $curTokens);

    file_put_contents("/tmp/dump_orig_$f.txt", implode("\n", $origDump));
    file_put_contents("/tmp/dump_cur_$f.txt", implode("\n", $curDump));

    $diff = shell_exec("diff -u /tmp/dump_orig_$f.txt /tmp/dump_cur_$f.txt");
    echo $diff;
}
