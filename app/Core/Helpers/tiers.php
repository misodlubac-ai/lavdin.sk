<?php

declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    exit;
}

use App\Core\Classes\Database;

/**
 * Returns the simulated tier if the current session is allowed to simulate one
 * (real superadmin, impersonating superadmin, or simulated role), otherwise null.
 * Reads $_SESSION directly: the legacy `$is_impersonating` global is never defined,
 * which previously caused the simulation to be silently ignored while impersonating.
 */
function lavdin_active_simulated_tier(): ?string
{
    if (empty($_SESSION['simulated_tier'])) {
        return null;
    }
    $isPrivileged = ($_SESSION['role'] ?? '') === 'superadmin'
        || !empty($_SESSION['impersonator_id'])
        || !empty($_SESSION['original_superadmin_id'])
        || !empty($_SESSION['simulated_role']);

    return $isPrivileged ? strtolower((string) $_SESSION['simulated_tier']) : null;
}

/**
 * Define the subscription tiers and their allowed permissions/modules.
 */
function get_tier_permissions(string $tier): array
{
    if ($simulated = lavdin_active_simulated_tier()) {
        $tier = $simulated;
    }

    $basePermissions = [
        'view_dashboard',
        'manage_reservations',
        'manage_clients',
        'view_clients',
        'manage_services',
        'email_confirmation',
        'view_analytics',
        'manage_company',
        'manage_messages',
        'manage_support',
        'manage_reviews'
    ];

    return match (strtolower($tier)) {
        'free' => [...$basePermissions],
        'starter', 'standard' => [
            ...$basePermissions,
            'subdomain',
            'own_subdomain',
            'website',
            'own_web',
            'manage_employees',
            'manage_settings',
            'custom_branding',
            'email_reminders',
            'email_feedback',
            'employee_calendar',
            'group_events'
        ],
        'pro' => [
            ...$basePermissions,
            'subdomain',
            'own_subdomain',
            'website',
            'own_web',
            'manage_employees',
            'manage_settings',
            'custom_branding',
            'email_reminders',
            'email_feedback',
            'employee_calendar',
            'group_events',
            'view_marketing',
            'manage_products',
        ],
        'ultimate' => [
            ...$basePermissions,
            'subdomain',
            'own_subdomain',
            'website',
            'own_web',
            'manage_employees',
            'manage_settings',
            'custom_branding',
            'email_reminders',
            'email_feedback',
            'employee_calendar',
            'group_events',
            'view_marketing',
            'manage_products',
            'manage_courses',
            'priority_support',
            'module_toggling',
            'manage_billing',
            'own_domain'
        ],
        default => $basePermissions,
    };
}

/**
 * Check if a plan has a specific feature permission.
 */
function plan_has_feature(string $plan, string $permission): bool
{
    $allowed = get_tier_permissions($plan);
    if (in_array($permission, $allowed, true)) {
        return true;
    }
    if ($permission === 'subdomain') {
        return in_array('own_subdomain', $allowed, true);
    }
    if ($permission === 'own_subdomain') {
        return in_array('subdomain', $allowed, true);
    }
    if ($permission === 'website') {
        return in_array('own_web', $allowed, true) || in_array('website', $allowed, true);
    }
    if ($permission === 'own_web') {
        return in_array('website', $allowed, true) || in_array('own_web', $allowed, true);
    }
    return false;
}

/**
 * Get limits for a specific tier
 */
function get_tier_limits(string $tier): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if ($simulated = lavdin_active_simulated_tier()) {
        $tier = $simulated;
    }

    return match (strtolower($tier)) {
        'free' => [
            'reservations_per_month' => 30,
            'max_employees' => 1,
            'max_locations' => 1,
            'max_gallery_images' => 0,
            'search_boost' => 1.0,
        ],
        'starter', 'standard' => [
            'reservations_per_month' => 100,
            'max_employees' => 2,
            'max_locations' => 1,
            'max_gallery_images' => 10,
            'search_boost' => 1.2,
        ],
        'pro' => [
            'reservations_per_month' => -1,
            'max_employees' => -1,
            'max_locations' => 1,
            'max_gallery_images' => 50,
            'search_boost' => 1.5,
        ],
        'ultimate' => [
            'reservations_per_month' => -1,
            'max_employees' => -1,
            'max_locations' => -1,
            'max_gallery_images' => -1,
            'search_boost' => 2.0,
        ],
        default => [
            'reservations_per_month' => 30,
            'max_employees' => 1,
            'max_locations' => 1,
            'max_gallery_images' => 0,
            'search_boost' => 1.0,
        ],
    };
}

/**
 * Check if a module is active in the company's preferences
 */
function is_module_active(int $companyId, string $module): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $row = Database::getInstance()->fetchRow("SELECT active_modules, billing_plan, subscription_status FROM companies WHERE id = ?", [$companyId]);
    if (!$row) {
        return false;
    }

    $plan = strtolower($row['billing_plan'] ?? '');
    if ($simulated = lavdin_active_simulated_tier()) {
        $plan = $simulated;
    }
    $status = strtolower($row['subscription_status'] ?? '');

    // Strict lock: Website permission/module requires at least standard tier (premium)
    if ($module === 'website' || $module === 'own_web') {
        if ($plan === 'free' || empty($plan)) {
            return false;
        }
        if (function_exists('company_has_module')) {
            return company_has_module($companyId, 'website');
        }
    }

    $modules = json_decode($row['active_modules'] ?? '{}', true);
    if (!is_array($modules)) {
        $modules = [];
    }

    if ($plan === 'ultimate') {
        // Ultimate can toggle modules OFF. Default is ON (true).
        if (empty($row['active_modules'])) {
            return true;
        }
        return isset($modules[$module]) ? (bool)$modules[$module] : true;
    }

    if ($status === 'trial') {
        // Boosted Starter Trial toggles modules ON. Default is OFF (false) for boosts, but TRUE for base features.
        // Website cannot be unlocked as a trial boost if company plan is free
        if (($module === 'website' || $module === 'own_web') && ($plan === 'free' || empty($plan))) {
            return false;
        }
        if (isset($modules[$module])) {
            return (bool)$modules[$module];
        }
        return plan_has_feature($plan, $module);
    }

    return plan_has_feature($plan, $module);
}
