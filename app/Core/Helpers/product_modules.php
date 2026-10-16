<?php

declare(strict_types=1);

use App\Core\Classes\Database;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Standardized Product Modules Helper
 *
 * Manages the three independent core products:
 *  - catalog_listing: Marketplace profile on lavdin.sk/podnik/{slug}
 *  - booking: Standalone reservation engine, hosted booking at /book/{slug}, embed widgets
 *  - website: Dedicated tenant website on {subdomain}.lavdin.sk
 *
 * Plus optional add-on modules:
 *  - pos, ecommerce, courses, marketing
 */

/**
 * Default module settings for backward compatibility.
 * All existing businesses default to having all 3 core products enabled.
 */

function company_default_modules(): array
{
    return [
        'catalog_listing' => true,
        'booking' => true,
        'website' => true,
        'pos' => false,
        'ecommerce' => false,
        'courses' => false,
        'marketing' => false,
    ];
}

/**
 * Check if a company has purchased at least the standard tier (i.e. is premium).
 * Dedicated subdomain website is strictly locked to customers who purchased at least standard tier.
 */
function company_is_premium(int $company_id, bool $fresh = false): bool
{
    static $cache = [];

    if ($company_id <= 0) {
        return false;
    }

    if (function_exists('lavdin_active_simulated_tier') && $sim = lavdin_active_simulated_tier()) {
        return $sim !== 'free';
    }

    if ($fresh) {
        unset($cache[$company_id]);
    } elseif (array_key_exists($company_id, $cache)) {
        return $cache[$company_id];
    }

    try {
        $db = Database::getInstance();
        $row = $db->fetchRow("SELECT billing_plan, subscription_status FROM companies WHERE id = ?", [$company_id]);
        if ($row) {
            $status = strtolower((string)($row['subscription_status'] ?? 'active'));
            if (in_array($status, ['suspended', 'canceled', 'cancelled', 'unpaid', 'expired', 'incomplete_expired'], true)) {
                return $cache[$company_id] = false;
            }

            $plan = strtolower((string)($row['billing_plan'] ?? 'free'));
            return $cache[$company_id] = $plan !== '' && $plan !== 'free';
        }

        return $cache[$company_id] = false;
    } catch (\Throwable $e) {
        return false;
    }
}

/**
 * Get all active modules for a company as an associative array [module => bool].
 */
function company_get_modules(int $company_id, bool $fresh = false): array
{
    static $cache = [];
    if ($fresh) {
        unset($cache[$company_id]);
    }
    if (!$fresh && isset($cache[$company_id])) {
        return $cache[$company_id];
    }

    if ($company_id <= 0) {
        return company_default_modules();
    }

    $raw = null;
    try {
        $db = Database::getInstance();
        $raw = $db->fetchValue("SELECT active_modules FROM companies WHERE id = ?", [$company_id]);
    } catch (\Throwable $e) {
        $raw = null;
    }

    $defaults = company_default_modules();
    $is_premium = company_is_premium($company_id);

    if ($raw === null || $raw === false || $raw === '') {
        // Fallback check options table for legacy settings
        $legacy = get_option("company_{$company_id}_active_modules", null);
        if (is_array($legacy)) {
            $parsed = $defaults;
            foreach ($legacy as $m) {
                if (is_string($m)) {
                    $parsed[$m] = true;
                }
            }
            if (!$is_premium) {
                $parsed['website'] = false;
            }
            $cache[$company_id] = $parsed;
            return $parsed;
        }

        if (!$is_premium) {
            $defaults['website'] = false;
        }
        $cache[$company_id] = $defaults;
        return $defaults;
    }

    $decoded = json_decode((string) $raw, true);
    if (!is_array($decoded)) {
        if (!$is_premium) {
            $defaults['website'] = false;
        }
        $cache[$company_id] = $defaults;
        return $defaults;
    }

    // Merge defaults so missing keys get sensible defaults
    $result = $defaults;
    foreach ($decoded as $key => $val) {
        $result[$key] = (bool) $val;
    }

    // Strict lock: Website requires at least standard tier (premium)
    if (!$is_premium) {
        $result['website'] = false;
    }

    // Ensure at least one core product remains if completely empty
    if (!$result['catalog_listing'] && !$result['booking'] && !$result['website']) {
        $result['catalog_listing'] = true;
    }

    $cache[$company_id] = $result;
    return $result;
}

/**
 * Check if a specific module is active for a company.
 */
function company_has_module(int $company_id, string $module, bool $fresh = false): bool
{
    if ($company_id > 0 && $module === 'website' && !company_is_premium($company_id)) {
        return false;
    }
    $modules = company_get_modules($company_id, $fresh);
    return !empty($modules[$module]);
}

/**
 * Set active modules for a company and persist to database.
 */
function company_set_modules(int $company_id, array $modules): bool
{
    if ($company_id <= 0) {
        return false;
    }

    $current = company_get_modules($company_id, true);
    foreach ($modules as $key => $val) {
        $current[$key] = (bool) $val;
    }

    // Strict lock: Website cannot be activated unless customer has purchased at least standard tier (premium)
    if (!company_is_premium($company_id)) {
        $current['website'] = false;
    }

    // Guard: Ensure at least one core product remains active
    if (!$current['catalog_listing'] && !$current['booking'] && !$current['website']) {
        $current['catalog_listing'] = true;
    }

    try {
        $json = json_encode($current, JSON_UNESCAPED_UNICODE);
        $db = Database::getInstance();
        $db->execute("UPDATE companies SET active_modules = ? WHERE id = ?", [$json, $company_id]);
    } catch (\Throwable $e) {
    }

    // Keep legacy option synced for old components
    $legacyArray = [];
    foreach ($current as $key => $val) {
        if ($val) {
            $legacyArray[] = $key;
        }
    }
    update_option("company_{$company_id}_active_modules", $legacyArray);

    // Clear static cache in memory
    company_get_modules($company_id, true);

    return true;
}

/**
 * Resolve the canonical public URL for a company row based on its tier and active product modules.
 * Avoids N+1 queries when `billing_plan`, `subscription_status`, and `active_modules` are present in $company.
 */
if (!function_exists('company_public_url')) {
    /**
     * Summary of company_public_url
     * @param array $company
     * @return string
     */
    function company_public_url(array $company): string
    {
        $slug = (string) ($company['slug'] ?? $company['subdomain'] ?? '');
        $baseDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';

        $companyId = isset($company['id']) ? (int) $company['id'] : 0;
        $hasWebsite = false;
        $hasCatalog = true;
        $hasBooking = true;

        if (array_key_exists('billing_plan', $company) || array_key_exists('active_modules', $company)) {
            $status = strtolower((string) ($company['subscription_status'] ?? 'active'));
            $plan = strtolower((string) ($company['billing_plan'] ?? 'free'));
            if (function_exists('lavdin_active_simulated_tier') && ($sim = lavdin_active_simulated_tier())) {
                $plan = $sim;
            }
            $isPremium = $status !== 'suspended' && $plan !== '' && $plan !== 'free';

            $decoded = !empty($company['active_modules']) && is_string($company['active_modules'])
                ? json_decode($company['active_modules'], true)
                : (is_array($company['active_modules'] ?? null) ? $company['active_modules'] : null);

            if (is_array($decoded)) {
                $hasWebsite = $isPremium && (bool) ($decoded['website'] ?? true);
                $hasCatalog = (bool) ($decoded['catalog_listing'] ?? true);
                $hasBooking = (bool) ($decoded['booking'] ?? true);
            } else {
                $hasWebsite = $isPremium;
            }
        } elseif ($companyId > 0) {
            $modules = company_get_modules($companyId);
            $hasWebsite = !empty($modules['website']);
            $hasCatalog = !empty($modules['catalog_listing']);
            $hasBooking = !empty($modules['booking']);
        }

        if ($hasWebsite && $slug !== '') {
            return "https://$slug.$baseDomain";
        }
        if ($hasCatalog && $slug !== '') {
            return '/podnik/' . rawurlencode($slug);
        }
        if ($hasBooking && $slug !== '') {
            return '/book/' . rawurlencode($slug);
        }
        return $slug !== '' ? '/podnik/' . rawurlencode($slug) : '/';
    }
}
