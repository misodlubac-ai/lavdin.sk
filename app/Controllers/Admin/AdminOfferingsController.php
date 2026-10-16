<?php

namespace App\Controllers\Admin;

use App\Core\Classes\Database;
use App\Core\Classes\View;
use App\Models\Employee;

/**
 * Tenant admin business offerings and combined catalog controller.
 *
 * Consolidates management of tenant physical products and bookable services,
 * category groupings, assigned staff mappings, and fixed time slots.
 *
 * HTTP Endpoints:
 * - GET /admin/offerings
 *
 * Authorization:
 * - Requires authenticated session with 'company_admin' or 'superadmin' role.
 * - Requires active tenant company_id.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - Employee model
 * - AdminSettingsPostHandlerController (delegated post handling)
 * - View::renderPage()
 */
class AdminOfferingsController
{
    /**
     * Renders combined offerings management view and delegates post mutations.
     *
     * @return void
     */
    public function index()
    {
        // Handle POST requests for Settings Modules (e.g. Services)
        (new AdminSettingsPostHandlerController())->index();

        extract($GLOBALS, EXTR_SKIP);
        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;

        if (!$is_admin && $role !== 'company_admin') {
            header('Location: /login');
            exit;
        }

        $page_title = 'Moja ponuka';
        $current_page = 'offerings';
        $has_dashboard_layout = true;

        $company_id = $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            header('Location: /login');
            exit;
        }

        $db = Database::getInstance();

        // Products
        $has_products = has_permission((int)$user_id, 'manage_products');
        $products = [];
        if ($has_products) {
            $products = $db->fetchAll("SELECT * FROM products WHERE company_id = ? ORDER BY created_at DESC", [$company_id]);
        }

        // Services
        $categories = $db->fetchAll("SELECT * FROM categories WHERE company_id = ? ORDER BY name", [$company_id]);
        $services = $db->fetchAll("SELECT s.*, c.name as category_name FROM services s LEFT JOIN categories c ON s.category_id = c.id WHERE s.company_id = ? ORDER BY c.name, s.name", [$company_id]);

        // Employee logic for services
        $all_service_ids = array_column($services, 'id');
        $employee_services_map = [];
        $fixed_slots_map = [];
        if (!empty($all_service_ids)) {
            $placeholders = implode(',', array_fill(0, count($all_service_ids), '?'));
            $emp_srvs = $db->fetchAll("SELECT employee_id, service_id FROM employee_services WHERE service_id IN ($placeholders)", $all_service_ids);
            foreach ($emp_srvs as $es) {
                $employee_services_map[$es['service_id']][] = $es['employee_id'];
            }
            $slots = $db->fetchAll("SELECT * FROM service_fixed_slots WHERE service_id IN ($placeholders) ORDER BY day_of_week, start_time", $all_service_ids);
            foreach ($slots as $slot) {
                $fixed_slots_map[$slot['service_id']][] = $slot;
            }
        }
        $employees = Employee::getAll($company_id);

        // Settings/Module properties used by services.php
        $active_view = 'services';
        $has_custom_branding = has_permission((int)$user_id, 'custom_branding');

        View::renderPage('Admin/offerings', get_defined_vars());
    }
}
