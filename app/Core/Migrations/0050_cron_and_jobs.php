<?php

/**
 * Migration 0050: Cron & Background Jobs Infrastructure
 *
 * Sequence: 0050
 * Target Tables: `email_queue`, `jobs`, `cron_jobs`
 *
 * Architectural Role:
 * Core automation engine provisioning async job queues (`jobs`), cron automation schedule registry (`cron_jobs`),
 * and safety check persistence for `email_queue`.
 *
 * Schema Modifications:
 * - Table `email_queue`: `id` INT PK AI, `to_email`, `subject`, `body`, `is_html`, `attachments`, `status`, `attempts`, `last_attempt`, `created_at`
 * - Table `jobs`: `id` INT PK AI, `queue` VARCHAR(255), `payload` LONGTEXT, `status` VARCHAR(50) DEFAULT 'pending', `attempts` INT DEFAULT 0, `last_attempt` DATETIME NULL, `created_at` DATETIME
 * - Table `cron_jobs`: `id` INT PK AI, `name` VARCHAR(255) UNIQUE, `script_path` VARCHAR(500), `interval_minutes` INT DEFAULT 60, `next_run_at` DATETIME, `last_run_at` DATETIME NULL, `status` ENUM('active', 'inactive') DEFAULT 'active'
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE cron_jobs; DROP TABLE jobs;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

return function ($db, $exec) {
    // Safety check - create table if missing
    $exec("CREATE TABLE IF NOT EXISTS email_queue (
        id INT AUTO_INCREMENT PRIMARY KEY,
        to_email VARCHAR(255) NOT NULL,
        subject VARCHAR(500) NOT NULL,
        body LONGTEXT NOT NULL,
        is_html TINYINT(1) DEFAULT 1,
        attachments JSON NULL,
        status ENUM('pending', 'processing', 'failed') DEFAULT 'pending',
        attempts INT DEFAULT 0,
        last_attempt DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Safety check - create jobs table for generic QueueService
    $exec("CREATE TABLE IF NOT EXISTS jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        queue VARCHAR(255) NOT NULL,
        payload LONGTEXT NOT NULL,
        status VARCHAR(50) DEFAULT 'pending',
        attempts INT DEFAULT 0,
        last_attempt DATETIME NULL,
        created_at DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $exec("CREATE TABLE IF NOT EXISTS cron_jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL UNIQUE,
        script_path VARCHAR(500) NOT NULL,
        interval_minutes INT DEFAULT 60,
        next_run_at DATETIME NOT NULL,
        last_run_at DATETIME NULL,
        status ENUM('active', 'inactive') DEFAULT 'active'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
};
