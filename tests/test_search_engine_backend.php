<?php

declare(strict_types=1);

/**
 * Test Suite: Search Engine & Katalog Backend Filters Verification
 * Verifies that all 8 params (q, cat, loc, rating, sort, open, verified, booking)
 * are properly parsed, formatted, and alter the generated SQL query & parameters.
 */

define('IN_LAVDIN', true);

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

echo "=== Test Suite: Search Engine Modal & /katalog Backend Filters ===\n\n";

require_once __DIR__ . '/../app/Core/Classes/SearchQueryBuilder.php';

use App\Core\Classes\SearchQueryBuilder;

// 1. Unfiltered Query Baseline
echo "1. Baseline Unfiltered Query Test...\n";
$baseBuilder = (new SearchQueryBuilder())
    ->setKeywords('', [])
    ->setLocation('', 50, null, null)
    ->setCategory('any', '')
    ->setFilters(0.0, 'all', false, false, false)
    ->build();

[$baseSql, $baseParams] = $baseBuilder->getQuery('relevance', 12, 0);
assertCondition(!empty($baseSql), 'Base SQL query generated successfully');
assertCondition(!str_contains($baseSql, 'rating >='), 'Base query contains no rating filter');
assertCondition(!str_contains($baseSql, 'is_verified = 1'), 'Base query contains no verified filter');
assertCondition(!str_contains($baseSql, 'opening_hours'), 'Base query contains no open_now filter');
assertCondition(!str_contains($baseSql, 'employees e'), 'Base query contains no online_booking filter');
assertCondition(str_contains($baseSql, 'ORDER BY ranking_score DESC'), 'Base query defaults to relevance sorting');
assertCondition(str_contains($baseSql, 'LIMIT 12 OFFSET 0'), 'Base query applies default limit and offset');

// 2. Query param 'q' (Keyword search)
echo "\n2. Testing 'q' (Keywords Search)...\n";
$qBuilder = (new SearchQueryBuilder())
    ->setKeywords('kadernictvo brno', [])
    ->setLocation('', 50, null, null)
    ->setCategory('any', '')
    ->setFilters(0.0, 'all', false, false, false)
    ->build();

[$qSql, $qParams] = $qBuilder->getQuery('relevance', 12, 0);
assertCondition($qSql !== $baseSql, "'q' parameter changes the generated SQL query");
assertCondition(str_contains($qSql, 'c.name LIKE ?'), "'q' parameter adds company name search");
assertCondition(count($qParams) > count($baseParams), "'q' parameter adds bound search parameters");
assertCondition(in_array('%kadernictvo brno%', $qParams, true), "'q' parameter binds full keyword match");

// 3. Query param 'cat' (Category filter)
echo "\n3. Testing 'cat' (Category Filter)...\n";
$catBuilder = (new SearchQueryBuilder())
    ->setKeywords('', [])
    ->setLocation('', 50, null, null)
    ->setCategory('Krása a relax', '')
    ->setFilters(0.0, 'all', false, false, false)
    ->build();

[$catSql, $catParams] = $catBuilder->getQuery('relevance', 12, 0);
assertCondition($catSql !== $baseSql, "'cat' parameter changes the generated SQL query");
assertCondition(str_contains($catSql, 'c.category = ?') || str_contains($catSql, 'business_categories'), "'cat' parameter adds category filtering clause");
assertCondition(in_array('Krása a relax', $catParams, true), "'cat' parameter binds category name");

// Also verify 'all' and empty category safely ignored
$catAllBuilder = (new SearchQueryBuilder())
    ->setCategory('all', '')
    ->build();
[$catAllSql, $catAllParams] = $catAllBuilder->getQuery('relevance', 12, 0);
assertCondition(!str_contains($catAllSql, 'c.category = ?') && !str_contains($catAllSql, 'c.category_id = (SELECT'), "cat='all' safely ignored without adding category filter condition");

// 4. Query param 'loc' (City/Location filter)
echo "\n4. Testing 'loc' (Location Filter)...\n";
$locBuilder = (new SearchQueryBuilder())
    ->setKeywords('', [])
    ->setLocation('Bratislava', 50, null, null)
    ->setCategory('any', '')
    ->setFilters(0.0, 'all', false, false, false)
    ->build();

[$locSql, $locParams] = $locBuilder->getQuery('relevance', 12, 0);
assertCondition($locSql !== $baseSql, "'loc' parameter changes the generated SQL query");
assertCondition(str_contains($locSql, 'c.city LIKE ?') || str_contains($locSql, 'csi.search_text LIKE ?'), "'loc' parameter adds location search condition");
assertCondition(in_array('%bratislava%', $locParams, true), "'loc' parameter binds city name case-insensitively");

// 5. Query param 'rating' (Minimum rating filter)
echo "\n5. Testing 'rating' (Minimum Rating Filter)...\n";
$ratingBuilder = (new SearchQueryBuilder())
    ->setFilters(4.5, 'all', false, false, false)
    ->build();

[$ratingSql, $ratingParams] = $ratingBuilder->getQuery('relevance', 12, 0);
assertCondition($ratingSql !== $baseSql, "'rating' parameter changes the generated SQL query");
assertCondition(str_contains($ratingSql, 'WHERE rating >= 4.5'), "'rating' parameter adds rating >= 4.5 condition");

// Rating 0 or 0.0 safely ignored
$ratingZeroBuilder = (new SearchQueryBuilder())
    ->setFilters(0.0, 'all', false, false, false)
    ->build();
[$ratingZeroSql, $ratingZeroParams] = $ratingZeroBuilder->getQuery('relevance', 12, 0);
assertCondition(!str_contains($ratingZeroSql, 'rating >='), "rating=0 safely ignored without adding rating filter");

// 6. Query param 'sort' (Sorting order)
echo "\n6. Testing 'sort' (Sorting Options)...\n";
$sortOptions = [
    'rating' => 'ORDER BY rating DESC',
    'reviews' => 'ORDER BY reviews DESC',
    'name' => 'ORDER BY name ASC',
    'newest' => 'ORDER BY id DESC',
    'relevance' => 'ORDER BY ranking_score DESC'
];

foreach ($sortOptions as $sortKey => $expectedClause) {
    $sb = (new SearchQueryBuilder())->build();
    [$sSql, $sParams] = $sb->getQuery($sortKey, 12, 0);
    assertCondition(str_contains($sSql, $expectedClause), "sort='$sortKey' generates $expectedClause");
}

// Distance sort fallback when lat/lng is null
$distBuilder = (new SearchQueryBuilder())->setLocation('', 50, null, null)->build();
[$distSql, $distParams] = $distBuilder->getQuery('distance', 12, 0);
assertCondition(str_contains($distSql, 'ORDER BY ranking_score DESC'), "sort='distance' without coordinates safely falls back to relevance");

// Distance sort with coordinates
$distGeoBuilder = (new SearchQueryBuilder())->setLocation('near', 50, 48.1486, 17.1077)->build();
[$distGeoSql, $distGeoParams] = $distGeoBuilder->getQuery('distance', 12, 0);
assertCondition(str_contains($distGeoSql, 'ORDER BY distance ASC'), "sort='distance' with coordinates sorts by distance ASC");

// 7. Query param 'open' (Open now filter)
echo "\n7. Testing 'open' (Open Now Filter)...\n";
$openBuilder = (new SearchQueryBuilder())
    ->setFilters(0.0, 'all', true, false, false)
    ->build();

[$openSql, $openParams] = $openBuilder->getQuery('relevance', 12, 0);
assertCondition($openSql !== $baseSql, "'open=now' parameter changes the generated SQL query");
assertCondition(str_contains($openSql, 'opening_hours oh'), "'open=now' adds opening_hours check");
assertCondition(str_contains($openSql, 'oh.is_closed = 0'), "'open=now' checks that venue is not closed today");
assertCondition(count($openParams) >= 2, "'open=now' binds current day of week and current time");

// 8. Query param 'verified' (Verified only filter)
echo "\n8. Testing 'verified' (Verified Only Filter)...\n";
$verBuilder = (new SearchQueryBuilder())
    ->setFilters(0.0, 'all', false, true, false)
    ->build();

[$verSql, $verParams] = $verBuilder->getQuery('relevance', 12, 0);
assertCondition($verSql !== $baseSql, "'verified=1' parameter changes the generated SQL query");
assertCondition(str_contains($verSql, 'c.is_verified = 1'), "'verified=1' adds c.is_verified = 1 condition");

// 9. Query param 'booking' (Online booking filter)
echo "\n9. Testing 'booking' (Online Booking Filter)...\n";
$bookBuilder = (new SearchQueryBuilder())
    ->setFilters(0.0, 'all', false, false, true)
    ->build();

[$bookSql, $bookParams] = $bookBuilder->getQuery('relevance', 12, 0);
assertCondition($bookSql !== $baseSql, "'booking=1' parameter changes the generated SQL query");
assertCondition(str_contains($bookSql, 'EXISTS (SELECT 1 FROM employees e WHERE e.company_id = c.id)'), "'booking=1' checks that venue has employees / active booking");

// 10. Combined Query with all 8 Parameters
echo "\n10. Testing Combined Query with All 8 Parameters Simultaneously...\n";
$allBuilder = (new SearchQueryBuilder())
    ->setKeywords('masaze', [])
    ->setLocation('Zilina', 30, null, null)
    ->setCategory('Zdravie', '')
    ->setFilters(4.0, 'all', true, true, true)
    ->build();

[$allSql, $allParams] = $allBuilder->getQuery('rating', 15, 0);
assertCondition(str_contains($allSql, 'c.name LIKE ?'), 'Combined query includes keyword condition');
assertCondition(str_contains($allSql, 'business_categories') || str_contains($allSql, 'c.category'), 'Combined query includes category condition');
assertCondition(str_contains($allSql, 'c.city LIKE ?') || str_contains($allSql, 'csi.search_text LIKE ?'), 'Combined query includes city condition');
assertCondition(str_contains($allSql, 'WHERE rating >= 4'), 'Combined query includes rating condition');
assertCondition(str_contains($allSql, 'ORDER BY rating DESC'), 'Combined query includes rating sort order');
assertCondition(str_contains($allSql, 'opening_hours oh'), 'Combined query includes opening hours check');
assertCondition(str_contains($allSql, 'c.is_verified = 1'), 'Combined query includes verified condition');
assertCondition(str_contains($allSql, 'employees e'), 'Combined query includes online booking condition');

// 11. Count Query Alignment
echo "\n11. Testing Count Query Alignment...\n";
[$countSql, $countParams] = $allBuilder->getQuery('rating', 15, 0, true);
assertCondition(str_contains($countSql, 'SELECT COUNT(*)'), 'Count query uses SELECT COUNT(*)');
assertCondition(str_contains($countSql, 'WHERE rating >= 4'), 'Count query maintains rating filter');
assertCondition(!str_contains($countSql, 'ORDER BY'), 'Count query omits ORDER BY clause for efficiency');
assertCondition(!str_contains($countSql, 'LIMIT 15') && !str_contains($countSql, 'OFFSET'), 'Count query omits pagination LIMIT and OFFSET clauses');

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
