<?php

/**
 * Migration 0036: Seed default row if empty
 *
 * Sequence: 0036
 * Target Tables: `marketing_global_settings`
 *
 * Architectural Role:
 * Seeds singleton record (id = 1) in `marketing_global_settings` if the configuration table contains no rows.
 *
 * Schema Modifications:
 * - Checks `SELECT COUNT(*) FROM marketing_global_settings`; if 0, inserts row with `id = 1`.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Fully idempotent with existence count check. Rollback requires `DELETE FROM marketing_global_settings WHERE id = 1;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0036: Seed default row if empty
return function (\Database $db, callable $exec): void {
    $gs_check = $db->fetchValue("SELECT COUNT(*) FROM marketing_global_settings");
    if ($gs_check == 0) {
        $exec("INSERT INTO marketing_global_settings (id) VALUES (1)");
    }

};
