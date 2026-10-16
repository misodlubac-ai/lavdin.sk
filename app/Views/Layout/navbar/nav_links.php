<?php





/**
 * View: Layout/navbar/nav_links
 * Primary Public Header Navigation Links
 *
 * Architectural Role:
 * Navigation link strip displaying marketplace directory, salon solutions, B2B pricing, and about pages.
 *
 * Layout Mode:
 * Navbar partial included within navbar.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Navbar: app/Views/Layout/navbar/navbar.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_logged_in          User authentication state
 */

$www = 'www.';
$armor ??= '';

$lv_request_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$lv_main_url = APP_PROTOCOL . $www . APP_DOMAIN;

$lv_nav_kind = 'none';
$lv_nav_links = [];
$lv_nav_sublinks = [];


if (empty($is_logged_in) && (!empty($is_landing_page) || !empty($is_katalog_page))) {
    $lv_nav_kind = 'primary';
    $lv_nav_links = [
        [
            'url' => "$lv_main_url/katalog",
            'icon' => 'fas fa-compass',
            'label' => __('Katalóg'),
            'desc' => 'Overené služby vo vašom okolí',
            'active' => str_starts_with($lv_request_path, '/katalog'),
        ],
        [
            'url' => "$lv_main_url/pre-firmy",
            'icon' => 'fas fa-briefcase',
            'label' => __('Pre firmy'),
            'desc' => 'Rezervačný systém pre váš biznis',
            'active' => str_starts_with($lv_request_path, '/pre-firmy') || !empty($is_b2blanding_page),
            'accent' => true,
        ],
        [
            'url' => APP_PROTOCOL . 'forum.' . APP_DOMAIN,
            'icon' => 'fas fa-comments',
            'label' => __('Fórum'),
            'desc' => 'Komunita, tipy a skúsenosti',
            'active' => !empty($is_forum_page),
        ],
    ];

    /*
     * Temporarily disabled public sections (kept for reference):
     *   Služby   → APP_PROTOCOL . $www . APP_DOMAIN . '/sluzby'   (fas fa-concierge-bell)
     *   Produkty → APP_PROTOCOL . $www . APP_DOMAIN . '/produkty' (fas fa-shopping-bag)
     *   Kurzy    → APP_PROTOCOL . $www . APP_DOMAIN . '/kurzy'    (fas fa-graduation-cap)
     */

} else {
    $lv_nav_kind = 'none';
    $lv_nav_links = [];
}
if (!empty($is_tenant_page)) {
    $lv_nav_subkind = 'tenant';
    $lv_nav_sublinks = [
        ['url' => '#home', 'icon' => 'fas fa-home', 'label' => __('Domov'), 'desc' => 'Úvodná stránka'],
        ['url' => '#sluzby', 'icon' => 'fas fa-concierge-bell', 'label' => __('Služby'), 'desc' => 'Ponuka a cenník'],
        ['url' => '#o-nas', 'icon' => 'fas fa-info-circle', 'label' => __('O nás'), 'desc' => 'Náš príbeh a tím'],
        ['url' => '#galeria', 'icon' => 'fas fa-images', 'label' => __('Galéria'), 'desc' => 'Fotky z prevádzky'],
        ['url' => '#recenzie', 'icon' => 'fas fa-star', 'label' => __('Recenzie'), 'desc' => 'Skúsenosti zákazníkov'],
        ['url' => '#kontakt', 'icon' => 'fas fa-envelope', 'label' => __('Kontakt'), 'desc' => 'Adresa a otváracie hodiny'],
    ];
}
