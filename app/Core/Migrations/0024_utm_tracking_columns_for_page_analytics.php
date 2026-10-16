<?php

/**
 * Migration 0024: UTM Tracking Columns for Page Analytics
 *
 * Sequence: 0024
 * Target Tables: `page_analytics`
 *
 * Architectural Role:
 * Extends the analytics schema with digital marketing campaign attribution parameters for tracking traffic acquisition channels.
 *
 * Schema Modifications:
 * - Alters `page_analytics` (try/catch protected):
 *   - Adds `utm_source` VARCHAR(255) NULL AFTER `user_agent`
 *   - Adds `utm_medium` VARCHAR(255) NULL AFTER `utm_source`
 *   - Adds `utm_campaign` VARCHAR(255) NULL AFTER `utm_medium`
 *   - Adds index `idx_utm_source` on (`utm_source`)
 *   - Adds index `idx_utm_campaign` on (`utm_campaign`)
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Safe for replayability via try/catch blocks on all DDL statements. Rollback requires dropping UTM columns and indices.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0024: UTM tracking columns for page_analytics
return function (\Database $db, callable $exec): void {
    try {
        $db->execute("ALTER TABLE page_analytics ADD COLUMN utm_source VARCHAR(255) NULL AFTER user_agent;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE page_analytics ADD COLUMN utm_medium VARCHAR(255) NULL AFTER utm_source;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE page_analytics ADD COLUMN utm_campaign VARCHAR(255) NULL AFTER utm_medium;");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE page_analytics ADD INDEX idx_utm_source (utm_source);");
    } catch (Throwable $e) {
    }
    try {
        $db->execute("ALTER TABLE page_analytics ADD INDEX idx_utm_campaign (utm_campaign);");
    } catch (Throwable $e) {
    }

};
