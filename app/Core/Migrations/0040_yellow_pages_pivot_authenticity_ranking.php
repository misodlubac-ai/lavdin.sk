<?php

/**
 * Migration 0040: Yellow Pages Pivot: Authenticity & Ranking
 *
 * Sequence: 0040
 * Target Tables: `routine_questions`, `company_answers`, `companies`
 *
 * Architectural Role:
 * Implements the authenticity ranking algorithm for the business directory, storing interview questions,
 * tenant responses, and overall listing quality scores.
 *
 * Schema Modifications:
 * - Table `routine_questions`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `category` VARCHAR(255) NULL, INDEX idx_category
 *   - `question_text` TEXT NOT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Table `company_answers`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `company_id` INT NOT NULL, INDEX idx_company_id, FK to `companies(id)` ON DELETE CASCADE
 *   - `question_id` INT NOT NULL, INDEX idx_question_id, FK to `routine_questions(id)` ON DELETE CASCADE
 *   - `answer_text` TEXT NOT NULL, `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * - Alters `companies` (try/catch protected):
 *   - Adds `ranking_score` DECIMAL(5,2) DEFAULT 0.00
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS` and try/catch. Rollback requires `DROP TABLE company_answers; DROP TABLE routine_questions;` and dropping `ranking_score`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0040: ─── Yellow Pages Pivot: Authenticity & Ranking ───
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS routine_questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(255) NULL,
            question_text TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_category (category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $exec("CREATE TABLE IF NOT EXISTS company_answers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            question_id INT NOT NULL,
            answer_text TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_company_id (company_id),
            INDEX idx_question_id (question_id),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES routine_questions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    try {
        $db->execute("ALTER TABLE companies ADD COLUMN ranking_score DECIMAL(5,2) DEFAULT 0.00;");
    } catch (Throwable $e) {
    }

};
