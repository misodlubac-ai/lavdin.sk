<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\FileCache;
use PDO;
use PDOException;
use PDOStatement;

/**
 * Core Database connection and query execution wrapper over PDO.
 *
 * Implements a multiton/singleton pattern keyed by connection parameters,
 * supports prepared statements, query result caching via FileCache, and
 * transactional controls.
 */
class Database
{
    /**
     * @var array<string, Database> Holds Singleton instances of the database connection.
     * We use an array keyed by connection details to allow multiple distinct databases if needed.
     */

    private static array $instances = [];
    public static bool $suppressMigrationErrors = false;
    private ?PDO $pdo = null;

    /**
     * Initializes a new Database instance with connection credentials.
     *
     * @param string|null $host Database host address
     * @param string|null $user Database username
     * @param string|null $pass Database password
     * @param string|null $dbname Database name
     * @param int $port Database connection port (defaults to 3306)
     */
    private function __construct(private ?string $host, private ?string $user, private ?string $pass, private ?string $dbname, private int $port = 3306)
    {
    }

    /**
     * Get a Singleton instance of the Database class.
     * What it does: Ensures only one database connection object is created per unique set of credentials (Singleton pattern).
     * How it does it: Generates a unique MD5 hash based on the connection parameters. If an instance for this hash
     * doesn't exist in the static `$instances` array, it creates one. Otherwise, it returns the existing instance.
     * Defaults to constants defined in the environment if no parameters are provided.
     */
    public static function getInstance(?string $host = null, ?string $user = null, ?string $pass = null, ?string $dbname = null, ?int $port = null): Database
    {
        $host ??= DB_SERVER;
        $user ??= DB_USERNAME;
        $pass ??= DB_PASSWORD;
        $dbname ??= DB_NAME;
        $port ??= DB_PORT;

        $key = md5("$host:$port:$dbname:$user");

        if (!isset(self::$instances[$key])) {
            self::$instances[$key] = new self($host, $user, $pass, $dbname, $port);
        }
        return self::$instances[$key];
    }

    /**
     * Get the active PDO connection.
     * What it does: Establishes and returns the actual PDO database connection.
     * How it does it: Checks if a PDO instance is already created. If not, it builds the Data Source Name (DSN)
     * string and instantiates PDO. It configures PDO to throw exceptions on errors, fetch associative arrays by default,
     * and disable emulated prepared statements for security.
     */
    public function getPDO(): PDO
    {
        if ($this->pdo === null) {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};port={$this->port};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            try {
                $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
            } catch (PDOException $e) {
                throw new PDOException("Database connection failed (PDO): " . $e->getMessage());
            }
        }
        return $this->pdo;
    }



    /**
     * Execute a SQL query.
     * What it does: Runs a SQL statement safely, supporting prepared statements if parameters are provided.
     * How it does it: If `$params` is empty, it runs a direct `query()`. If `$params` is provided,
     * it prepares the SQL statement and executes it with the parameters to prevent SQL injection.
     * Also catches and logs PDOExceptions, intentionally ignoring common, harmless migration errors.
     */
    public function query(string $sql, array $params = []): PDOStatement|false
    {
        try {
            $pdo = $this->getPDO();
            if (empty($params)) {
                return $pdo->query($sql);
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $msg = $e->getMessage();
            // Ignore expected migration errors (Duplicate column, Duplicate key, Too many keys)
            if (
                self::$suppressMigrationErrors && (
                    strpos($msg, '1060 Duplicate column') !== false ||
                    strpos($msg, '1061 Duplicate key') !== false ||
                    strpos($msg, '1069 Too many keys') !== false
                )
            ) {
                return false;
            }
            throw $e;
        }
    }

    /**
     * Fetch a single row from the database.
     * What it does: Executes a query and returns the first matching row as an associative array.
     * How it does it: Calls the internal `query()` method. If successful, it uses `fetch()` to retrieve
     * the row. Returns null if no row was found.
     */
    public function fetchRow(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        if ($stmt === false) {
            return null;
        }
        $result = $stmt->fetch();
        return $result !== false ? $result : null;
    }
    /**
     * Fetch all matching rows from the database.
     * What it does: Executes a query and returns all matching rows as an array of associative arrays.
     * How it does it: Calls the internal `query()` method, then uses `fetchAll()` to get the complete dataset.
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        if ($stmt === false) {
            return [];
        }
        return $stmt->fetchAll();
    }
    /**
     * Fetch a single scalar value.
     * What it does: Retrieves only the first column of the first row from the result set (e.g., for COUNT(*) queries).
     * How it does it: Executes the query and uses `fetchColumn()` to grab just that single value.
     */
    public function fetchValue(string $sql, array $params = []): mixed
    {
        $stmt = $this->query($sql, $params);
        if ($stmt === false) {
            return null;
        }
        $result = $stmt->fetchColumn();
        return $result !== false ? $result : null;
    }

    /**
     * Generates a deterministic cache key for a SQL statement and its parameters.
     *
     * @param string $sql SQL query string
     * @param array $params Bound query parameters
     * @return string Unique MD5-based cache key
     */
    private function generateCacheKey(string $sql, array $params): string
    {
        return 'db_cache_' . md5($sql . serialize($params));
    }

    /**
     * Fetch a single row and cache the result.
     * What it does: Returns a single row from the database, storing it in a file cache to speed up subsequent identical requests.
     * How it does it: Generates a unique cache key based on the SQL and parameters. Checks `FileCache` first.
     * If a valid cache exists, returns it. If not, fetches from the DB, saves it to `FileCache` for `$ttl` seconds, and returns it.
     */
    public function fetchCachedRow(string $sql, array $params = [], int $ttl = 3600): ?array
    {
        if ($ttl <= 0) {
            return $this->fetchRow($sql, $params);
        }
        $key = $this->generateCacheKey($sql, $params);
        $success = false;
        $cached = FileCache::get($key, $success);
        if ($success) {
            return $cached;
        }
        $result = $this->fetchRow($sql, $params);
        FileCache::set($key, $result, $ttl);
        return $result;
    }

    /**
     * Fetch multiple rows and cache the result.
     * What it does: Same as `fetchCachedRow`, but for multiple rows (fetches all results).
     * How it does it: Checks the file cache. On a miss, queries the database, caches the entire result array, and returns it.
     */
    public function fetchCachedAll(string $sql, array $params = [], int $ttl = 3600): array
    {
        if ($ttl <= 0) {
            return $this->fetchAll($sql, $params);
        }
        $key = $this->generateCacheKey($sql, $params);
        $success = false;
        $cached = FileCache::get($key, $success);
        if ($success) {
            return $cached;
        }
        $result = $this->fetchAll($sql, $params);
        FileCache::set($key, $result, $ttl);
        return $result;
    }
    /**
     * Execute a statement (alias for query).
     * Often used for INSERT, UPDATE, DELETE where a result set isn't being fetched.
     */
    public function execute(string $sql, array $params = []): PDOStatement|false
    {
        return $this->query($sql, $params);
    }
    /**
     * Returns the ID of the last inserted row or sequence value.
     *
     * @return string|false Last inserted ID string, or false on failure
     */
    public function lastInsertId(): string|false
    {
        return $this->getPDO()->lastInsertId();
    }

    /**
     * Initiates a PDO database transaction.
     *
     * @return bool True on success, false on failure
     */
    public function beginTransaction(): bool
    {
        return $this->getPDO()->beginTransaction();
    }

    /**
     * Commits the current active PDO transaction.
     *
     * @return bool True on success, false on failure
     */
    public function commit(): bool
    {
        return $this->getPDO()->commit();
    }

    /**
     * Rolls back the current active PDO transaction.
     *
     * @return bool True on success, false on failure
     */
    public function rollBack(): bool
    {
        return $this->getPDO()->rollBack();
    }
}
