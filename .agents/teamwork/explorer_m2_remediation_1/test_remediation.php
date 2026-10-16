<?php
declare(strict_types=1);

// Test patching /tmp copies of SuperAdminDebug.php and SuperAdminUsers.php
// to verify zero token differences against /tmp/lavdin_m2_orig

function extractNormalizedFunctionalTokens(string $source): array {
    $tokens = token_get_all($source);
    $res = [];
    foreach ($tokens as $t) {
        if (is_array($t)) {
            $id = $t[0];
            $text = $t[1];
            if ($id === T_COMMENT || $id === T_DOC_COMMENT || $id === T_WHITESPACE) continue;
            if ($id === T_OPEN_TAG) $text = rtrim($text);
            $res[] = ['id' => $id, 'name' => token_name($id), 'text' => $text];
        } else {
            $res[] = ['id' => $t, 'name' => 'CHAR', 'text' => $t];
        }
    }
    return $res;
}

function hashFunctionalTokens(array $tokens): string {
    $serialized = '';
    foreach ($tokens as $t) $serialized .= $t['name'] . ':' . $t['text'] . "\0";
    return hash('sha256', $serialized);
}

// 1. Test SuperAdminDebug.php
$debugSrc = file_get_contents('app/Services/SuperAdmin/SuperAdminDebug.php');

// Fix 1: imports
$origImports = <<<PHP
use Exception;
use PDO;
use App\Core\Classes\Database;
use App\Core\FileCache;
use App\Services\SuperAdmin\SuperAdmin;
use App\Services\SuperAdmin\SuperAdminCompanies;
use App\Core\Auth;
use App\Core\Mail;
use App\Models\Company;

use function defined;
use function in_array;
use function strlen;
PHP;

$curImports = <<<PHP
use App\Core\Auth;
use App\Core\Classes\Database;
use App\Core\FileCache;
use App\Core\Mail;
use App\Models\Company;
use App\Services\SuperAdmin\SuperAdmin;
use App\Services\SuperAdmin\SuperAdminCompanies;
use Exception;

use function defined;
use function in_array;
use function intval;
use function strlen;
PHP;

$debugRemediated = str_replace($curImports, $origImports, $debugSrc);

// Fix 2: 'Mock Company '
$curMock = "'name' => \"Mock Company \$unique\",";
$origMock = "'name' => 'Mock Company ' . \$unique,";
$debugRemediated = str_replace($curMock, $origMock, $debugRemediated);

$origDebugTokens = extractNormalizedFunctionalTokens(file_get_contents('/tmp/lavdin_m2_orig/Services/SuperAdmin/SuperAdminDebug.php'));
$remedDebugTokens = extractNormalizedFunctionalTokens($debugRemediated);

echo "SuperAdminDebug Test:\n";
echo "  Orig token count: " . count($origDebugTokens) . "\n";
echo "  Remediated count: " . count($remedDebugTokens) . "\n";
echo "  Tokens match?     " . ($remedDebugTokens === $origDebugTokens ? "YES! 100% IDENTICAL" : "NO") . "\n";
$baseline = json_decode(file_get_contents('tests/.baseline_tokens.json'), true)['files'];
$debugHash = hashFunctionalTokens($remedDebugTokens);
echo "  Hash matches baseline? " . ($debugHash === $baseline['app/Services/SuperAdmin/SuperAdminDebug.php']['hash'] ? "YES!" : "NO") . "\n\n";

// 2. Test SuperAdminUsers.php
$usersSrc = file_get_contents('app/Services/SuperAdmin/SuperAdminUsers.php');

// Fix 1: imports
$origUsersImports = <<<PHP
use Exception;
use PDO;
use App\Core\Classes\Database;
use App\Services\SuperAdmin\SuperAdmin;
use App\Core\Auth;
PHP;

$curUsersImports = <<<PHP
use App\Core\Auth;
use App\Core\Classes\Database;
use App\Services\SuperAdmin\SuperAdmin;
use Exception;

use function defined;
use function in_array;
PHP;

$usersRemediated = str_replace($curUsersImports, $origUsersImports, $usersSrc);

// Fix 2: catch (\Exception $e)
// Replace catch (Exception $e) with catch (\Exception $e)
$usersRemediated = str_replace('catch (Exception $e)', 'catch (\Exception $e)', $usersRemediated);

// Fix 3: search queries
$usersRemediated = str_replace(
    '$countSql = "SELECT COUNT(*) $baseSql";',
    '$countSql = "SELECT COUNT(*) " . $baseSql;',
    $usersRemediated
);
$usersRemediated = str_replace(
    '$sql = "SELECT u.*, c.name as company_name $baseSql";',
    '$sql = "SELECT u.*, c.name as company_name " . $baseSql;',
    $usersRemediated
);

// Fix 4: injected vars in unsuspendUser
$usersRemediated = str_replace(
    "    public static function unsuspendUser(int \$userId): bool\n    {\n        \$trialValid = null;\n        \$manualValid = null;\n        try {",
    "    public static function unsuspendUser(int \$userId): bool\n    {\n        try {",
    $usersRemediated
);

// Fix 5: isSuperadmin parentheses
$usersRemediated = str_replace(
    '$isSuperadmin = $userRole === \'superadmin\';',
    '$isSuperadmin = ($userRole === \'superadmin\');',
    $usersRemediated
);

// Fix 6: createUser password ternary and dummy password comment
$curCreateUserPwd = "        \$password = \$sendActivation ? bin2hex(random_bytes(16)) : \$data['password'] ?? '';";
$origCreateUserPwd = <<<PHP
        if (\$sendActivation) {
            \$password = bin2hex(random_bytes(16)); // Dummy password
        } else {
            \$password = \$data['password'] ?? '';
        }
PHP;
$usersRemediated = str_replace($curCreateUserPwd, $origCreateUserPwd, $usersRemediated);

// Fix 7: string concatenations in updateRole
$usersRemediated = str_replace(
    '$baseSlug = "firma-$userId";',
    '$baseSlug = \'firma-\' . $userId;',
    $usersRemediated
);

$usersRemediated = str_replace(
    '$subdomain = "$baseSlug-" . $counter++;',
    '$subdomain = $baseSlug . \'-\' . $counter++;',
    $usersRemediated
);

$usersRemediated = str_replace(
    '$messages[] = "Firma \"$displayName\" ($subdomain) bola automaticky vytvorená.";',
    '$messages[] = \'Firma "\' . $displayName . \'" (\' . $subdomain . \') bola automaticky vytvorená.\';',
    $usersRemediated
);

$origUsersTokens = extractNormalizedFunctionalTokens(file_get_contents('/tmp/lavdin_m2_orig/Services/SuperAdmin/SuperAdminUsers.php'));
$remedUsersTokens = extractNormalizedFunctionalTokens($usersRemediated);

echo "SuperAdminUsers Test:\n";
echo "  Orig token count: " . count($origUsersTokens) . "\n";
echo "  Remediated count: " . count($remedUsersTokens) . "\n";
echo "  Tokens match?     " . ($remedUsersTokens === $origUsersTokens ? "YES! 100% IDENTICAL" : "NO") . "\n";
$usersHash = hashFunctionalTokens($remedUsersTokens);
echo "  Hash matches baseline? " . ($usersHash === $baseline['app/Services/SuperAdmin/SuperAdminUsers.php']['hash'] ? "YES!" : "NO") . "\n";

if ($remedUsersTokens !== $origUsersTokens) {
    for ($i = 0; $i < max(count($origUsersTokens), count($remedUsersTokens)); $i++) {
        $ot = $origUsersTokens[$i] ?? null;
        $rt = $remedUsersTokens[$i] ?? null;
        if ($ot !== $rt) {
            echo "First mismatch at index $i:\n";
            echo "  Orig: " . json_encode($ot) . "\n";
            echo "  Remed: " . json_encode($rt) . "\n";
            break;
        }
    }
}
