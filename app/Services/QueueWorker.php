<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Queue Worker Execution Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Cron\QueueWorkerCron (daemon/CLI script polling and running pending jobs from the database)
 * - Downstream Dependencies:
 *   - App\Services\SearchIndexService: Executes intensive company catalog search reindexing
 * - Database Tables:
 *   - jobs: Consumes pending jobs and delegates execution
 */

namespace App\Services;

use App\Services\SearchIndexService;
use Exception;

/**
 * Service executing asynchronous background jobs dispatched to platform queues.
 *
 * Dispatches queue workloads according to topic name (e.g. 'reindex_company', 'reindex_all')
 * to dedicated subsystem handlers.
 */
class QueueWorker
{
    /**
     * Process a background queue job.
     *
     * Routes job payloads based on queue identifier, executing tenant search reindexing
     * or throwing an exception on unrecognized queue types.
     *
     * @param string $queue   Queue topic identifier
     * @param array  $payload Unpacked associative job payload
     * @return void
     * @throws Exception If an unhandled queue type is encountered
     */
    public static function process(string $queue, array $payload): void
    {
        switch ($queue) {
            case 'reindex_company':
                $companyId = (int) ($payload['company_id'] ?? 0);
                if ($companyId > 0) {
                    $searchIndex = new SearchIndexService();
                    $searchIndex->reindexCompany($companyId);
                }
                break;

            case 'reindex_all':
                $searchIndex = new SearchIndexService();
                $searchIndex->reindexAll();
                break;

            default:
                throw new Exception("Unhandled queue type in QueueWorker: $queue");
        }
    }
}
