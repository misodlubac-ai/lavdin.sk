<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

// Define database constants if not already set
if (!defined('DB_SERVER')) {
    define('DB_SERVER', 'localhost');
}
if (!defined('DB_USERNAME')) {
    define('DB_USERNAME', 'lavdin');
}
if (!defined('DB_PASSWORD')) {
    define('DB_PASSWORD', 'lavdin_secret');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'lavdin');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', 3306);
}

require_once dirname(__DIR__) . '/app/Core/FileCache.php';
require_once dirname(__DIR__) . '/app/Core/Classes/Database.php';
require_once dirname(__DIR__) . '/app/Core/Helpers/options.php';
require_once dirname(__DIR__) . '/app/Core/Helpers/product_modules.php';
require_once dirname(__DIR__) . '/app/Services/SearchIndexService.php';
require_once dirname(__DIR__) . '/app/Models/Company.php';

use App\Core\Classes\Database;
use App\Models\Company;

echo "====================================================================\n";
echo "=== EMPIRICAL ADVERSARIAL TEST RUNNER: MILESTONE 1 (R1) ============\n";
echo "====================================================================\n\n";

$passedCount = 0;
$failedCount = 0;
$failures = [];

function assertEmpirical(bool $cond, string $desc, string $detail = ''): void
{
    global $passedCount, $failedCount, $failures;
    if ($cond) {
        echo "  [PASS] $desc\n";
        $passedCount++;
    } else {
        echo "  [FAIL] $desc" . ($detail !== '' ? " -> $detail" : "") . "\n";
        $failedCount++;
        $failures[] = $desc . ($detail !== '' ? " ($detail)" : "");
    }
}

class DummyStatement extends \PDOStatement
{
    public function __construct()
    {
    }
}

/**
 * Robust Mock Database simulating MySQL operations, transactions, and tables in-memory.
 */
class EmpiricalMockDatabase extends Database
{
    public array $companies = [];
    public array $users = [];
    public array $options = [];
    public array $companyRoles = [];
    public array $executedQueries = [];
    private int $nextCompanyId = 100;
    private int $nextUserId = 500;
    private int $lastId = 0;
    private bool $inTransaction = false;

    public function __construct()
    {
        // Bypass PDO initialization
    }

    public function query(string $sql, array $params = []): \PDOStatement|false
    {
        $this->executedQueries[] = ['sql' => $sql, 'params' => $params];
        return new DummyStatement();
    }

    public function execute(string $sql, array $params = []): \PDOStatement|false
    {
        $this->executedQueries[] = ['sql' => $sql, 'params' => $params];

        // 1. INSERT INTO companies
        if (stripos($sql, 'INSERT INTO companies') !== false) {
            $companyId = ++$this->nextCompanyId;
            $this->lastId = $companyId;

            // Handle active_modules column presence or absence
            $activeModules = null;
            if (count($params) >= 12) {
                // (name, email, subdomain, street, city, zip, phone, billing_plan, subscription_status, trial_ends_at, marketing_source, active_modules)
                $activeModules = $params[11];
            }

            $this->companies[$companyId] = [
                'id' => $companyId,
                'name' => $params[0] ?? '',
                'email' => $params[1] ?? '',
                'subdomain' => $params[2] ?? '',
                'street' => $params[3] ?? '',
                'city' => $params[4] ?? '',
                'zip' => $params[5] ?? '',
                'phone' => $params[6] ?? '',
                'billing_plan' => $params[7] ?? 'starter',
                'subscription_status' => $params[8] ?? 'trial',
                'trial_ends_at' => $params[9] ?? null,
                'marketing_source' => $params[10] ?? null,
                'active_modules' => $activeModules,
                'owner_id' => null,
            ];
            return new DummyStatement();
        }

        // 2. UPDATE companies SET active_modules
        if (stripos($sql, 'UPDATE companies SET active_modules') !== false) {
            $json = $params[0] ?? null;
            $cid = (int) ($params[1] ?? 0);
            if (isset($this->companies[$cid])) {
                $this->companies[$cid]['active_modules'] = $json;
            }
            return new DummyStatement();
        }

        // 3. UPDATE companies SET owner_id
        if (stripos($sql, 'UPDATE companies SET owner_id') !== false) {
            $ownerId = (int) ($params[0] ?? 0);
            $cid = (int) ($params[1] ?? 0);
            if (isset($this->companies[$cid])) {
                $this->companies[$cid]['owner_id'] = $ownerId;
            }
            return new DummyStatement();
        }

        // 4. INSERT INTO users
        if (stripos($sql, 'INSERT INTO users') !== false) {
            $userId = ++$this->nextUserId;
            $this->lastId = $userId;
            $this->users[$userId] = [
                'id' => $userId,
                'email' => $params[0] ?? '',
                'role' => $params[6] ?? 'company_admin',
                'company_id' => $params[7] ?? 0,
            ];
            return new DummyStatement();
        }

        // 5. INSERT INTO company_roles
        if (stripos($sql, 'INSERT INTO company_roles') !== false) {
            $this->companyRoles[] = [
                'company_id' => $params[0] ?? 0,
                'name' => $params[1] ?? '',
                'permissions' => $params[2] ?? '[]',
            ];
            return new DummyStatement();
        }

        // 6. INSERT INTO lavdin_options
        if (stripos($sql, 'INSERT INTO lavdin_options') !== false) {
            $optName = $params[0] ?? '';
            $optVal = $params[1] ?? '';
            $this->options[$optName] = $optVal;
            return new DummyStatement();
        }

        return new DummyStatement();
    }

    public function fetchRow(string $sql, array $params = []): ?array
    {
        $this->executedQueries[] = ['sql' => $sql, 'params' => $params];

        // 1. SELECT id FROM companies WHERE subdomain = ? LIMIT 1
        if (stripos($sql, 'WHERE subdomain = ?') !== false) {
            $subdomain = strtolower(trim($params[0] ?? ''));
            foreach ($this->companies as $c) {
                if (strtolower($c['subdomain']) === $subdomain) {
                    return ['id' => $c['id'], 'subdomain' => $c['subdomain']];
                }
            }
            return null;
        }

        // 2. SELECT id FROM companies WHERE subdomain = ? OR email = ?
        if (stripos($sql, 'WHERE subdomain = ? OR email = ?') !== false) {
            $subdomain = strtolower(trim($params[0] ?? ''));
            $email = strtolower(trim($params[1] ?? ''));
            foreach ($this->companies as $c) {
                if (strtolower($c['subdomain']) === $subdomain || strtolower($c['email']) === $email) {
                    return ['id' => $c['id'], 'subdomain' => $c['subdomain'], 'email' => $c['email']];
                }
            }
            return null;
        }

        // 3. SearchIndexService company query
        if (stripos($sql, 'SELECT c.id, c.name, c.category_id') !== false) {
            $cid = (int) ($params[0] ?? 0);
            if (isset($this->companies[$cid])) {
                $c = $this->companies[$cid];
                return [
                    'id' => $c['id'],
                    'name' => $c['name'],
                    'category_id' => 1,
                    'city' => $c['city'],
                    'lat' => null,
                    'lng' => null,
                    'is_verified' => 1,
                    'subscription_status' => $c['subscription_status'],
                    'trial_ends_at' => $c['trial_ends_at'],
                ];
            }
            return null;
        }

        return null;
    }

    public function fetchValue(string $sql, array $params = []): mixed
    {
        $this->executedQueries[] = ['sql' => $sql, 'params' => $params];

        // 1. SELECT active_modules FROM companies WHERE id = ?
        if (stripos($sql, 'SELECT active_modules FROM companies WHERE id = ?') !== false) {
            $cid = (int) ($params[0] ?? 0);
            if (isset($this->companies[$cid])) {
                return $this->companies[$cid]['active_modules'];
            }
            return null;
        }

        // 2. SELECT option_value FROM lavdin_options WHERE option_name = ?
        if (stripos($sql, 'FROM lavdin_options WHERE option_name = ?') !== false) {
            $name = $params[0] ?? '';
            return $this->options[$name] ?? null;
        }

        return null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $this->executedQueries[] = ['sql' => $sql, 'params' => $params];
        return [];
    }

    public function lastInsertId(): string
    {
        return (string) $this->lastId;
    }

    public function beginTransaction(): bool
    {
        $this->inTransaction = true;
        return true;
    }

    public function commit(): bool
    {
        $this->inTransaction = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->inTransaction = false;
        return true;
    }
}

// Inject mock database into Database singleton cache
function injectMockDatabase(EmpiricalMockDatabase $mockDb): void
{
    $ref = new ReflectionClass(Database::class);
    $prop = $ref->getProperty('instances');
    $prop->setAccessible(true);
    $key = md5(DB_SERVER . ':' . DB_PORT . ':' . DB_NAME . ':' . DB_USERNAME);
    $instances = [$key => $mockDb];
    $prop->setValue(null, $instances);
}

// ====================================================================
// SECTION 1: Stress-testing Company::generateUniqueSlug()
// ====================================================================
echo "--- 1. Adversarial Stress-Testing Company::generateUniqueSlug() ---\n";

$mockDb = new EmpiricalMockDatabase();
injectMockDatabase($mockDb);

// Pre-seed some existing subdomains
$mockDb->companies[1] = ['id' => 1, 'subdomain' => 'test-salon', 'email' => 's1@test.sk'];
$mockDb->companies[2] = ['id' => 2, 'subdomain' => 'test-salon-2', 'email' => 's2@test.sk'];
$mockDb->companies[3] = ['id' => 3, 'subdomain' => 'admin-1', 'email' => 'adm1@test.sk'];
$mockDb->companies[4] = ['id' => 4, 'subdomain' => 'podnik', 'email' => 'podnik@test.sk'];
$mockDb->companies[5] = ['id' => 5, 'subdomain' => 'gap-salon', 'email' => 'g1@test.sk'];
$mockDb->companies[6] = ['id' => 6, 'subdomain' => 'gap-salon-3', 'email' => 'g3@test.sk']; // Notice gap at gap-salon-2

// 1.1 Pure emojis input
$resEmoji1 = Company::generateUniqueSlug("💇‍♀️", $mockDb);
assertEmpirical($resEmoji1 === 'podnik-2', "Pure single emoji '💇‍♀️' falls back to 'podnik' and advances to 'podnik-2' due to collision", "got: $resEmoji1");

$resEmoji2 = Company::generateUniqueSlug("💈✂️💅✨", $mockDb);
assertEmpirical($resEmoji2 === 'podnik-2', "Multiple pure emojis fallback to 'podnik-2'", "got: $resEmoji2");

// 1.2 Emojis mixed with words
$resEmojiWords = Company::generateUniqueSlug("Barber 💈✂️ Pro", $mockDb);
assertEmpirical($resEmojiWords === 'barber-pro', "Emojis mixed with words 'Barber 💈✂️ Pro' strips emojis to 'barber-pro'", "got: $resEmojiWords");

$resEmojiSurround = Company::generateUniqueSlug("🔥Hot Pizza🔥", $mockDb);
assertEmpirical($resEmojiSurround === 'hot-pizza', "Surrounding emojis '🔥Hot Pizza🔥' trimmed to 'hot-pizza'", "got: $resEmojiSurround");

// 1.3 Multiple consecutive spaces and delimiters
$resSpaces = Company::generateUniqueSlug("   Auto      Servis    24   ", $mockDb);
assertEmpirical($resSpaces === 'auto-servis-24', "Excess whitespace collapsed and trimmed: 'auto-servis-24'", "got: $resSpaces");

$resHyphens = Company::generateUniqueSlug("---Krása---Salón___Štúdio---", $mockDb);
assertEmpirical($resHyphens === 'krasa-salon-studio', "Consecutive hyphens and underscores collapsed: 'krasa-salon-studio'", "got: $resHyphens");

// 1.4 Special symbols & punctuation
$resSymbols = Company::generateUniqueSlug("!@#$%^&*()_+={}[]:;\"'<>?,./~`", $mockDb);
assertEmpirical($resSymbols === 'podnik-2', "Pure punctuation string falls back to 'podnik-2'", "got: $resSymbols");

$resAmp = Company::generateUniqueSlug("Kaderníctvo & Kozmetika (Krása + Štýl)", $mockDb);
assertEmpirical($resAmp === 'kadernictvo-kozmetika-krasa-styl', "Complex business name with ampersand & parentheses produces 'kadernictvo-kozmetika-krasa-styl'", "got: $resAmp");

// 1.5 Full Slovak alphabet diacritics (lowercase and uppercase)
$resSlovakLower = Company::generateUniqueSlug("ľščťžýáíéňäôŕ", $mockDb);
assertEmpirical($resSlovakLower === 'lsctzyaienaor', "All Slovak accented lowercase chars transliterate to 'lsctzyaienaor'", "got: $resSlovakLower");

$resSlovakUpper = Company::generateUniqueSlug("ĽŠČŤŽÝÁÍÉŇÄÔŔ", $mockDb);
assertEmpirical($resSlovakUpper === 'lsctzyaienaor', "All Slovak accented uppercase chars transliterate to 'lsctzyaienaor'", "got: $resSlovakUpper");

$resSlovakPangram = Company::generateUniqueSlug("Žltučký kôň ťahal vôz cez hlboký močiar", $mockDb);
assertEmpirical($resSlovakPangram === 'zltucky-kon-tahal-voz-cez-hlboky-mociar', "Slovak pangram-like sentence produces 'zltucky-kon-tahal-voz-cez-hlboky-mociar'", "got: $resSlovakPangram");

// 1.6 Czech and German diacritics
$resCzech = Company::generateUniqueSlug("Příliš žluťoučký kůň úpěl ďábelské ódy", $mockDb);
assertEmpirical($resCzech === 'prilis-zlutoucky-kun-upel-dabelske-ody', "Czech sentence with ě, ř, ů produces clean ascii slug", "got: $resCzech");

$resGerman = Company::generateUniqueSlug("Große Bäckerei & Café München", $mockDb);
assertEmpirical($resGerman === 'grosse-backerei-cafe-munchen', "German ß, ä, é, ü produces 'grosse-backerei-cafe-munchen'", "got: $resGerman");

// 1.7 Reserved names in various cases and formats
$reservedList = ['admin', 'Admin', 'ADMIN', '  admin  ', 'www', 'WWW', 'api', 'API', 'root', 'ROOT', 'system', 'blog', 'support', 'mail'];
foreach ($reservedList as $resWord) {
    $slugRes = Company::generateUniqueSlug($resWord, $mockDb);
    $base = strtolower(trim($resWord));
    $expectedSuffix = ($base === 'admin') ? 'admin-2' : "{$base}-1"; // admin-1 was pre-seeded
    assertEmpirical($slugRes === $expectedSuffix, "Reserved name '$resWord' avoids collision and produces '$expectedSuffix'", "got: $slugRes");
}

// 1.8 Collision handling
$resColSeq = Company::generateUniqueSlug("Test Salon", $mockDb);
assertEmpirical($resColSeq === 'test-salon-3', "Existing 'test-salon' and 'test-salon-2' advances to 'test-salon-3'", "got: $resColSeq");

$resColGap = Company::generateUniqueSlug("Gap Salon", $mockDb);
assertEmpirical($resColGap === 'gap-salon-2', "Existing 'gap-salon' and 'gap-salon-3' correctly reuses gap 'gap-salon-2'", "got: $resColGap");

// 1.9 Security adversarial inputs
$resSqlInj = Company::generateUniqueSlug("Robert'); DROP TABLE companies;--", $mockDb);
assertEmpirical($resSqlInj === 'robert-drop-table-companies', "SQL injection payload safely converted to 'robert-drop-table-companies'", "got: $resSqlInj");

$resXss = Company::generateUniqueSlug("<script>alert('xss')</script>", $mockDb);
assertEmpirical($resXss === 'script-alert-xss-script', "XSS HTML payload safely converted to 'script-alert-xss-script'", "got: $resXss");

$resNewlines = Company::generateUniqueSlug("Line1\nLine2\r\nLine3\tTab", $mockDb);
assertEmpirical($resNewlines === 'line1-line2-line3-tab', "Newlines and tabs stripped to 'line1-line2-line3-tab'", "got: $resNewlines");

// 1.10 Deep stress: 100 sequential collisions
for ($i = 1; $i <= 100; $i++) {
    $sub = ($i === 1) ? 'mega-salon' : "mega-salon-$i";
    $mockDb->companies[1000 + $i] = ['id' => 1000 + $i, 'subdomain' => $sub, 'email' => "mega{$i}@test.sk"];
}
$res100Col = Company::generateUniqueSlug("Mega Salon", $mockDb);
assertEmpirical($res100Col === 'mega-salon-101', "Resolves 100 consecutive collisions cleanly to 'mega-salon-101'", "got: $res100Col");

// 1.11 Zero-width and skin-tone emoji modifiers
$resZeroWidth = Company::generateUniqueSlug("Krása\u{200B}Salón\u{200D}Štúdio\u{00AD}Extra", $mockDb);
assertEmpirical(
    $resZeroWidth === 'krasasalon-studio-extra' && preg_match('/^[a-z0-9-]+$/', $resZeroWidth) === 1,
    "Zero-width and soft hyphens safely stripped to valid URL slug 'krasasalon-studio-extra'",
    "got: $resZeroWidth"
);

$resSkinTone = Company::generateUniqueSlug("👋🏽 Barber 💈 Stylist 💇🏼‍♀️", $mockDb);
assertEmpirical($resSkinTone === 'barber-stylist', "Skin tone and composite emojis stripped: 'barber-stylist'", "got: $resSkinTone");

// 1.12 Non-Latin alphabets (Cyrillic and East Asian)
$resCyrillic = Company::generateUniqueSlug("Ресторан Москва", $mockDb);
assertEmpirical(preg_match('/^[a-z0-9-]+$/', $resCyrillic) === 1 && strlen($resCyrillic) > 0, "Cyrillic text yields valid URL-safe slug", "got: $resCyrillic");

$resEastAsian = Company::generateUniqueSlug("寿司 居酒屋 東京", $mockDb);
assertEmpirical($resEastAsian === 'podnik-2', "East Asian characters safely fall back to 'podnik-2'", "got: $resEastAsian");

// 1.13 Boundary punctuation wrapping
$resPuncWrap = Company::generateUniqueSlug("...:::Salón Krása:::...", $mockDb);
assertEmpirical($resPuncWrap === 'salon-krasa', "Leading/trailing colon and dot noise trimmed to 'salon-krasa'", "got: $resPuncWrap");

echo "\n";

// ====================================================================
// SECTION 2: Stress-testing Company::register() Active Modules Matrix
// ====================================================================
echo "--- 2. Adversarial Stress-Testing Company::register() Active Modules Matrix ---\n";

function getBaseRegistrationData(array $overrides = []): array
{
    static $counter = 1;
    $idx = $counter++;
    return array_merge([
        'name' => "Firma $idx",
        'email' => "firma{$idx}@priklad.sk",
        'password' => 'SecurePass123!',
        'subdomain' => "firma-{$idx}",
        'firstname' => 'Peter',
        'lastname' => 'Kováč',
        'street' => 'Obchodná 10',
        'city' => 'Bratislava',
        'zip' => '81106',
        'phone' => '+421901112233',
        'active_modules' => [
            'catalog_listing' => true,
            'booking' => true,
            'website' => true,
        ],
    ], $overrides);
}

// 2.1 All 3 active: Website=true, Booking=true, Catalog=true
// 2.1a Empty subdomain MUST fail
$regDb = new EmpiricalMockDatabase();
injectMockDatabase($regDb);
$companyModel = new Company($regDb);

$res2_1a = $companyModel->register(getBaseRegistrationData([
    'name' => 'Kaderníctvo Zora',
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => true],
]));
assertEmpirical(
    $res2_1a['success'] === false && str_contains($res2_1a['error'], 'subdomain'),
    "Combo 1a (All 3 active + empty subdomain) rejects with subdomain required error",
    $res2_1a['error'] ?? 'success'
);

// 2.1b Whitespace-only subdomain MUST fail
$res2_1b = $companyModel->register(getBaseRegistrationData([
    'name' => 'Kaderníctvo Zora',
    'subdomain' => '   ',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => true],
]));
assertEmpirical(
    $res2_1b['success'] === false && str_contains($res2_1b['error'], 'subdomain'),
    "Combo 1b (All 3 active + whitespace subdomain) rejects with subdomain required error",
    $res2_1b['error'] ?? 'success'
);

// 2.1c Valid subdomain MUST succeed
$res2_1c = $companyModel->register(getBaseRegistrationData([
    'name' => 'Kaderníctvo Zora',
    'subdomain' => 'kadernictvo-zora',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => true],
]));
assertEmpirical(
    $res2_1c['success'] === true && $res2_1c['subdomain'] === 'kadernictvo-zora',
    "Combo 1c (All 3 active + valid subdomain) succeeds with specified subdomain",
    $res2_1c['error'] ?? 'ok'
);

// 2.2 Website=false, Booking=true, Catalog=true
// 2.2a Empty subdomain MUST auto-generate clean slug
$res2_2a = $companyModel->register(getBaseRegistrationData([
    'name' => 'Môj Štýlový Salón & Spa',
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false],
]));
assertEmpirical(
    $res2_2a['success'] === true && $res2_2a['subdomain'] === 'moj-stylovy-salon-spa',
    "Combo 2a (Website=false + empty subdomain) auto-generates slug 'moj-stylovy-salon-spa'",
    "got subdomain: " . ($res2_2a['subdomain'] ?? 'none')
);

// 2.2b Custom subdomain specified MUST be preserved
$res2_2b = $companyModel->register(getBaseRegistrationData([
    'name' => 'Môj Štýlový Salón & Spa',
    'subdomain' => 'vlastny-odkaz',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false],
]));
assertEmpirical(
    $res2_2b['success'] === true && $res2_2b['subdomain'] === 'vlastny-odkaz',
    "Combo 2b (Website=false + custom subdomain) respects custom subdomain 'vlastny-odkaz'",
    "got: " . ($res2_2b['subdomain'] ?? 'none')
);

// 2.3 Website=false, Booking=false, Catalog=true (Catalog Only)
$res2_3 = $companyModel->register(getBaseRegistrationData([
    'name' => 'Kaviareň Pohoda',
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => true, 'booking' => false, 'website' => false],
]));
assertEmpirical(
    $res2_3['success'] === true && $res2_3['subdomain'] === 'kaviaren-pohoda',
    "Combo 3 (Catalog only + empty subdomain) succeeds and auto-generates 'kaviaren-pohoda'",
    "got: " . ($res2_3['subdomain'] ?? 'none')
);

// 2.4 Website=false, Booking=true, Catalog=false (Booking Only)
$res2_4 = $companyModel->register(getBaseRegistrationData([
    'name' => 'Dentálna Hygiena Trenčín',
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => false, 'booking' => true, 'website' => false],
]));
assertEmpirical(
    $res2_4['success'] === true && $res2_4['subdomain'] === 'dentalna-hygiena-trencin',
    "Combo 4 (Booking only + empty subdomain) succeeds and auto-generates 'dentalna-hygiena-trencin'",
    "got: " . ($res2_4['subdomain'] ?? 'none')
);

// 2.5 All modules unchecked (Invariant guard)
$res2_5 = $companyModel->register(getBaseRegistrationData([
    'name' => 'Všetko Vypnuté s.r.o.',
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => false, 'booking' => false, 'website' => false],
]));
assertEmpirical(
    $res2_5['success'] === true,
    "Combo 5 (All modules unchecked) guards invariant and registers company",
    $res2_5['error'] ?? 'ok'
);
// Verify catalog_listing was forced to true
$savedModules2_5 = json_decode($regDb->companies[$res2_5['company_id']]['active_modules'], true);
assertEmpirical(
    $savedModules2_5['catalog_listing'] === true && $savedModules2_5['website'] === false && $savedModules2_5['booking'] === false,
    "Combo 5 invariant verification: catalog_listing forced true in DB persistence",
    json_encode($savedModules2_5)
);

// 2.6 active_modules omitted entirely (null)
$res2_6a = $companyModel->register(getBaseRegistrationData([
    'name' => 'Firma Bez Modulov',
    'subdomain' => '',
    'active_modules' => null,
]));
assertEmpirical(
    $res2_6a['success'] === false && str_contains($res2_6a['error'], 'subdomain'),
    "Combo 6a (active_modules null + empty subdomain) defaults to website=true and requires subdomain",
    $res2_6a['error'] ?? 'ok'
);

$res2_6b = $companyModel->register(getBaseRegistrationData([
    'name' => 'Firma Bez Modulov',
    'subdomain' => 'bez-modulov',
    'active_modules' => null,
]));
assertEmpirical(
    $res2_6b['success'] === true,
    "Combo 6b (active_modules null + valid subdomain) succeeds with default modules",
    $res2_6b['error'] ?? 'ok'
);

// 2.7 Website=true, Booking=false, Catalog=false (Website Only)
$res2_7a = $companyModel->register(getBaseRegistrationData([
    'name' => 'Iba Webová Stránka',
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => false, 'booking' => false, 'website' => true],
]));
assertEmpirical(
    $res2_7a['success'] === false && str_contains($res2_7a['error'], 'subdomain'),
    "Combo 7a (Website only + empty subdomain) rejects with subdomain required error",
    $res2_7a['error'] ?? 'ok'
);

$res2_7b = $companyModel->register(getBaseRegistrationData([
    'name' => 'Iba Webová Stránka',
    'subdomain' => 'iba-web',
    'active_modules' => ['catalog_listing' => false, 'booking' => false, 'website' => true],
]));
assertEmpirical(
    $res2_7b['success'] === true,
    "Combo 7b (Website only + valid subdomain) succeeds",
    $res2_7b['error'] ?? 'ok'
);

// 2.8 Integer boolean representation (as serialized by JavaScript wizard)
$res2_8a = $companyModel->register(getBaseRegistrationData([
    'name' => 'JS Wizard Registracia',
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => 1, 'booking' => 1, 'website' => 0],
]));
assertEmpirical(
    $res2_8a['success'] === true && $res2_8a['subdomain'] === 'js-wizard-registracia',
    "Combo 8a (JS wizard integer flags {catalog:1, booking:1, website:0} + empty subdomain) succeeds",
    $res2_8a['error'] ?? 'ok'
);

// 2.9 Subdomain security and format validation
$res2_9a = $companyModel->register(getBaseRegistrationData([
    'name' => 'Hack Pokus',
    'subdomain' => 'admin',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false],
]));
assertEmpirical(
    $res2_9a['success'] === false && str_contains($res2_9a['error'], 'rezervovaná'),
    "Combo 9a (Reserved subdomain 'admin' provided explicitly) rejects with reservation error",
    $res2_9a['error'] ?? 'ok'
);

$res2_9b = $companyModel->register(getBaseRegistrationData([
    'name' => 'Hack Pokus 2',
    'subdomain' => 'neplatna.subdomena!',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false],
]));
assertEmpirical(
    $res2_9b['success'] === false && str_contains($res2_9b['error'], 'formát'),
    "Combo 9b (Subdomain with dots/symbols 'neplatna.subdomena!') rejects with format error",
    $res2_9b['error'] ?? 'ok'
);

// 2.10 Auto-generated slug when company name is reserved word
$res2_10 = $companyModel->register(getBaseRegistrationData([
    'name' => 'Admin',
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false],
]));
assertEmpirical(
    $res2_10['success'] === true && $res2_10['subdomain'] === 'admin-1',
    "Combo 10 (Company name 'Admin' + empty subdomain) automatically generates non-reserved 'admin-1' and succeeds",
    $res2_10['error'] ?? 'ok'
);

// 2.11 Auto-generated slug collision resolution
$res2_11 = $companyModel->register(getBaseRegistrationData([
    'name' => 'Admin', // second registration of 'Admin'
    'subdomain' => '',
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => false],
]));
assertEmpirical(
    $res2_11['success'] === true && $res2_11['subdomain'] === 'admin-2',
    "Combo 11 (Second registration of 'Admin') automatically advances collision to 'admin-2' and succeeds",
    $res2_11['error'] ?? 'ok'
);

// 2.12 Existing collision when explicit subdomain supplied
$res2_12 = $companyModel->register(getBaseRegistrationData([
    'name' => 'Iná Firma',
    'subdomain' => 'admin-1', // already used above
    'active_modules' => ['catalog_listing' => true, 'booking' => true, 'website' => true],
]));
assertEmpirical(
    $res2_12['success'] === false && str_contains($res2_12['error'], 'sa už používa'),
    "Combo 12 (Duplicate explicit subdomain 'admin-1') rejects with already used error",
    $res2_12['error'] ?? 'ok'
);

echo "\n";

// ====================================================================
// SECTION 3: Database Persistence Verification & Module Helpers
// ====================================================================
echo "--- 3. Database Persistence Verification of active_modules & Helpers ---\n";

$persistDb = new EmpiricalMockDatabase();
injectMockDatabase($persistDb);
$companyModelPersist = new Company($persistDb);

// Register a company with catalog and booking, without website
$regPersist = $companyModelPersist->register(getBaseRegistrationData([
    'name' => 'Test Persistence Salón',
    'subdomain' => '',
    'active_modules' => [
        'catalog_listing' => true,
        'booking' => true,
        'website' => false,
        'pos' => false,
        'ecommerce' => false,
        'courses' => false,
        'marketing' => false,
    ],
]));

$cid = (int) $regPersist['company_id'];
assertEmpirical($cid > 0, "Registration returned valid company_id: $cid");

// 3.1 Verify raw database persistence
$rawModulesJson = $persistDb->companies[$cid]['active_modules'];
assertEmpirical(!empty($rawModulesJson), "companies.active_modules column is not empty", "got: " . var_export($rawModulesJson, true));

$decodedModules = json_decode($rawModulesJson, true);
assertEmpirical(is_array($decodedModules), "companies.active_modules is valid JSON");
assertEmpirical($decodedModules['catalog_listing'] === true, "Persisted catalog_listing === true");
assertEmpirical($decodedModules['booking'] === true, "Persisted booking === true");
assertEmpirical($decodedModules['website'] === false, "Persisted website === false");

// 3.2 Verify company_get_modules() retrieves correct persisted state
$retrievedModules = company_get_modules($cid, true);
assertEmpirical($retrievedModules['catalog_listing'] === true, "company_get_modules() returns catalog_listing === true");
assertEmpirical($retrievedModules['booking'] === true, "company_get_modules() returns booking === true");
assertEmpirical($retrievedModules['website'] === false, "company_get_modules() returns website === false");

// 3.3 Verify company_has_module() helper
assertEmpirical(company_has_module($cid, 'catalog_listing') === true, "company_has_module(catalog_listing) === true");
assertEmpirical(company_has_module($cid, 'booking') === true, "company_has_module(booking) === true");
assertEmpirical(company_has_module($cid, 'website') === false, "company_has_module(website) === false");
assertEmpirical(company_has_module($cid, 'pos') === false, "company_has_module(pos) === false");

// 3.4 Verify company_set_modules() updates database and in-memory cache
$updateOk = company_set_modules($cid, ['website' => true, 'booking' => false]);
assertEmpirical($updateOk === true, "company_set_modules() returns true on valid update");

$updatedModules = company_get_modules($cid, true);
assertEmpirical($updatedModules['website'] === true, "After company_set_modules, website === true");
assertEmpirical($updatedModules['booking'] === false, "After company_set_modules, booking === false");
assertEmpirical($updatedModules['catalog_listing'] === true, "After company_set_modules, catalog_listing remains true");

// 3.5 Verify options table legacy synchronization
$legacyOpt = get_option("company_{$cid}_active_modules", []);
assertEmpirical(
    in_array('website', $legacyOpt, true) && in_array('catalog_listing', $legacyOpt, true) && !in_array('booking', $legacyOpt, true),
    "Legacy options table company_{$cid}_active_modules synced accurately",
    json_encode($legacyOpt)
);

// 3.6 Verify invariant guard in company_set_modules()
$guardUpdate = company_set_modules($cid, [
    'catalog_listing' => false,
    'booking' => false,
    'website' => false,
]);
assertEmpirical($guardUpdate === true, "company_set_modules() executes when all modules set false");
$guardedModules = company_get_modules($cid, true);
assertEmpirical(
    $guardedModules['catalog_listing'] === true && $guardedModules['booking'] === false && $guardedModules['website'] === false,
    "company_set_modules invariant guard automatically kept catalog_listing === true",
    json_encode($guardedModules)
);

// 3.7 Verify company_set_modules() edge cases
assertEmpirical(company_set_modules(0, ['booking' => true]) === false, "company_set_modules(0) rejects with false");
assertEmpirical(company_set_modules(-10, ['booking' => true]) === false, "company_set_modules(-10) rejects with false");

// 3.8 Partial update array preserves unmentioned active modules
$partialUpdate = company_set_modules($cid, ['pos' => true]);
assertEmpirical($partialUpdate === true, "Partial module update returns true");
$afterPartial = company_get_modules($cid, true);
assertEmpirical(
    $afterPartial['pos'] === true && $afterPartial['catalog_listing'] === true,
    "Partial update successfully enabled 'pos' while preserving 'catalog_listing'",
    json_encode($afterPartial)
);

// 3.9 Static in-memory cache vs fresh fetch
$cachedModules = company_get_modules($cid, false);
assertEmpirical($cachedModules['pos'] === true, "Static in-memory cache hit returns correct state");


echo "\n====================================================================\n";
echo "SUMMARY RESULTS: $passedCount Passed, $failedCount Failed\n";
echo "====================================================================\n";

if ($failedCount > 0) {
    echo "Failures encountered:\n";
    foreach ($failures as $f) {
        echo " - $f\n";
    }
    exit(1);
}

exit(0);
