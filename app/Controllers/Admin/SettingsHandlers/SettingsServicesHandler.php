<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;
use Exception;
use Throwable;

use function is_array;

/**
 * Services & Service Categories Settings Handler
 *
 * Manages service catalog entries, pricing, duration, category taxonomy, fixed-time
 * booking slots, and assigned employee linkages for merchant services.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Requires non-empty service name; prevents publishing blank/unnamed services
 * - Scoped strictly to company_id across services, categories, and employee assignments
 * - Performs cascading cleanups on associated join tables before service deletion
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries and persists services, categories, employee_services, service_fixed_slots
 */
class SettingsServicesHandler extends SettingsHandlerBase
{
    /**
     * Handles service and category creation, modification, deletion, and fixed slot scheduling.
     *
     * Processes 'add_service', 'fixed_slot_day', 'add_category', 'delete_service',
     * and 'delete_category' POST payloads. Sets $new_category_id and $service_id on base.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('add_service')) {
            try {
                $is_addon = request()->hasPost('is_addon') ? 1 : 0;
                $is_fixed = request()->hasPost('is_fixed_slot') ? 1 : 0;
                $desc = request()->post('svc_description') ?? '';
                $cat_id = !empty(request()->post('svc_category_id')) ? (int) request()->post('svc_category_id') : null;
                if ($cat_id) {
                    $valid_cat = Database::getInstance()->fetchValue("SELECT id FROM categories WHERE id = ? AND company_id = ?", [$cat_id, $company_id]);
                    if (!$valid_cat) {
                        $cat_id = null;
                    }
                }
                $max_cap = !empty(request()->post('max_capacity')) ? (int) request()->post('max_capacity') : 1;
                $svc_id = !empty(request()->post('service_id')) ? (int) request()->post('service_id') : null;

                $svc_name = trim((string) (request()->post('svc_name') ?? ''));
                // UPDATE 2 [SVC-NEW-001]: never publish a fabricated default service from an empty form.
                if ($svc_name === '') {
                    http_response_code(422);
                    $error_msg = 'Názov služby je povinný.';
                    return false;
                }

                $price = request()->hasPost('price') && is_numeric(request()->post('price')) ? (float) request()->post('price') : 0.00;
                $duration = request()->hasPost('duration') && is_numeric(request()->post('duration')) ? (int) request()->post('duration') : 30;

                $db = Database::getInstance();
                if ($svc_id) {
                    try {
                        $db->execute(
                            "UPDATE services SET name=?, description=?, price=?, duration=?, category_id=?, is_addon=?, max_capacity=?, is_fixed_slot=? WHERE id=? AND company_id=?",
                            [$svc_name, $desc, $price, $duration, $cat_id, $is_addon, $max_cap, $is_fixed, $svc_id, $company_id]
                        );
                        $action_success = true;
                        $success_msg = "Služba upravená.";
                    } catch (\App\Core\Exceptions\HttpResponseException $e) {
                        throw $e;
                    } catch (Exception $e) {
                        $action_success = false;
                        $stmt_error = $e->getMessage();
                    }
                } else {
                    try {
                        $db->execute(
                            "INSERT INTO services (company_id, name, description, price, duration, category_id, is_addon, max_capacity, is_fixed_slot) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                            [$company_id, $svc_name, $desc, $price, $duration, $cat_id, $is_addon, $max_cap, $is_fixed]
                        );
                        $action_success = true;
                        $svc_id = (int) $db->getPDO()->lastInsertId();
                        $this->service_id = $svc_id;
                        $success_msg = "Služba pridaná.";
                    } catch (\App\Core\Exceptions\HttpResponseException $e) {
                        throw $e;
                    } catch (Exception $e) {
                        $action_success = false;
                        $stmt_error = $e->getMessage();
                    }
                }

                if ($action_success && $svc_id) {
                    // Handle fixed slots only if inserting a new service (existing slots have their own form handler)
                    if (empty(request()->post('service_id')) && $is_fixed && !empty(request()->post('new_fixed_slot_day'))) {
                        foreach (request()->post('new_fixed_slot_day') as $idx => $day) {
                            $time = request()->getPostArray()['new_fixed_slot_time'][$idx] ?? '08:00';
                            Database::getInstance()->execute("INSERT INTO service_fixed_slots (service_id, day_of_week, start_time) VALUES (?, ?, ?)", [$svc_id, $day, $time]);
                        }
                    }

                    // Handle employee assignments
                    Database::getInstance()->execute("DELETE FROM employee_services WHERE service_id = ?", [$svc_id]);
                    if (!empty(request()->post('assigned_employees')) && is_array(request()->post('assigned_employees'))) {
                        foreach (request()->post('assigned_employees') as $emp_id) {
                            $emp_belongs = Database::getInstance()->fetchValue("SELECT 1 FROM employees WHERE id = ? AND company_id = ?", [$emp_id, $company_id]);
                            if ($emp_belongs) {
                                Database::getInstance()->execute("INSERT INTO employee_services (employee_id, service_id) VALUES (?, ?)", [(int) $emp_id, $svc_id]);
                            }
                        }
                    }
                } else {
                    $error_msg = "Chyba pri ukladaní služby: " . ($stmt_error ?? 'Neznáma chyba');
                    unset($success_msg);
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                http_response_code(500);
                $error_msg = "Chyba pri ukladaní služby: " . $e->getMessage();
            }
        }

        if (request()->hasPost('fixed_slot_day') && is_array(request()->post('fixed_slot_day'))) {
            foreach (request()->post('fixed_slot_day') as $svc_id => $days) {
                $svc_id = (int) $svc_id;
                $belongs = Database::getInstance()->fetchValue("SELECT 1 FROM services WHERE id = ? AND company_id = ?", [$svc_id, $company_id]);
                if ($belongs) {
                    Database::getInstance()->execute("DELETE FROM service_fixed_slots WHERE service_id = ?", [$svc_id]);
                    if (is_array($days)) {
                        foreach ($days as $idx => $day) {
                            $time = request()->getPostArray()['fixed_slot_time'][$svc_id][$idx] ?? '08:00';
                            Database::getInstance()->execute("INSERT INTO service_fixed_slots (service_id, day_of_week, start_time) VALUES (?, ?, ?)", [$svc_id, $day, $time]);
                        }
                    }
                    if (request()->has('view') && request()->get('view') === 'services') {
                        $success_msg = "Termíny služieb boli aktualizované.";
                    }
                }
            }
        }

        if (request()->hasPost('add_category')) {
            $cat_name = trim(request()->post('cat_name') ?? '');
            if (empty($cat_name)) {
                http_response_code(400);
                $error_msg = "Zadajte názov kategórie.";
            } else {
                $existing = Database::getInstance()->fetchValue("SELECT id FROM categories WHERE company_id = ? AND name = ?", [$company_id, $cat_name]);
                if ($existing) {
                    http_response_code(400);
                    $error_msg = "Kategória s týmto názvom už existuje.";
                } else {
                    try {
                        Database::getInstance()->execute("INSERT INTO categories (company_id, name) VALUES (?, ?)", [$company_id, $cat_name]);
                        $success_msg = "Kategória pridaná.";
                        $this->new_category_id = (int) Database::getInstance()->getPDO()->lastInsertId();
                    } catch (\App\Core\Exceptions\HttpResponseException $e) {
                        throw $e;
                    } catch (Exception $e) {
                        $error_msg = "Chyba pri pridávaní kategórie: " . $e->getMessage();
                    }
                }
            }
        }
        if (request()->hasPost('delete_service')) {
            $sid = (int) request()->post('delete_service');

            // Prevent orphaned data if ON DELETE CASCADE is missing
            Database::getInstance()->execute("DELETE FROM employee_services WHERE service_id = ?", [$sid]);
            Database::getInstance()->execute("DELETE FROM service_fixed_slots WHERE service_id = ?", [$sid]);
            Database::getInstance()->execute("DELETE FROM company_showcase_services WHERE service_id = ?", [$sid]);

            if (Database::getInstance()->execute("DELETE FROM services WHERE id=? AND company_id=?", [$sid, $company_id])) {
                $success_msg = "Služba odstránená.";
            }
        }

        if (request()->hasPost('delete_category')) {
            $cid = (int) request()->post('delete_category');
            $valid = Database::getInstance()->fetchValue("SELECT 1 FROM categories WHERE id=? AND company_id=?", [$cid, $company_id]);
            if ($valid) {
                $count = Database::getInstance()->fetchValue("SELECT COUNT(*) FROM services WHERE category_id=?", [$cid]);
                if ($count > 0) {
                    $error_msg = "Kategória obsahuje služby.";
                } elseif (Database::getInstance()->execute("DELETE FROM categories WHERE id=? AND company_id=?", [$cid, $company_id])) {
                    $success_msg = "Kategória odstránená.";
                }
            }
        }

        return $reload_needed;
    }
}
