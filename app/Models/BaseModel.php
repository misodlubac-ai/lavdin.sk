<?php

declare(strict_types=1);

/**
 * File: app/Models/BaseModel.php
 * Role: Abstract Base Active Record Model
 *
 * Description:
 * Provides lightweight Active Record ORM capabilities for models in the Lavdin platform.
 * Encapsulates common CRUD database operations (find, where, create, update, delete)
 * utilizing parameterized SQL queries through the application's Database PDO wrapper.
 *
 * Upstream Callers:
 *   - App\Models\Order (orders table Active Record representation)
 *   - App\Models\Product (products table Active Record representation)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - Defined dynamically via $table property on concrete subclasses
 */

namespace App\Models;

use App\Core\Classes\Database;

use function count;
use function is_array;

/**
 * Abstract Class BaseModel
 *
 * Base entity for data-backed models. Subclasses declare $table, $primaryKey, and $fillable
 * attributes to enable automated, sanitized SQL generation for persistence and querying.
 */
abstract class BaseModel
{
    /** @var string Name of the underlying database table */
    protected string $table;

    /** @var string Primary key column identifier */
    protected string $primaryKey = 'id';

    /** @var array<string> List of column names permitted for mass assignment */
    protected array $fillable = [];

    /** @var Database Database connection instance */
    protected Database $db;

    /**
     * Initialize the model instance and resolve the Database singleton.
     */
    public function __construct()
    {
        // Obtain the shared PDO database connection singleton
        $this->db = Database::getInstance();
    }

    /**
     * Retrieve a single record by its primary key identifier.
     *
     * @param int $id Primary key ID of the entity
     * @return array<string, mixed>|null Associative array of record fields, or null if not found
     */
    public static function find(int $id): ?array
    {
        $instance = new static();
        // Fetch a single row matching the primary key using a parameterized query
        return $instance->db->fetchRow(
            "SELECT * FROM {$instance->table} WHERE {$instance->primaryKey} = ?",
            [$id]
        );
    }

    /**
     * Query records matching one or more column conditions.
     *
     * Supports both a single column/value pair and an associative array of column => value conditions.
     * Columns are strictly filtered against $fillable, $primaryKey, and timestamps to prevent SQL injection.
     *
     * @param string|array $column Column name or array of key-value conditions
     * @param int|string|null $value Value (if $column is string)
     * @return array<int, array<string, mixed>> Matching record rows
     */
    public static function where(string|array $column, int|string|null $value = null): array
    {
        $instance = new static();

        // White-list permitted filter columns (fillable + primary key + timestamps)
        $allowed = array_merge($instance->fillable, [$instance->primaryKey, 'created_at', 'updated_at']);

        if (is_array($column)) {
            if (empty($column)) {
                // If an empty array was passed, return all records
                return $instance->db->fetchAll("SELECT * FROM {$instance->table}");
            }
            // Strip out any keys not present in the allowed columns whitelist
            $column = array_intersect_key($column, array_flip($allowed));
            if (empty($column)) {
                return [];
            }
            $conditions = [];
            $values = [];
            foreach ($column as $k => $v) {
                $conditions[] = "{$k} = ?";
                $values[] = $v;
            }
            $whereString = implode(' AND ', $conditions);
            return $instance->db->fetchAll(
                "SELECT * FROM {$instance->table} WHERE {$whereString}",
                $values
            );
        }

        // Validate single column against whitelist
        if (!in_array($column, $allowed, true)) {
            return [];
        }

        return $instance->db->fetchAll(
            "SELECT * FROM {$instance->table} WHERE {$column} = ?",
            [$value]
        );
    }

    /**
     * Insert a new record into the database table with mass-assignment protection.
     *
     * Only fields defined in $fillable are included in the INSERT statement.
     *
     * @param array<string, mixed> $data Field values to insert
     * @return int|null Inserted primary key ID on success, or null on failure/empty payload
     */
    public static function create(array $data): ?int
    {
        $instance = new static();

        // Whitelist attributes to prevent mass-assignment vulnerabilities
        $data = array_intersect_key($data, array_flip($instance->fillable));

        if (empty($data)) {
            return null;
        }

        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO {$instance->table} ({$columns}) VALUES ({$placeholders})";

        // Execute parameterized insert and retrieve generated auto-increment ID
        if ($instance->db->execute($sql, array_values($data))) {
            return (int) $instance->db->lastInsertId();
        }

        return null;
    }

    /**
     * Update an existing record identified by primary key with filtered data.
     *
     * @param int $id Primary key ID of the record to update
     * @param array<string, mixed> $data Attribute key-value pairs to update
     * @return bool True on success or empty update payload, false on execution failure
     */
    public static function update(int $id, array $data): bool
    {
        $instance = new static();

        // Filter updates against allowed fillable attributes
        $data = array_intersect_key($data, array_flip($instance->fillable));

        if (empty($data)) {
            return true;
        }

        $set = [];
        foreach (array_keys($data) as $key) {
            $set[] = "{$key} = ?";
        }
        $setString = implode(', ', $set);

        $values = array_values($data);
        $values[] = $id;

        $sql = "UPDATE {$instance->table} SET {$setString} WHERE {$instance->primaryKey} = ?";
        return (bool) $instance->db->execute($sql, $values);
    }

    /**
     * Delete a record identified by its primary key.
     *
     * @param int $id Primary key ID of the record to delete
     * @return bool True on successful deletion, false otherwise
     */
    public static function delete(int $id): bool
    {
        $instance = new static();
        // Execute parameterized delete query
        return (bool) $instance->db->execute(
            "DELETE FROM {$instance->table} WHERE {$instance->primaryKey} = ?",
            [$id]
        );
    }
}
