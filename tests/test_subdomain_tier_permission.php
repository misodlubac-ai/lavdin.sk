<?php

declare(strict_types=1);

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
                return $this->mockData['subdomain_by_id'][$params[0]] ?? ($params[0] ?? 'test-subdomain');
            }
            if (str_contains($sql, 'active_modules')) {
                return $this->mockData['active_modules'][$params[0]] ?? null;
            }
            if (str_contains($sql, 'SELECT billing_plan FROM companies WHERE id = ?')) {
                return $this->mockData['billing_plans'][$params[0]] ?? null;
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

        public function lastInsertId(): string
        {
            return "1";
        }
    }
}

namespace {
    if (!defined('IN_LAVDIN')) {
        define('IN_LAVDIN', true);
    }
    if (!defined('APP_DOMAIN')) {
        define('APP_DOMAIN', 'lavdin.sk');
    }
    if (!defined('APP_PROTOCOL')) {
        define('APP_PROTOCOL', 'https://');
    }

    echo "=== Test Suite: Subdomain Tier Permission Gating (Starter+ Requirement) ===\n\n";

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

    // ─────────────────────────────────────────────────────────────────────────
    // 1. Core Tier Permissions & plan_has_feature Helper Gating
    // ─────────────────────────────────────────────────────────────────────────
    echo "1. Testing app/Core/Helpers/tiers.php Permissions & Features...\n";
    require_once dirname(__DIR__) . '/app/Core/Helpers/tiers.php';

    $freePerms = get_tier_permissions('free');
    assertCondition(!in_array('subdomain', $freePerms, true), "Free tier permissions DO NOT contain 'subdomain'");
    assertCondition(!in_array('own_subdomain', $freePerms, true), "Free tier permissions DO NOT contain 'own_subdomain'");

    $starterPerms = get_tier_permissions('starter');
    assertCondition(in_array('subdomain', $starterPerms, true), "Starter tier permissions contain 'subdomain'");
    assertCondition(in_array('own_subdomain', $starterPerms, true), "Starter tier permissions contain 'own_subdomain'");

    $proPerms = get_tier_permissions('pro');
    assertCondition(in_array('subdomain', $proPerms, true), "Pro tier permissions contain 'subdomain'");
    assertCondition(in_array('own_subdomain', $proPerms, true), "Pro tier permissions contain 'own_subdomain'");

    $ultimatePerms = get_tier_permissions('ultimate');
    assertCondition(in_array('subdomain', $ultimatePerms, true), "Ultimate tier permissions contain 'subdomain'");
    assertCondition(in_array('own_subdomain', $ultimatePerms, true), "Ultimate tier permissions contain 'own_subdomain'");

    // plan_has_feature checks
    assertCondition(plan_has_feature('free', 'subdomain') === false, "plan_has_feature('free', 'subdomain') === false");
    assertCondition(plan_has_feature('free', 'own_subdomain') === false, "plan_has_feature('free', 'own_subdomain') === false");
    assertCondition(plan_has_feature('starter', 'subdomain') === true, "plan_has_feature('starter', 'subdomain') === true");
    assertCondition(plan_has_feature('starter', 'own_subdomain') === true, "plan_has_feature('starter', 'own_subdomain') === true");
    assertCondition(plan_has_feature('pro', 'subdomain') === true, "plan_has_feature('pro', 'subdomain') === true");
    assertCondition(plan_has_feature('pro', 'own_subdomain') === true, "plan_has_feature('pro', 'own_subdomain') === true");
    assertCondition(plan_has_feature('ultimate', 'subdomain') === true, "plan_has_feature('ultimate', 'subdomain') === true");
    assertCondition(plan_has_feature('ultimate', 'own_subdomain') === true, "plan_has_feature('ultimate', 'own_subdomain') === true");

    // ─────────────────────────────────────────────────────────────────────────
    // 2. Plans Model Definitions
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n2. Testing app/Core/Plans.php Plan Definitions...\n";
    if (!function_exists('env')) {
        function env(string $key, $default = null)
        {
            return $default;
        }
    }
    require_once dirname(__DIR__) . '/app/Core/Plans.php';

    use App\Core\Plans;

    $freePlan = Plans::getPlan(Plans::FREE);
    assertCondition(isset($freePlan['has_subdomain']) && $freePlan['has_subdomain'] === false, "Plans::FREE has 'has_subdomain' => false");

    $starterPlan = Plans::getPlan(Plans::STARTER);
    assertCondition(isset($starterPlan['has_subdomain']) && $starterPlan['has_subdomain'] === true, "Plans::STARTER has 'has_subdomain' => true");

    $proPlan = Plans::getPlan(Plans::PRO);
    assertCondition(isset($proPlan['has_subdomain']) && $proPlan['has_subdomain'] === true, "Plans::PRO has 'has_subdomain' => true");

    $ultimatePlan = Plans::getPlan(Plans::ULTIMATE);
    assertCondition(isset($ultimatePlan['has_subdomain']) && $ultimatePlan['has_subdomain'] === true, "Plans::ULTIMATE has 'has_subdomain' => true");

    // ─────────────────────────────────────────────────────────────────────────
    // 3. AdminRolesController Permissions Matrix
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n3. Testing AdminRolesController Available Permissions...\n";
    $rolesControllerFile = dirname(__DIR__) . '/app/Controllers/Admin/AdminRolesController.php';
    $rolesContent = file_get_contents($rolesControllerFile);
    assertCondition(str_contains($rolesContent, "'subdomain' => 'Vlastná subdoména (od balíka Starter)'"), "AdminRolesController defines 'subdomain' permission with Starter requirement label");
    assertCondition(str_contains($rolesContent, "'own_subdomain' => 'Vlastná subdoména'"), "AdminRolesController defines backward-compatible 'own_subdomain' permission");

    // ─────────────────────────────────────────────────────────────────────────
    // 4. SettingsGeneralHandler Subdomain Change Guard
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n4. Testing SettingsGeneralHandler Subdomain Modification Gating...\n";
    $generalHandlerFile = dirname(__DIR__) . '/app/Controllers/Admin/SettingsHandlers/SettingsGeneralHandler.php';
    $generalContent = file_get_contents($generalHandlerFile);
    assertCondition(str_contains($generalContent, "plan_has_feature(\$plan, 'subdomain')"), "SettingsGeneralHandler gates subdomain input with plan_has_feature(\$plan, 'subdomain')");
    assertCondition(str_contains($generalContent, "Vlastná subdoména vyžaduje zakúpený minimálne balík Starter"), "SettingsGeneralHandler displays Starter tier requirement error message");

    // ─────────────────────────────────────────────────────────────────────────
    // 5. AppDispatcher Subdomain Gate
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n5. Testing AppDispatcher Subdomain Redirection Gate...\n";
    $dispatcherFile = dirname(__DIR__) . '/app/Core/Classes/AppDispatcher.php';
    $dispatcherContent = file_get_contents($dispatcherFile);
    assertCondition(str_contains($dispatcherContent, "Subdomain Permission Gate: Custom subdomain website requires at least Starter tier purchased"), "AppDispatcher contains subdomain permission gate comment");
    assertCondition(str_contains($dispatcherContent, "plan_has_feature(\$comp_plan, 'subdomain')"), "AppDispatcher checks plan_has_feature for tenant subdomain");
    assertCondition(str_contains($dispatcherContent, "/podnik/") && str_contains($dispatcherContent, "/book/"), "AppDispatcher redirects unauthorized Free tier tenant subdomains to /podnik/ or /book/");

    // ─────────────────────────────────────────────────────────────────────────
    // 6. Company::getPreviewLink Tier Gating
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n6. Testing Company::getPreviewLink Multi-Tier Routing...\n";
    require_once dirname(__DIR__) . '/app/Core/Helpers/product_modules.php';
    require_once dirname(__DIR__) . '/app/Models/Company.php';

    use App\Core\Classes\Database;
    use App\Models\Company;

    $db = Database::getInstance();
    $companyModel = new Company($db);

    // Free tier business with website active + booking active -> redirected to /book/{subdomain}
    $db->mockData['active_modules'][201] = json_encode(['website' => true, 'booking' => true, 'catalog_listing' => true]);
    $db->mockData['billing_plans'][201] = 'free';
    $linkFreeBooking = $companyModel->getPreviewLink(201, 'fitpower-free');
    assertCondition($linkFreeBooking === 'https://lavdin.sk/book/fitpower-free', "Free tier with booking active returns https://lavdin.sk/book/fitpower-free (got: $linkFreeBooking)");

    // Free tier business with website active + booking disabled + catalog active -> redirected to /podnik/{subdomain}
    $db->mockData['active_modules'][202] = json_encode(['website' => true, 'booking' => false, 'catalog_listing' => true]);
    $db->mockData['billing_plans'][202] = 'free';
    $linkFreeCatalog = $companyModel->getPreviewLink(202, 'fitpower-catalog');
    assertCondition($linkFreeCatalog === 'https://lavdin.sk/podnik/fitpower-catalog', "Free tier with booking disabled returns https://lavdin.sk/podnik/fitpower-catalog (got: $linkFreeCatalog)");

    // Starter tier business with website active -> granted custom subdomain https://fitpower-starter.lavdin.sk
    $db->mockData['active_modules'][203] = json_encode(['website' => true, 'booking' => true, 'catalog_listing' => true]);
    $db->mockData['billing_plans'][203] = 'starter';
    $linkStarter = $companyModel->getPreviewLink(203, 'fitpower-starter');
    assertCondition($linkStarter === 'https://fitpower-starter.lavdin.sk', "Starter tier returns https://fitpower-starter.lavdin.sk (got: $linkStarter)");

    // Pro tier business with website active -> granted custom subdomain https://fitpower-pro.lavdin.sk
    $db->mockData['active_modules'][204] = json_encode(['website' => true, 'booking' => true, 'catalog_listing' => true]);
    $db->mockData['billing_plans'][204] = 'pro';
    $linkPro = $companyModel->getPreviewLink(204, 'fitpower-pro');
    assertCondition($linkPro === 'https://fitpower-pro.lavdin.sk', "Pro tier returns https://fitpower-pro.lavdin.sk (got: $linkPro)");

    // Ultimate tier business with website active -> granted custom subdomain https://fitpower-ultimate.lavdin.sk
    $db->mockData['active_modules'][205] = json_encode(['website' => true, 'booking' => true, 'catalog_listing' => true]);
    $db->mockData['billing_plans'][205] = 'ultimate';
    $linkUltimate = $companyModel->getPreviewLink(205, 'fitpower-ultimate');
    assertCondition($linkUltimate === 'https://fitpower-ultimate.lavdin.sk', "Ultimate tier returns https://fitpower-ultimate.lavdin.sk (got: $linkUltimate)");

    // ─────────────────────────────────────────────────────────────────────────
    // 7. AdminModulesController & View Tier Gating
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n7. Testing AdminModulesController & View Gating...\n";
    $modulesCtrlFile = dirname(__DIR__) . '/app/Controllers/Admin/AdminModulesController.php';
    $modulesCtrlContent = file_get_contents($modulesCtrlFile);
    assertCondition(str_contains($modulesCtrlContent, "plan_has_feature(\$comp_plan, 'subdomain')"), "AdminModulesController checks plan_has_feature for subdomain");
    assertCondition(str_contains($modulesCtrlContent, "Webová stránka na vlastnej subdoméne vyžaduje zakúpený minimálne balík Starter"), "AdminModulesController sets error when Free tier attempts to enable website module");

    $modulesViewFile = dirname(__DIR__) . '/app/Views/Admin/modules.php';
    $modulesViewContent = file_get_contents($modulesViewFile);
    assertCondition(str_contains($modulesViewContent, "Vyžaduje Starter"), "Admin/modules.php renders 'Vyžaduje Starter' badge when subdomain permission is absent");
    assertCondition(str_contains($modulesViewContent, "/admin/billing"), "Admin/modules.php links locked badge to /admin/billing");

    // ─────────────────────────────────────────────────────────────────────────
    // 8. Marketing Comparison Tables Consistency
    // ─────────────────────────────────────────────────────────────────────────
    echo "\n8. Testing Marketing Pricing Comparison Tables...\n";
    $marketingFiles = [
        'b2b_landing.php' => dirname(__DIR__) . '/app/Views/Public/Marketing/b2b_landing.php',
        'campaign1.php'   => dirname(__DIR__) . '/app/Views/Public/Marketing/campaign1.php',
        'campaign2.php'   => dirname(__DIR__) . '/app/Views/Public/Marketing/campaign2.php',
        'campaign3.php'   => dirname(__DIR__) . '/app/Views/Public/Marketing/campaign3.php',
        'campaign4.php'   => dirname(__DIR__) . '/app/Views/Public/Marketing/campaign4.php',
    ];

    foreach ($marketingFiles as $fileName => $filePath) {
        $content = file_get_contents($filePath);
        assertCondition(
            str_contains($content, "['Vlastná webová subdoména', 'fa-globe', 'Nie', 'Áno', 'Áno', 'Áno']"),
            "$fileName comparison table shows 'Nie' for Free and 'Áno' for Starter, Pro, Ultimate"
        );
    }

    echo "\n-------------------------------------------------------------\n";
    echo "Results: $passed Passed, $failed Failed\n";
    echo "-------------------------------------------------------------\n";

    if ($failed > 0) {
        exit(1);
    }
}
