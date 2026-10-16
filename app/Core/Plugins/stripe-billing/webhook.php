<?php

/**
 * Appends diagnostic messages to storage/logs/stripe_debug.log with 5MB rotation.
 *
 * @param string $msg Formatted log entry message
 * @return void
 */
function log_stripe_debug(string $msg)
{
    $logFile = dirname(__DIR__, 4) . '/storage/logs/stripe_debug.log';
    if (file_exists($logFile) && filesize($logFile) > 5 * 1024 * 1024) {
        @rename($logFile, "$logFile.old");
    }
    file_put_contents($logFile, $msg, FILE_APPEND);
}

/**
 * plugins/stripe-billing/webhook.php
 * Endpoint for Stripe to send checkout.session.completed events.
 */

// LOG ALL HITS FOR DEBUGGING
log_stripe_debug("[" . date('Y-m-d H:i:s') . "] Webhook hit from " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n");

require_once dirname(__DIR__, 2) . '/init.php';

// Verify that the Stripe secret and webhook secrets are configured
// Using the helper function from plugins/stripe-billing/init.php if available
$stripe_secret = function_exists('get_stripe_config_val') ? get_stripe_config_val('stripe_secret_key') : (env('STRIPE_SECRET_KEY') ?: get_option('stripe_secret_key'));
$webhook_secret = function_exists('get_stripe_config_val') ? get_stripe_config_val('stripe_webhook_secret') : (env('STRIPE_WEBHOOK_SECRET') ?: get_option('stripe_webhook_secret'));

if (!$stripe_secret || !$webhook_secret) {
    $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook Error: Missing secrets. (Secret: " . ($stripe_secret ? 'OK' : 'MISSING') . ", Webhook: " . ($webhook_secret ? 'OK' : 'MISSING') . ")\n";
    log_stripe_debug($log_msg);
    http_response_code(500);
    exit("Stripe secrets not configured.");
}

$payload = @file_get_contents('php://input');
$log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook Received. Payload size: " . strlen($payload) . " bytes\n";
log_stripe_debug($log_msg);
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

if (!$sig_header) {
    http_response_code(400);
    exit("Missing signature header");
}

/*
 * Manual Webhook Signature Verification
 * (to avoid requiring the heavy stripe-php SDK if preferred)
 */
$signed_payload = explode(',', $sig_header);
$timestamp = null;
$v1_signatures = [];
foreach ($signed_payload as $pair) {
    if (!str_contains($pair, '=')) {
        continue;
    }
    [$key, $value] = explode('=', $pair, 2);
    $key = trim($key);
    $value = trim($value);
    if ($key === 't') {
        $timestamp = $value;
    } elseif ($key === 'v1' && $value !== '') {
        $v1_signatures[] = $value;
    }
}

if ($timestamp === null || empty($v1_signatures)) {
    http_response_code(400);
    exit("Invalid signature format");
}

if (abs(time() - (int)$timestamp) > 300) {
    http_response_code(400);
    exit('Webhook timestamp too old.');
}

$signed_payload_str = "$timestamp.$payload";
$expected_sig = hash_hmac('sha256', $signed_payload_str, $webhook_secret);

$sig_valid = false;
foreach ($v1_signatures as $candidate_sig) {
    if (hash_equals($expected_sig, $candidate_sig)) {
        $sig_valid = true;
        break;
    }
}

if (!$sig_valid) {
    $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook Signature Mismatch!\n";
    log_stripe_debug($log_msg);
    http_response_code(401);
    exit("Invalid webhook signature");
}

$event = json_decode($payload, true);
if (!is_array($event) || empty($event['type'])) {
    http_response_code(400);
    exit("Invalid event payload");
}

$event_id = $event['id'] ?? null;
if ($event_id) {
    try {
        \Database::getInstance()->execute("CREATE TABLE IF NOT EXISTS processed_stripe_events (event_id VARCHAR(255) PRIMARY KEY, processed_at DATETIME)");
        $exists = \Database::getInstance()->fetchRow("SELECT event_id FROM processed_stripe_events WHERE event_id = ?", [$event_id]);
        if ($exists) {
            http_response_code(200);
            exit("Already processed");
        }
    } catch (\Throwable $e) {
        error_log("Webhook Idempotency Error: " . $e->getMessage());
        http_response_code(500);
        exit("DB Error");
    }
}

// Handle the event
switch ($event['type']) {
    case 'checkout.session.completed':
        $session = $event['data']['object'] ?? [];

        // Grab the database reference ID we passed into client_reference_id
        $client_ref = $session['client_reference_id'] ?? '';
        $stripe_customer_id = $session['customer'] ?? null;
        $mode = $session['mode'] ?? 'subscription';

        if (!$client_ref) {
            $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook Error: Missing client_reference_id.\n";
            log_stripe_debug($log_msg);
            http_response_code(400);
            exit("Missing reference ID");
        }
        // Standard Company ID
        $company_id = intval($client_ref);

        if ($mode === 'setup') {
            $log_msg = "[" . date('Y-m-d H:i:s') . "] Processing Setup Session. Company ID: $company_id, Customer: $stripe_customer_id\n";
            log_stripe_debug($log_msg);

            try {
                \Database::getInstance()->execute("UPDATE companies SET is_verified = 1, stripe_customer_id = ? WHERE id = ?", [$stripe_customer_id, $company_id]);
            } catch (\Throwable $e) {
                error_log("Stripe Webhook DB Error: " . $e->getMessage());
                http_response_code(500);
                exit("Database error during webhook processing.");
            }

            $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook Success: Verified Card for Company ID $company_id\n";
            log_stripe_debug($log_msg);

        } else {
            $stripe_subscription_id = $session['subscription'] ?? null;
            $plan = $session['metadata']['plan'] ?? null;

            $log_msg = "[" . date('Y-m-d H:i:s') . "] Processing Subscription Session. Company ID: $company_id, Customer: $stripe_customer_id, Subscription: $stripe_subscription_id, Plan: $plan\n";
            log_stripe_debug($log_msg);

            // Here we update the database to mark the firm's subscription as active.
            $billing_status = 'active';

            // Update the companies table directly
            try {
                if ($plan) {
                    \Database::getInstance()->execute("UPDATE companies SET subscription_status = ?, stripe_customer_id = ?, stripe_subscription_id = ?, billing_plan = ?, trial_ends_at = NULL, manual_tier_ends_at = NULL WHERE id = ?", [$billing_status, $stripe_customer_id, $stripe_subscription_id, $plan, $company_id]);
                } else {
                    \Database::getInstance()->execute("UPDATE companies SET subscription_status = ?, stripe_customer_id = ?, stripe_subscription_id = ?, trial_ends_at = NULL, manual_tier_ends_at = NULL WHERE id = ?", [$billing_status, $stripe_customer_id, $stripe_subscription_id, $company_id]);
                }
                if (function_exists('company_is_premium')) {
                    company_is_premium($company_id, true);
                }
                if (function_exists('company_set_modules')) {
                    company_set_modules($company_id, ['website' => true]);
                }
            } catch (\Throwable $e) {
                error_log("Stripe Webhook DB Error: " . $e->getMessage());
                http_response_code(500);
                exit("Database error during webhook processing.");
            }

            // Also keep the option backup for now
            $billing_data = [
                'status' => $billing_status,
                'customer' => $stripe_customer_id,
                'subscription' => $stripe_subscription_id,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            update_option("company_billing_$company_id", $billing_data);

            // Log success
            $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook Success: Activated Company ID $company_id (Sub: $stripe_subscription_id)\n";
            log_stripe_debug($log_msg);
        }
        break;
    case 'customer.subscription.deleted':
        $subscription = $event['data']['object'] ?? [];
        $stripe_sub_id = $subscription['id'] ?? '';

        if (!empty($stripe_sub_id)) {
            try {
                $companyRow = \Database::getInstance()->fetchRow("SELECT id FROM companies WHERE stripe_subscription_id = ?", [$stripe_sub_id]);
                \Database::getInstance()->execute("UPDATE companies SET subscription_status = 'active', billing_plan = 'free', stripe_subscription_id = NULL, trial_ends_at = NULL, manual_tier_ends_at = NULL WHERE stripe_subscription_id = ?", [$stripe_sub_id]);
                if (!empty($companyRow['id'])) {
                    $cid = (int) $companyRow['id'];
                    if (function_exists('company_is_premium')) {
                        company_is_premium($cid, true);
                    }
                    if (function_exists('company_set_modules')) {
                        company_set_modules($cid, ['website' => false]);
                    }
                }

                $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook Success: Subscription deleted/cancelled for Stripe Sub ID $stripe_sub_id\n";
                log_stripe_debug($log_msg);
            } catch (\Throwable $e) {
                error_log("Stripe Webhook DB Error: " . $e->getMessage());
                http_response_code(500);
                exit("Database error during webhook processing.");
            }
        }
        break;
    case 'customer.subscription.updated':
        $subscription = $event['data']['object'] ?? [];
        $stripe_sub_id = $subscription['id'] ?? '';
        $cancel_at_period_end = $subscription['cancel_at_period_end'] ?? false;
        $status = strtolower((string) ($subscription['status'] ?? ''));

        if (!empty($stripe_sub_id)) {
            try {
                if ($cancel_at_period_end && $status === 'active') {
                    // User has scheduled cancellation — keep premium until period end
                    $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook: Subscription set to cancel at period end for Stripe Sub ID $stripe_sub_id. Will be fully deleted at period end.\n";
                    log_stripe_debug($log_msg);
                } elseif ($status === 'active' || $status === 'trialing') {
                    // Subscription was reactivated (e.g. cancel was reversed)
                    \Database::getInstance()->execute("UPDATE companies SET subscription_status = 'active' WHERE stripe_subscription_id = ?", [$stripe_sub_id]);

                    $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook: Subscription reactivated for Stripe Sub ID $stripe_sub_id\n";
                    log_stripe_debug($log_msg);
                } elseif (in_array($status, ['past_due', 'unpaid', 'canceled', 'incomplete_expired'], true)) {
                    $mappedStatus = $status === 'canceled' ? 'cancelled' : $status;
                    \Database::getInstance()->execute("UPDATE companies SET subscription_status = ? WHERE stripe_subscription_id = ?", [$mappedStatus, $stripe_sub_id]);

                    $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook: Subscription status updated to $mappedStatus for Stripe Sub ID $stripe_sub_id\n";
                    log_stripe_debug($log_msg);
                }
            } catch (\Throwable $e) {
                error_log("Stripe Webhook DB Error: " . $e->getMessage());
                http_response_code(500);
                exit("Database error during webhook processing.");
            }
        }
        break;
    default:
        $log_msg = "[" . date('Y-m-d H:i:s') . "] Webhook Info: Received unhandled event type: " . ($event['type'] ?? 'unknown') . "\n";
        log_stripe_debug($log_msg);
        break;
}

if ($event_id) {
    try {
        \Database::getInstance()->execute("INSERT IGNORE INTO processed_stripe_events (event_id, processed_at) VALUES (?, NOW())", [$event_id]);
    } catch (\Throwable $e) {
        error_log("Webhook Idempotency Save Error: " . $e->getMessage());
    }
}

http_response_code(200);
echo "Webhook Handled.";
