<?php

use App\Core\Classes\Database;
use App\Core\Mail;

/**
 * Security Log Watchdog
 * Parses dashboard.log for security events and sends a daily summary if anomalies are detected.
 *
 * Usage: php app/Cron/cron_security_alert.php
 */

require_once dirname(__DIR__) . '/Core/init.php';
require_once dirname(__DIR__) . '/Core/Mail.php';

$db = Database::getInstance();
$logFile = dirname(__DIR__, 2) . '/storage/logs/dashboard.log';
$stateFile = dirname(__DIR__, 2) . '/storage/logs/sec_alert.json';

if (!file_exists($logFile)) {
    echo "Log file not found.\n";
    return;
}

$lastAlertTime = 0;
if (file_exists($stateFile)) {
    $state = json_decode(file_get_contents($stateFile), true);
    if (isset($state['last_alert_time'])) {
        $lastAlertTime = $state['last_alert_time'];
    }
}

// Only run once every 24 hours
if (time() - $lastAlertTime < 86400) {
    echo "Already alerted recently. Skipping.\n";
    return;
}

$lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$today = date('Y-m-d'); // For simplicity, only check today's logs

$securityEvents = [];

foreach ($lines as $line) {
    if (strpos($line, "[$today") === 0 && strpos($line, '[SECURITY]') !== false) {
        $securityEvents[] = $line;
    }
}

if (count($securityEvents) > 5) {
    echo "Found " . count($securityEvents) . " security events today. Sending alert...\n";

    // Group by IP
    $ips = [];
    foreach ($securityEvents as $event) {
        if (preg_match('/\[IP:\s*([^\]]+)\]/', $event, $matches)) {
            $ip = $matches[1];
            $ips[$ip] = ($ips[$ip] ?? 0) + 1;
        }
    }

    $admin = $db->fetchRow("SELECT email FROM users WHERE id = 1 LIMIT 1");
    if ($admin && !empty($admin['email'])) {
        $subject = "🚨 [Lavdin Bezpečnosť] Denný report bezpečnostných incidentov";

        $body = "<h2 style='color: #f59e0b;'>Zvýšená aktivita blokovaní</h2>";
        $body .= "<p>Dnes bolo zablokovaných <strong>" . count($securityEvents) . "</strong> pokusov o prístup kvôli bezpečnostným filtrom (CSRF, Rate Limit, Malicious Agent).</p>";
        $body .= "<h3>Najčastejšie zablokované IP adresy:</h3><ul>";

        arsort($ips);
        $count = 0;
        foreach ($ips as $ip => $occurrences) {
            if ($count++ > 10) {
                break;
            } // top 10
            $body .= "<li><strong>" . htmlspecialchars($ip) . "</strong>: " . $occurrences . " pokusov</li>";
        }
        $body .= "</ul>";
        $body .= "<p>Odporúčame skontrolovať <code>dashboard.log</code> pre viac detailov.</p>";

        Mail::sendNow($admin['email'], $subject, $body, true);
        echo "Alert sent.\n";

        file_put_contents($stateFile, json_encode(['last_alert_time' => time()]));
    }
} else {
    echo "No significant security events found today.\n";
}
