<?php

declare(strict_types=1);

echo "=== Test Suite: Phase C & D Engineering Safety and Modernization ===\n\n";

$passed = 0;
$failed = 0;

function assertCondition(bool $cond, string $msg): void
{
    global $passed, $failed;
    if ($cond) {
        echo "  [PASS] $msg\n";
        $passed++;
    } else {
        echo "  [FAIL] $msg\n";
        $failed++;
    }
}

// 1. Version Control Hygiene (.gitignore)
echo "1. Testing Version Control Hygiene (.gitignore)...\n";
$gitignorePath = dirname(__DIR__) . '/.gitignore';
assertCondition(file_exists($gitignorePath), '.gitignore file exists in project root');
$gitignoreContent = file_get_contents($gitignorePath);
assertCondition(str_contains($gitignoreContent, '.env'), '.gitignore ignores .env files');
assertCondition(str_contains($gitignoreContent, '/vendor/'), '.gitignore ignores vendor directory');
assertCondition(str_contains($gitignoreContent, '/storage/cache/'), '.gitignore ignores storage cache');
assertCondition(str_contains($gitignoreContent, '/storage/logs/'), '.gitignore ignores storage logs');

// 2. Docker Local Development Setup
echo "\n2. Testing Docker Local Development Environment...\n";
$dockerComposePath = dirname(__DIR__) . '/docker-compose.yml';
$dockerfilePath = dirname(__DIR__) . '/docker/Dockerfile';
assertCondition(file_exists($dockerComposePath), 'docker-compose.yml exists');
assertCondition(file_exists($dockerfilePath), 'docker/Dockerfile exists');

$composeContent = file_get_contents($dockerComposePath);
assertCondition(str_contains($composeContent, 'lavdin_app'), 'docker-compose.yml defines app container');
assertCondition(str_contains($composeContent, 'mariadb'), 'docker-compose.yml defines MariaDB database service');

$dockerfileContent = file_get_contents($dockerfilePath);
assertCondition(str_contains($dockerfileContent, 'php:8.4'), 'Dockerfile uses PHP 8.4 base image');
assertCondition(str_contains($dockerfileContent, 'pdo_mysql'), 'Dockerfile installs pdo_mysql extension');
assertCondition(file_exists(dirname(__DIR__) . '/migrate.php'), 'migrate.php exists to hook into deploy.sh migration step');

// 3. CI/CD Pipeline Workflow
echo "\n3. Testing GitHub Actions CI Workflow...\n";
$ciPath = dirname(__DIR__) . '/.github/workflows/ci.yml';
assertCondition(file_exists($ciPath), '.github/workflows/ci.yml exists');
$ciContent = file_get_contents($ciPath);
assertCondition(str_contains($ciContent, 'php-version: \'8.4\''), 'CI configures PHP 8.4');
assertCondition(str_contains($ciContent, 'test_phase_a_hotfixes.php'), 'CI runs Phase A test suite');
assertCondition(str_contains($ciContent, 'test_phase_b_compliance_and_seo.php'), 'CI runs Phase B test suite');
assertCondition(str_contains($ciContent, 'test_phase_c_and_d.php'), 'CI runs Phase C & D test suite');

// 4. Background Queue Worker (Phase D)
echo "\n4. Testing QueueWorker and Search Reindexing Decoupling...\n";
require_once dirname(__DIR__) . '/app/Services/QueueWorker.php';
assertCondition(class_exists(\App\Services\QueueWorker::class), 'App\Services\QueueWorker class is defined');
assertCondition(method_exists(\App\Services\QueueWorker::class, 'process'), 'QueueWorker::process method exists');

$controllerContent = file_get_contents(dirname(__DIR__) . '/app/Controllers/Admin/AdminSettingsPostHandlerController.php');
assertCondition(str_contains($controllerContent, "QueueService::dispatch('reindex_company'"), 'AdminSettingsPostHandlerController dispatches reindex_company to QueueService');

// 5. Google Calendar Busy Ranges In-Memory Caching (Phase D)
echo "\n5. Testing Google Calendar Busy Ranges Caching...\n";
$gcalContent = file_get_contents(dirname(__DIR__) . '/app/Services/Calendar/GoogleCalendarService.php');
assertCondition(str_contains($gcalContent, '$busyRangesCache'), 'GoogleCalendarService defines $busyRangesCache');
assertCondition(str_contains($gcalContent, 'isset(self::$busyRangesCache[$cacheKey])'), 'GoogleCalendarService checks cache key before external request');

// 6. Real CSRF and Tenant Isolation Unit Tests
echo "\n6. Testing Real CSRF and Tenant Isolation Unit Tests...\n";
$csrfTestContent = file_get_contents(dirname(__DIR__) . '/tests/CsrfTest.php');
assertCondition(!str_contains($csrfTestContent, "'token_abc123'"), 'CsrfTest no longer contains hardcoded dummy strings');
assertCondition(str_contains($csrfTestContent, 'Security::generateCsrfToken()'), 'CsrfTest tests real Security::generateCsrfToken');
assertCondition(str_contains($csrfTestContent, 'Security::verifyCsrfToken('), 'CsrfTest tests real Security::verifyCsrfToken');

$tenantTestContent = file_get_contents(dirname(__DIR__) . '/tests/TenantIsolationTest.php');
assertCondition(!str_contains($tenantTestContent, '$currentUserTenantId === $requestedResourceTenantId'), 'TenantIsolationTest no longer contains 1 === 2 tautology');
assertCondition(str_contains($tenantTestContent, 'testTenantSubdomainRouteAllowlist'), 'TenantIsolationTest tests subdomain allowlist isolation');
assertCondition(str_contains($tenantTestContent, 'testTenantScopedQueryIsolation'), 'TenantIsolationTest tests scoped query isolation');

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

if ($failed > 0) {
    exit(1);
}
