<?php

namespace App\Controllers\Superadmin;

use App\Core\Exceptions\HttpResponseException;
use App\Core\Mail;
use App\Models\Booking;
use App\Models\Media;
use App\Services\SuperAdmin\SuperAdmin;
use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use Exception;
use Throwable;
use App\Core\Classes\View;

use function count;
use function defined;
use function in_array;
use function is_array;

/**
 * Superadmin marketing campaigns and automated email dispatch controller.
 *
 * Manages automated lead generation campaigns, JSON business directory datasets,
 * individual/batch invitation dispatch, SMTP account configurations,
 * and direct email messaging from the superadmin console.
 *
 * HTTP Endpoints:
 * - ANY /superadmin/campaigns
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 * - POST actions verify CSRF token.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Mail & SuperAdmin service
 * - Booking & Media models
 * - JsLoader & View::renderPage()
 */
class SuperadminCampaignsController
{
    /**
     * Handles superadmin campaigns dashboard, email log viewing, and campaign action dispatches.
     *
     * @return void
     * @throws HttpResponseException
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/campaigns';

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        /**
         * Controller: Superadmin Campaigns
         *
         * Handles the Automated JSON Email Campaign settings and logs.
         */

        $has_dashboard_layout = true;

        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header("location: /login");
            exit;
        }

        $db = Database::getInstance();
        $flash = '';

        // Data for View Mode
        $view_mode = request()->get('view') ?? 'auto'; // Default to auto since it's campaigns
        $email_folder = request()->get('folder') ?? 'sent';
        $sent_emails = [];
        $view_email = null;

        $total_emails_sent = 0;
        $total_emails_opened = 0;
        try {
            $total_emails_sent = (int) $db->fetchValue("SELECT COUNT(*) FROM superadmin_emails WHERE status = 'sent'");
            $total_emails_opened = (int) $db->fetchValue("SELECT COUNT(*) FROM superadmin_emails WHERE opened_at IS NOT NULL");
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
        }

        if ($view_mode === 'email') {

            if ($email_folder === 'sent') {
                $sent_emails = SuperAdmin::getSentEmails(50);
            }
            if ($email_folder === 'view') {
                $email_id = \intval(request()->get('id') ?? 0);
                $view_email = SuperAdmin::getEmailById($email_id);
                if (!$view_email) {
                    header("Location: /superadmin/campaigns?view=email&folder=sent");
                    exit;
                }
            }
        }

        // For compose autocomplete
        $all_users = [];
        try {
            $all_users = $db->fetchAll("SELECT id, username, email, firstname, lastname, role FROM users ORDER BY username ASC LIMIT 500");
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
        }

        // Handle POST request to save settings
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && request()->hasPost('csrf_token') && function_exists('verify_csrf_token') && verify_csrf_token(request()->post('csrf_token'))) {
            $action = request()->post('action') ?? '';

            if ($action === 'search_json') {
                header('Content-Type: application/json; charset=utf-8');
                $term = mb_strtolower(trim(request()->post('term') ?? ''), 'UTF-8');
                $results = [];
                $json_files_list = glob(dirname(__DIR__, 3) . '/storage/cron_campaign/*.json');
                $skip_json = ['db_structure.json', 'jsconfig.json', 'manifest.json', 'package.json', 'composer.json', '.cache_meta.json'];

                if ($json_files_list) {
                    foreach ($json_files_list as $jf) {
                        if (in_array(basename($jf), $skip_json)) {
                            continue;
                        }
                        $content = @file_get_contents($jf);
                        if ($content !== false) {
                            $jdata = json_decode($content, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
                            if (is_array($jdata)) {
                                foreach ($jdata as $entry) {
                                    if (!$term) {
                                        $results[] = $entry;
                                    } else {
                                        $nazov = mb_strtolower((string)($entry['nazov'] ?? ''), 'UTF-8');
                                        $mesto = mb_strtolower((string)($entry['mesto'] ?? ''), 'UTF-8');
                                        $kat = mb_strtolower((string)($entry['kategoria'] ?? ''), 'UTF-8');
                                        $email = mb_strtolower((string)($entry['email'] ?? ''), 'UTF-8');
                                        $tel = mb_strtolower((string)($entry['telefon'] ?? ''), 'UTF-8');
                                        $ulica = mb_strtolower((string)($entry['ulica'] ?? ''), 'UTF-8');
                                        if (
                                            mb_strpos($nazov, $term) !== false ||
                                            mb_strpos($mesto, $term) !== false ||
                                            mb_strpos($kat, $term) !== false ||
                                            mb_strpos($email, $term) !== false ||
                                            mb_strpos($tel, $term) !== false ||
                                            mb_strpos($ulica, $term) !== false
                                        ) {
                                            $results[] = $entry;
                                        }
                                    }
                                    if (count($results) >= 50) {
                                        echo json_encode($results, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
                                        exit;
                                    }
                                }
                            }
                        }
                    }
                }
                echo json_encode($results, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
                exit;
            }

            if ($action === 'save_settings') {
                $is_active = request()->hasPost('is_active') ? 1 : 0;
                $batch_size = max(1, \intval(request()->post('batch_size') ?? 10));
                $custom_email_body = trim(request()->post('custom_email_body') ?? '');
                $smtp_accounts_json = trim(request()->post('smtp_accounts_json') ?? '');

                if ($smtp_accounts_json !== '') {
                    $parsed = json_decode($smtp_accounts_json, true);
                    if ($parsed === null) {
                        $flash = "Chyba: SMTP účty nie sú v platnom JSON formáte.";
                    } else {
                        file_put_contents(dirname(__DIR__, 3) . '/storage/smtp_accounts.json', $smtp_accounts_json);
                    }
                } else {
                    // If empty, delete the file so it falls back to default SMTP
                    $smtp_file = dirname(__DIR__, 3) . '/storage/smtp_accounts.json';
                    if (file_exists($smtp_file)) {
                        unlink($smtp_file);
                    }
                }

                if (empty($flash)) {
                    try {
                        $db->execute(
                            "INSERT INTO automated_campaign_settings (is_active, batch_size, custom_email_body) VALUES (?, ?, ?)",
                            [$is_active, $batch_size, $custom_email_body]
                        );
                        $flash = "Nastavenia kampane boli úspešne uložené.";
                    } catch (HttpResponseException $e) {
                        throw $e;
                    } catch (Exception $e) {
                        $flash = "Chyba pri ukladaní nastavení: " . $e->getMessage();
                    }
                }
            } elseif ($action === 'run_manual') {
                try {
                    $cron_path = dirname(__DIR__, 2) . '/Cron/cron_email_campaign.php';
                    if (file_exists($cron_path)) {
                        $output = shell_exec(escapeshellarg(PHP_BINARY) . " " . escapeshellarg($cron_path) . " 2>&1");
                        $flash = "Cron bol manuálne spustený. Výstup: " . htmlspecialchars(substr($output, 0, 500)) . "...";
                    } else {
                        $flash = "Chyba: Skript cronu sa nenašiel na ceste: $cron_path";
                    }
                } catch (HttpResponseException $e) {
                    throw $e;
                } catch (Exception $e) {
                    $flash = "Chyba pri spustení: " . $e->getMessage();
                }
            } elseif ($action === 'run_manual_single') {
                $email = filter_var(request()->post('to_email') ?? '', FILTER_VALIDATE_EMAIL);
                $name = trim(request()->post('new_company_name') ?? '');
                $slug = trim(request()->post('new_company_slug') ?? '');
                $category = trim(request()->post('new_company_category') ?? '');
                $phone = trim(request()->post('new_company_phone') ?? '');
                $city = trim(request()->post('new_company_city') ?? '');
                $street = trim(request()->post('new_company_street') ?? '');
                $website = trim(request()->post('new_company_website') ?? request()->post('new_company_web') ?? '');
                $company_hours = request()->post('company_hours') ?? request()->post('vendor_hours') ?? [];

                $custom_body = $db->fetchValue("SELECT custom_email_body FROM automated_campaign_settings ORDER BY id DESC LIMIT 1") ?? '';

                if (!$email || !$name) {
                    $flash = "Chyba: E-mail a názov sú povinné.";
                } else {
                    // Check if user already exists
                    $userExists = $db->fetchRow("SELECT id FROM users WHERE email = ?", [$email]);
                    $user_id = null;

                    if ($userExists) {
                        if ($role !== 'superadmin') {
                            $flash = "Užívateľ s týmto e-mailom už existuje.";
                        } else {
                            $user_id = $userExists['id']; // EXCEPTION for superadmins: reuse ID
                        }
                    }

                    if (empty($flash)) {
                        try {
                            if (!$user_id) {
                                $username = explode('@', $email)[0];
                                $base_username = $username;
                                $counter = 1;
                                while ($db->fetchValue("SELECT COUNT(*) FROM users WHERE username = ?", [$username]) > 0) {
                                    $username = "$base_username$counter";
                                    $counter++;
                                }

                                $password = bin2hex(random_bytes(16));
                                $hash = password_hash($password, PASSWORD_DEFAULT);

                                $db->execute("INSERT INTO users (username, email, password, role, firstname, lastname, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())", [$username, $email, $hash, 'company_admin', $name, '']);
                                $user_id = $db->lastInsertId();
                            }

                            if (!function_exists(__NAMESPACE__ . '\\slugify')) {
                                /**
                                 * Converts arbitrary string to an ASCII URL-safe slug.
                                 *
                                 * @param string $text Input text
                                 * @return string Normalized slug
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

                            $base_subdomain = $slug ? slugify($slug) : 'firma-' . slugify($name);
                            if (empty($base_subdomain) || $base_subdomain === 'n-a') {
                                $base_subdomain = 'firma-' . substr(md5(uniqid()), 0, 8);
                            }
                            $subdomain = $base_subdomain;
                            $subdomain_counter = 1;
                            while ($db->fetchValue("SELECT COUNT(*) FROM companies WHERE subdomain = ?", [$subdomain]) > 0) {
                                $subdomain = "$base_subdomain-$subdomain_counter";
                                $subdomain_counter++;
                            }

                            $db->execute(
                                "INSERT INTO companies (name, subdomain, email, phone, city, street, category, subscription_status, owner_id) VALUES (?, ?, ?, ?, ?, ?, ?, 'trial', ?)",
                                [$name, $subdomain, $email, $phone, $city, $street, $category, $user_id]
                            );
                            $company_id = $db->lastInsertId();
                            $db->execute("UPDATE users SET company_id = ? WHERE id = ?", [$company_id, $user_id]);

                            $company_hours_str = 'Zatiaľ nezadané';
                            if (!empty($company_hours) && !empty($company_id)) {
                                $bookingSvc = new Booking($db);
                                $mappedHours = [];
                                foreach ($company_hours as $d => $v) {
                                    $mappedHours[$d] = (!empty($v['open_time']) && !empty($v['close_time'])) ? ['open' => $v['open_time'], 'close' => $v['close_time'], 'closed' => 0] : ['closed' => 1];
                                }
                                $bookingSvc->setOpeningHours($company_id, $mappedHours);
                                $hoursList = [];
                                $dayMap = [1 => 'Po', 2 => 'Ut', 3 => 'St', 4 => 'Št', 5 => 'Pi', 6 => 'So', 7 => 'Ne'];
                                foreach ($dayMap as $num => $sk) {
                                    if (!empty($company_hours[$num]['open_time']) && !empty($company_hours[$num]['close_time'])) {
                                        $open = date('H:i', strtotime($company_hours[$num]['open_time']));
                                        $close = date('H:i', strtotime($company_hours[$num]['close_time']));
                                        $hoursList[] = "{$sk}: {$open}-{$close}";
                                    }
                                }
                                if (!empty($hoursList)) {
                                    $company_hours_str = implode(', ', $hoursList);
                                }
                            }

                            $token = bin2hex(random_bytes(32));
                            $expires = date('Y-m-d H:i:s', time() + 86400 * 7);
                            $db->execute("INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)", [$user_id, $token, $expires]);
                            $link = "https://" . APP_DOMAIN . "/activate?token=" . $token;

                            $imageUrl = 'https://' . APP_DOMAIN . '/assets/images/brand/lavdin.png';
                            $uploadedPath = '';
                            if (!empty($_FILES['company_logo']['tmp_name'])) {
                                $uploadedPath = Media::upload($_FILES['company_logo'], 'uploads/logos');
                                if ($uploadedPath) {
                                    $imageUrl = Media::getUrl($uploadedPath);
                                }
                            }

                            $companyAddress = 'Zatiaľ nezadané';
                            if (!empty($street) || !empty($city)) {
                                $companyAddress = trim("$street, $city", ', ');
                            }

                            // Persist full profile info
                            try {
                                $db->execute(
                                    "INSERT INTO company_profile (company_id, contact_email, contact_phone, contact_address, social_web, about_logo, contact_hours) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE contact_email = VALUES(contact_email), contact_phone = VALUES(contact_phone), contact_address = VALUES(contact_address), social_web = VALUES(social_web), about_logo = VALUES(about_logo), contact_hours = VALUES(contact_hours)",
                                    [$company_id, $email, $phone ?: null, $companyAddress ?: null, $website ?: null, $uploadedPath ?: null, $company_hours_str ?: null]
                                );
                            } catch (\Throwable $profileEx) {
                                error_log("Failed to insert company profile in claim single: " . $profileEx->getMessage());
                            }

                            $templateData = [
                                'name' => $name,
                                'type' => $category ?: 'Zatiaľ nezadané',
                                'address' => $companyAddress,
                                'phone' => $phone ?: 'Zatiaľ nezadané',
                                'email' => $email,
                                'website' => $website ?: 'Zatiaľ nezadané',
                                'hours' => $company_hours_str,
                                'tags' => [$category ?: 'Nový profil'],
                                'image_url' => $imageUrl,
                                'confirm_url' => $link,
                                'variant' => 'multi',
                                'edit_url' => "$link&action=edit",
                                'reject_url' => "$link&action=reject",
                                'custom_text' => $custom_body
                            ];

                            $htmlBody = Mail::getClaimBusinessTemplate($templateData);
                            $result = SuperAdmin::sendEmail(1, defined('SMTP_USER') ? SMTP_USER : 'Lavdin Automatizácia', $email, $name, "Aktivujte si svoj profil na " . ucfirst(APP_DOMAIN) . " - $name", $htmlBody, true);

                            if ($result['success']) {
                                $db->execute("INSERT INTO automated_campaign_logs (email_address, json_file, company_name, status) VALUES (?, ?, ?, ?)", [$email, 'MANUAL', $name, 'sent']);
                                $flash = "E-mail bol úspešne odoslaný na $email.";
                            } else {
                                $db->execute("INSERT INTO automated_campaign_logs (email_address, json_file, company_name, status, error_message) VALUES (?, ?, ?, ?, ?)", [$email, 'MANUAL', $name, 'failed', 'SMTP Error']);
                                $flash = "Chyba pri odosielaní e-mailu na $email.";
                            }
                        } catch (HttpResponseException $e) {
                            throw $e;
                        } catch (Exception $e) {
                            $db->execute("INSERT INTO automated_campaign_logs (email_address, json_file, company_name, status, error_message) VALUES (?, ?, ?, ?, ?)", [$email, 'MANUAL', $name, 'error', $e->getMessage()]);
                            $flash = "Chyba pri spracovaní: " . $e->getMessage();
                        }
                    }
                }
            } elseif ($action === 'upload_json') {
                if (isset($_FILES['json_file']) && $_FILES['json_file']['error'] === UPLOAD_ERR_OK) {
                    $filename = basename($_FILES['json_file']['name']);
                    if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'json') {
                        $target_path = dirname(__DIR__, 3) . '/storage/cron_campaign/' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $filename);
                        $flash = (move_uploaded_file($_FILES['json_file']['tmp_name'], $target_path)) ? "Súbor $filename bol úspešne nahraný." : "Chyba pri ukladaní súboru.";
                    } else {
                        $flash = "Povolené sú iba súbory s príponou .json.";
                    }
                } else {
                    $flash = "Nebol vybraný žiadny súbor alebo nastala chyba pri nahrávaní.";
                }
            } elseif ($action === 'delete_json') {
                $filename = request()->post('filename') ?? '';
                if ($filename && strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'json') {
                    $target_path = dirname(__DIR__, 3) . '/storage/cron_campaign/' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $filename);
                    $flash = (file_exists($target_path) && unlink($target_path)) ? "Súbor $filename bol úspešne odstránený." : "Súbor sa nenašiel alebo sa ho nepodarilo odstrániť.";
                }
            } elseif ($action === 'send_email') {
                $to_email_raw = trim(request()->post('to_email') ?? '');
                $to_name = trim(request()->post('to_name') ?? '');
                $subject = trim(request()->post('subject') ?? '');
                $body = trim(request()->post('body') ?? '');

                $emails = preg_split('/[,;\n]+/', $to_email_raw);
                $emails = array_map('trim', $emails);
                $emails = array_filter($emails, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));

                if (!empty($emails) && !empty($subject) && !empty($body)) {
                    $success_count = 0;
                    $current_user_id = $_SESSION['user_id'];
                    $current_user = $_SESSION['username'];
                    foreach ($emails as $email) {
                        $result = SuperAdmin::sendEmail($current_user_id, $current_user, $email, $to_name, $subject, $body);
                        if ($result['success']) {
                            $success_count++;
                        }
                    }
                    if ($success_count > 0) {
                        header("Location: /superadmin/campaigns?view=email&folder=sent&success=email_sent");
                        exit;
                    } else {
                        $flash = "Odosielanie e-mailu zlyhalo. Skontrolujte SMTP konfiguráciu.";
                    }
                } else {
                    $flash = "Vyplňte všetky povinné polia pre e-mail.";
                }
            } elseif ($action === 'delete_email') {
                $email_id = \intval(request()->post('email_id') ?? 0);
                if ($email_id > 0) {
                    SuperAdmin::deleteEmail($email_id);
                }
                header("Location: /superadmin/campaigns?view=email&folder=sent&success=deleted");
                exit;
            }
        }

        // Fetch current settings
        $settings = $db->fetchRow("SELECT * FROM automated_campaign_settings ORDER BY id DESC LIMIT 1");
        if (!$settings) {
            $settings = [
                'is_active' => 0,
                'batch_size' => 10,
                'custom_email_body' => ''
            ];
        }

        // Fetch stats
        $total_sent = $db->fetchValue("SELECT COUNT(*) FROM automated_campaign_logs WHERE status = 'sent'");
        $total_failed = $db->fetchValue("SELECT COUNT(*) FROM automated_campaign_logs WHERE status = 'failed' OR status = 'error'");
        $total_skipped = $db->fetchValue("SELECT COUNT(*) FROM automated_campaign_logs WHERE status = 'skipped'");

        // Fetch recent logs
        $recent_logs = $db->fetchAll("SELECT * FROM automated_campaign_logs ORDER BY id DESC LIMIT 50");

        // Fetch JSON files with metadata caching to avoid multi-second freezes on large datasets
        $json_files_data = [];
        $json_files_list = glob(dirname(__DIR__, 3) . '/storage/cron_campaign/*.json');
        $skip_json = ['db_structure.json', 'jsconfig.json', 'manifest.json', 'package.json', 'composer.json', '.cache_meta.json'];
        $cache_file = dirname(__DIR__, 3) . '/storage/cron_campaign/.cache_meta.json';
        $cache_data = file_exists($cache_file) ? json_decode((string)@file_get_contents($cache_file), true) : [];
        if (!is_array($cache_data)) {
            $cache_data = [];
        }
        $cache_updated = false;

        if ($json_files_list) {
            foreach ($json_files_list as $jf) {
                $filename = basename($jf);
                if (in_array($filename, $skip_json)) {
                    continue;
                }

                $mtime = filemtime($jf);
                $size = filesize($jf);

                if (isset($cache_data[$filename]) && ($cache_data[$filename]['mtime'] ?? 0) === $mtime && ($cache_data[$filename]['size'] ?? 0) === $size) {
                    $count = (int) $cache_data[$filename]['count'];
                } else {
                    $content = @file_get_contents($jf);
                    $count = 0;
                    if ($content !== false) {
                        $jdata = json_decode($content, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
                        if (is_array($jdata)) {
                            $count = count($jdata);
                        }
                    }
                    $cache_data[$filename] = [
                        'count' => $count,
                        'mtime' => $mtime,
                        'size' => $size
                    ];
                    $cache_updated = true;
                }

                $json_files_data[] = [
                    'name' => $filename,
                    'count' => $count,
                    'size' => $size,
                    'modified' => $mtime
                ];
            }
        }
        if ($cache_updated) {
            @file_put_contents($cache_file, json_encode($cache_data));
        }

        // Load SMTP Accounts JSON
        $smtp_accounts_file = dirname(__DIR__, 3) . '/storage/smtp_accounts.json';
        $smtp_accounts_json_content = file_exists($smtp_accounts_file) ? file_get_contents($smtp_accounts_file) : '';

        $total_json_records = 0;
        foreach ($json_files_data as $jfData) {
            $total_json_records += $jfData['count'];
        }

        // Sort by modification time descending
        usort($json_files_data, fn ($a, $b) => $b['modified'] <=> $a['modified']);

        $page_title = 'Komunikácia & Kampane — Superadmin';
        JsLoader::addScript('/assets/js/modules/superadmin/superadmin_campaigns.js');
        View::renderPage('Superadmin/campaigns', get_defined_vars());
    }
}
