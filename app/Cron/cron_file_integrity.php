<?php

use App\Core\Classes\Database;
use App\Core\Mail;

/**
 * File Integrity Monitor Watchdog
 * Checks if critical files have been modified and emails the Superadmin if they have.
 *
 * Usage: php app/Cron/cron_file_integrity.php
 */

require_once dirname(__DIR__) . '/Core/init.php';
require_once dirname(__DIR__) . '/Core/Mail.php';

$db = Database::getInstance();

// Critical files to monitor
$filesToMonitor = [
    dirname(__DIR__, 2) . '/.env',
    dirname(__DIR__, 2) . '/index.php',
    dirname(__DIR__) . '/Core/init.php',
    dirname(__DIR__) . '/Core/Config.php',
    dirname(__DIR__) . '/Core/Classes/Security.php'
];

$stateFile = dirname(__DIR__, 2) . '/storage/logs/fim.json';
$currentState = [];
$previousState = [];

if (file_exists($stateFile)) {
    $previousState = json_decode(file_get_contents($stateFile), true) ?: [];
}

$changesDetected = [];

foreach ($filesToMonitor as $file) {
    if (file_exists($file)) {
        $hash = md5_file($file);
        $currentState[$file] = $hash;

        if (isset($previousState[$file]) && $previousState[$file] !== $hash) {
            $changesDetected[] = "Modifikovaný súbor: " . basename($file);
        }
    } else {
        if (isset($previousState[$file])) {
            $changesDetected[] = "Zmazaný súbor: " . basename($file);
        }
    }
}

// Check for new files in web root (Optional but good for catching backdoors)
$webRootFiles = glob(dirname(__DIR__, 2) . '/*.php');
foreach ($webRootFiles as $file) {
    if (!in_array($file, $filesToMonitor)) {
        $hash = md5_file($file);
        $currentState[$file] = $hash;

        if (!isset($previousState[$file])) {
            $changesDetected[] = "Nový podozrivý súbor v koreňovom adresári: " . basename($file);
        }
    }
}

// Save new state
file_put_contents($stateFile, json_encode($currentState, JSON_PRETTY_PRINT));

if (!empty($changesDetected) && !empty($previousState)) {
    echo "Changes detected! Sending alert...\n";

    // Get superadmin email
    $admin = $db->fetchRow("SELECT email FROM users WHERE id IN (1, 5)");
    if ($admin && !empty($admin['email'])) {
        $subject = "🚨 [Lavdin Bezpečnosť] Varovanie: Zmena systémových súborov";
        $body = "<h2 style='color: #d32f2f;'>Detekovaná zmena kritických súborov</h2>";
        $body .= "<p>Ochranný systém (FIM) zaznamenal nasledujúce zmeny:</p>";
        $body .= "<ul>";
        foreach ($changesDetected as $change) {
            $body .= "<li>" . htmlspecialchars($change) . "</li>";
        }
        $body .= "</ul>";
        $body .= "<p>Ak ste túto zmenu nevykonali vy, váš systém môže byť kompromitovaný!</p>";

        Mail::sendNow($admin['email'], $subject, $body, true);
        echo "Alert sent to " . $admin['email'] . "\n";
    }
} else {
    echo "No changes detected or initial state populated.\n";
}
