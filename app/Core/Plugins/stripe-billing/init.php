<?php

use App\Core\Classes\Database;

/**
 * plugins/stripe-billing/init.php
 * Intercepts new company registrations and redirects them to a Stripe Checkout Session.
 */

// Only run if the core hooks system is available
if (!function_exists('add_filter') || !function_exists('get_option')) {
    return;
}

/**
 * Helper to fetch stripe configuration with multiple fallbacks.
 * PRIORITY: Environment Variables (.env) -> Database Options
 */
function get_stripe_config_val(string $key, $default = null)
{
    // 1. Check Environment Variables (env() helper -> $_ENV, $_SERVER)
    $env_key = strtoupper($key);
    $val = env($env_key);
    if ($val === null || $val === false) {
        $val = $_ENV[$env_key] ?? null;
    }
    if ($val === null || $val === false) {
        $val = $_SERVER[$env_key] ?? null;
    }

    if ($val !== null && $val !== false && $val !== '' && strpos((string)$val, 'placeholder') === false && strpos((string)$val, '*******') === false) {
        return $val;
    }

    // 2. Check options API (Database) - Fallback
    $val = get_option($key);
    if ($val !== null && $val !== false && $val !== '' && strpos((string)$val, 'placeholder') === false && strpos((string)$val, '*******') === false) {
        return $val;
    }

    return $default;
}

/**
 * Hook into the registration redirect to send the user to Stripe Checkout instead
 * of the Lavdin dashboard.
 */
add_filter('company_registration_redirect', 'stripe_billing_registration_redirect', 10, 2);

/**
 * Filter callback redirecting newly registered companies to Stripe Checkout.
 *
 * @param string $default_url Default destination URL
 * @param int $company_id Newly registered company ID
 * @return string Redirect URL (Stripe Checkout Session URL or default fallback)
 */
function stripe_billing_registration_redirect(string $default_url, int $company_id)
{
    // UPDATE 1 / PROGRAMMER TODO (checkout UI + integration test): before this registration flow redirects to Stripe,
    // the user-facing step must show selected plan, exact price, billing period, main limits/features, renewal behavior,
    // a link to /legal/business and an unambiguous payment-obligation CTA. Do not add a separate "Stripe consent" checkbox.
    $stripe_secret = get_stripe_config_val('stripe_secret_key');

    $company_data = Database::getInstance()->fetchRow("SELECT email, billing_plan FROM companies WHERE id = ?", [$company_id]);
    $company_email = is_array($company_data) ? ($company_data['email'] ?? null) : null;
    $billing_plan = is_array($company_data) ? ($company_data['billing_plan'] ?? 'standard') : 'standard';

    $price_id = get_stripe_config_val("stripe_price_id_$billing_plan");
    if (!$price_id) {
        $price_id = get_stripe_config_val('stripe_price_id'); // fallback
    }

    $is_mock = filter_var(get_stripe_config_val('stripe_mock_payment') ?: get_stripe_config_val('STRIPE_MOCK_PAYMENT'), FILTER_VALIDATE_BOOLEAN);
    if ($is_mock && defined('APP_DEBUG') && APP_DEBUG === true) {
        $fake_session = "mock_sess_{$company_id}_" . uniqid();
        try {
            Database::getInstance()->execute("UPDATE companies SET billing_plan = ?, subscription_status = 'active', stripe_customer_id = 'mock_cust', stripe_subscription_id = 'mock_sub' WHERE id = ?", [$billing_plan, $company_id]);
            if (function_exists('company_set_modules')) {
                company_set_modules($company_id, ['website' => true]);
            }
        } catch (Throwable $e) {
        }

        $billing_data = [
            'status' => 'active',
            'customer' => 'mock_cust',
            'subscription' => 'mock_sub',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        update_option("company_billing_$company_id", $billing_data);

        // Force panel subdomain explicitly while supporting dynamic environments (dev/prod)
        $host = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $host = preg_replace('/^(www\.|panel\.)/', '', $host);
        $base_url = (defined('APP_PROTOCOL') ? APP_PROTOCOL : "https://") . 'panel.' . $host;
        return "$base_url/purchase_success?session_id=$fake_session";
    }

    if (!$stripe_secret || !$price_id) {
        return $default_url;
    }

    // Force panel subdomain explicitly while supporting dynamic environments (dev/prod)
    $host = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
    $host = preg_replace('/^(www\.|panel\.)/', '', $host);
    $base_url = (defined('APP_PROTOCOL') ? APP_PROTOCOL : "https://") . 'panel.' . $host;
    $success_url = "$base_url/purchase_success?session_id={CHECKOUT_SESSION_ID}";
    $cancel_url = "$base_url/admin/?billing=cancelled";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, "$stripe_secret:");
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $post_params = [
        'mode' => 'subscription',
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
        'client_reference_id' => $company_id,
        'line_items' => [['price' => $price_id, 'quantity' => 1]],
        'payment_method_types' => ['card'],
        'allow_promotion_codes' => 'true',
        'metadata' => ['plan' => $billing_plan]
    ];

    if ($company_email) {
        $post_params['customer_email'] = $company_email;
    }

    $is_debug = filter_var(get_stripe_config_val('stripe_debug') ?: get_stripe_config_val('STRIPE_DEBUG'), FILTER_VALIDATE_BOOLEAN);
    if ($is_debug) {
        $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Request Payload (Company ID: $company_id): " . json_encode($post_params) . "\n";
        file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
    }

    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_params));
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($http_code == 200 || $http_code == 201) {
        if ($is_debug) {
            $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Success Response (Company ID: $company_id): " . $response . "\n";
            file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
        }
        $result = json_decode($response, true);
        if (isset($result['url'])) {
            return $result['url'];
        }
    } else {
        $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Error (HTTP $http_code): " . $response . "\n";
        file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
    }

    return $default_url;
}

/**
 * Helper to generate a checkout URL for an existing company.
 */
function get_stripe_checkout_url(int $company_id, string $plan = 'starter')
{
    // UPDATE 1 / PROGRAMMER TODO: apply the same pre-checkout legal/price summary to plan changes initiated from settings.
    // This helper only creates the Stripe session; do not treat reaching this function as evidence of terms acceptance.
    $stripe_secret = get_stripe_config_val('stripe_secret_key');
    $price_id = get_stripe_config_val("stripe_price_id_$plan");
    if (!$price_id) {
        $price_id = get_stripe_config_val('stripe_price_id');
    }

    $is_mock = filter_var(get_stripe_config_val('stripe_mock_payment') ?: get_stripe_config_val('STRIPE_MOCK_PAYMENT'), FILTER_VALIDATE_BOOLEAN);
    if ($is_mock && defined('APP_DEBUG') && APP_DEBUG === true) {
        $fake_session = "mock_sess_{$company_id}_" . uniqid();
        try {
            Database::getInstance()->execute("UPDATE companies SET billing_plan = ?, subscription_status = 'active', stripe_customer_id = 'mock_cust', stripe_subscription_id = 'mock_sub' WHERE id = ?", [$plan, $company_id]);
            if (function_exists('company_set_modules')) {
                company_set_modules($company_id, ['website' => true]);
            }
        } catch (Throwable $e) {
        }

        $billing_data = [
            'status' => 'active',
            'customer' => 'mock_cust',
            'subscription' => 'mock_sub',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        update_option("company_billing_$company_id", $billing_data);

        // Force panel subdomain explicitly while supporting dynamic environments (dev/prod)
        $host = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
        $host = preg_replace('/^(www\.|panel\.)/', '', $host);
        $base_url = (defined('APP_PROTOCOL') ? APP_PROTOCOL : "https://") . 'panel.' . $host;
        return "$base_url/purchase_success?session_id=$fake_session";
    }

    if (!$stripe_secret || !$price_id) {
        return null;
    }
    $company_email = Database::getInstance()->fetchValue("SELECT email FROM companies WHERE id = ?", [$company_id]);

    // Force panel subdomain explicitly while supporting dynamic environments (dev/prod)
    $host = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
    $host = preg_replace('/^(www\.|panel\.)/', '', $host);
    $base_url = (defined('APP_PROTOCOL') ? APP_PROTOCOL : "https://") . 'panel.' . $host;
    $success_url = "$base_url/purchase_success?session_id={CHECKOUT_SESSION_ID}";
    $cancel_url = "$base_url/admin/settings?billing=cancelled";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, "$stripe_secret:");
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $post_params = [
        'mode' => 'subscription',
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
        'client_reference_id' => $company_id,
        'line_items' => [['price' => $price_id, 'quantity' => 1]],
        'payment_method_types' => ['card'],
        'allow_promotion_codes' => 'true',
        'metadata' => ['plan' => $plan]
    ];

    if ($company_email) {
        $post_params['customer_email'] = $company_email;
    }

    $is_debug = filter_var(get_stripe_config_val('stripe_debug') ?: get_stripe_config_val('STRIPE_DEBUG'), FILTER_VALIDATE_BOOLEAN);
    if ($is_debug) {
        $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Request Payload (Company ID: $company_id): " . json_encode($post_params) . "\n";
        file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
    }

    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_params));
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($http_code == 200 || $http_code == 201) {
        if ($is_debug) {
            $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Success Response (Company ID: $company_id): " . $response . "\n";
            file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
        }
        $result = json_decode($response, true);
        return $result['url'] ?? null;
    } else {
        $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Error (HTTP $http_code): " . $response . "\n";
        file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
    }
    return null;
}

/**
 * Helper to generate a Stripe Checkout Session for Card Verification (0,0 free).
 * This uses mode="setup" which creates a SetupIntent instead of a PaymentIntent.
 */
function get_stripe_setup_url(int $company_id, ?string $success_url_override = null, ?string $cancel_url_override = null)
{
    $stripe_secret = get_stripe_config_val('stripe_secret_key');

    if (!$stripe_secret) {
        return null;
    }
    $company_email = Database::getInstance()->fetchValue("SELECT email FROM companies WHERE id = ?", [$company_id]);

    $base_url = defined('PANEL_URL') ? PANEL_URL : (defined('APP_PROTOCOL') ? APP_PROTOCOL : "https://") . 'panel.' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk');
    $success_url = $success_url_override ?: "$base_url/admin/settings?view=billing&verification=success";
    $cancel_url = $cancel_url_override ?: "$base_url/admin/settings?view=billing&verification=cancelled";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, "$stripe_secret:");
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $post_params = [
        'mode' => 'setup',
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
        'client_reference_id' => $company_id,
        'payment_method_types' => ['card']
    ];

    if ($company_email) {
        $post_params['customer_email'] = $company_email;
    }

    $is_debug = filter_var(get_stripe_config_val('stripe_debug') ?: get_stripe_config_val('STRIPE_DEBUG'), FILTER_VALIDATE_BOOLEAN);
    if ($is_debug) {
        $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Setup Request (Company ID: $company_id): " . json_encode($post_params) . "\n";
        file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
    }

    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_params));
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($http_code == 200 || $http_code == 201) {
        if ($is_debug) {
            $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Setup Success Response: " . $response . "\n";
            file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
        }
        $result = json_decode($response, true);
        return $result['url'] ?? null;
    } else {
        $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Setup Error (HTTP $http_code): " . $response . "\n";
        file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
    }
    return null;
}


/**
 * Helper to generate a Stripe Billing Portal session URL.
 */
function get_stripe_billing_portal_url(int $company_id)
{
    $stripe_secret = get_stripe_config_val('stripe_secret_key');
    if (!$stripe_secret) {
        return null;
    }

    $stripe_customer_id = Database::getInstance()->fetchValue("SELECT stripe_customer_id FROM companies WHERE id = ?", [$company_id]);
    if (!$stripe_customer_id || $stripe_customer_id === 'mock_cust') {
        return null;
    }

    $base_url = defined('PANEL_URL') ? PANEL_URL : (defined('APP_PROTOCOL') ? APP_PROTOCOL : "https://") . 'panel.' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk');
    $return_url = "$base_url/admin/settings?view=subscription";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/billing_portal/sessions");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, "$stripe_secret:");
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $post_params = [
        'customer' => $stripe_customer_id,
        'return_url' => $return_url
    ];

    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_params));
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($http_code == 200 || $http_code == 201) {
        $result = json_decode($response, true);
        return $result['url'] ?? null;
    } else {
        $is_debug = filter_var(get_stripe_config_val('stripe_debug') ?: get_stripe_config_val('STRIPE_DEBUG'), FILTER_VALIDATE_BOOLEAN);
        if ($is_debug) {
            $log_msg = "[" . date('Y-m-d H:i:s') . "] Stripe Portal Error (HTTP $http_code): " . $response . "\n";
            file_put_contents(dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log', $log_msg, FILE_APPEND);
        }
    }
    return null;
}
