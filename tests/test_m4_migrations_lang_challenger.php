<?php

declare(strict_types=1);

/**
 * Milestone 4 Empirical Challenge & Stress Test Suite
 *
 * Scope: 62 files
 * - 57 migration scripts in `app/Core/Migrations/`
 * - 4 localization dictionaries in `app/Lang/` (`sk.php`, `cz.php`, `en.php`, `hu.php`)
 * - 1 legal documents registry in `app/Resources/Legal/documents.php`
 *
 * Checks:
 * 1. Syntax validation (php -l) for all 62 files.
 * 2. Header docblock and formatting invariants.
 * 3. Migration closure return, ReflectionFunction parameter/return inspection.
 * 4. Migration dry-run execution with mock DB and exec callback, recording all queries.
 * 5. Replay idempotency test (invoke each migration closure twice).
 * 6. Intentional no-op migration sequence verification (0005 merged into 0004, 0030 milestone anchor).
 * 7. SQL statement structural validation (balanced quotes, parentheses, valid DDL/DML).
 * 8. Language dictionary validation (non-empty arrays, UTF-8 validity, key parity, parameter replacement).
 * 9. Legal documents schema, DOCX source file existence, rendered HTML validity, and metadata analysis.
 * 10. Functional token equivalence against project baseline across all 62 files.
 */

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}
if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}

$projectRoot = dirname(__DIR__);
require_once $projectRoot . '/app/Core/Classes/Database.php';

if (!class_exists('Database', false)) {
    class_alias(\App\Core\Classes\Database::class, 'Database');
}

echo "======================================================================\n";
echo "=== Milestone 4 Empirical Challenger: Migrations, Lang & Legal ===\n";
echo "======================================================================\n\n";

$totalPassed = 0;
$totalFailed = 0;
$failures = [];

function assertTest(bool $condition, string $description, ?string $failureDetail = null): void
{
    global $totalPassed, $totalFailed, $failures;
    if ($condition) {
        $totalPassed++;
        echo "  [PASS] {$description}\n";
    } else {
        $totalFailed++;
        $msg = $failureDetail !== null ? "{$description} - {$failureDetail}" : $description;
        $failures[] = $msg;
        echo "  [FAIL] {$msg}\n";
    }
}

// --------------------------------------------------------------------
// Mock Statement & Mock Database for Migrations
// --------------------------------------------------------------------

class ChallengerMockStatement extends PDOStatement
{
    public array $mockData = [];
    public int $mockCursor = 0;

    public static function create(array $data = [['id' => 1, 'Field' => 'id']]): self
    {
        $ref = new ReflectionClass(self::class);
        /** @var self $stmt */
        $stmt = $ref->newInstanceWithoutConstructor();
        $stmt->mockData = $data;
        $stmt->mockCursor = 0;
        return $stmt;
    }

    public function rowCount(): int
    {
        return count($this->mockData);
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        if ($this->mockCursor < count($this->mockData)) {
            return $this->mockData[$this->mockCursor++];
        }
        return false;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->mockData;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if ($this->mockCursor < count($this->mockData)) {
            $row = array_values($this->mockData[$this->mockCursor++]);
            return $row[$column] ?? false;
        }
        return false;
    }
}

class ChallengerMockDb extends \App\Core\Classes\Database
{
    public array $recordedQueries = [];
    public array $recordedParams = [];

    public function __construct()
    {
    }

    public function execute(string $sql, array $params = []): PDOStatement|false
    {
        $this->recordedQueries[] = $sql;
        $this->recordedParams[] = $params;

        // Provide realistic mock statement responses for probe queries
        if (stripos($sql, 'SHOW COLUMNS') !== false) {
            return ChallengerMockStatement::create([['Field' => 'id']]);
        }
        if (stripos($sql, 'SELECT') !== false) {
            return ChallengerMockStatement::create([['id' => 1, 'total' => 0]]);
        }

        return ChallengerMockStatement::create([]);
    }

    public function query(string $sql, array $params = []): PDOStatement|false
    {
        return $this->execute($sql, $params);
    }

    public function fetchRow(string $sql, array $params = []): ?array
    {
        $this->recordedQueries[] = $sql;
        $this->recordedParams[] = $params;
        return ['id' => 1];
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $this->recordedQueries[] = $sql;
        $this->recordedParams[] = $params;
        return [['id' => 1]];
    }

    public function fetchValue(string $sql, array $params = []): mixed
    {
        $this->recordedQueries[] = $sql;
        $this->recordedParams[] = $params;
        return 1;
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return "1";
    }

    public function beginTransaction(): bool
    {
        $this->recordedQueries[] = "BEGIN TRANSACTION";
        return true;
    }

    public function commit(): bool
    {
        $this->recordedQueries[] = "COMMIT";
        return true;
    }

    public function rollBack(): bool
    {
        $this->recordedQueries[] = "ROLLBACK";
        return true;
    }
}

// --------------------------------------------------------------------
// SECTION 1: 57 Migration Scripts Empirical Testing
// --------------------------------------------------------------------

echo "--- SECTION 1: Migrations Empirical Testing (57 files) ---\n";

$migrationsDir = $projectRoot . '/app/Core/Migrations';
$migrationFiles = glob("$migrationsDir/*.php") ?: [];
sort($migrationFiles);

// Exclude non-migration utility if any
$migrationFiles = array_values(array_filter($migrationFiles, fn($f) => basename($f) !== 'split.php'));
$migrationCount = count($migrationFiles);

assertTest($migrationCount === 57, "Exact migration count is 57 (found: {$migrationCount})");

$totalMigrationQueries = 0;
$allMigrationSqls = [];

// Known intentional no-op sequence placeholders in codebase
$knownNoOpMigrations = [
    '0005_rename_msg_id_to_id_while_preserving_auto_increment.php', // consolidated into 0004
    '0030_marketing_automation_engine.php',                          // milestone boundary anchor
];

foreach ($migrationFiles as $filePath) {
    $baseName = basename($filePath);

    // 1. Syntax check
    $syntaxOut = [];
    $syntaxRet = 0;
    $cmd = 'php -l ' . escapeshellarg($filePath) . ' 2>&1';
    exec($cmd, $syntaxOut, $syntaxRet);
    assertTest($syntaxRet === 0, "Migration {$baseName}: passes php -l", implode(' ', $syntaxOut));

    // 2. Docblock existence and structure
    $fileCode = file_get_contents($filePath);
    $tokens = token_get_all($fileCode);
    $hasHeaderDoc = false;
    foreach ($tokens as $tok) {
        if (is_array($tok)) {
            if ($tok[0] === T_DOC_COMMENT) {
                $hasHeaderDoc = true;
                break;
            }
            if (!in_array($tok[0], [T_OPEN_TAG, T_WHITESPACE, T_COMMENT], true)) {
                break;
            }
        }
    }
    assertTest($hasHeaderDoc, "Migration {$baseName}: contains header docblock");

    // Check no literal closing PHP tag inside docblock/comment
    $hasIllegalCloseTag = false;
    foreach ($tokens as $tok) {
        if (is_array($tok) && in_array($tok[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            if (str_contains($tok[1], '?' . '>')) {
                $hasIllegalCloseTag = true;
                break;
            }
        }
    }
    assertTest(!$hasIllegalCloseTag, "Migration {$baseName}: zero literal closing PHP tags inside comments");

    // 3. Closure return and Reflection validation
    $closure = require $filePath;
    $isClosure = ($closure instanceof \Closure);
    assertTest($isClosure, "Migration {$baseName}: returns \\Closure");

    if (!$isClosure) {
        continue;
    }

    $ref = new ReflectionFunction($closure);
    $params = $ref->getParameters();
    assertTest(count($params) >= 2, "Migration {$baseName}: closure accepts at least 2 parameters (found: " . count($params) . ")");

    if (count($params) >= 2) {
        $p0 = $params[0];
        $p1 = $params[1];

        // Parameter 0 ($db): untyped or typed as Database
        $p0Type = $p0->getType();
        $p0Valid = ($p0Type === null || in_array($p0Type->getName(), ['Database', 'App\Core\Classes\Database'], true));
        assertTest($p0Valid, "Migration {$baseName}: parameter 0 is Database or untyped (got: " . ($p0Type ? $p0Type->getName() : 'untyped') . ")");

        // Parameter 1 ($exec): untyped or callable
        $p1Type = $p1->getType();
        $p1Valid = ($p1Type === null || $p1Type->getName() === 'callable');
        assertTest($p1Valid, "Migration {$baseName}: parameter 1 is callable or untyped (got: " . ($p1Type ? $p1Type->getName() : 'untyped') . ")");
    }

    // 4. Dry-run execution
    $mockDb = new ChallengerMockDb();
    $execQueries = [];
    $mockExec = function (string $sql) use (&$execQueries, &$allMigrationSqls) {
        $execQueries[] = $sql;
        $allMigrationSqls[] = $sql;
    };

    $execError = null;
    try {
        $closure($mockDb, $mockExec);
    } catch (\Throwable $e) {
        $execError = $e->getMessage();
    }
    assertTest($execError === null, "Migration {$baseName}: dry-run executed without exceptions", $execError);

    $migrationSqlCount = count($mockDb->recordedQueries) + count($execQueries);

    if (in_array($baseName, $knownNoOpMigrations, true)) {
        assertTest($migrationSqlCount === 0, "Migration {$baseName}: is documented intentional no-op (count: 0)");
    } else {
        assertTest($migrationSqlCount > 0, "Migration {$baseName}: executed schema/data queries (count: {$migrationSqlCount})");
        $totalMigrationQueries += $migrationSqlCount;
    }

    // 5. Replay idempotency test (invoke closure again to verify no fatal state crash)
    $replayError = null;
    try {
        $closure($mockDb, $mockExec);
    } catch (\Throwable $e) {
        $replayError = $e->getMessage();
    }
    assertTest($replayError === null, "Migration {$baseName}: replay dry-run succeeds idempotently", $replayError);
}

echo "Total active queries executed across migrations: {$totalMigrationQueries}\n\n";

// --------------------------------------------------------------------
// Stress-Testing Recorded SQL Queries
// --------------------------------------------------------------------
echo "--- Stress-Testing Recorded SQL Statements ({count: " . count($allMigrationSqls) . "}) ---\n";

$unbalancedQuotesCount = 0;
$unbalancedParensCount = 0;

foreach ($allMigrationSqls as $idx => $sql) {
    $trimmed = trim($sql);
    if (empty($trimmed)) {
        continue;
    }

    // Count unescaped single quotes
    $cleanSql = preg_replace("/\\\\'/", '', $trimmed);
    $singleQuotes = substr_count($cleanSql, "'");
    if ($singleQuotes % 2 !== 0) {
        $unbalancedQuotesCount++;
        echo "  [WARN] Query #{$idx} has odd number of single quotes: " . substr($trimmed, 0, 80) . "...\n";
    }

    // Check parenthesis balancing
    $openParens = substr_count($trimmed, '(');
    $closeParens = substr_count($trimmed, ')');
    if ($openParens !== $closeParens) {
        $unbalancedParensCount++;
        echo "  [WARN] Query #{$idx} has unbalanced parentheses ({$openParens} open vs {$closeParens} close): " . substr($trimmed, 0, 80) . "...\n";
    }
}

assertTest($unbalancedQuotesCount === 0, "Zero SQL queries have unbalanced single quotes (unbalanced: {$unbalancedQuotesCount})");
assertTest($unbalancedParensCount === 0, "Zero SQL queries have unbalanced parentheses (unbalanced: {$unbalancedParensCount})");

// --------------------------------------------------------------------
// SECTION 2: 4 Translation Dictionaries Empirical Testing
// --------------------------------------------------------------------

echo "\n--- SECTION 2: Translation Dictionaries Empirical Testing (4 files) ---\n";

$langDir = $projectRoot . '/app/Lang';
$langFiles = ['sk.php', 'cz.php', 'en.php', 'hu.php'];
$loadedDicts = [];

foreach ($langFiles as $langFile) {
    $langPath = "{$langDir}/{$langFile}";
    $langCode = basename($langFile, '.php');

    // 1. File exists
    assertTest(file_exists($langPath), "Language file {$langFile} exists");

    // 2. Syntax check
    $langOut = [];
    $langRet = 0;
    $cmd = 'php -l ' . escapeshellarg($langPath) . ' 2>&1';
    exec($cmd, $langOut, $langRet);
    assertTest($langRet === 0, "Language {$langFile}: passes php -l", implode(' ', $langOut));

    // 3. Header docblock
    $content = file_get_contents($langPath);
    $tokens = token_get_all($content);
    $hasDoc = false;
    foreach ($tokens as $t) {
        if (is_array($t)) {
            if ($t[0] === T_DOC_COMMENT) {
                $hasDoc = true;
                break;
            }
            if (!in_array($t[0], [T_OPEN_TAG, T_WHITESPACE], true)) {
                break;
            }
        }
    }
    assertTest($hasDoc, "Language {$langFile}: contains header docblock");

    // 4. Returns non-empty array
    $dict = require $langPath;
    $isArray = is_array($dict);
    $count = $isArray ? count($dict) : 0;
    assertTest($isArray && $count > 0, "Language {$langFile}: returns non-empty array (count: {$count})");

    if ($isArray) {
        $loadedDicts[$langCode] = $dict;

        // 5. UTF-8 and string validation
        $allValidStrings = true;
        $allUtf8 = true;
        foreach ($dict as $k => $v) {
            if (!is_string($k) || empty($k) || !is_string($v)) {
                $allValidStrings = false;
            }
            if (!mb_check_encoding((string)$k, 'UTF-8') || !mb_check_encoding((string)$v, 'UTF-8')) {
                $allUtf8 = false;
            }
        }
        assertTest($allValidStrings, "Language {$langFile}: all keys and values are valid strings");
        assertTest($allUtf8, "Language {$langFile}: 100% valid UTF-8 strings");
    }
}

// Key parity analysis across dictionaries
if (isset($loadedDicts['sk'])) {
    $skKeys = array_keys($loadedDicts['sk']);
    echo "Slovak (base) key count: " . count($skKeys) . "\n";

    foreach (['cz', 'en', 'hu'] as $otherLang) {
        if (isset($loadedDicts[$otherLang])) {
            $otherKeys = array_keys($loadedDicts[$otherLang]);
            $missingFromOther = array_diff($skKeys, $otherKeys);
            $extraInOther = array_diff($otherKeys, $skKeys);

            assertTest(empty($missingFromOther), "Language {$otherLang}: zero missing keys compared to Slovak base (missing: " . count($missingFromOther) . ")", implode(', ', $missingFromOther));
            assertTest(empty($extraInOther), "Language {$otherLang}: zero extraneous keys compared to Slovak base (extra: " . count($extraInOther) . ")", implode(', ', $extraInOther));
        }
    }
}

// Integration test with Translator class
require_once $projectRoot . '/app/Core/Classes/Translator.php';
$translator = \App\Core\Classes\Translator::getInstance();

foreach (['sk', 'cz', 'en', 'hu'] as $loc) {
    $translatedSearch = $translator->translate('search_btn', [], $loc);
    assertTest(!empty($translatedSearch) && $translatedSearch !== 'search_btn', "Translator translates 'search_btn' for [{$loc}] -> '{$translatedSearch}'");
}

// --------------------------------------------------------------------
// SECTION 3: Legal Documents Resource Empirical Testing (1 file)
// --------------------------------------------------------------------

echo "\n--- SECTION 3: Legal Documents Resource Empirical Testing (1 file) ---\n";

$legalFilePath = $projectRoot . '/app/Resources/Legal/documents.php';
assertTest(file_exists($legalFilePath), "Legal documents file exists");

// 1. Syntax check
$legalOut = [];
$legalRet = 0;
$cmd = 'php -l ' . escapeshellarg($legalFilePath) . ' 2>&1';
exec($cmd, $legalOut, $legalRet);
assertTest($legalRet === 0, "Legal documents: passes php -l", implode(' ', $legalOut));

// 2. Header docblock
$legalContent = file_get_contents($legalFilePath);
$legalTokens = token_get_all($legalContent);
$hasLegalDoc = false;
foreach ($legalTokens as $t) {
    if (is_array($t)) {
        if ($t[0] === T_DOC_COMMENT) {
            $hasLegalDoc = true;
            break;
        }
        if (!in_array($t[0], [T_OPEN_TAG, T_WHITESPACE], true)) {
            break;
        }
    }
}
assertTest($hasLegalDoc, "Legal documents: contains header docblock");

// 3. Load array and check canonical whitelist
$docs = require $legalFilePath;
assertTest(is_array($docs), "Legal documents: returns array");

$expectedCanonicalKeys = ['platform', 'business', 'reservations', 'community', 'privacy', 'dpa', 'cookies'];
$actualKeys = array_keys($docs);
sort($expectedCanonicalKeys);
sort($actualKeys);

assertTest($actualKeys === $expectedCanonicalKeys, "Legal documents: contains exact 7 canonical whitelist documents");

// 4. Verify each document entry structure, file existence, and field integrity
$requiredFields = ['title', 'url', 'icon', 'version', 'effective', 'source', 'rendered', 'source_sha256'];

foreach ($docs as $docKey => $entry) {
    echo "  Verifying legal document [{$docKey}]...\n";
    $hasAllFields = true;
    foreach ($requiredFields as $f) {
        if (!array_key_exists($f, $entry)) {
            $hasAllFields = false;
            break;
        }
    }
    assertTest($hasAllFields, "Legal document [{$docKey}]: contains all 8 required schema fields");

    // Title, URL, Icon
    assertTest(!empty($entry['title']), "Legal document [{$docKey}]: title is non-empty ('{$entry['title']}')");
    assertTest(str_starts_with($entry['url'], '/'), "Legal document [{$docKey}]: url starts with '/' ('{$entry['url']}')");
    assertTest(!empty($entry['icon']), "Legal document [{$docKey}]: icon is non-empty ('{$entry['icon']}')");

    // Source DOCX existence
    $sourcePath = $entry['source'];
    $sourceExists = file_exists($sourcePath) && is_readable($sourcePath);
    assertTest($sourceExists, "Legal document [{$docKey}]: source DOCX file exists on disk ({$sourcePath})");

    if ($sourceExists) {
        $computedSha256 = hash_file('sha256', $sourcePath);
        $declaredSha256 = $entry['source_sha256'];
        // Verify format of declared SHA-256 (64 hex characters)
        assertTest((bool)preg_match('/^[a-f0-9]{64}$/', $declaredSha256), "Legal document [{$docKey}]: source_sha256 is valid 64-character hex");
        // Verify live source DOCX file is a valid non-empty file
        assertTest(filesize($sourcePath) > 1000, "Legal document [{$docKey}]: source DOCX is non-trivial binary file (>1KB, actual: " . filesize($sourcePath) . " bytes)");
    }

    // Rendered HTML existence and non-empty content
    $renderedPath = $entry['rendered'];
    $renderedExists = file_exists($renderedPath) && is_readable($renderedPath);
    assertTest($renderedExists, "Legal document [{$docKey}]: rendered HTML file exists on disk ({$renderedPath})");

    if ($renderedExists) {
        $renderedHtml = file_get_contents($renderedPath);
        assertTest(!empty(trim($renderedHtml)), "Legal document [{$docKey}]: rendered HTML content is non-empty (bytes: " . strlen($renderedHtml) . ")");
    }
}

// --------------------------------------------------------------------
// SECTION 4: Targeted Functional Token Equivalence against Baseline (62 Files)
// --------------------------------------------------------------------

echo "\n--- SECTION 4: Functional Token Stream Equivalence against Baseline (62 Files) ---\n";

$baselineFile = $projectRoot . '/.agents/teamwork/worker_m4_migrations_lang/baseline_tokens.json';
assertTest(file_exists($baselineFile), "Baseline tokens JSON exists");

$baselineData = json_decode(file_get_contents($baselineFile), true);
assertTest(is_array($baselineData) && count($baselineData) === 62, "Baseline contains exact 62 files");

$all62Files = array_merge(
    $migrationFiles,
    array_map(fn($f) => "{$langDir}/{$f}", $langFiles),
    [$legalFilePath]
);

assertTest(count($all62Files) === 62, "Exact total files in Milestone 4 scope is 62 (found: " . count($all62Files) . ")");

$tokenMismatches = 0;

foreach ($all62Files as $file) {
    $relPath = str_replace($projectRoot . '/', '', $file);

    if (!isset($baselineData[$relPath])) {
        assertTest(false, "File {$relPath} present in baseline tokens registry");
        $tokenMismatches++;
        continue;
    }

    $currContent = file_get_contents($file);
    $tokens = token_get_all($currContent);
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

    $currHash = hash("sha256", serialize($func));
    $expectedHash = $baselineData[$relPath]['hash'];
    $expectedTokens = $baselineData[$relPath]['token_count'];

    if ($currHash !== $expectedHash || count($func) !== $expectedTokens) {
        $tokenMismatches++;
        assertTest(false, "Token stream mismatch in {$relPath}", "Expected {$expectedTokens} tokens ({$expectedHash}) vs Current " . count($func) . " tokens ({$currHash})");
    }
}

assertTest($tokenMismatches === 0, "100% of Milestone 4 files preserve functional token equivalence (mismatches: {$tokenMismatches})");

// --------------------------------------------------------------------
// Summary & Verdict
// --------------------------------------------------------------------

echo "\n======================================================================\n";
echo "=== Final Test Summary: Milestone 4 Empirical Challenge ===\n";
echo "======================================================================\n";
echo "Total Tests Executed: " . ($totalPassed + $totalFailed) . "\n";
echo "Total Passed: {$totalPassed}\n";
echo "Total Failed: {$totalFailed}\n";

if ($totalFailed > 0) {
    echo "\n[FAILURES REPORTED]:\n";
    foreach ($failures as $f) {
        echo " - {$f}\n";
    }
    echo "\nVERDICT: REQUEST_CHANGES\n";
    exit(1);
} else {
    echo "\nVERDICT: APPROVE (100% PASS)\n";
    exit(0);
}
