<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;
use App\Models\Employee;
use Exception;

use function count;

/**
 * Tenant admin manual appointment booking controller.
 *
 * Allows managers to create walk-in, phone, or recurring appointments manually,
 * selecting services, employees, custom durations, and managing pessimistic slot locks.
 *
 * HTTP Endpoints:
 * - ANY /admin/book_manual
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 * - POST action verifies CSRF token.
 *
 * Dependencies:
 * - Database (PDO wrapper with transactions and pessimistic row locking)
 * - Employee model
 * - View::renderPage()
 */
class AdminBookManualController
{
    /**
     * Renders manual reservation form and processes batch appointment creation.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);



        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;
        if (!$is_admin) {
            header('Location: /login');
            exit;
        }

        $page_title = 'Manuálne rezervácie - Lavdin';
        $current_page = 'book-manual';
        $has_dashboard_layout = true;
        $company_id = $_SESSION['company_id'] ?? null;
        if ($company_id === null) {
            if (isset($role) && $role === 'superadmin') {
                header('Location: /admin/index');
                exit;
            } else {
                header('Location: /login');
                exit;
            }
        }
        $company_id = (int) $company_id;
        // Fetch data for dropdowns
        $employees = Employee::getAll($company_id);
        $services = Database::getInstance()->fetchAll("SELECT id, name, duration, price FROM services WHERE company_id = ?", [$company_id]);

        // Fetch existing customers for quick selection (optimized: fetch last 100 and filter in PHP to avoid heavy DISTINCT sort overhead)
        $recent_orders = Database::getInstance()->fetchAll("
            SELECT first_name, last_name, email, phone 
            FROM orders 
            WHERE company_id = ? 
            AND status != 'blocked'
            ORDER BY id DESC 
            LIMIT 100
        ", [$company_id]);

        $recent_customers = [];
        $seen = [];
        foreach ($recent_orders as $o) {
            $email = strtolower(trim($o['email'] ?? ''));
            $phone = strtolower(trim($o['phone'] ?? ''));
            $key = "$email|$phone";
            if (!isset($seen[$key]) && !empty($o['first_name'])) {
                $seen[$key] = true;
                $recent_customers[] = $o;
                if (count($recent_customers) >= 20) {
                    break;
                }
            }
        }

        $success_msg = $error_msg = "";

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!request()->hasPost('csrf_token') || !verify_csrf_token(request()->post('csrf_token'))) {
                $error_msg = "CSRF verification failed.";
            } else {
                $employee_id = (int) (request()->post('employee_id') ?? 0);
                $service_id = (int) (request()->post('service_id') ?? 0);
                $status = request()->post('status') ?? 'confirmed';
                $duration = (int) (request()->post('duration') ?? 60);

                $customer_first_name = trim(request()->post('first_name') ?? '');
                $customer_last_name = trim(request()->post('last_name') ?? '');
                $customer_email = trim(request()->post('email') ?? '');
                $customer_phone = trim(request()->post('phone') ?? '');

                $dates_str = request()->post('dates') ?? '';
                $time = request()->post('time') ?? '';

                $dates = array_filter(array_map('trim', explode(',', $dates_str)));

                if (empty($dates)) {
                    $error_msg = "Zadajte aspoň jeden dátum.";
                } elseif (!$service_id) {
                    $error_msg = "Vyberte službu.";
                } elseif (!$employee_id) {
                    $error_msg = "Vyberte zamestnanca.";
                } elseif (empty($time)) {
                    $error_msg = "Zadajte čas začiatku.";
                } else {
                    $success_count = 0;
                    $fail_count = 0;
                    $db = Database::getInstance();

                    foreach ($dates as $date_input) {
                        $date = lavdin_date_parse($date_input);
                        if (empty($date)) {
                            continue;
                        }

                        $start_timestamp = strtotime("$date $time");
                        if (!$start_timestamp) {
                            continue;
                        }
                        $end_time = date('H:i:s', $start_timestamp + $duration * 60);

                        $db->beginTransaction();

                        try {
                            // 1. Pessimistic Lock Check: Fetch overlapping appointments FOR UPDATE
                            $is_booked = $db->fetchRow("
                                SELECT a.id 
                                FROM appointments a
                                JOIN orders o ON a.order_id = o.id
                                WHERE a.employee_id = ? 
                                AND a.date = ? 
                                AND a.start_time < ? 
                                AND a.end_time > ?
                                AND o.status NOT IN ('cancelled', 'blocked')
                                FOR UPDATE
                            ", [$employee_id, $date, $end_time, $time]);

                            if ($is_booked) {
                                throw new Exception("Termín $date $time je už obsadený.");
                            }

                            // Enforce Tier limit for Reservations
                            $comp = $db->fetchRow("SELECT billing_plan FROM companies WHERE id = ?", [$company_id]);
                            $plan = $comp['billing_plan'] ?? 'free';
                            $limit = function_exists('plan_has_feature') ? plan_has_feature($plan, 'reservations_limit_per_month') : -1;

                            if ($limit > 0) {
                                $firstDay = date('Y-m-01 00:00:00');
                                $lastDay = date('Y-m-t 23:59:59');
                                $currentMonthCount = (int) $db->fetchValue("
                                    SELECT COUNT(DISTINCT o.id) 
                                    FROM orders o
                                    JOIN appointments a ON o.id = a.order_id
                                    WHERE o.company_id = ? AND a.date >= ? AND a.date <= ? AND o.status != 'cancelled'
                                ", [$company_id, date('Y-m-01'), date('Y-m-t')]);

                                if ($currentMonthCount >= $limit) {
                                    throw new Exception("Dosiahli ste mesačný limit rezervácií pre váš balík ({$limit}). Pre viac rezervácií je potrebné navýšiť predplatné.");
                                }
                            }

                            // 2. Insert Order
                            $db->execute(
                                "INSERT INTO orders (company_id, service_id, status, first_name, last_name, email, phone) VALUES (?, ?, ?, ?, ?, ?, ?)",
                                [$company_id, $service_id, $status, $customer_first_name, $customer_last_name, $customer_email, $customer_phone]
                            );

                            $order_id = (int) $db->lastInsertId();

                            if ($order_id) {
                                // 3. Insert Appointment
                                $db->execute(
                                    "INSERT INTO appointments (order_id, employee_id, date, start_time, end_time) VALUES (?, ?, ?, ?, ?)",
                                    [$order_id, $employee_id, $date, $time, $end_time]
                                );
                                $success_count++;
                                $db->commit();
                            } else {
                                throw new Exception("Chyba pri vytvárani objednávky pre $date $time.");
                            }
                        } catch (\App\Core\Exceptions\HttpResponseException $e) {
                            throw $e;
                        } catch (Exception $e) {
                            $db->rollBack();
                            $fail_count++;
                            $error_msg .= $e->getMessage() . "<br>";
                        }
                    }

                    if ($success_count > 0) {
                        $success_msg = "Úspešne vytvorených rezervácií: $success_count.";
                        if ($fail_count > 0) {
                            $success_msg .= " (Zlyhalo: $fail_count)";
                        }
                    } else {
                        $error_msg = "Nepodarilo sa vytvoriť žiadnu rezerváciu.";
                    }
                }
            }
        }
        View::renderPage('Admin/book-manual', get_defined_vars());
    }
}
