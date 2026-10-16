<?php

declare(strict_types=1);

/**
 * Lavdin.sk - Local Services & Appointment Booking Platform
 *
 * Architecture Role: Structured Data & Schema.org JSON-LD Generator Service
 * Subsystem: Services / SEO
 *
 * Responsibilities:
 * - Generates Schema.org compliant JSON-LD structured data graph for search engines (Google, Bing).
 * - Maps local Slovak service categories (e.g. kaderníctvo, masáže, zubár) to specific Schema.org LocalBusiness subtypes.
 * - Constructs rich schemas for LocalBusiness profile pages, individual services (Service / Offer), opening hours, and ratings.
 * - Normalizes local media URLs into absolute canonical URIs using the tenant subdomain or main platform domain.
 * - Emits safe <script type="application/ld+json"> HTML tags for embedding directly into layout/view heads.
 *
 * Callers / Consumers:
 * - Tenant landing and profile controllers (`App\Controllers\CompanyProfileController`, `App\Controllers\TenantController`)
 * - Service catalog and detail views (`App\Controllers\ServiceController`)
 * - Global booking page views
 *
 * Dependencies:
 * - `App\Models\Media`: Resolves public URLs for company banners and service thumbnails.
 *
 * @package App\Services
 */

namespace App\Services;

use App\Models\Media;

use function defined;

/**
 * Class SeoSchemaService
 *
 * Static utility service providing schema builder functions for rich snippets,
 * structured JSON-LD data graphs, diacritics stripping, and Schema.org type resolution.
 */
class SeoSchemaService
{
    /**
     * Category to Schema.org LocalBusiness sub-type mapping
     */
    /**
     * Category to Schema.org LocalBusiness sub-type mapping
     */
    private const array CATEGORY_TYPE_MAP = [
        // Hair & Beauty
        'kadernictvo' => 'HairSalon',
        'kadernik' => 'HairSalon',
        'kadernicka' => 'HairSalon',
        'barber' => 'HairSalon',
        'holic' => 'HairSalon',
        'holicstvo' => 'HairSalon',
        'kozmetika' => 'BeautySalon',
        'kozmeticky salon' => 'BeautySalon',
        'nechty' => 'NailSalon',
        'manikura' => 'NailSalon',
        'pedikura' => 'NailSalon',
        'masaze' => 'DaySpa',
        'masaz' => 'DaySpa',
        'wellness' => 'DaySpa',
        'spa' => 'DaySpa',
        // Health & Fitness
        'fitness' => 'ExerciseGym',
        'fitko' => 'ExerciseGym',
        'posilnovna' => 'ExerciseGym',
        'osobny trener' => 'ExerciseGym',
        'joga' => 'ExerciseGym',
        'pilates' => 'ExerciseGym',
        // Automotive
        'auto' => 'AutoRepair',
        'autoservis' => 'AutoRepair',
        'pneuservis' => 'AutoRepair',
        'autoumyvaren' => 'AutoWash',
        // Medical & Dental
        'stomatologia' => 'Dentist',
        'zubar' => 'Dentist',
        'zubna ambulancia' => 'Dentist',
        'zdravie' => 'MedicalBusiness',
        'lekar' => 'MedicalBusiness',
        'ambulancia' => 'MedicalBusiness',
        'fyzioterapia' => 'MedicalBusiness',
        'optika' => 'Optician',
        'veterinar' => 'VeterinaryCare',
        'veterinarna ambulancia' => 'VeterinaryCare',
    ];

    /**
     * Strip Slovak diacritics for category matching.
     *
     * Transliterates accented Slovak characters (lowercase and uppercase) to their ASCII equivalents
     * to facilitate diacritic-insensitive slug and category map lookups.
     *
     * @param string $string Raw string containing Slovak diacritics.
     * @return string ASCII normalized string.
     */
    public static function removeDiacritics(string $string): string
    {
        // Direct character substitution map for all Slovak accented vowels and consonants
        $trans = [
            'á' => 'a', 'ä' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'í' => 'i',
            'ĺ' => 'l', 'ľ' => 'l', 'ň' => 'n', 'ó' => 'o', 'ô' => 'o', 'ŕ' => 'r',
            'š' => 's', 'ť' => 't', 'ú' => 'u', 'ý' => 'y', 'ž' => 'z',
            'Á' => 'a', 'Ä' => 'a', 'Č' => 'c', 'Ď' => 'd', 'É' => 'e', 'Í' => 'i',
            'Ĺ' => 'l', 'Ľ' => 'l', 'Ň' => 'n', 'Ó' => 'o', 'Ô' => 'o', 'Ŕ' => 'r',
            'Š' => 's', 'Ť' => 't', 'Ú' => 'u', 'Ý' => 'y', 'Ž' => 'z',
        ];
        return strtr($string, $trans);
    }

    /**
     * Resolve specific Schema.org LocalBusiness type based on category slug or keyword.
     *
     * Lookups are performed in the following order:
     * 1. Direct lowercase match in CATEGORY_TYPE_MAP.
     * 2. Diacritic-stripped lowercase match in CATEGORY_TYPE_MAP.
     * 3. Fallback to generic Schema.org type 'LocalBusiness'.
     *
     * @param string|null $category Category name or slug from company metadata.
     * @return string Valid Schema.org LocalBusiness sub-type (e.g. 'HairSalon', 'Dentist', 'LocalBusiness').
     */
    public static function resolveBusinessType(?string $category): string
    {
        if (empty($category)) {
            return 'LocalBusiness';
        }
        // Normalize to lowercase trimmed slug
        $slug = mb_strtolower(trim($category));
        if (isset(self::CATEGORY_TYPE_MAP[$slug])) {
            return self::CATEGORY_TYPE_MAP[$slug];
        }
        // Fall back to transliterated search without diacritics
        $normalized = self::removeDiacritics($slug);
        return self::CATEGORY_TYPE_MAP[$normalized] ?? 'LocalBusiness';
    }

    /**
     * Normalize URL to be absolute with canonical domain and fallback placeholder.
     *
     * If the input URL is empty or null, a standard placeholder image URL is returned.
     * If already starting with http:// or https://, it is returned intact.
     * Otherwise, prepends the base URL ensuring proper slash handling.
     *
     * @param string|null $url Relative or absolute URL, or null.
     * @param string $baseUrl Base URL of the tenant or platform.
     * @return string Full absolute URL.
     */
    public static function toAbsoluteUrl(?string $url, string $baseUrl): string
    {
        if (empty($url)) {
            // Default placeholder image for missing media assets
            return rtrim($baseUrl, '/') . '/assets/images/placeholders/service.jpg';
        }
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }
        // Combine base URL and normalized relative path
        return rtrim($baseUrl, '/') . '/' . ltrim($url, '/');
    }

    /**
     * Build AggregateRating schema element for Schema.org JSON-LD.
     *
     * Returns null if either rating value or review count is zero/negative,
     * preventing Google Rich Snippet parsing errors due to invalid zero-count ratings.
     *
     * @param float $ratingValue Average rating score (e.g. 4.8).
     * @param int $reviewCount Total number of published reviews.
     * @param float $bestRating Maximum possible rating score (default 5.0).
     * @param float $worstRating Minimum possible rating score (default 1.0).
     * @return array<string, mixed>|null Structured AggregateRating node or null if not applicable.
     */
    public static function buildAggregateRatingSchema(
        float $ratingValue,
        int $reviewCount,
        float $bestRating = 5.0,
        float $worstRating = 1.0
    ): ?array {
        // Suppress schema generation if no valid ratings exist to avoid search engine warnings
        if ($ratingValue <= 0 || $reviewCount <= 0) {
            return null;
        }

        return [
            '@type' => 'AggregateRating',
            'ratingValue' => (float)round($ratingValue, 1),
            'reviewCount' => (int)max(1, $reviewCount),
            'bestRating' => (string)$bestRating,
            'worstRating' => (string)$worstRating
        ];
    }

    /**
     * Build full LocalBusiness JSON-LD schema for tenant profile pages.
     * Includes LocalBusiness, Address, OpeningHours, AggregateRating, and OfferCatalog of Services.
     *
     * Structured data includes:
     * - Business identity: Name, category-derived Schema.org type, canonical URL, banner image, hero description.
     * - PostalAddress: Street, city, postal code, and country (SK).
     * - OpeningHoursSpecification: Formatted opening and closing times per weekday.
     * - AggregateRating: Review count and average score (if available).
     * - OfferCatalog: Active service offers with individual prices, currency (EUR), and service provider details.
     * - Price range: Min-max price span or standard '€€' indicator.
     *
     * @param array<string, mixed> $company Company profile record from database.
     * @param list<array<string, mixed>> $services List of service records offered by the company.
     * @param list<array<string, mixed>> $hours List of weekly operating hour records.
     * @param array<string, mixed>|null $rating Optional override array with 'rating' and 'count' keys.
     * @return array<string, mixed> Schema.org LocalBusiness structured data tree.
     */
    public static function buildLocalBusinessSchema(
        array $company,
        array $services = [],
        array $hours = [],
        ?array $rating = null
    ): array {
        // Construct canonical tenant domain or fallback platform URL
        $subdomain = trim((string)($company['subdomain'] ?? ''));
        $appDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $companyUrl = !empty($subdomain)
            ? "https://$subdomain.$appDomain"
            : "https://$appDomain";

        // Resolve absolute banner image URL
        $rawBanner = Media::getCompanyUrl(
            $company['banner_image'] ?? $company['main_image'] ?? '',
            '/assets/images/placeholders/service.jpg'
        );
        $bannerImage = self::toAbsoluteUrl($rawBanner, $companyUrl);

        // Determine specific Schema.org LocalBusiness subtype (e.g. HairSalon, Dentist)
        $businessType = self::resolveBusinessType($company['category'] ?? null);

        // Clean plain text description for schema compliance
        $description = trim(strip_tags((string)(
            $company['hero_description'] ?? $company['about_text'] ?? $company['description'] ?? ''
        )));

        // Construct standard Slovak PostalAddress structure
        $address = [
            '@type' => 'PostalAddress',
            'addressCountry' => 'SK'
        ];
        $street = trim((string)($company['street'] ?? $company['address'] ?? ''));
        if ($street !== '') {
            $address['streetAddress'] = $street;
        }
        $city = trim((string)($company['city'] ?? ''));
        if ($city !== '') {
            $address['addressLocality'] = $city;
        }
        $zip = trim((string)($company['zip'] ?? $company['postal_code'] ?? ''));
        if ($zip !== '') {
            $address['postalCode'] = $zip;
        }

        // Base LocalBusiness root node
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => $businessType,
            'name' => (string)($company['name'] ?? 'Prehľad'),
            'url' => $companyUrl,
            'image' => $bannerImage,
            'description' => $description,
            'address' => $address
        ];

        // Attach telephone if configured
        $phone = trim((string)($company['contact_phone'] ?? $company['phone'] ?? ''));
        if ($phone !== '') {
            $schema['telephone'] = $phone;
        }

        // Attach contact email if configured
        $email = trim((string)($company['contact_email'] ?? $company['email'] ?? ''));
        if ($email !== '') {
            $schema['email'] = $email;
        }

        // Format opening hours specifications according to Schema.org standards
        // Opening hours
        if (!empty($hours)) {
            $dayMap = [
                1 => 'Monday',
                2 => 'Tuesday',
                3 => 'Wednesday',
                4 => 'Thursday',
                5 => 'Friday',
                6 => 'Saturday',
                7 => 'Sunday',
                0 => 'Sunday'
            ];
            $openingHoursSpecs = [];
            foreach ($hours as $h) {
                $dow = isset($h['day_of_week']) ? (int)$h['day_of_week'] : null;
                if ($dow !== null && isset($dayMap[$dow]) && empty($h['is_closed'])) {
                    $opens = !empty($h['open_time']) ? substr((string)$h['open_time'], 0, 5) : '';
                    $closes = !empty($h['close_time']) ? substr((string)$h['close_time'], 0, 5) : '';
                    if ($opens !== '' && $closes !== '') {
                        $openingHoursSpecs[] = [
                            '@type' => 'OpeningHoursSpecification',
                            'dayOfWeek' => $dayMap[$dow],
                            'opens' => $opens,
                            'closes' => $closes
                        ];
                    }
                }
            }
            if (!empty($openingHoursSpecs)) {
                $schema['openingHoursSpecification'] = $openingHoursSpecs;
            }
        }

        // Aggregate customer rating if reviews exist
        // Aggregate Rating
        $rValue = isset($rating['rating']) ? (float)$rating['rating'] : (float)($company['hero_rating'] ?? 0);
        $rCount = isset($rating['count']) ? (int)$rating['count'] : (int)($company['hero_reviews_count'] ?? 0);
        $aggRating = self::buildAggregateRatingSchema($rValue, $rCount);
        if ($aggRating !== null) {
            $schema['aggregateRating'] = $aggRating;
        }

        // Build OfferCatalog encompassing all active public services
        // OfferCatalog of Services
        if (!empty($services)) {
            $offers = [];
            $prices = [];
            foreach ($services as $svc) {
                if (!isset($svc['is_active']) || $svc['is_active']) {
                    $sId = (int)($svc['id'] ?? 0);
                    $sName = (string)($svc['name'] ?? '');
                    $sPrice = isset($svc['price']) ? (float)$svc['price'] : 0.0;
                    if ($sPrice > 0) {
                        $prices[] = $sPrice;
                    }
                    $sUrl = "$companyUrl/sluzba/$sId";
                    $sDesc = trim(strip_tags((string)($svc['description'] ?? '')));

                    $offerItem = [
                        '@type' => 'Offer',
                        'price' => $sPrice,
                        'priceCurrency' => 'EUR',
                        'availability' => 'https://schema.org/InStock',
                        'url' => $sUrl,
                        'itemOffered' => [
                            '@type' => 'Service',
                            'name' => $sName,
                            'description' => $sDesc,
                            'provider' => [
                                '@type' => 'LocalBusiness',
                                'name' => (string)($company['name'] ?? '')
                            ]
                        ]
                    ];
                    $offers[] = $offerItem;
                }
            }

            if (!empty($offers)) {
                $schema['hasOfferCatalog'] = [
                    '@type' => 'OfferCatalog',
                    'name' => 'Služby a cenník',
                    'itemListElement' => $offers
                ];
            }

            // Calculate overall price range for the business snippet
            if (!empty($prices)) {
                $minPrice = min($prices);
                $maxPrice = max($prices);
                $schema['priceRange'] = ($minPrice === $maxPrice) ? "€{$minPrice}" : "€{$minPrice} - €{$maxPrice}";
            } else {
                $schema['priceRange'] = '€€';
            }
        } else {
            $schema['priceRange'] = '€€';
        }

        return $schema;
    }

    /**
     * Build rich Service JSON-LD schema for single service detail pages.
     *
     * Generates structured data for a specific service including:
     * - Service details: Name, description, image, and canonical URL.
     * - Provider: Parent business profile (name, resolved category type, address, phone).
     * - Offer: Service price, currency (EUR), availability status, and direct booking URL.
     * - AggregateRating: Inherited company review rating for rich snippet stars.
     *
     * @param array<string, mixed> $service Service record from database.
     * @param array<string, mixed> $company Company profile record.
     * @param array<string, mixed>|null $rating Optional review statistics override.
     * @return array<string, mixed> Schema.org Service structured data tree.
     */
    public static function buildServiceSchema(
        array $service,
        array $company,
        ?array $rating = null
    ): array {
        // Construct canonical tenant domain or fallback platform URL
        $subdomain = trim((string)($company['subdomain'] ?? ''));
        $appDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $companyUrl = !empty($subdomain)
            ? "https://$subdomain.$appDomain"
            : "https://$appDomain";

        $serviceId = (int)($service['id'] ?? 0);
        $serviceUrl = "$companyUrl/sluzba/$serviceId";

        // Plain text fallback description if service description is omitted
        $serviceName = (string)($service['name'] ?? '');
        $serviceDesc = !empty($service['description'])
            ? mb_substr(strip_tags((string)$service['description']), 0, 300)
            : "Rezervujte si $serviceName v salóne " . ($company['name'] ?? '') . '.';

        // Resolve absolute service thumbnail or fallback company banner
        $rawServiceImage = Media::getCompanyUrl(
            !empty($service['image']) ? $service['image'] : ($company['banner_image'] ?? ''),
            '/assets/images/placeholders/service.jpg'
        );
        $serviceImage = self::toAbsoluteUrl($rawServiceImage, $companyUrl);

        // Build deep link directly to the booking funnel for this service
        $bookingUrl = !empty($subdomain)
            ? "https://$subdomain.$appDomain/booking?service=$serviceId"
            : "https://$appDomain/booking?company=" . ($company['id'] ?? '') . '&service=' . $serviceId;

        $providerBusinessType = self::resolveBusinessType($company['category'] ?? null);

        $rawCompanyImage = Media::getCompanyUrl($company['banner_image'] ?? '', '/assets/images/placeholders/service.jpg');
        $companyImage = self::toAbsoluteUrl($rawCompanyImage, $companyUrl);

        // Service provider entity details
        $provider = [
            '@type' => $providerBusinessType,
            'name' => (string)($company['name'] ?? 'Lavdin'),
            'url' => $companyUrl,
            'image' => $companyImage
        ];

        $phone = trim((string)($company['contact_phone'] ?? $company['phone'] ?? ''));
        if ($phone !== '') {
            $provider['telephone'] = $phone;
        }

        // Provider address specification
        $address = [
            '@type' => 'PostalAddress',
            'addressCountry' => 'SK'
        ];
        $street = trim((string)($company['street'] ?? $company['address'] ?? ''));
        if ($street !== '') {
            $address['streetAddress'] = $street;
        }
        $city = trim((string)($company['city'] ?? ''));
        if ($city !== '') {
            $address['addressLocality'] = $city;
        }
        $zip = trim((string)($company['zip'] ?? $company['postal_code'] ?? ''));
        if ($zip !== '') {
            $address['postalCode'] = $zip;
        }
        $provider['address'] = $address;

        // Service root schema definition
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $serviceName,
            'description' => $serviceDesc,
            'image' => $serviceImage,
            'url' => $serviceUrl,
            'provider' => $provider
        ];

        // Attached commercial offer
        // Offers
        $price = isset($service['price']) ? (float)$service['price'] : 0.0;
        $schema['offers'] = [
            '@type' => 'Offer',
            'price' => $price,
            'priceCurrency' => 'EUR',
            'availability' => 'https://schema.org/InStock',
            'url' => $bookingUrl
        ];

        // Aggregate customer rating if available
        // AggregateRating
        $rValue = isset($rating['rating']) ? (float)$rating['rating'] : (float)($company['hero_rating'] ?? 0);
        $rCount = isset($rating['count']) ? (int)$rating['count'] : (int)($company['hero_reviews_count'] ?? 0);
        $aggRating = self::buildAggregateRatingSchema($rValue, $rCount);
        if ($aggRating !== null) {
            $schema['aggregateRating'] = $aggRating;
        }

        return $schema;
    }

    /**
     * Helper to render raw HTML <script type="application/ld+json"> tag.
     *
     * Serializes the schema array to JSON with UNESCAPED_UNICODE and UNESCAPED_SLASHES flags
     * for clean readability and crawlability, wrapping it inside a script element with optional attributes.
     *
     * @param array<string, mixed> $schema Structured data array to encode.
     * @param string $armor Optional additional HTML attributes for the script tag (e.g. nonce).
     * @return string Fully formed HTML script tag containing the JSON-LD payload.
     */
    public static function renderJsonLdTag(array $schema, string $armor = ''): string
    {
        // Encode JSON preserving UTF-8 Slovak characters and unescaped slashes
        $json = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $armorAttr = $armor !== '' ? " $armor" : '';
        return "<script type=\"application/ld+json\"{$armorAttr}>\n{$json}\n</script>\n";
    }
}
