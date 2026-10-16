<?php

declare(strict_types=1);

/**
 * Lavdin Platform - SuperAdmin Category Management Service
 *
 * @package   App\Services\SuperAdmin
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\SuperAdmin\CategoriesController (administrative category CRUD and hierarchy tree view)
 *   - App\Controllers\Api\CategoryController (public catalog navigation and search filtering)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: Singleton DB instance
 * - Database Tables:
 *   - business_categories: Primary category catalog storing name, slug, icon, synonyms, and self-referencing parent_id
 */

namespace App\Services\SuperAdmin;

use App\Core\Classes\Database;
use Exception;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing business category taxonomies in the superadmin portal.
 *
 * Provides capabilities to fetch flat listings, construct recursive parent-child
 * category hierarchy trees, slugify names with transliteration, and execute CRUD operations.
 */
class SuperAdminCategories
{
    /**
     * Database singleton instance.
     *
     * @var Database
     */
    private Database $db;

    /**
     * SuperAdminCategories constructor.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get all categories as a flat array.
     *
     * @return array<int, array<string, mixed>> Flat list of all business categories ordered alphabetically
     */
    public function getAll(): array
    {
        return $this->db->fetchAll("SELECT * FROM business_categories ORDER BY name ASC");
    }

    /**
     * Get categories structured as a hierarchical tree (parent -> children).
     *
     * Separates root categories (parent_id is null/0) and groups child categories
     * under their respective parent's 'children' array key.
     *
     * @return array<int, array<string, mixed>> Array of top-level category nodes with populated 'children'
     */
    public function getTree(): array
    {
        $all = $this->getAll();
        $tree = [];
        $children = [];

        // Partition categories into root items and parent-keyed child groups
        foreach ($all as $cat) {
            if ($cat['parent_id']) {
                $children[$cat['parent_id']][] = $cat;
            } else {
                $tree[$cat['id']] = $cat;
                $tree[$cat['id']]['children'] = [];
            }
        }

        // Attach child arrays to parent nodes
        foreach ($children as $parentId => $childCats) {
            if (isset($tree[$parentId])) {
                $tree[$parentId]['children'] = $childCats;
            }
        }

        return array_values($tree);
    }

    /**
     * Create a new category.
     *
     * Generates a URL slug (transliterated from Slovak characters), validates required fields,
     * and inserts the new record.
     *
     * @param array<string, mixed> $data Input payload (name, icon, synonyms, parent_id, slug)
     * @return array{id: string|int, slug: string} Newly created category ID and generated slug
     * @throws Exception If category name is empty
     */
    public function create(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $icon = trim($data['icon'] ?? '');
        $synonyms = trim($data['synonyms'] ?? '');
        $parent_id = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;

        if (empty($name)) {
            throw new Exception("Názov kategórie je povinný.");
        }

        $slug = !empty($data['slug']) ? $this->generateSlug(trim($data['slug'])) : $this->generateSlug($name);

        $this->db->execute(
            "INSERT INTO business_categories (name, slug, icon, synonyms, parent_id) VALUES (?, ?, ?, ?, ?)",
            [$name, $slug, $icon, $synonyms, $parent_id]
        );

        return [
            'id' => $this->db->lastInsertId(),
            'slug' => $slug
        ];
    }

    /**
     * Update an existing category.
     *
     * @param int                  $id   Category ID to update
     * @param array<string, mixed> $data Updated category attributes (name, icon, synonyms, parent_id, slug)
     * @return void
     * @throws Exception If ID is non-positive, name is empty, or category is assigned as its own parent
     */
    public function update(int $id, array $data): void
    {
        $name = trim($data['name'] ?? '');
        $icon = trim($data['icon'] ?? '');
        $synonyms = trim($data['synonyms'] ?? '');
        $parent_id = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($id <= 0 || empty($name)) {
            throw new Exception("Neplatné dáta.");
        }

        if ($parent_id === $id) {
            throw new Exception("Kategória nemôže byť nadradená sama sebe.");
        }

        $slug = !empty($data['slug']) ? $this->generateSlug(trim($data['slug'])) : $this->generateSlug($name);

        $this->db->execute(
            "UPDATE business_categories SET name = ?, slug = ?, icon = ?, synonyms = ?, parent_id = ? WHERE id = ?",
            [$name, $slug, $icon, $synonyms, $parent_id, $id]
        );
    }

    /**
     * Delete a category.
     *
     * @param int $id Primary key of category to delete
     * @return void
     * @throws Exception If ID is invalid
     */
    public function delete(int $id): void
    {
        if ($id <= 0) {
            throw new Exception("Neplatné ID.");
        }

        $this->db->execute("DELETE FROM business_categories WHERE id = ?", [$id]);
    }

    /**
     * Helper: Generate a slug from a string.
     *
     * Converts UTF-8 string to ASCII via iconv transliteration, replaces non-alphanumeric characters with hyphens, and trims.
     *
     * @param string $name Raw category name or proposed slug
     * @return string URL-safe lowercase slug
     */
    private function generateSlug(string $name): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $name)));
        return trim($slug, '-');
    }
}
