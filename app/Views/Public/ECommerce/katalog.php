<?php

/**
 * View: Public/ECommerce/katalog
 * Public Marketplace Directory & Search Catalog
 *
 * Architectural Role:
 * Primary marketplace directory enabling consumers to search and filter salons by category, location, rating, and availability.
 *
 * Layout Mode:
 * Layout/master.php (with $is_katalog_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\CatalogController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Components: app/Views/Components/katalog_icons.php
 * - Components: app/Views/Components/katalog_top.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $companies             Filtered salon listings matching query
 * @var array          $categories            Marketplace service categories
 * @var int            $total_count           Total matching listings count
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Core\Classes\JsLoader;

/**
 * @var string $search
 * @var string $loc
 * @var string $cat
 * @var array $all_categories
 * @var array $all_subcategories
 * @var string $subcategory
 * @var string $sort
 * @var bool $open_now
 * @var bool $is_verified
 * @var string $online_booking
 * @var int $total_items
 * @var int $page
 * @var bool $use_ai
 * @var int $total_pages
 * @var array $companies
 * @var array|null $ai_parsed
 * @var int $limit
 * @var bool $is_landing_page
 * @var float|int $min_rating
 */

$all_categories ??= [];
$companies ??= [];
$total_items ??= 0;
$cat ??= '';
$search ??= '';
$loc ??= '';
$sort ??= '';
$min_rating ??= 0;
$page ??= 1;
$total_pages ??= 1;
?>

<div class="container-fluid">
    <section class="f-block f-catalog" id="katalog" data-block="katalog">
        <form class="f-catalog-search" id="katalogFilterForm" method="GET" action="/katalog">
            <label>
                <span class="f-sr-only">Služba</span>
                <input name="q" value="<?= htmlspecialchars($search) ?>" placeholder="<?= __('search_placeholder') ?>">
            </label>
            <label class="position-relative">
                <span class="f-sr-only">Mesto</span>
                <input name="loc" id="locInput" value="<?= htmlspecialchars($loc) ?>"
                    placeholder="<?= __('city_placeholder') ?>">
                <button type="button" id="gpsBtn" title="<?= __('my_location') ?>" class="f-gps-btn">
                    <i class="fas fa-location-arrow"></i>
                </button>
            </label>
            <input type="hidden" id="hiddenCat" value="<?= htmlspecialchars($cat) ?>">
            <input type="hidden" name="lat" id="gpsLat" value="<?= htmlspecialchars($_GET['lat'] ?? '') ?>">
            <input type="hidden" name="lng" id="gpsLng" value="<?= htmlspecialchars($_GET['lng'] ?? '') ?>">
            <button class="f-btn" type="submit"><?= __('search_btn') ?></button>
        </form>

        <div class="f-filterbar">
            <select aria-label="Kategória" class="f-category-select" name="cat" form="katalogFilterForm">
                <option value="any" <?= $cat === 'any' || empty($cat) ? 'selected' : '' ?>><?= __('category_all') ?>
                </option>
                <?php foreach ($all_categories as $ac): ?>
                <option value="<?= htmlspecialchars($ac['category']) ?>"
                    <?= $cat === $ac['category'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($ac['category']) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <select aria-label="Hodnotenie" class="f-rating-filter" name="rating" form="katalogFilterForm">
                <option value="0"><?= __('rating_default') ?></option>
                <option value="4.9" <?= $min_rating == 4.9 ? 'selected' : '' ?>>4,9
                    <?= __('rating_and_more') ?></option>
                <option value="4.8" <?= $min_rating == 4.8 ? 'selected' : '' ?>>4,8
                    <?= __('rating_and_more') ?></option>
                <option value="4.5" <?= $min_rating == 4.5 ? 'selected' : '' ?>>4,5
                    <?= __('rating_and_more') ?></option>
                <option value="4" <?= $min_rating == 4 ? 'selected' : '' ?>>4,0
                    <?= __('rating_and_more') ?></option>
            </select>

            <label class="d-flex align-items-center gap-2">
                <input type="checkbox" name="open" value="now" form="katalogFilterForm"
                    <?= $open_now ? 'checked' : '' ?>><?= __('open_now') ?>
            </label>

            <label class="d-flex align-items-center gap-2">
                <input type="checkbox" name="verified" value="1" form="katalogFilterForm"
                    <?= $is_verified ? 'checked' : '' ?>><?= __('verified') ?>
            </label>

            <label class="d-flex align-items-center gap-2">
                <input type="checkbox" name="booking" value="1" form="katalogFilterForm"
                    <?= !empty($online_booking) ? 'checked' : '' ?>>Online rezervácia
            </label>

            <a href="/katalog" class="f-reset text-decoration-none"><?= __('reset_filters') ?></a>
        </div>

        <div class="f-cat-chips">
            <button type="button" class="f-cat-btn" data-category=""
                aria-pressed="<?= empty($cat) || $cat === 'any' ? 'true' : 'false' ?>"><i
                    class="fas fa-th-large"></i><?= __('all_items') ?></button>
            <?php
            $cat_icons = [
                'Krása' => 'fa-spa',
                'Zdravie' => 'fa-heartbeat',
                'Šport' => 'fa-running',
                'Auto-moto' => 'fa-car',
                'Dom a záhrada' => 'fa-home',
                'Remeslá' => 'fa-tools',
                'Vzdelávanie' => 'fa-graduation-cap',
                'Stravovanie' => 'fa-utensils',
                'Služby' => 'fa-concierge-bell',
                'Auto a doprava' => 'fa-car',
                'Dom, stavba, remeslá a záhrada' => 'fa-home',
                'Lekári a zdravotná starostlivosť' => 'fa-user-md',
                'Osobná starostlivosť, zdravie a pohyb' => 'fa-spa',
                'Podujatia, gastro a voľný čas' => 'fa-glass-cheers',
                'Právo, financie a odborné služby' => 'fa-briefcase',
                'Technológie, médiá a tvorivé služby' => 'fa-laptop-code',
                'Úrady a verejné inštitúcie' => 'fa-university',
                'Vzdelávanie a rozvoj' => 'fa-graduation-cap',
                'Zvieratá' => 'fa-paw'
            ];
foreach ($all_categories as $ac):
    $cname = $ac['category'];
    $isActive = $cat === $cname;
    $icon = $cat_icons[$cname] ?? 'fa-cube';
    ?>
            <button type="button" class="f-cat-btn" data-category="<?= htmlspecialchars($cname) ?>"
                aria-pressed="<?= $isActive ? 'true' : 'false' ?>"><i
                    class="fas <?= $icon ?>"></i><?= htmlspecialchars($cname) ?></button>
            <?php endforeach; ?>
        </div>

        <div class="f-catalog-head">
            <?php
    $result_text = __('results');
$found_text = __('found');
if ($total_items == 1) {
    $result_text = __('result');
    $found_text = __('found_1');
} elseif ($total_items >= 2 && $total_items <= 4) {
    $result_text = __('results_2_4');
    $found_text = __('found_2_4');
} ?><strong class="f-result-count"><?= $found_text ?> <?= $total_items ?> <?= $result_text ?></strong>
            <div class="d-flex align-items-center gap-2">
                <label>
                    <select class="f-sort" id="sortSelect" aria-label="Zoradiť" name="sort" form="katalogFilterForm">
                        <option value="relevance" <?= $sort === 'relevance' ? 'selected' : '' ?>>
                            <?= __('sort_relevance') ?></option>
                        <option value="distance" <?= $sort === 'distance' ? 'selected' : '' ?>>
                            <?= __('sort_distance') ?></option>
                        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>><?= __('sort_rating') ?>
                        </option>
                        <option value="reviews" <?= $sort === 'reviews' ? 'selected' : '' ?>>Najviac recenzií</option>
                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>><?= __('sort_name') ?></option>
                    </select>
                </label>
            </div>
        </div>
        <?php if (empty($companies)): ?>
        <p class="f-no-results"><?= __('no_results') ?></p>
        <?php else: ?>
        <div class="f-catalog f-view-toggle-group" role="group" aria-label="Zobrazenie">
            <input type="radio" class="f-view-check" name="viewModeToggle" id="viewModeList" value="list"
                autocomplete="off" checked>
            <label class="f-btn f-view-toggle f-view-list" for="viewModeList"><i
                    class="fas fa-list"></i><?= __('view_list') ?></label>

            <input type="radio" class="f-view-check" name="viewModeToggle" id="viewModeMap" value="map"
                autocomplete="off">
            <label class="f-btn f-view-toggle f-view-map" for="viewModeMap"><i
                    class="fas fa-map"></i><?= __('view_map') ?></label>
        </div>
        <div class="f-catalog-cards" id="katalogGrid">
            <?php foreach ($companies as $comp):
                $src = !empty($comp['about_logo']) ? $comp['about_logo'] : (!empty($comp['banner_image']) ? $comp['banner_image'] : 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=300&q=80');
                $profileUrl = '/podnik/' . urlencode($comp['subdomain']);
                $bookingUrl = '/book/' . urlencode($comp['subdomain']);
                $reviewsCnt = (int) ($comp['reviews'] ?? 0);
                $hasRating = $reviewsCnt > 0 && isset($comp['rating']) && (float) $comp['rating'] > 0;
                $rating = $hasRating ? round((float) $comp['rating'], 1) : 0;
                $comp_emp_count = $comp['emp_count'] ?? 0;
                $has_usable_calendar = $comp_emp_count > 0;
                $comp_has_booking = function_exists('company_has_module') ? company_has_module((int)$comp['id'], 'booking') : true;
                ?>

            <article class="f-company" data-category="<?= htmlspecialchars($comp['category'] ?? '') ?>"
                data-rating="<?= $rating ?>" data-name="<?= htmlspecialchars($comp['name']) ?>">
                <div class="f-company-img">
                    <a href="<?= e($profileUrl) ?>" tabindex="-1">
                        <img class="" src="<?= e($src) ?>" alt="<?= e($comp['name']) ?>" loading="lazy">
                    </a>
                    <button class="f-favorite" aria-label="Obľúbené: <?= e($comp['name']) ?>" aria-pressed="false"
                        <?php if (!isset($_SESSION['user_id'])): ?> data-bs-toggle="modal"
                        data-bs-target="#favoriteLoginModal" <?php endif; ?>>♡</button>
                </div>
                <div class="f-company-info">
                    <h3><a href="<?= e($profileUrl) ?>"
                            class="text-decoration-none text-dark"><?= e($comp['name']) ?></a></h3>
                    <p><?= e($comp['category'] ?: __('service')) ?>
                        ·
                        <?= e($comp['city'] ?: __('slovakia')) ?>
                    </p>
                    <p>
                        <?php if ($hasRating): ?>
                        <strong><?= number_format($rating, 1, '.', '') ?></strong>
                        <span class="f-stars">★★★★★</span>
                        (<?= $reviewsCnt ?>)
                        <?php else: ?>
                        <strong>N/A</strong> <span class="f-stars opacity-50">★★★★★</span> (0)
                        <?php endif; ?>
                    </p>
                    <p class="f-company-address">
                        <?= e($comp['address'] ?: ($comp['city'] ?: __('slovakia'))) ?>
                        <?php if (isset($comp['distance_km']) && is_numeric($comp['distance_km'])): ?>
                        <span class="fw-semibold text-primary">·
                            <?= round((float) $comp['distance_km'], 1) ?> km</span>
                        <?php endif; ?>
                    </p>

                    <div class="f-company-actions">
                        <?php if ($comp_has_booking): ?>
                        <a href="<?= e($bookingUrl) ?>" class="f-btn text-decoration-none text-center px-3 py-2"
                            data-action="reservation"
                            data-name="<?= e($comp['name']) ?>"><?= $has_usable_calendar ? __('book_appointment') : __('send_inquiry') ?></a>
                        <a href="<?= e($profileUrl) ?>"
                            class="f-btn f-outline text-decoration-none text-center px-3 py-2" data-action="profile"
                            data-name="<?= e($comp['name']) ?>"><?= __('view_profile') ?></a>
                        <?php else: ?>
                        <a href="<?= e($profileUrl) ?>" class="f-btn text-decoration-none text-center px-3 py-2 w-100"
                            data-action="profile" data-name="<?= e($comp['name']) ?>"><?= __('view_profile') ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <div id="katalogMap" class="d-none w-100 mb-4 f-map-container"></div>

        <?php if ($total_pages > 1): ?>
        <div class="d-flex justify-content-center gap-2 mt-4 mb-4">
            <?php
                                $qs = $_GET;
            $prev_page = max(1, $page - 1);
            $qs['page'] = $prev_page;
            $prev_link = '?' . http_build_query($qs);

            $next_page = min($total_pages, $page + 1);
            $qs['page'] = $next_page;
            $next_link = '?' . http_build_query($qs);
            ?>

            <?php if ($page > 1): ?>
            <a href="<?= $prev_link ?>" class="f-btn f-outline text-decoration-none"><?= __('back') ?></a>
            <?php else: ?>
            <button class="f-btn f-outline opacity-50" disabled><?= __('back') ?></button>
            <?php endif; ?>

            <span class="d-flex align-items-center fw-bold"><?= __('page') ?>
                <?= $page ?> <?= __('of') ?>
                <?= $total_pages ?></span>

            <?php if ($page < $total_pages): ?>
            <a href="<?= $next_link ?>" class="f-btn f-outline text-decoration-none"><?= __('next') ?></a>
            <?php else: ?>
            <button class="f-btn f-outline opacity-50" disabled><?= __('next') ?></button>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php endif; ?>

        <div class="modal fade" id="favoriteLoginModal" tabindex="-1" aria-labelledby="favoriteLoginModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header border-bottom-0 pb-0">
                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                            aria-label="<?= __('close') ?>"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <i class="fas fa-heart text-danger mb-3 display-4"></i>
                        <h4 class="fw-bold mb-3" id="favoriteLoginModalLabel"><?= __('login_required') ?></h4>
                        <p class="text-muted mb-4 fs-6"><?= __('login_required_desc') ?></p>
                        <div class="d-grid gap-2 col-10 mx-auto">
                            <a href="/login" class="btn btn-primary fw-medium py-2 rounded-3"><?= __('login_btn') ?></a>
                            <a href="/register"
                                class="btn btn-outline-primary fw-medium py-2 rounded-3"><?= __('register_btn') ?></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </section>
</div>
<?php JsLoader::addVar('katalog_COMPANIES', $companies); ?>