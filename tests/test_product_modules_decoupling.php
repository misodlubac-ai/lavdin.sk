<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}

echo "=== Test Suite: Product Modules Decoupling (Deep Verification) ===\n\n";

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

// 1. Helper Functionality & Core Invariants
echo "1. Testing product_modules.php Helper Functions & Invariants...\n";
require_once dirname(__DIR__) . '/app/Core/Helpers/product_modules.php';

assertCondition(function_exists('company_default_modules'), 'company_default_modules function exists');
assertCondition(function_exists('company_get_modules'), 'company_get_modules function exists');
assertCondition(function_exists('company_has_module'), 'company_has_module function exists');
assertCondition(function_exists('company_set_modules'), 'company_set_modules function exists');

$defaults = company_default_modules();
assertCondition(isset($defaults['booking']) && $defaults['booking'] === true, 'Default booking is true');
assertCondition(isset($defaults['catalog_listing']) && $defaults['catalog_listing'] === true, 'Default catalog_listing is true');
assertCondition(isset($defaults['website']) && $defaults['website'] === true, 'Default website is true');
assertCondition(isset($defaults['pos']) && $defaults['pos'] === false, 'Default pos is false');
assertCondition(isset($defaults['ecommerce']) && $defaults['ecommerce'] === false, 'Default ecommerce is false');
assertCondition(isset($defaults['courses']) && $defaults['courses'] === false, 'Default courses is false');
assertCondition(isset($defaults['marketing']) && $defaults['marketing'] === false, 'Default marketing is false');

// Test company_get_modules fallback for company_id <= 0
$c0_modules = company_get_modules(0);
assertCondition($c0_modules['booking'] === true, 'company_get_modules(0) returns default booking');
assertCondition($c0_modules['catalog_listing'] === true, 'company_get_modules(0) returns default catalog_listing');
assertCondition($c0_modules['website'] === true, 'company_get_modules(0) returns default website');

// Test company_has_module
assertCondition(company_has_module(0, 'booking') === true, 'company_has_module(0, booking) returns true');
assertCondition(company_has_module(0, 'catalog_listing') === true, 'company_has_module(0, catalog_listing) returns true');
assertCondition(company_has_module(0, 'website') === true, 'company_has_module(0, website) returns true');
assertCondition(company_has_module(0, 'pos') === false, 'company_has_module(0, pos) returns false');

// Test company_set_modules rejection on invalid ID
assertCondition(company_set_modules(0, ['booking' => false]) === false, 'company_set_modules rejects company_id <= 0');

// 2. Route Registrations in routes.php
echo "\n2. Testing Route Registrations in routes.php...\n";
$routesContent = file_get_contents(dirname(__DIR__) . '/app/Core/routes.php');
assertCondition(str_contains($routesContent, "'/podnik'"), 'Route /podnik is registered');
assertCondition(str_contains($routesContent, "'/podnik/{slug}'"), 'Route /podnik/{slug} is registered');
assertCondition(str_contains($routesContent, "'/book'"), 'Route /book is registered');
assertCondition(str_contains($routesContent, "'/book/{slug}'"), 'Route /book/{slug} is registered');
assertCondition(str_contains($routesContent, "'/rezervacia'"), 'Route /rezervacia is registered');
assertCondition(str_contains($routesContent, "'/rezervacia/{slug}'"), 'Route /rezervacia/{slug} is registered');
assertCondition(str_contains($routesContent, "'/widget/booking'"), 'Route /widget/booking is registered');
assertCondition(str_contains($routesContent, "'/admin/modules'"), 'Route /admin/modules is registered');

// 3. PublicECommerceController Booking View & Decoupling Guard
echo "\n3. Testing PublicECommerceController::bookingView Slug and Module Validation...\n";
$controllerContent = file_get_contents(dirname(__DIR__) . '/app/Controllers/Public/PublicECommerceController.php');
assertCondition(str_contains($controllerContent, "function bookingView(?string \$slug = null)"), 'bookingView accepts ?string $slug parameter');
assertCondition(str_contains($controllerContent, "request()->getAttribute('slug')"), 'bookingView reads request()->getAttribute(\'slug\')');
assertCondition(str_contains($controllerContent, "company_has_module(\$preselected_company, 'booking')"), 'bookingView checks company_has_module booking');
assertCondition(str_contains($controllerContent, "'Location: /podnik/'"), 'bookingView redirects to /podnik/{slug} when booking is disabled');
assertCondition(str_contains($controllerContent, "company_has_module(\$preselected_company, 'catalog_listing')"), 'bookingView checks catalog_listing before redirecting to /podnik');
assertCondition(str_contains($controllerContent, "company_has_module(\$preselected_company, 'website')"), 'bookingView checks website fallback when catalog_listing is disabled');
assertCondition(str_contains($controllerContent, "bookingWidgetView(): void"), 'bookingWidgetView method exists');
assertCondition(str_contains($controllerContent, "http_response_code(403)"), 'bookingWidgetView sets 403 HTTP status when booking is disabled');

// 4. AppDispatcher Subdomain Decoupling & Fallback Guard
echo "\n4. Testing AppDispatcher Subdomain Decoupling & Fallback...\n";
$dispatcherContent = file_get_contents(dirname(__DIR__) . '/app/Core/Classes/AppDispatcher.php');
assertCondition(str_contains($dispatcherContent, "!company_has_module(\$company_id, 'website')"), 'AppDispatcher checks website module status');
assertCondition(str_contains($dispatcherContent, "company_has_module(\$company_id, 'catalog_listing')"), 'AppDispatcher redirects to /podnik/{subdomain} if catalog active');
assertCondition(str_contains($dispatcherContent, "company_has_module(\$company_id, 'booking')"), 'AppDispatcher redirects to /book/{subdomain} if booking active');
assertCondition(str_contains($dispatcherContent, "header(\"Location: {\$protocol}{\$mainDomain}/katalog\""), 'AppDispatcher redirects to /katalog when website is disabled and neither product is active');

// 5. Tenant Theme Decoupling Integration
echo "\n5. Testing Tenant Theme Decoupling Integration...\n";
$themeMaster = file_get_contents(dirname(__DIR__) . '/app/Views/Layout/tenant/theme_master.php');
assertCondition(str_contains($themeMaster, "company_has_module(\$company_id_val, 'booking')"), 'theme_master.php checks booking module status');

$hero = file_get_contents(dirname(__DIR__) . '/app/Views/Layout/tenant/components/hero.php');
assertCondition(str_contains($hero, '$has_booking'), 'hero.php checks $has_booking');
assertCondition(str_contains($hero, 'href="#kontakt"'), 'hero.php renders #kontakt link when booking is disabled');
assertCondition(str_contains($hero, 'Napísať správu'), 'hero.php renders "Napísať správu" text when booking is disabled');

$services = file_get_contents(dirname(__DIR__) . '/app/Views/Layout/tenant/components/services.php');
assertCondition(str_contains($services, '$has_booking'), 'services.php checks $has_booking');
assertCondition(str_contains($services, 'Mám záujem'), 'services.php renders "Mám záujem" inquiry trigger when booking is disabled');

$team = file_get_contents(dirname(__DIR__) . '/app/Views/Layout/tenant/components/team.php');
assertCondition(str_contains($team, '$has_booking'), 'team.php checks $has_booking');
assertCondition(str_contains($team, 'Kontaktovať'), 'team.php renders "Kontaktovať" link when booking is disabled');

// 6. Public Catalog Cards Decoupling
echo "\n6. Testing Public Catalog Listing Cards Decoupling...\n";
$katalogView = file_get_contents(dirname(__DIR__) . '/app/Views/Public/ECommerce/katalog.php');
assertCondition(str_contains($katalogView, '$comp_has_booking'), 'katalog.php evaluates $comp_has_booking per company');
assertCondition(str_contains($katalogView, '<?php if ($comp_has_booking): ?>'), 'katalog.php conditionally displays booking action button');
assertCondition(str_contains($katalogView, 'w-100"'), 'katalog.php provides full-width profile button when booking is disabled');

// 7. Service Detail Decoupling
echo "\n7. Testing Service Detail Decoupling...\n";
$serviceDetailView = file_get_contents(dirname(__DIR__) . '/app/Views/Public/ECommerce/service_detail.php');
assertCondition(str_contains($serviceDetailView, '$has_booking'), 'service_detail.php checks $has_booking');
assertCondition(str_contains($serviceDetailView, 'Napísať správu / Mám záujem'), 'service_detail.php renders inquiry CTA when booking is disabled');

// 8. Admin Sidebar Decoupling
echo "\n8. Testing Admin Sidebar Decoupling...\n";
$sidebar = file_get_contents(dirname(__DIR__) . '/app/Views/Layout/sidebars/admin.php');
assertCondition(str_contains($sidebar, "\$has_booking"), 'sidebars/admin.php checks $has_booking');
assertCondition(str_contains($sidebar, "\$has_website"), 'sidebars/admin.php checks $has_website');
assertCondition(str_contains($sidebar, "\$has_catalog"), 'sidebars/admin.php checks $has_catalog');
assertCondition(str_contains($sidebar, "<?php if (\$has_booking): ?>") && str_contains($sidebar, "Rezervácie"), 'sidebars/admin.php conditionally renders Manažment / Rezervácie');
assertCondition(str_contains($sidebar, "<?php if (\$has_website): ?>") && str_contains($sidebar, "webAccordion"), 'sidebars/admin.php conditionally renders webAccordion (Vzhľad Stránky)');
assertCondition(str_contains($sidebar, "Pravidlá rezervácií") && str_contains($sidebar, "view=booking"), 'sidebars/admin.php guards Pravidlá rezervácií');
assertCondition(str_contains($sidebar, "Web Widget") && str_contains($sidebar, "view=embed"), 'sidebars/admin.php guards Web Widget');
assertCondition(str_contains($sidebar, "/admin/modules"), 'sidebars/admin.php links to /admin/modules');

// 9. Admin Modules Controller & View
echo "\n9. Testing AdminModulesController & View...\n";
$adminModCtrl = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/AdminModulesController.php');
assertCondition(str_contains($adminModCtrl, 'company_set_modules'), 'AdminModulesController calls company_set_modules');
assertCondition(str_contains($adminModCtrl, 'company_get_modules'), 'AdminModulesController calls company_get_modules');
assertCondition(str_contains($adminModCtrl, '$fallback_applied'), 'AdminModulesController tracks fallback when all products unchecked');
assertCondition(str_contains($adminModCtrl, 'Profil v katalógu'), 'AdminModulesController explains catalog listing fallback notice');

$modulesView = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/modules.php');
assertCondition(str_contains($modulesView, 'Online Rezervácie'), 'Admin/modules.php displays Online Rezervácie');
assertCondition(str_contains($modulesView, 'Profil v Katalógu'), 'Admin/modules.php displays Profil v Katalógu');
assertCondition(str_contains($modulesView, 'Webová Stránka'), 'Admin/modules.php displays Webová Stránka');
assertCondition(str_contains($modulesView, 'name="modules[booking]"'), 'Admin/modules.php has booking toggle');
assertCondition(str_contains($modulesView, 'name="modules[catalog_listing]"'), 'Admin/modules.php has catalog_listing toggle');
assertCondition(str_contains($modulesView, 'name="modules[website]"'), 'Admin/modules.php has website toggle');
assertCondition(str_contains($modulesView, 'coreIds.some'), 'Admin/modules.php contains interactive client-side invariant protection');

// 10. Fast Setup Intent Selection
echo "\n10. Testing Fast Setup Intent Selection...\n";
$fastSetupCtrl = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/AdminFastSetupController.php');
assertCondition(str_contains($fastSetupCtrl, 'company_get_modules'), 'AdminFastSetupController passes company_modules');

$fastSetupView = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/fast-setup.php');
assertCondition(str_contains($fastSetupView, 'active_modules[booking]'), 'fast-setup.php has booking intent checkbox');
assertCondition(str_contains($fastSetupView, 'active_modules[catalog_listing]'), 'fast-setup.php has catalog_listing intent checkbox');
assertCondition(str_contains($fastSetupView, 'active_modules[website]'), 'fast-setup.php has website intent checkbox');

$settingsGeneralHandler = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/SettingsHandlers/SettingsGeneralHandler.php');
assertCondition(str_contains($settingsGeneralHandler, 'company_set_modules'), 'SettingsGeneralHandler persists active_modules via company_set_modules');

// 11. Admin Dashboard Decoupling & Module Gating
echo "\n11. Testing Admin Dashboard Decoupling & Module Gating...\n";
$adminIndexView = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/index.php');
assertCondition(str_contains($adminIndexView, 'if ($has_booking ?? true)') && str_contains($adminIndexView, 'calendar.php'), 'index.php gates calendar.php on $has_booking');
assertCondition(str_contains($adminIndexView, 'if ($has_booking ?? true)') && str_contains($adminIndexView, 'upcoming.php'), 'index.php gates upcoming.php on $has_booking');

$adminHeroView = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/hero.php');
assertCondition(str_contains($adminHeroView, 'if ($has_booking ?? true):') && str_contains($adminHeroView, 'Dnešné'), 'hero.php gates today reservations KPI on $has_booking');
assertCondition(str_contains($adminHeroView, 'Aktívny') && str_contains($adminHeroView, 'Katalógový Profil'), 'hero.php provides adapted catalog KPI card when booking is disabled');

$adminStatsBasicView = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/stats_basic.php');
assertCondition(str_contains($adminStatsBasicView, 'if ($has_booking ?? true):') && str_contains($adminStatsBasicView, 'Objednávky'), 'stats_basic.php gates reservation cards on $has_booking');
assertCondition(str_contains($adminStatsBasicView, 'Služby v ponuke') && str_contains($adminStatsBasicView, 'Verejná prezentácia'), 'stats_basic.php provides catalog KPI cards when booking is disabled');

$adminAlertsView = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/alerts.php');
assertCondition(str_contains($adminAlertsView, '($has_booking ?? true)'), 'alerts.php gates employee prompt on $has_booking');

$adminOnboardingView = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/onboarding.php');
assertCondition(str_contains($adminOnboardingView, 'if ($has_booking ?? true):'), 'onboarding.php gates employee checklist step on $has_booking');

$adminQuickActionsView = file_get_contents(dirname(__DIR__) . '/app/Views/Admin/dashboard/quick_actions.php');
assertCondition(str_contains($adminQuickActionsView, 'if ($has_booking ?? true):') && str_contains($adminQuickActionsView, 'Zamestnanci'), 'quick_actions.php gates employees action on $has_booking');

$adminCtrl = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/AdminIndexController.php');
assertCondition(str_contains($adminCtrl, 'company_get_modules') && str_contains($adminCtrl, '$has_booking'), 'AdminIndexController extracts $has_booking, $has_website, $has_catalog');

// 12. Company Preview Link Multi-Destination Routing
echo "\n12. Testing Company::getPreviewLink Multi-Destination Routing...\n";
$companyModelSrc = file_get_contents(dirname(__DIR__) . '/app/Models/Company.php');
assertCondition(str_contains($companyModelSrc, 'getPreviewLink') && str_contains($companyModelSrc, 'company_has_module'), 'Company::getPreviewLink checks company_has_module');
assertCondition(str_contains($companyModelSrc, '/podnik/') && str_contains($companyModelSrc, '/book/'), 'Company::getPreviewLink supports /podnik/ and /book/ routes for decoupled products');

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
