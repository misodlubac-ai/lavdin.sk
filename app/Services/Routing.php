<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Routing & Tenant Resolution Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Core\Router (identifies tenant context by incoming subdomain header/host)
 *   - App\Controllers\Frontend\TenantController (resolves layout theme files and active skin)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: Queries tenant company row and profile customization
 *   - Global plan_has_feature() helper: Verifies entitlement to custom branding layouts
 * - Database Tables:
 *   - companies: Subdomain lookup, subscription status, billing plan, active modules
 *   - company_profile: Selected theme layout ('theme_compact.php', 'theme_elegant.php', etc.)
 */

namespace App\Services;

use App\Core\Classes\Database;

use function defined;
use function function_exists;
use function plan_has_feature;

if (!defined('IN_LAVDIN')) {
    exit;
}
/**
 * Modern Routing & Tenant Service Class
 *
 * Manages tenant subdomain resolution, subscription validation during routing,
 * and visual theme resolution based on billing tier entitlements.
 */
class Routing
{
    /**
     * Routing constructor.
     *
     * @param Database $db Injected database service
     */
    public function __construct(private Database $db)
    {
    }

    /**
     * Fetch basic data for a tenant by subdomain.
     *
     * Queries company ID, subscription status, suspension reason, trial end date,
     * plan tier, and active modules by unique subdomain.
     *
     * @param string $subdomain Tenant subdomain slug (e.g. 'fitpower')
     * @return array<string, mixed>|null Company data row or null if not found
     */
    public function getTenantData(string $subdomain): ?array
    {
        return $this->db->fetchRow(
            "SELECT id AS company_id, subscription_status, suspension_reason, trial_ends_at, billing_plan, active_modules 
             FROM companies 
             WHERE subdomain = ?",
            [$subdomain]
        );
    }

    /**
     * Resolves the presentation theme layout and active skin for a tenant company.
     *
     * Enforces plan entitlements: if tenant's plan lacks 'custom_branding', reverts
     * to default 'theme_compact.php'. Maps theme files to active skin keys ('elegant', 'compact', 'unified').
     *
     * @param int $company_id Tenant company ID
     * @return array{theme_path: string, active_theme: string} Path to layout template and theme identifier
     */
    public function resolveTheme(int $company_id): array
    {
        $profile = $this->db->fetchRow(
            "SELECT cp.theme_layout, c.billing_plan 
             FROM companies c 
             LEFT JOIN company_profile cp ON c.id = cp.company_id 
             WHERE c.id = ?",
            [$company_id]
        );

        $plan = $profile['billing_plan'] ?? 'free';
        $theme_layout = $profile['theme_layout'] ?? 'theme_compact.php';

        // If they don't have custom branding, or no valid layout is set, default to compact
        if (!function_exists('plan_has_feature') || !plan_has_feature($plan, 'custom_branding')) {
            $theme_layout = 'theme_compact.php';
        }

        if ($theme_layout === 'theme_elegant.php') {
            $active_theme = 'elegant';
        } elseif ($theme_layout === 'theme_compact.php') {
            $active_theme = 'compact';
        } else {
            $active_theme = 'unified';
        }

        return [
            'theme_path' => "Layout/tenant/theme_master",
            'active_theme' => $active_theme
        ];
    }
}
