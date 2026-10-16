<?php

namespace App\Controllers\Superadmin;

use App\Models\Order;
use App\Core\Mail;
use App\Models\Company;
use App\Core\Classes\Database;
use Exception;
use App\Core\Classes\View;

use function defined;
use function in_array;

/**
 * Superadmin email template and cron job testing console controller.
 *
 * Provides diagnostic tools to test SMTP connectivity, trigger individual
 * transactional email templates (welcome, activation, reminder, winback, etc.),
 * execute scheduled cron scripts in a test sandbox, and generate mock bookings/registrations.
 *
 * HTTP Endpoints:
 * - ANY /superadmin/email_tester
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 * - POST actions verify CSRF token.
 *
 * Dependencies:
 * - Mail helper (template rendering and SMTP dispatch)
 * - Company and Order models
 * - Database (PDO wrapper)
 * - View::renderPage()
 */
class SuperadminEmailTesterController
{
    /**
     * Renders email & cron testing dashboard and handles test action dispatches.
     *
     * @return void
     * @throws \App\Core\Exceptions\HttpResponseException
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/email-tester';

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        $page_title = 'Super Admin | Email & Cron Tester';

        $has_dashboard_layout = true;

        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header("Location: /login");
            exit;
        }

        $flash = '';
        $cron_output = '';
        $smtp_status = null;

        // Handle POST Actions
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && request()->hasPost('csrf_token') && function_exists('verify_csrf_token') && verify_csrf_token(request()->post('csrf_token'))) {
            $action = request()->post('tester_action') ?? '';

            // 1. SMTP Connectivity Test
            if ($action === 'test_smtp') {
                try {
                    // Test connectivity by opening socket to SMTP host
                    if (!defined('SMTP_HOST') || !defined('SMTP_PORT')) {
                        throw new Exception("SMTP_HOST alebo SMTP_PORT nie sú definované v configu.");
                    }
                    $protocol = (defined('SMTP_SECURE') && SMTP_SECURE === 'ssl') ? 'ssl://' : '';
                    $host = (strpos(SMTP_HOST, '://') === false) ? $protocol . SMTP_HOST : SMTP_HOST;
                    $fp = @fsockopen($host, SMTP_PORT, $errno, $errstr, 5);
                    if (!$fp) {
                        $smtp_status = ['success' => false, 'message' => "Chyba pripojenia na SMTP: $errstr ($errno)"];
                    } else {
                        fclose($fp);
                        $smtp_status = ['success' => true, 'message' => "Spojenie s " . SMTP_HOST . ":" . SMTP_PORT . " prebehlo úspešne."];
                    }
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (\Exception $e) {
                    $smtp_status = ['success' => false, 'message' => $e->getMessage()];
                }
            }

            // 2. Test Single Email Template
            if ($action === 'test_email') {
                $email = trim(request()->post('test_email_address') ?? '');
                $template = request()->post('email_template') ?? '';

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $flash = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Neplatná e-mailová adresa.</div>';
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

                    $subject = '';
                    $html = '';

                    try {
                        switch ($template) {
                            case 'welcome':
                                $subject = 'Vitajte na testovacom Lavdin';
                                $html = Mail::getTemplate($subject, 'Vitajte!', 'Toto je testovací uvítací e-mail.', 'Prihlásiť sa', 'https://' . APP_DOMAIN);
                                break;
                            case 'activation':
                                $subject = 'Aktivácia Vášho účtu (Test)';
                                $html = Mail::getTemplate($subject, 'Aktivácia Vášho účtu', 'Váš účet v systéme Lavdin bol úspešne vytvorený administrátorom. Pre jeho aktiváciu a nastavenie Vášho hesla prosím kliknite na tlačidlo nižšie.', 'Aktivovať účet', 'https://' . APP_DOMAIN . '/activate?token=test');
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

                        $result = Mail::send($email, $subject, $html, true);
                        $flash = $result ? '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>E-mail (šablóna: <strong>' . htmlspecialchars($template) . '</strong>) bol úspešne odoslaný na ' . htmlspecialchars($email) . '.</div>' : '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>E-mail nebol odoslaný. Skontrolujte SMTP nastavenia alebo logy.</div>';
                    } catch (\App\Core\Exceptions\HttpResponseException $e) {
                        throw $e;
                    } catch (\Exception $e) {
                        $flash = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Chyba pri generovaní e-mailu: ' . $e->getMessage() . '</div>';
                    }
                }
            }

            // 3. Test Cron Scripts
            if ($action === 'test_cron') {
                $script = request()->post('cron_script') ?? '';
                $allowed_scripts = [
                    'cron_appointment_reminders.php',
                    'cron_post_visit_followup.php',
                    'cron_winback_campaign.php',
                    'cron_birthday_greetings.php',
                    'cron_email_campaign.php'
                ];

                if (in_array($script, $allowed_scripts)) {
                    $path = dirname(__DIR__, 2) . '//Cron/' . $script;
                    if (file_exists($path)) {
                        $cron_output = shell_exec("php " . escapeshellarg($path) . " 2>&1");
                        if ($cron_output === null) {
                            $cron_output = "Chyba pri spustení PHP scriptu. Skontrolujte prístupové práva shell_exec.";
                        }
                        $flash = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Cron <strong>' . htmlspecialchars($script) . '</strong> bol spustený. Výstup nájdete nižšie.</div>';
                    } else {
                        $flash = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Súbor ' . htmlspecialchars($script) . ' neexistuje.</div>';
                    }
                } else {
                    $flash = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Neplatný cron script.</div>';
                }
            }

            // 4. Mock Registration and Appointments
            if ($action === 'mock_data') {
                $mock_type = request()->post('mock_type') ?? '';
                $db = Database::getInstance();

                try {
                    if ($mock_type === 'registration') {
                        $unique = time();
                        $data = [
                            'name' => "Mock Company $unique",
                            'email' => "mock{$unique}@" . APP_DOMAIN,
                            'password' => 'MockPass123!',
                            'subdomain' => "mock-{$unique}",
                            'firstname' => 'Mock',
                            'lastname' => 'Admin',
                            'street' => 'Mock Street 1',
                            'city' => 'Mock City',
                            'zip' => '12345',
                            'phone' => '+421900000000'
                        ];
                        $result = $GLOBALS["app"]->get(Company::class)->register($data);

                        $flash = ($result['success']) ? '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Registrácia bola simulovaná úspešne! Vytvorená firma ID: ' . $result['company_id'] . ', Subdoména: ' . $data['subdomain'] . '</div>' : '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Chyba pri simulácii registrácie: ' . $result['error'] . '</div>';
                    } elseif ($mock_type === 'appointment') {
                        // Get latest company
                        $company_id = (int) $db->fetchValue("SELECT id FROM companies ORDER BY id DESC LIMIT 1");
                        if ($company_id) {
                            // Make sure they have a service
                            $service_id = (int) $db->fetchValue("SELECT id FROM services WHERE company_id = ?", [$company_id]);
                            if (!$service_id) {
                                $db->execute("INSERT INTO services (company_id, name, duration, price) VALUES (?, 'Mock Service', 60, 20.00)", [$company_id]);
                                $service_id = (int) $db->lastInsertId();
                            }

                            // Create an appointment for exactly 2 hours from now to test reminders
                            $time_in_2_hours = strtotime('+2 hours');
                            $date = date('Y-m-d', $time_in_2_hours);
                            $start_time = date('H:00:00', $time_in_2_hours);
                            $end_time = date('H:00:00', strtotime('+3 hours'));

                            $db->execute("INSERT INTO orders (company_id, service_id, status, first_name, last_name, email, phone, final_price) VALUES (?, ?, 'confirmed', 'Test', 'Zákazník', 'test_customer@lavdin.sk', '+421900000000', 20.00)", [$company_id, $service_id]);
                            $order_id = (int) $db->lastInsertId();

                            $db->execute("INSERT INTO appointments (order_id, date, start_time, end_time) VALUES (?, ?, ?, ?)", [$order_id, $date, $start_time, $end_time]);

                            // Enable marketing settings for reminder
                            $db->execute("INSERT IGNORE INTO marketing_settings (company_id, reminder_enabled, reminder_hours_before) VALUES (?, 1, 24)", [$company_id]);
                            $db->execute("UPDATE marketing_settings SET reminder_enabled = 1, reminder_hours_before = 24 WHERE company_id = ?", [$company_id]);

                            $flash = "<div class=\"alert alert-success\"><i class=\"fas fa-check-circle me-2\"></i>Bola vytvorená testovacia rezervácia (Order ID: $order_id) pre firmu ID: $company_id na čas: $date $start_time (vhodné na testovanie Cronu pripomienok).</div>";
                        } else {
                            $flash = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Neexistuje žiadna firma pre vytvorenie rezervácie. Vytvorte najprv Mock Firmu.</div>';
                        }
                    }
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (\Exception $e) {
                    $flash = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Chyba: ' . $e->getMessage() . '</div>';
                }
            }
        }
        View::renderPage('Superadmin/email-tester', get_defined_vars());
    }
}
