<?php

namespace App\Controllers\Api;

use App\Core\Classes\Database;

/**
 * API Controller for managing multi-service packages (`company_packages`) and customer Stripe checkout purchases.
 *
 * Architectural Role:
 * - Allows company owners (`manage_settings` permission) to create and delete bundled service packages.
 * - Handles customer package purchase initiation by creating a `user_packages` record and a Stripe Checkout session.
 *
 * Depends on:
 * - `App\Core\Classes\BaseController`, `App\Core\Classes\Database`
 * - Helpers: `has_permission()`, `request()`, `get_option()`
 * - Tables: `companies`, `company_packages`, `company_package_services`, `users`, `user_packages`
 * - External API: Stripe Checkout Sessions (`https://api.stripe.com/v1/checkout/sessions`)
 */
class ApiPackagesController extends \App\Core\Classes\BaseController
{
    /**
     * Creates a new service package and links its constituent services and quantities.
     *
     * @return void
     */
    public function create()
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        header('Content-Type: application/json');

        $user_id = $_SESSION['user_id'] ?? null;
        if (!$user_id || !has_permission($user_id, 'manage_settings')) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return;
        }

        $db = Database::getInstance();
        $company_id = $db->fetchValue("SELECT id FROM companies WHERE owner_id = ?", [$user_id]);
        if (!$company_id) {
            echo json_encode(['success' => false, 'error' => 'Company not found']);
            return;
        }

        $name = trim(request()->post('name') ?? '');
        $price = (float)(request()->post('price') ?? 0);
        $description = trim(request()->post('description') ?? '');
        $validity_days = (int)(request()->post('validity_days') ?? 365);
        $services = request()->post('services') ?? [];
        $quantities = request()->post('quantities') ?? [];

        if (empty($name) || $price <= 0 || empty($services)) {
            echo json_encode(['success' => false, 'error' => 'Chýbajúce údaje (Názov, Cena alebo Služby).']);
            return;
        }

        $db->execute("
            INSERT INTO company_packages (company_id, name, description, price, validity_days)
            VALUES (?, ?, ?, ?, ?)
        ", [$company_id, $name, $description, $price, $validity_days]);

        $package_id = $db->lastInsertId();

        foreach ($services as $index => $service_id) {
            $qty = (int)($quantities[$index] ?? 1);
            if ($service_id > 0 && $qty > 0) {
                $db->execute("
                    INSERT INTO company_package_services (package_id, service_id, quantity)
                    VALUES (?, ?, ?)
                ", [$package_id, $service_id, $qty]);
            }
        }

        echo json_encode(['success' => true]);
    }

    /**
     * Deletes a service package owned by the authenticated user's company.
     *
     * @return void
     */
    public function delete()
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        header('Content-Type: application/json');

        $user_id = $_SESSION['user_id'] ?? null;
        if (!$user_id || !has_permission($user_id, 'manage_settings')) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return;
        }

        $package_id = (int)(request()->post('id') ?? 0);

        $db = Database::getInstance();
        $company_id = $db->fetchValue("SELECT id FROM companies WHERE owner_id = ?", [$user_id]);

        $package = $db->fetchRow("SELECT * FROM company_packages WHERE id = ? AND company_id = ?", [$package_id, $company_id]);

        if (!$package) {
            echo json_encode(['success' => false, 'error' => 'Balíček nenájdený']);
            return;
        }

        $db->execute("DELETE FROM company_packages WHERE id = ?", [$package_id]);

        echo json_encode(['success' => true]);
    }

    /**
     * Initiates a customer package purchase and creates a Stripe Checkout session.
     *
     * Resolves or auto-provisions a buyer `users` record, inserts a `pending_payment` row in `user_packages`,
     * and calls Stripe Checkout API using the tenant's secret key (`company_{id}_stripe_sec`).
     *
     * @return void
     */
    public function purchase()
    {
        $this->requireMethod('POST');
        header('Content-Type: application/json');

        $company_id = (int)(request()->post('company_id') ?? 0);
        $package_id = (int)(request()->post('package_id') ?? 0);

        $buyer_email = trim(request()->post('buyer_email') ?? '');
        $buyer_name = trim(request()->post('buyer_name') ?? '');

        if ($company_id <= 0 || $package_id <= 0 || empty($buyer_email) || empty($buyer_name)) {
            echo json_encode(['success' => false, 'error' => 'Chýbajú povinné údaje']);
            return;
        }

        $stripe_sec = get_option("company_{$company_id}_stripe_sec", '');
        if (!$stripe_sec) {
            echo json_encode(['success' => false, 'error' => 'Predajca neprijíma platby kartou.']);
            return;
        }

        $db = Database::getInstance();
        $package = $db->fetchRow("SELECT * FROM company_packages WHERE id = ? AND company_id = ? AND status = 'active'", [$package_id, $company_id]);

        if (!$package) {
            echo json_encode(['success' => false, 'error' => 'Neplatný balíček.']);
            return;
        }

        // We need a user account for the buyer so they can redeem the package when logged in.
        // If a user with this email doesn't exist, they will need to sign up to use it, but for now we look them up.
        $user = $db->fetchRow("SELECT id FROM users WHERE email = ?", [$buyer_email]);
        if (!$user) {
            // Auto-create a stub user or error out?
            // Better to create a minimal user account.
            $pwd = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
            $db->execute("INSERT INTO users (email, firstname, lastname, password, role) VALUES (?, ?, '', ?, 'user')", [
                $buyer_email,
                $buyer_name,
                $pwd
            ]);
            $buyer_user_id = $db->lastInsertId();
        } else {
            $buyer_user_id = $user['id'];
        }

        $db->execute("
            INSERT INTO user_packages (user_id, company_id, package_id, status)
            VALUES (?, ?, ?, 'pending_payment')
        ", [$buyer_user_id, $company_id, $package_id]);

        $up_id = (int)$db->lastInsertId();

        $domain = "https://" . get_option("company_{$company_id}_subdomain", 'www') . "." . APP_DOMAIN;
        $success_url = $domain . "/verify_payment?session_id={CHECKOUT_SESSION_ID}&type=package&up_id=" . $up_id;
        $cancel_url = $domain . "/packages?company=" . $company_id;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/checkout/sessions");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_USERPWD, $stripe_sec . ":");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'success_url' => $success_url,
            'cancel_url' => $cancel_url,
            'client_reference_id' => 'pkg_' . $up_id,
            'customer_email' => $buyer_email,
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => strtolower(get_option("company_{$company_id}_currency", 'eur')),
                        'product_data' => [
                            'name' => 'Balíček: ' . $package['name'],
                        ],
                        'unit_amount' => (int)round($package['price'] * 100),
                    ],
                    'quantity' => 1,
                ],
            ],
            'metadata' => [
                'company_id' => $company_id,
                'up_id' => $up_id,
                'package_id' => $package_id
            ]
        ]));
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($http_code === 200) {
            $response = json_decode($result, true);
            echo json_encode(['success' => true, 'checkout_url' => $response['url']]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Chyba pri vytváraní platby.']);
        }
    }
}
