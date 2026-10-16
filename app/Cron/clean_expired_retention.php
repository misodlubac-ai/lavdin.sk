<?php

use App\Core\Classes\Database;

/**
 * Cron Job script to clean up expired retention items.
 * Sweeps user_packages that have passed their expires_at date.
 * Sweeps loyalty_balances that have passed their inactivity expiration.
 */

if (!defined('IN_LAVDIN')) {
    return;
}

try {
    $db = Database::getInstance();

    // 1. Expire packages
    $stmt = $db->execute("
        UPDATE user_packages 
        SET status = 'expired' 
        WHERE expires_at IS NOT NULL 
          AND expires_at < NOW() 
          AND status = 'active'
    ");
    $packagesAffected = $stmt ? $stmt->rowCount() : 0;
    if ($packagesAffected > 0) {
        echo "[Retention] Expired $packagesAffected packages.\n";
    }

    // 2. Expire loyalty points
    $toExpire = $db->fetchAll("
        SELECT b.user_id, b.company_id, b.balance, s.points_expiration_days,
               (SELECT MAX(created_at) FROM loyalty_points_history h WHERE h.user_id = b.user_id AND h.company_id = b.company_id) as last_activity
        FROM user_loyalty_balances b
        JOIN loyalty_settings s ON b.company_id = s.company_id
        WHERE s.is_active = 1 AND s.points_expiration_days IS NOT NULL AND b.balance > 0
    ");

    $expiredPointsCount = 0;
    foreach ($toExpire as $row) {
        $last_activity = $row['last_activity'] ?? '2000-01-01 00:00:00';
        $days_since_activity = (time() - strtotime($last_activity)) / (60 * 60 * 24);

        if ($days_since_activity > $row['points_expiration_days']) {
            // Expire them
            $db->execute("
                UPDATE user_loyalty_balances 
                SET balance = 0 
                WHERE user_id = ? AND company_id = ?
            ", [$row['user_id'], $row['company_id']]);

            $db->execute("
                INSERT INTO loyalty_points_history (user_id, company_id, order_id, points_changed, reason)
                VALUES (?, ?, NULL, ?, 'Expirácia bodov z dôvodu neaktivity')
            ", [$row['user_id'], $row['company_id'], -$row['balance']]);

            $expiredPointsCount++;
        }
    }

    if ($expiredPointsCount > 0) {
        echo "[Retention] Expired loyalty balances for $expiredPointsCount users.\n";
    }

} catch (\Throwable $e) {
    echo "[Retention Error] " . $e->getMessage() . "\n";
}
