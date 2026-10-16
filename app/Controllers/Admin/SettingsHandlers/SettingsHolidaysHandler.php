<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;
use Exception;
use Throwable;

/**
 * Company & Staff Holidays/Unavailability Settings Handler
 *
 * Manages calendar blackout periods, vacation schedules, and temporary business closures
 * for either the entire company or specific assigned staff employees.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Governed by 'has_manage_settings' permission gate in context
 * - Enforces chronological validation: holiday start date cannot be later than end date
 * - Validates employee ownership to prevent foreign company employee association
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries and persists holidays records
 * - lavdin_date_parse(): Normalizes input date strings
 */
class SettingsHolidaysHandler extends SettingsHandlerBase
{
    /**
     * Handles adding and removing business or staff unavailability records.
     *
     * Processes 'add_holiday' and 'delete_holiday' POST requests.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('add_holiday')) {
            try {
                $start = lavdin_date_parse(request()->post('start_date') ?? '');
                $end = lavdin_date_parse(request()->post('end_date') ?? '');
                // UPDATE 2 [HOL-002]: read only the holiday-specific employee selector; generic employee_id collides in the shared settings form.
                $emp_id = !empty(request()->post('holiday_employee_id')) ? (int) request()->post('holiday_employee_id') : null;
                if ($emp_id) {
                    $valid_emp = Database::getInstance()->fetchValue("SELECT id FROM employees WHERE id = ? AND company_id = ?", [$emp_id, $company_id]);
                    if (!$valid_emp) {
                        $emp_id = null;
                    }
                }
                $desc = request()->post('description') ?? '';

                if ($start && $end) {
                    // UPDATE 2 [HOL-001]: do not silently swap user input; invalid ranges must be corrected by the user.
                    if ($start > $end) {
                        http_response_code(422);
                        $error_msg = 'Koniec dovolenky nemôže byť pred začiatkom.';
                        return false;
                    }
                    try {
                        Database::getInstance()->execute("INSERT INTO holidays (company_id, employee_id, start_date, end_date, description) VALUES (?, ?, ?, ?, ?)", [$company_id, $emp_id, $start, $end, $desc]);
                        $success_msg = "Nedostupnosť pridaná.";
                    } catch (\App\Core\Exceptions\HttpResponseException $e) {
                        throw $e;
                    } catch (Exception $e) {
                        throw $e;
                    }
                } else {
                    http_response_code(400);
                    $error_msg = "Zadajte platný dátum od a do.";
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $error_msg = "Chyba pri pridávaní dovolenky: " . $e->getMessage();
            }
        }

        if (request()->hasPost('delete_holiday')) {
            if (Database::getInstance()->execute("DELETE FROM holidays WHERE id=? AND company_id=?", [request()->post('delete_holiday'), $company_id])) {
                $success_msg = "Odstránené.";
            }
        }

        return $reload_needed;
    }
}
