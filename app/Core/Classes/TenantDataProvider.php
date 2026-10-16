<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\Database;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Media;
use Throwable;

use function defined;
use function intval;

/**
 * Loads, aggregates, and prepares tenant business profile data, operating hours,
 * services showcase, employee lists, and structured JSON-LD SEO schema.
 */
class TenantDataProvider
{
    /**
     * Batch queries operating hours, active products, and knowledge base entries for a tenant.
     *
     * @param int $company_id Unique company identifier
     * @return array{hours: array, products: array, knowledges: array} Aggregated lists map
     */
    private static function batchFetchSimpleLists(int $company_id): array
    {
        $db = Database::getInstance();
        return [
            'hours' => $db->fetchAll("SELECT * FROM opening_hours WHERE company_id = ? ORDER BY day_of_week", [$company_id]),
            'products' => $db->fetchAll("SELECT * FROM products WHERE company_id = ? AND is_active = 1 ORDER BY created_at DESC", [$company_id]),
            'knowledges' => $db->fetchAll("SELECT * FROM knowledges WHERE company_id = ? AND is_active = 1 ORDER BY created_at DESC", [$company_id]),
        ];
    }
    /**
     * Fetches all the necessary data for rendering a tenant profile page.
     *
     * @param int $company_id
     * @param bool $is_preview
     * @return array
     */
    public static function getTenantData(int $company_id, bool $is_preview = false): array
    {
        $data = [];
        if ($company_id > 0) {
            $company = $GLOBALS["app"]->get(Company::class)->getProfileData($company_id);
            $company['services'] = $GLOBALS["app"]->get(Company::class)->getServices($company_id);

            $services_map = [];
            foreach ($company['services'] as $s) {
                if (!empty($s['name']) && (!isset($s['is_active']) || $s['is_active'])) {
                    $services_map[mb_strtolower(trim($s['name']))] = $s['id'];
                }
            }

            try {
                $simpleLists = self::batchFetchSimpleLists($company_id);
                $company['hours'] = $simpleLists['hours'];
                $company['products'] = $simpleLists['products'];
                $company['knowledges'] = $simpleLists['knowledges'];
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $company['hours'] = [];
                $company['products'] = [];
                $company['knowledges'] = [];
            }

            $data['page_title'] = ($company['hero_title'] ?? $company['name'] ?? 'Vitajte') . " - Lavdin";

            // Stats
            $data['employee_count'] = Employee::getCount($company_id) ?: 0;
            $data['reservation_count'] = $GLOBALS['app']->get(Booking::class)->getActiveOrderCount($company_id) ?: 0;

            try {
                $review_stats = Database::getInstance()->fetchRow(
                    "SELECT COUNT(*) as total, SUM(CASE WHEN rating >= 4 THEN 1 ELSE 0 END) as good, AVG(rating) as avg_rating FROM company_reviews WHERE company_id = ?",
                    [$company_id]
                );
                $r_total = (int)($review_stats['total'] ?? 0);
                $r_good = (int)($review_stats['good'] ?? 0);
                $r_avg = $review_stats['avg_rating'] ?? null;
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $r_total = 0;
                $r_good = 0;
                $r_avg = null;
            }

            if ($r_avg !== null && $r_total > 0) {
                $company['hero_rating'] = round((float) $r_avg, 1);
                $data['satisfaction_pct'] = round(($company['hero_rating'] / 5.0) * 100);
            } else {
                $company['hero_rating'] = 0;
                $data['satisfaction_pct'] = 0;
            }
            $company['hero_reviews_count'] = intval($r_total);
            $data['total_reviews'] = intval($r_total);

            // Fetch Showcase Services
            $showcase_services = [];
            try {
                $showcase_services = Database::getInstance()->fetchAll(
                    "SELECT id, service_id, title, subtitle, description, image_url 
                    FROM company_showcase_services 
                    WHERE company_id = ? 
                    ORDER BY is_top DESC, sort_order ASC 
                    LIMIT 4",
                    [$company_id]
                );
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $showcase_services = [];
            }
            $data['showcase_services'] = $showcase_services;
            $data['services_map'] = $services_map;

            // Fetch Employees
            $employees_list = [];
            try {
                $employees_list = Employee::getAll($company_id);
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $employees_list = [];
            }
            $data['employees_list'] = $employees_list;

            // Fetch Gallery
            $gallery_items = [];
            try {
                $gallery_items = Database::getInstance()->fetchAll("SELECT g.image_path, g.title, g.category_id, gc.name as category_name FROM company_gallery g LEFT JOIN gallery_categories gc ON g.category_id = gc.id WHERE g.company_id = ? ORDER BY g.order_num ASC, g.id DESC", [$company_id]);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            $data['gallery_items'] = $gallery_items;

            // Fetch Custom Sections
            $company_custom_sections = [];
            try {
                $company_custom_sections = $GLOBALS["app"]->get(Company::class)->getCustomSections($company_id);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            $data['company_custom_sections'] = $company_custom_sections;

            // Owner details
            $company_admin_username = '';
            $company_owner = null;
            try {
                $company_owner = Database::getInstance()->fetchRow("SELECT id, username, firstname, lastname, user_profile FROM users WHERE company_id = ? AND role IN ('company_admin', 'superadmin') ORDER BY FIELD(role, 'company_admin', 'superadmin') ASC LIMIT 1", [$company_id]);
                if ($company_owner) {
                    $company_admin_username = $company_owner['username'];
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            $data['company_admin_username'] = $company_admin_username;
            $data['company_owner'] = $company_owner;

            // Fetch Q&A for Authenticity
            $qa_list = [];
            try {
                $qa_list = Database::getInstance()->fetchAll("SELECT rq.question_text, ca.answer_text FROM company_answers ca JOIN routine_questions rq ON ca.question_id = rq.id WHERE ca.company_id = ? ORDER BY ca.created_at DESC LIMIT 5", [$company_id]);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            $data['qa_list'] = $qa_list;
            $data['has_qa'] = !empty($qa_list);

            $data['company'] = $company;
        } else {
            // Preview Mode
            if (empty($is_preview)) {
                $company = [
                    'name' => 'Pseudo Prevádzka',
                    'hero_title' => 'Vitajte v ukážke',
                    'hero_description' => 'Toto je ilustračná stránka, ktorú uvidíte po dokončení nastavení.',
                    'hero_badge' => 'Prémiový Salón',
                    'services' => [],
                    'hero_rating' => 5.0,
                    'hero_reviews_count' => 0,
                    'banner_image' => ''
                ];
                $data['page_title'] = "Zobrazuje sa ilustračná prevádzka";
            } else {
                $company = [];
                $data['page_title'] = "Náhľad - Prehľad";
            }

            $data['company'] = $company;
            $data['employee_count'] = 5;
            $data['reservation_count'] = 1200;
            $data['satisfaction_pct'] = 98;
            $data['total_reviews'] = 0;
            $data['gallery_items'] = [];
            $data['company_custom_sections'] = [];
            $data['showcase_services'] = [];
            $data['services_map'] = [];
            $data['employees_list'] = [];
            $data['company_admin_username'] = '';
            $data['company_owner'] = null;
            $data['qa_list'] = [];
            $data['has_qa'] = false;
        }

        $banner_image = Media::getCompanyUrl($data['company']['banner_image'] ?? $data['company']['main_image'] ?? '', '/assets/images/placeholders/service.jpg');
        $data['banner_image'] = $banner_image;

        $data['social_instagram'] = trim($data['company']['instagram'] ?? $data['company']['social_instagram'] ?? $data['company']['instagram_url'] ?? '');
        $data['social_facebook'] = trim($data['company']['facebook'] ?? $data['company']['social_facebook'] ?? $data['company']['facebook_url'] ?? '');
        $data['social_tiktok'] = trim($data['company']['tiktok'] ?? $data['company']['social_tiktok'] ?? $data['company']['tiktok_url'] ?? '');

        $is_fav = false;
        $is_contact = false;
        if (isset($_SESSION['user_id'], $company_id) && $company_id > 0) {
            $is_fav = $GLOBALS["app"]->get(Company::class)->isFavorited($_SESSION['user_id'], $company_id);
            $is_contact = $GLOBALS["app"]->get(Company::class)->isContact($_SESSION['user_id'], $company_id);
        }
        $data['is_fav'] = $is_fav;
        $data['is_contact'] = $is_contact;

        // SEO Schema Generation (LocalBusiness + Services OfferCatalog + AggregateRating)
        $ratingData = [
            'rating' => (float)($data['company']['hero_rating'] ?? 0),
            'count' => (int)($data['company']['hero_reviews_count'] ?? 0)
        ];
        $schema = \App\Services\SeoSchemaService::buildLocalBusinessSchema(
            $data['company'],
            $data['company']['services'] ?? [],
            $data['company']['hours'] ?? [],
            $ratingData
        );
        $data['seo_json_ld'] = $schema;

        $armor = defined('APP_ARMOR') ? APP_ARMOR : '';
        $data['extra_head'] = "\n<!-- SEO Schema -->\n" . \App\Services\SeoSchemaService::renderJsonLdTag($schema, $armor);
        $data['page_description'] = strip_tags($data['company']['hero_description'] ?? '');
        $data['og_description'] = $data['page_description'];

        return $data;
    }
}
