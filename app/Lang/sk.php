<?php

/**
 * Localization Dictionary: Slovak (sk)
 *
 * Architectural Role:
 * Defines primary Slovak translation strings for UI catalog search, filter widgets,
 * and listing results. Slovak is the default system locale for the Lavdin platform.
 *
 * Integration & Resolution:
 * - Upstream Consumer: \App\Core\Classes\Translator::loadTranslations('sk')
 * - Access Helper: Global procedural helper function __('key', $params) defined in app/Core/Helpers/lang.php
 * - Precedence: JSON file (app/Lang/sk.json) is loaded first, then this PHP array is merged over it
 *
 * Domain Scope:
 * - Search placeholders, geolocation ('my_location'), category selectors
 * - Star rating filters ('rating_default', 'rating_and_more')
 * - Open/verified business badges, reset filters, results count inflections ('result', 'results', 'results_2_4')
 * - Sorting criteria ('sort_relevance', 'sort_distance', 'sort_rating', 'sort_name')
 * - View toggles ('view_list', 'view_grid', 'view_map')
 *
 * Translation Matrix Completeness:
 * Provides Slovak strings for all core search and catalog interface keys.
 *
 * @return array<string, string> Associative mapping of translation keys to localized Slovak strings
 */

return [
    'search_placeholder' => 'Čo hľadáte? Napr. kaderníctvo, masáže, autoservis...',
    'city_placeholder' => 'Mesto (napr. Zvolen)',
    'my_location' => 'Moja poloha',
    'search_btn' => 'Hľadať',
    'category_all' => 'Všetky kategórie',
    'rating_default' => 'Hodnotenie',
    'rating_and_more' => 'a viac',
    'open_now' => 'Otvorené teraz',
    'verified' => 'Overené',
    'reset_filters' => 'Zrušiť filtre',
    'all_items' => 'Všetko',
    'results' => 'výsledkov',
    'result' => 'výsledok',
    'results_2_4' => 'výsledky',
    'found' => 'Nájdených',
    'found_1' => 'Nájdený',
    'found_2_4' => 'Nájdené',
    'sort_relevance' => 'Najrelevantnejšie',
    'sort_distance' => 'Najbližšie',
    'sort_rating' => 'Najlepšie hodnotenie',
    'sort_name' => 'Podľa názvu',
    'view_list' => 'Zoznam',
    'view_map' => 'Mapa',
    'no_results' => 'Pre zvolené filtre sa nenašli žiadne výsledky.',
    'service' => 'Služba',
    'slovakia' => 'Slovensko',
    'book_appointment' => 'Rezervovať termín',
    'send_inquiry' => 'Poslať dopyt',
    'view_profile' => 'Zobraziť profil',
    'back' => 'Späť',
    'next' => 'Ďalej',
    'page' => 'Strana',
    'of' => 'z',
    'login_required' => 'Prihlásenie potrebné',
    'login_required_desc' => 'Pre pridanie tejto služby medzi vaše obľúbené sa prosím prihláste alebo si vytvorte účet.',
    'login_btn' => 'Prihlásiť sa',
    'register_btn' => 'Zaregistrovať sa',
    'close' => 'Zavrieť'
];
