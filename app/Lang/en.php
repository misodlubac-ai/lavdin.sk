<?php

/**
 * Localization Dictionary: English (en)
 *
 * Architectural Role:
 * Defines English translation strings for UI catalog search, filter widgets,
 * and listing results for English-speaking users and international tenants.
 *
 * Integration & Resolution:
 * - Upstream Consumer: \App\Core\Classes\Translator::loadTranslations('en')
 * - Access Helper: Global procedural helper function __('key', $params) defined in app/Core/Helpers/lang.php
 * - Precedence: JSON file (app/Lang/en.json) is loaded first, then this PHP array is merged over it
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
 * @return array<string, string> Associative mapping of translation keys to localized English strings
 */

return [
    'search_placeholder' => 'What are you looking for? E.g. hairdresser, massage, car service...',
    'city_placeholder' => 'City (e.g. Zvolen)',
    'my_location' => 'My location',
    'search_btn' => 'Search',
    'category_all' => 'All categories',
    'rating_default' => 'Rating',
    'rating_and_more' => 'and more',
    'open_now' => 'Open now',
    'verified' => 'Verified',
    'reset_filters' => 'Reset filters',
    'all_items' => 'All',
    'results' => 'results',
    'result' => 'result',
    'results_2_4' => 'results',
    'found' => 'Found',
    'found_1' => 'Found',
    'found_2_4' => 'Found',
    'sort_relevance' => 'Most relevant',
    'sort_distance' => 'Nearest',
    'sort_rating' => 'Best rating',
    'sort_name' => 'By name',
    'view_list' => 'List',
    'view_map' => 'Map',
    'no_results' => 'No results found for the selected filters.',
    'service' => 'Service',
    'slovakia' => 'Slovakia',
    'book_appointment' => 'Book appointment',
    'send_inquiry' => 'Send inquiry',
    'view_profile' => 'View profile',
    'back' => 'Back',
    'next' => 'Next',
    'page' => 'Page',
    'of' => 'of',
    'login_required' => 'Login required',
    'login_required_desc' => 'Please login or register to add this service to your favorites.',
    'login_btn' => 'Log in',
    'register_btn' => 'Register',
    'close' => 'Close'
];
