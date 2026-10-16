<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Full-Text Search Index Maintenance Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\SuperAdmin\SuperAdminCompanies (updates search index upon company creation/modification)
 *   - App\Services\QueueWorker (asynchronous index rebuilds via background worker)
 *   - App\Controllers\Admin\CompanyController (triggers index updates on profile edits)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: Queries multi-table company data and upserts normalized search index
 * - Database Tables:
 *   - company_search_index: Search lookup table storing flattened normalized search_text, category, geo coordinates
 *   - companies, company_profile, business_categories, services, products: Source entities aggregated for indexing
 */

namespace App\Services;

use App\Core\Classes\Database;
use Throwable;

use function array_column;
use function defined;
use function error_log;
use function implode;
use function in_array;
use function preg_replace;
use function strtolower;
use function trim;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * SearchIndexService
 * Responsible for maintaining the company_search_index table.
 * It flattens all searchable information for a company into a single normalized text column.
 *
 * Denormalizes merchant name, city, address, category synonyms, active service names,
 * product catalogs, and custom keywords into a unified search document with duplicate key upserting.
 */
class SearchIndexService
{
    /**
     * Database service instance.
     *
     * @var Database
     */
    private Database $db;

    /**
     * SearchIndexService constructor.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Rebuilds the search index for a single company.
     *
     * Gathers all company details, verifies active subscription status (removing suspended/canceled companies),
     * concatenates category synonyms, services, and products, cleans text via regex, and upserts into index.
     *
     * @param int $companyId Target company primary key
     * @return void
     */
    public function reindexCompany(int $companyId): void
    {
        try {
            // Fetch company basic data
            $company = $this->db->fetchRow("
                SELECT c.id, c.name, c.category_id, c.city, c.lat, c.lng, c.is_verified, 
                       c.subscription_status, c.trial_ends_at
                FROM companies c 
                WHERE c.id = ?
            ", [$companyId]);

            if (!$company) {
                // If company doesn't exist, remove from index
                $this->db->execute("DELETE FROM company_search_index WHERE company_id = ?", [$companyId]);
                return;
            }

            // Check if active (not suspended, canceled, etc.)
            $status = $company['subscription_status'];
            if (in_array($status, ['suspended', 'canceled', 'past_due', 'unpaid'])) {
                $this->db->execute("DELETE FROM company_search_index WHERE company_id = ?", [$companyId]);
                return;
            }

            // Fetch profile data
            $profile = $this->db->fetchRow("
                SELECT contact_address, hero_description, about_text, hero_rating, search_keywords
                FROM company_profile 
                WHERE company_id = ?
            ", [$companyId]);

            // Fetch category & subcategory names and synonyms
            $categoryName = '';
            if (!empty($company['category_id'])) {
                $cat = $this->db->fetchRow("SELECT name, synonyms FROM business_categories WHERE id = ?", [$company['category_id']]);
                if ($cat) {
                    $categoryName .= $cat['name'] . ' ' . ($cat['synonyms'] ?? '') . ' ';
                }
            }
            if (!empty($company['subcategory_id'])) {
                $subcat = $this->db->fetchRow("SELECT name, synonyms FROM business_categories WHERE id = ?", [$company['subcategory_id']]);
                if ($subcat) {
                    $categoryName .= $subcat['name'] . ' ' . ($subcat['synonyms'] ?? '');
                }
            }

            // Fetch services/products
            $services = $this->db->fetchAll("
                SELECT name FROM services 
                WHERE company_id = ? AND is_active = 1
            ", [$companyId]);

            $products = $this->db->fetchAll("
                SELECT name FROM products 
                WHERE company_id = ? AND is_active = 1
            ", [$companyId]);

            $serviceNames = [
                ...array_column($services, 'name'),
                ...array_column($products, 'name')
            ];

            // Build the flattened search text
            $searchParts = [
                $company['name'],
                $company['city'],
                $profile['contact_address'] ?? '',
                $categoryName,
                implode(' ', $serviceNames),
                $profile['hero_description'] ?? '',
                $profile['search_keywords'] ?? '',
            ];

            // Normalize: lower case, remove punctuation, merge spaces
            $searchText = strtolower(implode(' ', $searchParts));
            $searchText = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $searchText);
            $searchText = preg_replace('/\s+/', ' ', $searchText);
            $searchText = trim($searchText);

            // Rating
            $rating = isset($profile['hero_rating']) && (float)$profile['hero_rating'] > 0 ? (float)$profile['hero_rating'] : 0;

            // Upsert into company_search_index
            $this->db->execute("
                INSERT INTO company_search_index 
                (company_id, search_text, category_id, city, is_verified, rating, lat, lng) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                search_text = VALUES(search_text),
                category_id = VALUES(category_id),
                city = VALUES(city),
                is_verified = VALUES(is_verified),
                rating = VALUES(rating),
                lat = VALUES(lat),
                lng = VALUES(lng)
            ", [
                $company['id'],
                $searchText,
                $company['category_id'] ?: null,
                $company['city'],
                $company['is_verified'],
                $rating,
                $company['lat'],
                $company['lng']
            ]);

        } catch (Throwable $e) {
            error_log("SearchIndexService Error (Company $companyId): " . $e->getMessage());
        }
    }

    /**
     * Rebuilds the search index for ALL active companies.
     * Useful for manual re-indexing or initial setup.
     *
     * Iterates over all company IDs in the database and reindexes each individually.
     *
     * @return int Number of companies processed
     */
    public function reindexAll(): int
    {
        $companies = $this->db->fetchAll("SELECT id FROM companies");
        $count = 0;
        foreach ($companies as $c) {
            $this->reindexCompany((int)$c['id']);
            $count++;
        }
        return $count;
    }
}
