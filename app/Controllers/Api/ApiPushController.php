<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use App\Core\Classes\SimpleContainer;

/**
 * API Controller for registering and removing Web Push browser subscriptions (`push_subscriptions`).
 *
 * Depends on:
 * - `App\Core\Classes\BaseController`, `App\Core\Classes\Database`, `App\Core\Classes\SimpleContainer`
 * - Table: `push_subscriptions`
 */
class ApiPushController extends \App\Core\Classes\BaseController
{
    private Database $db;

    /**
     * Initializes the controller and acquires the singleton Database instance.
     *
     * @param SimpleContainer $container
     */
    public function __construct(SimpleContainer $container)
    {
        parent::__construct($container);
        $this->db = Database::getInstance();
    }

    /**
     * Registers or updates a Web Push subscription endpoint and VAPID encryption keys (`p256dh`, `auth`).
     *
     * @return void
     */
    public function subscribe(): void
    {
        $this->requireMethod('POST');
        if (!isset($_SESSION['user_id'])) {
            $this->jsonResponse(false, [], 'Unauthorized', 401);
            return;
        }

        $data = $this->getJsonInput();
        $subscription = $data['subscription'] ?? [];

        if (empty($subscription['endpoint']) || empty($subscription['keys']['p256dh']) || empty($subscription['keys']['auth'])) {
            $this->jsonResponse(false, [], 'Invalid subscription payload', 400);
            return;
        }

        $userId = (int)$_SESSION['user_id'];
        $companyId = isset($_SESSION['company_id']) ? (int)$_SESSION['company_id'] : null;
        $endpoint = $subscription['endpoint'];
        $p256dh = $subscription['keys']['p256dh'];
        $auth = $subscription['keys']['auth'];

        // Check if endpoint already exists
        $exists = $this->db->fetchRow("SELECT id FROM push_subscriptions WHERE endpoint = ?", [$endpoint]);
        if ($exists) {
            // Update if user or company changed (e.g. logging into different account on same device)
            $this->db->execute(
                "UPDATE push_subscriptions SET user_id = ?, company_id = ?, p256dh_key = ?, auth_key = ? WHERE endpoint = ?",
                [$userId, $companyId, $p256dh, $auth, $endpoint]
            );
        } else {
            $this->db->execute(
                "INSERT INTO push_subscriptions (user_id, company_id, endpoint, p256dh_key, auth_key) VALUES (?, ?, ?, ?, ?)",
                [$userId, $companyId, $endpoint, $p256dh, $auth]
            );
        }

        $this->jsonResponse(true, [], 'Subscribed successfully');
    }

    /**
     * Unsubscribes a browser push endpoint by deleting its record from `push_subscriptions`.
     *
     * @return void
     */
    public function unsubscribe(): void
    {
        $this->requireMethod('POST');
        $data = $this->getJsonInput();
        $endpoint = $data['endpoint'] ?? '';

        if (!empty($endpoint)) {
            $this->db->execute("DELETE FROM push_subscriptions WHERE endpoint = ?", [$endpoint]);
        }

        $this->jsonResponse(true, [], 'Unsubscribed successfully');
    }
}
