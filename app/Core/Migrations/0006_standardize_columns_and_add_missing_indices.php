<?php

/**
 * Migration 0006: Standardize columns and add missing indices
 *
 * Sequence: 0006
 * Target Tables: `users_chat`
 *
 * Architectural Role:
 * Enforces strict typing constraints and creates performance indices on chat messaging tables.
 *
 * Schema Modifications:
 * - Alters `users_chat`:
 *   - Modifies `sender_username` VARCHAR(255) NOT NULL
 *   - Modifies `reciever_username` VARCHAR(255) NOT NULL
 *   - Modifies `msg_status` ENUM('unread','read') DEFAULT 'unread'
 *   - Adds index `idx_sender` on (`sender_username`)
 *   - Adds index `idx_receiver` on (`reciever_username`)
 *   - Adds index `idx_msg_date` on (`msg_date`)
 *   - Adds index `idx_unread` on (`reciever_username`, `msg_status`)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * All individual DDL statements are wrapped in independent try/catch blocks for safe replayability.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0006: Standardize columns and add missing indices
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE users_chat MODIFY sender_username VARCHAR(255) NOT NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users_chat MODIFY reciever_username VARCHAR(255) NOT NULL;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users_chat MODIFY msg_status ENUM('unread','read') DEFAULT 'unread';");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users_chat ADD INDEX idx_sender (sender_username);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users_chat ADD INDEX idx_receiver (reciever_username);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users_chat ADD INDEX idx_msg_date (msg_date);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE users_chat ADD INDEX idx_unread (reciever_username, msg_status);");
    } catch (Throwable $e) {
    }

};
