<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\Database;
use App\Models\Media;

use function defined;
use function is_array;
use function strlen;

require_once __DIR__ . '/SearchQueryBuilder.php';

/**
 * SearchEngine
 * What it does: Acts as the primary interface for searching companies.
 * How it does it: Takes raw search filters (from a request), expands the search query using synonyms, delegates the actual SQL construction to `SearchQueryBuilder`, executes the query, and formats the output into a standardized array.
 */
class SearchEngine
{
    private Database $db;
    private static ?array $cachedCategories = null;

    /**
     * Initializes the search engine and gets the Database singleton instance.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Retrieves business categories and their associated synonyms with file caching.
     *
     * @return array<int, array{name: string, synonyms: string|null}> List of category records
     */
    private function getAllCategories(): array
    {
        if (self::$cachedCategories !== null) {
            return self::$cachedCategories;
        }

        $cache = \App\Core\FileCache::get('search_engine_categories');
        if ($cache !== null && is_array($cache)) {
            self::$cachedCategories = $cache;
            return $cache;
        }

        self::$cachedCategories = $this->db->fetchAll("SELECT name, synonyms FROM business_categories");
        \App\Core\FileCache::set('search_engine_categories', self::$cachedCategories, 600);

        return self::$cachedCategories;
    }

    /**
     * Perform a unified search across companies using SearchQueryBuilder.
     * What it does: Executes the main search logic and returns an array of matched businesses.
     * How it does it:
     * 1. Extracts search parameters from the `$filters` array.
     * 2. If a search query (`$q`) is provided, it queries the `business_categories` table to find synonyms (e.g., if a user searches for "kadernik", it might add "vlasy" to the keywords).
     * 3. Passes the parameters to `SearchQueryBuilder` to generate the complex raw SQL and bound parameters.
     * 4. Executes the query using the `Database` service.
     * 5. Passes the raw SQL results through `formatResults()` for frontend consumption.
     *
     * @param array $filters [q, expanded_keywords, city, radius, category, subcategory, user_lat, user_lng, sort, min_rating, type, open_now, is_verified, online_booking]
     * @param int $limit Max results per page
     * @param int $offset Pagination offset
     * @return array Formatted search results
     */
    public function search(array $filters, int $limit = 30, int $offset = 0): array
    {
        $q = trim($filters['q'] ?? '');
        $expanded_keywords = $filters['expanded_keywords'] ?? [];
        $city = trim($filters['city'] ?? 'any');
        $radius = (int) ($filters['radius'] ?? 50);
        $category = trim($filters['category'] ?? 'any');
        $subcategory = trim($filters['subcategory'] ?? '');

        $user_lat = $filters['user_lat'] ?? null;
        $user_lng = $filters['user_lng'] ?? null;

        $sort = $filters['sort'] ?? 'relevance';
        $min_rating = (float) ($filters['min_rating'] ?? 0.0);

        $type = $filters['type'] ?? 'all'; // all, company
        $open_now = !empty($filters['open_now']);
        $is_verified = !empty($filters['is_verified']);
        $online_booking = !empty($filters['online_booking']);

        if (empty($expanded_keywords) && !empty($q)) {
            $expanded_keywords = $this->expandSynonyms($q);
        }

        $builder = new \App\Core\Classes\SearchQueryBuilder()
            ->setKeywords($q, $expanded_keywords)
            ->setLocation($city, $radius, $user_lat, $user_lng)
            ->setCategory($category, $subcategory)
            ->setFilters($min_rating, $type, $open_now, $is_verified, $online_booking)
            ->build();

        [$query, $params] = $builder->getQuery($sort, $limit, $offset, false);
        $results = $this->db->fetchAll($query, $params);

        // Fallback to loose mode if strict search yields no results
        if (empty($results) && !empty($q)) {
            $builderLoose = new \App\Core\Classes\SearchQueryBuilder()
                ->setKeywords($q, $expanded_keywords)
                ->setLocation($city, $radius, $user_lat, $user_lng)
                ->setCategory($category, $subcategory)
                ->setFilters($min_rating, $type, $open_now, $is_verified, $online_booking)
                ->setLooseMode(true)
                ->build();

            [$queryLoose, $paramsLoose] = $builderLoose->getQuery($sort, $limit, $offset, false);
            $results = $this->db->fetchAll($queryLoose, $paramsLoose);
        }

        return $this->formatResults($results);
    }

    /**
     * Get the total count for pagination based on the same filters.
     * What it does: Counts how many total records match the filters, without actually returning the data (used for pagination numbers).
     * How it does it: Replicates the parameter extraction and synonym expansion from `search()`.
     * Then it tells `SearchQueryBuilder` to generate a `COUNT(*)` query (`$isCount = true`) instead of a full `SELECT`, and executes it.
     */
    public function getTotalCount(array $filters): int
    {
        $q = trim($filters['q'] ?? '');
        $expanded_keywords = $filters['expanded_keywords'] ?? [];
        $city = trim($filters['city'] ?? 'any');
        $radius = (int) ($filters['radius'] ?? 50);
        $category = trim($filters['category'] ?? 'any');
        $subcategory = trim($filters['subcategory'] ?? '');

        $user_lat = $filters['user_lat'] ?? null;
        $user_lng = $filters['user_lng'] ?? null;

        $min_rating = (float) ($filters['min_rating'] ?? 0.0);

        $type = $filters['type'] ?? 'all';
        $open_now = !empty($filters['open_now']);
        $is_verified = !empty($filters['is_verified']);
        $online_booking = !empty($filters['online_booking']);

        if (empty($expanded_keywords) && !empty($q)) {
            $expanded_keywords = $this->expandSynonyms($q);
        }

        $builder = new \App\Core\Classes\SearchQueryBuilder()
            ->setKeywords($q, $expanded_keywords)
            ->setLocation($city, $radius, $user_lat, $user_lng)
            ->setCategory($category, $subcategory)
            ->setFilters($min_rating, $type, $open_now, $is_verified, $online_booking)
            ->build();

        [$query, $params] = $builder->getQuery('relevance', 0, 0, true);
        $count = (int) $this->db->fetchValue($query, $params);

        if ($count === 0 && !empty($q)) {
            $builderLoose = new \App\Core\Classes\SearchQueryBuilder()
                ->setKeywords($q, $expanded_keywords)
                ->setLocation($city, $radius, $user_lat, $user_lng)
                ->setCategory($category, $subcategory)
                ->setFilters($min_rating, $type, $open_now, $is_verified, $online_booking)
                ->setLooseMode(true)
                ->build();
            [$queryLoose, $paramsLoose] = $builderLoose->getQuery('relevance', 0, 0, true);
            $count = (int) $this->db->fetchValue($queryLoose, $paramsLoose);
        }

        return $count;
    }

    /**
     * Expands search keyword query with category names, synonyms, and fuzzy matching.
     *
     * @param string $q Raw user search query string
     * @return array<int, string> List of expanded synonym keywords
     */
    private function expandSynonyms(string $q): array
    {
        if (empty($q)) {
            return [];
        }

        $qLower = function_exists('mb_strtolower') ? mb_strtolower($q) : strtolower($q);
        $expanded = [];

        $removeAccents = function ($string) {
            $string = function_exists('mb_strtolower') ? mb_strtolower($string, 'UTF-8') : strtolower($string);
            return str_replace(
                ['á','ä','č','ď','é','í','ľ','ĺ','ň','ó','ô','ŕ','š','ť','ú','ý','ž'],
                ['a','a','c','d','e','i','l','l','n','o','o','r','s','t','u','y','z'],
                $string
            );
        };

        $qClean = $removeAccents($q);

        $allCategories = $this->getAllCategories();

        foreach ($allCategories as $cat) {
            $catClean = $removeAccents($cat['name']);

            // 1. Direct LIKE match
            if (strpos($catClean, $qClean) !== false) {
                $expanded[] = $cat['name'];
                if (!empty($cat['synonyms'])) {
                    $syns = json_decode($cat['synonyms'], true) ?? array_filter(array_map('trim', explode(',', $cat['synonyms'])));
                    if (is_array($syns)) {
                        $expanded = [...$expanded, ...$syns];
                    }
                }
                continue;
            }

            // 2. Synonyms LIKE match
            $syns = [];
            if (!empty($cat['synonyms'])) {
                $syns = json_decode($cat['synonyms'], true) ?? array_filter(array_map('trim', explode(',', $cat['synonyms'])));
            }

            $synMatch = false;
            if (is_array($syns)) {
                foreach ($syns as $syn) {
                    $synClean = $removeAccents($syn);
                    if (strpos($synClean, $qClean) !== false) {
                        $synMatch = true;
                        break;
                    }
                }
            }

            if ($synMatch) {
                $expanded[] = $cat['name'];
                $expanded = [...$expanded, ...$syns];
            }
        }

        // 3. Fuzzy matching if no exact matches found
        if (empty($expanded)) {
            $words = array_filter(array_map('trim', explode(' ', $qClean)));
            foreach ($allCategories as $cat) {
                $catClean = $removeAccents($cat['name']);

                $syns = [];
                if (!empty($cat['synonyms'])) {
                    $syns = json_decode($cat['synonyms'], true) ?? array_filter(array_map('trim', explode(',', $cat['synonyms'])));
                }

                $matchFound = false;
                foreach ($words as $word) {
                    if (strlen($word) < 4) {
                        continue;
                    }

                    if (levenshtein($word, $catClean) <= 2 || soundex($word) === soundex($catClean)) {
                        $matchFound = true;
                        break;
                    }

                    if (is_array($syns)) {
                        foreach ($syns as $syn) {
                            $synClean = $removeAccents($syn);
                            if (levenshtein($word, $synClean) <= 2 || soundex($word) === soundex($synClean)) {
                                $matchFound = true;
                                break 2;
                            }
                        }
                    }
                }

                if ($matchFound) {
                    $expanded[] = $cat['name'];
                    if (is_array($syns)) {
                        $expanded = [...$expanded, ...$syns];
                    }
                }
            }
        }

        $expanded = array_unique($expanded);
        $final_expanded = [];
        foreach ($expanded as $exp) {
            if ($removeAccents($exp) !== $qClean) {
                $final_expanded[] = $exp;
            }
        }

        return $final_expanded;
    }

    /**
     * Formats raw database rows into a structured API response.
     * What it does: Cleans up the database output, ensuring URLs, image paths, and data types are correct for the frontend.
     * How it does it: Loops through the results, determines the correct profile URL based on `result_type` (subdomain for companies), casts numeric values properly, and resolves media paths using the `Media` helper.
     */
    private function formatResults(array $results): array
    {
        $baseDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $formatted = [];

        foreach ($results as $row) {
            $url = function_exists('company_public_url')
                ? company_public_url($row)
                : ('https://' . $row['slug'] . '.' . $baseDomain);

            $formatted[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'address' => $row['address'] ?? '',
                'subdomain' => $row['slug'],
                'city' => $row['city'],
                'banner_image' => !empty($row['hero_image']) ? Media::getThumbUrl($row['hero_image']) : '',
                'about_logo' => !empty($row['company_logo']) ? Media::getThumbUrl($row['company_logo']) : '',
                'hero_description' => $row['description'] ?? '',
                'result_type' => $row['result_type'],
                'category' => $row['category'] ?? '',
                'ranking_score' => (float) $row['ranking_score'],
                'rating' => (isset($row['reviews']) && (int) $row['reviews'] > 0 && isset($row['rating'])) ? (float) $row['rating'] : 0.0,
                'reviews' => isset($row['reviews']) ? (int) $row['reviews'] : 0,
                'distance_km' => isset($row['distance']) ? round((float) $row['distance'], 1) : null,
                'is_verified' => (int) $row['is_verified'],
                'lat' => $row['lat'] ?? null,
                'lng' => $row['lng'] ?? null,
                'url' => $url
            ];
        }
        return $formatted;
    }
}
