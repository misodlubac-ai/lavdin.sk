<?php

declare(strict_types=1);

/**
 * File: app/Models/Order.php
 * Role: Active Record Domain Model - Orders and Reservations
 *
 * Description:
 * Data access and Active Record model representing customer orders and reservations
 * stored in the `orders` table. Extends BaseModel to inherit automated CRUD operations
 * with mass-assignment protection on designated fillable attributes.
 *
 * Upstream Callers:
 *   - App\Controllers\Api\ApiCartController (e-commerce order creation and status checks)
 *   - App\Controllers\Admin\AdminReservationsController (merchant order views and updates)
 *   - App\Services\Payment\StripeService (order status transitions upon payment capture)
 *   - App\Models\Booking (reservation order correlation)
 *
 * Downstream Dependencies:
 *   - App\Models\BaseModel (ORM foundation)
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `orders` (primary persistence table)
 */

namespace App\Models;

use App\Models\BaseModel;

/**
 * Class Order
 *
 * Active Record entity mapping to the `orders` database table.
 * Encapsulates order attributes, status flags, and company ownership lookups.
 */
class Order extends BaseModel
{
    /** @var string Database table name */
    protected string $table = 'orders';

    /** @var array<string> Attributes eligible for mass-assignment persistence */
    protected array $fillable = ['company_id', 'client_id', 'status', 'total_price', 'notes'];

    /**
     * Get the company ID for a specific order.
     *
     * Queries the orders table using the instance primary key to determine
     * which merchant company owns the specified order record.
     *
     * @param int $orderId Primary key ID of the target order
     * @return int|null Company ID if the order is found, or null otherwise
     */
    public static function getCompanyId(int $orderId): ?int
    {
        $instance = new static();
        // Query the company_id column matching the primary key
        $companyId = $instance->db->fetchValue(
            "SELECT company_id FROM {$instance->table} WHERE {$instance->primaryKey} = ?",
            [$orderId]
        );
        return $companyId ? (int) $companyId : null;
    }
}
