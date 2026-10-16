<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Billing Gatekeeper Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Core\Router / FrontController / Admin middleware (invokes checkAccess on every request)
 *   - App\Views\Admin\* (renders trial expiration and tier countdown badges via getTrialInfo)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB singleton for subscription status updates and plan transitions
 *   - Stripe REST API: Synchronous verification of checkout return redirects (?billing=success&session_id=cs_...)
 * - Database Tables:
 *   - companies: Queries subscription_status, billing_plan, trial_ends_at, manual_tier_ends_at, stripe_subscription_id
 *   - users: Reads owner role to grant lifetime bypass to superadmin-owned tenants
 */

namespace App\Services;

use App\Core\Classes\Database;

use function defined;
use function in_array;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service enforcing subscription plans, trial validity, and automatic tier downgrades.
 *
 * Acts as access control middleware for the tenant administration panel. Intercepts incoming
 * billing success redirects for synchronous Stripe checkout verification, checks whether trials
 * or manual tier grants have elapsed, and downgrades expired tenants to the free plan.
 */
class BillingGatekeeper
{
    /**
     * Request-scoped cache of company subscription rows.
     *
     * @var array<int, array<string, mixed>>
     */
    private static array $cache = [];

    /**
     * Retrieves and caches the company subscription and owner details.
     *
     * @param int $company_id Tenant company ID
     * @return array<string, mixed>|null Associative array of subscription fields or null
     */
    private static function getCompanySubscriptionRowCached(int $company_id): ?array
    {
        if (isset(self::$cache[$company_id])) {
            return self::$cache[$company_id];
        }
        $row = Database::getInstance()->fetchRow(
            "SELECT c.subscription_status, c.trial_ends_at, c.manual_tier_ends_at, c.billing_plan, c.stripe_subscription_id, c.owner_id, u.role as owner_role 
             FROM companies c 
             LEFT JOIN users u ON c.owner_id = u.id 
             WHERE c.id = ?",
            [$company_id]
        );
        if ($row !== false && $row !== null) {
            self::$cache[$company_id] = $row;
            return $row;
        }
        return null;
    }

    /**
     * Evaluates access permissions and verifies subscription status for tenant admins.
     *
     * Execution flow:
     * 1. Bypasses check for superadmins.
     * 2. Synchronously handles Stripe checkout return URLs (?billing=success&session_id=cs_...).
     * 3. Whitelists unauthenticated and critical settings endpoints (settings, login, logout, etc.).
     * 4. Evaluates trial expiration: assigns default 21 days if missing, downgrades if expired.
     * 5. Downgrades past_due / unpaid / canceled accounts to 'free'.
     * 6. Validates unbacked paid tiers (requires active Stripe subscription or manual tier grant).
     *
     * @return void
     */
    public static function checkAccess(): void
    {
        global $is_superadmin, $role;

        if ($is_superadmin) {
            return;
        }

        if (isset($role) && in_array($role, ['company_admin', 'admin'], true) && isset($_SESSION['company_id'])) {
            $company_id = (int) $_SESSION['company_id'];

            if (isset($_GET['billing']) && $_GET['billing'] === 'success' && isset($_GET['session_id'])) {
                $session_id = is_string($_GET['session_id']) ? trim($_GET['session_id']) : '';
                $stripe_secret = function_exists('get_stripe_config_val') ? get_stripe_config_val('stripe_secret_key') : get_option('stripe_secret_key');

                if ($stripe_secret && preg_match('/^cs_[a-zA-Z0-9_]+$/', $session_id)) {
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($session_id));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_USERPWD, "$stripe_secret:");
                    $resp = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                    if ($http_code === 200) {
                        $session_data = json_decode($resp, true);
                        if (($session_data['payment_status'] ?? '') === 'paid') {
                            $ref_id = (int) ($session_data['client_reference_id'] ?? 0);
                            if ($ref_id === $company_id) {
                                $bought_plan = !empty($session_data['metadata']['plan']) ? (string) $session_data['metadata']['plan'] : null;
                                if ($bought_plan) {
                                    Database::getInstance()->execute(
                                        "UPDATE companies SET billing_plan = ?, subscription_status = 'active', trial_ends_at = NULL, manual_tier_ends_at = NULL, stripe_customer_id = ?, stripe_subscription_id = ? WHERE id = ?",
                                        [$bought_plan, $session_data['customer'], $session_data['subscription'], $company_id]
                                    );
                                } else {
                                    Database::getInstance()->execute(
                                        "UPDATE companies SET subscription_status = 'active', trial_ends_at = NULL, manual_tier_ends_at = NULL, stripe_customer_id = ?, stripe_subscription_id = ? WHERE id = ?",
                                        [$session_data['customer'], $session_data['subscription'], $company_id]
                                    );
                                }
                                if (function_exists('company_set_modules')) {
                                    company_set_modules($company_id, ['website' => true]);
                                }
                                if (function_exists('company_is_premium')) {
                                    company_is_premium($company_id, true);
                                }
                                error_log("Billing: Synchronous activation successful for Company ID $company_id via Session $session_id");
                            }
                        }
                    }
                }
            }

            $request_uri = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
            $current_page = basename($request_uri);
            $current_page = preg_replace('/\.php$/', '', $current_page);
            $allowed_pages = ['settings', 'login', 'logout', 'register', 'webhook'];

            if (in_array($current_page, $allowed_pages)) {
                return;
            }

            $row = self::getCompanySubscriptionRowCached($company_id);
            if (!$row) {
                return;
            }

            $status = $row['subscription_status'] ?? 'pending';
            if ($status === 'suspended') {
                return;
            }
            $trial_ends_at = $row['trial_ends_at'] ?? null;
            $manual_tier_ends_at = $row['manual_tier_ends_at'] ?? null;
            $billing_plan = $row['billing_plan'] ?? 'free';
            $stripe_sub_id = $row['stripe_subscription_id'] ?? null;
            $is_superadmin_owner = ($row['owner_role'] ?? '') === 'superadmin';

            if ($status === 'trial') {
                if (!$trial_ends_at) {
                    $fallback_date = date('Y-m-d H:i:s', strtotime('+21 days'));
                    Database::getInstance()->execute("UPDATE companies SET trial_ends_at = ? WHERE id = ?", [$fallback_date, $company_id]);
                    return;
                }
                if (strtotime($trial_ends_at) > time()) {
                    return;
                } else {
                    // Trial expired. Downgrade to free tier.
                    self::downgradeToFree($company_id);
                    return;
                }
            }

            // If subscription is past due or cancelled from Stripe, downgrade to free
            if (in_array($status, ['past_due', 'cancelled', 'canceled', 'unpaid'], true)) {
                self::downgradeToFree($company_id);
                return;
            }

            // If on a paid tier without active Stripe subscription, enforce manual grant or trial expiration
            if ($billing_plan !== 'free' && !$is_superadmin_owner) {
                $has_stripe = !empty($stripe_sub_id) && !str_starts_with((string)$stripe_sub_id, 'mock_');
                if (!$has_stripe) {
                    $manual_valid = !empty($manual_tier_ends_at) && strtotime($manual_tier_ends_at) > time();
                    $trial_valid = !empty($trial_ends_at) && strtotime($trial_ends_at) > time();

                    if (!$manual_valid && !$trial_valid) {
                        self::downgradeToFree($company_id);
                        error_log("BillingGatekeeper: Downgraded unbacked company #$company_id to free tier.");
                        return;
                    }
                }
            }
        }
    }

    /**
     * Resets a company's subscription to the free tier and disables premium features.
     *
     * @param int $company_id Tenant company ID
     * @return void
     */
    private static function downgradeToFree(int $company_id): void
    {
        Database::getInstance()->execute(
            "UPDATE companies SET subscription_status = 'active', billing_plan = 'free', trial_ends_at = NULL, manual_tier_ends_at = NULL WHERE id = ?",
            [$company_id]
        );
        self::$cache[$company_id]['subscription_status'] = 'active';
        self::$cache[$company_id]['billing_plan'] = 'free';
        self::$cache[$company_id]['trial_ends_at'] = null;
        self::$cache[$company_id]['manual_tier_ends_at'] = null;
        if (function_exists('company_set_modules')) {
            company_set_modules($company_id, ['website' => false]);
        }
        if (function_exists('company_is_premium')) {
            company_is_premium($company_id, true);
        }
    }

    /**
     * Computes trial status, countdown days remaining, and manual plan grant information.
     *
     * @return array{is_trial: bool, is_active: bool, days_left: int, trial_expired: bool, trial_ends_at: string|null, is_manual_grant: bool, manual_tier_ends_at: string|null, manual_days_left: int}
     */
    public static function getTrialInfo(): array
    {
        global $role;
        $default = [
            'is_trial' => false,
            'is_active' => false,
            'days_left' => 0,
            'trial_expired' => false,
            'trial_ends_at' => null,
            'is_manual_grant' => false,
            'manual_tier_ends_at' => null,
            'manual_days_left' => 0,
        ];

        if (!isset($role) || !in_array($role, ['company_admin', 'admin', 'superadmin'], true) || !isset($_SESSION['company_id'])) {
            return $default;
        }

        $company_id = (int) $_SESSION['company_id'];
        $row = self::getCompanySubscriptionRowCached($company_id);
        if (!$row) {
            return $default;
        }

        $status = $row['subscription_status'] ?? 'pending';
        $trial_ends = $row['trial_ends_at'] ?? null;
        $manual_ends = $row['manual_tier_ends_at'] ?? null;
        $is_active = $status === 'active';
        $is_trial = $status === 'trial';
        $trial_expired = false;
        $days_left = 0;

        if ($is_trial && $trial_ends) {
            $seconds_left = strtotime($trial_ends) - time();
            if ($seconds_left > 0) {
                $days_left = (int) ceil($seconds_left / 86400);
            } else {
                $trial_expired = true;
                $is_trial = false;
            }
        }

        $billing_plan = $row['billing_plan'] ?? 'free';
        $is_manual_grant = false;
        $manual_days_left = 0;
        if (!empty($manual_ends) && $billing_plan !== 'free' && $is_active) {
            $diff = strtotime($manual_ends) - time();
            if ($diff > 0) {
                $is_manual_grant = true;
                $manual_days_left = (int) ceil($diff / 86400);
            }
        }

        return [
            'is_trial' => $is_trial,
            'is_active' => $is_active,
            'days_left' => $days_left,
            'trial_expired' => $trial_expired,
            'trial_ends_at' => $trial_ends,
            'is_manual_grant' => $is_manual_grant,
            'manual_tier_ends_at' => $manual_ends,
            'manual_days_left' => $manual_days_left,
        ];
    }
}
