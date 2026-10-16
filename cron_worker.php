<?php

/**
 * Cron Worker
 * Intended to be run every minute via CLI or web request (secured).
 * E.g., * * * * * php /path/to/cron_worker.php
 *
 * Architecture:
 * - Closes browser/HTTP connection immediately so Cloudflare won't 524 timeout
 * - Uses a lock file to prevent overlapping runs
 * - Processes email queue FIRST (high priority, time-budgeted)
 * - Runs ONE modular cron script per invocation (round-robin)
 */

const IN_LAVDIN = true;
const APP_MODE = 'cron';
use App\Core\Mail;
use App\Core\Classes\Database;

// ─── 0. Setup ────────────────────────────────────────────────
$root = __DIR__;
require_once "$root/app/Core/Config.php";
Config::boot();

set_time_limit(90); // Hard safety net
ignore_user_abort(true); // Keep running even if browser disconnects

// ─── 1. Close the HTTP connection immediately ────────────────
// This tells the browser "we're done" so it stops loading,
// while PHP continues processing in the background.

// Security token check for web invocation
if (php_sapi_name() !== 'cli') {
    $expectedToken = getenv('CRON_TOKEN') ?: $_ENV['CRON_TOKEN'] ?? '';
    $providedToken = (string) ($_GET['token'] ?? '');
    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        http_response_code(403);
        die("Forbidden");
    }

    // Send a minimal response to the browser
    $response = "Cron worker started at " . date('Y-m-d H:i:s') . "\n";

    // Disable any output buffering layers safely
    $max_ob_levels = 10;
    while (ob_get_level() > 0 && $max_ob_levels > 0) {
        if (!ob_end_clean()) {
            break;
        } // Exit if the buffer cannot be cleaned
        $max_ob_levels--;
    }

    header('Connection: close');
    header('Content-Type: text/plain; charset=UTF-8');
    header('Content-Length: ' . strlen($response));
    echo $response;
    flush();

    // Tell PHP to finish the HTTP connection
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
}

// ─── 2. Lock file to prevent overlapping runs ────────────────
$lockFile = "$root/storage/cron_worker.lock";
$lockDir = dirname($lockFile);
if (!is_dir($lockDir)) {
    @mkdir($lockDir, 0755, true);
}

// Check for stale lock (older than 120 seconds = something crashed)
if (file_exists($lockFile)) {
    $lockAge = time() - filemtime($lockFile);
    if ($lockAge < 120) {
        $msg = "Cron worker already running (lock age: {$lockAge}s). Skipping.\n";
        file_put_contents("$root/storage/logs/cron_debug.log", "[" . date('Y-m-d H:i:s') . "] $msg", FILE_APPEND);
        exit(0);
    }
    // Stale lock, remove it
    @unlink($lockFile);
}

// Create lock
file_put_contents($lockFile, getmypid() . "\n" . date('Y-m-d H:i:s'));

// Ensure lock is always removed
register_shutdown_function(function () use ($lockFile) {
    @unlink($lockFile);
});

// ─── 3. Bootstrap ────────────────────────────────────────────
define_smtp_constants();
require_once "$root/../vendor/autoload.php";
require_once "$root/app/Core/Classes/Database.php";
require_once "$root/app/Core/Mail.php";
require_once "$root/app/Models/Media.php";

// Register App\ namespace autoloader for cron context
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

$startTime = microtime(true);
$debugLog = function (string $msg) use ($root) {
    $line = "[" . date('Y-m-d H:i:s') . "] $msg\n";
    $logFile = "$root/storage/logs/cron_debug.log";
    if (file_exists($logFile) && filesize($logFile) > 10 * 1024 * 1024) {
        @rename($logFile, $logFile . '.old');
    }
    file_put_contents($logFile, $line, FILE_APPEND);
};

$debugLog("=== Cron worker started (PID: " . getmypid() . ") ===");

// ─── 4. Jobs Queue Processing (HIGH PRIORITY) ──────────────
// Consolidates legacy email_queue and new jobs queue into one run.
$db = Database::getInstance();
try {
    // Reset stale "processing" jobs that got orphaned
    $db->execute("UPDATE jobs SET status = 'pending' WHERE status = 'processing' AND last_attempt < DATE_SUB(NOW(), INTERVAL 2 MINUTE)");

    // Also reset old email_queue items just in case there are still legacy emails to send
    $db->execute("UPDATE email_queue SET status = 'pending' WHERE status = 'processing' AND last_attempt < DATE_SUB(NOW(), INTERVAL 2 MINUTE)");

    // Process legacy email_queue first to clear it out
    $legacyEmails = $db->fetchAll(
        "SELECT * FROM email_queue WHERE status = 'pending' 
        OR (status = 'failed' AND attempts < 5 AND (last_attempt IS NULL OR last_attempt < DATE_SUB(NOW(), INTERVAL POW(2, attempts) MINUTE))) ORDER BY id ASC LIMIT 10"
    );

    foreach ($legacyEmails as $email) {
        if ((microtime(true) - $startTime) > 50) {
            $debugLog("Time budget exceeded during legacy email processing");
            break;
        }

        $id = $email['id'];
        $db->execute("UPDATE email_queue SET status = 'processing', last_attempt = NOW(), attempts = attempts + 1 WHERE id = ?", [$id]);

        try {
            $attachments = [];
            if (!empty($email['attachments'])) {
                $decoded = json_decode($email['attachments'], true);
                if (is_array($decoded)) {
                    $attachments = $decoded;
                }
            }

            $success = Mail::sendNow($email['to_email'], $email['subject'], $email['body'], (bool) $email['is_html'], $attachments);
            if ($success) {
                $db->execute("DELETE FROM email_queue WHERE id = ?", [$id]);
                $debugLog("Sent legacy email #{$id} to {$email['to_email']}");
            } else {
                throw new \Exception("Mail::sendNow returned false.");
            }
        } catch (\Throwable $e) {
            $debugLog("Failed legacy email #{$id} to {$email['to_email']}: " . $e->getMessage());
            $db->execute("UPDATE email_queue SET status = 'failed' WHERE id = ?", [$id]);
            if ($email['attempts'] >= 4) {
                $db->execute("UPDATE email_queue SET status = 'failed' WHERE id = ?", [$id]); // mark as dead
                error_log("Legacy Email #{$id} failed permanently: " . $e->getMessage());
            }
        }
    }

    // Now process the consolidated jobs queue
    $jobs = $db->fetchAll(
        "SELECT * FROM jobs WHERE status = 'pending' 
        OR (status = 'failed' AND attempts < 5 AND (last_attempt IS NULL OR last_attempt < DATE_SUB(NOW(), INTERVAL POW(2, attempts) MINUTE))) ORDER BY id ASC LIMIT 20"
    );

    if (!empty($jobs)) {
        $debugLog("Processing " . count($jobs) . " jobs from queue");

        foreach ($jobs as $job) {
            if ((microtime(true) - $startTime) > 50) {
                $debugLog("Time budget exceeded during job processing");
                break;
            }

            $id = $job['id'];
            $db->execute("UPDATE jobs SET status = 'processing', last_attempt = NOW(), attempts = attempts + 1 WHERE id = ?", [$id]);

            try {
                $outerPayload = json_decode($job['payload'], true);
                $innerPayload = $outerPayload['payload'] ?? [];

                if ($job['queue'] === 'emails') {
                    $to = $innerPayload['to'] ?? '';
                    $subject = $innerPayload['subject'] ?? '';
                    $body = $innerPayload['body'] ?? $innerPayload['template'] ?? '';
                    $isHtml = $innerPayload['isHtml'] ?? true;
                    $attachments = $innerPayload['attachments'] ?? [];

                    $success = Mail::sendNow($to, $subject, $body, (bool) $isHtml, $attachments);
                    if ($success) {
                        $db->execute("DELETE FROM jobs WHERE id = ?", [$id]);
                        $debugLog("Sent email job #{$id} to {$to}");
                    } else {
                        throw new \Exception("Mail::sendNow returned false.");
                    }
                } else {
                    // For other generic jobs
                    $workerClass = '\\App\\Services\\QueueWorker';
                    if (class_exists($workerClass) && method_exists($workerClass, 'process')) {
                        $workerClass::process($job['queue'], $innerPayload);
                        $db->execute("DELETE FROM jobs WHERE id = ?", [$id]);
                    } else {
                        throw new \Exception("QueueWorker not found or unhandled queue: " . $job['queue']);
                    }
                }
            } catch (\Throwable $e) {
                $debugLog("Failed job #{$id} (queue: {$job['queue']}): " . $e->getMessage());
                $db->execute("UPDATE jobs SET status = 'failed' WHERE id = ?", [$id]);
                if ($job['attempts'] >= 4) {
                    $db->execute("UPDATE jobs SET status = 'dead' WHERE id = ?", [$id]); // dead-letter
                    error_log("Job #{$id} failed permanently: " . $e->getMessage());
                }
            }
        }
    }
} catch (\Throwable $e) {
    $debugLog("Jobs queue error: " . $e->getMessage());
    error_log("Cron Worker Jobs Queue Error: " . $e->getMessage());
}

// ─── 5. Proper Scheduler ─────
$cronDir = "$root/app/Cron";
if (is_dir($cronDir) && (microtime(true) - $startTime) < 60) {
    // Seed new scripts into DB
    $files = scandir($cronDir);
    foreach ($files as $file) {
        if (strpos($file, '.') === 0 || $file === 'migrate_vendors_script.php') {
            continue;
        }
        if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
            $db->execute("INSERT IGNORE INTO cron_jobs (name, script_path, interval_minutes, next_run_at) VALUES (?, ?, 60, NOW())", [$file, $file]);
        }
    }

    // Fetch ALL jobs that are due
    $dueJobs = $db->fetchAll("SELECT * FROM cron_jobs WHERE status = 'active' AND next_run_at <= NOW() ORDER BY next_run_at ASC");
    if (!empty($dueJobs)) {
        foreach ($dueJobs as $job) {
            // Stop if we exceed overall time budget
            if ((microtime(true) - $startTime) > 85) {
                $debugLog("Time budget exceeded during cron scripts execution");
                break;
            }

            $scriptPath = "$cronDir/" . $job['script_path'];
            $debugLog("Running cron script: " . $job['name']);

            // Update next_run_at before execution to prevent double run on timeout
            $db->execute("UPDATE cron_jobs SET last_run_at = NOW(), next_run_at = DATE_ADD(NOW(), INTERVAL interval_minutes MINUTE) WHERE id = ?", [$job['id']]);

            try {
                if (!file_exists($scriptPath)) {
                    // Script was removed from app/Cron — drop the orphaned row instead of
                    // failing (and alerting) on every run. If the file is re-added, the
                    // seeding loop above re-inserts it automatically.
                    $db->execute("DELETE FROM cron_jobs WHERE id = ?", [$job['id']]);
                    $debugLog("Removed orphaned cron job {$job['name']} (script missing: $scriptPath)");
                    continue;
                }
                require $scriptPath;
                $debugLog("Finished " . $job['name']);
            } catch (\Throwable $e) {
                $errMsg = "Error in " . $job['name'] . ": " . $e->getMessage();
                $debugLog($errMsg);
                error_log("Cron Script Error: $errMsg");
                // failure heartbeat
                if (function_exists('get_option')) {
                    $adminEmail = get_option('sys_admin_email');
                    if ($adminEmail) {
                        Mail::sendNow($adminEmail, "Cron Failure: {$job['name']}", "Error: $errMsg", false);
                    }
                }
            }
        }
    } else {
        $debugLog("No cron scripts due.");
    }
}

$elapsed = round(microtime(true) - $startTime, 2);
$debugLog("=== Cron worker finished in {$elapsed}s ===");
exit(0);
