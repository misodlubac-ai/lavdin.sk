<?php

/**
 * Migration 0011: Forum
 *
 * Sequence: 0011
 * Target Tables: `forum_categories`, `forum_topics`, `forum_posts`
 *
 * Architectural Role:
 * Implements public community forum schema, including discussion categories, user/guest topics, and threaded posts.
 *
 * Schema Modifications:
 * - Table `forum_categories`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `name` VARCHAR(255) NOT NULL
 *   - `description` TEXT NULL
 *   - `icon_class` VARCHAR(50) DEFAULT 'fas fa-folder-open'
 *   - `color` VARCHAR(7) DEFAULT '#3b82f6'
 *   - `order_num` INT DEFAULT 0
 * - Table `forum_topics`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `category_id` INT NOT NULL, INDEX
 *   - `user_id` INT NULL, INDEX
 *   - `guest_name` VARCHAR(100) NULL
 *   - `title` VARCHAR(255) NOT NULL
 *   - `views` INT DEFAULT 0
 *   - `is_pinned` TINYINT(1) DEFAULT 0
 *   - `is_locked` TINYINT(1) DEFAULT 0
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `forum_posts`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `topic_id` INT NOT NULL, INDEX
 *   - `user_id` INT NULL, INDEX
 *   - `guest_name` VARCHAR(100) NULL
 *   - `content` TEXT NOT NULL
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *   - `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires dropping `forum_posts`, `forum_topics`, and `forum_categories`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0011: Forum
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS forum_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            icon_class VARCHAR(50) DEFAULT 'fas fa-folder-open',
            color VARCHAR(7) DEFAULT '#3b82f6',
            order_num INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS forum_topics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NOT NULL,
            user_id INT NULL,
            guest_name VARCHAR(100) NULL,
            title VARCHAR(255) NOT NULL,
            views INT DEFAULT 0,
            is_pinned TINYINT(1) DEFAULT 0,
            is_locked TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (category_id), INDEX (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS forum_posts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            topic_id INT NOT NULL,
            user_id INT NULL,
            guest_name VARCHAR(100) NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (topic_id), INDEX (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
