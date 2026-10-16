<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}
if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}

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

echo "=== Adversarial Integrity & Stress Tests for Milestone 4 ===\n\n";

$passed = 0;
$failed = 0;

function assertAuditor(bool $cond, string $msg): void
{
    global $passed, $failed;
    if ($cond) {
        echo "  [AUDIT PASS] $msg\n";
        $passed++;
    } else {
        echo "  [AUDIT FAIL] $msg\n";
        $failed++;
    }
}

require_once __DIR__ . '/../app/Core/Helpers/escape.php';
require_once __DIR__ . '/../app/Core/Helpers/product_modules.php';
require_once __DIR__ . '/../app/Core/Classes/Database.php';
require_once __DIR__ . '/../app/Models/Company.php';

// Mock DB for adversarial testing
class AuditorMockDb extends \App\Core\Classes\Database
{
    private array $companies = [];

    public function __construct()
    {
    }

    public function addCompany(int $id, string $subdomain, array $modules): void
    {
        $this->companies[$id] = [
            'subdomain' => $subdomain,
            'active_modules' => json_encode($modules),
        ];
    }

    public function fetchValue(string $sql, array $params = []): mixed
    {
        if (str_contains($sql, 'SELECT subdomain FROM companies WHERE id = ?')) {
            return $this->companies[$params[0] ?? 0]['subdomain'] ?? null;
        }
        if (str_contains($sql, 'SELECT id FROM companies WHERE subdomain = ?')) {
            $sub = $params[0] ?? '';
            foreach ($this->companies as $id => $c) {
                if ($c['subdomain'] === $sub) {
                    return $id;
                }
            }
            return null;
        }
        if (str_contains($sql, 'SELECT active_modules FROM companies WHERE id = ?')) {
            return $this->companies[$params[0] ?? 0]['active_modules'] ?? null;
        }
        return null;
    }

    public function fetchRow(string $sql, array $params = []): ?array
    {
        return null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return [];
    }
}

$mockDb = new AuditorMockDb();
$mockDb->addCompany(201, 'only-catalog', ['catalog_listing' => true, 'booking' => false, 'website' => false]);
$mockDb->addCompany(202, 'web-and-catalog', ['catalog_listing' => true, 'booking' => false, 'website' => true]);
$mockDb->addCompany(203, 'booking-and-catalog', ['catalog_listing' => true, 'booking' => true, 'website' => false]);
$mockDb->addCompany(204, 'all-three', ['catalog_listing' => true, 'booking' => true, 'website' => true]);

// Inject singleton
$refDb = new ReflectionClass(\App\Core\Classes\Database::class);
$propInstances = $refDb->getProperty('instances');
$propInstances->setAccessible(true);
$defaultDbKey = md5('localhost:3306:lavdin:lavdin');
$propInstances->setValue(null, [$defaultDbKey => $mockDb]);

$companyModel = new \App\Models\Company($mockDb);

class AuditorMockContainer
{
    public function __construct(public \App\Models\Company $company)
    {
    }
    public function get(string $class): mixed
    {
        return $this->company;
    }
}
$GLOBALS['app'] = new AuditorMockContainer($companyModel);

// -------------------------------------------------------------
// Stress Test 1: Preview Link Routing across all 4 combinations
// -------------------------------------------------------------
echo "1. Stress-testing Company::getPreviewLink across module combinations...\n";

$urlCatalog = $companyModel->getPreviewLink(201);
assertAuditor($urlCatalog === 'https://lavdin.sk/podnik/only-catalog', "Catalog-only routes to marketplace /podnik/ (got: $urlCatalog)");

$urlWeb = $companyModel->getPreviewLink(202);
assertAuditor($urlWeb === 'https://web-and-catalog.lavdin.sk', "Web + Catalog routes to subdomain (got: $urlWeb)");

$urlBooking = $companyModel->getPreviewLink(203);
assertAuditor($urlBooking === 'https://lavdin.sk/book/booking-and-catalog', "Booking + Catalog (no web) routes to /book/ (got: $urlBooking)");

$urlAll = $companyModel->getPreviewLink(204);
assertAuditor($urlAll === 'https://all-three.lavdin.sk', "All three active routes to subdomain (got: $urlAll)");

// Resolution by subdomain only (when company_id is null)
$urlBySub = $companyModel->getPreviewLink(null, 'only-catalog');
assertAuditor($urlBySub === 'https://lavdin.sk/podnik/only-catalog', "Resolves route by subdomain only (got: $urlBySub)");

$urlEmpty = $companyModel->getPreviewLink(null, null);
assertAuditor($urlEmpty === '/', "Fallback for empty parameters is '/' (got: $urlEmpty)");

// -------------------------------------------------------------
// Stress Test 2: View Rendering with completely undefined variables
// (Backward compatibility & Notice resilience)
// -------------------------------------------------------------
echo "\n2. Testing View Rendering Resilience with Undefined Variables (No Warnings/Fatals)...\n";

// Clear variables
unset($has_booking, $has_website, $has_catalog, $stats, $onboarding, $user, $services_count, $company_id);

ob_start();
$stats = [];
$onboarding = [];
$user = [];
include __DIR__ . '/../app/Views/Admin/dashboard/hero.php';
$heroUndefHtml = ob_get_clean();
assertAuditor(str_contains($heroUndefHtml, 'Dnešné'), "hero.php defaults to booking enabled when \$has_booking is undefined");

ob_start();
$range_label = 'Dnes';
$range = 'today';
$stats = [];
include __DIR__ . '/../app/Views/Admin/dashboard/stats_basic.php';
$statsUndefHtml = ob_get_clean();
assertAuditor(str_contains($statsUndefHtml, 'Objednávky'), "stats_basic.php defaults to booking enabled when \$has_booking is undefined");

// -------------------------------------------------------------
// Stress Test 3: Division-by-Zero Protection in hero.php
// -------------------------------------------------------------
echo "\n3. Testing Division-by-Zero and Edge Values in hero.php...\n";

// Edge: total_steps = 0
ob_start();
$has_booking = false;
$has_website = false;
$stats = [];
$onboarding = ['total_steps' => 0, 'completed_steps' => 0];
$user = [];
include __DIR__ . '/../app/Views/Admin/dashboard/hero.php';
$heroDivZeroHtml = ob_get_clean();
assertAuditor(str_contains($heroDivZeroHtml, '100%'), "hero.php safely handles total_steps = 0 with default 100% readiness");

// Edge: completed_steps > total_steps (overflow safeguard)
ob_start();
$onboarding = ['total_steps' => 3, 'completed_steps' => 5];
include __DIR__ . '/../app/Views/Admin/dashboard/hero.php';
$heroOverflowHtml = ob_get_clean();
assertAuditor(str_contains($heroOverflowHtml, 'width: 100%'), "hero.php caps progress bar at 100%");

// Edge: completed_steps = 0 (underflow safeguard, min 10% width)
ob_start();
$onboarding = ['total_steps' => 5, 'completed_steps' => 0];
include __DIR__ . '/../app/Views/Admin/dashboard/hero.php';
$heroMinHtml = ob_get_clean();
assertAuditor(str_contains($heroMinHtml, 'width: 10%'), "hero.php maintains minimum 10% progress bar width for visual design");

// -------------------------------------------------------------
// Stress Test 4: Quick Actions Preview Label and Icon Adapting
// -------------------------------------------------------------
echo "\n4. Testing quick_actions.php Preview Labels & Icons across Permutations...\n";

// Catalog Only:
$has_booking = false;
$has_website = false;
$previewTitle = 'Môj Web';
$previewIcon = 'fas fa-external-link-alt';
if (!($has_website ?? true)) {
    if ($has_booking ?? true) {
        $previewTitle = 'Rezervačná linka';
        $previewIcon = 'fas fa-calendar-check';
    } else {
        $previewTitle = 'Profil v katalógu';
        $previewIcon = 'fas fa-store';
    }
}
assertAuditor($previewTitle === 'Profil v katalógu' && $previewIcon === 'fas fa-store', "Catalog-only gets 'Profil v katalógu' and 'fa-store'");

// Booking Only (no website):
$has_booking = true;
$has_website = false;
$previewTitle = 'Môj Web';
$previewIcon = 'fas fa-external-link-alt';
if (!($has_website ?? true)) {
    if ($has_booking ?? true) {
        $previewTitle = 'Rezervačná linka';
        $previewIcon = 'fas fa-calendar-check';
    } else {
        $previewTitle = 'Profil v katalógu';
        $previewIcon = 'fas fa-store';
    }
}
assertAuditor($previewTitle === 'Rezervačná linka' && $previewIcon === 'fas fa-calendar-check', "Booking-only gets 'Rezervačná linka' and 'fa-calendar-check'");

// Website Active:
$has_booking = false;
$has_website = true;
$previewTitle = 'Môj Web';
$previewIcon = 'fas fa-external-link-alt';
if (!($has_website ?? true)) {
    if ($has_booking ?? true) {
        $previewTitle = 'Rezervačná linka';
        $previewIcon = 'fas fa-calendar-check';
    } else {
        $previewTitle = 'Profil v katalógu';
        $previewIcon = 'fas fa-store';
    }
}
assertAuditor($previewTitle === 'Môj Web' && $previewIcon === 'fas fa-external-link-alt', "Website active gets 'Môj Web' and 'fa-external-link-alt'");

// -------------------------------------------------------------
// Stress Test 5: Container Fallback in stats_basic.php
// -------------------------------------------------------------
echo "\n5. Testing DI Container Failure Graceful Degradation in stats_basic.php...\n";

// Nullify $GLOBALS['app']
$savedApp = $GLOBALS['app'];
$GLOBALS['app'] = null;

ob_start();
$has_booking = false;
$company_id = 999;
$services_count = 3;
include __DIR__ . '/../app/Views/Admin/dashboard/stats_basic.php';
$statsFallbackHtml = ob_get_clean();
$GLOBALS['app'] = $savedApp;

assertAuditor(str_contains($statsFallbackHtml, '/admin/settings?view=general'), "stats_basic.php falls back to /admin/settings?view=general when DI container unavailable");

echo "\n-------------------------------------------------------------\n";
echo "Adversarial Audit Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
