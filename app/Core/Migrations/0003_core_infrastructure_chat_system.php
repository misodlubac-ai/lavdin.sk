<?php

/**
 * Migration 0003: Core Infrastructure — Chat System
 *
 * Sequence: 0003
 * Target Tables: `users_chat`
 *
 * Architectural Role:
 * Creates real-time messaging storage between platform clients and service providers/salons.
 *
 * Schema Modifications:
 * - Table `users_chat`:
 *   - `id` INT AUTO_INCREMENT PRIMARY KEY
 *   - `sender_username` VARCHAR(255) NOT NULL
 *   - `reciever_username` VARCHAR(255) NOT NULL
 *   - `msg_content` TEXT NOT NULL
 *   - `msg_status` ENUM('unread','read') DEFAULT 'unread'
 *   - `msg_date` DATETIME DEFAULT CURRENT_TIMESTAMP
 *   - INDEX idx_sender (sender_username)
 *   - INDEX idx_receiver (reciever_username)
 *   - INDEX idx_msg_date (msg_date)
 *   - INDEX idx_unread (reciever_username, msg_status)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Uses `CREATE TABLE IF NOT EXISTS`. Rollback requires `DROP TABLE users_chat;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0003: Core Infrastructure — Chat System
return function (\Database $db, callable $exec): void {
    $exec("CREATE TABLE IF NOT EXISTS users_chat (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sender_username VARCHAR(255) NOT NULL,
            reciever_username VARCHAR(255) NOT NULL,
            msg_content TEXT NOT NULL,
            msg_status ENUM('unread','read') DEFAULT 'unread',
            msg_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sender (sender_username),
            INDEX idx_receiver (reciever_username),
            INDEX idx_msg_date (msg_date),
            INDEX idx_unread (reciever_username, msg_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

};
