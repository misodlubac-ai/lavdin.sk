<?php

declare(strict_types=1);

/**
 * File: app/Models/Product.php
 * Role: Active Record Domain Model - Catalog Products and Inventory
 *
 * Description:
 * Data access and Active Record model representing retail, salon merchandise, and digital products
 * stored in the `products` table. Inherits CRUD primitives and parameterized SQL builders
 * from BaseModel, enforcing mass assignment controls on stock, pricing, and descriptions.
 *
 * Upstream Callers:
 *   - App\Controllers\Api\ApiProductController (public and internal product catalog APIs)
 *   - App\Controllers\Admin\AdminProductsController (merchant inventory and catalog management)
 *   - App\Controllers\Public\PublicECommerceKatalogController (public storefront product browsing)
 *
 * Downstream Dependencies:
 *   - App\Models\BaseModel (ORM foundation)
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `products` (primary persistence table)
 */

namespace App\Models;

use App\Models\BaseModel;

/**
 * Class Product
 *
 * Active Record entity mapping to the `products` database table.
 * Encapsulates catalog item attributes including stock counts, pricing, slugs, and status flags.
 */
class Product extends BaseModel
{
    /** @var string Database table name */
    protected string $table = 'products';

    /** @var array<string> Attributes eligible for mass-assignment persistence */
    protected array $fillable = ['company_id', 'type', 'name', 'slug', 'price', 'description', 'image', 'stock_quantity', 'is_active'];
}
