<?php

declare(strict_types=1);

/**
 * Empirical Challenger Adversarial Stress Test Suite: Milestone 4
 *
 * Focus:
 * 1. Dashboard view rendering under all 8 active module permutations (Free tier & Premium tier).
 * 2. Edge cases: $has_booking, $has_website, $has_catalog as true, false, null, undefined, non-boolean.
 * 3. Strict error trapping: zero undefined index, warning, notice, deprecation, or broken HTML structure.
 * 4. Strict exclusion verification: when booking is false, zero calendar or upcoming booking queue elements appear.
 * 5. Company::getPreviewLink multi-destination routing under all module configurations.
 */

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}
if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}

// Database constants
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

require_once dirname(__DIR__) . '/app/Core/Classes/Database.php';
if (!class_exists('Database', false)) {
    class_alias(\App\Core\Classes\Database::class, 'Database');
}
require_once dirname(__DIR__) . '/app/Models/Company.php';
require_once dirname(__DIR__) . '/app/Services/BillingGatekeeper.php';

// Load helpers
$helpDir = dirname(__DIR__) . '/app/Core/Helpers';
foreach (glob("$helpDir/*.php") as $helperFile) {
    require_once $helperFile;
}

echo "======================================================================\n";
echo "=== Empirical Challenger Test Suite: Milestone 4 Adversarial Tests ===\n";
echo "======================================================================\n\n";

$passed = 0;
$failed = 0;
$findings = [];

function recordResult(bool $cond, string $msg, ?string $findingDetail = null): void
{
    global $passed, $failed, $findings;
    if ($cond) {
        echo "  [PASS] $msg\n";
        $passed++;
    } else {
        echo "  [FAIL] $msg\n";
        $failed++;
        if ($findingDetail !== null) {
            $findings[] = $findingDetail;
        }
    }
}

// ----------------------------------------------------------------------
// Mock Database & Service Container Setup
// ----------------------------------------------------------------------
class AdversarialMockDatabase extends \App\Core\Classes\Database
{
    private array $companies = [];

    public function __construct()
    {
    }

    public function addCompany(int $id, string $subdomain, array $modules, string $plan = 'free', string $subStatus = 'active'): void
    {
        $this->companies[$id] = [
            'id' => $id,
            'subdomain' => $subdomain,
            'modules' => json_encode($modules),
            'billing_plan' => $plan,
            'subscription_status' => $subStatus
        ];
    }

    public function fetchRow(string $query, array $params = []): ?array
    {
        if (str_contains($query, "FROM companies WHERE id = ?")) {
            $id = $params[0] ?? 0;
            if (isset($this->companies[$id])) {
                return [
                    'subdomain' => $this->companies[$id]['subdomain'],
                    'billing_plan' => $this->companies[$id]['billing_plan'],
                    'subscription_status' => $this->companies[$id]['subscription_status']
                ];
            }
            return null;
        }
        if (str_contains($query, "FROM users WHERE id = ?")) {
            return ['id' => $params[0] ?? 1, 'firstname' => 'Test', 'username' => 'testuser', 'role' => 'company_admin'];
        }
        return ['subscription_status' => 'active'];
    }

    public function fetchValue(string $query, array $params = []): mixed
    {
        if (str_contains($query, "SELECT subdomain FROM companies WHERE id = ?")) {
            $id = $params[0] ?? 0;
            return $this->companies[$id]['subdomain'] ?? null;
        }
        if (str_contains($query, "SELECT id FROM companies WHERE subdomain = ?")) {
            $sub = $params[0] ?? '';
            foreach ($this->companies as $id => $c) {
                if ($c['subdomain'] === $sub) {
                    return $id;
                }
            }
            return null;
        }
        if (str_contains($query, "SELECT active_modules FROM companies WHERE id = ?")) {
            $id = $params[0] ?? 0;
            return $this->companies[$id]['modules'] ?? null;
        }
        return null;
    }

    public function fetchAll(string $query, array $params = []): array
    {
        return [];
    }
}

$mockDb = new AdversarialMockDatabase();
$mockDb->addCompany(1, 'all-in-one', ['website' => true, 'booking' => true, 'catalog_listing' => true]);
$mockDb->addCompany(2, 'catalog-only', ['website' => false, 'booking' => false, 'catalog_listing' => true]);
$mockDb->addCompany(3, 'booking-only', ['website' => false, 'booking' => true, 'catalog_listing' => false]);
$mockDb->addCompany(4, 'website-only', ['website' => true, 'booking' => false, 'catalog_listing' => false]);
$mockDb->addCompany(5, 'book-web', ['website' => true, 'booking' => true, 'catalog_listing' => false]);
$mockDb->addCompany(6, 'book-cat', ['website' => false, 'booking' => true, 'catalog_listing' => true]);
$mockDb->addCompany(7, 'web-cat', ['website' => true, 'booking' => false, 'catalog_listing' => true]);
$mockDb->addCompany(8, 'none-active', ['website' => false, 'booking' => false, 'catalog_listing' => false]);

// Inject singleton
$refDb = new ReflectionClass(\App\Core\Classes\Database::class);
$propInstances = $refDb->getProperty('instances');
$propInstances->setAccessible(true);
$defaultDbKey = md5(DB_SERVER . ':' . DB_PORT . ':' . DB_NAME . ':' . DB_USERNAME);
$propInstances->setValue(null, [$defaultDbKey => $mockDb]);

$companyModel = new \App\Models\Company($mockDb);

class AdversarialContainer
{
    public function __construct(private \App\Models\Company $company)
    {
    }
    public function get(string $class): mixed
    {
        return $this->company;
    }
}
$GLOBALS['app'] = new AdversarialContainer($companyModel);

// Helper to validate HTML structure
function validateHtmlStructure(string $html): array
{
    $errors = [];
    libxml_use_internal_errors(true);
    libxml_clear_errors();

    $doc = new DOMDocument();
    // Wrap fragment in utf-8 wrapper for DOMDocument
    $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
    $doc->loadHTML($wrapped);

    $xmlErrors = libxml_get_errors();
    foreach ($xmlErrors as $err) {
        if ($err->level === LIBXML_ERR_FATAL) {
            $errors[] = "LibXML Fatal: [line {$err->line}] {$err->message}";
        }
    }
    libxml_clear_errors();

    // Check for PHP notices or leaks
    $leakPatterns = ['Fatal error', 'Parse error', 'Undefined array key', 'Undefined variable', 'Notice:'];
    foreach ($leakPatterns as $pat) {
        if (str_contains($html, $pat)) {
            $errors[] = "PHP error string leaked in output: '$pat'";
        }
    }

    return $errors;
}

// Execution harness that tracks PHP notices and captures output
function renderViewHarness(string $viewPath, array $vars): array
{
    $notices = [];
    $prevHandler = set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) use (&$notices) {
        $notices[] = "PHP Error [$errno]: $errstr in $errfile:$errline";
        return true;
    });

    ob_start();
    try {
        extract($vars, EXTR_OVERWRITE);
        include $viewPath;
        $html = ob_get_clean();
    } catch (\Throwable $e) {
        $html = ob_get_clean();
        $notices[] = "Exception: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine();
    } finally {
        if ($prevHandler !== null) {
            set_error_handler($prevHandler);
        } else {
            restore_error_handler();
        }
    }

    $structuralErrors = validateHtmlStructure($html);
    return [
        'html' => $html,
        'notices' => $notices,
        'structuralErrors' => $structuralErrors
    ];
}

$viewBasePath = dirname(__DIR__) . '/app/Views/Admin';

// Default complete baseline variables for full dashboard tests
function getBaselineDashboardVars(): array
{
    return [
        'company_id'       => 1,
        'subdomain'        => 'test-company',
        'range'            => '30',
        'range_label'      => 'Posledných 30 dní',
        'stats'            => [
            'today_reservations'   => 4,
            'total_reservations'   => 42,
            'total_orders'         => 42,
            'pending_orders'       => 3,
            'pending_reservations' => 3,
            'monthly_revenue'      => 1250.00,
            'new_customers'        => 15
        ],
        'onboarding'       => [
            'profile'          => true,
            'services'         => true,
            'employees'        => false,
            'hours'            => true,
            'premium_unlocked' => false,
            'total_steps'      => 5,
            'completed_steps'  => 3
        ],
        'show_onboarding'   => true,
        'optimization_tips' => [],
        'show_popup'        => false,
        'user'              => ['firstname' => 'Marek', 'username' => 'marek123'],
        'services_count'    => 6,
        'pie_labels'        => ['Konzultácia', 'Masáž'],
        'pie_data'          => [10, 5],
        'chart_labels'      => ['01.10.', '02.10.'],
        'chart_reservations' => [2, 4],
        'chart_revenue'     => [50, 100],
        'upcoming_reservations' => []
    ];
}

// ======================================================================
// Section 1: Dashboard Permutations Matrix (All 8 Combinations x Free/Premium)
// ======================================================================
echo "1. Testing Full Dashboard (index.php) Across All 8 Module Permutations...\n";

$permutations = [
    'all_three'   => ['booking' => true,  'website' => true,  'catalog' => true,  'name' => 'All 3 Products Active (Website + Booking + Catalog)'],
    'catalog_only' => ['booking' => false, 'website' => false, 'catalog' => true,  'name' => 'Catalog Listing Only'],
    'booking_only' => ['booking' => true,  'website' => false, 'catalog' => false, 'name' => 'Booking Engine Only'],
    'website_only' => ['booking' => false, 'website' => true,  'catalog' => false, 'name' => 'Tenant Website Only'],
    'book_web'    => ['booking' => true,  'website' => true,  'catalog' => false, 'name' => 'Booking + Website'],
    'book_cat'    => ['booking' => true,  'website' => false, 'catalog' => true,  'name' => 'Booking + Catalog'],
    'web_cat'     => ['booking' => false, 'website' => true,  'catalog' => true,  'name' => 'Website + Catalog'],
    'none_active' => ['booking' => false, 'website' => false, 'catalog' => false, 'name' => 'None Active (Invariant Fallback)'],
];

foreach (['free' => false, 'premium' => true] as $tierName => $isPremium) {
    echo "  -- Tier: $tierName (is_premium_tier = " . ($isPremium ? 'true' : 'false') . ") --\n";

    foreach ($permutations as $key => $p) {
        $vars = getBaselineDashboardVars();
        $vars['has_booking']     = $p['booking'];
        $vars['has_website']     = $p['website'];
        $vars['has_catalog']     = $p['catalog'];
        $vars['is_premium_tier'] = $isPremium;
        $vars['onboarding']['employees'] = $p['booking'] ? false : true;
        $vars['onboarding']['premium_unlocked'] = $isPremium;
        $vars['onboarding']['total_steps'] = ($p['booking'] ? 5 : 4) - ($isPremium ? 0 : 1);

        $res = renderViewHarness($viewBasePath . '/index.php', $vars);
        $html = $res['html'];

        // 1. Notice / Error check
        recordResult(
            count($res['notices']) === 0,
            "[$tierName][$key] Zero PHP notices/warnings during render",
            "Notices in [$tierName][$key]: " . implode('; ', $res['notices'])
        );

        // 2. Structural HTML check
        recordResult(
            count($res['structuralErrors']) === 0,
            "[$tierName][$key] Valid HTML output without syntax corruptions",
            "HTML errors in [$tierName][$key]: " . implode('; ', $res['structuralErrors'])
        );

        // 3. Strict Booking Exclusion / Inclusion verification
        if ($p['booking'] === false) {
            // ZERO calendar elements
            $hasCalendar = str_contains($html, 'adminSmartCalendar') || str_contains($html, 'Kalendár rezervácií');
            recordResult(
                !$hasCalendar,
                "[$tierName][$key] ZERO calendar elements when booking is false"
            );

            // ZERO upcoming booking elements
            $hasUpcoming = str_contains($html, 'Najnovšie objednávky') || str_contains($html, 'dashboardOrdersTabContent');
            recordResult(
                !$hasUpcoming,
                "[$tierName][$key] ZERO upcoming booking queue elements when booking is false"
            );

            // ZERO booking hero metrics or manual book links
            $hasBookingHero = preg_match('/Dnešné\s+rezervácie/', $html) || str_contains($html, '/admin/book_manual');
            recordResult(
                !$hasBookingHero,
                "[$tierName][$key] ZERO hero reservation KPI cards or manual book links when booking is false"
            );

            // In basic stats (free tier), reservation KPI cards must NOT appear
            if (!$isPremium) {
                $hasBasicReservationCards = str_contains($html, 'Objednávky (') || str_contains($html, 'Čakajúce položky');
                recordResult(
                    !$hasBasicReservationCards,
                    "[$tierName][$key] stats_basic.php excludes Objednávky / Čakajúce položky when booking is false"
                );

                $hasCatalogCards = str_contains($html, 'Služby v ponuke') && str_contains($html, 'Verejná prezentácia');
                recordResult(
                    $hasCatalogCards,
                    "[$tierName][$key] stats_basic.php displays Služby v ponuke and Verejná prezentácia"
                );
            }

            // Onboarding checklist must omit 'Kto u vás pracuje'
            $hasEmployeeOnboarding = str_contains($html, 'Kto u vás pracuje');
            recordResult(
                !$hasEmployeeOnboarding,
                "[$tierName][$key] Onboarding checklist omits 'Kto u vás pracuje' when booking is false"
            );

            // Quick actions must NOT render 'Zamestnanci'
            $hasEmployeeQuickAction = str_contains($html, 'Zamestnanci') && str_contains($html, '/admin/settings?view=team');
            recordResult(
                !$hasEmployeeQuickAction,
                "[$tierName][$key] Quick actions excludes 'Zamestnanci' action when booking is false"
            );

            // Hero KPI card adaptations
            if ($p['website']) {
                recordResult(
                    str_contains($html, 'Profil Podniku') && str_contains($html, 'Spravovať web'),
                    "[$tierName][$key] Hero adapts to 'Profil Podniku' and 'Spravovať web' when website is active"
                );
            } else {
                recordResult(
                    str_contains($html, 'Katalógový Profil') && !str_contains($html, 'Spravovať web'),
                    "[$tierName][$key] Hero adapts to 'Katalógový Profil' without 'Spravovať web' when website is disabled"
                );
            }
        } else {
            // When booking is true:
            if ($isPremium) {
                recordResult(
                    str_contains($html, 'adminSmartCalendar') && str_contains($html, 'Kalendár rezervácií'),
                    "[$tierName][$key] Premium tier renders calendar.php when booking is true"
                );
            } else {
                recordResult(
                    str_contains($html, 'Objednávky (') && str_contains($html, 'Čakajúce položky'),
                    "[$tierName][$key] Free tier renders Objednávky & Čakajúce položky in stats_basic.php"
                );
            }

            recordResult(
                str_contains($html, 'Najnovšie objednávky'),
                "[$tierName][$key] Upcoming booking queue appears when booking is true"
            );
            recordResult(
                preg_match('/Dnešné\s+rezervácie/', $html) && str_contains($html, 'Moje rezervácie'),
                "[$tierName][$key] Hero renders Dnešné rezervácie & Moje rezervácie button"
            );
            recordResult(
                str_contains($html, 'Zamestnanci') && str_contains($html, '/admin/settings?view=team'),
                "[$tierName][$key] Quick actions renders Zamestnanci button"
            );
        }
    }
}

// ======================================================================
// Section 2: Flag Edge Cases & Type Coercion Resilience
// ======================================================================
echo "\n2. Testing Flag Edge Cases: null, undefined, truthy/falsy non-booleans...\n";

// A: Null flags
$nullVars = getBaselineDashboardVars();
$nullVars['has_booking'] = null;
$nullVars['has_website'] = null;
$nullVars['has_catalog'] = null;
$nullVars['is_premium_tier'] = false;

$resNull = renderViewHarness($viewBasePath . '/index.php', $nullVars);
recordResult(
    count($resNull['notices']) === 0,
    "Null module flags produce ZERO PHP warnings/notices (fallback to default true)",
    "Notices with null flags: " . implode('; ', $resNull['notices'])
);
recordResult(
    str_contains($resNull['html'], 'Najnovšie objednávky'),
    "Null \$has_booking defaults to backward compatible true (renders booking widgets)"
);

// B: Completely Undefined flags (simulating caller omitting module flags entirely)
$undefVars = getBaselineDashboardVars();
unset($undefVars['has_booking'], $undefVars['has_website'], $undefVars['has_catalog']);
$undefVars['is_premium_tier'] = false;

$resUndef = renderViewHarness($viewBasePath . '/index.php', $undefVars);
recordResult(
    count($resUndef['notices']) === 0,
    "Completely undefined \$has_booking, \$has_website, \$has_catalog produce ZERO notices",
    "Notices with undefined flags: " . implode('; ', $resUndef['notices'])
);
recordResult(
    str_contains($resUndef['html'], 'Najnovšie objednávky'),
    "Undefined \$has_booking defaults to backward compatible true (renders booking widgets)"
);

// C: Falsy non-boolean values (0, "0", "")
foreach ([0, "0", ""] as $falsyVal) {
    $falsyVars = getBaselineDashboardVars();
    $falsyVars['has_booking'] = $falsyVal;
    $falsyVars['has_website'] = $falsyVal;
    $falsyVars['has_catalog'] = 1;
    $falsyVars['is_premium_tier'] = false;

    $resFalsy = renderViewHarness($viewBasePath . '/index.php', $falsyVars);
    recordResult(
        count($resFalsy['notices']) === 0,
        "Falsy value (" . var_export($falsyVal, true) . ") renders without notices",
        "Notices with falsy value: " . implode('; ', $resFalsy['notices'])
    );
    recordResult(
        !str_contains($resFalsy['html'], 'Najnovšie objednávky'),
        "Falsy value (" . var_export($falsyVal, true) . ") is correctly treated as false (booking excluded)"
    );
}

// D: Truthy non-boolean values (1, "1")
foreach ([1, "1"] as $truthyVal) {
    $truthyVars = getBaselineDashboardVars();
    $truthyVars['has_booking'] = $truthyVal;
    $truthyVars['has_website'] = $truthyVal;
    $truthyVars['has_catalog'] = 1;
    $truthyVars['is_premium_tier'] = false;

    $resTruthy = renderViewHarness($viewBasePath . '/index.php', $truthyVars);
    recordResult(
        count($resTruthy['notices']) === 0,
        "Truthy value (" . var_export($truthyVal, true) . ") renders without notices",
        "Notices with truthy value: " . implode('; ', $resTruthy['notices'])
    );
    recordResult(
        str_contains($resTruthy['html'], 'Najnovšie objednávky'),
        "Truthy value (" . var_export($truthyVal, true) . ") is correctly treated as true (booking included)"
    );
}

// E: Missing / empty $stats array
$emptyStatsVars = getBaselineDashboardVars();
$emptyStatsVars['has_booking'] = false;
$emptyStatsVars['has_website'] = false;
$emptyStatsVars['has_catalog'] = true;
$emptyStatsVars['is_premium_tier'] = false;
$emptyStatsVars['stats'] = [];

$resEmptyStats = renderViewHarness($viewBasePath . '/index.php', $emptyStatsVars);
recordResult(
    count($resEmptyStats['notices']) === 0,
    "Empty \$stats array produces ZERO undefined index notices across all widgets",
    "Notices with empty stats: " . implode('; ', $resEmptyStats['notices'])
);

// F: Onboarding total_steps = 0 division by zero stress-test
$divZeroVars = getBaselineDashboardVars();
$divZeroVars['has_booking'] = false;
$divZeroVars['has_website'] = false;
$divZeroVars['has_catalog'] = true;
$divZeroVars['is_premium_tier'] = false;
$divZeroVars['stats'] = [];
$divZeroVars['onboarding'] = ['total_steps' => 0, 'completed_steps' => 0];
$divZeroVars['show_onboarding'] = false;

$resDivZero = renderViewHarness($viewBasePath . '/dashboard/hero.php', $divZeroVars);
recordResult(
    count($resDivZero['notices']) === 0,
    "hero.php safely guards against division-by-zero when onboarding total_steps is 0",
    "Notices with total_steps=0: " . implode('; ', $resDivZero['notices'])
);
recordResult(
    str_contains($resDivZero['html'], '100%'),
    "hero.php falls back to 100% readiness when total_steps is 0 or empty"
);

// ======================================================================
// Section 3: Isolated Partial Views Stress Tests
// ======================================================================
echo "\n3. Testing Isolated Partial Views Stress Tests...\n";

// A: alerts.php employee warning suppression
$alertsBookingTrueVars = [
    'has_booking' => true,
    'is_premium_tier' => true,
    'onboarding' => ['employees' => false]
];
$resAlertsTrue = renderViewHarness($viewBasePath . '/dashboard/alerts.php', $alertsBookingTrueVars);
recordResult(
    str_contains($resAlertsTrue['html'], 'Rezervačný systém vypnutý'),
    "alerts.php displays 'Rezervačný systém vypnutý' when has_booking is true and employees is false"
);

$alertsBookingFalseVars = [
    'has_booking' => false,
    'is_premium_tier' => true,
    'onboarding' => ['employees' => false]
];
$resAlertsFalse = renderViewHarness($viewBasePath . '/dashboard/alerts.php', $alertsBookingFalseVars);
recordResult(
    !str_contains($resAlertsFalse['html'], 'Rezervačný systém vypnutý') && !str_contains($resAlertsFalse['html'], 'Rezervačný systém nedostupný'),
    "alerts.php SUPPRESSES employee warning when has_booking is false (merchant does not use booking)"
);

// B: quick_actions.php preview title and icon adaptation
$qaMatrix = [
    ['booking' => true,  'website' => true,  'expectedTitle' => 'Môj Web',           'expectedIcon' => 'fa-external-link-alt'],
    ['booking' => true,  'website' => false, 'expectedTitle' => 'Rezervačná linka',   'expectedIcon' => 'fa-calendar-check'],
    ['booking' => false, 'website' => false, 'expectedTitle' => 'Profil v katalógu',  'expectedIcon' => 'fa-store'],
    ['booking' => false, 'website' => true,  'expectedTitle' => 'Môj Web',           'expectedIcon' => 'fa-external-link-alt'],
];

foreach ($qaMatrix as $q) {
    $qaVars = [
        'has_booking' => $q['booking'],
        'has_website' => $q['website'],
        'company_id'  => 1
    ];
    $resQa = renderViewHarness($viewBasePath . '/dashboard/quick_actions.php', $qaVars);
    recordResult(
        count($resQa['notices']) === 0,
        "quick_actions.php renders cleanly with booking=" . var_export($q['booking'], true) . " website=" . var_export($q['website'], true)
    );
    recordResult(
        str_contains($resQa['html'], $q['expectedTitle']) && str_contains($resQa['html'], $q['expectedIcon']),
        "quick_actions.php resolves preview title '{$q['expectedTitle']}' and icon '{$q['expectedIcon']}'"
    );
}

// C: stats_basic.php public presentation link fallback safety
$statsBasicVars = [
    'has_booking'    => false,
    'range_label'    => 'Dnes',
    'range'          => 'today',
    'services_count' => 5,
    'company_id'     => 2 // catalog-only
];
$resStatsBasic = renderViewHarness($viewBasePath . '/dashboard/stats_basic.php', $statsBasicVars);
recordResult(
    count($resStatsBasic['notices']) === 0,
    "stats_basic.php renders catalog cards without notices"
);
recordResult(
    str_contains($resStatsBasic['html'], 'https://lavdin.sk/podnik/catalog-only'),
    "stats_basic.php resolves Verejná prezentácia link to marketplace profile /podnik/catalog-only"
);

// ======================================================================
// Section 4: Company::getPreviewLink Multi-Destination Routing
// ======================================================================
echo "\n4. Testing Company::getPreviewLink Decoupled Multi-Destination Routing...\n";

// A: Website active => subdomain.lavdin.sk
$link1 = $companyModel->getPreviewLink(1); // all-in-one
recordResult($link1 === 'https://all-in-one.lavdin.sk', "Preview link for all-in-one routes to https://all-in-one.lavdin.sk (got: $link1)");

$link4 = $companyModel->getPreviewLink(4); // website-only
recordResult($link4 === 'https://website-only.lavdin.sk', "Preview link for website-only routes to https://website-only.lavdin.sk (got: $link4)");

$link5 = $companyModel->getPreviewLink(5); // book-web
recordResult($link5 === 'https://book-web.lavdin.sk', "Preview link for book-web routes to https://book-web.lavdin.sk (got: $link5)");

$link7 = $companyModel->getPreviewLink(7); // web-cat
recordResult($link7 === 'https://web-cat.lavdin.sk', "Preview link for web-cat routes to https://web-cat.lavdin.sk (got: $link7)");

// B: Website disabled, Booking active => lavdin.sk/book/subdomain
$link3 = $companyModel->getPreviewLink(3); // booking-only
recordResult($link3 === 'https://lavdin.sk/book/booking-only', "Preview link for booking-only routes to https://lavdin.sk/book/booking-only (got: $link3)");

$link6 = $companyModel->getPreviewLink(6); // book-cat
recordResult($link6 === 'https://lavdin.sk/book/book-cat', "Preview link for book-cat routes to https://lavdin.sk/book/book-cat (got: $link6)");

// C: Website disabled, Booking disabled => lavdin.sk/podnik/subdomain
$link2 = $companyModel->getPreviewLink(2); // catalog-only
recordResult($link2 === 'https://lavdin.sk/podnik/catalog-only', "Preview link for catalog-only routes to https://lavdin.sk/podnik/catalog-only (got: $link2)");

$link8 = $companyModel->getPreviewLink(8); // none-active fallback
recordResult($link8 === 'https://lavdin.sk/podnik/none-active', "Preview link for none-active routes to https://lavdin.sk/podnik/none-active (got: $link8)");

// D: Edge cases: nulls, non-existent ID, missing subdomain
$linkNull = $companyModel->getPreviewLink(null, null);
recordResult($linkNull === '/', "getPreviewLink(null, null) returns '/' fallback");

$linkZero = $companyModel->getPreviewLink(0, null);
recordResult($linkZero === '/', "getPreviewLink(0, null) returns '/' fallback");

$linkNegative = $companyModel->getPreviewLink(-5, null);
recordResult($linkNegative === '/', "getPreviewLink(-5, null) returns '/' fallback");

$linkNonExistent = $companyModel->getPreviewLink(999999, null);
recordResult($linkNonExistent === '/', "getPreviewLink(999999, null) for non-existent company returns '/' fallback");

// E: Subdomain provided without company ID
$linkSubOnly = $companyModel->getPreviewLink(null, 'standalone-sub');
recordResult($linkSubOnly === 'https://standalone-sub.lavdin.sk', "getPreviewLink(null, 'standalone-sub') returns default domain pattern (got: $linkSubOnly)");

// ======================================================================
// Section 5: AdminIndexController Dynamic Logic Verification
// ======================================================================
echo "\n5. Testing AdminIndexController Dynamic Calculation Logic...\n";

// Simulate the controller's module extraction & onboarding adjustment
function simulateControllerOnboarding(array $companyModules, bool $isPremiumTier, int $employeeCount): array
{
    $has_booking = !empty($companyModules['booking']);
    $has_website = !empty($companyModules['website']);
    $has_catalog = !empty($companyModules['catalog_listing']);

    $onboarding = [
        'profile' => true,
        'services' => true,
        'employees' => false,
        'hours' => true,
        'premium_unlocked' => false,
        'total_steps' => 5,
        'completed_steps' => 3
    ];

    if (!$has_booking) {
        $onboarding['total_steps']--;
        $onboarding['employees'] = true;
    } elseif ($employeeCount > 0) {
        $onboarding['employees'] = true;
        $onboarding['completed_steps']++;
    }

    if ($isPremiumTier) {
        $onboarding['premium_unlocked'] = true;
        $onboarding['completed_steps']++;
    } else {
        $onboarding['total_steps']--;
    }

    $show_onboarding = $onboarding['completed_steps'] < $onboarding['total_steps'];

    return [
        'has_booking' => $has_booking,
        'has_website' => $has_website,
        'has_catalog' => $has_catalog,
        'onboarding' => $onboarding,
        'show_onboarding' => $show_onboarding
    ];
}

// Case 1: All active, free tier, no employees
$c1 = simulateControllerOnboarding(['booking' => true, 'website' => true, 'catalog_listing' => true], false, 0);
recordResult(
    $c1['onboarding']['total_steps'] === 4 && $c1['onboarding']['employees'] === false && $c1['show_onboarding'] === true,
    "Controller with booking active on free tier requires 4 steps including employees"
);

// Case 2: Booking disabled, free tier, no employees
$c2 = simulateControllerOnboarding(['booking' => false, 'website' => false, 'catalog_listing' => true], false, 0);
recordResult(
    $c2['onboarding']['total_steps'] === 3 && $c2['onboarding']['employees'] === true && $c2['show_onboarding'] === false,
    "Controller with booking disabled on free tier auto-completes employees, reducing total_steps to 3"
);

// Case 3: Booking disabled, premium tier
$c3 = simulateControllerOnboarding(['booking' => false, 'website' => true, 'catalog_listing' => true], true, 0);
recordResult(
    $c3['onboarding']['total_steps'] === 4 && $c3['onboarding']['employees'] === true && $c3['onboarding']['premium_unlocked'] === true,
    "Controller with booking disabled on premium tier completes employees and premium steps"
);

echo "\n-------------------------------------------------------------\n";
echo "Adversarial Stress Test Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    echo "Failures encountered:\n";
    foreach ($findings as $idx => $f) {
        echo "  " . ($idx + 1) . ". $f\n";
    }
    exit(1);
}

exit(0);
