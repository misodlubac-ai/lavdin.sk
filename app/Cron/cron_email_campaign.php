<?php

use App\Core\Classes\Database;
use App\Core\Mail;
use App\Services\SuperAdmin\SuperAdmin;

/**
 * Automated JSON Email Campaign Cron Script
 *
 * Usage: php core/engine/cron_email_campaign.php
 */

require_once dirname(__DIR__) . '/Core/init.php';

$db = Database::getInstance();

if (!function_exists('slugify')) {
    /**
     * Converts raw text into a URL-friendly slug with ASCII transliteration.
     *
     * @param string $text Input text string
     * @return string Normalized slug string
     */
    function slugify(string $text): string
    {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        return empty($text) ? 'n-a' : $text;
    }
}

// 1. Check if campaign is active
$settings = $db->fetchRow("SELECT * FROM automated_campaign_settings ORDER BY id DESC LIMIT 1");
if (!$settings || empty($settings['is_active'])) {
    echo "Campaign is not active. Exiting.\n";
    return;
}

// 1.5 Check if campaign is temporarily paused due to SMTP rate limits
$pause_file = dirname(__DIR__, 2) . '/storage/cron_campaign/.paused';
if (file_exists($pause_file)) {
    $paused_until = (int) @file_get_contents($pause_file);
    if (time() < $paused_until) {
        echo "Campaign is temporarily paused due to SMTP rate limits until " . date('Y-m-d H:i:s', $paused_until) . ". Exiting.\n";
        return;
    } else {
        @unlink($pause_file);
        echo "Pause duration expired. Resuming campaign.\n";
    }
}

$batch_size = max(1, intval($settings['batch_size']));
$custom_body = $settings['custom_email_body'] ?? '';

// Load all JSON files
$campaign_dir = dirname(__DIR__, 2) . '/storage/cron_campaign';
if (!is_dir($campaign_dir)) {
    echo "Directory $campaign_dir does not exist.\n";
    return;
}

$json_files = glob("$campaign_dir/*.json");
$skip_json = ['db_structure.json', 'jsconfig.json', 'manifest.json'];

$processed_count = 0;

// Optimization: Pre-fetch all processed emails to avoid N+1 queries
$processed_emails_raw = $db->fetchAll("SELECT email_address FROM automated_campaign_logs");
$processed_map = [];
if ($processed_emails_raw) {
    foreach ($processed_emails_raw as $row) {
        $processed_map[$row['email_address']] = true;
    }
}

// Optimization: Pre-fetch all existing users
$existing_users_raw = $db->fetchAll("SELECT email FROM users");
$users_map = [];
if ($existing_users_raw) {
    foreach ($existing_users_raw as $row) {
        $users_map[$row['email']] = true;
    }
}

foreach ($json_files as $jf) {
    if (in_array(basename($jf), $skip_json)) {
        continue;
    }

    $content = @file_get_contents($jf);
    if (!$content) {
        continue;
    }

    $jdata = json_decode($content, true);
    if (!is_array($jdata)) {
        continue;
    }

    foreach ($jdata as $entry) {
        if ($processed_count >= $batch_size) {
            echo "Batch size ($batch_size) reached. Exiting.\n";
            return;
        }

        $emailsRaw = explode(',', $entry['email'] ?? '');
        $email = '';
        foreach ($emailsRaw as $e) {
            $e = trim($e);
            if (filter_var($e, FILTER_VALIDATE_EMAIL)) {
                $email = $e;
                break;
            }
        }
        $name = trim($entry['nazov'] ?? '');

        if (empty($email)) {
            // Log as invalid so we don't try again
            $db->execute(
                "INSERT INTO automated_campaign_logs (email_address, json_file, company_name, status, error_message) VALUES (?, ?, ?, ?, ?)",
                [$entry['email'] ?? 'empty', basename($jf), $name, 'skipped', 'Invalid or empty email']
            );
            continue;
        }

        // Check if already processed in logs
        if (isset($processed_map[$email])) {
            continue;
        }

        // Check if user exists
        if (isset($users_map[$email])) {
            $db->execute(
                "INSERT INTO automated_campaign_logs (email_address, json_file, company_name, status, error_message) VALUES (?, ?, ?, ?, ?)",
                [$email, basename($jf), $name, 'skipped', 'User already exists']
            );
            $processed_map[$email] = true; // prevent logging multiple times in same run
            continue;
        }

        // --- Process this entry ---
        $username = explode('@', $email)[0];
        $base_username = $username;
        $counter = 1;
        while ($db->fetchValue("SELECT COUNT(*) FROM users WHERE username = ?", [$username]) > 0) {
            $username = "$base_username$counter";
            $counter++;
        }

        $password = bin2hex(random_bytes(16));
        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $db->execute(
                "INSERT INTO users (username, email, password, role, firstname, lastname, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())",
                [$username, $email, $hash, 'company_admin', $name, '']
            );
            $user_id = $db->lastInsertId();

            // Create Company
            $company_category = $entry['kategoria'] ?? 'Zatiaľ nezadané';
            $company_city = $entry['mesto'] ?? '';
            $company_street = $entry['ulica'] ?? '';
            $company_phone = $entry['telefon'] ?? '';

            // Generate unique subdomain
            require_once dirname(__DIR__) . '/Core/Helpers/utils.php';
            $base_subdomain = 'freelancer-' . slugify($name);
            $subdomain = $base_subdomain;
            $subdomain_counter = 1;
            while ($db->fetchValue("SELECT COUNT(*) FROM companies WHERE subdomain = ?", [$subdomain]) > 0) {
                $subdomain = "$base_subdomain-$subdomain_counter";
                $subdomain_counter++;
            }

            $vendResult = SuperAdmin::createCompany([
                'name' => $name,
                'subdomain' => $subdomain,
                'website' => $entry['web'] ?? '',
                'category' => $company_category,
                'phone' => $company_phone,
                'email' => $email,
                'city' => $company_city,
                'street' => $company_street,
                'owner_id' => $user_id,
                'send_activation' => false
            ]);

            if (!$vendResult['success']) {
                throw new \Exception("Company creation failed: " . $vendResult['error']);
            }
            $company_id = $vendResult['company_id'] ?? $db->fetchValue("SELECT id FROM companies WHERE subdomain = ?", [$subdomain]);

            // Save opening hours to database
            if (isset($entry['otvaracie_hodiny']) && is_array($entry['otvaracie_hodiny'])) {
                $hoursData = [];
                $daysMap = ['pondelok' => 1, 'utorok' => 2, 'streda' => 3, 'štvrtok' => 4, 'piatok' => 5, 'sobota' => 6, 'nedeľa' => 7];
                foreach ($entry['otvaracie_hodiny'] as $day => $timeStr) {
                    $dayLower = mb_strtolower($day);
                    $dayNum = $daysMap[$dayLower] ?? null;
                    if (!$dayNum) {
                        continue;
                    }

                    if (mb_stripos($timeStr, 'zatvorené') !== false) {
                        $hoursData[$dayNum] = ['open_time' => '', 'close_time' => ''];
                    } else {
                        $timeStrClean = str_replace(['–', '—', ' ', ' '], ['-', '-', '', ''], $timeStr);
                        $parts = explode('-', $timeStrClean);
                        $hoursData[$dayNum] = (count($parts) >= 2) ? [
                            'open_time' => date('H:i', strtotime(trim($parts[0]))),
                            'close_time' => date('H:i', strtotime(trim($parts[1])))
                        ] : ['open_time' => '', 'close_time' => ''];
                    }
                }
                if (!empty($hoursData)) {
                    $bookingSvc = new \App\Models\Booking($db);
                    $mappedHours = [];
                    foreach ($hoursData as $d => $v) {
                        $mappedHours[$d] = (!empty($v['open_time']) && !empty($v['close_time'])) ? ['open' => $v['open_time'], 'close' => $v['close_time'], 'closed' => 0] : ['closed' => 1];
                    }
                    $bookingSvc->setOpeningHours($company_id, $mappedHours);
                }
            }

            // Create Token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 86400 * 7);
            $db->execute("INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)", [$user_id, $token, $expires]);

            $link = "https://" . APP_DOMAIN . "/activate?token=" . $token;

            $companyAddress = trim("$company_street, $company_city", ', ');
            if (empty($companyAddress)) {
                $companyAddress = 'Zatiaľ nezadané';
            }

            $hoursStr = 'Zatiaľ nezadané';
            if (isset($entry['otvaracie_hodiny']) && is_array($entry['otvaracie_hodiny'])) {
                $h = [];
                foreach ($entry['otvaracie_hodiny'] as $day => $time) {
                    $h[] = ucfirst(mb_substr($day, 0, 2)) . ': ' . $time;
                }
                $hoursStr = implode(', ', $h);
            }

            $templateData = [
                'name' => $name,
                'type' => $company_category,
                'address' => $companyAddress,
                'phone' => empty($company_phone) ? 'Zatiaľ nezadané' : $company_phone,
                'email' => $email,
                'hours' => $hoursStr,
                'popis' => $entry['popis'] ?? null,
                'tags' => [$company_category],
                'image_url' => 'https://' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk') . '/assets/images/brand/lavdin.png',
                'confirm_url' => $link,
                'variant' => 'multi',
                'edit_url' => "$link&action=edit",
                'reject_url' => "$link&action=reject",
                'custom_text' => $custom_body
            ];

            $htmlBody = Mail::getClaimBusinessTemplate($templateData);

            // Send Email
            // Using a system sender ID (0 or 1)
            $sender_id = 1;
            $sender_user = defined('SMTP_USER') ? SMTP_USER : 'Lavdin Automatizácia';
            $subject_domain = defined('APP_DOMAIN') ? ucfirst(APP_DOMAIN) : 'lavdin.sk';
            $subject = "Aktivujte si svoj profil na $subject_domain - $name";

            $result = SuperAdmin::sendEmail($sender_id, $sender_user, $email, $name, $subject, $htmlBody, true);

            if ($result['success']) {
                $db->execute(
                    "INSERT INTO automated_campaign_logs (email_address, json_file, company_name, status) VALUES (?, ?, ?, ?)",
                    [$email, basename($jf), $name, 'sent']
                );
                echo "Sent email to $email<br>\n";
            } else {
                $db->execute(
                    "INSERT INTO automated_campaign_logs (email_address, json_file, company_name, status, error_message) VALUES (?, ?, ?, ?, ?)",
                    [$email, basename($jf), $name, 'failed', 'SMTP Error']
                );
                echo "Failed to send email to $email<br>\n";
            }
            @flush();
        } catch (\Exception $e) {
            $db->execute(
                "INSERT INTO automated_campaign_logs (email_address, json_file, company_name, status, error_message) VALUES (?, ?, ?, ?, ?)",
                [$email, basename($jf), $name, 'error', $e->getMessage()]
            );
            echo "Error processing $email: " . $e->getMessage() . "\n";
        }

        $processed_count++;
    }
}

echo "Finished. Processed $processed_count items.\n";
