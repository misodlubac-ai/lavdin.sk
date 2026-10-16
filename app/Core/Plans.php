<?php

declare(strict_types=1);

/**
 * Subscription Plans & Tier Definition Registry
 *
 * Centralized catalogue defining the commercial subscription tiers (Free, Starter, Pro, Ultimate),
 * pricing schedules, quota limits (max staff members, monthly reservation capacities),
 * vanity subdomain permissions, and Stripe price identifier environment bindings.
 *
 * Architectural Role: Core Billing & Commercial Tier Registry
 * Upstream Callers:
 *   - `BillingGatekeeper`: Enforces usage quotas against active subscriptions.
 *   - `App\Services\Payment\StripeService`: Constructs checkout sessions for plan upgrades.
 *   - `app/Core/Helpers/tiers.php`: Procedural plan resolution helpers.
 *   - Controllers: `AdminSettingsController`, `SuperadminCompaniesController`.
 * Downstream Dependencies:
 *   - Environment variable helper `env()` for Stripe Price IDs.
 */
namespace App\Core;

/**
 * Commercial tier model exposing tier pricing, feature quotas, and Stripe bindings.
 */
class Plans
{
    /** Free entry tier (1 staff member, 30 bookings/mo, no custom subdomain). */
    public const string FREE = 'free';
    /** Starter commercial tier (€2.99/mo, 2 staff members, 100 bookings/mo, includes subdomain). */
    public const string STARTER = 'starter';
    /** Professional commercial tier (€9.99/mo, unlimited staff, unlimited bookings). */
    public const string PRO = 'pro';
    /** Ultimate enterprise tier (€13.99/mo, all modules, unlimited staff & bookings). */
    public const string ULTIMATE = 'ultimate';

    /**
     * Cached in-memory catalog of parsed subscription tiers.
     *
     * @var ?array<string, array<string, mixed>>
     */
    private static ?array $plans = null;

    /**
     * Retrieve the comprehensive catalogue of available subscription tiers.
     *
     * Lazily initializes and caches tier configurations with environment-bound
     * Stripe Price IDs. Unlimited quotas are represented with -1.
     *
     * @return array<string, array<string, mixed>> Associative array of tier definitions keyed by tier slug
     */
    public static function getPlans(): array
    {
        if (self::$plans !== null) {
            return self::$plans;
        }

        self::$plans = [
            self::FREE => [
                'name' => 'Free',
                'price' => 0,
                'display_price' => '0.00',
                'max_employees' => 1,
                'max_bookings' => 30,
                'has_subdomain' => false,
                'stripe_price_id' => null,
            ],
            self::STARTER => [
                'name' => 'Starter',
                'price' => 2.99,
                'display_price' => '2.99',
                'max_employees' => 2,
                'max_bookings' => 100,
                'has_subdomain' => true,
                'stripe_price_id' => env('STRIPE_PRICE_STARTER'),
            ],
            self::PRO => [
                'name' => 'Pro',
                'price' => 9.99,
                'display_price' => '9.99',
                'max_employees' => -1,
                'max_bookings' => -1,
                'has_subdomain' => true,
                'stripe_price_id' => env('STRIPE_PRICE_PRO'),
            ],
            self::ULTIMATE => [
                'name' => 'Ultimate',
                'price' => 13.99,
                'display_price' => '13.99',
                'max_employees' => -1,
                'max_bookings' => -1,
                'has_subdomain' => true,
                'stripe_price_id' => env('STRIPE_PRICE_ULTIMATE'),
            ],
        ];

        return self::$plans;
    }

    /**
     * Retrieve configuration metadata for a single subscription tier by name.
     *
     * @param string $planName Tier identifier ('free', 'starter', 'pro', 'ultimate')
     * @return ?array Associative array of tier limits and pricing, or null if unknown
     */
    public static function getPlan(string $planName): ?array
    {
        $plans = self::getPlans();
        return $plans[$planName] ?? null;
    }

    /**
     * Invalidate and clear the cached in-memory plans dictionary.
     * Useful during testing and dynamic environment reconfiguration.
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$plans = null;
    }
}
