<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use App\Core\Classes\BaseController;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * API Controller for recording search result click-through telemetry (`search_analytics`).
 *
 * Depends on:
 * - `App\Core\Classes\BaseController`, `App\Core\Classes\Database`
 * - Table: `search_analytics` (used by `RankingService` / `SearchEngine` for relevance signals).
 */
class ApiSearchTrackingController extends \App\Core\Classes\BaseController
{
    /**
     * Logs a search result click (`company` or `employee` entity) with its query string and optional category.
     *
     * @return void
     */
    public function trackClick(): void
    {
        $this->requireMethod('POST');
        $data = $this->getJsonInput();

        $query = trim($data['query'] ?? '');
        $entityId = (int) ($data['entity_id'] ?? 0);
        $entityType = $data['entity_type'] ?? 'none';
        $categoryId = (int) ($data['category_id'] ?? 0);

        if (empty($query) || $entityId <= 0) {
            $this->jsonResponse(false, [], 'Missing data', 400);
        }

        if (!in_array($entityType, ['company', 'employee'])) {
            $entityType = 'none';
        }

        $db = Database::getInstance();
        $db->execute(
            "INSERT INTO search_analytics (query_string, category_id, clicked_entity_id, clicked_entity_type) VALUES (?, ?, ?, ?)",
            [$query, $categoryId > 0 ? $categoryId : null, $entityId, $entityType]
        );

        $this->jsonResponse(true, [], 'Click tracked successfully');
    }
}
