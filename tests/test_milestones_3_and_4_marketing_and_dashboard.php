<?php

declare(strict_types=1);

namespace {
    if (!defined('IN_LAVDIN')) {
        define('IN_LAVDIN', true);
    }
    if (!defined('APP_DOMAIN')) {
        define('APP_DOMAIN', 'lavdin.sk');
    }

    require_once __DIR__ . '/../app/Core/Helpers/escape.php';
    require_once __DIR__ . '/../app/Core/Helpers/product_modules.php';
    require_once __DIR__ . '/../app/Services/MarketingService.php';
}

namespace App\Core\Classes {
    class Database
    {
        private static ?Database $instance = null;
        public array $queryLog = [];
        public array $mockData = [];

        public static function getInstance(): Database
        {
            if (self::$instance === null) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        public function fetchValue(string $sql, array $params = []): mixed
        {
            $this->queryLog[] = ['sql' => $sql, 'params' => $params];
            if (str_contains($sql, 'SELECT id FROM companies WHERE subdomain = ?')) {
                return $this->mockData['company_id_by_subdomain'][$params[0]] ?? null;
            }
            if (str_contains($sql, 'SELECT subdomain FROM companies WHERE id = ?')) {
                return $this->mockData['subdomain_by_id'][$params[0]] ?? 'test-firma';
            }
            if (str_contains($sql, 'active_modules')) {
                return $this->mockData['active_modules'][$params[0]] ?? null;
            }
            return null;
        }

        public function fetchRow(string $sql, array $params = []): ?array
        {
            $this->queryLog[] = ['sql' => $sql, 'params' => $params];
            return $this->mockData['row'] ?? null;
        }

        public function fetchAll(string $sql, array $params = []): array
        {
            $this->queryLog[] = ['sql' => $sql, 'params' => $params];
            return $this->mockData['all'] ?? [];
        }

        public function execute(string $sql, array $params = []): bool
        {
            $this->queryLog[] = ['sql' => $sql, 'params' => $params];
            return true;
        }
    }
}

namespace {
    use App\Services\MarketingService;
    use App\Models\Company;
    use App\Core\Classes\Database;

    require_once __DIR__ . '/../app/Models/Company.php';

    $passed = 0;
    $failed = 0;

    function assertTest(bool $condition, string $message): void
    {
        global $passed, $failed;
        if ($condition) {
            echo "  [PASS] $message\n";
            $passed++;
        } else {
            echo "  [FAIL] $message\n";
            $failed++;
        }
    }

    echo "=== Test Suite: Milestone 3 & 4 (Marketing & Admin Dashboard Decoupling) ===\n\n";

    // ── 1. MarketingService::getDecoupledProducts ─────────────────────────────
    echo "1. Testing MarketingService::getDecoupledProducts()...\n";
    $products = MarketingService::getDecoupledProducts();
    assertTest(count($products) === 3, "MarketingService returns exactly 3 decoupled products");

    $productIds = array_column($products, 'id');
    assertTest(in_array('catalog_listing', $productIds, true), "Includes 'catalog_listing' product");
    assertTest(in_array('booking', $productIds, true), "Includes 'booking' product");
    assertTest(in_array('website', $productIds, true), "Includes 'website' product");

    $prodMap = [];
    foreach ($products as $p) {
        $prodMap[$p['id']] = $p;
    }

    assertTest(str_contains($prodMap['catalog_listing']['url_pattern'], 'podnik'), "Catalog product has /podnik/{slug} URL pattern");
    assertTest(str_contains($prodMap['booking']['url_pattern'], 'book'), "Booking product has /book/{slug} URL pattern");
    assertTest(str_contains($prodMap['website']['url_pattern'], '{subdomain}'), "Website product has {subdomain} URL pattern");
    assertTest(!empty($prodMap['catalog_listing']['features']), "Catalog product defines feature bullets");
    assertTest(!empty($prodMap['booking']['features']), "Booking product defines feature bullets");
    assertTest(!empty($prodMap['website']['features']), "Website product defines feature bullets");
    assertTest(str_contains($prodMap['catalog_listing']['cta_url'], '/register'), "Catalog CTA links to registration");
    assertTest(str_contains($prodMap['booking']['cta_url'], '/register'), "Booking CTA links to registration");
    assertTest(str_contains($prodMap['website']['cta_url'], '/register'), "Website CTA links to registration");

    // ── 2. B2B Landing View & Homepage View Markup ───────────────────────────
    echo "\n2. Testing B2B Marketing and Homepage Views Markup...\n";
    $b2bContent = file_get_contents(__DIR__ . '/../app/Views/Public/Marketing/b2b_landing.php');
    assertTest(str_contains($b2bContent, 'id="produkty"'), "b2b_landing.php contains dedicated #produkty section");
    assertTest(str_contains($b2bContent, 'getDecoupledProducts'), "b2b_landing.php references MarketingService::getDecoupledProducts");
    assertTest(str_contains($b2bContent, 'Nezávislé produkty') || str_contains($b2bContent, 'Modulárny'), "b2b_landing.php highlights modular independent products");
    assertTest(str_contains($b2bContent, 'href="#produkty"'), "b2b_landing.php hero has button linking to #produkty");
    assertTest(str_contains($b2bContent, 'PANEL_URL ?>/register?type=company'), "b2b_landing.php hero has company registration link");

    $landingContent = file_get_contents(__DIR__ . '/../app/Views/Public/Marketing/landing.php');
    assertTest(str_contains($landingContent, 'Profil v katalógu'), "landing.php CTA highlights Profil v katalógu");
    assertTest(str_contains($landingContent, 'Online rezervácie'), "landing.php CTA highlights Online rezervácie");
    assertTest(str_contains($landingContent, 'Web na subdoméne'), "landing.php CTA highlights Web na subdoméne");
    assertTest(str_contains($landingContent, '/pre-firmy#produkty'), "landing.php CTA links to /pre-firmy#produkty");

    // ── 3. PublicMarketingController Data Passing ────────────────────────────
    echo "\n3. Testing PublicMarketingController Decoupled Products...\n";
    $controllerContent = file_get_contents(__DIR__ . '/../app/Controllers/Public/PublicMarketingController.php');
    assertTest(str_contains($controllerContent, "'products' => MarketingService::getDecoupledProducts()"), "PublicMarketingController passes products to views");

    // ── 4. Admin Dashboard Controller Invariants ─────────────────────────────
    echo "\n4. Testing AdminIndexController Logic...\n";
    $adminControllerContent = file_get_contents(__DIR__ . '/../app/Controllers/Admin/AdminIndexController.php');
    assertTest(str_contains($adminControllerContent, 'company_get_modules'), "AdminIndexController fetches active modules via company_get_modules");
    assertTest(str_contains($adminControllerContent, '$has_booking'), "AdminIndexController defines \$has_booking");
    assertTest(str_contains($adminControllerContent, '$has_website'), "AdminIndexController defines \$has_website");
    assertTest(str_contains($adminControllerContent, '$has_catalog'), "AdminIndexController defines \$has_catalog");
    assertTest(str_contains($adminControllerContent, "!\$has_booking") && str_contains($adminControllerContent, "\$onboarding['total_steps']--"), "AdminIndexController removes employees step from onboarding when booking disabled");
    assertTest(str_contains($adminControllerContent, "\$has_website && empty(\$profile_data['banner_image'])"), "AdminIndexController gates banner optimization tip on \$has_website");

    // ── 5. Admin Dashboard Views Invariants ──────────────────────────────────
    echo "\n5. Testing Admin Dashboard Widget Views Markup...\n";
    $alertsContent = file_get_contents(__DIR__ . '/../app/Views/Admin/dashboard/alerts.php');
    assertTest(str_contains($alertsContent, "(\$has_booking ?? true) && isset(\$onboarding['employees'])"), "alerts.php gates employee missing warning behind \$has_booking");

    $onboardingContent = file_get_contents(__DIR__ . '/../app/Views/Admin/dashboard/onboarding.php');
    assertTest(str_contains($onboardingContent, "<?php if (\$has_booking ?? true): ?>"), "onboarding.php gates employee checklist step behind \$has_booking");
    assertTest(str_contains($onboardingContent, "(\$has_booking ?? true) && !\$onboarding['employees']"), "onboarding.php gates employee next_link behind \$has_booking");

    $quickActionsContent = file_get_contents(__DIR__ . '/../app/Views/Admin/dashboard/quick_actions.php');
    assertTest(str_contains($quickActionsContent, "<?php if (\$has_booking ?? true): ?>"), "quick_actions.php gates employees button behind \$has_booking");
    assertTest(str_contains($quickActionsContent, "/admin/modules"), "quick_actions.php has direct link to /admin/modules");
    assertTest(str_contains($quickActionsContent, "Rezervačná linka") && str_contains($quickActionsContent, "Profil v katalógu"), "quick_actions.php adapts preview link title according to active products");

    $heroContent = file_get_contents(__DIR__ . '/../app/Views/Admin/dashboard/hero.php');
    assertTest(str_contains($heroContent, "if (\$has_booking ?? true)"), "hero.php gates appointment text and buttons on \$has_booking");
    assertTest(str_contains($heroContent, "/admin/modules"), "hero.php links to /admin/modules when booking is inactive");

    $upcomingContent = file_get_contents(__DIR__ . '/../app/Views/Admin/dashboard/upcoming.php');
    assertTest(str_contains($upcomingContent, "if (!(\$has_booking ?? true))"), "upcoming.php handles inactive booking module gracefully");
    assertTest(str_contains($upcomingContent, "Online rezervácie nie sú aktívne"), "upcoming.php displays informative notice when booking is disabled");

    // ── 6. Company::getPreviewLink Decoupled Routing ─────────────────────────
    echo "\n6. Testing Company::getPreviewLink Decoupled Routing...\n";
    $db = Database::getInstance();
    $companyModel = new Company($db);

    // Case A: Website active -> returns subdomain URL
    $db->mockData['active_modules'][101] = json_encode(['website' => true, 'booking' => true, 'catalog_listing' => true]);
    $linkA = $companyModel->getPreviewLink(101, 'salon-krasy');
    assertTest($linkA === 'https://salon-krasy.lavdin.sk', "Case A: Returns https://salon-krasy.lavdin.sk when website is active (got: $linkA)");

    // Case B: Website disabled, booking active -> returns /book/{slug}
    $db->mockData['active_modules'][102] = json_encode(['website' => false, 'booking' => true, 'catalog_listing' => true]);
    $linkB = $companyModel->getPreviewLink(102, 'masaze-eva');
    assertTest($linkB === 'https://lavdin.sk/book/masaze-eva', "Case B: Returns https://lavdin.sk/book/masaze-eva when website disabled and booking active (got: $linkB)");

    // Case C: Website disabled, booking disabled, catalog active -> returns /podnik/{slug}
    $db->mockData['active_modules'][103] = json_encode(['website' => false, 'booking' => false, 'catalog_listing' => true]);
    $linkC = $companyModel->getPreviewLink(103, 'autoservis-trnava');
    assertTest($linkC === 'https://lavdin.sk/podnik/autoservis-trnava', "Case C: Returns https://lavdin.sk/podnik/autoservis-trnava when website & booking disabled (got: $linkC)");

    // Case D: company_id is null, resolved by subdomain lookup
    $db->mockData['company_id_by_subdomain']['kadernictvo-lucia'] = 104;
    $db->mockData['active_modules'][104] = json_encode(['website' => false, 'booking' => true, 'catalog_listing' => true]);
    $linkD = $companyModel->getPreviewLink(null, 'kadernictvo-lucia');
    assertTest($linkD === 'https://lavdin.sk/book/kadernictvo-lucia', "Case D: Resolves company_id from subdomain and routes to booking URL (got: $linkD)");

    echo "\n-------------------------------------------------------------\n";
    echo "Results: $passed Passed, $failed Failed\n";
    echo "-------------------------------------------------------------\n";

    if ($failed > 0) {
        exit(1);
    }
}
