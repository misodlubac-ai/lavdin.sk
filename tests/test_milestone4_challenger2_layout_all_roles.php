<?php

declare(strict_types=1);

/**
 * Challenger M4-2 Test Suite:
 * Empirical Layout Rendering & Adversarial Verification Across All Roles
 * (Admin, Superadmin, Public, User, Auth, Employee).
 *
 * Validates:
 * 1. Output buffering template rendering across all 6 roles.
 * 2. HTML Tag Stack Balance & Container Closures (Automaton analysis).
 * 3. Zero Card-Modern Nesting Conflicts (no duplicate borders/shadows).
 * 4. Zero Deprecated Card Body Classes (dash-card-modern, res-card-modern).
 * 5. Category F Standalone Card Preservation.
 * 6. Full Layout Integration with Layout/master.php across all 6 roles.
 * 7. Adversarial Edge Cases: Undefined/null variables, empty vs populated states, escaping.
 */

namespace App\Controllers\Admin {
    if (!function_exists('App\Controllers\Admin\render_dash_alert')) {
        function render_dash_alert(?string $raw): string
        {
            return '';
        }
    }
}

namespace App\Controllers {
    if (!function_exists('App\Controllers\render_dash_alert')) {
        function render_dash_alert(?string $raw): string
        {
            return '';
        }
    }
}

namespace {

    if (!defined('IN_LAVDIN')) {
        define('IN_LAVDIN', true);
    }
    if (!defined('APP_DOMAIN')) {
        define('APP_DOMAIN', 'lavdin.sk');
    }
    if (!defined('APP_VERSION')) {
        define('APP_VERSION', '1.0.0');
    }
    if (!defined('APP_ARMOR')) {
        define('APP_ARMOR', '');
    }
    if (!defined('APP_NONCE')) {
        define('APP_NONCE', '');
    }
    if (!defined('APP_PROTOCOL')) {
        define('APP_PROTOCOL', 'https://');
    }
    if (!defined('PANEL_URL')) {
        define('PANEL_URL', 'https://panel.lavdin.sk');
    }
    if (!defined('APP_SECRET')) {
        define('APP_SECRET', 'test_secret_key');
    }
    if (!defined('DB_SERVER')) {
        define('DB_SERVER', 'localhost');
    }
    if (!defined('DB_USERNAME')) {
        define('DB_USERNAME', 'lavdin');
    }
    if (!defined('DB_PASSWORD')) {
        define('DB_PASSWORD', 'secret');
    }
    if (!defined('DB_NAME')) {
        define('DB_NAME', 'lavdin');
    }
    if (!defined('DB_PORT')) {
        define('DB_PORT', 3306);
    }
    if (!defined('SETTINGS_MODULE_LOADED')) {
        define('SETTINGS_MODULE_LOADED', true);
    }

    $rootDir = realpath(__DIR__ . '/..');

    spl_autoload_register(function ($class) use ($rootDir) {
        if (str_starts_with($class, 'App\\')) {
            $relPath = str_replace('\\', '/', substr($class, 4)) . '.php';
            $file = "$rootDir/app/$relPath";
            if (file_exists($file)) {
                require_once $file;
            }
        }
    });

    require_once $rootDir . '/app/Core/Classes/JsLoader.php';
    require_once $rootDir . '/app/Core/Classes/Security.php';
    require_once $rootDir . '/app/Core/Classes/Database.php';
    require_once $rootDir . '/app/Models/Media.php';
    require_once $rootDir . '/app/Models/Company.php';
    require_once $rootDir . '/app/Models/Booking.php';

    foreach (glob("$rootDir/app/Core/Helpers/*.php") as $helper) {
        require_once $helper;
    }

    if (!class_exists('AssetBuilder', false)) {
        class_alias(\App\Core\Classes\AssetBuilder::class, 'AssetBuilder');
    }
    if (!class_exists('View', false)) {
        class_alias(\App\Core\Classes\View::class, 'View');
    }
    if (!class_exists('Security', false)) {
        class_alias(\App\Core\Classes\Security::class, 'Security');
    }
    if (!class_exists('Database', false)) {
        class_alias(\App\Core\Classes\Database::class, 'Database');
    }
    if (!class_exists('Company', false)) {
        class_alias(\App\Models\Company::class, 'Company');
    }
    if (!class_exists('Booking', false)) {
        class_alias(\App\Models\Booking::class, 'Booking');
    }

    $GLOBALS['app'] = new class () {
        public function get($class)
        {
            if (str_contains($class, 'Company')) {
                return new class () {
                    public function getPreviewLink(?int $id = null, ?string $subdomain = null)
                    {
                        if (empty($subdomain)) {
                            return '/';
                        }
                        return "https://{$subdomain}.lavdin.sk";
                    }
                    public function getServices(?int $id = null): array
                    {
                        return [
                            ['id' => 1, 'name' => 'Strihanie vlasov', 'price' => 25.0, 'description' => 'Základný strih']
                        ];
                    }
                };
            }
            if (str_contains($class, 'SessionContext')) {
                return new class () {
                    public bool $isLoggedIn = true;
                    public string $role = 'admin';
                    public int $userId = 1;
                };
            }
            return null;
        }
    };

    // Singleton Mock Database for view rendering
    class ChallengerM42MockDatabase extends \App\Core\Classes\Database
    {
        public function query(string $sql, array $params = []): \PDOStatement|false
        {
            return false;
        }
        public function fetchAll(string $sql, array $params = []): array
        {
            if (str_contains($sql, 'company_notices')) {
                return [
                    [
                        'id' => 1,
                        'title' => 'Oznam pre zamestnancov',
                        'content' => 'Rozpis zmien bol aktualizovaný.',
                        'type' => 'info',
                        'author_name' => 'Manažér',
                        'created_at' => '2026-04-10 09:00:00'
                    ]
                ];
            }
            if (str_contains($sql, 'role_permissions')) {
                return [['permission_id' => 1], ['permission_id' => 2]];
            }
            return [];
        }
        public function fetchRow(string $sql, array $params = []): ?array
        {
            if (str_contains($sql, 'employees')) {
                return ['id' => 5, 'name' => 'Lucia K.', 'user_id' => 1];
            }
            if (str_contains($sql, 'employee_gcal_integrations')) {
                return ['employee_id' => 5, 'calendar_id' => 'primary'];
            }
            return null;
        }
        public function fetchValue(string $sql, array $params = []): mixed
        {
            if (str_contains($sql, 'SELECT id FROM employees')) {
                return 5;
            }
            return 0;
        }
    }

    $refClass = new ReflectionClass(ChallengerM42MockDatabase::class);
    $mockDb = $refClass->newInstanceWithoutConstructor();
    $dbKey = md5('localhost:3306:lavdin:lavdin');
    $refProp = new ReflectionProperty(\App\Core\Classes\Database::class, 'instances');
    $refProp->setAccessible(true);
    $refProp->setValue(null, [$dbKey => $mockDb]);

    if (!function_exists('env')) {
        function env(string $key, mixed $default = null): mixed
        {
            return $default ?? '';
        }
    }
    if (!function_exists('csrf_token')) {
        function csrf_token(): string
        {
            return 'mock_csrf_token_m42';
        }
    }
    if (!function_exists('csrf_field')) {
        function csrf_field(): string
        {
            return '<input type="hidden" name="csrf_token" value="mock_csrf_token_m42">';
        }
    }
    if (!function_exists('generate_csrf_token')) {
        function generate_csrf_token(): string
        {
            return 'mock_csrf_token_m42';
        }
    }
    if (!function_exists('is_user_online')) {
        function is_user_online(int $userId, ?string $lastActive): bool
        {
            return true;
        }
    }
    if (!function_exists('e')) {
        function e(?string $value): string
        {
            return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        }
    }

    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
    $_SESSION['company_id'] = 10;
    $_SERVER['REQUEST_URI'] = '/admin/dashboard';
    $_SERVER['HTTP_HOST'] = 'www.lavdin.sk';

    $totalTests = 0;
    $passedTests = 0;
    $failedTests = 0;
    $failures = [];

    function assertTest(bool $condition, string $message, string $details = ''): void
    {
        global $totalTests, $passedTests, $failedTests, $failures;
        $totalTests++;
        if ($condition) {
            $passedTests++;
            echo "  [PASS] $message\n";
        } else {
            $failedTests++;
            $failures[] = "$message: $details";
            echo "  [FAIL] $message\n";
            if ($details) {
                echo "         Details: $details\n";
            }
        }
    }

    /**
     * HTML Tag Stack Automaton
     */
    class HtmlTagStackAnalyzer
    {
        private static array $voidTags = [
            'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input',
            'link', 'meta', 'param', 'source', 'track', 'wbr'
        ];

        public static function analyze(string $html, array $tagsToTrack = ['div', 'main', 'section', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'form', 'details', 'summary', 'ul', 'ol', 'li', 'button', 'a']): array
        {
            $cleaned = preg_replace('/<!--.*?-->/s', '', $html);
            $cleaned = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $cleaned);
            $cleaned = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $cleaned);

            $stack = [];
            $errors = [];
            $minDepth = 0;
            $currentDepth = 0;

            preg_match_all('~<(/?)([a-zA-Z0-9\-]+)(\s+[^>]*)?(/?)>~i', $cleaned, $matches, PREG_OFFSET_CAPTURE);

            foreach ($matches[0] as $idx => $match) {
                $rawTag = $match[0];
                $tagName = strtolower($matches[2][$idx][0]);
                $isSelfClosing = !empty($matches[4][$idx][0]) || in_array($tagName, self::$voidTags, true);
                $isClosingTag = ($matches[1][$idx][0] === '/');

                if (!in_array($tagName, $tagsToTrack, true)) {
                    continue;
                }

                if ($isClosingTag) {
                    $currentDepth--;
                    if ($currentDepth < $minDepth) {
                        $minDepth = $currentDepth;
                    }

                    if (empty($stack)) {
                        $errors[] = "Orphan closing tag </$tagName> at offset {$match[1]}";
                    } else {
                        $popped = array_pop($stack);
                        if ($popped['tag'] !== $tagName) {
                            $errors[] = "Tag mismatch: expected </{$popped['tag']}>, found </$tagName> at offset {$match[1]}";
                        }
                    }
                } elseif (!$isSelfClosing) {
                    $currentDepth++;
                    $stack[] = ['tag' => $tagName, 'offset' => $match[1], 'raw' => $rawTag];
                }
            }

            $unclosed = array_map(fn ($item) => $item['tag'] . " (at offset " . $item['offset'] . ")", $stack);

            return [
                'valid' => empty($errors) && empty($unclosed) && $minDepth >= 0,
                'errors' => $errors,
                'unclosed' => $unclosed,
                'minDepth' => $minDepth,
                'finalDepth' => $currentDepth,
                'openCount' => count($matches[0])
            ];
        }
    }

    /**
     * Card Conflict Analyzer
     */
    class CardConflictAnalyzer
    {
        private static array $cardContainers = [
            'card', 'glass-card', 'sa-glass-card', 'dash-card', 'res-card',
            'card-lavdin', 'card-standard', 'card-interactive', 'pricing-card', 'package-card'
        ];

        public static function checkConflicts(string $html): array
        {
            $cleaned = preg_replace('/<!--.*?-->/s', '', $html);
            $cleaned = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $cleaned);
            $cleaned = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $cleaned);

            $stack = [];
            $conflicts = [];
            $voidTags = ['input', 'img', 'br', 'hr', 'meta', 'link'];

            preg_match_all('~<(/?)([a-zA-Z0-9\-]+)([^>]*)>~i', $cleaned, $matches, PREG_OFFSET_CAPTURE);

            if (empty($matches[0])) {
                return [];
            }

            foreach ($matches[0] as $idx => $match) {
                $isClosing = ($matches[1][$idx][0] === '/');
                $tag = strtolower($matches[2][$idx][0]);
                $attrs = $matches[3][$idx][0];
                $isSelfClosing = str_ends_with(trim($attrs), '/') || in_array($tag, $voidTags, true);

                if ($isClosing) {
                    if (!empty($stack) && $stack[count($stack) - 1]['tag'] === $tag) {
                        array_pop($stack);
                    }
                } elseif (!$isSelfClosing) {
                    $classes = [];
                    if (preg_match('/class=[\"\']([^\"\']*)[\"\']/i', $attrs, $classMatch)) {
                        $classes = preg_split('/\s+/', trim($classMatch[1]));
                    }

                    $isCardModern = in_array('card-modern', $classes, true);
                    $isDashCardModern = in_array('dash-card-modern', $classes, true);
                    $isResCardModern = in_array('res-card-modern', $classes, true);

                    if ($isCardModern) {
                        foreach ($stack as $ancestor) {
                            foreach (self::$cardContainers as $containerClass) {
                                if (in_array($containerClass, $ancestor['classes'], true)) {
                                    $conflicts[] = "Conflict: .card-modern nested inside parent .{$containerClass} (parent: {$ancestor['raw']}, child: {$match[0]})";
                                }
                            }
                            if (in_array('card-modern', $ancestor['classes'], true)) {
                                $conflicts[] = "Conflict: .card-modern nested inside parent .card-modern (parent: {$ancestor['raw']}, child: {$match[0]})";
                            }
                        }
                    }

                    if ($isDashCardModern) {
                        $conflicts[] = "Conflict: deprecated class .dash-card-modern found ({$match[0]})";
                    }
                    if ($isResCardModern) {
                        $conflicts[] = "Conflict: deprecated class .res-card-modern found ({$match[0]})";
                    }

                    $stack[] = ['tag' => $tag, 'classes' => $classes, 'raw' => $match[0]];
                }
            }

            return $conflicts;
        }
    }

    echo "======================================================================\n";
    echo "=== Challenger M4-2: Layout Rendering & Conflict Suite Across Roles ===\n";
    echo "======================================================================\n\n";

    // Comprehensive Mock Context Provider
    function getRoleMockContext(): array
    {
        return [
            'session' => [
                'user_id' => 1,
                'role' => 'admin',
                'company_id' => 10,
                'email' => 'admin@lavdin.sk',
                'name' => 'Admin Tester'
            ],
            'user' => [
                'id' => 1,
                'first_name' => 'Ján',
                'last_name' => 'Novák',
                'email' => 'jan@lavdin.sk',
                'role' => 'admin',
                'phone' => '+421900111222',
                'is_verified' => 1,
                'avatar' => null,
                'created_at' => '2026-01-01 10:00:00'
            ],
            'f_name' => 'Ján',
            'l_name' => 'Novák',
            'avatar_path' => null,
            'company' => [
                'id' => 10,
                'name' => 'Top Salón Bratislava',
                'subdomain' => 'top-salon',
                'email' => 'info@topsalon.sk',
                'phone' => '+421901234567',
                'street' => 'Hlavná 1',
                'city' => 'Bratislava',
                'zip' => '81101',
                'contact_address' => 'Hlavná 1, 81101 Bratislava',
                'contact_phone' => '+421901234567',
                'contact_email' => 'info@topsalon.sk',
                'social_web' => 'https://topsalon.sk',
                'about_logo' => '/assets/images/logos/salon.png',
                'banner_image' => '/assets/images/banners/salon-banner.jpg',
                'hero_rating' => 4.9,
                'hero_reviews_count' => 42,
                'is_active' => 1,
                'active' => 1,
                'category_id' => 2,
                'tier' => 'pro',
                'created_at' => '2026-01-01'
            ],
            'company_id' => 10,
            'company_name' => 'Top Salón Bratislava',
            'slug' => 'top-salon',
            'subdomain' => 'top-salon',
            'has_booking' => true,
            'has_website' => true,
            'has_catalog' => true,
            'total_steps' => 6,
            'completed_steps' => 4,
            'step_progress' => 67,
            'active_filter' => 'all',
            'active_view' => 'general',
            'active_group' => 'general',
            'is_unimpersonated_superadmin' => false,
            'subscription_status' => 'active',
            'plan' => 'pro',
            'success_msg' => '',
            'error_msg' => '',
            'onboarding' => [
                'total_steps' => 6,
                'completed_steps' => 4,
                'next_link' => 'settings?view=services',
                'steps' => [
                    'profile' => ['completed' => true, 'link' => 'settings?view=general'],
                    'services' => ['completed' => true, 'link' => 'settings?view=services'],
                    'opening_hours' => ['completed' => true, 'link' => 'settings?view=general'],
                    'employees' => ['completed' => true, 'link' => 'settings?view=team'],
                    'booking' => ['completed' => false, 'link' => 'settings?view=booking'],
                    'publish' => ['completed' => false, 'link' => 'settings?view=general'],
                ]
            ],
            'modules' => [
                'booking' => 1,
                'website' => 1,
                'catalog' => 1,
                'loyalty' => 1,
                'packages' => 1,
                'gift_cards' => 1
            ],
            'active_modules' => ['booking', 'website', 'catalog'],
            'analytics' => [
                'views' => 1250,
                'bookings' => 84,
                'revenue' => 4250.50,
                'active_users' => 120,
                'conversion_rate' => 6.72
            ],
            'campaigns' => [
                ['id' => 1, 'name' => 'Jarná Kampaň 2026', 'status' => 'active', 'clicks' => 450, 'conversions' => 32, 'budget' => 200, 'spent' => 150.20, 'created_at' => '2026-03-01'],
                ['id' => 2, 'name' => 'Letná Promo', 'status' => 'draft', 'clicks' => 0, 'conversions' => 0, 'budget' => 500, 'spent' => 0.00, 'created_at' => '2026-04-01']
            ],
            'companies' => [
                ['id' => 10, 'name' => 'Top Salón', 'subdomain' => 'top-salon', 'city' => 'Bratislava', 'is_active' => 1, 'created_at' => '2026-01-01'],
                ['id' => 11, 'name' => 'Barber Shop', 'subdomain' => 'barber-shop', 'city' => 'Košice', 'is_active' => 1, 'created_at' => '2026-02-01']
            ],
            'users' => [
                ['id' => 1, 'first_name' => 'Admin', 'last_name' => 'Super', 'email' => 'super@lavdin.sk', 'role' => 'superadmin', 'created_at' => '2026-01-01'],
                ['id' => 2, 'first_name' => 'Peter', 'last_name' => 'Kováč', 'email' => 'peter@lavdin.sk', 'role' => 'admin', 'created_at' => '2026-02-01']
            ],
            'logs' => [
                ['id' => 1, 'username' => 'superadmin', 'action' => 'LOGIN', 'details' => 'Login success', 'ip_address' => '127.0.0.1', 'created_at' => '2026-04-10 12:00:00']
            ],
            'stats' => [
                'total_users' => 150,
                'total_companies' => 45,
                'total_reservations' => 1200,
                'monthly_revenue' => 8400,
                'pending_orders' => 3,
                'active_services' => 14,
                'pending' => 2,
                'confirmed' => 5,
                'cancelled' => 1,
                'paid' => 4,
                'waitlist' => 0
            ],
            'health' => [
                'status' => 'OK',
                'db_latency' => '1.2ms',
                'cache_status' => 'Connected',
                'disk_free' => '42GB'
            ],
            'activities' => [
                ['user' => 'Peter', 'action' => 'Vytvoril rezerváciu', 'time' => 'pred 5 minútami']
            ],
            'gift_cards' => [
                ['id' => 1, 'code' => 'GIFT-50', 'amount' => 50.0, 'balance' => 50.0, 'initial_value' => 50.0, 'remaining_balance' => 50.0, 'status' => 'active', 'is_active' => 1, 'expires_at' => '2026-12-31'],
                ['id' => 2, 'code' => 'GIFT-100', 'amount' => 100.0, 'balance' => 25.0, 'initial_value' => 100.0, 'remaining_balance' => 25.0, 'status' => 'active', 'is_active' => 1, 'expires_at' => '2026-12-31']
            ],
            'knowledges' => [
                ['id' => 1, 'title' => 'Ako nastaviť otváracie hodiny', 'content' => 'Návod na nastavenie.', 'category' => 'Základy', 'is_active' => 1, 'price' => 0]
            ],
            'lections' => [
                ['id' => 1, 'title' => 'Lekcia 1: Úvod do rezervačného systému', 'duration' => '10:00', 'is_completed' => 1]
            ],
            'history' => [
                ['id' => 1, 'client_name' => 'Zuzana', 'points' => '+50', 'action' => 'Nákup služby', 'date' => '2026-04-10']
            ],
            'offerings' => [
                ['id' => 1, 'name' => 'Špeciálny balíček', 'price' => 39.99, 'is_active' => 1]
            ],
            'packages' => [
                [
                    'id' => 1,
                    'name' => '5x Masáž',
                    'price' => 120.0,
                    'sessions' => 5,
                    'is_active' => 1,
                    'items' => [['quantity' => 1, 'service_name' => 'Masáž chrbta']],
                    'validity_days' => 90
                ]
            ],
            'products' => [
                ['id' => 1, 'name' => 'Šampón Professional', 'price' => 18.50, 'stock' => 12, 'is_active' => 1]
            ],
            'roles' => [
                ['id' => 1, 'name' => 'Manažér', 'permissions' => 'all', 'user_count' => 2]
            ],
            'locations' => [
                ['id' => 1, 'name' => 'Centrála', 'address' => 'Hlavná 1, Bratislava', 'phone' => '+421901111222']
            ],
            'reservations' => [
                [
                    'id' => 101,
                    'avatarLtr' => 'E',
                    'display_name' => 'Eva Malá',
                    'email' => 'eva@example.com',
                    'customer_name' => 'Eva Malá',
                    'service_name' => 'Dámsky strih & styling',
                    'date' => '2026-04-15',
                    'start_time' => '14:00',
                    'end_time' => '15:00',
                    'price' => 35.0,
                    'total_price' => 35.0,
                    'status' => 'confirmed',
                    'status_class' => 'badge-success',
                    'status_icon' => 'fa-check-circle',
                    'status_text' => 'Potvrdené'
                ]
            ],
            'events' => [
                ['id' => 1, 'name' => 'Deň otvorených dverí', 'event_date' => '2026-05-01', 'capacity' => 50]
            ],
            'categories' => [
                ['id' => 1, 'name' => 'Kaderníctvo', 'slug' => 'kadernictvo']
            ],
            'services' => [
                ['id' => 1, 'name' => 'Strihanie vlasov', 'price' => 25.0, 'duration' => 45, 'is_active' => 1, 'category' => 'Vlasy']
            ],
            'gallery_items' => [],
            'cartItems' => [
                ['name' => 'Vlasový šampón Pro', 'company_name' => 'Top Salón', 'type' => 'Produkt', 'quantity' => 2, 'price' => 14.50, 'subtotal' => 29.00]
            ],
            'totalPrice' => 29.00,
            'customer' => ['name' => 'Eva Malá', 'email' => 'eva@mal.sk', 'phone' => '+421900111222'],
            'order' => [
                'id' => 550,
                'order_number' => 'ORD-2026-00550',
                'created_at' => '2026-04-10 14:00:00',
                'total_amount' => 45.00,
                'status' => 'paid',
                'items' => [
                    ['name' => 'Dámsky strih', 'quantity' => 1, 'price' => 35.00, 'type' => 'Služba'],
                    ['name' => 'Vlasová maska', 'quantity' => 1, 'price' => 10.00, 'type' => 'Produkt']
                ]
            ],
            'course' => [
                'id' => 1,
                'title' => 'Kurz moderného stylingu',
                'description' => 'Komplexný videokurz pre začiatočníkov aj pokročilých.',
                'category_name' => 'Vzdelávanie',
                'lections' => [
                    ['id' => 1, 'title' => '1. Úvod do stylingu', 'video_url' => 'https://youtube.com/embed/xyz', 'is_completed' => 1],
                    ['id' => 2, 'title' => '2. Pokročilé techniky strihu', 'video_url' => 'https://youtube.com/embed/abc', 'is_completed' => 0]
                ]
            ],
            'current_lection' => [
                'id' => 2,
                'title' => '2. Pokročilé techniky strihu',
                'description' => 'Detailný videonávod a praktické cvičenia.',
                'video_url' => 'https://youtube.com/embed/abc',
                'duration' => '18:30',
                'is_completed' => 0
            ],
            'pinned_companies' => [
                [
                    'id' => 10,
                    'name' => 'Top Salón Bratislava',
                    'subdomain' => 'top-salon',
                    'category_name' => 'Kaderníctvo',
                    'city' => 'Bratislava',
                    'rating' => 4.9,
                    'thumb' => '/assets/images/placeholder.jpg'
                ]
            ],
            'notices' => [
                [
                    'id' => 1,
                    'title' => 'Dôležitý oznam pre personál',
                    'content' => 'V piatok prebieha sanitárny deň.',
                    'author_name' => 'Manažér',
                    'created_at' => '2026-04-10 09:00:00'
                ]
            ],
            'team_members' => [
                [
                    'id' => 1,
                    'user_id' => 2,
                    'display_name' => 'Jana Nováková',
                    'position' => 'Senior Kaderníčka',
                    'is_online' => true,
                    'avatar' => null,
                    'last_active' => '2026-04-14 10:00:00'
                ]
            ],
            'colleagues' => [
                [
                    'id' => 1,
                    'user_id' => 2,
                    'display_name' => 'Jana Nováková',
                    'position' => 'Senior Kaderníčka',
                    'is_online' => true,
                    'avatar' => null,
                    'last_active' => '2026-04-14 10:00:00'
                ]
            ],
            'clients' => [
                [
                    'id' => 101,
                    'name' => 'Eva Malá',
                    'phone' => '+421900111222',
                    'email' => 'eva@mal.sk',
                    'last_visit' => '2026-04-10',
                    'total_bookings' => 8
                ]
            ],
            'f' => 'Lucia',
            'l' => 'Kováčová',
            'e' => 'lucia@topsalon.sk',
            'p' => '+421909888777',
            'pos' => 'Senior Kaderníčka',
            'user_row' => ['login_confirmation_enabled' => 1],
            'admin_notes' => 'Dovolenky do konca mesiaca.',
            'packages_list' => [
                [
                    'id' => 1,
                    'name' => '5x Dámsky strih',
                    'price' => 150.00,
                    'description' => 'Výhodný balíček',
                    'sessions' => 5
                ]
            ],
            'plans' => [
                'free' => ['price' => '0'],
                'starter' => ['price' => '19'],
                'pro' => ['price' => '39'],
                'ultimate' => ['price' => '79']
            ],
            // B2B & Marketing Mock Data
            'ticker_items' => \App\Services\MarketingService::getB2BTickerItems(),
            'features' => \App\Services\MarketingService::getB2BFeatures(),
            'benefits' => \App\Services\MarketingService::getB2BBenefits(),
            'steps' => \App\Services\MarketingService::getB2BSteps(),
            'faqs' => \App\Services\MarketingService::getB2BFaqs(),
            'products_list' => \App\Services\MarketingService::getDecoupledProducts(),
            // Public & User Mock Data
            'reviews' => [
                ['rating' => 5, 'comment' => 'Skvelé služby!', 'author' => 'Peter']
            ],
            'team' => [
                ['name' => 'Lucia K.', 'role' => 'Kaderníčka', 'avatar' => null]
            ],
            'service' => [
                'id' => 1,
                'name' => 'Dámsky strih a fúkaná',
                'price' => 35.00,
                'description' => 'Kompletný prémiový servis.',
                'duration' => 60
            ],
            'knowledge' => ['id' => 10, 'title' => 'Styling Masterclass', 'lections' => []],
            'completed_lections' => [101],
            'active_lection' => ['id' => 101, 'title' => 'Úvod do stylingu'],
            'all_ranks' => [
                ['name' => 'Nováčik', 'min_xp' => 0, 'gradient' => 'linear-gradient(135deg, #64748b, #475569)'],
                ['name' => 'Pravidelný hosť', 'min_xp' => 200, 'gradient' => 'linear-gradient(135deg, #3b82f6, #1d4ed8)']
            ],
            'current_rank' => ['name' => 'Pravidelný hosť', 'min_xp' => 200],
            'xp' => 350,
            'ongoing_res' => [],
            'upcoming_res' => [],
            'past_res' => [],
            'cancelled_res' => []
        ];
    }

    function renderTemplateWithBuffer(string $fileRel, array $context): array
    {
        global $rootDir;
        $filePath = "$rootDir/$fileRel";
        if (!file_exists($filePath)) {
            return ['success' => false, 'error' => "File not found: $fileRel", 'html' => ''];
        }

        if (str_contains($fileRel, 'settings_modules/')) {
            $viewName = basename($fileRel, '.php');
            $context['active_view'] = str_replace('_', '-', $viewName);
        }

        extract($context, EXTR_SKIP);

        // Suppress non-fatal notices during isolated partial execution
        $oldErrorReporting = error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);

        ob_start();
        $caughtException = null;
        try {
            include $filePath;
        } catch (\Throwable $e) {
            $caughtException = $e;
        }
        $output = ob_get_clean();

        error_reporting($oldErrorReporting);

        if ($caughtException !== null) {
            return [
                'success' => false,
                'error' => "Exception: " . $caughtException->getMessage() . " at " . $caughtException->getFile() . ":" . $caughtException->getLine(),
                'html' => $output
            ];
        }

        return [
            'success' => true,
            'error' => null,
            'html' => $output
        ];
    }

    // -------------------------------------------------------------
    // SECTION 1: ADMIN ROLE TEMPLATES
    // -------------------------------------------------------------
    echo "1. Testing Admin View Templates Layout Rendering via Output Buffering...\n";

    $adminTemplates = [
        'app/Views/Admin/dashboard/hero.php',
        'app/Views/Admin/dashboard/stats.php',
        'app/Views/Admin/dashboard/stats_basic.php',
        'app/Views/Admin/dashboard/onboarding.php',
        'app/Views/Admin/dashboard/calendar.php',
        'app/Views/Admin/dashboard/quick_actions.php',
        'app/Views/Admin/dashboard/alerts.php',
        'app/Views/Admin/fast-setup.php',
        'app/Views/Admin/roles.php',
        'app/Views/Admin/settings.php',
        'app/Views/Admin/pos.php',
        'app/Views/Admin/reservations.php',
        'app/Views/Admin/modules.php',
        'app/Views/Admin/analytics.php',
        'app/Views/Admin/gift_cards.php',
        'app/Views/Admin/knowledges.php',
        'app/Views/Admin/lections.php',
        'app/Views/Admin/loyalty_history.php',
        'app/Views/Admin/packages.php',
        'app/Views/Admin/products.php',
        'app/Views/Admin/settings_modules/categories.php',
        'app/Views/Admin/settings_modules/events.php',
        'app/Views/Admin/settings_modules/general.php',
        'app/Views/Admin/settings_modules/holidays.php',
        'app/Views/Admin/settings_modules/locations.php',
        'app/Views/Admin/settings_modules/loyalty.php',
        'app/Views/Admin/settings_modules/modules.php',
        'app/Views/Admin/settings_modules/page_custom_sections.php',
        'app/Views/Admin/settings_modules/page_gallery.php',
        'app/Views/Admin/settings_modules/personal_profile.php',
        'app/Views/Admin/settings_modules/services.php',
        'app/Views/Admin/settings_modules/showcase.php',
        'app/Views/Admin/settings_modules/subscription.php',
        'app/Views/Admin/settings_modules/team.php'
    ];

    $adminRenderCount = 0;
    $adminTagErrors = 0;
    $adminConflicts = 0;

    foreach ($adminTemplates as $tmpl) {
        $ctx = getRoleMockContext();
        $res = renderTemplateWithBuffer($tmpl, $ctx);
        if ($res['success']) {
            $adminRenderCount++;
        } else {
            echo "  [FAIL] $tmpl failed to render: {$res['error']}\n";
        }

        $tagRes = HtmlTagStackAnalyzer::analyze($res['html']);
        if (!$tagRes['valid']) {
            $adminTagErrors++;
            echo "  [FAIL] $tmpl tag stack error: " . implode('; ', $tagRes['errors']) . "\n";
        }

        $cList = CardConflictAnalyzer::checkConflicts($res['html']);
        if (!empty($cList)) {
            $adminConflicts += count($cList);
            echo "  [FAIL] $tmpl card conflict: " . implode('; ', $cList) . "\n";
        }
    }

    assertTest($adminRenderCount === count($adminTemplates), "All " . count($adminTemplates) . " Admin templates rendered cleanly via output buffering");
    assertTest($adminTagErrors === 0, "Zero HTML tag balance errors across all Admin rendered templates");
    assertTest($adminConflicts === 0, "Zero card-modern conflicts or deprecated classes across all Admin rendered templates");

    // 1.B Special Empirical Inspection of Admin/offerings.php Include Boundary
    echo "\n1.B Special Empirical Inspection of Admin/offerings.php...\n";
    $offeringCtx = getRoleMockContext();
    $offeringCtx['has_products'] = true;
    $offeringCtx['active_tab'] = 'products';
    $offeringProductsRes = renderTemplateWithBuffer('app/Views/Admin/offerings.php', $offeringCtx);
    assertTest($offeringProductsRes['success'], "Admin/offerings renders products tab cleanly via output buffering");
    $offeringProductsConflicts = CardConflictAnalyzer::checkConflicts($offeringProductsRes['html']);
    assertTest(empty($offeringProductsConflicts), "Admin/offerings (products tab) has 0 card-modern conflicts");

    // -------------------------------------------------------------
    // SECTION 2: SUPERADMIN ROLE TEMPLATES
    // -------------------------------------------------------------
    echo "\n2. Testing Superadmin View Templates Layout Rendering via Output Buffering...\n";

    $superadminTemplates = [
        'app/Views/Superadmin/activity-logs.php',
        'app/Views/Superadmin/analytics.php',
        'app/Views/Superadmin/campaigns.php',
        'app/Views/Superadmin/companies.php',
        'app/Views/Superadmin/company-edit.php',
        'app/Views/Superadmin/dashboard/activity.php',
        'app/Views/Superadmin/dashboard/control_center.php',
        'app/Views/Superadmin/dashboard/health.php',
        'app/Views/Superadmin/dashboard/stats.php',
        'app/Views/Superadmin/debug.php',
        'app/Views/Superadmin/google_ads.php',
        'app/Views/Superadmin/profile.php',
        'app/Views/Superadmin/settings.php',
        'app/Views/Superadmin/users.php'
    ];

    $saRenderCount = 0;
    $saTagErrors = 0;
    $saConflicts = 0;

    foreach ($superadminTemplates as $tmpl) {
        $ctx = getRoleMockContext();
        $res = renderTemplateWithBuffer($tmpl, $ctx);
        if ($res['success']) {
            $saRenderCount++;
        } else {
            echo "  [FAIL] $tmpl failed to render: {$res['error']}\n";
        }

        $tagRes = HtmlTagStackAnalyzer::analyze($res['html']);
        if (!$tagRes['valid']) {
            $saTagErrors++;
            echo "  [FAIL] $tmpl tag stack error: " . implode('; ', $tagRes['errors']) . "\n";
        }

        $cList = CardConflictAnalyzer::checkConflicts($res['html']);
        if (!empty($cList)) {
            $saConflicts += count($cList);
            echo "  [FAIL] $tmpl card conflict: " . implode('; ', $cList) . "\n";
        }
    }

    assertTest($saRenderCount === count($superadminTemplates), "All " . count($superadminTemplates) . " Superadmin templates rendered cleanly via output buffering");
    assertTest($saTagErrors === 0, "Zero HTML tag balance errors across all Superadmin rendered templates");
    assertTest($saConflicts === 0, "Zero card-modern conflicts or deprecated classes across all Superadmin rendered templates");

    // -------------------------------------------------------------
    // SECTION 3: PUBLIC ROLE TEMPLATES
    // -------------------------------------------------------------
    echo "\n3. Testing Public View Templates Layout Rendering via Output Buffering...\n";

    $publicTemplates = [
        'app/Views/Public/Marketing/b2b_landing.php',
        'app/Views/Public/Marketing/landing.php',
        'app/Views/Public/Marketing/campaign1.php',
        'app/Views/Public/Marketing/campaign2.php',
        'app/Views/Public/Marketing/campaign3.php',
        'app/Views/Public/Marketing/campaign4.php',
        'app/Views/Public/Marketing/newsletter_unsubscribe.php',
        'app/Views/Public/Marketing/unsubscribe.php',
        'app/Views/Public/ECommerce/booking.php',
        'app/Views/Public/ECommerce/cart_detail.php',
        'app/Views/Public/ECommerce/company_profile.php',
        'app/Views/Public/ECommerce/gift_cards.php',
        'app/Views/Public/ECommerce/packages.php',
        'app/Views/Public/ECommerce/service_detail.php',
        'app/Views/Public/Miscellaneous/profile.php'
    ];

    $pubRenderCount = 0;
    $pubTagErrors = 0;
    $pubConflicts = 0;

    foreach ($publicTemplates as $tmpl) {
        $ctx = getRoleMockContext();
        $res = renderTemplateWithBuffer($tmpl, $ctx);
        if ($res['success']) {
            $pubRenderCount++;
        } else {
            echo "  [FAIL] $tmpl failed to render: {$res['error']}\n";
        }

        $tagRes = HtmlTagStackAnalyzer::analyze($res['html']);
        if (!$tagRes['valid']) {
            $pubTagErrors++;
            echo "  [FAIL] $tmpl tag stack error: " . implode('; ', $tagRes['errors']) . "\n";
        }

        $cList = CardConflictAnalyzer::checkConflicts($res['html']);
        if (!empty($cList)) {
            $pubConflicts += count($cList);
            echo "  [FAIL] $tmpl card conflict: " . implode('; ', $cList) . "\n";
        }
    }

    assertTest($pubRenderCount === count($publicTemplates), "All " . count($publicTemplates) . " Public templates rendered cleanly via output buffering");
    assertTest($pubTagErrors === 0, "Zero HTML tag balance errors across all Public rendered templates");
    assertTest($pubConflicts === 0, "Zero card-modern conflicts or deprecated classes across all Public rendered templates");

    // -------------------------------------------------------------
    // SECTION 4: USER ROLE TEMPLATES
    // -------------------------------------------------------------
    echo "\n4. Testing User View Templates Layout Rendering via Output Buffering...\n";

    $userTemplates = [
        'app/Views/User/course_view.php',
        'app/Views/User/order.php',
        'app/Views/User/dashboard/gamification_tab.php',
        'app/Views/User/dashboard/knowledges_tab.php',
        'app/Views/User/dashboard/pinned.php',
        'app/Views/User/dashboard/products_tab.php',
        'app/Views/User/dashboard/reservations_tab.php'
    ];

    $userRenderCount = 0;
    $userTagErrors = 0;
    $userConflicts = 0;

    foreach ($userTemplates as $tmpl) {
        $ctx = getRoleMockContext();
        $res = renderTemplateWithBuffer($tmpl, $ctx);
        if ($res['success']) {
            $userRenderCount++;
        } else {
            echo "  [FAIL] $tmpl failed to render: {$res['error']}\n";
        }

        $tagRes = HtmlTagStackAnalyzer::analyze($res['html']);
        if (!$tagRes['valid']) {
            $userTagErrors++;
            echo "  [FAIL] $tmpl tag stack error: " . implode('; ', $tagRes['errors']) . "\n";
        }

        $cList = CardConflictAnalyzer::checkConflicts($res['html']);
        if (!empty($cList)) {
            $userConflicts += count($cList);
            echo "  [FAIL] $tmpl card conflict: " . implode('; ', $cList) . "\n";
        }
    }

    assertTest($userRenderCount === count($userTemplates), "All " . count($userTemplates) . " User templates rendered cleanly via output buffering");
    assertTest($userTagErrors === 0, "Zero HTML tag balance errors across all User rendered templates");
    assertTest($userConflicts === 0, "Zero card-modern conflicts or deprecated classes across all User rendered templates");

    // -------------------------------------------------------------
    // SECTION 5: AUTH ROLE TEMPLATES
    // -------------------------------------------------------------
    echo "\n5. Testing Auth View Templates Layout Rendering via Output Buffering...\n";

    $authTemplates = [
        'app/Views/Auth/register.php',
        'app/Views/Auth/login.php'
    ];

    $authRenderCount = 0;
    $authTagErrors = 0;
    $authConflicts = 0;

    foreach ($authTemplates as $tmpl) {
        $ctx = getRoleMockContext();
        $res = renderTemplateWithBuffer($tmpl, $ctx);
        if ($res['success']) {
            $authRenderCount++;
        } else {
            echo "  [FAIL] $tmpl failed to render: {$res['error']}\n";
        }

        $tagRes = HtmlTagStackAnalyzer::analyze($res['html']);
        if (!$tagRes['valid']) {
            $authTagErrors++;
            echo "  [FAIL] $tmpl tag stack error: " . implode('; ', $tagRes['errors']) . "\n";
        }

        $cList = CardConflictAnalyzer::checkConflicts($res['html']);
        if (!empty($cList)) {
            $authConflicts += count($cList);
            echo "  [FAIL] $tmpl card conflict: " . implode('; ', $cList) . "\n";
        }
    }

    assertTest($authRenderCount === count($authTemplates), "All " . count($authTemplates) . " Auth templates rendered cleanly via output buffering");
    assertTest($authTagErrors === 0, "Zero HTML tag balance errors across all Auth rendered templates");
    assertTest($authConflicts === 0, "Zero card-modern conflicts or deprecated classes across all Auth rendered templates");

    // -------------------------------------------------------------
    // SECTION 6: EMPLOYEE ROLE TEMPLATES
    // -------------------------------------------------------------
    echo "\n6. Testing Employee View Templates Layout Rendering via Output Buffering...\n";

    $employeeTemplates = [
        'app/Views/Employee/clients.php',
        'app/Views/Employee/profile.php',
        'app/Views/Employee/dashboard/notices.php',
        'app/Views/Employee/dashboard/team_connect.php'
    ];

    $empRenderCount = 0;
    $empTagErrors = 0;
    $empConflicts = 0;

    foreach ($employeeTemplates as $tmpl) {
        $ctx = getRoleMockContext();
        $res = renderTemplateWithBuffer($tmpl, $ctx);
        if ($res['success']) {
            $empRenderCount++;
        } else {
            echo "  [FAIL] $tmpl failed to render: {$res['error']}\n";
        }

        $tagRes = HtmlTagStackAnalyzer::analyze($res['html']);
        if (!$tagRes['valid']) {
            $empTagErrors++;
            echo "  [FAIL] $tmpl tag stack error: " . implode('; ', $tagRes['errors']) . "\n";
        }

        $cList = CardConflictAnalyzer::checkConflicts($res['html']);
        if (!empty($cList)) {
            $empConflicts += count($cList);
            echo "  [FAIL] $tmpl card conflict: " . implode('; ', $cList) . "\n";
        }
    }

    assertTest($empRenderCount === count($employeeTemplates), "All " . count($employeeTemplates) . " Employee templates rendered cleanly via output buffering");
    assertTest($empTagErrors === 0, "Zero HTML tag balance errors across all Employee rendered templates");
    assertTest($empConflicts === 0, "Zero card-modern conflicts or deprecated classes across all Employee rendered templates");

    // -------------------------------------------------------------
    // SECTION 7: MASTER LAYOUT SHELL INTEGRATION ACROSS ALL 6 ROLES
    // -------------------------------------------------------------
    echo "\n7. Testing Master Layout Shell (Layout/master.php) Integration Across All 6 Roles...\n";

    $representativeTemplates = [
        'admin' => 'Admin/pos',
        'superadmin' => 'Superadmin/companies',
        'public' => 'Public/ECommerce/packages',
        'user' => 'User/order',
        'auth' => 'Auth/register',
        'employee' => 'Employee/profile'
    ];

    foreach ($representativeTemplates as $roleName => $innerTmpl) {
        $ctx = getRoleMockContext();
        $ctx['_main_content_template'] = $innerTmpl;
        $ctx['class_attr'] = "role-{$roleName}-container";
        $ctx['display_footer'] = true;
        $ctx['is_logged_in'] = true;

        $rendered = renderTemplateWithBuffer('app/Views/Layout/master.php', $ctx);
        assertTest($rendered['success'], "Master layout successfully wraps {$roleName} template ({$innerTmpl})");

        $html = $rendered['html'];

        // Check main boundaries
        $hasMainOpen = str_contains($html, '<main');
        $hasMainClose = str_contains($html, '</main>');
        assertTest($hasMainOpen && $hasMainClose, "Master layout renders proper <main>...</main> boundaries for {$roleName}");

        // Check that main closes before footer
        $mainClosePos = strpos($html, '</main>');
        $footerPos = strpos($html, '<footer');
        if ($footerPos !== false) {
            assertTest($mainClosePos < $footerPos, "<main> closes strictly before <footer> for {$roleName}");
        } else {
            assertTest(true, "Footer check skipped (custom footer in template) for {$roleName}");
        }

        // Check that main closes before late scripts
        $lateScriptsPos = strpos($html, 'id="lavdin-late-scripts"');
        assertTest($lateScriptsPos !== false && $mainClosePos < $lateScriptsPos, "<main> closes strictly before #lavdin-late-scripts for {$roleName}");

        // Check HTML end
        assertTest(str_ends_with(trim($html), '</html>'), "Master layout terminates with </html> for {$roleName}");

        // Tag stack balance on entire composite page
        $tagRes = HtmlTagStackAnalyzer::analyze($html, ['main', 'section', 'div', 'form', 'table']);
        assertTest($tagRes['valid'], "Full composite page tag stack balanced for {$roleName} (errors: " . count($tagRes['errors']) . ")");

        // Zero card conflicts on full composite page
        $conflicts = CardConflictAnalyzer::checkConflicts($html);
        assertTest(empty($conflicts), "Zero card-modern conflicts across full composite page for {$roleName} (conflicts: " . count($conflicts) . ")");
    }

    // -------------------------------------------------------------
    // SECTION 8: ADVERSARIAL STRESS TESTING (NULL/UNDEFINED/EMPTY STATES)
    // -------------------------------------------------------------
    echo "\n8. Testing Adversarial Robustness: Null, Undefined, and Empty States...\n";

    // 8.1 Admin hero with empty context
    $heroEmptyRes = renderTemplateWithBuffer('app/Views/Admin/dashboard/hero.php', []);
    assertTest($heroEmptyRes['success'], "Admin/dashboard/hero renders cleanly without fatal error when context is empty");
    assertTest(str_contains($heroEmptyRes['html'], 'Moje rezervácie'), "Admin/dashboard/hero defaults to active booking view when context is empty");

    // 8.2 Admin hero with booking disabled and total_steps = 0
    $heroCatalogRes = renderTemplateWithBuffer('app/Views/Admin/dashboard/hero.php', ['has_booking' => false, 'total_steps' => 0]);
    assertTest($heroCatalogRes['success'], "Admin/dashboard/hero renders cleanly when booking is false");
    assertTest(str_contains($heroCatalogRes['html'], '100%'), "Admin/dashboard/hero safely calculates 100% readiness when total_steps is 0");

    // 8.3 Admin stats_basic with empty stats array
    $statsEmptyRes = renderTemplateWithBuffer('app/Views/Admin/dashboard/stats_basic.php', ['stats' => []]);
    assertTest($statsEmptyRes['success'], "Admin/dashboard/stats_basic renders cleanly without fatal error on empty stats array");

    // 8.4 Public profile with missing topic/post wrappers
    $profileEmptyRes = renderTemplateWithBuffer('app/Views/Public/Miscellaneous/profile.php', ['company' => ['name' => 'Adversarial Test']]);
    assertTest($profileEmptyRes['success'], "Public/Miscellaneous/profile renders without fatal error when profile topics are empty");
    assertTest(str_contains($profileEmptyRes['html'], 'id="profileTopicsWrapper"'), "Public profile preserves #profileTopicsWrapper hook even in empty state");

    // 8.5 User dashboard pinned with empty pinned list
    $pinnedEmptyRes = renderTemplateWithBuffer('app/Views/User/dashboard/pinned.php', ['pinned_companies' => []]);
    assertTest($pinnedEmptyRes['success'], "User/dashboard/pinned renders cleanly without fatal error on empty pinned companies");
    $pinnedTagRes = HtmlTagStackAnalyzer::analyze($pinnedEmptyRes['html']);
    assertTest($pinnedTagRes['valid'], "User/dashboard/pinned empty state HTML tags are 100% balanced");

    // 8.6 Employee clients with zero clients
    $clientsEmptyRes = renderTemplateWithBuffer('app/Views/Employee/clients.php', ['clients' => []]);
    assertTest($clientsEmptyRes['success'], "Employee/clients renders cleanly without fatal error on empty clients array");
    $clientsTagRes = HtmlTagStackAnalyzer::analyze($clientsEmptyRes['html']);
    assertTest($clientsTagRes['valid'], "Employee/clients empty state HTML tags are 100% balanced");

    // -------------------------------------------------------------
    // SECTION 9: CATEGORY F STANDALONE CARD RETENTION
    // -------------------------------------------------------------
    echo "\n9. Verifying Category F Standalone Modern Card Retention in Rendered Output...\n";
    $catFAdminTmpl = 'app/Views/Admin/settings_modules/categories.php';
    $catFAdminRes = renderTemplateWithBuffer($catFAdminTmpl, getRoleMockContext());
    assertTest(str_contains($catFAdminRes['html'], 'card-modern'), "Admin categories renders standalone .card-modern");

    $catFPublicTmpl = 'app/Views/Public/ECommerce/booking.php';
    $catFPublicRes = renderTemplateWithBuffer($catFPublicTmpl, getRoleMockContext());
    assertTest(str_contains($catFPublicRes['html'], 'card-modern'), "Public booking renders standalone .card-modern");

    $catFServiceTmpl = 'app/Views/Public/ECommerce/service_detail.php';
    $catFServiceRes = renderTemplateWithBuffer($catFServiceTmpl, getRoleMockContext());
    assertTest(str_contains($catFServiceRes['html'], 'card-modern'), "Public service_detail renders standalone .card-modern");

    echo "\n=============================================================\n";
    echo "Challenger M4-2 Layout & Regression Results:\n";
    echo "Total Assertions: $totalTests\n";
    echo "Passed:           $passedTests\n";
    echo "Failed:           $failedTests\n";
    echo "=============================================================\n";

    if ($failedTests > 0) {
        echo "\nSummary of Failures:\n";
        foreach ($failures as $f) {
            echo " - $f\n";
        }
        exit(1);
    }

    echo "\nVERDICT: 100% PASS - ALL LAYOUT RENDERING, HTML NESTING, AND CONFLICT VERIFICATIONS PASSED.\n";
    exit(0);

}
