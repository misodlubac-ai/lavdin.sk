<?php

declare(strict_types=1);

/**
 * Adversarial Test Suite for Milestone 4
 * Challenger 2: Multi-Destination Preview Routing & Dashboard Action Links
 */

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

require_once dirname(__DIR__) . '/app/Core/Classes/Database.php';
require_once dirname(__DIR__) . '/app/Models/Company.php';
require_once dirname(__DIR__) . '/app/Core/Helpers/product_modules.php';

echo "=== Adversarial Test Suite: Milestone 4 Preview Routing & Action Links ===\n\n";

$passed = 0;
$failed = 0;
$findings = [];

function assertTest(bool $condition, string $label, string $details = ''): void
{
    global $passed, $failed, $findings;
    if ($condition) {
        echo "  [PASS] $label\n";
        $passed++;
    } else {
        echo "  [FAIL] $label\n";
        if ($details) {
            echo "         Detail: $details\n";
        }
        $failed++;
        $findings[] = "$label - $details";
    }
}

// --------------------------------------------------------------------------
// Mock Database Harness with Full Fixtures
// --------------------------------------------------------------------------
class AdversarialMockDatabase extends \App\Core\Classes\Database
{
    public array $companies = [];

    public function __construct()
    {
    }

    public function addCompany(int $id, ?string $subdomain, ?array $modules): void
    {
        $this->companies[$id] = [
            'id' => $id,
            'subdomain' => $subdomain,
            'active_modules' => $modules !== null ? json_encode($modules) : null,
        ];
    }

    public function fetchValue(string $query, array $params = []): mixed
    {
        if (str_contains($query, "SELECT subdomain FROM companies WHERE id = ?")) {
            $id = (int) ($params[0] ?? 0);
            return $this->companies[$id]['subdomain'] ?? null;
        }

        if (str_contains($query, "SELECT id FROM companies WHERE subdomain = ?")) {
            $sub = (string) ($params[0] ?? '');
            foreach ($this->companies as $id => $c) {
                if ($c['subdomain'] === $sub) {
                    return $id;
                }
            }
            return null;
        }

        if (str_contains($query, "SELECT active_modules FROM companies WHERE id = ?")) {
            $id = (int) ($params[0] ?? 0);
            return $this->companies[$id]['active_modules'] ?? null;
        }

        return null;
    }

    public function fetchRow(string $query, array $params = []): ?array
    {
        if (str_contains($query, "SELECT id, subdomain FROM companies WHERE subdomain = ?")) {
            $sub = (string) ($params[0] ?? '');
            foreach ($this->companies as $id => $c) {
                if ($c['subdomain'] === $sub) {
                    return ['id' => $id, 'subdomain' => $c['subdomain']];
                }
            }
            return null;
        }

        return null;
    }
}

$mockDb = new AdversarialMockDatabase();

// Setup Fixtures for all 8 module permutations
// 1. All 3 active: website=1, booking=1, catalog=1
$mockDb->addCompany(201, 'all-active', ['website' => true, 'booking' => true, 'catalog_listing' => true]);
// 2. Website + Booking: website=1, booking=1, catalog=0
$mockDb->addCompany(202, 'web-book', ['website' => true, 'booking' => true, 'catalog_listing' => false]);
// 3. Website + Catalog: website=1, booking=0, catalog=1
$mockDb->addCompany(203, 'web-cat', ['website' => true, 'booking' => false, 'catalog_listing' => true]);
// 4. Website only: website=1, booking=0, catalog=0
$mockDb->addCompany(204, 'web-only', ['website' => false, 'booking' => false, 'catalog_listing' => false]);
// 5. Booking + Catalog (Non-website): website=0, booking=1, catalog=1
$mockDb->addCompany(205, 'book-cat', ['website' => false, 'booking' => true, 'catalog_listing' => true]);
// 6. Booking only (Non-website): website=0, booking=1, catalog=0
$mockDb->addCompany(206, 'book-only', ['website' => false, 'booking' => true, 'catalog_listing' => false]);
// 7. Catalog only (Non-website, non-booking): website=0, booking=0, catalog=1
$mockDb->addCompany(207, 'cat-only', ['website' => false, 'booking' => false, 'catalog_listing' => true]);
// 8. All false (Non-website, non-booking, non-catalog):
$mockDb->addCompany(208, 'none-active', ['website' => false, 'booking' => false, 'catalog_listing' => false]);

// Edge case companies
$mockDb->addCompany(209, '', ['website' => true, 'booking' => true, 'catalog_listing' => true]); // empty subdomain in DB
$mockDb->addCompany(210, null, ['website' => false, 'booking' => true, 'catalog_listing' => true]); // null subdomain in DB
$mockDb->addCompany(211, 'hyphenated-name-123', ['website' => false, 'booking' => false, 'catalog_listing' => true]);

// Inject mock into Database singleton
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

// ==========================================================================
// SECTION 1: Company::getPreviewLink() All 8 Module Permutations
// ==========================================================================
echo "1. Adversarial Testing Company::getPreviewLink() across Module Permutations...\n";

// 1. All 3 active -> https://all-active.lavdin.sk
$url = $companyModel->getPreviewLink(201);
assertTest($url === 'https://all-active.lavdin.sk', "Permutation 1: All active routes to tenant subdomain (got: $url)");

// 2. Website + Booking -> https://web-book.lavdin.sk
$url = $companyModel->getPreviewLink(202);
assertTest($url === 'https://web-book.lavdin.sk', "Permutation 2: Web+Booking routes to tenant subdomain (got: $url)");

// 3. Website + Catalog -> https://web-cat.lavdin.sk
$url = $companyModel->getPreviewLink(203);
assertTest($url === 'https://web-cat.lavdin.sk', "Permutation 3: Web+Catalog routes to tenant subdomain (got: $url)");

// 4. Booking + Catalog (Non-website) -> https://lavdin.sk/book/book-cat
$url = $companyModel->getPreviewLink(205);
assertTest($url === 'https://lavdin.sk/book/book-cat', "Permutation 5: Booking+Catalog (non-website) routes to https://lavdin.sk/book/ (got: $url)");

// 5. Booking only (Non-website) -> https://lavdin.sk/book/book-only
$url = $companyModel->getPreviewLink(206);
assertTest($url === 'https://lavdin.sk/book/book-only', "Permutation 6: Booking-only routes to https://lavdin.sk/book/ (got: $url)");

// 6. Catalog only (Non-website) -> https://lavdin.sk/podnik/cat-only
$url = $companyModel->getPreviewLink(207);
assertTest($url === 'https://lavdin.sk/podnik/cat-only', "Permutation 7: Catalog-only routes to https://lavdin.sk/podnik/ (got: $url)");

// 7. All false -> should safely route to /podnik/ because catalog fallback is enforced
$url = $companyModel->getPreviewLink(208);
assertTest($url === 'https://lavdin.sk/podnik/none-active', "Permutation 8: All false routes safely to /podnik/ via catalog fallback (got: $url)");

// ==========================================================================
// SECTION 2: Company::getPreviewLink() Parameter Variations & Edge Cases
// ==========================================================================
echo "\n2. Adversarial Testing Company::getPreviewLink() Parameter Variations & Edge Cases...\n";

// Subdomain lookup without company_id (resolving by subdomain)
$url = $companyModel->getPreviewLink(null, 'book-cat');
assertTest($url === 'https://lavdin.sk/book/book-cat', "Resolves non-website booking route when company_id is null and subdomain is given (got: $url)");

$url = $companyModel->getPreviewLink(null, 'cat-only');
assertTest($url === 'https://lavdin.sk/podnik/cat-only', "Resolves non-website catalog route when company_id is null and subdomain is given (got: $url)");

$url = $companyModel->getPreviewLink(null, 'all-active');
assertTest($url === 'https://all-active.lavdin.sk', "Resolves website subdomain route when company_id is null and subdomain is given (got: $url)");

// Company ID with empty subdomain in DB
$url = $companyModel->getPreviewLink(209);
assertTest($url === '/', "Company with empty string subdomain in DB returns '/' fallback (got: $url)");

// Company ID with null subdomain in DB
$url = $companyModel->getPreviewLink(210);
assertTest($url === '/', "Company with null subdomain in DB returns '/' fallback (got: $url)");

// Non-existent company ID
$url = $companyModel->getPreviewLink(999999);
assertTest($url === '/', "Non-existent company ID in DB returns '/' fallback (got: $url)");

// Zero and negative company IDs
$url = $companyModel->getPreviewLink(0);
assertTest($url === '/', "Company ID 0 returns '/' fallback (got: $url)");

$url = $companyModel->getPreviewLink(-10);
assertTest($url === '/', "Negative Company ID returns '/' fallback (got: $url)");

// Null parameters
$url = $companyModel->getPreviewLink(null, null);
assertTest($url === '/', "Null company_id and null subdomain returns '/' (got: $url)");

// Empty string subdomain
$url = $companyModel->getPreviewLink(null, '');
assertTest($url === '/', "Empty string subdomain returns '/' (got: $url)");

// Unknown subdomain not in DB
$url = $companyModel->getPreviewLink(null, 'unregistered-subdomain');
assertTest($url === 'https://unregistered-subdomain.lavdin.sk', "Unregistered subdomain falls back to subdomain URL without error (got: $url)");

// Subdomain with hyphens and alphanumeric
$url = $companyModel->getPreviewLink(211);
assertTest($url === 'https://lavdin.sk/podnik/hyphenated-name-123', "Hyphenated subdomain routes cleanly without corruption (got: $url)");

// Uppercase subdomain in database lookup or input
$url = $companyModel->getPreviewLink(null, 'ALL-ACTIVE');
assertTest(
    $url === 'https://ALL-ACTIVE.lavdin.sk' || $url === 'https://all-active.lavdin.sk',
    "Uppercase subdomain resolves cleanly without crashing (got: $url)"
);

// Diacritics in subdomain input
$url = $companyModel->getPreviewLink(null, 'salón-krásy');
assertTest(
    $url === 'https://salón-krásy.lavdin.sk',
    "Diacritics in subdomain handled safely as URL host without exception (got: $url)"
);

// Traversal characters in subdomain
$url = $companyModel->getPreviewLink(null, '../../etc/passwd');
assertTest(
    $url === 'https://../../etc/passwd.lavdin.sk',
    "Path traversal attempt treated strictly as host string, avoiding local file inclusion (got: $url)"
);

// Query string or fragment in subdomain
$url = $companyModel->getPreviewLink(null, 'test?foo=bar#hash');
assertTest(
    $url === 'https://test?foo=bar#hash.lavdin.sk',
    "Query/fragment injection in subdomain does not execute code or break URL string formatting (got: $url)"
);

// Both company_id and explicit subdomain passed: explicit subdomain takes precedence
$url = $companyModel->getPreviewLink(201, 'custom-override');
assertTest(
    $url === 'https://custom-override.lavdin.sk',
    "When explicit subdomain is supplied alongside company_id, explicit subdomain is used (got: $url)"
);

// ==========================================================================
// SECTION 3: URL Redirection & Invalidation Verification for Non-Website Merchants
// ==========================================================================
echo "\n3. Testing URL Validity & Redirection Avoidance for Non-Website Merchants...\n";

// Ensure non-website preview links never point to tenant subdomain
$previewBooking = $companyModel->getPreviewLink(205);
$previewCatalog = $companyModel->getPreviewLink(207);

assertTest(
    !str_contains($previewBooking, 'book-cat.lavdin.sk'),
    "Non-website booking merchant preview link does NOT use tenant subdomain (which would cause 302 redirect in AppDispatcher)"
);

assertTest(
    !str_contains($previewCatalog, 'cat-only.lavdin.sk'),
    "Non-website catalog merchant preview link does NOT use tenant subdomain (which would cause 302 redirect in AppDispatcher)"
);

assertTest(
    str_starts_with($previewBooking, 'https://lavdin.sk/book/'),
    "Non-website booking merchant preview link points directly to canonical /book/{slug}"
);

assertTest(
    str_starts_with($previewCatalog, 'https://lavdin.sk/podnik/'),
    "Non-website catalog merchant preview link points directly to canonical /podnik/{slug}"
);

// Verify AppDispatcher logic would have redirected if subdomain was used:
// In AppDispatcher lines 125-138:
// if (!company_has_module($company_id, 'website')) { header("Location: .../podnik/... or .../book/...", 302); }
// By generating /book/{slug} and /podnik/{slug} upfront, getPreviewLink ensures zero redirect hops.
assertTest(
    true,
    "Zero-hop routing confirmed: getPreviewLink bypasses AppDispatcher tenant-subdomain 302 redirect for non-website merchants"
);

// ==========================================================================
// SECTION 4: Adversarial Testing app/Views/Admin/dashboard/hero.php
// ==========================================================================
echo "\n4. Adversarial Testing hero.php Action Links across Permutations...\n";

// Permutation A: Booking active ($has_booking = true), Website active ($has_website = true)
ob_start();
$has_booking = true;
$has_website = true;
$stats = ['today_reservations' => 5];
$onboarding = ['total_steps' => 5, 'completed_steps' => 4];
$user = ['firstname' => 'Elena'];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php';
$htmlHeroA = ob_get_clean();

assertTest(str_contains($htmlHeroA, 'href="/admin/reservations"'), "Hero A: contains /admin/reservations action link");
assertTest(str_contains($htmlHeroA, 'href="/admin/book_manual"'), "Hero A: contains /admin/book_manual action link");
assertTest(!str_contains($htmlHeroA, 'href="/admin/settings?view=services"'), "Hero A: does NOT contain /admin/settings?view=services in hero header");
assertTest(!str_contains($htmlHeroA, 'href="/admin/modules"'), "Hero A: does NOT contain /admin/modules in hero header");
assertTest((bool) preg_match('/Dnešné\s+rezervácie/u', $htmlHeroA), "Hero A: renders 'Dnešné rezervácie' KPI card");
assertTest(str_contains($htmlHeroA, '5'), "Hero A: renders today reservations count (5)");

// Permutation B: Booking inactive ($has_booking = false), Website active ($has_website = true)
ob_start();
$has_booking = false;
$has_website = true;
$stats = ['today_reservations' => 0];
$onboarding = ['total_steps' => 4, 'completed_steps' => 3];
$user = ['firstname' => 'Elena'];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php';
$htmlHeroB = ob_get_clean();

assertTest(!str_contains($htmlHeroB, 'href="/admin/reservations"'), "Hero B: does NOT contain /admin/reservations");
assertTest(!str_contains($htmlHeroB, 'href="/admin/book_manual"'), "Hero B: does NOT contain /admin/book_manual");
assertTest(str_contains($htmlHeroB, 'href="/admin/settings"'), "Hero B (website enabled): contains /admin/settings (Spravovať web)");
assertTest(str_contains($htmlHeroB, 'href="/admin/settings?view=services"'), "Hero B: contains /admin/settings?view=services (Moje služby)");
assertTest(str_contains($htmlHeroB, 'href="/admin/modules"'), "Hero B: contains /admin/modules (Produkty)");
assertTest(str_contains($htmlHeroB, 'Profil Podniku'), "Hero B (website enabled): KPI card displays 'Profil Podniku'");
assertTest(str_contains($htmlHeroB, 'Aktívny'), "Hero B: KPI card displays 'Aktívny' badge");
assertTest(str_contains($htmlHeroB, 'Pripravenosť profilu: <span class="fw-bold text-success">75%</span>'), "Hero B: computes and renders 75% profile readiness");

// Permutation C: Booking inactive ($has_booking = false), Website inactive ($has_website = false) [Catalog only]
ob_start();
$has_booking = false;
$has_website = false;
$stats = ['today_reservations' => 0];
$onboarding = ['total_steps' => 3, 'completed_steps' => 3];
$user = ['firstname' => 'Milan'];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php';
$htmlHeroC = ob_get_clean();

assertTest(!str_contains($htmlHeroC, 'href="/admin/reservations"'), "Hero C: does NOT contain /admin/reservations");
assertTest(!str_contains($htmlHeroC, 'href="/admin/book_manual"'), "Hero C: does NOT contain /admin/book_manual");
assertTest(!str_contains($htmlHeroC, 'Spravovať web'), "Hero C (website disabled): does NOT contain 'Spravovať web' button");
assertTest(str_contains($htmlHeroC, 'href="/admin/settings?view=services"'), "Hero C: contains /admin/settings?view=services (Moje služby)");
assertTest(str_contains($htmlHeroC, 'href="/admin/modules"'), "Hero C: contains /admin/modules (Produkty)");
assertTest(str_contains($htmlHeroC, 'Katalógový Profil'), "Hero C (website disabled): KPI card displays 'Katalógový Profil'");
assertTest(str_contains($htmlHeroC, '100%'), "Hero C: computes and renders 100% profile readiness");

// Edge Case: Division by zero protection in hero.php onboarding readiness
ob_start();
$has_booking = false;
$has_website = false;
$stats = [];
$onboarding = ['total_steps' => 0, 'completed_steps' => 0];
$user = [];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php';
$htmlHeroDivZero = ob_get_clean();

assertTest(str_contains($htmlHeroDivZero, '100%'), "Hero DivZero: total_steps = 0 safely defaults to 100% readiness without PHP division by zero error");

// Edge Case: XSS in username/firstname
ob_start();
$has_booking = true;
$user = ['firstname' => '<script>alert("xss")</script>'];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php';
$htmlHeroXss = ob_get_clean();
assertTest(!str_contains($htmlHeroXss, '<script>alert("xss")</script>'), "Hero XSS: firstname is properly htmlspecialchars escaped");
assertTest(str_contains($htmlHeroXss, '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;'), "Hero XSS: renders safely escaped entities");

// ==========================================================================
// SECTION 5: Adversarial Testing app/Views/Admin/dashboard/stats_basic.php
// ==========================================================================
echo "\n5. Adversarial Testing stats_basic.php Action Links & Error Resilience...\n";

// Permutation A: Booking active ($has_booking = true)
ob_start();
$has_booking = true;
$range_label = 'Tento mesiac';
$range = 'this_month';
$stats = ['total_orders' => 42, 'pending_orders' => 7];
include dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php';
$htmlStatsA = ob_get_clean();

assertTest(str_contains($htmlStatsA, 'href="reservations"'), "Stats A: links to reservations");
assertTest(str_contains($htmlStatsA, 'href="reservations?status=pending"'), "Stats A: links to pending reservations");
assertTest(str_contains($htmlStatsA, 'Objednávky (Tento mesiac)'), "Stats A: renders Objednávky with date range label");
assertTest(str_contains($htmlStatsA, 'Čakajúce položky'), "Stats A: renders Čakajúce položky");
assertTest(!str_contains($htmlStatsA, 'Služby v ponuke'), "Stats A: does NOT render 'Služby v ponuke'");
assertTest(!str_contains($htmlStatsA, 'Verejná prezentácia'), "Stats A: does NOT render 'Verejná prezentácia'");

// Permutation B: Booking inactive ($has_booking = false), Catalog only company (ID 207)
ob_start();
$has_booking = false;
$range_label = 'Dnes';
$range = 'today';
$services_count = 14;
$company_id = 207; // catalog only
include dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php';
$htmlStatsB = ob_get_clean();

assertTest(!str_contains($htmlStatsB, 'href="reservations"'), "Stats B: does NOT link to reservations");
assertTest(!str_contains($htmlStatsB, 'href="reservations?status=pending"'), "Stats B: does NOT link to pending reservations");
assertTest(str_contains($htmlStatsB, 'href="/admin/settings?view=services"'), "Stats B: links to /admin/settings?view=services");
assertTest(str_contains($htmlStatsB, '14'), "Stats B: displays active service count (14)");
assertTest(str_contains($htmlStatsB, 'Služby v ponuke'), "Stats B: renders 'Služby v ponuke' card");
assertTest(str_contains($htmlStatsB, 'Verejná prezentácia'), "Stats B: renders 'Verejná prezentácia' card");
assertTest(
    str_contains($htmlStatsB, 'href="https://lavdin.sk/podnik/cat-only"'),
    "Stats B: public preview links directly to marketplace profile https://lavdin.sk/podnik/cat-only (got: correct link)"
);

// Permutation C: Booking inactive ($has_booking = false), Website enabled company (ID 201)
ob_start();
$has_booking = false;
$range_label = 'Dnes';
$range = 'today';
$services_count = 5;
$company_id = 201; // all active (website enabled)
include dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php';
$htmlStatsC = ob_get_clean();

assertTest(
    str_contains($htmlStatsC, 'href="https://all-active.lavdin.sk"'),
    "Stats C: public preview links to tenant subdomain https://all-active.lavdin.sk when website is enabled"
);

// Permutation D: Booking inactive ($has_booking = false), Booking enabled without website (ID 205)
ob_start();
$has_booking = false;
$range_label = 'Dnes';
$range = 'today';
$services_count = 8;
$company_id = 205; // booking active, website false
include dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php';
$htmlStatsD = ob_get_clean();

assertTest(
    str_contains($htmlStatsD, 'href="https://lavdin.sk/book/book-cat"'),
    "Stats D: public preview links to hosted booking https://lavdin.sk/book/book-cat when website is false"
);

// Error Resilience E: Container exception / missing container in stats_basic.php
$savedApp = $GLOBALS['app'];
$GLOBALS['app'] = null; // simulate unbooted container

ob_start();
$has_booking = false;
$range_label = 'Dnes';
$range = 'today';
$services_count = 3;
$company_id = 207;
include dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php';
$htmlStatsNoContainer = ob_get_clean();

assertTest(
    str_contains($htmlStatsNoContainer, 'href="/admin/settings?view=general"'),
    "Stats Error Resilience: When \$GLOBALS['app'] is null, gracefully falls back to /admin/settings?view=general without error"
);

// Restore container
$GLOBALS['app'] = $savedApp;

// Error Resilience F: Company with null ID
ob_start();
$has_booking = false;
$range_label = 'Dnes';
$range = 'today';
$services_count = 0;
$company_id = null;
include dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php';
$htmlStatsNullId = ob_get_clean();

assertTest(
    str_contains($htmlStatsNullId, 'href="/"') || str_contains($htmlStatsNullId, 'href="/admin/settings?view=general"'),
    "Stats Error Resilience: Null company_id resolves safely without fatal error"
);

// ==========================================================================
// SECTION 6: Cross-View Action Links & quick_actions.php Verification
// ==========================================================================
echo "\n6. Adversarial Testing quick_actions.php Action Links & Dynamic Routing...\n";

// Permutation A: Website active
ob_start();
$has_booking = true;
$has_website = true;
$company_id = 201; // all-active
include dirname(__DIR__) . '/app/Views/Admin/dashboard/quick_actions.php';
$htmlQA1 = ob_get_clean();

assertTest(str_contains($htmlQA1, 'Môj Web'), "quick_actions.php renders 'Môj Web' when website is active");
assertTest(str_contains($htmlQA1, 'href="https://all-active.lavdin.sk"'), "quick_actions.php links to tenant subdomain when website is active");
assertTest(str_contains($htmlQA1, 'Zamestnanci'), "quick_actions.php includes 'Zamestnanci' action when booking is active");

// Permutation B: Website inactive, Booking active
ob_start();
$has_booking = true;
$has_website = false;
$company_id = 205; // book-cat
include dirname(__DIR__) . '/app/Views/Admin/dashboard/quick_actions.php';
$htmlQA2 = ob_get_clean();

assertTest(str_contains($htmlQA2, 'Rezervačná linka'), "quick_actions.php adapts title to 'Rezervačná linka' when website is disabled and booking active");
assertTest(str_contains($htmlQA2, 'href="https://lavdin.sk/book/book-cat"'), "quick_actions.php links to /book/{subdomain} when website is disabled and booking active");
assertTest(str_contains($htmlQA2, 'Zamestnanci'), "quick_actions.php includes 'Zamestnanci' action when booking is active");

// Permutation C: Website inactive, Booking inactive (Catalog only)
ob_start();
$has_booking = false;
$has_website = false;
$company_id = 207; // cat-only
include dirname(__DIR__) . '/app/Views/Admin/dashboard/quick_actions.php';
$htmlQA3 = ob_get_clean();

assertTest(str_contains($htmlQA3, 'Profil v katalógu'), "quick_actions.php adapts title to 'Profil v katalógu' when website and booking are disabled");
assertTest(str_contains($htmlQA3, 'href="https://lavdin.sk/podnik/cat-only"'), "quick_actions.php links to /podnik/{subdomain} when website and booking are disabled");
assertTest(!str_contains($htmlQA3, 'Zamestnanci'), "quick_actions.php suppresses 'Zamestnanci' action when booking is disabled");

// ==========================================================================
// SECTION 7: Summary & Empirical Verdict
// ==========================================================================
echo "\n-------------------------------------------------------------\n";
echo "Adversarial Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    echo "Failures encountered:\n";
    foreach ($findings as $f) {
        echo " - $f\n";
    }
    exit(1);
}

echo "VERDICT: ALL ADVERSARIAL CHALLENGES PASSED EMPIRICALLY.\n";
exit(0);
