<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Models\Employee;
use App\Core\Classes\Database;

use function count;

/**
 * Staff Employees Settings Handler
 *
 * Processes creation, modification, deletion, and media avatar uploads for company
 * staff members and specialists. Enforces plan tier employee limits (max_employees).
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Governed by 'has_manage_employees' permission check
 * - Enforces tier-based max employee quotas via get_tier_limits()
 *
 * Downstream Dependencies:
 * - App\Models\Employee: Employee CRUD methods (add, edit, delete, getAll)
 * - App\Core\Classes\Database: Queries company billing plan
 * - upload_company_media(): Media handling for employee avatars
 */
class SettingsEmployeesHandler extends SettingsHandlerBase
{
    /**
     * Handles employee creation, profile edits, image uploads, and deletions.
     *
     * Processes 'Employee::add', 'Employee::edit', and 'Employee::delete_action' POST payloads.
     * Enforces subscription tier limits on new staff additions.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('Employee::add') || request()->hasPost('Employee::edit')) {
            $employee_data = [
                'firstname' => request()->post('emp_firstname') ?? '',
                'lastname' => request()->post('emp_lastname') ?? '',
                'email' => request()->post('emp_email') ?? '',
                'phone' => request()->post('emp_phone') ?? '',
                'position' => request()->post('emp_position') ?? '',
                'description' => request()->post('emp_description') ?? '',
                'is_active' => request()->hasPost('emp_is_active') ? 1 : 0,
                'services' => request()->post('services') ?? [],
                'create_access' => request()->hasPost('create_access') ? 1 : 0,
                'password' => request()->post('password') ?? ''
            ];

            // Handle Employee Image Upload
            if (isset($_FILES['emp_image_file']) && $_FILES['emp_image_file']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($company_id, $_FILES['emp_image_file'], 'employees');
                if ($upload_res) {
                    $employee_data['profile_image'] = $upload_res;
                }
            } else {
                $employee_data['profile_image'] = request()->post('profile_image_existing') ?? '';
            }

            if (request()->hasPost('Employee::add') && empty(request()->post('employee_id'))) {
                $plan = Database::getInstance()->fetchValue("SELECT billing_plan FROM companies WHERE id = ?", [$company_id]);
                $tier_limits = get_tier_limits($plan ?? 'starter');
                $max_employees = $tier_limits['max_employees'];
                $current_count = count(Employee::getAll($company_id));

                if ($max_employees !== -1 && $current_count >= $max_employees) {
                    http_response_code(400);
                    $error_msg = "Dosiahli ste limit zamestnancov pre váš aktuálny plán.";
                    return false;
                }
                $res = Employee::add($company_id, $employee_data);
            } else {
                $res = Employee::edit($company_id, (int) request()->post('employee_id'), $employee_data);
            }

            if ($res['success']) {
                $success_msg = "Zamestnanec uložený.";
            } else {
                http_response_code(400);
                $error_msg = $res['error'];
            }
        }

        if (request()->hasPost('Employee::delete_action')) {
            $res = Employee::delete($company_id, (int) request()->post('Employee::delete_action'));
            if ($res['success']) {
                $success_msg = "Zamestnanec odstránený.";
            } else {
                $error_msg = $res['error'];
            }
        }

        return $reload_needed;
    }
}
