<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Asynchronous Queue Dispatch Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Services\NotificationService / App\Core\Mail (enqueuing background email and push dispatches)
 *   - App\Controllers\* (deferring intensive tasks from web requests)
 * - Downstream Dependencies:
 *   - App\Services\QueueWorker: Daemon process consuming enqueued jobs
 *   - App\Core\Classes\Database: Singleton PDO database instance
 * - Database Tables:
 *   - jobs: Asynchronous job queue storing queue name, serialized JSON payload, status ('pending', 'running', 'completed', 'failed')
 */

namespace App\Services;

use App\Core\Classes\Database as GlobalDatabase; // Alias just in case
use Throwable;

/**
 * Service managing asynchronous job creation and queue dispatching.
 *
 * Serializes task payloads into standard JSON envelopes with unique job IDs and timestamps,
 * persisting them into the `jobs` database table for background worker processing.
 */
class QueueService
{
    /**
     * Dispatch a job to a given queue.
     *
     * Wraps payload in standardized JSON structure with job ID and timestamp,
     * writing a new 'pending' record into the jobs table.
     *
     * @param string $queue   The queue name (e.g., 'emails', 'notifications', 'reports')
     * @param array  $payload Data needed for the job
     * @return bool True if successfully dispatched to database, false on error
     */
    public static function dispatch(string $queue, array $payload): bool
    {
        try {
            // Encode payload
            $data = json_encode([
                'id' => uniqid('job_', true),
                'queue' => $queue,
                'payload' => $payload,
                'timestamp' => time(),
            ]);

            // Database insertion for the queue job
            // Using the existing global Database class
            $db = GlobalDatabase::getInstance();
            $db->execute(
                "INSERT INTO jobs (queue, payload, status, created_at) VALUES (?, ?, 'pending', NOW())",
                [$queue, $data]
            );

            return true;
        } catch (Throwable $e) {
            error_log("[QueueService Error] Failed to dispatch job to $queue: " . $e->getMessage());
            return false;
        }
    }
}
