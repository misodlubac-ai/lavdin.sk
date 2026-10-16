<?php

declare(strict_types=1);

/**
 * Empirical Challenger Test Suite for Milestone 1:
 * Template Layout Integration, Tag Nesting, and Master Layout Integrity.
 *
 * Validates:
 * 1. Syntax check on all 19 files modified in M1.
 * 2. Partial rendering and HTML tag stack balance in isolation.
 * 3. Master layout integration (Layout/master.php) with:
 *    - Employee/clients.php
 *    - Superadmin/activity-logs.php
 *    - User/dashboard/pinned.php (via User/index.php overview)
 *    - User/dashboard/knowledges_tab.php (via User/index.php knowledges)
 *    - User/dashboard/products_tab.php (via User/index.php products)
 * 4. Verification that master layout is NEVER truncated and <main> is not prematurely closed.
 * 5. Structural invariants for all M1 specific bug fixes.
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
require_once $rootDir . '/app/Models/Media.php';

foreach (glob("$rootDir/app/Core/Helpers/*.php") as $helper) {
    require_once $helper;
}

if (!class_exists('AssetBuilder', false)) {
    class_alias(\App\Core\Classes\AssetBuilder::class, 'AssetBuilder');
}
if (!class_exists('View', false)) {
    class_alias(\App\Core\Classes\View::class, 'View');
}

// Prime the options cache with standard defaults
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

    public static function analyze(string $html, array $tagsToTrack = ['div', 'main', 'section', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'form', 'details', 'summary']): array
    {
        // Strip comments and scripts/styles to avoid false positives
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

echo "=== Milestone 1 Empirical Challenger Test Suite ===\n\n";

// -------------------------------------------------------------
// SECTION 1: Syntax Validation on all M1 Files
// -------------------------------------------------------------
echo "1. Checking PHP Syntax across all 19 Milestone 1 Files...\n";

$m1Files = [
    'app/Views/Public/Marketing/campaign2.php',
    'app/Views/Public/Marketing/campaign3.php',
    'app/Views/Public/Marketing/campaign4.php',
    'app/Views/Public/Marketing/landing.php',
    'app/Views/Admin/roles.php',
    'app/Views/Admin/fast-setup.php',
    'app/Views/Admin/settings.php',
    'app/Views/Admin/dashboard/calendar.php',
    'app/Views/Superadmin/campaigns.php',
    'app/Views/Superadmin/activity-logs.php',
    'app/Views/Superadmin/google_ads.php',
    'app/Views/Modals/Superadmin_roles_modals.php',
    'app/Views/emails/claim_business.php',
    'app/Views/Employee/clients.php',
    'app/Views/User/dashboard/knowledges_tab.php',
    'app/Views/User/dashboard/products_tab.php',
    'app/Views/User/dashboard/pinned.php',
    'app/Views/Components/b2b_pricing_new.php',
    'app/Views/Components/b2b_pricing_table.php',
];

foreach ($m1Files as $file) {
    $fullPath = "$rootDir/$file";
    assertTest(file_exists($fullPath), "File exists: $file");
    $output = [];
    $returnCode = 0;
    exec("php -l " . escapeshellarg($fullPath) . " 2>&1", $output, $returnCode);
    assertTest($returnCode === 0, "Syntax check: $file", implode("\n", $output));
}

// -------------------------------------------------------------
// SECTION 2: Isolated Rendering & Tag Stack Balance of Partials
// -------------------------------------------------------------
echo "\n2. Testing Isolated Partial Rendering and Tag Stack Balance...\n";

// 2.1 pinned.php with empty companies
ob_start();
$pinned_companies = [];
include "$rootDir/app/Views/User/dashboard/pinned.php";
$pinnedEmptyHtml = ob_get_clean();
$analysisPinnedEmpty = HtmlTagStackAnalyzer::analyze($pinnedEmptyHtml);
assertTest($analysisPinnedEmpty['valid'], "pinned.php (empty state) tag stack is balanced (depth: {$analysisPinnedEmpty['finalDepth']})", implode(", ", $analysisPinnedEmpty['errors'] ?: $analysisPinnedEmpty['unclosed']));
assertTest($analysisPinnedEmpty['minDepth'] === 0, "pinned.php (empty state) never produces negative depth");
assertTest(str_contains($pinnedEmptyHtml, 'Žiadne pripnuté miesta'), "pinned.php (empty state) renders empty placeholder");

// 2.2 pinned.php with populated companies (including mock media/company)
class MockCompany
{
    public function getPreviewLink($id, $subdomain)
    {
        return "https://{$subdomain}.lavdin.sk";
    }
}
class MockMedia
{
    public static function getUrl($thumb)
    {
        return $thumb ? "https://cdn.lavdin.sk/media/{$thumb}" : null;
    }
}
$GLOBALS['app'] = new class () {
    public function get($class)
    {
        if (str_contains($class, 'Company')) {
            return new MockCompany();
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

ob_start();
$pinned_companies = [
    ['id' => 101, 'name' => 'Salón Krásy Lux', 'subdomain' => 'lux-salon', 'city' => 'Bratislava', 'thumb' => 'thumb1.jpg'],
    ['id' => 102, 'name' => 'Barber & Style', 'subdomain' => 'barber-style', 'city' => 'Košice', 'thumb' => null],
    ['id' => 103, 'name' => 'Wellness Oáza <script>', 'subdomain' => 'wellness', 'city' => 'Žilina', 'thumb' => 'oaza.png']
];
include "$rootDir/app/Views/User/dashboard/pinned.php";
$pinnedPopulatedHtml = ob_get_clean();
$analysisPinnedPopulated = HtmlTagStackAnalyzer::analyze($pinnedPopulatedHtml);
assertTest($analysisPinnedPopulated['valid'], "pinned.php (populated state) tag stack is balanced (depth: {$analysisPinnedPopulated['finalDepth']})", implode(", ", $analysisPinnedPopulated['errors'] ?: $analysisPinnedPopulated['unclosed']));
assertTest($analysisPinnedPopulated['minDepth'] === 0, "pinned.php (populated state) never produces negative depth");
assertTest(str_contains($pinnedPopulatedHtml, 'Salón Krásy Lux'), "pinned.php renders company names cleanly");
assertTest(str_contains($pinnedPopulatedHtml, 'pinned-img-placeholder'), "pinned.php renders placeholder when thumb is null");
assertTest(str_contains($pinnedPopulatedHtml, '&lt;script&gt;'), "pinned.php escapes XSS characters in company name");

// 2.3 activity-logs.php (empty state)
ob_start();
$logs = [];
$page = 1;
$total_pages = 1;
include "$rootDir/app/Views/Superadmin/activity-logs.php";
$logsEmptyHtml = ob_get_clean();
$analysisLogsEmpty = HtmlTagStackAnalyzer::analyze($logsEmptyHtml);
assertTest($analysisLogsEmpty['valid'], "activity-logs.php (empty state) tag stack is balanced (depth: {$analysisLogsEmpty['finalDepth']})", implode(", ", $analysisLogsEmpty['errors'] ?: $analysisLogsEmpty['unclosed']));
assertTest(str_contains($logsEmptyHtml, 'Žiadne záznamy.'), "activity-logs.php renders empty state message");

// 2.4 activity-logs.php (populated state with pagination)
ob_start();
$logs = [
    [
        'id' => 1,
        'username' => 'admin_tester',
        'user_id' => 42,
        'action' => 'LOGIN',
        'details' => 'User logged in from browser',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0 Chrome',
        'created_at' => '2026-10-14 02:00:00'
    ],
    [
        'id' => 2,
        'username' => null,
        'user_id' => null,
        'action' => 'API_ACCESS',
        'details' => null,
        'ip_address' => null,
        'user_agent' => null,
        'created_at' => '2026-10-14 03:00:00'
    ]
];
$page = 3;
$total_pages = 10;
include "$rootDir/app/Views/Superadmin/activity-logs.php";
$logsPopulatedHtml = ob_get_clean();
$analysisLogsPopulated = HtmlTagStackAnalyzer::analyze($logsPopulatedHtml);
assertTest($analysisLogsPopulated['valid'], "activity-logs.php (populated with pagination) tag stack is balanced (depth: {$analysisLogsPopulated['finalDepth']})", implode(", ", $analysisLogsPopulated['errors'] ?: $analysisLogsPopulated['unclosed']));
assertTest($analysisLogsPopulated['minDepth'] === 0, "activity-logs.php never produces negative depth");
assertTest(str_contains($logsPopulatedHtml, 'pagination justify-content-center'), "activity-logs.php renders pagination bar when total_pages > 1");
assertTest(str_contains($logsPopulatedHtml, 'admin_tester'), "activity-logs.php renders log entries correctly");

// 2.5 knowledges_tab.php (empty & populated)
ob_start();
$my_knowledges = [];
include "$rootDir/app/Views/User/dashboard/knowledges_tab.php";
$knowledgesEmptyHtml = ob_get_clean();
$analysisKnowledgesEmpty = HtmlTagStackAnalyzer::analyze($knowledgesEmptyHtml);
assertTest($analysisKnowledgesEmpty['valid'], "knowledges_tab.php (empty state) tag stack is balanced (depth: {$analysisKnowledgesEmpty['finalDepth']})", implode(", ", $analysisKnowledgesEmpty['errors'] ?: $analysisKnowledgesEmpty['unclosed']));

ob_start();
$my_knowledges = [
    [
        'knowledge_id' => 5,
        'course_name' => 'Mastering Hair Cuts',
        'company_name' => 'Academy Salon',
        'enrolled_at' => '2026-09-01 10:00:00'
    ]
];
include "$rootDir/app/Views/User/dashboard/knowledges_tab.php";
$knowledgesPopulatedHtml = ob_get_clean();
$analysisKnowledgesPopulated = HtmlTagStackAnalyzer::analyze($knowledgesPopulatedHtml);
assertTest($analysisKnowledgesPopulated['valid'], "knowledges_tab.php (populated) tag stack is balanced (depth: {$analysisKnowledgesPopulated['finalDepth']})", implode(", ", $analysisKnowledgesPopulated['errors'] ?: $analysisKnowledgesPopulated['unclosed']));
assertTest($analysisKnowledgesPopulated['minDepth'] === 0, "knowledges_tab.php never produces negative depth");

// 2.6 products_tab.php (empty & populated)
ob_start();
$my_orders = [];
include "$rootDir/app/Views/User/dashboard/products_tab.php";
$productsEmptyHtml = ob_get_clean();
$analysisProductsEmpty = HtmlTagStackAnalyzer::analyze($productsEmptyHtml);
assertTest($analysisProductsEmpty['valid'], "products_tab.php (empty state) tag stack is balanced (depth: {$analysisProductsEmpty['finalDepth']})", implode(", ", $analysisProductsEmpty['errors'] ?: $analysisProductsEmpty['unclosed']));

ob_start();
$my_orders = [
    [
        'id' => 12,
        'product_name' => 'Šampón Keratín',
        'company_name' => 'Hair Pro Shop',
        'quantity' => 2,
        'total_price' => 29.90,
        'status' => 'completed',
        'order_date' => '2026-10-01 14:30:00'
    ],
    [
        'id' => 13,
        'product_name' => 'Kondicionér',
        'company_name' => 'Hair Pro Shop',
        'quantity' => 1,
        'total_price' => 15.00,
        'status' => 'pending',
        'order_date' => '2026-10-10 12:00:00'
    ],
    [
        'id' => 14,
        'product_name' => 'Olejček na bradu',
        'company_name' => 'Barber Pro',
        'quantity' => 1,
        'total_price' => 18.50,
        'status' => 'cancelled',
        'order_date' => '2026-10-11 11:00:00'
    ]
];
include "$rootDir/app/Views/User/dashboard/products_tab.php";
$productsPopulatedHtml = ob_get_clean();
$analysisProductsPopulated = HtmlTagStackAnalyzer::analyze($productsPopulatedHtml);
assertTest($analysisProductsPopulated['valid'], "products_tab.php (populated) tag stack is balanced (depth: {$analysisProductsPopulated['finalDepth']})", implode(", ", $analysisProductsPopulated['errors'] ?: $analysisProductsPopulated['unclosed']));
assertTest($analysisProductsPopulated['minDepth'] === 0, "products_tab.php never produces negative depth");
assertTest(str_contains($productsPopulatedHtml, 'Doručené'), "products_tab.php completed status rendered");
assertTest(str_contains($productsPopulatedHtml, 'Zrušené'), "products_tab.php cancelled status rendered");
assertTest(str_contains($productsPopulatedHtml, 'Spracováva sa'), "products_tab.php processing status rendered");

// 2.7 clients.php (empty & populated)
ob_start();
$clients = [];
include "$rootDir/app/Views/Employee/clients.php";
$clientsEmptyHtml = ob_get_clean();
$analysisClientsEmpty = HtmlTagStackAnalyzer::analyze($clientsEmptyHtml);
assertTest($analysisClientsEmpty['valid'], "clients.php (empty state) tag stack is balanced (depth: {$analysisClientsEmpty['finalDepth']})", implode(", ", $analysisClientsEmpty['errors'] ?: $analysisClientsEmpty['unclosed']));

ob_start();
$clients = [
    'c1' => [
        'name' => 'Janko Hraško',
        'phone' => '+421900123456',
        'email' => 'janko@example.sk',
        'status' => ['Aktívny', 'success', 'fa-check'],
        'total_bookings' => 5,
        'last_booking' => '2026-10-12 10:00:00',
        'note' => 'Preferuje ranné termíny'
    ],
    'c2' => [
        'name' => 'Anna Pekná',
        'phone' => null,
        'email' => 'anna@example.sk',
        'status' => ['Nový', 'primary', 'fa-star'],
        'total_bookings' => 1,
        'last_booking' => '2026-10-13 14:00:00',
        'note' => ''
    ]
];
include "$rootDir/app/Views/Employee/clients.php";
$clientsPopulatedHtml = ob_get_clean();
$analysisClientsPopulated = HtmlTagStackAnalyzer::analyze($clientsPopulatedHtml);
assertTest($analysisClientsPopulated['valid'], "clients.php (populated) tag stack is balanced (depth: {$analysisClientsPopulated['finalDepth']})", implode(", ", $analysisClientsPopulated['errors'] ?: $analysisClientsPopulated['unclosed']));
assertTest($analysisClientsPopulated['minDepth'] === 0, "clients.php never produces negative depth");
assertTest(preg_match('/Spolu:\s*2\s*klienti/', $clientsPopulatedHtml) === 1, "clients.php pluralizes correctly for 2 clients");

// -------------------------------------------------------------
// SECTION 3: Layout Master Integration & Anti-Truncation Oracle
// -------------------------------------------------------------
echo "\n3. Testing Template Layout Integration in Layout/master.php...\n";

// Helper to simulate master layout rendering cleanly
function renderMasterWithTemplate(string $templatePath, array $templateVars): string
{
    global $rootDir;
    $_SERVER['REQUEST_URI'] = '/' . strtolower(explode('/', $templatePath)[0]);
    $_SERVER['HTTP_HOST'] = 'lavdin.sk';

    // Set up template vars
    extract($templateVars);
    $_main_content_template = $templatePath;
    $classAttr = 'main-content-wrap';
    $styleAttr = '';
    $unified_body_classes = ['body-test-class'];
    $display_footer = true;
    $has_sidebar = false;
    $is_logged_in = true;
    $is_tour_active = true; // suppress modal tour dependencies
    $is_admin_on_own_page = false;

    ob_start();
    include "$rootDir/app/Views/Layout/master.php";
    return ob_get_clean();
}

// 3.1 Render master with Employee/clients
$masterClients = renderMasterWithTemplate('Employee/clients', [
    'clients' => [
        'c1' => [
            'name' => 'Marián Testovací',
            'phone' => '0905123456',
            'email' => 'marian@lavdin.sk',
            'status' => ['Pravidelný', 'success', 'fa-check'],
            'total_bookings' => 12,
            'last_booking' => '2026-10-10 15:00:00',
            'note' => 'Klient bez alergie'
        ]
    ]
]);

assertTest(str_contains($masterClients, '<!DOCTYPE html>') || str_contains($masterClients, '<html'), "master.php renders HTML preamble for Employee/clients");
assertTest(str_contains($masterClients, '<main') && str_contains($masterClients, '</main>'), "master.php renders <main>...</main> container tags");
assertTest(str_contains($masterClients, '<div id="lavdin-late-scripts" style="display:none;">'), "master.php renders late scripts container");
assertTest(str_ends_with(rtrim($masterClients), '</html>'), "master.php ends with </html> without truncation");

// Verify that <main> starts BEFORE the client content and ends AFTER the client content
$mainStart = strpos($masterClients, '<main');
$mainEnd = strpos($masterClients, '</main>');
$clientContentPos = strpos($masterClients, 'Moji klienti');
$footerPos = strpos($masterClients, '<footer');
$lateScriptsPos = strpos($masterClients, 'id="lavdin-late-scripts"');

assertTest($mainStart < $clientContentPos && $clientContentPos < $mainEnd, "Employee/clients content is strictly nested inside <main>...</main>");
assertTest($mainEnd < $lateScriptsPos, "<main> closes BEFORE late scripts (no layout swallowing)");
if ($footerPos !== false) {
    assertTest($mainEnd < $footerPos, "<main> closes BEFORE footer (no footer swallowing)");
}

// Full document tag stack analysis
$masterClientsAnalysis = HtmlTagStackAnalyzer::analyze($masterClients);
assertTest($masterClientsAnalysis['valid'], "Full rendered Employee/clients page tag stack is 100% balanced", implode(", ", $masterClientsAnalysis['errors'] ?: $masterClientsAnalysis['unclosed']));

// 3.2 Render master with Superadmin/activity-logs
$masterLogs = renderMasterWithTemplate('Superadmin/activity-logs', [
    'logs' => [
        [
            'id' => 999,
            'username' => 'superadmin',
            'user_id' => 1,
            'action' => 'ROLE_UPDATE',
            'details' => 'Updated permissions for manager',
            'ip_address' => '10.0.0.1',
            'user_agent' => 'AdminPanel/1.0',
            'created_at' => '2026-10-14 04:00:00'
        ]
    ],
    'page' => 1,
    'total_pages' => 3
]);

$mainStartLogs = strpos($masterLogs, '<main');
$mainEndLogs = strpos($masterLogs, '</main>');
$logsContentPos = strpos($masterLogs, 'Systémové logy');
$lateScriptsPosLogs = strpos($masterLogs, 'id="lavdin-late-scripts"');

assertTest($mainStartLogs < $logsContentPos && $logsContentPos < $mainEndLogs, "Superadmin/activity-logs is strictly nested inside <main>...</main>");
assertTest($mainEndLogs < $lateScriptsPosLogs, "activity-logs.php closing tags do not swallow late scripts or body");
assertTest(str_ends_with(rtrim($masterLogs), '</html>'), "master with activity-logs ends with </html> without truncation");

$masterLogsAnalysis = HtmlTagStackAnalyzer::analyze($masterLogs);
assertTest($masterLogsAnalysis['valid'], "Full rendered Superadmin/activity-logs page tag stack is 100% balanced", implode(", ", $masterLogsAnalysis['errors'] ?: $masterLogsAnalysis['unclosed']));

// 3.3 Render master with User/index ($view = 'overview', includes pinned.php)
$_SESSION['user_id'] = 1;
$masterUserOverview = renderMasterWithTemplate('User/index', [
    'view' => 'overview',
    'is_ajax_partial' => false,
    'pinned_companies' => [
        ['id' => 1, 'name' => 'Pripnutý Salón 1', 'subdomain' => 'pin1', 'city' => 'Bratislava', 'thumb' => null]
    ],
    'recommended_companies' => [],
    'user' => ['name' => 'Test User', 'email' => 'test@lavdin.sk'],
    'stats' => ['active_reservations' => 0, 'completed_reservations' => 0, 'favorite_companies' => 1, 'unread_notifications' => 0],
    'has_upcoming' => false,
    'ongoing_res' => [],
    'upcoming_res' => [],
    'reservations' => [],
    'completed_count' => 0,
    'upcoming_count' => 0,
    'fav_count' => 1,
    'active_courses_count' => 0,
    'orders_count' => 0,
    'avatar_path' => null,
    'current_rank' => [
        'name' => 'Začiatočník',
        'color' => '#2563eb',
        'gradient' => '#2563eb',
        'icon' => 'fas fa-star',
        'badge_bg' => '#2563eb'
    ],
    'next_rank' => ['name' => 'Pokročilý'],
    'xp' => 100,
    'progress' => 50,
    'initials' => 'TU',
    'greeting' => 'Dobrý deň',
    'greeting_emoji' => '👋',
    'my_knowledges' => [],
    'my_orders' => []
]);

$mainStartUser = strpos($masterUserOverview, '<main');
$mainEndUser = strpos($masterUserOverview, '</main>');
$pinnedPos = strpos($masterUserOverview, 'Pripnuté salóny');
$containerEndPos = strpos($masterUserOverview, 'id="dashboardViewContainer"');

assertTest($mainStartUser < $pinnedPos && $pinnedPos < $mainEndUser, "pinned.php is strictly inside <main> in User/index overview");
assertTest($pinnedPos !== false && $containerEndPos !== false && $pinnedPos < $containerEndPos, "pinned.php closes cleanly before dashboardViewContainer (no element swallowing)");
assertTest(str_ends_with(rtrim($masterUserOverview), '</html>'), "User overview dashboard ends cleanly with </html>");

$masterUserOverviewAnalysis = HtmlTagStackAnalyzer::analyze($masterUserOverview);
assertTest($masterUserOverviewAnalysis['valid'], "Full rendered User overview page tag stack is 100% balanced", implode(", ", $masterUserOverviewAnalysis['errors'] ?: $masterUserOverviewAnalysis['unclosed']));

// 3.4 Render master with User/index ($view = 'knowledges', includes knowledges_tab.php)
$masterUserKnowledges = renderMasterWithTemplate('User/index', [
    'view' => 'knowledges',
    'is_ajax_partial' => false,
    'pinned_companies' => [],
    'recommended_companies' => [],
    'user' => ['name' => 'Test User', 'email' => 'test@lavdin.sk'],
    'stats' => ['active_reservations' => 0, 'completed_reservations' => 0, 'favorite_companies' => 0, 'unread_notifications' => 0],
    'my_knowledges' => [
        ['knowledge_id' => 10, 'course_name' => 'Strihanie psíkov', 'company_name' => 'Grooming Salon', 'enrolled_at' => '2026-10-01 12:00:00']
    ],
    'my_orders' => []
]);

$coursePos = strpos($masterUserKnowledges, 'Moje Vzdelávacie Kurzy');
$mainEndKnowledges = strpos($masterUserKnowledges, '</main>');
assertTest($coursePos !== false && $coursePos < $mainEndKnowledges, "knowledges_tab.php is cleanly nested within <main>");
assertTest(str_ends_with(rtrim($masterUserKnowledges), '</html>'), "User knowledges page ends cleanly with </html>");
$masterKnowledgesAnalysis = HtmlTagStackAnalyzer::analyze($masterUserKnowledges);
assertTest($masterKnowledgesAnalysis['valid'], "Full rendered User knowledges page tag stack is 100% balanced", implode(", ", $masterKnowledgesAnalysis['errors'] ?: $masterKnowledgesAnalysis['unclosed']));

// 3.5 Render master with User/index ($view = 'products', includes products_tab.php)
$masterUserProducts = renderMasterWithTemplate('User/index', [
    'view' => 'products',
    'is_ajax_partial' => false,
    'pinned_companies' => [],
    'recommended_companies' => [],
    'user' => ['name' => 'Test User', 'email' => 'test@lavdin.sk'],
    'stats' => ['active_reservations' => 0, 'completed_reservations' => 0, 'favorite_companies' => 0, 'unread_notifications' => 0],
    'my_knowledges' => [],
    'my_orders' => [
        ['id' => 88, 'product_name' => 'Farba na vlasy', 'company_name' => 'Color Salon', 'quantity' => 1, 'total_price' => 12.0, 'status' => 'completed', 'order_date' => '2026-10-05 10:00:00']
    ]
]);

$ordersPos = strpos($masterUserProducts, 'Moje Objednávky Produktov');
$mainEndProducts = strpos($masterUserProducts, '</main>');
assertTest($ordersPos !== false && $ordersPos < $mainEndProducts, "products_tab.php is cleanly nested within <main>");
assertTest(str_ends_with(rtrim($masterUserProducts), '</html>'), "User products page ends cleanly with </html>");
$masterProductsAnalysis = HtmlTagStackAnalyzer::analyze($masterUserProducts);
assertTest($masterProductsAnalysis['valid'], "Full rendered User products page tag stack is 100% balanced", implode(", ", $masterProductsAnalysis['errors'] ?: $masterProductsAnalysis['unclosed']));

// -------------------------------------------------------------
// SECTION 4: Invariant Verification for Specific M1 Work Items
// -------------------------------------------------------------
echo "\n4. Verifying Structural Invariants for Specific M1 Repairs...\n";

// 4.1 Admin/roles.php thead structure
$rolesContent = file_get_contents("$rootDir/app/Views/Admin/roles.php");
assertTest(!str_contains($rolesContent, '<thead></thead>'), "Admin/roles.php has NO empty <thead></thead>");
assertTest(preg_match('/<thead>\s*<tr>.*?<\/tr>\s*<\/thead>/s', $rolesContent) === 1, "Admin/roles.php has <thead> properly wrapping <tr> row");

// 4.2 Superadmin/campaigns.php thead class closure
$saCampaignsContent = file_get_contents("$rootDir/app/Views/Superadmin/campaigns.php");
assertTest(!str_contains($saCampaignsContent, '<thead class="'), "Superadmin/campaigns.php has NO unclosed <thead class=\" tag");
assertTest(!str_contains($saCampaignsContent, '<thead class='), "Superadmin/campaigns.php has NO malformed thead attribute");

// 4.3 Admin/fast-setup.php form interleaving
$fsContent = file_get_contents("$rootDir/app/Views/Admin/fast-setup.php");
$fsForm1Pos = strpos($fsContent, '<form id="fsForm1"');
$fsColPos = strpos($fsContent, 'id="fsForm1Col"');
$fsRowPos = strpos($fsContent, '<div class="row">');
$fsForm1Close = strpos($fsContent, '</form>');
assertTest($fsRowPos !== false && $fsColPos !== false && $fsForm1Pos !== false, "Admin/fast-setup.php step 1 row, col, and form elements exist");
assertTest($fsRowPos < $fsColPos && $fsColPos < $fsForm1Pos, "Admin/fast-setup.php: fsForm1 is opened INSIDE #fsForm1Col and #fsForm1Col is INSIDE .row");
assertTest($fsForm1Close < strpos($fsContent, 'id="fsStep2"'), "Admin/fast-setup.php: fsForm1 closes before Step 2 begins (no cross-boundary leakage)");

// 4.4 Modals/Superadmin_roles_modals.php form wrapping
$saRolesModals = file_get_contents("$rootDir/app/Views/Modals/Superadmin_roles_modals.php");
$formPos = strpos($saRolesModals, '<form method="POST">');
$modalBodyPos = strpos($saRolesModals, 'modal-body');
$modalFooterPos = strpos($saRolesModals, 'modal-footer');
$formClosePos = strpos($saRolesModals, '</form>');
assertTest($formPos !== false && $modalBodyPos !== false && $modalFooterPos !== false && $formClosePos !== false, "Modals/Superadmin_roles_modals.php elements exist");
assertTest($formPos < $modalBodyPos && $modalFooterPos < $formClosePos, "Superadmin_roles_modals.php <form> encapsulates both modal-body and modal-footer");

// 4.5 emails/claim_business.php duplicate tags check
$claimBusiness = file_get_contents("$rootDir/app/Views/emails/claim_business.php");
$claimAnalysis = HtmlTagStackAnalyzer::analyze($claimBusiness, ['table', 'tr', 'td', 'div']);
assertTest($claimAnalysis['valid'], "emails/claim_business.php table/tr/td stack is 100% balanced", implode(", ", $claimAnalysis['errors'] ?: $claimAnalysis['unclosed']));

// 4.6 Components/b2b_pricing_new.php and b2b_pricing_table.php
$b2bNew = file_get_contents("$rootDir/app/Views/Components/b2b_pricing_new.php");
$b2bTable = file_get_contents("$rootDir/app/Views/Components/b2b_pricing_table.php");
$b2bNewAnalysis = HtmlTagStackAnalyzer::analyze($b2bNew, ['section', 'div']);
$b2bTableAnalysis = HtmlTagStackAnalyzer::analyze($b2bTable, ['section', 'div']);
assertTest($b2bNewAnalysis['valid'], "Components/b2b_pricing_new.php section & div tags are balanced", implode(", ", $b2bNewAnalysis['errors'] ?: $b2bNewAnalysis['unclosed']));
assertTest($b2bTableAnalysis['valid'], "Components/b2b_pricing_table.php section & div tags are balanced", implode(", ", $b2bTableAnalysis['errors'] ?: $b2bTableAnalysis['unclosed']));

// 4.7 Public/Marketing/landing.php #socialProofToast closure
$landingContent = file_get_contents("$rootDir/app/Views/Public/Marketing/landing.php");
$toastPos = strpos($landingContent, 'id="socialProofToast"');
assertTest($toastPos !== false, "landing.php contains #socialProofToast");
$landingAnalysis = HtmlTagStackAnalyzer::analyze($landingContent, ['div']);
assertTest($landingAnalysis['valid'], "landing.php div tag stack is completely balanced at EOF", implode(", ", $landingAnalysis['errors'] ?: $landingAnalysis['unclosed']));

// 4.8 Div Soup and Redundant Wrapper Pruning Checks
$calendarContent = file_get_contents("$rootDir/app/Views/Admin/dashboard/calendar.php");
assertTest(!str_contains($calendarContent, '<div><div id="adminSmartCalendar"'), "calendar.php has pruned redundant wrapper div around smart calendar");

$gadsContent = file_get_contents("$rootDir/app/Views/Superadmin/google_ads.php");
assertTest(!str_contains($gadsContent, '<div><div class="gads-chart-title">'), "google_ads.php has pruned redundant wrapper divs around gads-chart-title");

$settingsContent = file_get_contents("$rootDir/app/Views/Admin/settings.php");
assertTest(!str_contains($settingsContent, '<div class="container-fluid px-3 p-lg-4">'), "Admin/settings.php has flattened nested container-fluid");

// -------------------------------------------------------------
// SUMMARY
// -------------------------------------------------------------
echo "\n=============================================================\n";
echo "Milestone 1 Empirical Challenger Results:\n";
echo "Total Tests:  $totalTests\n";
echo "Passed:       $passedTests\n";
echo "Failed:       $failedTests\n";
echo "=============================================================\n";

if ($failedTests > 0) {
    echo "\nFailed Test Summaries:\n";
    foreach ($failures as $f) {
        echo " - $f\n";
    }
    exit(1);
}

echo "\nVERDICT: ALL EMPIRICAL INTEGRATION AND REGRESSION CHALLENGES PASSED.\n";
exit(0);
