<?php
declare(strict_types=1);

function extractComments(string $source): array {
    $tokens = token_get_all($source);
    $comments = [];
    foreach ($tokens as $t) {
        if (is_array($t) && ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT)) {
            $comments[] = ['type' => token_name($t[0]), 'text' => $t[1], 'line' => $t[2]];
        }
    }
    return $comments;
}

foreach (['SuperAdminDebug.php', 'SuperAdminUsers.php'] as $f) {
    $origFile = "/tmp/lavdin_m2_orig/Services/SuperAdmin/$f";
    $curFile = "app/Services/SuperAdmin/$f";

    $origComments = extractComments(file_get_contents($origFile));
    $curComments = extractComments(file_get_contents($curFile));

    echo "$f:\n";
    echo "  Orig comments count: " . count($origComments) . "\n";
    echo "  Curr comments count: " . count($curComments) . "\n";
}
