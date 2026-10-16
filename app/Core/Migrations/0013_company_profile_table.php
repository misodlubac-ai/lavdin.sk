<?php

/**
 * Migration 0013: Company Profile Table
 *
 * Sequence: 0013
 * Target Tables: `company_profile`, `company_gallery`
 *
 * Architectural Role:
 * Creates rich tenant storefront profile customization fields, hero sections, about text blocks, social media handles,
 * theme layout selector, and photo gallery storage.
 *
 * Schema Modifications:
 * - Table `company_profile`:
 *   - `company_id` INT PRIMARY KEY, FK to `companies(id)` ON DELETE CASCADE
 *   - Hero sections: `hero_title`, `hero_badge`, `hero_description`, `hero_rating`, `hero_reviews_count`
 *   - About narrative blocks: `about_title`, `about_subtitle`, `about_label`, `about_text` 1-4, `about_highlight`, `about_logo`, `about_image_primary`, `about_image_secondary`
 *   - Contact information: `contact_phone`, `contact_email`, `contact_address`, `contact_hours`
 *   - Social media links: `social_instagram`, `social_facebook`, `social_tiktok`, `social_web`
 *   - Styling & Theme: `banner_image`, `theme_layout` DEFAULT 'theme_compact.php'
 *   - Service detail configuration: `sd_hero_title`, `sd_hero_subtitle`, `sd_show_related`, `sd_show_reviews`, `sd_show_addons`, `sd_show_showcase`
 * - Table `company_gallery`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX, FK to `companies(id)` ON DELETE CASCADE
 *   - `image_path` VARCHAR(255) NOT NULL
 *   - `title` VARCHAR(255) NULL
 *   - `order_num` INT DEFAULT 0
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` with foreign keys. Rollback requires `DROP TABLE company_gallery; DROP TABLE company_profile;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0013: Company Profile Table
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS company_profile (
            company_id INT PRIMARY KEY,
            hero_title VARCHAR(255),
            hero_badge VARCHAR(100),
            hero_description TEXT,
            hero_rating DECIMAL(2,1),
            hero_reviews_count INT,
            about_title VARCHAR(255),
            about_subtitle VARCHAR(255),
            about_label VARCHAR(255),
            about_text TEXT,
            about_text_2 TEXT,
            about_title_2 VARCHAR(255),
            about_text_3 TEXT,  
            about_text_4 TEXT,
            about_highlight VARCHAR(255),
            about_logo VARCHAR(255),
            about_image_primary VARCHAR(255),
            about_image_secondary VARCHAR(255),
            services_title VARCHAR(255),
            services_label VARCHAR(100),
            contact_phone VARCHAR(50),
            contact_email VARCHAR(100),
            contact_address TEXT,
            contact_hours TEXT,
            social_instagram VARCHAR(255),
            social_facebook VARCHAR(255),
            social_tiktok VARCHAR(255),
            social_web VARCHAR(255),
            banner_image VARCHAR(255),
            reviews_title VARCHAR(255),
            reviews_label VARCHAR(255),
            contact_title VARCHAR(255),
            contact_subtitle VARCHAR(255),
            location_subtitle VARCHAR(255),
            auth_visual_bg VARCHAR(255),
            theme_layout VARCHAR(100) DEFAULT 'theme_compact.php',
            sd_hero_title VARCHAR(255) NULL,
            sd_hero_subtitle VARCHAR(255) NULL,
            sd_show_related TINYINT DEFAULT 1,
            sd_show_reviews TINYINT DEFAULT 1,
            sd_show_addons TINYINT DEFAULT 1,
            sd_show_showcase TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS company_gallery (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            image_path VARCHAR(255) NOT NULL,
            title VARCHAR(255) NULL,
            order_num INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (company_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
