<?php

/**
 * Migration 0043: Knowledges (Courses / Educational Content)
 *
 * Sequence: 0043
 * Target Tables: `knowledges`, `practice_lections`, `knowledge_enrollments`
 *
 * Architectural Role:
 * Establishes digital educational masterclasses, course curricula with multimedia lectures, and student course access enrollments.
 *
 * Schema Modifications:
 * - Table `knowledges`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX idx_company_id, FK to `companies(id)` ON DELETE CASCADE
 *   - `title` VARCHAR(255) NOT NULL, `description` TEXT NULL, `price` DECIMAL(10,2) DEFAULT 0.00
 *   - `cover_image` VARCHAR(255) NULL, `is_active` TINYINT DEFAULT 1
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `practice_lections`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `knowledge_id` INT NOT NULL, INDEX idx_knowledge_id, FK to `knowledges(id)` ON DELETE CASCADE
 *   - `title` VARCHAR(255) NOT NULL, `content_html` LONGTEXT NULL, `video_url` VARCHAR(500) NULL
 *   - `order_num` INT DEFAULT 0, `duration_minutes` INT DEFAULT 0
 *   - `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - Table `knowledge_enrollments`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `knowledge_id` INT NOT NULL, INDEX idx_knowledge_id, FK to `knowledges(id)` ON DELETE CASCADE
 *   - `customer_email` VARCHAR(255) NOT NULL, INDEX idx_customer_email
 *   - `access_granted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `status` ENUM('active', 'revoked') DEFAULT 'active'
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE knowledge_enrollments; DROP TABLE practice_lections; DROP TABLE knowledges;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0043: ─── Knowledges (Courses / Educational Content) ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS knowledges (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) DEFAULT 0.00,
            cover_image VARCHAR(255) NULL,
            is_active TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_company_id (company_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS practice_lections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            knowledge_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            content_html LONGTEXT,
            video_url VARCHAR(500) NULL,
            order_num INT DEFAULT 0,
            duration_minutes INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_knowledge_id (knowledge_id),
            FOREIGN KEY (knowledge_id) REFERENCES knowledges(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS knowledge_enrollments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            knowledge_id INT NOT NULL,
            customer_email VARCHAR(255) NOT NULL,
            access_granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('active', 'revoked') DEFAULT 'active',
            INDEX idx_knowledge_id (knowledge_id),
            INDEX idx_customer_email (customer_email),
            FOREIGN KEY (knowledge_id) REFERENCES knowledges(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
