<?php

declare(strict_types=1);

namespace App\Core\Classes;

use PDO;

/**
 * Database Session Handler
 * What it does: Moves PHP session storage from the default
 * file system into a MySQL database table (`php_sessions`).
 * How it does it: Implements PHP's native
 * SessionHandlerInterface`, allowing it to be registered via `session_set_save_handler()`.
 * It manages reading, writing, destroying, and garbage collecting sessions. Crucially,
 * it implements MySQL-level locking to prevent race conditions during concurrent AJAX requests.
 */

class DatabaseSessionHandler implements \SessionHandlerInterface
{
    private ?PDO $pdo = null;
    private ?string $lockName = null;
    private bool $isNewSession = false;

    /**
     * Initializes the database session handler with a PDO or Database instance.
     *
     * @param PDO|Database $pdoOrDb Active PDO connection or Database wrapper instance
     */
    public function __construct(private PDO|Database $pdoOrDb)
    {
        if ($pdoOrDb instanceof PDO) {
            $this->pdo = $pdoOrDb;
        }
        $sessionCookieName = ini_get('session.name') ?: 'LAVDIN_SESS';
        $activeSessionName = session_name() ?: 'PHPSESSID';
        $this->isNewSession = empty($_COOKIE['LAVDIN_SESS']) && empty($_COOKIE[$sessionCookieName]) && empty($_COOKIE[$activeSessionName]);
    }

    /**
     * Resolves and returns the underlying PDO database connection instance.
     *
     * @return PDO Active PDO connection
     */
    private function getPdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = ($this->pdoOrDb instanceof Database) ? $this->pdoOrDb->getPDO() : Database::getInstance()->getPDO();
        }
        return $this->pdo;
    }

    /**
     * Open the session.
     * What it does: Required by the interface, called when the session starts.
     * How it does it: Since we use an existing PDO connection, no extra setup is needed here, so it just returns true.
     */
    public function open(string $path, string $name): bool
    {
        return true;
    }

    /**
     * Close the session.
     * What it does: Called when PHP finishes executing the script and wants to close the session.
     * How it does it: Releases the MySQL lock (`RELEASE_LOCK`)
     * that was acquired during the `read()` phase, allowing other waiting requests from the same user to proceed.
     */
    public function close(): bool
    {
        if ($this->lockName !== null && $this->pdo !== null) {
            try {
                $stmt = $this->pdo->prepare("SELECT RELEASE_LOCK(?)");
                $stmt->execute([$this->lockName]);
                $stmt->closeCursor();
            } catch (\Throwable $e) {
                // Ignore if connection was closed
            }
            $this->lockName = null;
        }
        return true;
    }

    /**
     * Read session data.
     * What it does: Retrieves the serialized session data from the database.
     * How it does it:
     * 1. Acquires a named MySQL lock (`GET_LOCK`) based on the session ID.
     * This forces concurrent requests (e.g., fast AJAX calls) to wait in line,
     * preventing data loss from parallel overwrites.
     * 2. Queries the `php_sessions` table for the matching ID and returns the data.
     */
    #[\ReturnTypeWillChange]
    /**
     * Reads session data by session ID with distributed MySQL lock protection.
     *
     * @param string $id Session ID
     * @return string Serialized session data or empty string
     */
    public function read(string $id)
    {
        // For new sessions without existing cookie, return empty immediately without DB roundtrip/lock
        if ($this->isNewSession) {
            return '';
        }

        $this->lockName = "lavdin_sess_$id";
        $pdo = $this->getPdo();
        $lockStmt = $pdo->prepare("SELECT GET_LOCK(?, 10)");
        $lockStmt->execute([$this->lockName]);
        $lockResult = $lockStmt->fetchColumn();
        if ((int) $lockResult !== 1) {
            error_log("DatabaseSessionHandler: Failed to acquire GET_LOCK for session $id");
        }
        $lockStmt->closeCursor();

        $stmt = $pdo->prepare("SELECT data FROM php_sessions WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetchColumn();

        return ($data === false || $data === null) ? '' : (string) $data;
    }

    /**
     * Write session data.
     * What it does: Saves the updated session data back to the database at the end of the script.
     * How it does it: Uses `INSERT ... ON DUPLICATE KEY UPDATE`
     * to either create a new session row or update an existing one efficiently without rebuilding the database index.
     */
    public function write(string $id, string $data): bool
    {
        // Avoid writing empty session rows for guest requests that never populated session state
        if ($this->isNewSession && ($data === '' || $data === '[]' || $data === 'a:0:{}')) {
            return true;
        }

        $pdo = $this->getPdo();
        $access = time();
        $sql = "INSERT INTO php_sessions (id, access, data) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE access = VALUES(access), data = VALUES(data)";

        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute([$id, $access, $data]);
        if ($ok) {
            $this->isNewSession = false;
        }
        return $ok;
    }

    /**
     * Destroy a session.
     * What it does: Deletes the session from the database (e.g., when a user logs out).
     * How it does it: Executes a `DELETE` query for the given session ID
     * and immediately releases the MySQL lock so other requests don't hang.
     */
    public function destroy(string $id): bool
    {
        $pdo = $this->getPdo();
        $stmt = $pdo->prepare("DELETE FROM php_sessions WHERE id = ?");
        $result = $stmt->execute([$id]);

        // Also release the lock immediately if the session is destroyed
        if ($this->lockName !== null) {
            try {
                $lockStmt = $pdo->prepare("SELECT RELEASE_LOCK(?)");
                $lockStmt->execute([$this->lockName]);
                $lockStmt->closeCursor();
            } catch (\Throwable $e) {
                // Ignore if connection was closed
            }
            $this->lockName = null;
        }

        return $result;
    }

    /**
     * Garbage Collection.
     * What it does: Cleans up old, expired sessions from the database.
     * How it does it: Periodically called by PHP (based on `session.gc_probability`).
     * Deletes any row where the `access` timestamp is older than `$max_lifetime`.
     */
    #[\ReturnTypeWillChange]
    /**
     * Cleans up expired sessions older than the specified max lifetime.
     *
     * @param int $max_lifetime Maximum lifetime in seconds
     * @return int|false Number of deleted sessions or false on error
     */
    public function gc(int $max_lifetime)
    {
        $pdo = $this->getPdo();
        $old = time() - $max_lifetime;
        $stmt = $pdo->prepare("DELETE FROM php_sessions WHERE access < ?");
        $stmt->execute([$old]);
        $deleted = $stmt->rowCount();

        try {
            $cutoff = date('Y-m-d H:i:s', $old);
            $userStmt = $pdo->prepare("DELETE FROM user_sessions WHERE last_active < ?");
            $userStmt->execute([$cutoff]);
        } catch (\Throwable $e) {
            // Ignore if user_sessions table does not exist yet
        }

        return $deleted;
    }
}

if (!class_exists('DatabaseSessionHandler', false)) {
    class_alias(DatabaseSessionHandler::class, 'DatabaseSessionHandler');
}
