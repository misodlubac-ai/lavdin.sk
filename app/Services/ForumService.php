<?php

/**
 * Lavdin Platform - Community Forum Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Community\ForumController (renders categories, topics, post threads, view increments)
 *   - App\Models\Forum (higher-level forum business logic)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB wrapper for thread retrieval, view counters, user joins
 * - Database Tables:
 *   - forum_categories: Discussion categories (name, description, color, order_num)
 *   - forum_topics: Topic titles, view counts, user_id, category_id, timestamps
 *   - forum_posts: Thread posts/replies linked to topic_id and user_id
 *   - users: User profiles, roles, and avatar metadata
 */

namespace App\Services;

use App\Core\Classes\Database;

/**
 * Service managing community discussion forums, categories, topics, and post threads.
 *
 * Provides capabilities to query hierarchical topic threads, aggregate reply counts,
 * increment view counters, and list recent active topics.
 */
class ForumService
{
    /**
     * ForumService constructor.
     *
     * @param Database $db Injected database service
     */
    public function __construct(private Database $db)
    {
    }

    /**
     * Retrieves category record by its primary key.
     *
     * @param int $categoryId Primary key of forum category
     * @return array<string, mixed>|null Category data row or null
     */
    public function getCategory(int $categoryId): ?array
    {
        $category = $this->db->fetchRow("SELECT * FROM forum_categories WHERE id = ?", [$categoryId]);
        return $category ?: null;
    }

    /**
     * Retrieves all topics belonging to a category, calculating replies count and author info.
     *
     * @param int $categoryId Forum category ID
     * @return array<int, array<string, mixed>> List of topic rows ordered by creation date descending
     */
    public function getTopicsByCategory(int $categoryId): array
    {
        return $this->db->fetchAll("
            SELECT t.*, u.username, u.firstname, u.lastname, u.user_profile,
                   /* UPDATE 2 [FOR-004]: the first forum_posts row is the topic body, not a reply. */
                   (SELECT GREATEST(COUNT(*) - 1, 0) FROM forum_posts p WHERE p.topic_id = t.id) as replies_count
            FROM forum_topics t
            LEFT JOIN users u ON t.user_id = u.id
            WHERE t.category_id = ?
            ORDER BY t.created_at DESC
        ", [$categoryId]);
    }

    /**
     * Retrieves full topic details joined with category and author data.
     *
     * @param int $topicId Primary key of forum topic
     * @return array<string, mixed>|null Topic row or null
     */
    public function getTopic(int $topicId): ?array
    {
        $topic = $this->db->fetchRow("
            SELECT t.*, c.name as category_name, c.id as category_id, c.color as category_color,
                   u.username, u.firstname, u.lastname
            FROM forum_topics t
            JOIN forum_categories c ON t.category_id = c.id
            LEFT JOIN users u ON t.user_id = u.id
            WHERE t.id = ?
        ", [$topicId]);
        return $topic ?: null;
    }

    /**
     * Retrieves all posts belonging to a topic ordered chronologically.
     *
     * @param int $topicId Primary key of forum topic
     * @return array<int, array<string, mixed>> List of post rows with author attributes
     */
    public function getTopicPosts(int $topicId): array
    {
        return $this->db->fetchAll("
            SELECT p.*, u.username, u.firstname, u.lastname, u.user_profile, u.role
            FROM forum_posts p
            LEFT JOIN users u ON p.user_id = u.id
            WHERE p.topic_id = ?
            ORDER BY p.created_at ASC
        ", [$topicId]);
    }

    /**
     * Increments the view counter for a specific topic.
     *
     * @param int $topicId Target topic ID
     * @return void
     */
    public function incrementTopicViews(int $topicId): void
    {
        $this->db->execute("UPDATE forum_topics SET views = views + 1 WHERE id = ?", [$topicId]);
    }

    /**
     * Retrieves all forum categories with aggregated topic and post counters.
     *
     * @return array<int, array<string, mixed>> List of categories ordered by order_num and name
     */
    public function getCategories(): array
    {
        return $this->db->fetchAll("
            SELECT c.*,
                (SELECT COUNT(*) FROM forum_topics t WHERE t.category_id = c.id) as topics_count,
                (SELECT COUNT(*) FROM forum_posts p JOIN forum_topics t ON p.topic_id = t.id WHERE t.category_id = c.id) as posts_count
            FROM forum_categories c
            ORDER BY c.order_num ASC, c.name ASC
        ");
    }

    /**
     * Retrieves recently updated topics across all categories.
     *
     * @param int $limit Maximum number of topics to return (default: 5)
     * @return array<int, array<string, mixed>> List of recently active topics
     */
    public function getRecentTopics(int $limit = 5): array
    {
        return $this->db->fetchAll("
            SELECT t.*, c.name as category_name, u.username, u.firstname, u.lastname, u.user_profile,
                   (SELECT GREATEST(COUNT(*) - 1, 0) FROM forum_posts p WHERE p.topic_id = t.id) as replies_count
            FROM forum_topics t
            LEFT JOIN forum_categories c ON t.category_id = c.id
            LEFT JOIN users u ON t.user_id = u.id
            ORDER BY t.updated_at DESC
            LIMIT ?
        ", [$limit]);
    }
}
