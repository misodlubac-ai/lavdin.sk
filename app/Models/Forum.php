<?php

declare(strict_types=1);

/**
 * File: app/Models/Forum.php
 * Role: Domain Model - Community Forum Discussions, Topics, and Posts
 *
 * Description:
 * Data access and business entity managing the community forum subsystem.
 * Handles category and topic existence checks, new topic creation with initial post
 * in transactional blocks, reply posting with author avatar formatting, and topic searches.
 *
 * Upstream Callers:
 *   - App\Controllers\Public\PublicForumController (forum browsing, topic viewing, search)
 *   - App\Controllers\Api\ApiForumController (AJAX post submissions and search autocompletion)
 *   - App\Services\ForumService (business operations on forum entities)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Models\Media (resolving avatar and attachment media URLs)
 *
 * Database Tables:
 *   - `forum_topics` (topic threads, categories, views, timestamps)
 *   - `forum_categories` (forum discussion categories)
 *   - `forum_posts` (topic replies and original discussion posts)
 *   - `users` (author profile, username, role, and avatar associations)
 */

namespace App\Models;

use App\Core\Classes\Database;
use App\Models\Media;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class Forum
 *
 * Encapsulates static operations for managing community discussion boards,
 * topic search queries, and transactional creation of topics and replies.
 */
class Forum
{
    /**
     * Check if a specific forum topic exists in the database.
     *
     * @param int $topic_id Topic ID to verify
     * @return bool True if the topic exists, false otherwise
     */
    public static function topicExists(int $topic_id): bool
    {
        // Query existence of primary key in forum_topics
        return (bool) Database::getInstance()->fetchValue("SELECT id FROM forum_topics WHERE id = ?", [$topic_id]);
    }

    /**
     * Check if a specific forum category exists.
     *
     * @param int $category_id Category ID to verify
     * @return bool True if category exists, false otherwise
     */
    public static function categoryExists(int $category_id): bool
    {
        // Query existence of category by ID
        return (bool) Database::getInstance()->fetchValue("SELECT id FROM forum_categories WHERE id = ?", [$category_id]);
    }

    /**
     * Append a reply post to an existing forum topic and return formatted display payload.
     *
     * Inserts into `forum_posts`, bumps `forum_topics.updated_at` to refresh activity,
     * joins with `users` to resolve author metadata (display name, avatar, role),
     * and returns structured data ready for JSON rendering.
     *
     * @param int $topic_id Parent topic ID
     * @param int|null $user_id Author user ID, or null for guest replies
     * @param string|null $guest_name Guest display name if unauthenticated
     * @param string $content Text body of the post
     * @return array<string, mixed>|null Formatted post details, or empty array/null on failure
     */
    public static function addPost(int $topic_id, ?int $user_id, ?string $guest_name, string $content): ?array
    {
        $db = Database::getInstance();

        // Insert new reply record
        $db->execute("INSERT INTO forum_posts (topic_id, user_id, guest_name, content) VALUES (?, ?, ?, ?)", [
            $topic_id,
            $user_id,
            $guest_name,
            $content
        ]);

        $post_id = $db->lastInsertId();
        if (!$post_id) {
            return (array)null;
        }

        // Touch the parent topic's updated_at timestamp to bubble it in sorted listings
        $db->execute("UPDATE forum_topics SET updated_at = NOW() WHERE id = ?", [$topic_id]);

        // Retrieve the newly created post with author profile information
        $post = $db->fetchRow("
            SELECT p.*, u.username, u.firstname, u.lastname, u.user_profile, u.role
            FROM forum_posts p
            LEFT JOIN users u ON p.user_id = u.id
            WHERE p.id = ?
        ", [$post_id]);

        if (!$post) {
            return (array)null;
        }

        // Determine user display name with fallback to guest name or default Anonym
        $display_name = trim(($post['username'] ?? '') ?: (($post['firstname'] ?? '') . ' ' . ($post['lastname'] ?? '')));
        if (!$display_name) {
            $display_name = $post['guest_name'] ?: 'Anonym';
        }

        // Generate profile initial and resolve avatar URL via Media helper
        $initial = strtoupper(mb_substr($display_name, 0, 1));
        $avatar_url = !empty($post['user_profile']) ? Media::getUrl($post['user_profile']) : null;

        return [
            'id' => $post['id'],
            'content' => nl2br(htmlspecialchars($post['content'])),
            'created_at' => date('d.m.Y H:i', strtotime($post['created_at'])),
            'display_name' => htmlspecialchars($display_name),
            'initial' => $initial,
            'avatar_url' => $avatar_url,
            'user_id' => $post['user_id'],
            'role' => $post['role']
        ];
    }

    /**
     * Create a new forum topic and its initial opening post inside an atomic transaction.
     *
     * @param int $category_id Category ID where the topic belongs
     * @param int|null $user_id Author user ID, or null for guest authors
     * @param string|null $guest_name Guest name if unauthenticated
     * @param string $title Title header of the discussion thread
     * @param string $content Text body of the initial opening post
     * @throws \Throwable If database insertion fails during transaction
     * @return int|false Generated topic ID on success, or false
     */
    public static function createTopic(int $category_id, ?int $user_id, ?string $guest_name, string $title, string $content): int|false
    {
        $db = Database::getInstance();

        // Execute topic and opening post insertion within an atomic database transaction
        $db->beginTransaction();
        try {
            // 1. Insert parent topic header row
            $db->execute("INSERT INTO forum_topics (category_id, user_id, guest_name, title) VALUES (?, ?, ?, ?)", [
                $category_id,
                $user_id,
                $guest_name,
                $title
            ]);
            $topic_id = $db->lastInsertId();

            // 2. Insert initial post containing the body content
            $db->execute("INSERT INTO forum_posts (topic_id, user_id, guest_name, content) VALUES (?, ?, ?, ?)", [
                $topic_id,
                $user_id,
                $guest_name,
                $content
            ]);

            // Commit atomic transaction
            $db->commit();
            return (int) $topic_id;
        } catch (\Throwable $e) {
            // Roll back on failure to avoid orphaned topic without post
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Search forum topic titles by keyword query and format results with calculated reply counts.
     *
     * @param string $q Search keyword string (minimum 3 characters required)
     * @return array<int, array<string, mixed>> List of matching topics with author and category details
     */
    public static function search(string $q): array
    {
        // Require at least 3 characters to execute query
        if (strlen($q) < 3) {
            return [];
        }

        $db = Database::getInstance();
        $search_q = "%$q%";

        // Query matching topics with category name and calculated replies
        $results = $db->fetchAll("
            SELECT t.*, c.name as category_name, u.username,
                   /* UPDATE 2 [FOR-004]: exclude the initial topic post from reply counts. */
                   (SELECT GREATEST(COUNT(*) - 1, 0) FROM forum_posts p WHERE p.topic_id = t.id) as replies
            FROM forum_topics t
            LEFT JOIN forum_categories c ON t.category_id = c.id
            LEFT JOIN users u ON t.user_id = u.id
            WHERE t.title LIKE ?
            ORDER BY t.created_at DESC
            LIMIT 10
        ", [$search_q]);

        $formatted = [];
        $colors = ['#3b82f6', '#3b82f6', '#3b82f6', '#3b82f6', '#ef4444', '#3b82f6'];

        // Format search hits with deterministic avatar background colors based on initials
        foreach ($results as $t) {
            $initial = strtoupper(mb_substr($t['username'] ?: 'H', 0, 1));
            $avatar_bg = $colors[ord($initial) % count($colors)];

            $formatted[] = [
                'id' => $t['id'],
                'title' => htmlspecialchars($t['title']),
                'category_name' => htmlspecialchars($t['category_name']),
                'username' => htmlspecialchars($t['username'] ?: 'Hosť'),
                'created_at' => date('d.m.Y', strtotime($t['created_at'])),
                'replies' => $t['replies'],
                'views' => (int) $t['views'],
                'initial' => $initial,
                'avatar_bg' => $avatar_bg
            ];
        }

        return $formatted;
    }
}
