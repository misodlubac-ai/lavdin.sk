<?php

use App\Core\Classes\Database;

/**
 * Cron Job script for GDPR Deletion Model (v16:8-2 to v16:8-9).
 * Hard deletes pending_deletion companies and users after 30 days.
 */

if (!defined('IN_LAVDIN')) {
    return;
}

try {
    $db = Database::getInstance();
    $now = date('Y-m-d H:i:s');

    // Process Users in pending_deletion
    $usersToHardDelete = $db->fetchAll("
        SELECT u.id FROM users u
        LEFT JOIN legal_holds lh ON lh.record_type = 'user' AND lh.record_id = u.id AND (lh.resolved_at IS NULL AND (lh.hold_until IS NULL OR lh.hold_until > ?))
        WHERE u.account_status = 'pending_deletion' 
          AND u.termination_at IS NOT NULL 
          AND u.termination_at <= ?
          AND lh.id IS NULL
    ", [$now, $now]);

    foreach ($usersToHardDelete as $row) {
        $userId = (int)$row['id'];
        // Anonymize instead of full delete for ledger constraints
        $db->execute("UPDATE users SET username = CONCAT('deleted_', id), email = CONCAT('deleted_', id, '@anonymized.local'), password = '', account_status = 'hard_deleted', is_active = 0, stripe_customer_id = NULL WHERE id = ?", [$userId]);
        // Delete tokens and sessions
        $db->execute("DELETE FROM user_tokens WHERE user_id = ?", [$userId]);
    }

    // Process Companies in pending_deletion
    $companiesToHardDelete = $db->fetchAll("
        SELECT c.id FROM companies c
        LEFT JOIN legal_holds lh ON lh.record_type = 'company' AND lh.record_id = c.id AND (lh.resolved_at IS NULL AND (lh.hold_until IS NULL OR lh.hold_until > ?))
        WHERE c.account_status = 'pending_deletion' 
          AND c.termination_at IS NOT NULL 
          AND c.termination_at <= ?
          AND lh.id IS NULL
    ", [$now, $now]);

    foreach ($companiesToHardDelete as $row) {
        $companyId = (int)$row['id'];
        // Call the super admin company delete function which deletes leaf records
        require_once dirname(__DIR__) . '/Services/SuperAdmin/SuperAdminCompanies.php';
        \App\Services\SuperAdmin\SuperAdminCompanies::deleteCompany($companyId);
        // NOTE: The deleteCompany method already does a HARD DELETE of companies and associated data!
    }

    if (count($usersToHardDelete) > 0 || count($companiesToHardDelete) > 0) {
        echo "[GDPR Deletion] Hard deleted " . count($usersToHardDelete) . " users and " . count($companiesToHardDelete) . " companies.\n";
    }

} catch (\Throwable $e) {
    echo "[GDPR Deletion Error] " . $e->getMessage() . "\n";
}
