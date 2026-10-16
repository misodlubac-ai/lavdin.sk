<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\SearchEngine;
use App\Core\Classes\SessionContext;
use App\Core\Classes\Database;
use Throwable;
use App\Core\Classes\BaseController;
use App\Models\Review;
use App\Models\Company;
use App\Core\Http\Request;
use App\Core\Http\Response;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Company Catalog & Tenant Management API Controller handling public company lookups, subdomain checks,
 * directory search (`SearchEngine`), showcase services, custom profile sections, and subscription downgrades.
 *
 * Depends on:
 * - `App\Models\Company`, `App\Models\Review`, `App\Core\Classes\SearchEngine`, `App\Core\Classes\SessionContext`, `App\Core\Classes\Database`
 * - Tables: `companies`, `company_profile`, `company_showcase_services`, `company_custom_sections`
 */
class ApiCompanyController extends \App\Core\Classes\BaseController
{
    /**
     * Resolves the active `company_id` from query parameters (`company`, `company_id`, `subdomain`) or active subdomain globals.
     *
     * @return int|null
     */
    private function resolveCompanyId(): ?int
    {
        if (!empty(request()->get('company'))) {
            return (int) request()->get('company');
        }
        if (!empty(request()->get('company_id'))) {
            return (int) request()->get('company_id');
        }

        $subdomain = request()->get('subdomain') ?? '';
        if (empty($subdomain)) {
            global $current_subdomain, $is_subdomain;
            if ($is_subdomain) {
                $subdomain = $current_subdomain;
            } else {
                return 63; // Fallback for dev/main
            }
        }

        if ($subdomain === '') {
            return null;
        }

        return (int) Database::getInstance()->fetchValue("SELECT id FROM companies WHERE subdomain = ?", [$subdomain]);
    }

    /**
     * Checks whether a requested tenant subdomain slug is valid, unreserved, and available.
     *
     * @return void
     */
    public function checkSubdomain(): void
    {
        $this->requireMethod('GET');
        $domain = request()->get('domain') ?? '';

        // Sanitize the domain to only lowercase alphanumeric and dashes
        $domain = strtolower(trim($domain));
        $domain = preg_replace('/[^a-z0-9-]/', '', $domain);

        if (empty($domain)) {
            $this->jsonResponse(false, [], 'Neplatná doména.', 400);
        }

        // List of reserved subdomains
        $reserved = ['www', 'admin', 'panel', 'api', 'forum', 'blog', 'support', 'help', 'mail', 'app', 'dev', 'main', 'test', 'demo', 'sandbox'];
        if (in_array($domain, $reserved)) {
            $this->jsonResponse(true, ['available' => false]);
            return;
        }

        $exists = Database::getInstance()->fetchValue("SELECT id FROM companies WHERE subdomain = ?", [$domain]);

        $this->jsonResponse(true, [
            'available' => !$exists,
            'subdomain' => $domain
        ]);
    }

    /**
     * Returns an alphabetical list of all companies (`id`, `name`, `subdomain`).
     *
     * @param Request $request
     * @return Response
     */
    public function list(Request $request): Response
    {
        $db = Database::getInstance();
        $sql = "SELECT id, name, subdomain FROM companies ORDER BY name";
        $companies = $db->fetchAll($sql);

        log_action("Companies API - Fetched", null, ["count" => count($companies)]);
        return Response::json([
            'success' => true,
            'data' => $companies
        ]);
    }

    /**
     * Fetches the public profile, hero/about content, review summary, and contact hours for a resolved company.
     *
     * @return void
     */
    public function profile(): void
    {
        $this->requireMethod('GET');

        $companyId = $this->resolveCompanyId();
        if (!$companyId) {
            log_action("Profile - Company not found");
            $this->jsonResponse(false, [], 'Company not found', 200);
        }

        $row = $this->container->get(Company::class)->getProfileData($companyId);

        if (!$row) {
            $row = [
                'company_id' => $companyId,
                'theme_layout' => 'theme_compact.php'
            ];
            log_action("Profile - No profile data, returning defaults", null, ["company_id" => $companyId]);
        }

        $reviewSummary = $this->container->get(Company::class)->getReviewsSummary($companyId);
        $realAvg = isset($reviewSummary['average']) ? number_format((float) $reviewSummary['average'], 1, '.', '') : '5.0';
        $realCount = $reviewSummary['total'] ?? 0;

        $contactHours = null;
        if (!empty($row['contact_hours'])) {
            $decoded = json_decode($row['contact_hours'], true);
            $contactHours = json_last_error() === JSON_ERROR_NONE ? $decoded : $row['contact_hours'];
        }

        log_action("Profile - Fetched", null, ["company_id" => $companyId]);

        $companyStatus = Database::getInstance()->fetchValue("SELECT subscription_status FROM companies WHERE id = ?", [$companyId]);

        $this->jsonResponse(true, [
            'company_id' => (int) $companyId,
            'is_suspended' => ($companyStatus === 'suspended'),
            'hero_title' => $row['hero_title'] ?? '',
            'hero_badge' => $row['hero_badge'] ?? '',
            'hero_description' => $row['hero_description'] ?? '',
            'hero_rating' => $realAvg,
            'hero_reviews_count' => $realCount,
            'about_title' => $row['about_title'] ?? '',
            'about_subtitle' => $row['about_subtitle'] ?? '',
            'about_text' => $row['about_text'] ?? '',
            'about_text_2' => $row['about_text_2'] ?? '',
            'about_text_3' => $row['about_text_3'] ?? '',
            'about_text_4' => $row['about_text_4'] ?? '',
            'about_highlight' => $row['about_highlight'] ?? '',
            'about_logo' => $row['about_logo'] ?? '',
            'about_image_primary' => $row['about_image_primary'] ?? '',
            'about_image_secondary' => $row['about_image_secondary'] ?? '',
            'services_title' => $row['services_title'] ?? '',
            'services_label' => $row['services_label'] ?? '',
            'contact_phone' => $row['contact_phone'] ?? '',
            'contact_email' => $row['contact_email'] ?? '',
            'contact_address' => $row['contact_address'] ?? '',
            'contact_hours' => $contactHours,
            'banner_image' => $row['banner_image'] ?? '',
            'reviews_title' => $row['reviews_title'] ?? '',
            'contact_title' => $row['contact_title'] ?? '',
            'contact_subtitle' => $row['contact_subtitle'] ?? '',
            'location_subtitle' => $row['location_subtitle'] ?? '',
            'auth_visual_bg' => $row['auth_visual_bg'] ?? '',
            'theme_layout' => $row['theme_layout'] ?? 'theme_compact.php'
        ]);
    }

    /**
     * Returns available booking add-on services for a company (`Company::getAddons()`).
     *
     * @return void
     */
    public function addons(): void
    {
        $this->requireMethod('GET');
        $company_id = request()->has('company_id') ? (int) request()->get('company_id') : 0;

        if (!$company_id) {
            $this->jsonResponse(false, [], 'Chýba company_id', 400);
        }

        try {
            $addons = $this->container->get(Company::class)->getAddons($company_id);
            $this->jsonResponse(true, $addons);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in CompanyController@addons: " . $e->getMessage());
            $this->jsonResponse(false, [], "Chyba servera", 500);
        }
    }

    /**
     * Returns active employees for a company, optionally filtered by `service_id` (`Company::getEmployees()`).
     *
     * @return void
     */
    public function employees(): void
    {
        $this->requireMethod('GET');
        $company_id = request()->has('company_id') ? (int) request()->get('company_id') : 0;
        $service_id = request()->has('service_id') ? (int) request()->get('service_id') : 0;

        if (!$company_id) {
            log_action("Employees - Missing company_id");
            $this->jsonResponse(false, [], 'Missing company_id', 400);
        }

        try {
            $employees = $this->container->get(Company::class)->getEmployees($company_id, $service_id);
            log_action("Employees - Fetched", null, ["company_id" => $company_id, "service_id" => $service_id, "count" => count($employees)]);
            $this->jsonResponse(true, $employees);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in CompanyController@employees: " . $e->getMessage());
            $this->jsonResponse(false, [], "Chyba servera: " . $e->getMessage(), 500);
        }
    }

    /**
     * Fetches the 20 most recent customer reviews for a company (`Review::getCompanyReviews()`).
     *
     * @return void
     */
    public function reviews(): void
    {
        $this->requireMethod('GET');
        $companyId = request()->has('company_id') ? (int) request()->get('company_id') : 0;
        if ($companyId <= 0) {
            log_action("Reviews - Invalid company_id", null, ["company_id" => $companyId]);
            $this->jsonResponse(false, [], 'Chyba company_id.', 400);
        }

        $items = Review::getCompanyReviews($companyId, 20, 0);

        $formattedItems = array_map(function ($row) {
            return [
                'rating' => isset($row['rating']) ? (int) $row['rating'] : null,
                'comment' => $row['comment'] ?? '',
                'created_at' => $row['created_at'] ?? null,
                'email' => '', // Not stored in company_reviews
                'name' => $row['user_name'] ?? 'Zákazník'
            ];
        }, $items);

        log_action("Reviews - Fetched", null, ["company_id" => $companyId, "count" => count($formattedItems)]);
        $this->jsonResponse(true, $formattedItems);
    }

    /**
     * Fetches active bookable services for a company, optionally filtered by `category_id` (`Company::getFilteredServices()`).
     *
     * @return void
     */
    public function services(): void
    {
        $this->requireMethod('GET');
        $companyId = request()->has('company_id') ? (int) request()->get('company_id') : 0;
        $categoryId = request()->has('category_id') ? (int) request()->get('category_id') : 0;

        if (!$companyId) {
            log_action("Services - Missing company_id");
            $this->jsonResponse(false, [], 'Missing company_id', 400);
        }

        try {
            $services = $this->container->get(Company::class)->getFilteredServices($companyId, $categoryId ?: null, false);
            log_action("Services - Fetched", null, ["company_id" => $companyId, "count" => count($services)]);
            $this->jsonResponse(true, $services);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in CompanyController@services: " . $e->getMessage());
            $this->jsonResponse(false, [], "Chyba servera", 500);
        }
    }

    /**
     * Executes a full-text and geospatial directory search across companies and services via `SearchEngine::search()`.
     *
     * @return void
     */
    public function search(): void
    {
        $this->requireMethod('GET');
        $query = mb_substr(trim(request()->get('q') ?? ''), 0, 200);
        $city = trim(request()->get('city') ?? 'any');
        $radius = (int) (request()->get('radius') ?? 50); // Default radius in km
        $category = trim(request()->get('category') ?? 'any');
        $user_lat = request()->get('user_lat') ?? null;
        $user_lng = request()->get('user_lng') ?? null;

        if (empty($query) && $city === 'any' && $category === 'any') {
            $this->jsonResponse(true, []);
        }

        $searchEngine = new SearchEngine();

        try {
            $results = $searchEngine->search([
                'q' => $query,
                'city' => $city,
                'radius' => $radius,
                'category' => $category,
                'user_lat' => $user_lat,
                'user_lng' => $user_lng
            ], 30, 0);

            $this->jsonResponse(true, $results);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in CompanyController@search: " . $e->getMessage());
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Ensures the `company_showcase_services` table exists before querying showcase items.
     *
     * @param Database|null $db
     * @return void
     */
    private function ensureShowcaseTable(?Database $db = null): void
    {
        $db = $db ?? Database::getInstance();
        $db->execute("CREATE TABLE IF NOT EXISTS company_showcase_services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            subtitle VARCHAR(255) NULL,
            description TEXT NULL,
            image_url TEXT NULL,
            sort_order INT DEFAULT 0,
            is_top TINYINT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(company_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Returns highlighted showcase services (`company_showcase_services`) for a company profile.
     *
     * @return void
     */
    public function showcase(): void
    {
        $this->requireMethod('GET');
        $companyId = $this->resolveCompanyId();
        if (!$companyId) {
            $this->jsonResponse(true, []);
        }

        $db = Database::getInstance();
        $this->ensureShowcaseTable($db);

        $items = $db->fetchAll(
            "SELECT id, company_id, title, subtitle, description, image_url, sort_order, is_top 
             FROM company_showcase_services 
             WHERE company_id = ? 
             ORDER BY is_top DESC, sort_order ASC, id ASC",
            [$companyId]
        );

        log_action("Showcase - Fetched", null, ["company_id" => $companyId, "count" => count($items)]);
        $this->jsonResponse(true, $items);
    }

    /**
     * Cancels the company's active Stripe subscription (if any) and downgrades `billing_plan` to `'free'`.
     *
     * @return void
     */
    public function downgrade(): void
    {
        $this->requireMethod('POST');
        $this->requirePermission('manage_company');
        $this->requireCsrf();

        $user_id = $_SESSION['user_id'];
        $company_id = $_SESSION['company_id'];
        $db = Database::getInstance();

        try {
            $comp_row = $db->fetchRow("SELECT stripe_subscription_id FROM companies WHERE id = ?", [$company_id]);
            $sub_id = $comp_row['stripe_subscription_id'] ?? null;

            if ($sub_id && $sub_id !== 'mock_sub') {
                $stripe_secret = function_exists('get_stripe_config_val') ? get_stripe_config_val('stripe_secret_key') : get_option('stripe_secret_key');
                if ($stripe_secret) {
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/subscriptions/$sub_id");
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
                    curl_setopt($ch, CURLOPT_USERPWD, "$stripe_secret:");
                    $resp = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                    if ($http_code != 200) {
                        error_log("Stripe API Error cancelling subscription: " . $resp);
                    }
                }
            }

            $db->beginTransaction();
            $db->execute("UPDATE companies SET billing_plan = 'free', subscription_status = 'active', stripe_subscription_id = NULL, trial_ends_at = NULL, manual_tier_ends_at = NULL WHERE id = ?", [$company_id]);

            // Update role only if it's not superadmin
            if ($_SESSION['role'] !== 'superadmin') {
                $_SESSION['role'] = 'company_admin';
                $db->execute("UPDATE users SET role = 'company_admin' WHERE id = ?", [$user_id]);
            }
            $db->commit();

            $this->jsonResponse(true, ['redirect' => '/admin/']);

        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            if (isset($db) && $db->getPDO()->inTransaction()) {
                $db->rollBack();
            }
            error_log("API Error in CompanyController@downgrade: " . $e->getMessage());
            $this->jsonResponse(false, [], "Chyba pri zrušení firmy: " . $e->getMessage(), 500);
        }
    }

    /**
     * Placeholder endpoint for subscription plan upgrade (returns HTTP 501 Not Implemented).
     *
     * @return void
     */
    public function upgrade(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        $this->jsonResponse(false, [], 'Zatiaľ nie je implementované.', 501);
    }

    /**
     * Placeholder endpoint for company verification (returns HTTP 501 Not Implemented).
     *
     * @return void
     */
    public function verify(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        $this->jsonResponse(false, [], 'Zatiaľ nie je implementované.', 501);
    }

    /**
     * Placeholder endpoint for toggling company live visibility (returns HTTP 501 Not Implemented).
     *
     * @return void
     */
    public function toggleLive(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        $this->jsonResponse(false, [], 'Zatiaľ nie je implementované.', 501);
    }

    /**
     * Manages custom landing page content sections (`add_custom_section`, `update_custom_section_field`, `delete_custom_section`).
     *
     * @return void
     */
    public function customSections(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $sessionContext = $this->container->get(\SessionContext::class);

        if (!$sessionContext->isLoggedIn || !in_array($sessionContext->role, ['company_admin', 'superadmin'])) {
            $this->jsonResponse(false, [], 'Nemáte oprávnenie.', 403);
        }

        $companyId = $sessionContext->companyId;
        if (!$companyId) {
            $this->jsonResponse(false, [], 'Firma nenájdená.', 404);
        }

        $action = request()->post('action');
        $companyModel = $this->container->get(\App\Models\Company::class);

        if ($action === 'add_custom_section') {
            $title = request()->post('section_title') ?? 'Nová sekcia';
            $content = request()->post('section_content') ?? 'Zadajte text...';
            $isActive = (int)(request()->post('section_is_active') ?? 1);
            $sortOrder = (int)(request()->post('section_sort_order') ?? 0);

            $id = $companyModel->addCustomSection($companyId, [
                'title' => $title,
                'content' => $content,
                'is_active' => $isActive,
                'sort_order' => $sortOrder
            ]);

            if ($id) {
                $this->jsonResponse(true, ['id' => $id], 'Sekcia pridaná.');
            } else {
                $this->jsonResponse(false, [], 'Nepodarilo sa pridať sekciu.', 500);
            }
        } elseif ($action === 'update_custom_section_field') {
            $sectionId = (int)request()->post('section_id');
            $field = request()->post('field');
            $value = request()->post('value');

            if (!$sectionId || !in_array($field, ['title', 'content'])) {
                $this->jsonResponse(false, [], 'Neplatné údaje.', 400);
            }

            $sections = $companyModel->getCustomSections($companyId);
            $existing = null;
            foreach ($sections as $s) {
                if ($s['id'] == $sectionId) {
                    $existing = $s;
                    break;
                }
            }

            if (!$existing) {
                $this->jsonResponse(false, [], 'Sekcia nenájdená.', 404);
            }

            $existing[$field] = $value;

            $success = $companyModel->updateCustomSection($sectionId, $companyId, [
                'title' => $existing['title'],
                'content' => $existing['content'],
                'is_active' => $existing['is_active'],
                'sort_order' => $existing['sort_order']
            ]);

            if ($success) {
                $this->jsonResponse(true, [], 'Sekcia upravená.');
            } else {
                $this->jsonResponse(false, [], 'Nepodarilo sa upraviť sekciu.', 500);
            }
        } elseif ($action === 'delete_custom_section') {
            $sectionId = (int)request()->post('section_id');
            if (!$sectionId) {
                $this->jsonResponse(false, [], 'Neplatné údaje.', 400);
            }

            $success = $companyModel->deleteCustomSection($sectionId, $companyId);
            if ($success) {
                $this->jsonResponse(true, [], 'Sekcia vymazaná.');
            } else {
                $this->jsonResponse(false, [], 'Nepodarilo sa vymazať sekciu.', 500);
            }
        }

        $this->jsonResponse(false, [], 'Neznáma akcia.', 400);
    }

    /**
     * Updates the company's custom subdomain slug (restricted to non-free billing plans).
     *
     * @return void
     */
    public function updateDomain(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $sessionContext = $this->container->get(SessionContext::class);

        if (!$sessionContext->isLoggedIn || !in_array($sessionContext->role, ['company_admin', 'superadmin'])) {
            $this->jsonResponse(false, [], 'Nemáte oprávnenie.', 403);
        }

        $companyId = $sessionContext->companyId;
        if (!$companyId) {
            $this->jsonResponse(false, [], 'Firma nenájdená.', 404);
        }

        $domain = request()->post('domain') ?? '';
        $domain = strtolower(trim($domain));
        $domain = preg_replace('/[^a-z0-9-]/', '', $domain);

        if (empty($domain)) {
            $this->jsonResponse(false, [], 'Neplatná doména.', 400);
        }

        $reserved = ['www', 'admin', 'panel', 'api', 'forum', 'blog', 'support', 'help', 'mail', 'app', 'dev', 'main', 'test', 'demo', 'sandbox'];
        if (in_array($domain, $reserved)) {
            $this->jsonResponse(false, [], 'Doména je rezervovaná.', 400);
        }

        $db = Database::getInstance();
        $exists = $db->fetchValue("SELECT id FROM companies WHERE subdomain = ? AND id != ?", [$domain, $companyId]);
        if ($exists) {
            $this->jsonResponse(false, [], 'Doména je už obsadená.', 400);
        }

        // Only allow if premium tier
        $plan = $db->fetchValue("SELECT billing_plan FROM companies WHERE id = ?", [$companyId]);
        if ($plan === 'free') {
            $this->jsonResponse(false, [], 'Zmena webovej adresy nie je povolená pre Free plán.', 403);
        }

        $db->execute("UPDATE companies SET subdomain = ? WHERE id = ?", [$domain, $companyId]);

        $this->jsonResponse(true, ['subdomain' => $domain, 'redirect' => '/admin/'], 'Webová adresa bola úspešne uložená.');
    }

    /**
     * Checks whether a candidate subdomain is available for the current company (`companies.subdomain`).
     *
     * @return void
     */
    public function checkDomain(): void
    {
        $this->requireMethod('GET');
        $sessionContext = $this->container->get(SessionContext::class);

        $domain = request()->get('domain') ?? '';
        $domain = strtolower(trim($domain));
        $domain = preg_replace('/[^a-z0-9-]/', '', $domain);

        if (empty($domain)) {
            $this->jsonResponse(false, [], 'Neplatná doména.', 400);
        }

        $reserved = ['www', 'admin', 'panel', 'api', 'forum', 'blog', 'support', 'help', 'mail', 'app', 'dev', 'main', 'test', 'demo', 'sandbox'];
        if (in_array($domain, $reserved)) {
            $this->jsonResponse(false, [], 'Doména je rezervovaná.', 400);
        }

        $companyId = $sessionContext->companyId ?? 0;
        $db = Database::getInstance();
        $exists = $db->fetchValue("SELECT id FROM companies WHERE subdomain = ? AND id != ?", [$domain, $companyId]);

        if ($exists) {
            $this->jsonResponse(false, [], 'Doména je už obsadená.', 200); // 200 OK because it's a valid check response
        }

        $this->jsonResponse(true, ['available' => true], 'Doména je voľná.');
    }
}
