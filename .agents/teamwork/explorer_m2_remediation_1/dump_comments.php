<?php
declare(strict_types=1);

function inspectComments(string $path) {
    echo "====================================================\n";
    echo "COMMENTS IN: $path\n";
    echo "====================================================\n";
    $tokens = token_get_all(file_get_contents($path));
    foreach ($tokens as $idx => $t) {
        if (is_array($t) && ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT)) {
            $type = token_name($t[0]);
            $snippet = substr(trim($t[1]), 0, 80);
            $snippet = str_replace(["\r", "\n"], ' ', $snippet);
            echo "Line {$t[2]} [$type]: $snippet...\n";
        }
    }
}

inspectComments('/tmp/lavdin_m2_orig/Services/SuperAdmin/SuperAdminDebug.php');
inspectComments('app/Services/SuperAdmin/SuperAdminDebug.php');
inspectComments('/tmp/lavdin_m2_orig/Services/SuperAdmin/SuperAdminUsers.php');
inspectComments('app/Services/SuperAdmin/SuperAdminUsers.php');
