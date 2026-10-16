<?php

declare(strict_types=1);

namespace App\Core\Classes;

use function strlen;

/**
 * Constructs complex parameterized SQL search queries for companies, services, and catalogs.
 *
 * Handles full-text search matching, soundex fuzzy matching, geographical bounding-box
 * distance calculations, category filters, and plan ranking weight multipliers.
 */
class SearchQueryBuilder
{
    private array $cFilters = [];
    private array $cParams = [];
    private string $cDistance = "NULL";

    // Query state
    private string $q = '';
    private array $expanded = [];

    private string $city = 'any';
    private int $radius = 50;
    private string $category = 'any';
    private string $subcategory = '';
    private ?float $user_lat = null;
    private ?float $user_lng = null;
    private float $min_rating = 0.0;
    private string $type = 'all';
    private bool $open_now = false;
    private bool $is_verified = false;
    private bool $online_booking = false;
    private bool $loose_mode = false;

    /**
     * Enables or disables wildcard loose search mode.
     *
     * @param bool $loose True to enable loose wildcard matching
     * @return self Fluent builder instance
     */
    public function setLooseMode(bool $loose): self
    {
        $this->loose_mode = $loose;
        return $this;
    }

    /**
     * Initializes default active subscription status and verified owner filters.
     */
    public function __construct()
    {
        // Initial setup for default filters
        $this->cFilters[] = "(c.subscription_status IS NULL OR c.subscription_status NOT IN ('suspended', 'canceled', 'cancelled', 'past_due', 'unpaid'))";
        $this->cFilters[] = "(c.subscription_status != 'trial' OR c.trial_ends_at IS NULL OR c.trial_ends_at > NOW())";
        // Only show companies whose owners have activated their accounts (or companies with no owner assigned yet)
        $this->cFilters[] = "(c.owner_id IS NULL OR c.owner_id IN (SELECT id FROM users WHERE last_active IS NOT NULL))";
    }

    /**
     * Sets user query string and synonym expansions.
     *
     * @param string $q Main user search text
     * @param array<int, string> $expanded Synonyms and related category keywords
     * @return self Fluent builder instance
     */
    public function setKeywords(string $q, array $expanded = []): self
    {
        $this->q = trim($q);
        $this->expanded = $expanded;
        return $this;
    }

    /**
     * Configures geographic location parameters for proximity radius filtering.
     *
     * @param string $city City name or 'any'/'near'
     * @param int $radius Search radius in kilometers
     * @param float|null $lat Latitude of search origin
     * @param float|null $lng Longitude of search origin
     * @return self Fluent builder instance
     */
    public function setLocation(string $city, int $radius, ?float $lat, ?float $lng): self
    {
        $this->city = trim($city);
        $this->radius = $radius;
        $this->user_lat = $lat;
        $this->user_lng = $lng;
        return $this;
    }

    /**
     * Sets primary and subcategory business category filters.
     *
     * @param string $category Primary category name or 'any'
     * @param string $subcategory Subcategory name or empty string
     * @return self Fluent builder instance
     */
    public function setCategory(string $category, string $subcategory = ''): self
    {
        $this->category = trim($category);
        $this->subcategory = trim($subcategory);
        return $this;
    }

    /**
     * Sets secondary operational and attribute filters.
     *
     * @param float $min_rating Minimum customer review rating threshold
     * @param string $type Entity type filter ('all', 'products', 'courses', 'services')
     * @param bool $open_now Filter to businesses open at current hour
     * @param bool $is_verified Filter to platform verified businesses
     * @param bool $online_booking Filter to businesses offering online booking
     * @return self Fluent builder instance
     */
    public function setFilters(float $min_rating, string $type, bool $open_now, bool $is_verified, bool $online_booking): self
    {
        $this->min_rating = $min_rating;
        $this->type = $type;
        $this->open_now = $open_now;
        $this->is_verified = $is_verified;
        $this->online_booking = $online_booking;
        return $this;
    }

    /**
     * Compiles all configured filter components into internal SQL clauses and parameters.
     *
     * @return self Fluent builder instance
     */
    public function build(): self
    {
        $this->buildDistanceFields();
        $this->buildKeywordFilters();
        $this->buildCategoryFilters();
        $this->buildLocationFilters();
        $this->buildExtraFilters();
        return $this;
    }

    /**
     * Builds Haversine distance spherical formula expression using coordinate inputs.
     *
     * @return void
     */
    private function buildDistanceFields(): void
    {
        if ($this->user_lat !== null && $this->user_lng !== null) {
            $latF = number_format((float) $this->user_lat, 8, '.', '');
            $lngF = number_format((float) $this->user_lng, 8, '.', '');
            $this->cDistance = "(6371 * acos(cos(radians($latF)) * cos(radians(c.lat)) * cos(radians(c.lng) - radians($lngF)) + sin(radians($latF)) * sin(radians(c.lat))))";
        }
    }

    /**
     * Assembles full-text boolean MATCH, LIKE substrings, and SOUNDEX phonetic filter clauses.
     *
     * @return void
     */
    private function buildKeywordFilters(): void
    {
        if (empty($this->q) && empty($this->expanded)) {
            return;
        }

        $kwFilters = [];

        // 1. Main Search Query (AND condition: all words required)
        if (!empty($this->q)) {
            $rawKeywords = array_filter(array_map('trim', explode(' ', $this->q)));
            $normalizedKeywords = [];
            foreach ($rawKeywords as $kw) {
                $cleaned = trim((string) preg_replace('/[+\-><()~*"@]/', '', $kw));
                if ($cleaned === '') {
                    continue;
                }
                $kwLower = function_exists('mb_strtolower') ? mb_strtolower($cleaned) : strtolower($cleaned);
                $len = function_exists('mb_strlen') ? mb_strlen($kwLower) : strlen($kwLower);
                $normalizedKeywords[] = ['text' => $kwLower, 'len' => $len];
            }

            $mainKeywords = [];
            $likeParts = [];
            $likeBindValues = [];
            $soundexParts = [];
            $soundexBindValues = [];

            foreach ($normalizedKeywords as $item) {
                $kwLower = $item['text'];
                $len = $item['len'];

                if ($len < 3) {
                    $likeParts[] = "c.name LIKE ?";
                    $likeBindValues[] = "%$kwLower%";
                } else {
                    if ($this->loose_mode) {
                        $mainKeywords[] = "$kwLower*";
                        $likeParts[] = "csi.search_text LIKE ?";
                        $likeBindValues[] = "%$kwLower%";
                    } else {
                        $mainKeywords[] = "+\"$kwLower\"";
                    }
                }

                if ($len >= 4) {
                    $soundexParts[] = "SOUNDEX(c.name) = SOUNDEX(?)";
                    $soundexBindValues[] = $kwLower;
                }
            }

            $conds = [];

            // 1a. Full exact name match
            $conds[] = "c.name LIKE ?";
            $this->cParams[] = "%" . (function_exists('mb_strtolower') ? mb_strtolower($this->q) : strtolower($this->q)) . "%";

            if (!empty($mainKeywords)) {
                $mainMatchStr = implode(' ', $mainKeywords);
                $conds[] = "MATCH(csi.search_text) AGAINST(? IN BOOLEAN MODE)";
                $this->cParams[] = $mainMatchStr;
            }

            if (!empty($soundexParts)) {
                $conds[] = "(" . implode(" OR ", $soundexParts) . ")";
                foreach ($soundexBindValues as $val) {
                    $this->cParams[] = $val;
                }
            }

            if (!empty($likeParts)) {
                foreach ($likeBindValues as $val) {
                    $this->cParams[] = $val;
                }
                $conds[] = "(" . implode(" AND ", $likeParts) . ")";
            }

            if (!empty($conds)) {
                // Combine everything with OR
                $kwFilters[] = "(" . implode(" OR ", $conds) . ")";
            }
        }

        // 2. Expanded Keywords (OR condition: any expanded keyword phrase matches)
        if (!empty($this->expanded)) {
            $expPhrases = [];
            foreach ($this->expanded as $expKw) {
                $expKw = trim((string) preg_replace('/[+\-><()~*"@]/', '', (string) $expKw));
                if ($expKw === '') {
                    continue;
                }
                $expKwLower = function_exists('mb_strtolower') ? mb_strtolower($expKw) : strtolower($expKw);
                $expPhrases[] = "\"$expKwLower\""; // No '+', treating them as OR variants
            }
            if (!empty($expPhrases)) {
                $expMatchStr = implode(' ', $expPhrases);
                $kwFilters[] = "MATCH(csi.search_text) AGAINST(? IN BOOLEAN MODE)";
                $this->cParams[] = $expMatchStr;
            }
        }

        if (!empty($kwFilters)) {
            $this->cFilters[] = "(" . implode(" OR ", $kwFilters) . ")";
        }
    }

    /**
     * Builds SQL conditions for primary business categories and subcategories.
     *
     * @return void
     */
    private function buildCategoryFilters(): void
    {
        $cat_lower = strtolower($this->category);
        if ($cat_lower !== 'any' && $cat_lower !== 'all' && !empty($this->category)) {
            $this->cFilters[] = "(c.category = ? OR c.category_id = (SELECT id FROM business_categories WHERE name = ? AND parent_id IS NULL LIMIT 1))";
            $this->cParams[] = $this->category;
            $this->cParams[] = $this->category;
        }

        if (!empty($this->subcategory)) {
            $this->cFilters[] = "c.subcategory_id = (SELECT id FROM business_categories WHERE name = ? AND parent_id IS NOT NULL LIMIT 1)";
            $this->cParams[] = $this->subcategory;
        }
    }

    /**
     * Builds bounding box and Haversine distance range filter SQL expressions.
     *
     * @return void
     */
    private function buildLocationFilters(): void
    {
        $city_lower = strtolower($this->city);
        if ($city_lower !== 'any' && $city_lower !== 'all' && !empty($this->city)) {
            $escapedCity = addcslashes($this->city, '%_\\');
            $cityLower = function_exists('mb_strtolower') ? mb_strtolower($escapedCity) : strtolower($escapedCity);

            if ($this->user_lat !== null && $this->user_lng !== null) {
                $lat = (float) $this->user_lat;
                $lng = (float) $this->user_lng;
                $radius = (float) $this->radius;

                $latDiff = $radius / 111.045;
                $lngDiff = $radius / (111.045 * cos(deg2rad($lat)));

                $minLat = $lat - $latDiff;
                $maxLat = $lat + $latDiff;
                $minLng = $lng - $lngDiff;
                $maxLng = $lng + $lngDiff;

                $bboxSqlC = "c.lat BETWEEN ? AND ? AND c.lng BETWEEN ? AND ?";
                $bboxParams = [$minLat, $maxLat, $minLng, $maxLng];

                if ($this->city === 'near') {
                    $this->cFilters[] = "c.lat IS NOT NULL AND c.lng IS NOT NULL AND {$bboxSqlC} AND {$this->cDistance} <= ?";
                    $this->cParams = [...$this->cParams, ...$bboxParams, $this->radius];
                } else {
                    $this->cFilters[] = "((c.lat IS NOT NULL AND c.lng IS NOT NULL AND {$bboxSqlC} AND {$this->cDistance} <= ?) OR c.city LIKE ? OR csi.search_text LIKE ?)";
                    $this->cParams = [...$this->cParams, ...$bboxParams, $this->radius, "%{$cityLower}%", "%{$cityLower}%"];
                }
            } elseif ($this->city !== 'near') {
                $this->cFilters[] = "(c.city LIKE ? OR csi.search_text LIKE ?)";
                $this->cParams[] = "%{$cityLower}%";
                $this->cParams[] = "%{$cityLower}%";
            }
        }
    }

    /**
     * Builds ancillary filters for verification badge, opening hours, booking, and products.
     *
     * @return void
     */
    private function buildExtraFilters(): void
    {
        if ($this->is_verified) {
            $this->cFilters[] = "c.is_verified = 1";
        }

        if ($this->open_now) {
            $current_day = (int) date('N');
            $current_time = date('H:i:s');
            $this->cFilters[] = "EXISTS (
                SELECT 1 FROM opening_hours oh 
                WHERE oh.company_id = c.id 
                AND oh.day_of_week = ? 
                AND oh.is_closed = 0 
                AND ? BETWEEN oh.open_time AND oh.close_time
            )";
            $this->cParams[] = $current_day;
            $this->cParams[] = $current_time;
        }

        if ($this->online_booking) {
            $this->cFilters[] = "EXISTS (SELECT 1 FROM employees e WHERE e.company_id = c.id)";
        }

        if ($this->type === 'products') {
            $this->cFilters[] = "EXISTS (SELECT 1 FROM products p WHERE p.company_id = c.id AND p.is_active = 1)";
        } elseif ($this->type === 'courses') {
            $this->cFilters[] = "EXISTS (SELECT 1 FROM knowledges k WHERE k.company_id = c.id)";
        } elseif ($this->type === 'services') {
            // Do not require companies to have a specific service created in the services table
            // This ensures all standard companies show up in the main /sluzby katalog
            // $this->cFilters[] = "EXISTS (SELECT 1 FROM services s WHERE s.company_id = c.id AND s.is_active = 1)";
        }
    }

    /**
     * Generates finalized SQL query string and parameter bindings array.
     *
     * @param string $sort Sort mode ('relevance', 'distance', 'newest', 'alphabetical', 'reviews', 'rating')
     * @param int $limit Result limit count
     * @param int $offset Result offset for pagination
     * @param bool $isCount True to generate a COUNT(*) query instead of SELECT
     * @return array{0: string, 1: array<int, mixed>} Array with [querySql, parameterBindings]
     */
    public function getQuery(string $sort, int $limit, int $offset, bool $isCount = false): array
    {
        if ($isCount) {
            $finalParams = $this->cParams;
            $cSqlCount = "SELECT COALESCE(cp.hero_rating, 0) as rating 
                          FROM companies c
                          LEFT JOIN company_search_index csi ON csi.company_id = c.id
                          LEFT JOIN company_profile cp ON c.id = cp.company_id ";
            if (!empty($this->cFilters)) {
                $cSqlCount .= " WHERE " . implode(" AND ", $this->cFilters);
            }

            $combinedQuery = "SELECT COUNT(*) FROM ($cSqlCount) as combined";
            if ($this->min_rating > 0) {
                $combinedQuery .= " WHERE rating >= " . (float) $this->min_rating;
            }
            return [$combinedQuery, $finalParams];
        }
        $finalParams = $this->cParams;

        $cSql = "SELECT c.id, c.name, cp.contact_address as address, cp.hero_description as description, 
                       cp.about_logo as company_logo, cp.banner_image as hero_image,
                       COALESCE(cp.hero_rating, 0) as rating, 
                       COALESCE(cp.hero_reviews_count, 0) as reviews, 
                       c.subdomain as slug, c.billing_plan, c.subscription_status, c.active_modules,
                       bc.name as category, bsc.name as subcategory, c.city, c.is_verified, c.lat, c.lng, 'company' as result_type, 
                       (c.ranking_score * 
                            CASE 
                                WHEN c.billing_plan = 'ultimate' THEN 2.0
                                WHEN c.billing_plan = 'pro' THEN 1.5
                                WHEN c.billing_plan = 'starter' THEN 1.2
                                ELSE 1.0
                            END
                       ) as ranking_score,
                       0 as relevance, {$this->cDistance} as distance 
                 FROM companies c
                 LEFT JOIN company_search_index csi ON csi.company_id = c.id 
                 LEFT JOIN company_profile cp ON c.id = cp.company_id 
                 LEFT JOIN business_categories bc ON c.category_id = bc.id 
                 LEFT JOIN business_categories bsc ON c.subcategory_id = bsc.id ";

        if (!empty($this->cFilters)) {
            $cSql .= " WHERE " . implode(" AND ", $this->cFilters);
        }

        $combinedQuery = "SELECT * FROM ($cSql) as combined";
        if ($this->min_rating > 0) {
            $combinedQuery .= " WHERE rating >= " . (float) $this->min_rating;
        }

        if ($sort === 'distance' && $this->user_lat !== null) {
            $combinedQuery .= " ORDER BY distance ASC, ranking_score DESC, rating DESC, id DESC";
        } elseif ($sort === 'newest') {
            $combinedQuery .= " ORDER BY id DESC";
        } elseif ($sort === 'alphabetical' || $sort === 'name') {
            $combinedQuery .= " ORDER BY name ASC, id DESC";
        } elseif ($sort === 'reviews') {
            $combinedQuery .= " ORDER BY reviews DESC, ranking_score DESC, id DESC";
        } elseif ($sort === 'rating') {
            $combinedQuery .= " ORDER BY rating DESC, reviews DESC, id DESC";
        } else {
            // Default: 'relevance' (now just fallback to ranking + rating since we use LIKE)
            $combinedQuery .= " ORDER BY ranking_score DESC, rating DESC, reviews DESC, id DESC";
        }

        if ($limit > 0) {
            $combinedQuery .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        }

        return [$combinedQuery, $finalParams];
    }
}
