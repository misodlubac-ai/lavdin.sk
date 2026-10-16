<?php

/**
 * Migration 0005: Rename msg_id to id while preserving auto_increment (Historical No-Op)
 *
 * Sequence: 0005
 * Target Tables: None
 *
 * Architectural Role:
 * Historical migration sequence placeholder. The column rename logic originally scheduled
 * here was consolidated into migration 0004 for atomic legacy compatibility.
 *
 * Schema Modifications:
 * - None (intentional no-op closure to preserve migration sequence continuity).
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Inherently idempotent no-op; no rollback actions necessary.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0005: (No-op — logic merged into 0004)
return function (\Database $db, callable $exec): void {
    // Intentionally empty — the msg_id to id rename is handled in migration 0004.
};
