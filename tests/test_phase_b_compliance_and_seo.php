<?php

declare(strict_types=1);

/**
 * Phase B Compliance & SEO Verification Test Suite
 * Validates:
 * 1. DSA Route Registration (/nahlasit-obsah) & AppDispatcher Whitelist
 * 2. PublicLegalController & ApiReportController DSA Reporting & Good Faith Checks
 * 3. Community Rules Gate & Acceptance Persistence (LegalAcceptanceService)
 * 4. Booking Order Terms & Conditions Audit Logging in BookingOrderTrait
 * 5. SeoSchemaService JSON-LD Generation (LocalBusiness, Service, AggregateRating)
 * 6. TenantDataProvider & PublicECommerceController Schema Integration
 */

define('IN_LAVDIN', true);
if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}
if (!defined('APP_PROTOCOL')) {
    define('APP_PROTOCOL', 'https://');
}
if (!defined('PANEL_URL')) {
    define('PANEL_URL', 'https://panel.lavdin.sk');
}

$passed = 0;
$failed = 0;

function assert_test(bool $condition, string $message): void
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

echo "=== Test Suite: Phase B Compliance & SEO ===\n\n";

// -------------------------------------------------------------
// Test 1: DSA /nahlasit-obsah Route Registration & AppDispatcher Whitelist
// -------------------------------------------------------------
echo "1. Testing DSA /nahlasit-obsah Route Registration & AppDispatcher...\n";

require_once __DIR__ . '/../app/Core/Http/Request.php';
require_once __DIR__ . '/../app/Core/Routing/Router.php';

$router = new \App\Core\Routing\Router();
require __DIR__ . '/../app/Core/routes.php';

$reflector = new ReflectionClass($router);
$routesProperty = $reflector->getProperty('routes');
$routesProperty->setAccessible(true);
$routes = $routesProperty->getValue($router);

$dsaGetRouteFound = false;
$dsaPostRouteFound = false;
$dsaGetHandler = null;
$dsaPostHandler = null;

foreach ($routes as $route) {
    if ($route['path'] === '/nahlasit-obsah') {
        if ($route['method'] === 'GET') {
            $dsaGetRouteFound = true;
            $dsaGetHandler = $route['handler'];
        } elseif ($route['method'] === 'POST') {
            $dsaPostRouteFound = true;
            $dsaPostHandler = $route['handler'];
        }
    }
}

assert_test($dsaGetRouteFound, "Route GET /nahlasit-obsah is registered in routes.php");
assert_test(
    is_array($dsaGetHandler) && $dsaGetHandler[0] === \App\Controllers\Public\PublicLegalController::class && $dsaGetHandler[1] === 'reportContentView',
    "GET /nahlasit-obsah routes to PublicLegalController::reportContentView"
);
assert_test($dsaPostRouteFound, "Route POST /nahlasit-obsah is registered in routes.php");
assert_test(
    is_array($dsaPostHandler) && $dsaPostHandler[0] === \App\Controllers\Public\PublicLegalController::class && $dsaPostHandler[1] === 'submitReportContent',
    "POST /nahlasit-obsah routes to PublicLegalController::submitReportContent"
);

// AppDispatcher Whitelist
$dispatcherContent = file_get_contents(__DIR__ . '/../app/Core/Classes/AppDispatcher.php');
assert_test(
    str_contains($dispatcherContent, "\$path === '/nahlasit-obsah'"),
    "AppDispatcher includes '\$path === \'/nahlasit-obsah\'' in \$is_allowed_page"
);

// -------------------------------------------------------------
// Test 2: Legal Acceptance Service & Community Rules Gate
// -------------------------------------------------------------
echo "\n2. Testing LegalAcceptanceService & Community Rules Gate...\n";

require_once __DIR__ . '/../app/Services/LegalAcceptanceService.php';
require_once __DIR__ . '/../app/Models/LegalAcceptance.php';

// Verify documents whitelist loading
$communityHash = \App\Services\LegalAcceptanceService::getCurrentHash('community');
$communityVer = \App\Services\LegalAcceptanceService::getCurrentVersion('community');
$reservationsHash = \App\Services\LegalAcceptanceService::getCurrentHash('reservations');

assert_test(!empty($communityHash), "LegalAcceptanceService loads community document hash ($communityHash)");
assert_test($communityVer === '1.0', "LegalAcceptanceService loads community document version ($communityVer)");
assert_test(!empty($reservationsHash), "LegalAcceptanceService loads reservations document hash ($reservationsHash)");

// Mock PDO database for testing acceptance persistence
class MockPdoStatement extends PDOStatement
{
    private array $data;
    private int $idx = 0;

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if (isset($this->data[$this->idx])) {
            return $this->data[$this->idx++];
        }
        return false;
    }
}

// -------------------------------------------------------------
// Test 3: Community Rules 403 Response & Acceptance Check
// -------------------------------------------------------------
echo "\n3. Testing Community Rules Enforcements in Controllers...\n";

$forumControllerFile = file_get_contents(__DIR__ . '/../app/Controllers/Api/ApiForumController.php');
$reviewControllerFile = file_get_contents(__DIR__ . '/../app/Controllers/Api/ApiReviewController.php');
$messageControllerFile = file_get_contents(__DIR__ . '/../app/Controllers/Api/ApiMessageController.php');
$publicForumFile = file_get_contents(__DIR__ . '/../app/Controllers/Public/PublicForumController.php');

assert_test(
    str_contains($forumControllerFile, "'community_acceptance_required' => true") &&
    str_contains($forumControllerFile, "LegalAcceptanceService::hasAccepted"),
    "ApiForumController checks community acceptance and returns community_acceptance_required => true"
);

assert_test(
    str_contains($reviewControllerFile, "'community_acceptance_required' => true") &&
    str_contains($reviewControllerFile, "LegalAcceptanceService::hasAccepted"),
    "ApiReviewController checks community acceptance and returns community_acceptance_required => true"
);

assert_test(
    str_contains($messageControllerFile, "'community_acceptance_required' => true") &&
    str_contains($messageControllerFile, "LegalAcceptanceService::hasAccepted"),
    "ApiMessageController checks community acceptance and returns community_acceptance_required => true"
);

assert_test(
    str_contains($publicForumFile, "LegalAcceptanceService::hasAccepted") &&
    str_contains($publicForumFile, "\$community_acceptance_required = true;"),
    "PublicForumController checks community acceptance on POST fallback"
);

// -------------------------------------------------------------
// Test 4: Booking Terms & Conditions Audit Logging
// -------------------------------------------------------------
echo "\n4. Testing BookingOrderTrait Terms Acceptance Audit Logging...\n";

$bookingTraitFile = file_get_contents(__DIR__ . '/../app/Models/BookingOrderTrait.php');

assert_test(
    str_contains($bookingTraitFile, "LegalAcceptanceService::recordAcceptance"),
    "BookingOrderTrait calls LegalAcceptanceService::recordAcceptance on booking creation"
);

assert_test(
    str_contains($bookingTraitFile, "\$new_order_id,") &&
    str_contains($bookingTraitFile, "'reservations',") &&
    str_contains($bookingTraitFile, "\"booking_order_{\$new_order_id}\""),
    "BookingOrderTrait passes order ID, reservations document, and booking context"
);

assert_test(
    str_contains($bookingTraitFile, "\$db->commit();") &&
    str_contains($bookingTraitFile, "\$db->rollBack();"),
    "BookingOrderTrait wraps acceptance logging inside atomic transaction rollback handler"
);

// -------------------------------------------------------------
// Test 5: SeoSchemaService JSON-LD Generation
// -------------------------------------------------------------
echo "\n5. Testing SeoSchemaService JSON-LD Generation...\n";

require_once __DIR__ . '/../app/Models/Media.php';
require_once __DIR__ . '/../app/Services/SeoSchemaService.php';

// 5a. Test AggregateRating
$aggRating = \App\Services\SeoSchemaService::buildAggregateRatingSchema(4.85, 42);
assert_test(
    $aggRating !== null &&
    $aggRating['@type'] === 'AggregateRating' &&
    $aggRating['ratingValue'] === 4.9 &&
    $aggRating['reviewCount'] === 42 &&
    $aggRating['bestRating'] === '5' &&
    $aggRating['worstRating'] === '1',
    "buildAggregateRatingSchema formats rating value, review count, and bounds"
);

$emptyAggRating = \App\Services\SeoSchemaService::buildAggregateRatingSchema(0.0, 0);
assert_test($emptyAggRating === null, "buildAggregateRatingSchema returns null for 0 rating / reviews");

// 5b. Test LocalBusiness Schema with OfferCatalog of Services & Opening Hours
$sampleCompany = [
    'id' => 10,
    'name' => 'Salón Krásy Lavdin',
    'subdomain' => 'salon-krasy',
    'category' => 'kozmetika',
    'hero_description' => 'Prémiový kozmetický salón v centre Bratislavy.',
    'phone' => '+421 900 123 456',
    'email' => 'info@salon-krasy.sk',
    'street' => 'Obchodná 15',
    'city' => 'Bratislava',
    'zip' => '811 06',
    'hero_rating' => 4.9,
    'hero_reviews_count' => 38,
    'banner_image' => 'uploads/banner.jpg'
];

$sampleServices = [
    [
        'id' => 101,
        'name' => 'Hĺbkové čistenie pleti',
        'price' => 45.00,
        'description' => 'Kompletné ultrazvukové a manuálne čistenie tváre.',
        'is_active' => 1
    ],
    [
        'id' => 102,
        'name' => 'Masáž tváre a dekoltu',
        'price' => 25.00,
        'description' => 'Relaxačná liftingová masáž.',
        'is_active' => 1
    ]
];

$sampleHours = [
    ['day_of_week' => 1, 'open_time' => '09:00:00', 'close_time' => '18:00:00', 'is_closed' => 0],
    ['day_of_week' => 2, 'open_time' => '09:00:00', 'close_time' => '18:00:00', 'is_closed' => 0],
    ['day_of_week' => 7, 'open_time' => '00:00:00', 'close_time' => '00:00:00', 'is_closed' => 1]
];

$localBusinessSchema = \App\Services\SeoSchemaService::buildLocalBusinessSchema(
    $sampleCompany,
    $sampleServices,
    $sampleHours
);

assert_test($localBusinessSchema['@context'] === 'https://schema.org', "LocalBusiness schema @context is https://schema.org");
assert_test($localBusinessSchema['@type'] === 'BeautySalon', "LocalBusiness type resolves category 'kozmetika' to 'BeautySalon'");
assert_test($localBusinessSchema['name'] === 'Salón Krásy Lavdin', "LocalBusiness name is set correctly");
assert_test($localBusinessSchema['url'] === 'https://salon-krasy.lavdin.sk', "LocalBusiness URL uses tenant subdomain");
assert_test($localBusinessSchema['telephone'] === '+421 900 123 456', "LocalBusiness telephone is set");
assert_test($localBusinessSchema['address']['streetAddress'] === 'Obchodná 15', "LocalBusiness address street is set");
assert_test($localBusinessSchema['address']['addressLocality'] === 'Bratislava', "LocalBusiness address locality is set");
assert_test($localBusinessSchema['address']['addressCountry'] === 'SK', "LocalBusiness address country is SK");

// Verify AggregateRating inside LocalBusiness
assert_test(
    isset($localBusinessSchema['aggregateRating']) &&
    $localBusinessSchema['aggregateRating']['@type'] === 'AggregateRating' &&
    $localBusinessSchema['aggregateRating']['ratingValue'] === 4.9 &&
    $localBusinessSchema['aggregateRating']['reviewCount'] === 38,
    "LocalBusiness schema embeds AggregateRating"
);

// Verify OpeningHoursSpecification inside LocalBusiness
assert_test(
    isset($localBusinessSchema['openingHoursSpecification']) &&
    count($localBusinessSchema['openingHoursSpecification']) === 2 &&
    $localBusinessSchema['openingHoursSpecification'][0]['dayOfWeek'] === 'Monday' &&
    $localBusinessSchema['openingHoursSpecification'][0]['opens'] === '09:00',
    "LocalBusiness schema embeds OpeningHoursSpecification"
);

// Verify hasOfferCatalog with Service items inside LocalBusiness
assert_test(
    isset($localBusinessSchema['hasOfferCatalog']) &&
    $localBusinessSchema['hasOfferCatalog']['@type'] === 'OfferCatalog' &&
    count($localBusinessSchema['hasOfferCatalog']['itemListElement']) === 2,
    "LocalBusiness schema embeds OfferCatalog with 2 services"
);

$firstOffer = $localBusinessSchema['hasOfferCatalog']['itemListElement'][0];
assert_test(
    $firstOffer['@type'] === 'Offer' &&
    $firstOffer['price'] === 45.0 &&
    $firstOffer['priceCurrency'] === 'EUR' &&
    $firstOffer['itemOffered']['@type'] === 'Service' &&
    $firstOffer['itemOffered']['name'] === 'Hĺbkové čistenie pleti',
    "OfferCatalog itemListElement contains Offer with itemOffered of type Service"
);

assert_test(
    $localBusinessSchema['priceRange'] === '€25 - €45',
    "LocalBusiness priceRange is calculated from min/max service prices: €25 - €45"
);

// 5c. Test Service Schema for Single Service Page
$singleService = $sampleServices[0];
$serviceSchema = \App\Services\SeoSchemaService::buildServiceSchema(
    $singleService,
    $sampleCompany,
    ['rating' => 4.9, 'count' => 38]
);

assert_test($serviceSchema['@context'] === 'https://schema.org', "Service schema @context is https://schema.org");
assert_test($serviceSchema['@type'] === 'Service', "Service schema @type is Service");
assert_test($serviceSchema['name'] === 'Hĺbkové čistenie pleti', "Service schema name matches service name");
assert_test($serviceSchema['url'] === 'https://salon-krasy.lavdin.sk/sluzba/101', "Service schema url is canonical service URL");

assert_test(
    isset($serviceSchema['provider']) &&
    $serviceSchema['provider']['@type'] === 'BeautySalon' &&
    $serviceSchema['provider']['name'] === 'Salón Krásy Lavdin' &&
    $serviceSchema['provider']['telephone'] === '+421 900 123 456' &&
    $serviceSchema['provider']['address']['streetAddress'] === 'Obchodná 15',
    "Service schema embeds provider as LocalBusiness with address and phone"
);

assert_test(
    isset($serviceSchema['offers']) &&
    $serviceSchema['offers']['@type'] === 'Offer' &&
    $serviceSchema['offers']['price'] === 45.0 &&
    $serviceSchema['offers']['priceCurrency'] === 'EUR' &&
    $serviceSchema['offers']['availability'] === 'https://schema.org/InStock',
    "Service schema embeds Offer with price 45.0 EUR and InStock availability"
);

assert_test(
    isset($serviceSchema['aggregateRating']) &&
    $serviceSchema['aggregateRating']['ratingValue'] === 4.9 &&
    $serviceSchema['aggregateRating']['reviewCount'] === 38,
    "Service schema embeds AggregateRating"
);

// 5d. Test renderJsonLdTag helper
$renderedTag = \App\Services\SeoSchemaService::renderJsonLdTag($serviceSchema);
assert_test(
    str_starts_with($renderedTag, '<script type="application/ld+json">') &&
    (str_contains($renderedTag, '"@type":"Service"') || str_contains($renderedTag, '"@type": "Service"')) &&
    str_ends_with(trim($renderedTag), '</script>'),
    "renderJsonLdTag outputs valid HTML script element"
);

// -------------------------------------------------------------
// Test 6: View and Head.php JSON-LD Integration
// -------------------------------------------------------------
echo "\n6. Testing Head.php and TenantDataProvider Integration...\n";

$headContent = file_get_contents(__DIR__ . '/../app/Views/Layout/core/head.php');
assert_test(
    str_contains($headContent, "<?php if (!empty(\$seo_json_ld)): ?>") &&
    str_contains($headContent, '<script type="application/ld+json"'),
    "head.php contains dedicated JSON-LD structured data rendering block"
);

assert_test(
    str_contains($headContent, "preg_replace('/(?:<!-- SEO Schema -->"),
    "head.php deduplicates extra_head if seo_json_ld is already rendered"
);

$tenantProviderContent = file_get_contents(__DIR__ . '/../app/Core/Classes/TenantDataProvider.php');
assert_test(
    str_contains($tenantProviderContent, "SeoSchemaService::buildLocalBusinessSchema"),
    "TenantDataProvider uses SeoSchemaService::buildLocalBusinessSchema"
);
assert_test(
    str_contains($tenantProviderContent, "\$data['seo_json_ld'] = \$schema;"),
    "TenantDataProvider exposes seo_json_ld to view context"
);

$ecomControllerContent = file_get_contents(__DIR__ . '/../app/Controllers/Public/PublicECommerceController.php');
assert_test(
    str_contains($ecomControllerContent, "SeoSchemaService::buildServiceSchema"),
    "PublicECommerceController::serviceDetailView uses SeoSchemaService::buildServiceSchema"
);

// -------------------------------------------------------------
// Test 7: PublicLegalController & DSA Report Validation Logic
// -------------------------------------------------------------
echo "\n7. Testing PublicLegalController DSA Submission Validation...\n";

$legalControllerContent = file_get_contents(__DIR__ . '/../app/Controllers/Public/PublicLegalController.php');

assert_test(
    str_contains($legalControllerContent, "public function reportContentView(): void"),
    "PublicLegalController defines reportContentView method"
);

assert_test(
    str_contains($legalControllerContent, "public function submitReportContent(): void"),
    "PublicLegalController defines submitReportContent method"
);

assert_test(
    str_contains($legalControllerContent, "Security::verifyCsrfToken"),
    "submitReportContent validates CSRF token"
);

assert_test(
    str_contains($legalControllerContent, "INSERT INTO dsa_reports") &&
    str_contains($legalControllerContent, "\$good_faith"),
    "submitReportContent requires good_faith and inserts into dsa_reports"
);

$apiReportContent = file_get_contents(__DIR__ . '/../app/Controllers/Api/ApiReportController.php');
assert_test(
    str_contains($apiReportContent, "target_url") &&
    str_contains($apiReportContent, "\$target_id <= 0 && empty(\$target_url) && \$target_type !== 'general'"),
    "ApiReportController supports general content and target_url with target_id = 0"
);

$migration0054Content = file_get_contents(__DIR__ . '/../app/Core/Migrations/0054_phase_b_compliance_and_seo.php');
assert_test(
    str_contains($migration0054Content, "ALTER TABLE `user_legal_acceptances` ADD COLUMN `order_id`") &&
    str_contains($migration0054Content, "ALTER TABLE `dsa_reports` ADD COLUMN `target_url`") &&
    str_contains($migration0054Content, "ALTER TABLE `dsa_reports` MODIFY COLUMN `target_id` INT NOT NULL DEFAULT 0"),
    "Migration 0054 provides schema upgrades for legal acceptance, DSA target_url, and target_id default"
);

// -------------------------------------------------------------
// Test 8: Deep Slovak Diacritics Resolution in SeoSchemaService
// -------------------------------------------------------------
echo "\n8. Testing Slovak Diacritics Category Resolution in SeoSchemaService...\n";

assert_test(
    \App\Services\SeoSchemaService::resolveBusinessType('Kaderníctvo') === 'HairSalon',
    "Accented 'Kaderníctvo' resolves to 'HairSalon'"
);
assert_test(
    \App\Services\SeoSchemaService::resolveBusinessType('Masáže') === 'DaySpa',
    "Accented 'Masáže' resolves to 'DaySpa'"
);
assert_test(
    \App\Services\SeoSchemaService::resolveBusinessType('Stomatológia') === 'Dentist',
    "Accented 'Stomatológia' resolves to 'Dentist'"
);
assert_test(
    \App\Services\SeoSchemaService::resolveBusinessType('Zubár') === 'Dentist',
    "Accented 'Zubár' resolves to 'Dentist'"
);
assert_test(
    \App\Services\SeoSchemaService::resolveBusinessType('Veterinár') === 'VeterinaryCare',
    "Accented 'Veterinár' resolves to 'VeterinaryCare'"
);
assert_test(
    \App\Services\SeoSchemaService::resolveBusinessType('Pneuservis') === 'AutoRepair',
    "Accented 'Pneuservis' resolves to 'AutoRepair'"
);
assert_test(
    \App\Services\SeoSchemaService::resolveBusinessType('Neexistujúca Kategória') === 'LocalBusiness',
    "Unknown category safely falls back to 'LocalBusiness'"
);

// -------------------------------------------------------------
// Test 9: Absolute Image URLs & Single Price Formatting
// -------------------------------------------------------------
echo "\n9. Testing Absolute Image URLs & PriceRange Formatting...\n";

$relImg = \App\Services\SeoSchemaService::toAbsoluteUrl('/assets/images/placeholders/service.jpg', 'https://salon.lavdin.sk');
assert_test(
    $relImg === 'https://salon.lavdin.sk/assets/images/placeholders/service.jpg',
    "toAbsoluteUrl converts relative image path to absolute URL"
);

$absImg = \App\Services\SeoSchemaService::toAbsoluteUrl('https://cdn.example.com/photo.jpg', 'https://salon.lavdin.sk');
assert_test(
    $absImg === 'https://cdn.example.com/photo.jpg',
    "toAbsoluteUrl preserves already-absolute URLs"
);

$emptyImg = \App\Services\SeoSchemaService::toAbsoluteUrl('', 'https://salon.lavdin.sk');
assert_test(
    $emptyImg === 'https://salon.lavdin.sk/assets/images/placeholders/service.jpg',
    "toAbsoluteUrl falls back to placeholder for empty input"
);

// Single price company schema test
$singlePriceCompany = $sampleCompany;
$singlePriceServices = [
    [
        'id' => 201,
        'name' => 'Štandardný strih',
        'price' => 30.00,
        'description' => 'Pánsky strih strojčekom a nožnicami.',
        'is_active' => 1
    ]
];
$singlePriceSchema = \App\Services\SeoSchemaService::buildLocalBusinessSchema(
    $singlePriceCompany,
    $singlePriceServices
);
assert_test(
    $singlePriceSchema['priceRange'] === '€30',
    "Single price produces '€30' instead of '€30 - €30'"
);

// Test empty address omission
$noZipCompany = $sampleCompany;
unset($noZipCompany['zip'], $noZipCompany['postal_code']);
$noZipSchema = \App\Services\SeoSchemaService::buildLocalBusinessSchema($noZipCompany);
assert_test(
    !isset($noZipSchema['address']['postalCode']),
    "Address schema cleanly omits postalCode when company has no postal code"
);

// -------------------------------------------------------------
// Test 10: Community Rules Modal Registration & lavdin_forum.js Verification
// -------------------------------------------------------------
echo "\n10. Testing Community Rules Modal Registration & Forum JS Fixes...\n";

$modalViewContent = file_get_contents(__DIR__ . '/../app/Views/Modals/global/community_rules_modal.php');
assert_test(
    str_contains($modalViewContent, "JsLoader::addScript('page_modals_global_community_rules_modal_v2.js')"),
    "community_rules_modal.php registers page_modals_global_community_rules_modal_v2.js with JsLoader"
);

$forumJsContent = file_get_contents(__DIR__ . '/../assets/js/modules/public/lavdin_forum.js');
assert_test(
    !str_contains($forumJsContent, 'consol('),
    "lavdin_forum.js has 0 instances of corrupted 'consol(' calls"
);
assert_test(
    !str_contains($forumJsContent, '/forum/topic/'),
    "lavdin_forum.js does not contain invalid '/forum/topic/' redirect URL"
);
assert_test(
    str_contains($forumJsContent, '/topic?id='),
    "lavdin_forum.js redirects to valid route '/topic?id='"
);

$modalJsV2Content = file_get_contents(__DIR__ . '/../assets/js/modules/pages/page_modals_global_community_rules_modal_v2.js');
assert_test(
    str_contains($modalJsV2Content, "window.promptCommunityRules") &&
    str_contains($modalJsV2Content, "bootstrap.Modal.getOrCreateInstance"),
    "Modal JS v2 defines window.promptCommunityRules and uses getOrCreateInstance"
);

// -------------------------------------------------------------
// Test 11: DSA Body Parsing & GDPR CSS Flag Verification
// -------------------------------------------------------------
echo "\n11. Testing DSA Body Parsing & GDPR CSS Flags...\n";

assert_test(
    str_contains($legalControllerContent, "\$isJsonBody = isset(\$_SERVER['CONTENT_TYPE'])") &&
    str_contains($legalControllerContent, "\$wantsJson = \$isJsonBody ||"),
    "PublicLegalController separates input parsing (\$isJsonBody) from response negotiation (\$wantsJson)"
);

assert_test(
    substr_count($legalControllerContent, "\$is_gdpr_page = true;") >= 4,
    "PublicLegalController sets \$is_gdpr_page = true across index, document, and report views"
);

$footerContent = file_get_contents(__DIR__ . '/../app/Views/Layout/core/footer.php');
assert_test(
    str_contains($footerContent, "'https://' . (defined("),
    "footer.php tenant branding URL wraps ternary in parentheses to prevent operator precedence bug"
);

// -------------------------------------------------------------
// Test 12: LegalAcceptanceService Error Resilience
// -------------------------------------------------------------
echo "\n12. Testing LegalAcceptanceService Error Resilience...\n";

// hasAccepted should return false gracefully if user ID is null/0 without DB access
assert_test(
    \App\Services\LegalAcceptanceService::hasAccepted(null, 'community') === false,
    "hasAccepted returns false for null user ID"
);
assert_test(
    \App\Services\LegalAcceptanceService::hasAccepted(0, 'community') === false,
    "hasAccepted returns false for 0 user ID"
);
assert_test(
    \App\Services\LegalAcceptanceService::hasAccepted(1, 'nonexistent_document_xyz') === false,
    "hasAccepted returns false for unknown document"
);

// hasAcceptedOrder should return false gracefully for invalid order ID
assert_test(
    \App\Services\LegalAcceptanceService::hasAcceptedOrder(0) === false,
    "hasAcceptedOrder returns false for 0 order ID"
);

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
