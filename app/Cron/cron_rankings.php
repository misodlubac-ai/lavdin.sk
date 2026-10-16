<?php

use App\Core\Classes\Database;
use App\Core\Classes\RankingService;

/**
 * Automated Ranking Recalculation Cron Script
 *
 * Usage: php app/Core/engine/cron_rankings.php
 */

require_once dirname(__DIR__) . '/Core/init.php';
require_once dirname(__DIR__) . '/Core/Classes/RankingService.php';

$db = Database::getInstance();
$rankingService = new RankingService($db);

echo "Starting ranking recalculation...\n";
$rankingService->calculateForAll();
echo "Ranking recalculation completed.\n";
