<?php

declare(strict_types=1);

/**
 * File: app/Models/CRM.php
 * Role: Domain Model - Customer Relationship Management (CRM)
 *
 * Description:
 * Provides client dossier data aggregation, historical booking statistics, revenue attribution,
 * and merchant internal customer notes for the tenant administration panel.
 *
 * Upstream Callers:
 *   - App\Controllers\Admin\AdminClientsController (merchant CRM dashboard and client profiles)
 *   - App\Controllers\Admin\AdminCrmController (client dossier and notes management)
 *   - App\Services\Reservation\ReservationService (client booking history checks)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `users` (customer identity profiles)
 *   - `orders` (historical order lifecycle and payment records)
 *   - `appointments` (service dates and timeslot schedules)
 *   - `services` (service pricing and catalogue metadata)
 *   - `company_clients_notes` (merchant-specific confidential client notes)
 */

namespace App\Models;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class CRM
 *
 * Handles customer relationship reporting, lifetime revenue metrics calculation,
 * and per-merchant private notes management.
 */
class CRM
{
    /**
     * Retrieve aggregated customer profile data, lifetime order metrics, and recent appointments.
     *
     * Queries user information by username, then calculates aggregate statistics across orders
     * (total appointments, pending/confirmed/paid/cancelled counts, and gross revenue earned),
     * optionally filtered by a specific tenant company ID. Also retrieves the 3 most recent appointments.
     *
     * @param string $username Unique customer username
     * @param int $company_id Tenant company ID (0 for platform-wide/unfiltered lookup)
     * @return array<string, mixed>|null Structured customer CRM dossier or null if customer does not exist
     */
    public static function getUserData(string $username, int $company_id): ?array
    {
        $db = \App\Core\Classes\Database::getInstance();
        // Look up fundamental customer identity record
        $u_row = $db->fetchRow("SELECT id, firstname, lastname, email, phone, last_active, created_at FROM users WHERE username = ?", [$username]);

        if (!$u_row) {
            return null;
        }

        $email = $u_row['email'];

        // Optionally scope the analytics to a single tenant company
        $company_filter = $company_id > 0 ? " AND o.company_id = " . (int)$company_id : "";

        // Aggregate order status distributions and gross revenue
        $stats = $db->fetchRow("
            SELECT COUNT(*) as total,
                   SUM(CASE WHEN o.status = 'pending' THEN 1 ELSE 0 END) as pending,
                   SUM(CASE WHEN o.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                   SUM(CASE WHEN o.status = 'paid' THEN 1 ELSE 0 END) as paid,
                   SUM(CASE WHEN o.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                   SUM(s.price) as revenue
            FROM orders o
            LEFT JOIN services s ON o.service_id = s.id
            WHERE o.email = ?$company_filter
        ", [$email]);

        // Retrieve the 3 most recent appointments for timeline display
        $appointments = $db->fetchAll("
            SELECT s.name as service_name, a.date, a.start_time, o.status, s.price
            FROM orders o
            JOIN appointments a ON o.id = a.order_id
            LEFT JOIN services s ON o.service_id = s.id
            WHERE o.email = ?$company_filter
            ORDER BY a.date DESC, a.start_time DESC
            LIMIT 3
        ", [$email]);

        // Return structured CRM dossier payload
        return [
            'user' => [
                'id' => $u_row['id'],
                'firstname' => $u_row['firstname'],
                'lastname' => $u_row['lastname'],
                'email' => $u_row['email'],
                'phone' => $u_row['phone'],
                'created_at' => !empty($u_row['created_at']) ? date('d.m.Y', strtotime((string)$u_row['created_at'])) : 'Neznámy'
            ],
            'stats' => [
                'total' => (int) ($stats['total'] ?? 0),
                'pending' => (int) ($stats['pending'] ?? 0),
                'confirmed' => (int) ($stats['confirmed'] ?? 0),
                'paid' => (int) ($stats['paid'] ?? 0),
                'cancelled' => (int) ($stats['cancelled'] ?? 0),
                'revenue' => number_format((float) ($stats['revenue'] ?? 0), 2, ',', ' ')
            ],
            'appointments' => $appointments
        ];
    }

    /**
     * Upsert a private merchant note for a specific client.
     *
     * Persists customer notes into `company_clients_notes` using MySQL ON DUPLICATE KEY UPDATE,
     * ensuring existing records are overwritten with the latest content without duplicating keys.
     *
     * @param int $company_id Merchant company ID
     * @param string $client_key Unique client identifier or email hash
     * @param string $note Internal confidential note text
     * @return bool True on successful execution, false on database failure
     */
    public static function updateClientNote(int $company_id, string $client_key, string $note): bool
    {
        $db = \App\Core\Classes\Database::getInstance();
        // Upsert client note row using parameterized execution
        return $db->execute(
            "INSERT INTO company_clients_notes (company_id, client_key, note) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE note = VALUES(note)",
            [$company_id, $client_key, $note]
        ) !== false;
    }
}
