<?php

/**
 * Localization Dictionary: Czech (cz)
 *
 * Architectural Role:
 * Defines Czech translation strings for UI catalog search, filter widgets,
 * and listing results for Czech-speaking users and regional cross-border visitors.
 *
 * Integration & Resolution:
 * - Upstream Consumer: \App\Core\Classes\Translator::loadTranslations('cz')
 * - Access Helper: Global procedural helper function __('key', $params) defined in app/Core/Helpers/lang.php
 * - Precedence: JSON file (app/Lang/cz.json) is loaded first, then this PHP array is merged over it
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
 * @return array<string, string> Associative mapping of translation keys to localized Czech strings
 */

return [
    'search_placeholder' => 'Co hledáte? Např. kadeřnictví, masáže, autoservis...',
    'city_placeholder' => 'Město (např. Zvolen)',
    'my_location' => 'Moje poloha',
    'search_btn' => 'Hledat',
    'category_all' => 'Všechny kategorie',
    'rating_default' => 'Hodnocení',
    'rating_and_more' => 'a více',
    'open_now' => 'Otevřeno nyní',
    'verified' => 'Ověřeno',
    'reset_filters' => 'Zrušit filtry',
    'all_items' => 'Vše',
    'results' => 'výsledků',
    'result' => 'výsledek',
    'results_2_4' => 'výsledky',
    'found' => 'Nalezených',
    'found_1' => 'Nalezen',
    'found_2_4' => 'Nalezené',
    'sort_relevance' => 'Nejrelevantnější',
    'sort_distance' => 'Nejbližší',
    'sort_rating' => 'Nejlepší hodnocení',
    'sort_name' => 'Podle názvu',
    'view_list' => 'Seznam',
    'view_map' => 'Mapa',
    'no_results' => 'Pro zvolené filtry nebyly nalezeny žádné výsledky.',
    'service' => 'Služba',
    'slovakia' => 'Slovensko',
    'book_appointment' => 'Rezervovat termín',
    'send_inquiry' => 'Poslat poptávku',
    'view_profile' => 'Zobrazit profil',
    'back' => 'Zpět',
    'next' => 'Další',
    'page' => 'Strana',
    'of' => 'z',
    'login_required' => 'Přihlášení nutné',
    'login_required_desc' => 'Pro přidání této služby mezi oblíbené se prosím přihlaste nebo si vytvořte účet.',
    'login_btn' => 'Přihlásit se',
    'register_btn' => 'Registrovat se',
    'close' => 'Zavřít'
];
