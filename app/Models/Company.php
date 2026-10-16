<?php

declare(strict_types=1);

/**
 * File: app/Models/Company.php
 * Role: Domain Model - Tenant Merchant Company Lifecycle, Profiles, and Catalog Setup
 *
 * Description:
 * Data access and domain model managing multi-tenant business entities in the `companies` table.
 * Handles merchant onboarding and registration inside database transactions, URL-safe slug generation
 * with collision avoidance, default permission role seeding, profile customizations (themes, banners,
 * hours, contacts), service hierarchy definitions, employee roster lookups, internal company notices,
 * and storefront custom sections.
 *
 * Upstream Callers:
 *   - App\Controllers\Auth\AuthController (merchant onboarding registration)
 *   - App\Controllers\Admin\AdminSettingsController (tenant settings and profile management)
 *   - App\Controllers\Admin\SettingsHandlers\* (individual settings tabs)
 *   - App\Controllers\Public\PublicCompanyController (public tenant storefront and booking pages)
 *   - App\Services\Auth\UserRegistrationService (tenant provisioning workflow)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Services\SearchIndexService (synchronizing merchant catalogue search index)
 *
 * Database Tables:
 *   - `companies` (primary tenant entity, billing plans, subdomains, statuses)
 *   - `company_profile` (branding assets, visual hero sections, social links, colors)
 *   - `users` (tenant administrator login accounts)
 *   - `company_roles` (pre-seeded permission templates: Recepcia, Poskytovateľ, Manažér, Administrátor)
 *   - `business_categories` (category and subcategory taxonomy)
 *   - `categories` (per-company service groupings)
 *   - `services` (service definitions, pricing, durations, add-on flags)
 *   - `employees` (staff rosters)
 *   - `employee_services` (staff service qualification mappings)
 *   - `company_reviews` (customer feedback aggregates)
 *   - `user_favorites` (customer bookmark records)
 *   - `user_contacts` (customer merchant connections)
 *   - `company_notices` (bulletin board notices)
 *   - `company_custom_sections` (custom landing page layout components)
 */

namespace App\Models;

use App\Core\Classes\Database;
use Exception;

use function array_key_exists;
use function defined;
use function in_array;
use function strlen;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Modern Company Service Class
 *
 * Aggregate domain entity handling tenant merchant configuration, unique slug generation,
 * subscription tier module enforcement, and storefront presentation data.
 */
class Company
{
    /**
     * Initialize Company model with database connection dependency.
     *
     * @param Database $db Active PDO database instance
     */
    public function __construct(private Database $db)
    {
        // Property promotion initializes $this->db
    }

    /**
     * Generate a unique, clean, URL-safe slug from a business name.
     * Transliterates diacritics, strips non-alphanumeric chars, avoids reserved keywords and database collisions.
     *
     * @param string $name Merchant trade name
     * @param Database|null $db Optional Database instance for uniqueness checking
     * @return string Unique URL-safe slug
     */
    public static function generateUniqueSlug(string $name, ?Database $db = null): string
    {
        if ($db === null) {
            try {
                $db = Database::getInstance();
            } catch (\Throwable $e) {
                $db = null;
            }
        }

        $charMap = [
            'á' => 'a', 'ä' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e',
            'í' => 'i', 'ĺ' => 'l', 'ľ' => 'l', 'ň' => 'n', 'ó' => 'o', 'ô' => 'o',
            'ŕ' => 'r', 'ř' => 'r', 'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u',
            'ý' => 'y', 'ž' => 'z', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss',
            'Á' => 'a', 'Ä' => 'a', 'Č' => 'c', 'Ď' => 'd', 'É' => 'e', 'Ě' => 'e',
            'Í' => 'i', 'Ĺ' => 'l', 'Ľ' => 'l', 'Ň' => 'n', 'Ó' => 'o', 'Ô' => 'o',
            'Ŕ' => 'r', 'Ř' => 'r', 'Š' => 's', 'Ť' => 't', 'Ú' => 'u', 'Ů' => 'u',
            'Ý' => 'y', 'Ž' => 'z', 'Ö' => 'o', 'Ü' => 'u',
            '&' => ' ',
        ];

        $slug = strtr($name, $charMap);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slug);
            if ($converted !== false && is_string($converted)) {
                $slug = $converted;
            }
        }
        $slug = strtolower($slug);
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        if ($slug === '') {
            $slug = 'podnik';
        }

        $reserved = [
            'www', 'admin', 'panel', 'api', 'forum', 'blog', 'support',
            'help', 'mail', 'app', 'dev', 'main', 'test', 'demo',
            'sandbox', 'system', 'root'
        ];

        $isReserved = in_array($slug, $reserved, true);

        $existsInDb = function (string $candidate) use ($db): bool {
            if ($db === null) {
                return false;
            }
            try {
                $row = $db->fetchRow("SELECT id FROM companies WHERE subdomain = ? LIMIT 1", [$candidate]);
                return !empty($row);
            } catch (\Throwable $e) {
                return false;
            }
        };

        if ($isReserved) {
            $suffix = 1;
            do {
                $candidate = $slug . '-' . $suffix;
                $suffix++;
            } while (in_array($candidate, $reserved, true) || $existsInDb($candidate));

            return $candidate;
        }

        if (!$existsInDb($slug)) {
            return $slug;
        }

        $suffix = 2;
        do {
            $candidate = $slug . '-' . $suffix;
            $suffix++;
        } while (in_array($candidate, $reserved, true) || $existsInDb($candidate));

        return $candidate;
    }

    /**
     * Register a new company and its primary admin user within an atomic transaction.
     *
     * Validates input fields, password strength, subdomain format and reserved word avoidance,
     * computes trial expiration (21 days for paid tiers, active for free), inserts company and owner user,
     * seeds initial permission roles, and initiates catalog search indexing.
     *
     * @param array<string, mixed> $data Registration attributes (name, email, password, subdomain, street, city, zip, phone, etc.)
     * @return array{success: bool, company_id?: int, user_id?: int, username?: string, subdomain?: string, error?: string}
     */
    public function register(array $data): array
    {
        $data['name'] = trim($data['name'] ?? '');
        $data['email'] = strtolower(trim($data['email'] ?? ''));
        $data['subdomain'] = strtolower(trim($data['subdomain'] ?? ''));
        $data['firstname'] = trim($data['firstname'] ?? '');
        $data['lastname'] = trim($data['lastname'] ?? '');

        // Parse and validate active product modules
        $raw_modules = $data['active_modules'] ?? null;
        $modules = function_exists('company_default_modules') ? company_default_modules() : [
            'catalog_listing' => true,
            'booking' => true,
            'website' => true,
            'pos' => false,
            'ecommerce' => false,
            'courses' => false,
            'marketing' => false,
        ];
        if (is_array($raw_modules)) {
            foreach ($raw_modules as $k => $v) {
                $modules[$k] = (bool) $v;
            }
        }
        $comp_billing_plan = strtolower(trim((string)($data['billing_plan'] ?? 'starter')));
        if ($comp_billing_plan === 'free') {
            $modules['website'] = false;
        }
        if (empty($modules['catalog_listing']) && empty($modules['booking']) && empty($modules['website'])) {
            $modules['catalog_listing'] = true;
        }

        // Subdomain is required ONLY if the Website module is active
        $isWebsiteActive = !empty($modules['website']);
        if ($isWebsiteActive) {
            if (empty($data['subdomain'])) {
                return ['success' => false, 'error' => "Pole 'subdomain' je povinné."];
            }
        } else {
            if (empty($data['subdomain'])) {
                if (!empty($data['name'])) {
                    $data['subdomain'] = self::generateUniqueSlug($data['name'], $this->db);
                }
            }
        }

        $required = ['name', 'email', 'password', 'subdomain', 'firstname', 'lastname', 'street', 'city', 'zip', 'phone'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => "Pole '$field' je povinné."];
            }
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => "Neplatný formát emailu."];
        }

        if (get_option('sec_strong_passwords', '0') === '1') {
            if (strlen($data['password']) < 10 || !preg_match('/[A-Z]/', $data['password']) || !preg_match('/[0-9]/', $data['password']) || !preg_match('/[^a-zA-Z0-9]/', $data['password'])) {
                return ['success' => false, 'error' => "Heslo musí mať aspoň 10 znakov a obsahovať veľké písmeno, číslo a špeciálny znak."];
            }
        } else {
            if (strlen($data['password']) < 8) {
                return ['success' => false, 'error' => "Heslo musí mať aspoň 8 znakov."];
            }
            if (!preg_match('/[A-Za-z]/', $data['password']) || !preg_match('/[0-9]/', $data['password'])) {
                return ['success' => false, 'error' => "Heslo musí obsahovať aspoň jedno písmeno a jedno číslo."];
            }
        }

        if (strpos($data['password'], ' ') !== false) {
            return ['success' => false, 'error' => "Heslo nesmie obsahovať medzery."];
        }

        if (!preg_match('/^[a-zA-Z0-9-]+$/', $data['subdomain'])) {
            return ['success' => false, 'error' => "Neplatný formát subdomény."];
        }

        $reserved = ['www', 'admin', 'panel', 'api', 'forum', 'blog', 'support', 'help', 'mail', 'app', 'dev', 'main', 'test', 'demo', 'sandbox', 'system', 'root'];
        if (in_array($data['subdomain'], $reserved)) {
            return ['success' => false, 'error' => "Táto subdoména je rezervovaná a nie je možné ju použiť."];
        }

        $check = $this->db->fetchRow("SELECT id FROM companies WHERE subdomain = ? OR email = ? LIMIT 1", [$data['subdomain'], $data['email']]);
        if ($check) {
            return ['success' => false, 'error' => "Táto subdoména alebo email sa už používa."];
        }

        $this->db->beginTransaction();
        try {
            $pass_hash = password_hash($data['password'], PASSWORD_DEFAULT);
            $billing_plan = $data['billing_plan'] ?? 'starter';

            if ($billing_plan === 'free') {
                $status = 'active';
                $trial_ends = null;
            } else {
                $status = 'trial';
                $trial_ends = date('Y-m-d H:i:s', strtotime('+21 days'));
            }

            $marketing_source = $data['marketing_source'] ?? null;
            $modules_json = json_encode($modules, JSON_UNESCAPED_UNICODE);

            try {
                $this->db->execute(
                    "INSERT INTO companies (name, email, subdomain, street, city, zip, phone, billing_plan, subscription_status, trial_ends_at, marketing_source, active_modules) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$data['name'], $data['email'], $data['subdomain'], $data['street'], $data['city'], $data['zip'], $data['phone'], $billing_plan, $status, $trial_ends, $marketing_source, $modules_json]
                );
            } catch (\Throwable $e) {
                $this->db->execute(
                    "INSERT INTO companies (name, email, subdomain, street, city, zip, phone, billing_plan, subscription_status, trial_ends_at, marketing_source) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$data['name'], $data['email'], $data['subdomain'], $data['street'], $data['city'], $data['zip'], $data['phone'], $billing_plan, $status, $trial_ends, $marketing_source]
                );
            }
            $company_id = (int) $this->db->lastInsertId();

            if (function_exists('company_set_modules')) {
                company_set_modules($company_id, $modules);
            }

            $avatar = 'https://i.pravatar.cc/150?u=' . urlencode($data['email']);
            $this->db->execute(
                "INSERT INTO users (username, password, email, firstname, lastname, phone, role, company_id, user_profile) VALUES (?, ?, ?, ?, ?, ?, 'company_admin', ?, ?)",
                [$data['email'], $pass_hash, $data['email'], $data['firstname'], $data['lastname'], $data['phone'], $company_id, $avatar]
            );
            $user_id = (int) $this->db->lastInsertId();

            // Link owner_id to company
            $this->db->execute("UPDATE companies SET owner_id = ? WHERE id = ?", [$user_id, $company_id]);

            self::seedDefaultRoles($company_id, $this->db);

            new \App\Services\SearchIndexService()->reindexCompany($company_id);

            $this->db->commit();
            return [
                'success' => true,
                'company_id' => $company_id,
                'user_id' => $user_id,
                'username' => $data['email'],
                'subdomain' => $data['subdomain']
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("System error during company registration: $e");
            return ['success' => false, 'error' => "System error: " . $e->getMessage()];
        }
    }

    /**
     * Seed default roles for a newly created company.
     *
     * Pre-populates Reception, Service Provider, Manager, and Full Administrator roles
     * with standard permission matrices.
     *
     * @param int $company_id Newly provisioned company ID
     * @param Database|null $db Optional active database instance
     * @return void
     */
    public static function seedDefaultRoles(int $company_id, $db = null): void
    {
        if (!$db) {
            $db = Database::getInstance();
        }

        $roles = [
            [
                'name' => 'Recepcia',
                'permissions' => ['manage_reservations']
            ],
            [
                'name' => 'Poskytovateľ služieb',
                'permissions' => ['manage_reservations']
            ],
            [
                'name' => 'Manažér',
                'permissions' => ['manage_products', 'manage_employees', 'view_analytics', 'manage_reservations', 'manage_settings']
            ],
            [
                'name' => 'Plný Administrátor',
                'permissions' => ['manage_products', 'manage_employees', 'manage_billing', 'view_analytics', 'manage_reservations', 'manage_settings']
            ]
        ];

        foreach ($roles as $role) {
            $db->execute(
                "INSERT INTO company_roles (company_id, name, permissions) VALUES (?, ?, ?)",
                [$company_id, $role['name'], json_encode($role['permissions'])]
            );
        }
    }

    /**
     * Generate a public or custom domain preview link for a company.
     *
     * Respects active modules ('website', 'booking') and billing tier features (subdomain permission).
     *
     * @param int|null $company_id Company ID
     * @param string|null $subdomain Subdomain string
     * @return string Fully qualified HTTPS preview link URL
     */
    public function getPreviewLink(?int $company_id, ?string $subdomain = null): string
    {
        if (!$subdomain && $company_id) {
            $subdomain = Database::getInstance()->fetchValue("SELECT subdomain FROM companies WHERE id = ?", [$company_id]);
        }
        if (!$company_id && $subdomain) {
            $resolvedId = Database::getInstance()->fetchValue("SELECT id FROM companies WHERE subdomain = ?", [$subdomain]);
            if ($resolvedId) {
                $company_id = (int) $resolvedId;
            }
        }
        if (!$subdomain) {
            return '/';
        }
        $domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';

        if ($company_id && function_exists('company_has_module')) {
            $hasWebsite = company_has_module($company_id, 'website');
            $hasBooking = company_has_module($company_id, 'booking');
            if ($hasWebsite) {
                // Subdomain requirement: check if company has billing_plan and requires at least starter tier
                try {
                    $plan = Database::getInstance()->fetchValue("SELECT billing_plan FROM companies WHERE id = ?", [$company_id]);
                    if ($plan && function_exists('plan_has_feature') && !plan_has_feature((string)$plan, 'subdomain')) {
                        if ($hasBooking) {
                            return "https://$domain/book/$subdomain";
                        }
                        return "https://$domain/podnik/$subdomain";
                    }
                } catch (\Throwable $e) {
                }
                return "https://$subdomain.$domain";
            }
            if ($hasBooking) {
                return "https://$domain/book/$subdomain";
            }
            return "https://$domain/podnik/$subdomain";
        }

        return "https://$subdomain.$domain";
    }

    /**
     * Fetch complete profile data for a company including branding and location.
     *
     * @param int $company_id Target merchant company ID
     * @return array<string, mixed>|null Combined company and profile fields, or null
     */
    public function getProfileData(int $company_id): ?array
    {
        return Database::getInstance()->fetchRow(
            "SELECT p.*, c.name, c.name as company_name, c.category, c.subcategory, c.subcategory_id, c.subdomain, c.subdomain_changed, c.email, c.id, c.street as address, c.city, c.zip, c.ico, c.billing_plan, c.subscription_status 
             FROM companies c 
             LEFT JOIN company_profile p ON c.id = p.company_id 
             WHERE c.id = ?",
            [$company_id]
        );
    }

    /**
     * Update company settings, taxonomy categories, and landing page profile visual attributes.
     *
     * Resolves category/subcategory dependencies, updates `companies` and `company_profile`,
     * and triggers automatic reindexing in the catalog search index.
     *
     * @param int $company_id Target merchant company ID
     * @param array<string, mixed> $data Configuration and visual attributes map
     * @return bool True on success
     */
    public function updateProfile(int $company_id, array $data): bool
    {
        if (isset($data['subdomain'])) {
            $data['subdomain'] = strtolower($data['subdomain']);
        }

        $company_fields = ['name', 'subdomain', 'subdomain_changed', 'email', 'street', 'city', 'zip', 'phone', 'ico', 'category', 'subcategory', 'lat', 'lng'];

        // Resolve ID/Name dependencies
        if (isset($data['category_id'])) {
            $data['category'] = $this->db->fetchValue("SELECT name FROM business_categories WHERE id = ?", [$data['category_id']]);
            if (!in_array('category_id', $company_fields)) {
                $company_fields[] = 'category_id';
            }
            if (!in_array('category', $company_fields)) {
                $company_fields[] = 'category';
            }
        } elseif (isset($data['category'])) {
            $catId = $this->db->fetchValue("SELECT id FROM business_categories WHERE name = ? AND parent_id IS NULL LIMIT 1", [$data['category']]);
            $data['category_id'] = $catId ?: null;
            if (!in_array('category_id', $company_fields)) {
                $company_fields[] = 'category_id';
            }
        }

        if (isset($data['subcategory_id'])) {
            $data['subcategory'] = $this->db->fetchValue("SELECT name FROM business_categories WHERE id = ?", [$data['subcategory_id']]);
            if (!in_array('subcategory_id', $company_fields)) {
                $company_fields[] = 'subcategory_id';
            }
            if (!in_array('subcategory', $company_fields)) {
                $company_fields[] = 'subcategory';
            }
        } elseif (isset($data['subcategory'])) {
            $subcatId = $this->db->fetchValue("SELECT id FROM business_categories WHERE name = ? AND parent_id IS NOT NULL LIMIT 1", [$data['subcategory']]);
            $data['subcategory_id'] = $subcatId ?: null;
            if (!in_array('subcategory_id', $company_fields)) {
                $company_fields[] = 'subcategory_id';
            }
        }

        $company_updates = [];
        $company_params = [];
        foreach ($company_fields as $f) {
            if (array_key_exists($f, $data)) {
                $company_updates[] = "`$f` = ?";
                $company_params[] = $data[$f];
            }
        }
        if (!empty($company_updates)) {
            $company_params[] = $company_id;
            $this->db->execute("UPDATE companies SET " . implode(', ', $company_updates) . " WHERE id = ?", $company_params);
        }

        $profile_fields = [
            'hero_title',
            'hero_title_color',
            'hero_badge',
            'hero_description',
            'about_title',
            'about_subtitle',
            'about_label',
            'about_text',
            'about_text_2',
            'about_title_2',
            'about_text_3',
            'about_text_4',
            'about_highlight',
            'about_logo',
            'about_image_primary',
            'about_image_secondary',
            'services_title',
            'services_label',
            'contact_phone',
            'contact_email',
            'contact_address',
            'contact_hours',
            'contact_title',
            'contact_subtitle',
            'location_subtitle',
            'banner_image',
            'reviews_title',
            'reviews_label',
            'auth_visual_bg',
            'theme_layout',
            'social_instagram',
            'social_facebook',
            'social_tiktok',
            'social_web',
            'category',
            'sd_hero_title',
            'sd_hero_subtitle',
            'sd_show_related',
            'sd_show_reviews',
            'sd_show_showcase',
            'sd_show_addons',
            'primary_color',
            'secondary_color',
            'search_keywords'
        ];

        $exists = $this->db->fetchValue("SELECT company_id FROM company_profile WHERE company_id = ?", [$company_id]);
        if (!$exists) {
            $this->db->execute("INSERT INTO company_profile (company_id) VALUES (?)", [$company_id]);
        }

        $profile_updates = [];
        $profile_params = [];
        foreach ($profile_fields as $f) {
            if (isset($data[$f])) {
                $profile_updates[] = "`$f` = ?";
                $profile_params[] = $data[$f];
            }
        }
        if (!empty($profile_updates)) {
            $profile_params[] = $company_id;
            $this->db->execute("UPDATE company_profile SET " . implode(', ', $profile_updates) . " WHERE company_id = ?", $profile_params);
        }

        new \App\Services\SearchIndexService()->reindexCompany($company_id);

        return true;
    }

    /**
     * Get the total number of active employees for a company.
     *
     * @param int $company_id Target merchant company ID
     * @return int Active staff count
     */
    public function getEmployeeCount(int $company_id): int
    {
        return (int) Database::getInstance()->fetchValue(
            "SELECT COUNT(id) FROM employees WHERE company_id = ?",
            [$company_id]
        );
    }

    /**
     * Get all services for a company ordered by category name and service name.
     *
     * @param int $company_id Target company ID
     * @return array<int, array<string, mixed>> List of company services
     */
    public function getServices(int $company_id): array
    {
        return Database::getInstance()->fetchAll(
            "SELECT s.*, c.name as category_name 
             FROM services s 
             LEFT JOIN categories c ON s.category_id = c.id 
             WHERE s.company_id = ? 
             ORDER BY c.name, s.name",
            [$company_id]
        );
    }

    /**
     * Check if a user has favorited a company.
     *
     * @param int $user_id User ID
     * @param int $company_id Company ID
     * @return bool True if bookmarked
     */
    public function isFavorited(int $user_id, int $company_id): bool
    {
        return (bool) Database::getInstance()->fetchValue("SELECT 1 FROM user_favorites WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);
    }

    /**
     * Check if a user has a company in their contacts.
     *
     * @param int $user_id User ID
     * @param int $company_id Company ID
     * @return bool True if connected in contacts
     */
    public function isContact(int $user_id, int $company_id): bool
    {
        return (bool) Database::getInstance()->fetchValue("SELECT 1 FROM user_contacts WHERE user_id = ? AND company_id = ?", [$user_id, $company_id]);
    }

    /**
     * Add a service category to a company.
     *
     * @param int $company_id Merchant company ID
     * @param string $name Category title
     * @return int|false Generated category ID or false
     */
    public function addCategory(int $company_id, string $name): int|false
    {
        $success = $this->db->execute("INSERT INTO categories (company_id, name) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)", [$company_id, $name]);
        if ($success) {
            $id = (int) $this->db->lastInsertId();
            return $id ? (int) $id : false;
        }
        return false;
    }

    /**
     * Add a service to a company category.
     *
     * @param int $company_id Company ID
     * @param int $category_id Category ID
     * @param array<string, mixed> $svcData Service attributes (name, duration, price, description)
     * @return int|false Generated service ID or false
     */
    public function addService(int $company_id, int $category_id, array $svcData): int|false
    {
        $name = $svcData['name'];
        $duration = $svcData['duration'] ?? 30;
        $price = $svcData['price'] ?? 0;
        $desc = $svcData['description'] ?? ($svcData['desc'] ?? '');

        $success = $this->db->execute(
            "INSERT INTO services (company_id, category_id, name, duration, price, description) VALUES (?, ?, ?, ?, ?, ?)",
            [$company_id, $category_id, $name, $duration, $price, $desc]
        );

        if ($success) {
            new \App\Services\SearchIndexService()->reindexCompany($company_id);
            return (int) $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Get reviews summary for a company including count of high ratings and average score.
     *
     * @param int $company_id Target merchant company ID
     * @return array{total: int, good: int, average: float|null} Review statistics
     */
    public function getReviewsSummary(int $company_id): array
    {
        $total = (int) $this->db->fetchValue("SELECT COUNT(*) FROM company_reviews WHERE company_id = ?", [$company_id]);
        $good = (int) $this->db->fetchValue("SELECT COUNT(*) FROM company_reviews WHERE company_id = ? AND rating >= 4", [$company_id]);
        $avg = $this->db->fetchValue("SELECT AVG(rating) FROM company_reviews WHERE company_id = ?", [$company_id]);

        return [
            'total' => $total,
            'good' => $good,
            'average' => $avg !== false && $avg !== null ? (float) $avg : null
        ];
    }

    /**
     * Get filtered services for a company by category and add-on flag.
     *
     * @param int $company_id Company ID
     * @param int|null $category_id Optional category filter
     * @param bool $is_addon True for add-on services, false for standard services
     * @return array<int, array<string, mixed>> List of matching service records
     */
    public function getFilteredServices(int $company_id, ?int $category_id = null, bool $is_addon = false): array
    {
        $params = [$company_id];
        $where = "WHERE s.company_id = ? AND s.is_addon = " . ($is_addon ? "1" : "0");

        if ($category_id) {
            $where .= " AND s.category_id = ?";
            $params[] = $category_id;
        }

        $sql = "SELECT s.id, s.category_id, s.name, s.duration, s.price, s.description, s.image, s.warning, c.name AS category_name 
                FROM services s 
                LEFT JOIN categories c ON s.category_id = c.id 
                $where 
                ORDER BY s.category_id, s.name";

        return Database::getInstance()->fetchAll($sql, $params);
    }

    /**
     * Get employees for a company, optionally filtered by qualified service capability.
     *
     * @param int $company_id Company ID
     * @param int $service_id Optional service ID to restrict employees to qualified staff
     * @return array<int, array<string, mixed>> List of matching staff members
     */
    public function getEmployees(int $company_id, int $service_id = 0): array
    {
        $params = [$company_id];

        if ($service_id > 0) {
            $sql = "SELECT e.id, e.firstname, e.lastname, e.profile_image 
                    FROM employees e 
                    INNER JOIN employee_services es ON e.id = es.employee_id 
                    WHERE e.company_id = ? AND es.service_id = ? 
                    ORDER BY e.lastname, e.firstname";
            $params[] = $service_id;
        } else {
            $sql = "SELECT e.id, e.firstname, e.lastname, e.profile_image 
                    FROM employees e 
                    WHERE e.company_id = ? 
                    ORDER BY e.lastname, e.firstname";
        }

        return Database::getInstance()->fetchAll($sql, $params);
    }

    /**
     * Get addon services available for a company.
     *
     * @param int $company_id Company ID
     * @return array<int, array<string, mixed>> Add-on service records
     */
    public function getAddons(int $company_id): array
    {
        return Database::getInstance()->fetchAll(
            "SELECT id, name, duration, price, description, warning FROM services WHERE company_id = ? AND is_addon = 1 ORDER BY name",
            [$company_id]
        );
    }

    /**
     * Create an internal bulletin notice for a company.
     *
     * @param int $company_id Company ID
     * @param int $author_id User ID of the author
     * @param string $title Notice title
     * @param string $content Text body
     * @param string $type Notice severity/type ('info', 'warning', etc.)
     * @return bool True on success
     */
    public function createNotice(int $company_id, int $author_id, string $title, string $content, string $type): bool
    {
        return $this->db->execute(
            "INSERT INTO company_notices (company_id, author_id, title, content, type) VALUES (?, ?, ?, ?, ?)",
            [$company_id, $author_id, $title, $content, $type]
        ) !== false;
    }

    /**
     * Delete an internal bulletin notice.
     *
     * @param int $id Notice ID
     * @param int|null $company_id Optional company ID scope
     * @return bool True on success
     */
    public function deleteNotice(int $id, ?int $company_id = null): bool
    {
        if ($company_id === null) {
            return $this->db->execute("DELETE FROM company_notices WHERE id = ?", [$id]) !== false;
        }
        return $this->db->execute("DELETE FROM company_notices WHERE id = ? AND company_id = ?", [$id, $company_id]) !== false;
    }

    /**
     * Get custom sections defined for a company storefront landing page.
     *
     * @param int $company_id Merchant company ID
     * @return array<int, array<string, mixed>> Ordered list of custom sections
     */
    public function getCustomSections(int $company_id): array
    {
        return Database::getInstance()->fetchAll(
            "SELECT id, title, content, sort_order, is_active 
             FROM company_custom_sections 
             WHERE company_id = ? 
             ORDER BY sort_order ASC, id ASC",
            [$company_id]
        );
    }

    /**
     * Add a custom content section to a company landing page.
     *
     * @param int $company_id Company ID
     * @param array<string, mixed> $data Section attributes (title, content, is_active, sort_order)
     * @return int|false Generated section ID or false
     */
    public function addCustomSection(int $company_id, array $data): int|false
    {
        $title = $data['title'] ?? '';
        $content = $data['content'] ?? '';
        $is_active = isset($data['is_active']) ? (int) $data['is_active'] : 1;
        $sort_order = isset($data['sort_order']) ? (int) $data['sort_order'] : 0;

        $success = $this->db->execute(
            "INSERT INTO company_custom_sections (company_id, title, content, is_active, sort_order) VALUES (?, ?, ?, ?, ?)",
            [$company_id, $title, $content, $is_active, $sort_order]
        );

        return $success ? (int) $this->db->lastInsertId() : false;
    }

    /**
     * Update an existing custom content section.
     *
     * @param int $id Section ID
     * @param int $company_id Company ID
     * @param array<string, mixed> $data Updated section attributes
     * @return bool True on success
     */
    public function updateCustomSection(int $id, int $company_id, array $data): bool
    {
        $title = $data['title'] ?? '';
        $content = $data['content'] ?? '';
        $is_active = isset($data['is_active']) ? (int) $data['is_active'] : 1;
        $sort_order = isset($data['sort_order']) ? (int) $data['sort_order'] : 0;

        return $this->db->execute(
            "UPDATE company_custom_sections SET title = ?, content = ?, is_active = ?, sort_order = ? WHERE id = ? AND company_id = ?",
            [$title, $content, $is_active, $sort_order, $id, $company_id]
        ) !== false;
    }

    /**
     * Delete a custom content section.
     *
     * @param int $id Section ID
     * @param int $company_id Company ID
     * @return bool True on success
     */
    public function deleteCustomSection(int $id, int $company_id): bool
    {
        return $this->db->execute("DELETE FROM company_custom_sections WHERE id = ? AND company_id = ?", [$id, $company_id]) !== false;
    }
}
