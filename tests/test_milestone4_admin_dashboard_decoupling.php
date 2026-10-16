<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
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

echo "=== Test Suite: Milestone 4 - Admin Dashboard Widgets & Checklist Gating (R4) ===\n\n";

$passed = 0;
$failed = 0;

function assertCondition(bool $cond, string $msg): void
{
    global $passed, $failed;
    if ($cond) {
        echo "  [PASS] $msg\n";
        $passed++;
    } else {
        echo "  [FAIL] $msg\n";
        $failed++;
    }
}

// ----------------------------------------------------------------------
// 1. Admin Index View (app/Views/Admin/index.php) Module Gating
// ----------------------------------------------------------------------
echo "1. Testing Admin/index.php Gating of Calendar and Upcoming Widgets...\n";
$indexContent = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/index.php');

assertCondition(
    str_contains($indexContent, 'if ($has_booking ?? true)') && str_contains($indexContent, "include __DIR__ . '/dashboard/calendar.php';"),
    "index.php gates calendar.php on \$has_booking ?? true"
);

assertCondition(
    str_contains($indexContent, 'if ($has_booking ?? true)') && str_contains($indexContent, "include __DIR__ . '/dashboard/upcoming.php';"),
    "index.php gates upcoming.php on \$has_booking ?? true"
);

// ----------------------------------------------------------------------
// 2. Admin Hero View (app/Views/Admin/dashboard/hero.php) Adaptive Card
// ----------------------------------------------------------------------
echo "\n2. Testing Admin/dashboard/hero.php Adaptive KPI Card & Action Buttons...\n";
$heroContent = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php');

assertCondition(
    str_contains($heroContent, 'if ($has_booking ?? true):') && str_contains($heroContent, 'Dnešné'),
    "hero.php wraps 'Dnešné rezervácie' KPI card in if (\$has_booking ?? true):"
);

assertCondition(
    str_contains($heroContent, 'Aktívny') && str_contains($heroContent, 'Katalógový Profil'),
    "hero.php else branch renders adapted KPI card with 'Aktívny' and 'Katalógový Profil'"
);

assertCondition(
    str_contains($heroContent, 'Profil Podniku') && str_contains($heroContent, '$has_website'),
    "hero.php dynamically displays 'Profil Podniku' when merchant has website enabled"
);

assertCondition(
    str_contains($heroContent, 'Pripravenosť profilu'),
    "hero.php renders profile readiness progress / status indicators in adapted card"
);

assertCondition(
    str_contains($heroContent, 'Moje služby') && str_contains($heroContent, 'Produkty'),
    "hero.php adapts action buttons for non-booking merchants (Moje služby, Produkty)"
);

// ----------------------------------------------------------------------
// 3. Admin Basic Stats View (app/Views/Admin/dashboard/stats_basic.php)
// ----------------------------------------------------------------------
echo "\n3. Testing Admin/dashboard/stats_basic.php Reservation Gating & Catalog Cards...\n";
$statsBasicContent = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php');

assertCondition(
    str_contains($statsBasicContent, 'if ($has_booking ?? true):') && str_contains($statsBasicContent, 'Objednávky'),
    "stats_basic.php wraps reservation KPI cards (Objednávky, Čakajúce) in if (\$has_booking ?? true):"
);

assertCondition(
    str_contains($statsBasicContent, 'Služby v ponuke') && str_contains($statsBasicContent, '/admin/settings?view=services'),
    "stats_basic.php else branch provides 'Služby v ponuke' card linking to services"
);

assertCondition(
    str_contains($statsBasicContent, 'fa-concierge-bell') || str_contains($statsBasicContent, 'fa-store'),
    "stats_basic.php uses concierge-bell or store icon for catalog services card"
);

assertCondition(
    str_contains($statsBasicContent, 'Verejná prezentácia') && str_contains($statsBasicContent, 'Aktívny'),
    "stats_basic.php else branch provides 'Verejná prezentácia' card showing 'Aktívny'"
);

assertCondition(
    str_contains($statsBasicContent, 'fa-eye') || str_contains($statsBasicContent, 'fa-globe'),
    "stats_basic.php uses eye or globe icon for public presentation card"
);

assertCondition(
    str_contains($statsBasicContent, 'getPreviewLink'),
    "stats_basic.php links public presentation card to company preview link"
);

// ----------------------------------------------------------------------
// 4. AdminIndexController Module Variables & Onboarding Adaptation
// ----------------------------------------------------------------------
echo "\n4. Testing AdminIndexController.php Module Extraction & Dynamic Logic...\n";
$controllerContent = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/AdminIndexController.php');

assertCondition(
    str_contains($controllerContent, 'company_get_modules') && str_contains($controllerContent, '$company_modules'),
    "AdminIndexController loads company modules via company_get_modules"
);

assertCondition(
    str_contains($controllerContent, '$has_booking = !empty($company_modules[\'booking\']);'),
    "AdminIndexController extracts \$has_booking boolean flag"
);

assertCondition(
    str_contains($controllerContent, '$has_website = !empty($company_modules[\'website\']);'),
    "AdminIndexController extracts \$has_website boolean flag"
);

assertCondition(
    str_contains($controllerContent, '$has_catalog = !empty($company_modules[\'catalog_listing\']);'),
    "AdminIndexController extracts \$has_catalog boolean flag"
);

assertCondition(
    str_contains($controllerContent, 'if (!$has_booking)') && str_contains($controllerContent, "\$onboarding['employees'] = true;"),
    "AdminIndexController auto-completes employees step when booking is disabled"
);

assertCondition(
    str_contains($controllerContent, "\$onboarding['total_steps']--;"),
    "AdminIndexController decrements total_steps when employees are not required"
);

assertCondition(
    str_contains($controllerContent, "if (\$has_website && empty(\$profile_data['banner_image']))"),
    "AdminIndexController gates banner image optimization tip on \$has_website"
);

assertCondition(
    str_contains($controllerContent, "View::renderPage('Admin/index', get_defined_vars());"),
    "AdminIndexController passes defined variables (\$has_booking, \$has_website, etc.) to view"
);

// ----------------------------------------------------------------------
// 5. Alerts, Onboarding Checklist & Quick Actions Gating
// ----------------------------------------------------------------------
echo "\n5. Testing alerts.php, onboarding.php, and quick_actions.php Gating...\n";
$alertsContent = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/alerts.php');
assertCondition(
    str_contains($alertsContent, '($has_booking ?? true)') && str_contains($alertsContent, "onboarding['employees']"),
    "alerts.php gates 'Rezervačný systém vypnutý' warning on (\$has_booking ?? true)"
);

$onboardingContent = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/onboarding.php');
assertCondition(
    str_contains($onboardingContent, 'if ($has_booking ?? true):') && str_contains($onboardingContent, 'u vás pracuje'),
    "onboarding.php conditionally renders 'Kto u vás pracuje' checklist item on active booking"
);
assertCondition(
    str_contains($onboardingContent, '($has_booking ?? true) && !$onboarding[\'employees\']'),
    "onboarding.php next_link skips team settings when booking is disabled"
);

$quickActionsContent = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/quick_actions.php');
assertCondition(
    str_contains($quickActionsContent, 'if ($has_booking ?? true):') && str_contains($quickActionsContent, 'Zamestnanci'),
    "quick_actions.php gates 'Zamestnanci' action on \$has_booking"
);
assertCondition(
    str_contains($quickActionsContent, 'Rezervačná linka') && str_contains($quickActionsContent, 'Profil v katalógu'),
    "quick_actions.php adapts preview action title between 'Môj Web', 'Rezervačná linka', and 'Profil v katalógu'"
);

// ----------------------------------------------------------------------
// 6. Company::getPreviewLink Decoupled Multi-Destination Routing
// ----------------------------------------------------------------------
echo "\n6. Testing Company::getPreviewLink Decoupled Destinations...\n";
require_once dirname(__DIR__) . '/app/Core/Classes/Database.php';
require_once dirname(__DIR__) . '/app/Models/Company.php';
require_once dirname(__DIR__) . '/app/Core/Helpers/product_modules.php';

class MockM4Database extends \App\Core\Classes\Database
{
    private array $modulesMap = [];
    private array $subdomains = [];

    public function __construct()
    {
    }

    public function setCompany(int $id, string $subdomain, array $modules): void
    {
        $this->subdomains[$id] = $subdomain;
        $this->modulesMap[$id] = json_encode($modules);
    }

    public function fetchValue(string $query, array $params = []): mixed
    {
        if (str_contains($query, "SELECT subdomain FROM companies WHERE id = ?")) {
            return $this->subdomains[$params[0] ?? 0] ?? null;
        }
        if (str_contains($query, "SELECT id FROM companies WHERE subdomain = ?")) {
            $sub = $params[0] ?? '';
            foreach ($this->subdomains as $id => $s) {
                if ($s === $sub) {
                    return $id;
                }
            }
            return null;
        }
        if (str_contains($query, "SELECT active_modules FROM companies WHERE id = ?")) {
            return $this->modulesMap[$params[0] ?? 0] ?? null;
        }
        return null;
    }

    public function fetchRow(string $query, array $params = []): ?array
    {
        return null;
    }
}

// Inject Mock Database into Singleton
$mockDb = new MockM4Database();
$mockDb->setCompany(101, 'all-in-one', ['website' => true, 'booking' => true, 'catalog_listing' => true]);
$mockDb->setCompany(102, 'booking-only', ['website' => false, 'booking' => true, 'catalog_listing' => true]);
$mockDb->setCompany(103, 'catalog-only', ['website' => false, 'booking' => false, 'catalog_listing' => true]);

$refDb = new ReflectionClass(\App\Core\Classes\Database::class);
$propInstances = $refDb->getProperty('instances');
$propInstances->setAccessible(true);
$defaultDbKey = md5(DB_SERVER . ':' . DB_PORT . ':' . DB_NAME . ':' . DB_USERNAME);
$propInstances->setValue(null, [$defaultDbKey => $mockDb]);

$companyModel = new \App\Models\Company($mockDb);

// A: All products active (Website enabled) => https://all-in-one.lavdin.sk
$linkWebsite = $companyModel->getPreviewLink(101);
assertCondition(
    $linkWebsite === 'https://all-in-one.lavdin.sk',
    "Company with website enabled routes to https://{subdomain}.lavdin.sk (got: $linkWebsite)"
);

// B: Website disabled, Booking active => https://lavdin.sk/book/booking-only
$linkBooking = $companyModel->getPreviewLink(102);
assertCondition(
    $linkBooking === 'https://lavdin.sk/book/booking-only',
    "Company with website disabled but booking active routes to https://lavdin.sk/book/{subdomain} (got: $linkBooking)"
);

// C: Website disabled, Booking disabled, Catalog active => https://lavdin.sk/podnik/catalog-only
$linkCatalog = $companyModel->getPreviewLink(103);
assertCondition(
    $linkCatalog === 'https://lavdin.sk/podnik/catalog-only',
    "Company with catalog-only active routes to https://lavdin.sk/podnik/{subdomain} (got: $linkCatalog)"
);

// D: Null company and subdomain => '/'
$linkEmpty = $companyModel->getPreviewLink(null, null);
assertCondition($linkEmpty === '/', "Company with null parameters returns '/' fallback");

// ----------------------------------------------------------------------
// 7. Empirical Isolated View Rendering Tests
// ----------------------------------------------------------------------
echo "\n7. Testing Empirical Isolated View Output Rendering...\n";

// Register mock in $GLOBALS['app'] if container exists or mock it
class MockM4Container
{
    public function __construct(private \App\Models\Company $company)
    {
    }
    public function get(string $class): mixed
    {
        return $this->company;
    }
}
$GLOBALS['app'] = new MockM4Container($companyModel);

// A: Render hero.php with $has_booking = true
ob_start();
$has_booking = true;
$has_website = true;
$stats = ['today_reservations' => 3];
$onboarding = ['total_steps' => 5, 'completed_steps' => 2];
$user = ['firstname' => 'Mária'];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php';
$heroBookingHtml = ob_get_clean();

assertCondition(
    str_contains($heroBookingHtml, 'Dnešné') && str_contains($heroBookingHtml, 'Moje rezervácie'),
    "hero.php renders today reservations and reservation buttons when has_booking is true"
);
assertCondition(
    !str_contains($heroBookingHtml, 'Katalógový Profil') && !str_contains($heroBookingHtml, 'Profil Podniku'),
    "hero.php does NOT render catalog/business profile KPI card when has_booking is true"
);

// B: Render hero.php with $has_booking = false, $has_website = false (catalog only)
ob_start();
$has_booking = false;
$has_website = false;
$stats = ['today_reservations' => 0];
$onboarding = ['total_steps' => 3, 'completed_steps' => 3];
$user = ['firstname' => 'Peter'];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php';
$heroCatalogHtml = ob_get_clean();

assertCondition(
    str_contains($heroCatalogHtml, 'Katalógový Profil') && str_contains($heroCatalogHtml, 'Aktívny'),
    "hero.php renders 'Katalógový Profil' and 'Aktívny' when booking is false and website is false"
);
assertCondition(
    !str_contains($heroCatalogHtml, 'Dnešné') && !str_contains($heroCatalogHtml, 'Moje rezervácie'),
    "hero.php does NOT render 'Dnešné rezervácie' or reservation buttons when booking is false"
);
assertCondition(
    str_contains($heroCatalogHtml, 'Moje služby'),
    "hero.php renders 'Moje služby' action button when booking is false"
);

// C: Render hero.php with $has_booking = false, $has_website = true (website only)
ob_start();
$has_booking = false;
$has_website = true;
$stats = ['today_reservations' => 0];
$onboarding = ['total_steps' => 4, 'completed_steps' => 4];
$user = ['firstname' => 'Peter'];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php';
$heroWebHtml = ob_get_clean();

assertCondition(
    str_contains($heroWebHtml, 'Profil Podniku') && str_contains($heroWebHtml, 'Spravovať web'),
    "hero.php renders 'Profil Podniku' and 'Spravovať web' when booking is false and website is true"
);

// D: Render stats_basic.php with $has_booking = true
ob_start();
$has_booking = true;
$range_label = 'Dnes';
$range = 'today';
$stats = ['total_orders' => 12, 'pending_orders' => 2];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php';
$statsBasicBookingHtml = ob_get_clean();

assertCondition(
    str_contains($statsBasicBookingHtml, 'Objednávky') && str_contains($statsBasicBookingHtml, 'Čakajúce položky'),
    "stats_basic.php renders 'Objednávky' and 'Čakajúce položky' when has_booking is true"
);
assertCondition(
    !str_contains($statsBasicBookingHtml, 'Služby v ponuke') && !str_contains($statsBasicBookingHtml, 'Verejná prezentácia'),
    "stats_basic.php does NOT render catalog cards when has_booking is true"
);

// E: Render stats_basic.php with $has_booking = false
ob_start();
$has_booking = false;
$range_label = 'Dnes';
$range = 'today';
$services_count = 7;
$company_id = 103;
include dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php';
$statsBasicCatalogHtml = ob_get_clean();

assertCondition(
    str_contains($statsBasicCatalogHtml, 'Služby v ponuke') && str_contains($statsBasicCatalogHtml, 'Verejná prezentácia'),
    "stats_basic.php renders 'Služby v ponuke' and 'Verejná prezentácia' when has_booking is false"
);
assertCondition(
    str_contains($statsBasicCatalogHtml, '7') && str_contains($statsBasicCatalogHtml, 'Aktívny'),
    "stats_basic.php displays active service count (7) and 'Aktívny' status"
);
assertCondition(
    !str_contains($statsBasicCatalogHtml, 'Objednávky') && !str_contains($statsBasicCatalogHtml, 'Čakajúce položky'),
    "stats_basic.php does NOT render reservation cards when has_booking is false"
);

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
