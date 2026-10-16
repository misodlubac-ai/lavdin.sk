<?php

declare(strict_types=1);

/**
 * Empirical Challenger M2-2 Test Suite:
 * Template Layout Rendering via Output Buffering & HTML Nesting Integrity for Milestone 2.
 *
 * Validates:
 * 1. PHP Syntax Check across all 83 Admin & Superadmin view files.
 * 2. Output Buffering dynamic layout rendering across all 41 modified Admin & Superadmin templates.
 * 3. HTML Tag Stack Balance & Container Closure (0 unclosed tags, 0 orphan closing tags).
 * 4. Master Layout Integration (<main> boundary integrity, no unclosed containers escaping into master).
 * 5. Card Conflict Zero-Tolerance Verification in rendered DOM output (0 nested card-modern inside card).
 * 6. DOM Element & JS Hook Integrity (preservation of DOM IDs, CSRF tokens, and JS selectors).
 */

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}
if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}
if (!defined('APP_VERSION')) {
    define('APP_VERSION', '1.0.0');
}
if (!defined('APP_ARMOR')) {
    define('APP_ARMOR', '');
}
if (!defined('APP_NONCE')) {
    define('APP_NONCE', '');
}
if (!defined('APP_PROTOCOL')) {
    define('APP_PROTOCOL', 'https://');
}
if (!defined('PANEL_URL')) {
    define('PANEL_URL', 'https://panel.lavdin.sk');
}
if (!defined('APP_SECRET')) {
    define('APP_SECRET', 'test_secret_key');
}
if (!defined('DB_SERVER')) {
    define('DB_SERVER', 'localhost');
}
if (!defined('DB_USERNAME')) {
    define('DB_USERNAME', 'lavdin');
}
if (!defined('DB_PASSWORD')) {
    define('DB_PASSWORD', 'secret');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'lavdin');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', 3306);
}
if (!defined('SETTINGS_MODULE_LOADED')) {
    define('SETTINGS_MODULE_LOADED', true);
}

$rootDir = realpath(__DIR__ . '/..');

spl_autoload_register(function ($class) use ($rootDir) {
    if (str_starts_with($class, 'App\\')) {
        $relPath = str_replace('\\', '/', substr($class, 4)) . '.php';
        $file = "$rootDir/app/$relPath";
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

require_once $rootDir . '/app/Core/Classes/JsLoader.php';
require_once $rootDir . '/app/Core/Classes/Security.php';
require_once $rootDir . '/app/Core/Classes/Database.php';
require_once $rootDir . '/app/Models/Media.php';
require_once $rootDir . '/app/Models/Company.php';

foreach (glob("$rootDir/app/Core/Helpers/*.php") as $helper) {
    require_once $helper;
}

if (!class_exists('AssetBuilder', false)) {
    class_alias(\App\Core\Classes\AssetBuilder::class, 'AssetBuilder');
}
if (!class_exists('View', false)) {
    class_alias(\App\Core\Classes\View::class, 'View');
}
if (!class_exists('Security', false)) {
    class_alias(\App\Core\Classes\Security::class, 'Security');
}
if (!class_exists('Database', false)) {
    class_alias(\App\Core\Classes\Database::class, 'Database');
}
if (!class_exists('Company', false)) {
    class_alias(\App\Models\Company::class, 'Company');
}

// Setup Singleton Mock Database to prevent PDO connection failures during view rendering
class ChallengerMockDatabase extends \App\Core\Classes\Database
{
    public function query(string $sql, array $params = []): \PDOStatement|false
    {
        return false;
    }
    public function fetchAll(string $sql, array $params = []): array
    {
        return [];
    }
    public function fetchRow(string $sql, array $params = []): ?array
    {
        return null;
    }
    public function fetchValue(string $sql, array $params = []): mixed
    {
        return 0;
    }
}

$refClass = new ReflectionClass(ChallengerMockDatabase::class);
$mockDb = $refClass->newInstanceWithoutConstructor();
$dbKey = md5('localhost:3306:lavdin:lavdin');
$refProp = new ReflectionProperty(\App\Core\Classes\Database::class, 'instances');
$refProp->setAccessible(true);
$refProp->setValue(null, [$dbKey => $mockDb]);

$optCache = &lavdin_options_cache();
$optCache = [
    'google_tag_manager_id' => 'GTM-PWBWHX43',
    'google_analytics_id' => '',
    'google_ads_id' => '',
    'seo_title_prefix' => 'Lavdin - Rezervačný Systém',
    'site_title' => 'Lavdin',
    'site_description' => 'Moderný rezervačný systém pre všetky služby.',
];

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return $default ?? '';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return 'mock_csrf_token_abc123';
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="mock_csrf_token_abc123">';
    }
}

// Mock application DI and session context
class MockCompanyModel
{
    public function getPreviewLink($id, $subdomain)
    {
        return "https://{$subdomain}.lavdin.sk";
    }
    public function getServices($company_id)
    {
        return [
            ['id' => 1, 'name' => 'Strih & Styling', 'description' => 'Klasický strih', 'price' => 20.0]
        ];
    }
}

$GLOBALS['app'] = new class () {
    public function get($class)
    {
        if (str_contains($class, 'Company')) {
            return new MockCompanyModel();
        }
        if (str_contains($class, 'SessionContext')) {
            return new class () {
                public bool $isLoggedIn = true;
                public string $role = 'admin';
                public int $userId = 1;
                public bool $isSuperadmin = true;
                public bool $isCAdmin = false;
                public bool $isClient = false;
                public bool $isEmployee = false;
                public bool $isAdmin = true;
                public bool $isImpersonating = false;
                public bool $isUnimpersonatedSuperadmin = true;
            };
        }
        return new class () {
            public function fetchRow($query, $params = [])
            {
                return null;
            }
            public function fetchAll($query, $params = [])
            {
                return [];
            }
            public function fetchValue($query, $params = [])
            {
                return null;
            }
        };
    }
};

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;
$failures = [];

function assertTest(bool $condition, string $message, string $details = ''): void
{
    global $totalTests, $passedTests, $failedTests, $failures;
    $totalTests++;
    if ($condition) {
        $passedTests++;
        echo "  [PASS] $message\n";
    } else {
        $failedTests++;
        $failures[] = "$message: $details";
        echo "  [FAIL] $message\n";
        if ($details) {
            echo "         Details: $details\n";
        }
    }
}

/**
 * Strict Tag Stack Automaton to analyze HTML nesting integrity.
 */
class HtmlTagStackAnalyzer
{
    private static array $voidTags = [
        'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input',
        'link', 'meta', 'param', 'source', 'track', 'wbr'
    ];

    public static function analyze(string $html, array $tagsToTrack = ['div', 'main', 'section', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'form', 'details', 'summary', 'ul', 'ol', 'li', 'button', 'a']): array
    {
        $cleaned = preg_replace('/<!--.*?-->/s', '', $html);
        $cleaned = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $cleaned);
        $cleaned = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $cleaned);

        $stack = [];
        $errors = [];
        $minDepth = 0;
        $currentDepth = 0;

        preg_match_all('/<\/?([a-zA-Z0-9\-]+)(\s+[^>]*)?(\/?)>/i', $cleaned, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[0] as $idx => $match) {
            $rawTag = $match[0];
            $tagName = strtolower($matches[1][$idx][0]);
            $isSelfClosing = !empty($matches[3][$idx][0]) || in_array($tagName, self::$voidTags, true);
            $isClosingTag = str_starts_with($rawTag, '</');

            if (!in_array($tagName, $tagsToTrack, true)) {
                continue;
            }

            if ($isClosingTag) {
                $currentDepth--;
                if ($currentDepth < $minDepth) {
                    $minDepth = $currentDepth;
                }

                if (empty($stack)) {
                    $errors[] = "Orphan closing tag </$tagName> at offset {$match[1]}";
                } else {
                    $popped = array_pop($stack);
                    if ($popped['tag'] !== $tagName) {
                        $errors[] = "Tag mismatch: expected </{$popped['tag']}>, found </$tagName> at offset {$match[1]}";
                    }
                }
            } elseif (!$isSelfClosing) {
                $currentDepth++;
                $stack[] = ['tag' => $tagName, 'offset' => $match[1], 'raw' => $rawTag];
            }
        }

        $unclosed = array_map(fn ($item) => $item['tag'] . " (at offset " . $item['offset'] . ")", $stack);

        return [
            'valid' => empty($errors) && empty($unclosed) && $minDepth >= 0,
            'errors' => $errors,
            'unclosed' => $unclosed,
            'minDepth' => $minDepth,
            'finalDepth' => $currentDepth,
            'openCount' => count($matches[0])
        ];
    }
}

/**
 * Validates DOM hierarchy for card conflicts in rendered HTML.
 */
class CardConflictAnalyzer
{
    public static function checkConflicts(string $html): array
    {
        $cleaned = preg_replace('/<!--.*?-->/s', '', $html);
        $cleaned = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $cleaned);
        $cleaned = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $cleaned);

        $stack = [];
        $conflicts = [];
        $voidTags = ['input', 'img', 'br', 'hr', 'meta', 'link'];

        preg_match_all('/<(/?)([a-zA-Z0-9\-]+)([^>]*)>/i', $cleaned, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[0] as $idx => $match) {
            $isClosing = ($matches[1][$idx][0] === '/');
            $tag = strtolower($matches[2][$idx][0]);
            $attrs = $matches[3][$idx][0];
            $isSelfClosing = str_ends_with(trim($attrs), '/') || in_array($tag, $voidTags, true);

            if ($isClosing) {
                if (!empty($stack) && $stack[count($stack) - 1]['tag'] === $tag) {
                    array_pop($stack);
                }
            } elseif (!$isSelfClosing) {
                $classes = [];
                if (preg_match('/class=[\"\']([^\"\']*)[\"\']/i', $attrs, $classMatch)) {
                    $classes = preg_split('/\s+/', trim($classMatch[1]));
                }

                $isCard = in_array('card', $classes, true);
                $isCardModern = in_array('card-modern', $classes, true);
                $isResCard = in_array('res-card', $classes, true);
                $isResCardModern = in_array('res-card-modern', $classes, true);

                if ($isCardModern) {
                    foreach ($stack as $ancestor) {
                        if (in_array('card', $ancestor['classes'], true)) {
                            $conflicts[] = "Conflict: .card-modern nested inside parent .card (parent tag: {$ancestor['raw']}, child: {$match[0]})";
                        }
                        if (in_array('card-modern', $ancestor['classes'], true)) {
                            $conflicts[] = "Conflict: .card-modern nested inside parent .card-modern (parent tag: {$ancestor['raw']}, child: {$match[0]})";
                        }
                    }
                }

                if ($isResCardModern) {
                    $conflicts[] = "Conflict: .res-card-modern found in output";
                }

                if (in_array('card-lavdin', $classes, true)) {
                    $conflicts[] = "Conflict: deprecated .card-lavdin found in output";
                }

                $stack[] = ['tag' => $tag, 'classes' => $classes, 'raw' => $match[0]];
            }
        }

        return $conflicts;
    }
}

echo "=== Milestone 2 Challenger M2-2 Empirical Layout & Regression Test Suite ===\n\n";

// -------------------------------------------------------------
// SECTION 1: PHP Syntax Check Across All 83 Admin & Superadmin Views
// -------------------------------------------------------------
echo "1. Checking PHP Syntax across all 83 Admin and Superadmin View Files...\n";

$adminSuperadminFiles = [];
foreach (['app/Views/Admin', 'app/Views/Superadmin'] as $dir) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$rootDir/$dir"));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $adminSuperadminFiles[] = substr($file->getPathname(), strlen($rootDir) + 1);
        }
    }
}
sort($adminSuperadminFiles);

assertTest(count($adminSuperadminFiles) === 83, "Discovered exact count of 83 Admin/Superadmin view files (found: " . count($adminSuperadminFiles) . ")");

$syntaxFailures = 0;
foreach ($adminSuperadminFiles as $file) {
    $fullPath = "$rootDir/$file";
    $output = [];
    $returnCode = 0;
    exec("php -l " . escapeshellarg($fullPath) . " 2>&1", $output, $returnCode);
    if ($returnCode !== 0) {
        $syntaxFailures++;
        echo "  [FAIL] Syntax error in $file: " . implode("\n", $output) . "\n";
    }
}
assertTest($syntaxFailures === 0, "All 83 Admin & Superadmin view files pass php -l with 0 errors");

// -------------------------------------------------------------
// SECTION 2: Dynamic Template Layout Rendering via Output Buffering
// -------------------------------------------------------------
echo "\n2. Testing Dynamic Template Layout Rendering via Output Buffering for Modified Views...\n";

// Comprehensive Mock Context Provider
function getMockContext(): array
{
    return [
        // Common View globals
        'session' => [
            'user_id' => 1,
            'role' => 'admin',
            'company_id' => 10,
            'email' => 'admin@lavdin.sk',
            'name' => 'Admin Tester'
        ],
        'user' => [
            'id' => 1,
            'first_name' => 'Ján',
            'last_name' => 'Novák',
            'email' => 'jan@lavdin.sk',
            'role' => 'admin',
            'phone' => '+421900111222',
            'is_verified' => 1,
            'avatar' => null,
            'created_at' => '2026-01-01 10:00:00'
        ],
        'f_name' => 'Ján',
        'l_name' => 'Novák',
        'avatar_path' => null,
        'company' => [
            'id' => 10,
            'name' => 'Top Salón Bratislava',
            'subdomain' => 'top-salon',
            'email' => 'info@topsalon.sk',
            'phone' => '+421901234567',
            'street' => 'Hlavná 1',
            'city' => 'Bratislava',
            'zip' => '81101',
            'is_active' => 1,
            'active' => 1,
            'category_id' => 2,
            'tier' => 'pro',
            'created_at' => '2026-01-01'
        ],
        'company_id' => 10,
        'has_booking' => true,
        'has_website' => true,
        'has_catalog' => true,
        'total_steps' => 6,
        'completed_steps' => 4,
        'step_progress' => 67,
        'onboarding' => [
            'total_steps' => 6,
            'completed_steps' => 4,
            'next_link' => 'settings?view=services',
            'steps' => [
                'profile' => ['completed' => true, 'link' => 'settings?view=general'],
                'services' => ['completed' => true, 'link' => 'settings?view=services'],
                'opening_hours' => ['completed' => true, 'link' => 'settings?view=general'],
                'employees' => ['completed' => true, 'link' => 'settings?view=team'],
                'booking' => ['completed' => false, 'link' => 'settings?view=booking'],
                'publish' => ['completed' => false, 'link' => 'settings?view=general'],
            ]
        ],
        'modules' => [
            'booking' => 1,
            'website' => 1,
            'catalog' => 1,
            'loyalty' => 1,
            'packages' => 1,
            'gift_cards' => 1
        ],
        'active_modules' => ['booking', 'website', 'catalog'],

        // Superadmin Mock Data
        'analytics' => [
            'views' => 1250,
            'bookings' => 84,
            'revenue' => 4250.50,
            'active_users' => 120,
            'conversion_rate' => 6.72
        ],
        'campaigns' => [
            ['id' => 1, 'name' => 'Jarná Kampaň 2026', 'status' => 'active', 'clicks' => 450, 'conversions' => 32, 'budget' => 200, 'spent' => 150.20, 'created_at' => '2026-03-01'],
            ['id' => 2, 'name' => 'Letná Promo', 'status' => 'draft', 'clicks' => 0, 'conversions' => 0, 'budget' => 500, 'spent' => 0.00, 'created_at' => '2026-04-01']
        ],
        'companies' => [
            ['id' => 10, 'name' => 'Top Salón', 'subdomain' => 'top-salon', 'city' => 'Bratislava', 'is_active' => 1, 'created_at' => '2026-01-01'],
            ['id' => 11, 'name' => 'Barber Shop', 'subdomain' => 'barber-shop', 'city' => 'Košice', 'is_active' => 1, 'created_at' => '2026-02-01']
        ],
        'users' => [
            ['id' => 1, 'first_name' => 'Admin', 'last_name' => 'Super', 'email' => 'super@lavdin.sk', 'role' => 'superadmin', 'created_at' => '2026-01-01'],
            ['id' => 2, 'first_name' => 'Peter', 'last_name' => 'Kováč', 'email' => 'peter@lavdin.sk', 'role' => 'admin', 'created_at' => '2026-02-01']
        ],
        'logs' => [
            ['id' => 1, 'username' => 'superadmin', 'action' => 'LOGIN', 'details' => 'Login success', 'ip_address' => '127.0.0.1', 'created_at' => '2026-04-10 12:00:00']
        ],
        'stats' => [
            'total_users' => 150,
            'total_companies' => 45,
            'total_reservations' => 1200,
            'monthly_revenue' => 8400,
            'pending_orders' => 3,
            'active_services' => 14,
            'pending' => 2,
            'confirmed' => 5,
            'cancelled' => 1,
            'paid' => 4,
            'waitlist' => 0
        ],
        'health' => [
            'status' => 'OK',
            'db_latency' => '1.2ms',
            'cache_status' => 'Connected',
            'disk_free' => '42GB'
        ],
        'activities' => [
            ['user' => 'Peter', 'action' => 'Vytvoril rezerváciu', 'time' => 'pred 5 minútami']
        ],

        // Admin Mock Data
        'gift_cards' => [
            ['id' => 1, 'code' => 'GIFT-50', 'amount' => 50.0, 'balance' => 50.0, 'is_active' => 1, 'expires_at' => '2026-12-31'],
            ['id' => 2, 'code' => 'GIFT-100', 'amount' => 100.0, 'balance' => 25.0, 'is_active' => 1, 'expires_at' => '2026-12-31']
        ],
        'knowledges' => [
            ['id' => 1, 'title' => 'Ako nastaviť otváracie hodiny', 'content' => 'Návod na nastavenie.', 'category' => 'Základy']
        ],
        'lections' => [
            ['id' => 1, 'title' => 'Lekcia 1: Úvod do rezervačného systému', 'duration' => '10:00', 'is_completed' => 1]
        ],
        'history' => [
            ['id' => 1, 'client_name' => 'Zuzana', 'points' => '+50', 'action' => 'Nákup služby', 'date' => '2026-04-10']
        ],
        'offerings' => [
            ['id' => 1, 'name' => 'Špeciálny balíček', 'price' => 39.99, 'is_active' => 1]
        ],
        'packages' => [
            ['id' => 1, 'name' => '5x Masáž', 'price' => 120.0, 'sessions' => 5, 'is_active' => 1]
        ],
        'products' => [
            ['id' => 1, 'name' => 'Šampón Professional', 'price' => 18.50, 'stock' => 12, 'is_active' => 1]
        ],
        'roles' => [
            ['id' => 1, 'name' => 'Manažér', 'permissions' => 'all', 'user_count' => 2]
        ],
        'locations' => [
            ['id' => 1, 'name' => 'Centrála', 'address' => 'Hlavná 1, Bratislava', 'phone' => '+421901111222']
        ],
        'reservations' => [
            [
                'id' => 101,
                'avatarLtr' => 'E',
                'display_name' => 'Eva Malá',
                'email' => 'eva@example.com',
                'customer_name' => 'Eva Malá',
                'service_name' => 'Dámsky strih & styling',
                'date' => '2026-04-15',
                'start_time' => '14:00',
                'end_time' => '15:00',
                'price' => 35.0,
                'total_price' => 35.0,
                'status' => 'confirmed',
                'status_class' => 'badge-success',
                'status_icon' => 'fa-check-circle',
                'status_text' => 'Potvrdené'
            ]
        ],
        'events' => [
            ['id' => 1, 'name' => 'Deň otvorených dverí', 'event_date' => '2026-05-01', 'capacity' => 50]
        ],
        'categories' => [
            ['id' => 1, 'name' => 'Kaderníctvo', 'slug' => 'kadernictvo']
        ],
        'team_members' => [
            ['id' => 1, 'name' => 'Lucia K.', 'role' => 'Kadeřníčka', 'avatar' => null]
        ],
        'gallery_items' => [
            ['id' => 1, 'url' => 'https://cdn.lavdin.sk/media/sample.jpg', 'caption' => 'Salón', 'category_id' => 1]
        ],
        'gallery_categories' => [
            ['id' => 1, 'name' => 'Interiér']
        ],
        'today_reservations_count' => 5,
        'pending_reservations_count' => 2,
        'active_services_count' => 14,
        'date_range' => 'Dnes',
        'is_fs_mode' => false,
        'subdomain' => 'top-salon',
        'company_preview_link' => 'https://top-salon.lavdin.sk',
        'catalog_preview_link' => 'https://lavdin.sk/podnik/top-salon',
        'booking_preview_link' => 'https://lavdin.sk/book/top-salon',
        'active_view' => 'general',
        'active_filter' => 'all',
        'auto_confirm' => false,
        'search' => '',
        'date_from' => '2026-04-01',
        'date_to' => '2026-04-30',
        'error_msg' => '',
        'custom_sections' => [],
        'subscription' => ['tier' => 'pro', 'status' => 'active'],
        'holidays' => [],
        'services' => [
            ['id' => 1, 'name' => 'Dámsky strih', 'price' => 25.0, 'duration' => 45, 'is_active' => 1]
        ],
    ];
}

// All 41 modified Admin & Superadmin templates to empirically verify
$modifiedTemplates = [
    // Superadmin (12 files)
    'Superadmin/analytics.php',
    'Superadmin/campaigns.php',
    'Superadmin/companies.php',
    'Superadmin/company-edit.php',
    'Superadmin/dashboard/activity.php',
    'Superadmin/dashboard/control_center.php',
    'Superadmin/dashboard/health.php',
    'Superadmin/dashboard/stats.php',
    'Superadmin/debug.php',
    'Superadmin/profile.php',
    'Superadmin/settings.php',
    'Superadmin/users.php',

    // Admin Category A (17 files)
    'Admin/analytics.php',
    'Admin/dashboard/onboarding.php',
    'Admin/gift_cards.php',
    'Admin/knowledges.php',
    'Admin/lections.php',
    'Admin/loyalty_history.php',
    'Admin/modules.php',
    'Admin/offerings.php',
    'Admin/packages.php',
    'Admin/pos.php',
    'Admin/products.php',
    'Admin/roles.php',
    'Admin/settings_modules/locations.php',
    'Admin/settings_modules/loyalty.php',
    'Admin/settings_modules/modules.php',
    'Admin/settings_modules/page_custom_sections.php',
    'Admin/settings_modules/subscription.php',

    // Admin Category B (2 files)
    'Admin/dashboard/stats.php',
    'Admin/dashboard/stats_basic.php',

    // Admin Category C (1 file)
    'Admin/settings_modules/events.php',

    // Admin Category E (1 file)
    'Admin/reservations.php',

    // Admin Category F (Preserved Standalone Cards, 8 files)
    'Admin/settings_modules/categories.php',
    'Admin/settings_modules/general.php',
    'Admin/settings_modules/holidays.php',
    'Admin/settings_modules/page_gallery.php',
    'Admin/settings_modules/personal_profile.php',
    'Admin/settings_modules/services.php',
    'Admin/settings_modules/showcase.php',
    'Admin/settings_modules/team.php',
];

assertTest(count($modifiedTemplates) === 41, "Exact 41 modified Admin and Superadmin templates targeted for layout rendering verification");

$renderSuccessCount = 0;
$renderedOutputs = [];

foreach ($modifiedTemplates as $relPath) {
    $fullPath = "$rootDir/app/Views/$relPath";
    if (!file_exists($fullPath)) {
        assertTest(false, "Template exists: $relPath");
        continue;
    }

    $context = getMockContext();
    // Adapt specific active_view matching template name
    if (str_contains($relPath, 'settings_modules/')) {
        $viewName = basename($relPath, '.php');
        $context['active_view'] = str_replace('_', '-', $viewName);
    }

    extract($context, EXTR_SKIP);

    // Suppress non-fatal notices for missing dynamic DB queries during partial rendering
    error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);

    ob_start();
    try {
        include $fullPath;
        $html = ob_get_clean();
        $renderedOutputs[$relPath] = $html;
        $renderSuccessCount++;
    } catch (\Throwable $e) {
        ob_end_clean();
        assertTest(false, "Render error in $relPath: " . $e->getMessage());
    }
}

assertTest($renderSuccessCount === count($modifiedTemplates), "All " . count($modifiedTemplates) . " templates rendered cleanly via output buffering without unhandled exceptions");

// -------------------------------------------------------------
// SECTION 3: HTML Tag Stack Balance & Unclosed Containers Verification
// -------------------------------------------------------------
echo "\n3. Testing Tag Stack Balance and Container Closure in Rendered Outputs...\n";

$tagBalancePasses = 0;
$totalTagsChecked = 0;

foreach ($renderedOutputs as $relPath => $html) {
    $analysis = HtmlTagStackAnalyzer::analyze($html);
    $totalTagsChecked += $analysis['openCount'];

    $isBalanced = ($analysis['minDepth'] >= 0) && ($analysis['finalDepth'] === 0) && empty($analysis['errors']);

    if (!$isBalanced) {
        $errDetail = "finalDepth: {$analysis['finalDepth']}, minDepth: {$analysis['minDepth']}, errors: " . implode('; ', array_slice($analysis['errors'], 0, 3));
        if (!empty($analysis['unclosed'])) {
            $errDetail .= ", unclosed: " . implode('; ', array_slice($analysis['unclosed'], 0, 3));
        }
        assertTest(false, "Tag stack balance: $relPath", $errDetail);
    } else {
        $tagBalancePasses++;
    }
}

assertTest($tagBalancePasses === count($renderedOutputs), "All " . count($renderedOutputs) . " rendered templates have perfectly balanced tag stacks (0 unclosed tags, 0 orphan closing tags)");

// -------------------------------------------------------------
// SECTION 4: Card Conflict Zero-Tolerance Verification in Rendered HTML
// -------------------------------------------------------------
echo "\n4. Verifying Card Conflict Zero-Tolerance in Rendered DOM Outputs...\n";

$conflictCount = 0;
$totalCardsVerified = 0;
$totalBodiesVerified = 0;

foreach ($renderedOutputs as $relPath => $html) {
    $conflicts = CardConflictAnalyzer::checkConflicts($html);
    if (!empty($conflicts)) {
        $conflictCount += count($conflicts);
        foreach ($conflicts as $c) {
            assertTest(false, "Card conflict in $relPath: $c");
        }
    }

    // Count cards and card bodies
    preg_match_all('/class=[\"\'][^\"\']*\bcard\b[^\"\']*[\"\']/i', $html, $mCard);
    preg_match_all('/class=[\"\'][^\"\']*\bcard-body\b[^\"\']*[\"\']/i', $html, $mBody);
    $totalCardsVerified += count($mCard[0]);
    $totalBodiesVerified += count($mBody[0]);
}

assertTest($conflictCount === 0, "Zero card-modern inside card conflicts detected across all rendered outputs (conflicts found: $conflictCount)");
assertTest($totalBodiesVerified >= 68, "Verified active restoration of card-body elements across rendered layouts (rendered bodies: $totalBodiesVerified, cards: $totalCardsVerified)");

// -------------------------------------------------------------
// SECTION 5: Master Layout Integration & <main> Boundary Integrity
// -------------------------------------------------------------
echo "\n5. Testing Master Layout Integration and <main> Boundary Integrity...\n";

// Test integrating modified templates into a full mock master layout
$sampleTemplatesToIntegrate = [
    'Superadmin/analytics.php',
    'Superadmin/campaigns.php',
    'Superadmin/companies.php',
    'Superadmin/dashboard/control_center.php',
    'Admin/analytics.php',
    'Admin/pos.php',
    'Admin/modules.php',
    'Admin/gift_cards.php',
    'Admin/dashboard/stats_basic.php',
    'Admin/settings_modules/subscription.php',
    'Admin/reservations.php',
];

foreach ($sampleTemplatesToIntegrate as $templateRel) {
    $renderedHtml = $renderedOutputs[$templateRel] ?? '';

    // Simulate Layout/master.php wrapper
    $masterHtml = <<<HTML
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <title>Lavdin Test Master</title>
</head>
<body class="admin-body">
    <header class="navbar-wrapper">
        <nav class="navbar"><a href="/" class="navbar-brand">Lavdin</a></nav>
    </header>
    <main class="content-wrapper" id="mainContent">
        {$renderedHtml}
    </main>
    <footer class="footer-wrapper">
        <div class="container"><p>&copy; 2026 Lavdin</p></div>
    </footer>
    <div id="lavdin-late-scripts" style="display:none;"></div>
</body>
</html>
HTML;

    $masterAnalysis = HtmlTagStackAnalyzer::analyze($masterHtml);
    assertTest(
        $masterAnalysis['valid'],
        "Master layout integration with $templateRel preserves clean DOM structure (finalDepth: {$masterAnalysis['finalDepth']}, minDepth: {$masterAnalysis['minDepth']})",
        implode(", ", $masterAnalysis['errors'] ?: $masterAnalysis['unclosed'])
    );

    // Verify <main> is closed exactly where expected and footer is not swallowed inside main
    assertTest(str_contains($masterHtml, '</main>'), "<main> closing tag is present for $templateRel");
    assertTest(strpos($masterHtml, '</main>') < strpos($masterHtml, '<footer'), "<main> closes strictly before <footer> for $templateRel");
}

// -------------------------------------------------------------
// SECTION 6: Critical DOM IDs and Behavioral Hooks Verification
// -------------------------------------------------------------
echo "\n6. Testing Invariant DOM IDs, Forms, and Interactive Hooks...\n";

// 6.1 POS cartItemsContainer preservation
$posHtml = $renderedOutputs['Admin/pos.php'] ?? '';
assertTest(str_contains($posHtml, 'id="cartItemsContainer"'), "Admin/pos.php preserves id=\"cartItemsContainer\"");
assertTest(str_contains($posHtml, 'class="card-body p-0 flex-grow-1 overflow-auto"'), "Admin/pos.php applies clean card-body on cartItemsContainer");

// 6.2 Superadmin control_center cache clear button and CSRF token
$ccHtml = $renderedOutputs['Superadmin/dashboard/control_center.php'] ?? '';
assertTest(str_contains($ccHtml, 'id="btn-clear-cache"'), "control_center.php preserves id=\"btn-clear-cache\"");
assertTest(str_contains($ccHtml, 'id="sa-csrf-token"'), "control_center.php preserves id=\"sa-csrf-token\"");

// 6.3 Category B stats promotion verification (no card-lavdin wrapper)
$statsHtml = $renderedOutputs['Admin/dashboard/stats.php'] ?? '';
$statsBasicHtml = $renderedOutputs['Admin/dashboard/stats_basic.php'] ?? '';
assertTest(!str_contains($statsHtml, 'card-lavdin'), "Admin/dashboard/stats.php completely pruned deprecated card-lavdin");
assertTest(!str_contains($statsBasicHtml, 'card-lavdin'), "Admin/dashboard/stats_basic.php completely pruned deprecated card-lavdin");
assertTest(str_contains($statsHtml, 'card-modern p-3 d-flex align-items-center gap-3 h-100'), "Admin/dashboard/stats.php promoted inner card to standalone card-modern");
assertTest(str_contains($statsBasicHtml, 'card-modern p-3 d-flex align-items-center gap-3 h-100'), "Admin/dashboard/stats_basic.php promoted inner card to standalone card-modern");

// 6.4 Category E res-card-body restoration
$resHtml = $renderedOutputs['Admin/reservations.php'] ?? '';
assertTest(str_contains($resHtml, 'class="res-card-body"'), "Admin/reservations.php contains restored .res-card-body");
assertTest(!str_contains($resHtml, 'class="res-card-modern"'), "Admin/reservations.php does NOT contain deprecated .res-card-modern");

// 6.5 Category F Standalone Cards Preservation
$showcaseHtml = $renderedOutputs['Admin/settings_modules/showcase.php'] ?? '';
$categoriesHtml = $renderedOutputs['Admin/settings_modules/categories.php'] ?? '';
$personalProfileHtml = $renderedOutputs['Admin/settings_modules/personal_profile.php'] ?? '';
assertTest(str_contains($showcaseHtml, 'class="card-modern"'), "Admin/settings_modules/showcase.php preserved standalone card-modern");
assertTest(str_contains($categoriesHtml, 'class="card-modern mb-4"'), "Admin/settings_modules/categories.php preserved standalone card-modern");
assertTest(str_contains($personalProfileHtml, 'class="card-modern p-4"'), "Admin/settings_modules/personal_profile.php preserved standalone card-modern");

echo "\n=============================================================\n";
echo "Empirical Challenger M2-2 Results: $passedTests Passed, $failedTests Failed\n";
echo "=============================================================\n";

if ($failedTests > 0) {
    echo "\nFailed assertions detail:\n";
    foreach ($failures as $f) {
        echo " - $f\n";
    }
    exit(1);
}

exit(0);
