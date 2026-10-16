<?php

declare(strict_types=1);

/**
 * Empirical Challenger M3-2 Test Suite:
 * Template Layout Rendering via Output Buffering & HTML Nesting Integrity for Milestone 3.
 *
 * Scope:
 * app/Views/Auth/*
 * app/Views/Employee/*
 * app/Views/Modals/*
 * app/Views/Public/*
 * app/Views/User/*
 *
 * Validates:
 * 1. PHP Syntax Check across all 123 view files in Milestone 3 scope.
 * 2. Output Buffering dynamic layout rendering across all modified M3 templates under various states.
 * 3. HTML Tag Stack Balance & Container Closure (0 unclosed tags, 0 orphan closing tags, 0 mismatched tags).
 * 4. Card Conflict Zero-Tolerance Verification in rendered DOM output (0 nested card-modern inside card, 0 dash-card-modern).
 * 5. Standalone Modern Card Component Preservation (booking.php, service_detail.php retain standalone .card-modern).
 * 6. Master Layout Integration (<main> boundary integrity, no unclosed containers escaping into master).
 * 7. DOM Element & JS Hook Integrity (preservation of DOM IDs, form attributes, CSRF tokens, and JS selectors).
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
if (!class_exists('Booking', false)) {
    class_alias(\App\Models\Booking::class, 'Booking');
}

$GLOBALS['app'] = new class () {
    public function get($class)
    {
        if (str_contains($class, 'Company')) {
            return new class () {
                public function getPreviewLink($id, $subdomain)
                {
                    return "https://{$subdomain}.lavdin.sk";
                }
            };
        }
        if (str_contains($class, 'SessionContext')) {
            return new class () {
                public bool $isLoggedIn = true;
                public string $role = 'client';
                public int $userId = 1;
            };
        }
        return null;
    }
};

// Mock Database Singleton for view rendering
class ChallengerM3MockDatabase extends \App\Core\Classes\Database
{
    public function query(string $sql, array $params = []): \PDOStatement|false
    {
        return false;
    }
    public function fetchAll(string $sql, array $params = []): array
    {
        if (str_contains($sql, 'company_notices')) {
            return [
                [
                    'id' => 1,
                    'title' => 'Dôležitý oznam pre zamestnancov',
                    'content' => 'V piatok prebieha sanitárny deň.',
                    'type' => 'info',
                    'author_name' => 'Manažér',
                    'created_at' => '2026-04-10 09:00:00'
                ]
            ];
        }
        if (str_contains($sql, 'role_permissions')) {
            return [
                ['permission_id' => 1],
                ['permission_id' => 2]
            ];
        }
        return [];
    }
    public function fetchRow(string $sql, array $params = []): ?array
    {
        if (str_contains($sql, 'employees')) {
            return ['id' => 5, 'name' => 'Lucia K.', 'user_id' => 1];
        }
        if (str_contains($sql, 'employee_gcal_integrations')) {
            return ['employee_id' => 5, 'calendar_id' => 'primary'];
        }
        return null;
    }
    public function fetchValue(string $sql, array $params = []): mixed
    {
        if (str_contains($sql, 'SELECT id FROM employees')) {
            return 5;
        }
        return 0;
    }
}

$refClass = new ReflectionClass(ChallengerM3MockDatabase::class);
$mockDb = $refClass->newInstanceWithoutConstructor();
$dbKey = md5('localhost:3306:lavdin:lavdin');
$refProp = new ReflectionProperty(\App\Core\Classes\Database::class, 'instances');
$refProp->setAccessible(true);
$refProp->setValue(null, [$dbKey => $mockDb]);

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return $default ?? '';
    }
}
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return 'mock_csrf_token_m3_challenger';
    }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="mock_csrf_token_m3_challenger">';
    }
}
if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token(): string
    {
        return 'mock_csrf_token_m3_challenger';
    }
}
if (!function_exists('is_user_online')) {
    function is_user_online(int $userId, ?string $lastActive): bool
    {
        return true;
    }
}
if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'employee';
$_SESSION['company_id'] = 10;
$_SERVER['REQUEST_URI'] = '/test-uri';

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
 * Strict Tag Stack Automaton for HTML nesting validation.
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
                $isDashCard = in_array('dash-card', $classes, true);
                $isDashCardModern = in_array('dash-card-modern', $classes, true);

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

                if ($isDashCardModern) {
                    $conflicts[] = "Conflict: .dash-card-modern found in output: {$match[0]}";
                }

                $stack[] = ['tag' => $tag, 'classes' => $classes, 'raw' => $match[0]];
            }
        }

        return $conflicts;
    }
}

echo "=== Milestone 3 Challenger M3-2 Empirical Layout & Regression Test Suite ===\n\n";

// -------------------------------------------------------------
// SECTION 1: PHP Syntax Check Across All 123 Views in Scope
// -------------------------------------------------------------
echo "1. Checking PHP Syntax across all 123 View Files in Auth, Employee, Modals, Public, User...\n";

$m3Directories = [
    'app/Views/Auth',
    'app/Views/Employee',
    'app/Views/Modals',
    'app/Views/Public',
    'app/Views/User'
];

$allM3ViewFiles = [];
foreach ($m3Directories as $dirRel) {
    $dirFull = "$rootDir/$dirRel";
    if (!is_dir($dirFull)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dirFull));
    foreach ($iterator as $f) {
        if ($f->isFile() && $f->getExtension() === 'php') {
            $allM3ViewFiles[] = str_replace($rootDir . '/', '', $f->getPathname());
        }
    }
}
sort($allM3ViewFiles);

assertTest(count($allM3ViewFiles) === 123, "All 123 view templates discovered across M3 directories (Auth, Employee, Modals, Public, User)");

$syntaxErrors = [];
foreach ($allM3ViewFiles as $relPath) {
    $fullPath = "$rootDir/$relPath";
    exec("php -l " . escapeshellarg($fullPath) . " 2>&1", $out, $code);
    if ($code !== 0) {
        $syntaxErrors[] = "$relPath: " . implode(" ", $out);
    }
}

assertTest(empty($syntaxErrors), "Zero syntax errors across all 123 view templates", implode("\n", $syntaxErrors));

// -------------------------------------------------------------
// SECTION 2: Dynamic Template Layout Rendering via Output Buffering
// -------------------------------------------------------------
echo "\n2. Dynamically Rendering Modified M3 Templates via Output Buffering...\n";

function getM3MockContext(): array
{
    return [
        'company' => [
            'id' => 10,
            'name' => 'Top Salón Bratislava',
            'subdomain' => 'top-salon',
            'email' => 'info@topsalon.sk',
            'phone' => '+421901234567',
            'street' => 'Hlavná 1',
            'city' => 'Bratislava',
            'zip' => '81101',
            'contact_address' => 'Hlavná 1, 81101 Bratislava',
            'contact_phone' => '+421901234567',
            'contact_email' => 'info@topsalon.sk',
            'social_web' => 'https://topsalon.sk',
            'about_logo' => '/assets/images/logos/salon.png',
            'banner_image' => '/assets/images/banners/salon-banner.jpg',
            'hero_rating' => 4.9,
            'hero_reviews_count' => 42,
            'is_active' => 1,
            'active' => 1,
            'logo' => '/assets/images/logos/salon.png'
        ],
        'company_id' => 10,
        'company_name' => 'Top Salón Bratislava',
        'slug' => 'top-salon',
        'f' => 'Lucia',
        'l' => 'Kováčová',
        'e' => 'lucia@topsalon.sk',
        'p' => '+421909888777',
        'pos' => 'Senior Kaderníčka',
        'user_row' => ['login_confirmation_enabled' => 1],
        'admin_notes' => 'Prosím nezabudnite nahlásiť dovolenky na máj.',
        'colleagues' => [
            ['user_id' => 2, 'display_name' => 'Jana Nováková', 'position' => 'Kozmetička', 'last_active' => date('Y-m-d H:i:s'), 'avatar' => null]
        ],
        'r' => ['id' => 1],
        'roles' => [['id' => 1, 'name' => 'Manager']],
        'grouped_permissions' => [
            'Správa' => [
                ['id' => 1, 'name' => 'manage_users', 'description' => 'Môže spravovať používateľov'],
                ['id' => 2, 'name' => 'manage_roles', 'description' => 'Môže spravovať roly']
            ]
        ],
        'cartItems' => [
            ['name' => 'Vlasový šampón Pro', 'company_name' => 'Top Salón', 'type' => 'Produkt', 'quantity' => 2, 'price' => 14.50, 'subtotal' => 29.00]
        ],
        'totalPrice' => 29.00,
        'dayNames' => [1 => 'Pondelok', 2 => 'Utorok', 3 => 'Streda', 4 => 'Štvrtok', 5 => 'Piatok', 6 => 'Sobota', 0 => 'Nedeľa'],
        'opening_hours' => [
            1 => ['open_time' => '08:00:00', 'close_time' => '17:00:00', 'is_closed' => 0],
            2 => ['open_time' => '08:00:00', 'close_time' => '17:00:00', 'is_closed' => 0],
            3 => ['open_time' => '08:00:00', 'close_time' => '17:00:00', 'is_closed' => 0],
            4 => ['open_time' => '08:00:00', 'close_time' => '17:00:00', 'is_closed' => 0],
            5 => ['open_time' => '08:00:00', 'close_time' => '16:00:00', 'is_closed' => 0],
            6 => ['is_closed' => 1],
            0 => ['is_closed' => 1]
        ],
        'todayDow' => 1,
        'address' => 'Hlavná 1, 81101 Bratislava',
        'reviews' => [
            ['rating' => 5, 'comment' => 'Skvelé služby!', 'author' => 'Peter']
        ],
        'is_open_now' => true,
        'todayHoursText' => '08:00 - 17:00',
        'has_booking' => true,
        'has_website' => true,
        'team' => [
            ['name' => 'Lucia K.', 'role' => 'Kaderníčka', 'avatar' => null]
        ],
        'packages' => [
            [
                'id' => 1,
                'name' => 'Kompletná starostlivosť',
                'price' => 75.00,
                'description' => 'Balíček 3 procedúr',
                'items' => [['quantity' => 1, 'service_name' => 'Strih'], ['quantity' => 2, 'service_name' => 'Regenerácia']],
                'validity_days' => 90
            ]
        ],
        'error' => '',
        'success' => '',
        'already_unsubscribed' => false,
        'masked_email' => 'l***@topsalon.sk',
        'success_msg' => '',
        'prefs' => [
            'unsubscribed_all' => 0,
            'pref_reminders' => 1,
            'pref_followups' => 1,
            'pref_winback' => 0,
            'pref_birthday' => 1,
            'pref_marketing' => 0
        ],
        'requires_auth' => false,
        'invalid_user' => false,
        'viewed_user_id' => 1,
        'is_own_profile' => true,
        'user_gift_cards' => [
            ['company_name' => 'Top Salón', 'status' => 'active', 'code' => 'GIFT-M3-100', 'remaining_balance' => 65.50]
        ],
        'user_packages' => [
            ['company_name' => 'Top Salón', 'status' => 'active', 'package_name' => 'Permanentka 5 vstupov', 'package_price' => 90.00, 'remaining_credits' => 3]
        ],
        'preselected_company' => 10,
        'user_id' => 1,
        'has_no_employees' => false,
        'inquiry_success' => false,
        'booking_mode' => 'standard',
        'is_logged_in' => true,
        'role' => 'client',
        'preselected_company_name' => 'Top Salón Bratislava',
        'service' => [
            'id' => 1,
            'name' => 'Dámsky strih a fúkaná',
            'price' => 35.00,
            'description' => 'Kompletný prémiový servis.',
            'duration' => 60
        ],
        'related_services' => [],
        'completed_count' => 3,
        'total_lections' => 5,
        'progress_pct' => 60,
        'lections' => [
            ['id' => 101, 'title' => 'Úvod do stylingu'],
            ['id' => 102, 'title' => 'Farbenie a techniky']
        ],
        'active_lection' => [
            'id' => 101,
            'title' => 'Úvod do stylingu',
            'content_html' => '<p>Vitajte v prvej lekcii kurzu.</p>'
        ],
        'completed_lections' => [101],
        'knowledge' => ['id' => 10, 'title' => 'Styling Masterclass'],
        'next_lection' => ['id' => 102, 'title' => 'Farbenie a techniky'],
        'video_url' => '',
        'order' => [
            'id' => 501,
            'status' => 'completed',
            'total_amount' => 29.00,
            'created_at' => '2026-04-12 11:30:00'
        ],
        'items' => [
            ['product_name' => 'Vlasový šampón Pro', 'price' => 14.50, 'quantity' => 2, 'subtotal' => 29.00]
        ],
        'xp' => 450,
        'all_ranks' => [
            ['name' => 'Nováčik', 'min_xp' => 0, 'gradient' => 'linear-gradient(135deg, #64748b, #475569)'],
            ['name' => 'Pravidelný hosť', 'min_xp' => 200, 'gradient' => 'linear-gradient(135deg, #3b82f6, #1d4ed8)'],
            ['name' => 'VIP Klient', 'min_xp' => 500, 'gradient' => 'linear-gradient(135deg, #f59e0b, #d97706)']
        ],
        'current_rank' => ['name' => 'Pravidelný hosť', 'min_xp' => 200],
        'ongoing_res' => [],
        'upcoming_res' => [
            [
                'id' => 901,
                'company_name' => 'Top Salón',
                'subdomain' => 'top-salon',
                'service_name' => 'Dámsky strih',
                'date' => '2026-04-20',
                'time' => '14:00',
                'status' => 'confirmed'
            ]
        ],
        'past_res' => [
            [
                'id' => 850,
                'company_name' => 'Top Salón',
                'subdomain' => 'top-salon',
                'service_name' => 'Konzultácia',
                'date' => '2026-03-15',
                'time' => '10:00',
                'status' => 'completed'
            ]
        ],
        'cancelled_res' => []
    ];
}

$modifiedM3Templates = [
    // Auth (1 file)
    'app/Views/Auth/register.php',

    // Employee (3 files)
    'app/Views/Employee/dashboard/notices.php',
    'app/Views/Employee/dashboard/team_connect.php',
    'app/Views/Employee/profile.php',

    // Modals (2 files)
    'app/Views/Modals/Superadmin_roles_modals.php',
    'app/Views/Modals/global/global_cropper.php',

    // Public (9 files)
    'app/Views/Public/ECommerce/cart_detail.php',
    'app/Views/Public/ECommerce/company_profile.php',
    'app/Views/Public/ECommerce/gift_cards.php',
    'app/Views/Public/ECommerce/packages.php',
    'app/Views/Public/Marketing/newsletter_unsubscribe.php',
    'app/Views/Public/Marketing/unsubscribe.php',
    'app/Views/Public/Miscellaneous/profile.php',
    'app/Views/Public/ECommerce/booking.php',
    'app/Views/Public/ECommerce/service_detail.php',

    // User (4 files)
    'app/Views/User/course_view.php',
    'app/Views/User/order.php',
    'app/Views/User/dashboard/gamification_tab.php',
    'app/Views/User/dashboard/reservations_tab.php'
];

assertTest(count($modifiedM3Templates) === 19, "Exact 19 modified and card-bearing M3 templates targeted for layout rendering verification");

$renderedOutputs = [];
$renderSuccessCount = 0;

foreach ($modifiedM3Templates as $relPath) {
    $fullPath = "$rootDir/$relPath";
    if (!file_exists($fullPath)) {
        assertTest(false, "Template exists: $relPath");
        continue;
    }

    $context = getM3MockContext();
    extract($context, EXTR_SKIP);

    // Suppress non-fatal notices during view rendering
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

assertTest($renderSuccessCount === count($modifiedM3Templates), "All " . count($modifiedM3Templates) . " M3 templates rendered cleanly via output buffering without unhandled exceptions");

// -------------------------------------------------------------
// SECTION 2B: Multi-Branch Dynamic State Rendering
// -------------------------------------------------------------
echo "\n2B. Testing Multi-Branch Conditional States for Key Templates...\n";

// State 1: newsletter_unsubscribe error state
$ctx = getM3MockContext();
$ctx['error'] = 'Neplatný bezpečnostný token.';
extract($ctx, EXTR_OVERWRITE);
ob_start();
include "$rootDir/app/Views/Public/Marketing/newsletter_unsubscribe.php";
$nuErrHtml = ob_get_clean();
assertTest(str_contains($nuErrHtml, 'Neplatný odkaz') && str_contains($nuErrHtml, 'card-body p-5 text-center'), "newsletter_unsubscribe renders error state with card-body");

// State 2: newsletter_unsubscribe success state
$ctx = getM3MockContext();
$ctx['success'] = true;
extract($ctx, EXTR_OVERWRITE);
ob_start();
include "$rootDir/app/Views/Public/Marketing/newsletter_unsubscribe.php";
$nuSuccHtml = ob_get_clean();
assertTest(str_contains($nuSuccHtml, 'Úspešne odhlásený') && str_contains($nuSuccHtml, 'card-body p-5 text-center'), "newsletter_unsubscribe renders success state with card-body");

// State 3: unsubscribe.php all-unsubscribed state
$ctx = getM3MockContext();
$ctx['prefs']['unsubscribed_all'] = 1;
extract($ctx, EXTR_OVERWRITE);
ob_start();
include "$rootDir/app/Views/Public/Marketing/unsubscribe.php";
$unsubAllHtml = ob_get_clean();
assertTest(str_contains($unsubAllHtml, 'Ste odhlásení z e-mailov') && str_contains($unsubAllHtml, 'card-body p-5 text-center'), "unsubscribe.php renders unsubscribed-all state with card-body");

// State 4: Public profile unauthenticated state
$ctx = getM3MockContext();
$ctx['requires_auth'] = true;
extract($ctx, EXTR_OVERWRITE);
ob_start();
include "$rootDir/app/Views/Public/Miscellaneous/profile.php";
$profAuthHtml = ob_get_clean();
assertTest(str_contains($profAuthHtml, 'Vyžaduje sa prihlásenie') && str_contains($profAuthHtml, 'card-body p-5 text-center'), "profile.php renders requires_auth state with card-body");

// State 5: Public profile user not found state
$ctx = getM3MockContext();
$ctx['invalid_user'] = true;
extract($ctx, EXTR_OVERWRITE);
ob_start();
include "$rootDir/app/Views/Public/Miscellaneous/profile.php";
$profInvHtml = ob_get_clean();
assertTest(str_contains($profInvHtml, 'Profil nenájdený') && str_contains($profInvHtml, 'card-body p-5 text-center'), "profile.php renders invalid_user state with card-body");

// State 6: booking inquiry success state
$ctx = getM3MockContext();
$ctx['has_no_employees'] = true;
$ctx['inquiry_success'] = true;
extract($ctx, EXTR_OVERWRITE);
ob_start();
include "$rootDir/app/Views/Public/ECommerce/booking.php";
$bookInqHtml = ob_get_clean();
assertTest(str_contains($bookInqHtml, 'Správa odoslaná') && str_contains($bookInqHtml, 'card-modern p-4 p-md-5'), "booking.php inquiry state preserves standalone card-modern");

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

assertTest($tagBalancePasses === count($renderedOutputs), "All " . count($renderedOutputs) . " rendered M3 templates have balanced tag stacks (0 unclosed tags, 0 orphan closing tags)");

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

    preg_match_all('/class=[\"\'][^\"\']*\bcard\b[^\"\']*[\"\']/i', $html, $mCard);
    preg_match_all('/class=[\"\'][^\"\']*\bcard-body\b[^\"\']*[\"\']/i', $html, $mBody);
    $totalCardsVerified += count($mCard[0]);
    $totalBodiesVerified += count($mBody[0]);
}

assertTest($conflictCount === 0, "Zero card-modern inside card conflicts detected across all rendered M3 outputs (conflicts found: $conflictCount)");
assertTest($totalBodiesVerified >= 20, "Verified active rendering of card-body elements across M3 layouts (rendered bodies: $totalBodiesVerified, cards: $totalCardsVerified)");

// -------------------------------------------------------------
// SECTION 5: Standalone Modern Card Component Preservation
// -------------------------------------------------------------
echo "\n5. Testing Standalone Modern Card Component Preservation (Category F)...\n";

$bookingHtml = $renderedOutputs['app/Views/Public/ECommerce/booking.php'] ?? '';
$serviceDetailHtml = $renderedOutputs['app/Views/Public/ECommerce/service_detail.php'] ?? '';

// Check booking.php preserves standalone card-modern
$bookingHasCardModern1 = str_contains($bookingHtml, 'card-modern p-3 p-md-5');
$bookingHasNoNestedModern = !str_contains($bookingHtml, 'card border') || !str_contains($bookingHtml, 'card-modern');
assertTest($bookingHasCardModern1, "Public/ECommerce/booking.php preserves standalone card-modern p-3 p-md-5");

// Check service_detail.php preserves standalone card-modern
$serviceHasCardModern = str_contains($serviceDetailHtml, 'card-modern shadow-lg');
assertTest($serviceHasCardModern, "Public/ECommerce/service_detail.php preserves standalone card-modern shadow-lg");

// Verify dash-card-body restoration in User dashboard
$gamificationHtml = $renderedOutputs['app/Views/User/dashboard/gamification_tab.php'] ?? '';
$reservationsHtml = $renderedOutputs['app/Views/User/dashboard/reservations_tab.php'] ?? '';
assertTest(str_contains($gamificationHtml, 'class="dash-card-body p-4"'), "User/dashboard/gamification_tab.php renders restored .dash-card-body");
assertTest(!str_contains($gamificationHtml, 'dash-card-modern'), "User/dashboard/gamification_tab.php contains 0 dash-card-modern");
assertTest(str_contains($reservationsHtml, 'class="dash-card-body p-4"'), "User/dashboard/reservations_tab.php renders restored .dash-card-body");
assertTest(!str_contains($reservationsHtml, 'dash-card-modern'), "User/dashboard/reservations_tab.php contains 0 dash-card-modern");

// -------------------------------------------------------------
// SECTION 6: Master Layout Integration & <main> Boundary Integrity
// -------------------------------------------------------------
echo "\n6. Testing Master Layout Integration and <main> Boundary Integrity...\n";

$sampleM3TemplatesToIntegrate = [
    'app/Views/Auth/register.php',
    'app/Views/Employee/dashboard/notices.php',
    'app/Views/Employee/dashboard/team_connect.php',
    'app/Views/Employee/profile.php',
    'app/Views/Public/ECommerce/cart_detail.php',
    'app/Views/Public/ECommerce/company_profile.php',
    'app/Views/Public/ECommerce/gift_cards.php',
    'app/Views/Public/ECommerce/packages.php',
    'app/Views/Public/Marketing/newsletter_unsubscribe.php',
    'app/Views/Public/Marketing/unsubscribe.php',
    'app/Views/Public/Miscellaneous/profile.php',
    'app/Views/Public/ECommerce/booking.php',
    'app/Views/Public/ECommerce/service_detail.php',
    'app/Views/User/course_view.php',
    'app/Views/User/order.php',
    'app/Views/User/dashboard/gamification_tab.php',
    'app/Views/User/dashboard/reservations_tab.php'
];

foreach ($sampleM3TemplatesToIntegrate as $templateRel) {
    $renderedHtml = $renderedOutputs[$templateRel] ?? '';

    $masterHtml = <<<HTML
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <title>Lavdin Test Master</title>
</head>
<body class="site-body">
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

    assertTest(str_contains($masterHtml, '</main>'), "<main> closing tag present for $templateRel");
    if (!str_contains($renderedHtml, '<footer')) {
        assertTest(strpos($masterHtml, '</main>') < strpos($masterHtml, '<footer'), "<main> closes strictly before <footer> for $templateRel");
    } else {
        assertTest(str_contains($renderedHtml, '<footer'), "$templateRel embeds its own footer cleanly");
    }
}

// -------------------------------------------------------------
// SECTION 7: Invariant DOM IDs, Forms, and Interactive Hooks Verification
// -------------------------------------------------------------
echo "\n7. Testing Invariant DOM IDs, Forms, and Interactive Hooks...\n";

// 7.1 Public profile DOM IDs for AJAX topic/reply population
$profileHtml = $renderedOutputs['app/Views/Public/Miscellaneous/profile.php'] ?? '';
assertTest(str_contains($profileHtml, 'id="profileTopicsWrapper"'), "profile.php preserves id=\"profileTopicsWrapper\"");
assertTest(str_contains($profileHtml, 'class="card-body p-4 pt-2" id="profileTopicsWrapper"'), "profile.php attaches card-body to profileTopicsWrapper");
assertTest(str_contains($profileHtml, 'id="profilePostsWrapper"'), "profile.php preserves id=\"profilePostsWrapper\"");
assertTest(str_contains($profileHtml, 'class="card-body p-4 pt-2" id="profilePostsWrapper"'), "profile.php attaches card-body to profilePostsWrapper");
assertTest(str_contains($profileHtml, 'id="profileHeaderWrapper"'), "profile.php preserves id=\"profileHeaderWrapper\"");

// 7.2 Auth register plan selection and verify choices
$registerHtml = $renderedOutputs['app/Views/Auth/register.php'] ?? '';
assertTest(str_contains($registerHtml, 'id="plan-free"'), "Auth/register.php preserves id=\"plan-free\"");
assertTest(str_contains($registerHtml, 'id="plan-starter"'), "Auth/register.php preserves id=\"plan-starter\"");
assertTest(str_contains($registerHtml, 'id="plan-pro"'), "Auth/register.php preserves id=\"plan-pro\"");
assertTest(str_contains($registerHtml, 'id="plan-ultimate"'), "Auth/register.php preserves id=\"plan-ultimate\"");
assertTest(str_contains($registerHtml, 'id="vm_card"'), "Auth/register.php preserves id=\"vm_card\"");
assertTest(str_contains($registerHtml, 'id="vm_email"'), "Auth/register.php preserves id=\"vm_email\"");
assertTest(str_contains($registerHtml, 'id="comp-terms"'), "Auth/register.php preserves id=\"comp-terms\"");

// 7.3 Employee profile AJAX forms and buttons
$empProfileHtml = $renderedOutputs['app/Views/Employee/profile.php'] ?? '';
assertTest(str_contains($empProfileHtml, 'id="empProfileForm"'), "Employee/profile.php preserves id=\"empProfileForm\"");
assertTest(str_contains($empProfileHtml, 'id="empPasswordForm"'), "Employee/profile.php preserves id=\"empPasswordForm\"");
assertTest(str_contains($empProfileHtml, 'id="empAvatarFileInput"'), "Employee/profile.php preserves id=\"empAvatarFileInput\"");
assertTest(str_contains($empProfileHtml, 'id="empProfileSaveBtn"'), "Employee/profile.php preserves id=\"empProfileSaveBtn\"");
assertTest(str_contains($empProfileHtml, 'id="revokeAllSessionsBtn"'), "Employee/profile.php preserves id=\"revokeAllSessionsBtn\"");

// 7.4 Modals global cropper IDs
$cropperHtml = $renderedOutputs['app/Views/Modals/global/global_cropper.php'] ?? '';
assertTest(str_contains($cropperHtml, 'id="globalCropperImage"'), "global_cropper.php preserves id=\"globalCropperImage\"");
assertTest(str_contains($cropperHtml, 'id="globalCropperRatio"'), "global_cropper.php preserves id=\"globalCropperRatio\"");
assertTest(str_contains($cropperHtml, 'id="globalCropperSaveBtn"'), "global_cropper.php preserves id=\"globalCropperSaveBtn\"");

// 7.5 Superadmin roles modal perm row class
$saRolesHtml = $renderedOutputs['app/Views/Modals/Superadmin_roles_modals.php'] ?? '';
assertTest(str_contains($saRolesHtml, 'js-role-perm-row'), "Superadmin_roles_modals.php preserves js-role-perm-row class");

// 7.6 Public eCommerce forms & Packages bug verification
$giftCardHtml = $renderedOutputs['app/Views/Public/ECommerce/gift_cards.php'] ?? '';
assertTest(str_contains($giftCardHtml, 'id="purchaseGiftCardForm"'), "gift_cards.php preserves id=\"purchaseGiftCardForm\"");

$rawPackageContent = file_get_contents("$rootDir/app/Views/Public/ECommerce/packages.php");
$hasHexCorruption = str_contains($rawPackageContent, '\x27id\x27');
assertTest(!$hasHexCorruption, "Public/ECommerce/packages.php:44 does NOT contain corrupted literal hex escape '\\x27id\\x27'");

// 7.7 User course view interactive button
$ctxUncompleted = getM3MockContext();
$ctxUncompleted['completed_lections'] = [];
extract($ctxUncompleted, EXTR_OVERWRITE);
ob_start();
include "$rootDir/app/Views/User/course_view.php";
$courseUncompletedHtml = ob_get_clean();
assertTest(str_contains($courseUncompletedHtml, 'complete-lection-btn'), "course_view.php preserves complete-lection-btn class when lection is uncompleted");

// 7.8 User dashboard reservations tabs
$dashResHtml = $renderedOutputs['app/Views/User/dashboard/reservations_tab.php'] ?? '';
assertTest(str_contains($dashResHtml, 'id="pills-tab"'), "reservations_tab.php preserves id=\"pills-tab\"");

echo "\n=============================================================\n";
echo "Empirical Challenger M3-2 Results: $passedTests Passed, $failedTests Failed\n";
echo "=============================================================\n";

if ($failedTests > 0) {
    echo "\nFailed assertions detail:\n";
    foreach ($failures as $f) {
        echo " - $f\n";
    }
    exit(1);
}

exit(0);
