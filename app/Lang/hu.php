<?php

/**
 * Localization Dictionary: Hungarian (hu)
 *
 * Architectural Role:
 * Defines Hungarian translation strings for UI catalog search, filter widgets,
 * and listing results for Hungarian-speaking users and regional cross-border visitors.
 *
 * Integration & Resolution:
 * - Upstream Consumer: \App\Core\Classes\Translator::loadTranslations('hu')
 * - Access Helper: Global procedural helper function __('key', $params) defined in app/Core/Helpers/lang.php
 * - Precedence: JSON file (app/Lang/hu.json) is loaded first, then this PHP array is merged over it
 *
 * Domain Scope:
 * - Search placeholders, geolocation ('my_location'), category selectors
 * - Star rating filters ('rating_default', 'rating_and_more')
 * - Open/verified business badges, reset filters, results count inflections ('result', 'results', 'results_2_4')
 * - Sorting criteria ('sort_relevance', 'sort_distance', 'sort_rating', 'sort_name')
 * - View toggles ('view_list', 'view_grid', 'view_map')
 *
 * Translation Matrix Completeness:
 * Matches 1:1 with key structure of Slovak baseline (sk.php) for catalog interface keys.
 *
 * @return array<string, string> Associative mapping of translation keys to localized Hungarian strings
 */

return [
    'search_placeholder' => 'Mit keres? Pl. fodrász, masszázs, autószerviz...',
    'city_placeholder' => 'Város (pl. Zólyom)',
    'my_location' => 'Saját helyzet',
    'search_btn' => 'Keresés',
    'category_all' => 'Minden kategória',
    'rating_default' => 'Értékelés',
    'rating_and_more' => 'és több',
    'open_now' => 'Most nyitva',
    'verified' => 'Ellenőrzött',
    'reset_filters' => 'Szűrők törlése',
    'all_items' => 'Mind',
    'results' => 'találat',
    'result' => 'találat',
    'results_2_4' => 'találat',
    'found' => 'Talált',
    'found_1' => 'Talált',
    'found_2_4' => 'Talált',
    'sort_relevance' => 'Leginkább releváns',
    'sort_distance' => 'Legközelebbi',
    'sort_rating' => 'Legjobb értékelés',
    'sort_name' => 'Név szerint',
    'view_list' => 'Lista',
    'view_map' => 'Térkép',
    'no_results' => 'A kiválasztott szűrőknek nincs találat.',
    'service' => 'Szolgáltatás',
    'slovakia' => 'Szlovákia',
    'book_appointment' => 'Időpontfoglalás',
    'send_inquiry' => 'Érdeklődés küldése',
    'view_profile' => 'Profil megtekintése',
    'back' => 'Vissza',
    'next' => 'Következő',
    'page' => 'Oldal',
    'of' => '/',
    'login_required' => 'Bejelentkezés szükséges',
    'login_required_desc' => 'Kérjük, jelentkezzen be vagy regisztráljon, hogy ezt a szolgáltatást a kedvenceihez adja.',
    'login_btn' => 'Bejelentkezés',
    'register_btn' => 'Regisztráció',
    'close' => 'Bezárás'
];
