<?php

/**
 * Lavdin Platform - SuperAdmin Diagnostics & System Toolbox Service
 *
 * @package   App\Services\SuperAdmin
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\SuperAdmin\DebugController (handles diagnostic toolbox, role simulations, cache flushing, orphan cleanup)
 *   - App\Controllers\SuperAdmin\MailboxController (mail testing, SMTP connectivity checks, mock registrations)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB connection and transaction management
 *   - App\Core\FileCache: Static disk cache flusher
 *   - App\Core\Auth: Session impersonation and security context switches
 *   - App\Core\Mail: Mailer and template rendering for test dispatches
 *   - App\Models\Company: Mock registration verification
 *   - Cloudflare API / OPcache: Edge and PHP bytecode cache purging
 * - Database Tables:
 *   - options: Updates maintenance_mode and global configuration flags
 *   - users, companies, employees, services: Role adjustments, password resets, orphan sweeps
 */

namespace App\Services\SuperAdmin;

use Exception;
use PDO;
use App\Core\Classes\Database;
use App\Core\FileCache;
use App\Services\SuperAdmin\SuperAdmin;
use App\Services\SuperAdmin\SuperAdminCompanies;
use App\Core\Auth;
use App\Core\Mail;
use App\Models\Company;

use function defined;
use function in_array;
use function strlen;

/**
 * Class SuperAdminDebug
 * Handles diagnostic and toolbox actions for the superadmin debug dashboard.
 *
 * Encapsulates maintenance mode toggling, user impersonation, role simulation,
 * Stripe API health checks, system cache purges (CSS/JS/FileCache/OPcache/Cloudflare),
 * orphan entity cleanup, SMTP port verification, and cron runner execution.
 */
class SuperAdminDebug
{
    /**
     * Handle POST actions for the debug dashboard.
     *
     * Dispatches diagnostic actions based on 'action' parameter:
     * - toggle_maintenance: Flips maintenance_mode option
     * - impersonate_user_raw / impersonate_fitpower: Logs in as selected user/company admin
     * - simulate_role: Temporary session-only role switch
     * - test_stripe_api: Checks Stripe balance endpoint via cURL
     * - clear_assets_cache: Flushes minified assets, FileCache, OPcache, and Cloudflare
     * - clean_orphans: Purges orphaned companies, employees, and services
     *
     * @param Database $db   Database instance
     * @param array    $post SuperAdmin POST request payload
     * @return array ['messages' => [], 'errors' => [], 'sql_result' => null]
     */
    public static function handleAction(Database $db, array $post): array
    {
        $messages = [];
        $errors = [];
        $sql_result = null;

        $action = $post['action'] ?? '';

        if ($action === 'toggle_maintenance') {
            $current = (int) get_option('maintenance_mode', '0');
            update_option('maintenance_mode', $current ? '0' : '1');
            $messages[] = $current ? 'Režim údržby bol vypnutý.' : 'Režim údržby bol zapnutý.';
        }

        if ($action === 'run_sql') {
            $errors[] = 'Nástroj na spúšťanie SQL bol z bezpečnostných dôvodov natrvalo vypnutý.';
        }

        if ($action === 'impersonate_user_raw') {
            $target_user_id = (int) ($post['target_user_id'] ?? 0);
            if ($target_user_id > 0) {
                $target_user = $db->fetchRow("SELECT * FROM users WHERE id = ?", [$target_user_id]);
                if ($target_user) {
                    if ($target_user['role'] === 'superadmin') {
                        $errors[] = 'Nemôžete sa prihlásiť ako iný superadmin.';
                    } else {
                        $impersonator_id = $_SESSION['impersonator_id'] ?? $_SESSION['user_id'];
                        $GLOBALS["app"]->get(Auth::class)->loginSessionInit($target_user, false);
                        $_SESSION['impersonator_id'] = $impersonator_id;

                        if (in_array($target_user['role'], ['company_admin', 'employee', 'superadmin'])) {
                            header("Location: /admin/");
                        } else {
                            header("Location: /");
                        }
                        exit;
                    }
                } else {
                    $errors[] = 'Vybraný používateľ neexistuje.';
                }
            } else {
                $errors[] = 'Neplatné ID.';
            }
        }

        if ($action === 'change_user_role_raw') {
            $target_user_id = (int) ($post['target_user_id'] ?? 0);
            $new_role = $post['new_role'] ?? '';
            if ($target_user_id > 0) {
                $res = SuperAdmin::updateUserRole($target_user_id, $new_role);
                if ($res['success']) {
                    $messages[] = "Rola pre užívateľa #{$target_user_id} bola úspešne zmenená.";
                } else {
                    $errors[] = 'Chyba pri zmene roly: ' . ($res['error'] ?? 'Neznáma');
                }
            }
        }

        if ($action === 'impersonate_fitpower') {
            $fitpower = $db->fetchRow("SELECT id FROM companies WHERE subdomain = 'fitpower' OR name LIKE '%fitpower%' LIMIT 1");
            if ($fitpower) {
                $target_user = $db->fetchRow("SELECT * FROM users WHERE company_id = ? AND role = 'company_admin' LIMIT 1", [$fitpower['id']]);
                if ($target_user) {
                    $impersonator_id = $_SESSION['impersonator_id'] ?? $_SESSION['user_id'];
                    $GLOBALS["app"]->get(Auth::class)->loginSessionInit($target_user, false);
                    $_SESSION['impersonator_id'] = $impersonator_id;
                    header("Location: /admin/");
                    exit;
                } else {
                    $errors[] = 'Firma Fitpower nemá priradeného žiadneho administrátora (company_admin).';
                }
            } else {
                $errors[] = 'Firma Fitpower nebola v systéme nájdená.';
            }
        }

        if ($action === 'simulate_role') {
            // If already impersonating, stop it first to prevent role conflicts
            if (!empty($_SESSION['impersonator_id'])) {
                $impersonator_id = $_SESSION['impersonator_id'];
                $user_info = $db->fetchRow(sql: "SELECT * FROM users WHERE id = ?", params: [$impersonator_id]);
                if ($user_info) {
                    $GLOBALS["app"]->get(class: Auth::class)->loginSessionInit(user: $user_info, remember: false);
                }
                unset($_SESSION['impersonator_id']);
            }

            $sim_role = $post['sim_role'] ?? '';
            if (in_array(needle: $sim_role, haystack: ['company_admin', 'employee', 'user'])) {
                $_SESSION['simulated_role'] = $sim_role;
                $_SESSION['original_superadmin_id'] = $_SESSION['user_id'];
                unset($_SESSION['active_role']);
                if (in_array(needle: $sim_role, haystack: ['company_admin', 'employee'])) {
                    $fitpower = $db->fetchRow(sql: "SELECT id FROM companies WHERE subdomain = 'fitpower' OR name LIKE '%fitpower%' LIMIT 1");
                    if (!$fitpower) {
                        $fitpower = $db->fetchRow(sql: "SELECT id FROM companies LIMIT 1");
                    }
                    if ($fitpower) {
                        $_SESSION['simulated_company_id'] = $fitpower['id'];
                    }
                }

                if (in_array(needle: $sim_role, haystack: ['company_admin', 'employee'])) {
                    header(header: "Location: /admin/");
                } else {
                    header(header: "Location: /");
                }
                exit;
            } else {
                $errors[] = 'Neplatná rola pre simuláciu.';
            }
        }

        if ($action === 'test_stripe_api') {
            $secret = get_option('stripe_secret_key') ?: env('STRIPE_SECRET_KEY');
            if (empty($secret)) {
                $errors[] = 'Stripe Secret Key nie je nastavený v databáze (options) ani v .env premenných.';
            } else {
                $ch = curl_init();
                curl_setopt(handle: $ch, option: CURLOPT_URL, value: "https://api.stripe.com/v1/balance");
                curl_setopt(handle: $ch, option: CURLOPT_RETURNTRANSFER, value: true);
                curl_setopt($ch, option: CURLOPT_USERPWD, value: "$secret:");
                curl_setopt(handle: $ch, option: CURLOPT_TIMEOUT, value: 10);
                $result = curl_exec(handle: $ch);
                $http_code = curl_getinfo(handle: $ch, option: CURLINFO_HTTP_CODE);

                if ($http_code === 200) {
                    $messages[] = 'Stripe API spojenie bolo úspešné! HTTP 200 OK.';
                } else {
                    $errors[] = "Stripe API chyba: HTTP $http_code - " . htmlspecialchars($result);
                }
            }
        }

        if ($action === 'update_option') {
            $key = trim(string: $post['option_key'] ?? '');
            $val = trim(string: $post['option_value'] ?? '');
            if (!empty($key)) {
                update_option(option_name: $key, option_value: $val);
                $messages[] = "Nastavenie {$key} bolo aktualizované.";
            }
        }

        if ($action === 'reset_password') {
            $user_id = intval(value: $post['target_user_id'] ?? 0);
            if ($user_id > 0) {
                $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                $new_pass = '';
                for ($i = 0; $i < 12; $i++) {
                    $new_pass .= $chars[random_int(min: 0, max: strlen(string: $chars) - 1)];
                }
                $hash = password_hash(password: $new_pass, algo: PASSWORD_DEFAULT);
                $db->execute("UPDATE users SET password = ? WHERE id = ?", params: [$hash, $user_id]);
                $messages[] = "Heslo pre užívateľa #{$user_id} bolo resetované na: {$new_pass} (skopírujte si ho teraz!)";
            }
        }

        if ($action === 'verify_email') {
            $user_id = intval($post['target_user_id'] ?? 0);
            if ($user_id > 0) {
                SuperAdmin::verifyUserEmail($user_id);
                $messages[] = "Email pre užívateľa #{$user_id} bol overený.";
            }
        }

        if ($action === 'clear_assets_cache') {
            $css_cache = glob(pattern: dirname(path: __DIR__, levels: 3) . '/assets/css/cache/*.css');
            $js_cache = glob(pattern: dirname(path: __DIR__, levels: 3) . '/assets/js/cache/*.js');
            $css_meta_cache = glob(pattern: dirname(path: __DIR__, levels: 3) . '/assets/css/cache/_meta/*.json');
            $js_meta_cache = glob(pattern: dirname(path: __DIR__, levels: 3) . '/assets/js/cache/_meta/*.json');

            $deleted = 0;
            foreach ([...$css_cache, ...$js_cache, ...$css_meta_cache, ...$js_meta_cache] as $file) {
                if (is_file(filename: $file)) {
                    unlink(filename: $file);
                    $deleted++;
                }
            }

            $deleted += (int) FileCache::flush();
            if (function_exists(function: 'opcache_reset')) {
                @opcache_reset();
                $op_status = " a OPcache boli úspešne vyčistené.";
            } else {
                $op_status = " bola vyčistená. OPcache nie je aktívna.";
            }

            $cf_zone = get_option(option_name: 'cloudflare_zone_id') ?: env(key: 'CF_ZONE_ID');
            $cf_token = get_option(option_name: 'cloudflare_api_token') ?: env(key: 'CF_API_TOKEN');
            $cf_message = '';

            if (!empty($cf_zone) && !empty($cf_token)) {
                $ch = curl_init();
                curl_setopt(handle: $ch, option: CURLOPT_URL, value: "https://api.cloudflare.com/client/v4/zones/{$cf_zone}/purge_cache");
                curl_setopt(handle: $ch, option: CURLOPT_RETURNTRANSFER, value: true);
                curl_setopt(handle: $ch, option: CURLOPT_POST, value: true);
                curl_setopt(handle: $ch, option: CURLOPT_POSTFIELDS, value: json_encode(value: ['purge_everything' => true]));
                curl_setopt(handle: $ch, option: CURLOPT_HTTPHEADER, value: [
                    "Authorization: Bearer {$cf_token}",
                    "Content-Type: application/json"
                ]);
                $result = curl_exec(handle: $ch);
                $http_code = curl_getinfo(handle: $ch, option: CURLINFO_HTTP_CODE);

                if ($http_code === 200) {
                    $cf_message = " Cloudflare Cache bola zmazaná.";
                } else {
                    $errors[] = "Chyba premazania Cloudflare: HTTP {$http_code} - " . htmlspecialchars(string: $result);
                }
            } else {
                $cf_message = " (Cloudflare API nenastavené).";
            }

            $messages[] = "Systémová Cache (zmazaných súborov: {$deleted}){$op_status}{$cf_message}";
        }

        if ($action === 'clean_orphans') {
            try {
                // Properly find orphaned companies (those whose owner user no longer exists) and safely cascade delete them
                $orphan_companies = $db->fetchAll("SELECT id FROM companies WHERE (owner_id IS NULL OR owner_id NOT IN (SELECT id FROM users)) AND NOT (COALESCE(subdomain, '') = 'fitpower' OR LOWER(COALESCE(name, '')) LIKE '%fitpower%')");
                $c_deleted = 0;
                foreach ($orphan_companies as $oc) {
                    $res = SuperAdminCompanies::deleteCompany((int) $oc['id']);
                    if ($res['success']) {
                        $c_deleted++;
                    }
                }

                $stmt = $db->execute("DELETE FROM employees WHERE company_id NOT IN (SELECT id FROM companies)");
                $e_deleted = $stmt ? $stmt->rowCount() : 0;
                $stmt = $db->execute("DELETE FROM services WHERE company_id NOT IN (SELECT id FROM companies)");
                $s_deleted = $stmt ? $stmt->rowCount() : 0;

                $messages[] = "Siroty vyčistené: Companies: {$c_deleted}, Employees: {$e_deleted}, Services: {$s_deleted}.";
            } catch (Exception $e) {
                $errors[] = "Chyba pri čistení: " . $e->getMessage();
            }
        }

        return ['messages' => $messages, 'errors' => $errors, 'sql_result' => $sql_result];
    }

    /**
     * Handle Mailbox Tester actions.
     *
     * Processes SMTP socket health verification, transactional email preview dispatches,
     * background cron trigger execution via shell_exec, and registration flow simulation.
     *
     * @param array $post SuperAdmin mailbox test form data
     * @return array ['messages' => [], 'errors' => [], 'smtp_status' => null]
     */
    public static function handleTesterAction(array $post): array
    {
        $messages = [];
        $errors = [];
        $smtp_status = null;
        $tester_action = $post['tester_action'] ?? '';

        if ($tester_action === 'test_smtp') {
            try {
                if (!defined(constant_name: 'SMTP_HOST') || !defined(constant_name: 'SMTP_PORT')) {
                    throw new Exception(message: "SMTP_HOST alebo SMTP_PORT nie sú definované v configu.");
                }
                $errno = 0;
                $errstr = '';
                $host = SMTP_HOST;
                $port = SMTP_PORT;
                $timeout = 5.0;
                $fp = @fsockopen($host, $port, $errno, $errstr, $timeout);
                if (!$fp) {
                    $smtp_status = ['success' => false, 'message' => "Chyba pripojenia na SMTP: $errstr ($errno)"];
                } else {
                    fclose($fp);
                    $smtp_status = ['success' => true, 'message' => "Spojenie s " . SMTP_HOST . ":" . SMTP_PORT . " prebehlo úspešne."];
                }
            } catch (\Throwable $e) {
                $smtp_status = ['success' => false, 'message' => $e->getMessage()];
            }
        }

        if ($tester_action === 'test_email') {
            $email = trim(string: $post['test_email_address'] ?? '');
            $template = $post['email_template'] ?? '';
            if (!filter_var(value: $email, filter: FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Neplatná e-mailová adresa.';
            } else {
                $data = [
                    'customer_name' => 'Testovací Zákazník',
                    'service_name' => 'Premium Masáž',
                    'employee_name' => 'Janko Hraško',
                    'company_name' => 'Lavdin Relax',
                    'date' => date('d.m.Y', strtotime('+1 day')),
                    'time' => '14:00',
                    'price' => '35.00 €',
                    'cancel_url' => 'https://' . APP_DOMAIN . '/cancel-test',
                    'confirmUrl' => 'https://' . APP_DOMAIN . '/confirm-test',
                    'editUrl' => 'https://' . APP_DOMAIN . '/edit-test',
                    'rejectUrl' => 'https://' . APP_DOMAIN . '/reject-test',
                    'review_url' => 'https://' . APP_DOMAIN . '/review-test',
                    'book_again_url' => 'https://' . APP_DOMAIN . '/book-test',
                    'recipient_email' => $email,
                    'company_id' => 1,
                    'coupon_code' => 'TEST-10',
                    'variant' => 'multi',
                    'tags' => ['masáž', 'relax'],
                    'address' => 'Testovacia ulica 1',
                    'phone' => '+421 900 123 456',
                    'email' => 'firma@' . APP_DOMAIN,
                    'hours' => 'Po-Pi 08:00 - 18:00'
                ];

                try {
                    switch ($template) {
                        case 'welcome':
                            $subject = 'Vitajte na testovacom Lavdin';
                            $html = Mail::getTemplate($subject, 'Vitajte!', 'Toto je test.', 'Prihlásiť', 'https://' . APP_DOMAIN);
                            break;
                        case 'password_reset':
                            $subject = 'Obnova hesla (Test)';
                            $html = Mail::getPasswordResetTemplate('https://' . APP_DOMAIN . '/reset-test');
                            break;
                        case 'claim_business':
                            $subject = 'Nárok na prevádzku (Test)';
                            $html = Mail::getClaimBusinessTemplate($data);
                            break;
                        case 'appointment_reminder':
                            $subject = 'Pripomenutie termínu (Test)';
                            $html = Mail::getAppointmentReminderTemplate($data);
                            break;
                        case 'follow_up':
                            $subject = 'Ako sa vám u nás páčilo? (Test)';
                            $html = Mail::getFollowUpTemplate($data);
                            break;
                        case 'win_back':
                            $subject = 'Chýbate nám (Test)';
                            $html = Mail::getWinBackTemplate($data);
                            break;
                        case 'birthday':
                            $subject = 'Všetko najlepšie k narodeninám! (Test)';
                            $html = Mail::getBirthdayTemplate($data);
                            break;
                        default:
                            throw new Exception("Neznáma šablóna.");
                    }
                    if (Mail::send($email, $subject, $html, true)) {
                        $messages[] = 'E-mail (šablóna: ' . htmlspecialchars($template) . ') bol úspešne odoslaný.';
                    } else {
                        $errors[] = 'E-mail nebol odoslaný.';
                    }
                } catch (Exception $e) {
                    $errors[] = 'Chyba: ' . $e->getMessage();
                }
            }
        }

        if ($tester_action === 'test_cron') {
            $script = $post['cron_script'] ?? '';
            $allowed = ['cron_appointment_reminders.php', 'cron_post_visit_followup.php', 'cron_winback_campaign.php', 'cron_birthday_greetings.php', 'cron_email_campaign.php'];
            if (in_array($script, $allowed)) {
                $path = dirname(__DIR__) . '/Cron/' . $script;
                if (file_exists($path)) {
                    $cron_output = shell_exec("php " . escapeshellarg($path) . " 2>&1") ?? "Chyba pri spustení PHP scriptu.";
                    $messages[] = 'Cron ' . htmlspecialchars($script) . ' bol spustený.';
                } else {
                    $errors[] = 'Súbor ' . htmlspecialchars($script) . ' neexistuje.';
                }
            } else {
                $errors[] = 'Neplatný cron script.';
            }
        }

        if ($tester_action === 'mock_data' && ($post['mock_type'] ?? '') === 'registration') {
            $unique = time();
            $data = ['name' => 'Mock Company ' . $unique, 'email' => "mock{$unique}@" . APP_DOMAIN, 'password' => 'MockPass123!', 'subdomain' => "mock-{$unique}", 'firstname' => 'Mock', 'lastname' => 'Admin', 'street' => 'Mock Street 1', 'city' => 'Mock City', 'zip' => '12345', 'phone' => '+421900000000'];
            try {
                $result = $GLOBALS["app"]->get(Company::class)->register($data);
                if ($result['success']) {
                    $messages[] = 'Registrácia simulovaná úspešne!';
                } else {
                    $errors[] = 'Chyba pri simulácii: ' . $result['error'];
                }
            } catch (Exception $e) {
                $errors[] = 'Chyba: ' . $e->getMessage();
            }
        }

        return ['messages' => $messages, 'errors' => $errors, 'smtp_status' => $smtp_status];
    }
}
