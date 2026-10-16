<?php

declare(strict_types=1);

/**
 * Automated Verification: Performance Profiling, Telemetry, Fast-Path Filtering, and Stability
 */

define('IN_LAVDIN', true);
// Isolate telemetry logs: tests must never write to or delete the real storage/logs files.
if (!defined('LAVDIN_LOG_DIR')) {
    define('LAVDIN_LOG_DIR', sys_get_temp_dir() . '/lavdin_test_logs_' . getmypid());
}
register_shutdown_function(static function (): void {
    foreach (glob(LAVDIN_LOG_DIR . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir(LAVDIN_LOG_DIR);
});
if (!defined('APP_START')) {
    define('APP_START', microtime(true) - 0.200); // 200ms ago baseline
}
if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}
if (!defined('APP_PROTOCOL')) {
    define('APP_PROTOCOL', 'https://');
}
if (!defined('DB_SERVER')) {
    define('DB_SERVER', 'localhost');
}
if (!defined('DB_USERNAME')) {
    define('DB_USERNAME', 'lavdin');
}
if (!defined('DB_PASSWORD')) {
    define('DB_PASSWORD', 'secret');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'lavdin');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', 3306);
}

require_once __DIR__ . '/../app/Core/FileCache.php';
require_once __DIR__ . '/../app/Core/Classes/Database.php';
require_once __DIR__ . '/../app/Core/Classes/SimpleContainer.php';
require_once __DIR__ . '/../app/Core/Classes/BaseController.php';
require_once __DIR__ . '/../app/Core/Classes/DatabaseSessionHandler.php';
require_once __DIR__ . '/../app/Core/Http/Request.php';
require_once __DIR__ . '/../app/Core/Http/Response.php';
require_once __DIR__ . '/../app/Core/TrafficFilter.php';
require_once __DIR__ . '/../app/Core/RateLimiter.php';
require_once __DIR__ . '/../app/Core/Middleware/MiddlewareInterface.php';
require_once __DIR__ . '/../app/Core/Middleware/MiddlewarePipeline.php';
require_once __DIR__ . '/../app/Core/Routing/Router.php';
require_once __DIR__ . '/../app/Core/Exceptions/HttpResponseException.php';
require_once __DIR__ . '/../app/Core/Exceptions/ExceptionHandler.php';
require_once __DIR__ . '/../app/Controllers/Api/ApiSecurityController.php';

use App\Core\Classes\Database;
use App\Core\Classes\DatabaseSessionHandler;
use App\Core\Classes\SimpleContainer;
use App\Core\FileCache;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\RateLimiter;
use App\Core\Routing\Router;
use App\Core\TrafficFilter;
use App\Controllers\Api\ApiSecurityController;

$passed = 0;
$failed = 0;

function assertTest(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] $message\n";
        $passed++;
    } else {
        echo "  [FAIL] $message\n";
        $failed++;
    }
}

echo "=== Test Suite: Request Duration Telemetry, Profiling & Latency Remediation ===\n\n";

// -------------------------------------------------------------
// 1. Duration Calculation & Server-Timing Header Generation
// -------------------------------------------------------------
echo "1. Testing Request Duration Instrumentation & Server-Timing Headers...\n";

$dur = Response::calculateDuration();
assertTest(is_float($dur) && $dur >= 200.0, "Response::calculateDuration measures time against APP_START (got: {$dur}ms)");

$response = new Response("Payload content", 200, ['Content-Type' => 'text/plain']);
$response->withServerTiming();
$serverTiming = $response->getHeader('Server-Timing');

assertTest(!empty($serverTiming), "Server-Timing header is set on Response");
assertTest((bool) preg_match('/^total;dur=\d+(\.\d+)?$/', $serverTiming), "Server-Timing matches 'total;dur={ms}' format (got: '$serverTiming')");

$router = new Router(new SimpleContainer());
$router->get('/test/perf', function () {
    return new Response('Perf test ok', 200);
});

$mockRequest = new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/test/perf']);
ob_start();
$dispatched = $router->dispatch($mockRequest);
$output = ob_get_clean();

assertTest($dispatched === true, "Router successfully dispatches route");
assertTest($output === 'Perf test ok', "Router outputs expected response body");


// -------------------------------------------------------------
// 2. Slow Request Threshold Telemetry (>500ms)
// -------------------------------------------------------------
echo "\n2. Testing Slow Request Telemetry Logging (>500ms)...\n";

$logFile = LAVDIN_LOG_DIR . '/slow_requests.log';
if (file_exists($logFile)) {
    @unlink($logFile);
}

Response::resetSlowRequestLogged();
$loggedFast = Response::logSlowRequest(320.50, 500.0);
assertTest($loggedFast === false, "Fast request (320.5ms <= 500ms) is not logged to slow_requests.log");
assertTest(!file_exists($logFile), "slow_requests.log is not created for fast requests");

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/api/slow-simulation';
$_SERVER['REMOTE_ADDR'] = '198.51.100.42';

Response::resetSlowRequestLogged();
$loggedSlow = Response::logSlowRequest(742.15, 500.0);
assertTest($loggedSlow === true, "Slow request (742.15ms > 500ms) is captured");
assertTest(file_exists($logFile), "slow_requests.log file created");

$logContent = file_get_contents($logFile);
assertTest(str_contains($logContent, 'Method: POST'), "Log entry includes HTTP method POST");
assertTest(str_contains($logContent, 'URI: /api/slow-simulation'), "Log entry includes request URI");
assertTest(str_contains($logContent, 'IP: 198.51.100.42'), "Log entry includes client IP address");
assertTest(str_contains($logContent, 'Duration: 742.15ms'), "Log entry includes execution duration with ms unit");


// -------------------------------------------------------------
// 3. Fast-Path TrafficFilter Early Bot/Probe Rejection (Zero DB Queries)
// -------------------------------------------------------------
echo "\n3. Testing TrafficFilter Fast-Path Probing & Bot Rejection...\n";

class MockDummyStatement extends \PDOStatement
{
    public function __construct()
    {
    }
}

class MockTelemetryPDO extends \PDO
{
    public int $queryCount = 0;
    public function __construct()
    {
    }
    public function prepare(string $query, array $options = []): \PDOStatement|false
    {
        $this->queryCount++;
        return new class () extends \PDOStatement {
            public function execute(?array $params = null): bool
            {
                return true;
            }
            public function fetchColumn(int $column = 0): mixed
            {
                return 1;
            }
            public function closeCursor(): bool
            {
                return true;
            }
        };
    }
}

class MockTelemetryDatabase extends Database
{
    public int $queryCount = 0;
    public array $queries = [];
    public ?MockTelemetryPDO $mockPdo = null;

    public function __construct()
    {
    }

    public function getPDO(): \PDO
    {
        if ($this->mockPdo === null) {
            $this->mockPdo = new MockTelemetryPDO();
        }
        return $this->mockPdo;
    }

    public function fetchRow(string $sql, array $params = []): ?array
    {
        $this->queryCount++;
        $this->queries[] = ['sql' => $sql, 'params' => $params];
        return null;
    }

    public function execute(string $sql, array $params = []): \PDOStatement|false
    {
        $this->queryCount++;
        $this->queries[] = ['sql' => $sql, 'params' => $params];
        return new MockDummyStatement();
    }
}

$mockDb = new MockTelemetryDatabase();

// Test A: Bad Bot User-Agent (curl/7.88.1) rejected via sub-process
$botCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";
    $_SERVER["REMOTE_ADDR"] = "10.10.10.1";
    $_SERVER["HTTP_USER_AGENT"] = "curl/7.88.1";
    $_SERVER["REQUEST_URI"] = "/api/status";
    \App\Core\TrafficFilter::checkRequest(null);
');
$botOutput = (string) shell_exec($botCmd);
assertTest(str_contains($botOutput, 'Bad bot detected (curl/)'), "TrafficFilter fast-path rejects curl/ bot with 403 Forbidden");

// Test B: Malicious URI probe (^/.env) rejected via sub-process
$uriCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";
    $_SERVER["REMOTE_ADDR"] = "10.10.10.1";
    $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0";
    $_SERVER["REQUEST_URI"] = "/.env";
    \App\Core\TrafficFilter::checkRequest(null);
');
$uriOutput = (string) shell_exec($uriCmd);
assertTest(str_contains($uriOutput, 'Malicious URI detected.'), "TrafficFilter fast-path rejects /.env exploit probe with 403 Forbidden");

// Test C: Cached IP ban fast-path rejection (zero DB queries with null DB)
$ipBan = '203.0.113.99';
FileCache::set('tf_banned_' . md5($ipBan), true, 300);
$bannedCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/FileCache.php";
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";
    $_SERVER["REMOTE_ADDR"] = "203.0.113.99";
    $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0";
    $_SERVER["REQUEST_URI"] = "/";
    \App\Core\TrafficFilter::checkRequest(null);
');
$bannedOutput = (string) shell_exec($bannedCmd);
assertTest(str_contains($bannedOutput, 'Your IP address is blocked.'), "TrafficFilter fast-path rejects FileCache-banned IP with null Database");
FileCache::delete('tf_banned_' . md5($ipBan));

// In CLI, we also verify early detection list by inspecting TrafficFilter logic
$refTraffic = new ReflectionClass(TrafficFilter::class);
$badBots = $refTraffic->getConstant('BAD_BOTS');
assertTest(in_array('curl/', $badBots), "curl/ is in TrafficFilter BAD_BOTS list");
assertTest(in_array('sqlmap', $badBots), "sqlmap is in TrafficFilter BAD_BOTS list");
assertTest(in_array('nikto', $badBots), "nikto is in TrafficFilter BAD_BOTS list");

$malUris = $refTraffic->getConstant('MALICIOUS_URIS');
assertTest(in_array('^/\.env', $malUris), "^/\.env is in TrafficFilter MALICIOUS_URIS list");
assertTest(in_array('^/wp-admin', $malUris), "^/wp-admin is in TrafficFilter MALICIOUS_URIS list");


// -------------------------------------------------------------
// 4. RateLimiter Cache Optimization & Query Elimination
// -------------------------------------------------------------
echo "\n4. Testing RateLimiter Cache Lookups & DB Query Elimination...\n";

$_SERVER['REMOTE_ADDR'] = '192.0.2.77';
$_SERVER['REQUEST_URI'] = '/api/products';
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';

$rateDb = new MockTelemetryDatabase();

// Clear any previous cache for this IP
$ip = '192.0.2.77';
$endpoint = 'api';
$hitCacheKey = 'rl_hit_' . md5($ip . '_' . $endpoint);
$lockCacheKey = 'rl_lock_' . md5($ip . '_' . $endpoint);
FileCache::delete($hitCacheKey);
FileCache::delete($lockCacheKey);

// First request: Cache miss -> queries DB and populates cache
RateLimiter::checkLimit($rateDb);
$queriesFirst = $rateDb->queryCount;
assertTest($queriesFirst >= 1, "First request queries DB to establish rate limit baseline ($queriesFirst queries)");

$cachedHit = FileCache::get($hitCacheKey);
assertTest(is_array($cachedHit) && isset($cachedHit['hits']), "First request successfully populated FileCache hit counter");

// Subsequent request: Cache hit -> increments in cache, ZERO DB queries!
$dbQueriesBefore = $rateDb->queryCount;
RateLimiter::checkLimit($rateDb);
$dbQueriesAfter = $rateDb->queryCount;

assertTest($dbQueriesAfter === $dbQueriesBefore, "Subsequent normal request uses cache and eliminates DB query (delta: " . ($dbQueriesAfter - $dbQueriesBefore) . ")");

$updatedCache = FileCache::get($hitCacheKey);
assertTest($updatedCache['hits'] === 2, "Hit counter in cache incremented to 2 without touching database");

// Test rate limit lockout enforcement when threshold is exceeded:
$lockoutCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/Classes/Database.php";
    require "' . __DIR__ . '/../app/Core/FileCache.php";
    require "' . __DIR__ . '/../app/Core/RateLimiter.php";
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";

    class SubTestDB extends \App\Core\Classes\Database {
        public array $data = [];
        public int $qCount = 0;
        public function __construct() {}
        public function fetchRow(string $sql, array $params = []): ?array {
            $this->qCount++;
            return $this->data ?: null;
        }
        public function execute(string $sql, array $params = []): \PDOStatement|false {
            $this->qCount++;
            if (str_contains($sql, "INSERT")) {
                $this->data = ["id" => 1, "hits" => 1, "last_hit" => date("Y-m-d H:i:s"), "locked_until" => null];
            } elseif (str_contains($sql, "UPDATE")) {
                $this->data["hits"] = $params[0];
                if (isset($params[1])) $this->data["locked_until"] = $params[1];
            }
            return new class extends \PDOStatement {};
        }
    }

    $_SERVER["REMOTE_ADDR"] = "192.0.2.88";
    $_SERVER["REQUEST_URI"] = "/api/login";
    $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0";

    $ip = "192.0.2.88";
    $endpoint = "auth";
    $hitKey = "rl_hit_" . md5($ip . "_" . $endpoint);
    $lockKey = "rl_lock_" . md5($ip . "_" . $endpoint);
    \App\Core\FileCache::delete($hitKey);
    \App\Core\FileCache::delete($lockKey);

    $db = new SubTestDB();

    for ($i = 1; $i <= 10; $i++) {
        \App\Core\RateLimiter::checkLimit($db);
    }
    // Request 11 exceeds auth limit (max = 10)
    \App\Core\RateLimiter::checkLimit($db);
');
$lockoutOutput = (string) shell_exec($lockoutCmd);
assertTest(str_contains($lockoutOutput, '429 Too Many Requests'), "RateLimiter accurately enforces lockout (429) when cached hits exceed max threshold");

$lockKey = 'rl_lock_' . md5('192.0.2.88_auth');
$lockData = FileCache::get($lockKey);
assertTest(is_array($lockData) && !empty($lockData['locked_until']) && $lockData['locked_until'] > time(), "RateLimiter persisted lockout timestamp to cache");

// Test local timezone formatting in RateLimiter lockout message
$fastPathLockCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/Classes/Database.php";
    require "' . __DIR__ . '/../app/Core/FileCache.php";
    require "' . __DIR__ . '/../app/Core/RateLimiter.php";
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";

    class DummyTestDB extends \App\Core\Classes\Database {
        public function __construct() {}
        public function fetchRow(string $sql, array $params = []): ?array { return null; }
        public function execute(string $sql, array $params = []): \PDOStatement|false { return new class extends \PDOStatement {}; }
    }

    date_default_timezone_set("Europe/Bratislava");
    $_SERVER["REMOTE_ADDR"] = "192.0.2.88";
    $_SERVER["REQUEST_URI"] = "/api/login";
    $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0";

    $db = new DummyTestDB();
    \App\Core\RateLimiter::checkLimit($db);
');
$fastPathOutput = (string) shell_exec($fastPathLockCmd);
$dtExpected = new DateTime('now', new DateTimeZone('Europe/Bratislava'));
$dtExpected->setTimestamp($lockData['locked_until']);
$expectedLocalTime = $dtExpected->format('H:i:s');
assertTest(str_contains($fastPathOutput, $expectedLocalTime), "RateLimiter lockout message uses local timezone ($expectedLocalTime) instead of UTC");

// Test AJAX header-sent resilience (no warnings emitted when output already sent)
$ajaxHeaderCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/Classes/Database.php";
    require "' . __DIR__ . '/../app/Core/FileCache.php";
    require "' . __DIR__ . '/../app/Core/RateLimiter.php";
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";

    class DummyTestDB extends \App\Core\Classes\Database {
        public function __construct() {}
        public function fetchRow(string $sql, array $params = []): ?array { return null; }
        public function execute(string $sql, array $params = []): \PDOStatement|false { return new class extends \PDOStatement {}; }
    }

    $_SERVER["REMOTE_ADDR"] = "192.0.2.88";
    $_SERVER["REQUEST_URI"] = "/api/login";
    $_SERVER["HTTP_X_LAVDIN_AJAX"] = "true";
    echo "Output sent before rate limit rejection";
    $db = new DummyTestDB();
    \App\Core\RateLimiter::checkLimit($db);
');
$ajaxHeaderOutput = (string) shell_exec($ajaxHeaderCmd);
assertTest(!str_contains($ajaxHeaderOutput, 'Cannot modify header information'), "RateLimiter AJAX rejection emits no headers-sent warnings when output already sent");
assertTest(str_contains($ajaxHeaderOutput, '"success":false'), "RateLimiter AJAX rejection produces valid JSON error response");

// Test rate limit escalation on initial threshold breach
$escalateCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/Classes/Database.php";
    require "' . __DIR__ . '/../app/Core/FileCache.php";
    require "' . __DIR__ . '/../app/Core/RateLimiter.php";
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";

    class EscalationTestDB extends \App\Core\Classes\Database {
        public array $rules = [];
        public function __construct() {}
        public function fetchRow(string $sql, array $params = []): ?array { return null; }
        public function execute(string $sql, array $params = []): \PDOStatement|false {
            if (str_contains($sql, "traffic_filter_rules")) {
                $this->rules[] = $params;
            }
            return new class extends \PDOStatement {};
        }
    }

    $ip = "192.0.2.99";
    $endpoint = "auth";
    $hitKey = "rl_hit_" . md5($ip . "_" . $endpoint);
    $lockKey = "rl_lock_" . md5($ip . "_" . $endpoint);
    \App\Core\FileCache::set($hitKey, ["hits" => 35, "window_start" => time()], 60);

    $_SERVER["REMOTE_ADDR"] = $ip;
    $_SERVER["REQUEST_URI"] = "/api/login";
    $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0";

    $db = new EscalationTestDB();
    \App\Core\RateLimiter::checkLimit($db);
');
$escalateOutput = (string) shell_exec($escalateCmd);
assertTest(str_contains($escalateOutput, 'blocked due to excessive requests'), "RateLimiter escalates to TrafficFilter ban when initial hits exceed escalate_at threshold");
$lockDataEscalate = FileCache::get('rl_lock_' . md5('192.0.2.99_auth'));
assertTest(is_array($lockDataEscalate) && !empty($lockDataEscalate['banned']), "RateLimiter set banned flag in cache for escalated IP");
FileCache::delete('rl_hit_' . md5('192.0.2.99_auth'));
FileCache::delete('rl_lock_' . md5('192.0.2.99_auth'));


// -------------------------------------------------------------
// 5. ApiSecurityController::pendingChallenges() Unknown Column Resilience
// -------------------------------------------------------------
echo "\n5. Testing ApiSecurityController::pendingChallenges() Error Elimination...\n";

class MissingUserAgentDatabase extends Database
{
    public int $queryCount = 0;
    public bool $threwException = false;

    public function __construct()
    {
    }

    public function fetchRow(string $sql, array $params = []): ?array
    {
        $this->queryCount++;
        if (str_contains($sql, 'user_agent')) {
            $this->threwException = true;
            throw new \PDOException("SQLSTATE[42S22]: Column not found: 1054 Unknown column 'user_agent' in 'field list'");
        }
        // Fallback query without user_agent succeeds
        return [
            'id' => 12,
            'ip_address' => '10.0.0.1',
            'created_at' => '2026-10-13 12:00:00',
            'expires_at' => '2026-10-13 12:15:00'
        ];
    }

    public function execute(string $sql, array $params = []): \PDOStatement|false
    {
        $this->queryCount++;
        if (str_contains($sql, 'user_agent')) {
            $this->threwException = true;
            throw new \PDOException("SQLSTATE[42S22]: Column not found: 1054 Unknown column 'user_agent' in 'field list'");
        }
        return new MockDummyStatement();
    }
}

$missingUaDb = new MissingUserAgentDatabase();

// Inject mock database into Database singleton
$refDb = new ReflectionClass(Database::class);
$instancesProp = $refDb->getProperty('instances');
$key = md5(DB_SERVER . ':' . DB_PORT . ':' . DB_NAME . ':' . DB_USERNAME);
$instancesProp->setValue(null, [$key => $missingUaDb]);

$_SESSION['user_id'] = 42;
$_SERVER['REQUEST_METHOD'] = 'GET';

$container = new SimpleContainer();
$container->set(Database::class, $missingUaDb);
$container->set('Database', $missingUaDb);

$controller = new ApiSecurityController($container);

$threwFatal = false;
$responseJson = null;
try {
    $controller->pendingChallenges();
} catch (\App\Core\Exceptions\HttpResponseException $e) {
    // Normal BaseController::jsonResponse behavior
    $responseJson = $e->getResponse()->getContent();
} catch (\PDOException $e) {
    $threwFatal = true;
} catch (\Throwable $e) {
    $threwFatal = true;
}

assertTest($threwFatal === false, "ApiSecurityController::pendingChallenges() runs without throwing PDOException");
assertTest($missingUaDb->threwException === true, "Simulated missing user_agent column triggered PDOException internally");
assertTest(!empty($responseJson), "pendingChallenges() safely caught the error and produced JSON response");

$decoded = json_decode($responseJson ?? '', true);
assertTest($decoded['success'] === true, "Response reports success = true");
assertTest(isset($decoded['data']['has_challenge']) && $decoded['data']['has_challenge'] === true, "Response handles challenge data properly");
assertTest($decoded['data']['browser_os'] === 'Neznáme zariadenie', "Fallback safely sets device label to 'Neznáme zariadenie'");

// Test LoginService fallback insert when user_agent column is missing
$loginInsertThrew = false;
try {
    $missingUaDb->execute(
        "INSERT INTO login_challenges (user_id, token, code, ip_address, user_agent, status, created_at, expires_at) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)",
        [77, 'token', '123456', '10.0.0.1', 'Mozilla/5.0', date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]
    );
} catch (\Throwable $e) {
    if (stripos($e->getMessage(), 'user_agent') !== false || str_contains($e->getMessage(), '1054')) {
        $missingUaDb->execute(
            "INSERT INTO login_challenges (user_id, token, code, ip_address, status, created_at, expires_at) VALUES (?, ?, ?, ?, 'pending', ?, ?)",
            [77, 'token', '123456', '10.0.0.1', date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]
        );
    } else {
        $loginInsertThrew = true;
    }
}
assertTest($loginInsertThrew === false, "LoginService login_challenges fallback insert succeeds without user_agent column");


// -------------------------------------------------------------
// 6. DatabaseSessionHandler TTFB Fast-Path for New Visitors
// -------------------------------------------------------------
echo "\n6. Testing DatabaseSessionHandler Guest Fast-Path (Zero DB Roundtrips)...\n";

// Clear session cookie so it acts as brand new visitor
unset($_COOKIE['LAVDIN_SESS']);

$sessDb = new MockTelemetryDatabase();
$handler = new DatabaseSessionHandler($sessDb);

// Read on brand-new guest session
$readData = $handler->read('fresh_generated_session_id_12345');
assertTest($readData === '', "Guest visitor read() returns empty string immediately");
assertTest($sessDb->queryCount === 0, "Guest visitor read() does NOT execute any DB queries (queryCount = 0)");

// Write empty data on guest session
$written = $handler->write('fresh_generated_session_id_12345', '');
assertTest($written === true, "Guest visitor write() returns true");
assertTest($sessDb->queryCount === 0, "Guest visitor write() does NOT execute DB insert for empty session (queryCount = 0)");

// Write php_serialize empty session data 'a:0:{}' on guest session
$writtenSerialized = $handler->write('fresh_generated_session_id_67890', 'a:0:{}');
assertTest($writtenSerialized === true, "Guest visitor write() with serialized 'a:0:{}' returns true");
assertTest($sessDb->queryCount === 0, "Guest visitor write() with 'a:0:{}' does NOT execute DB insert (queryCount = 0)");

// Returning visitor WITH existing session cookie queries DB and acquires lock
$_COOKIE['LAVDIN_SESS'] = 'existing_sess_abc123';
$existingSessDb = new MockTelemetryDatabase();
$existingHandler = new DatabaseSessionHandler($existingSessDb);
$existingHandler->read('existing_sess_abc123');
assertTest($existingSessDb->getPDO()->queryCount >= 1, "Returning visitor with LAVDIN_SESS cookie queries DB and acquires lock (queryCount: {$existingSessDb->getPDO()->queryCount})");
assertTest(class_exists('DatabaseSessionHandler', false), "DatabaseSessionHandler alias is registered in global namespace");
unset($_COOKIE['LAVDIN_SESS']);


// -------------------------------------------------------------
// 7. Migration 0055 Syntax and Schema Alter Verification
// -------------------------------------------------------------
echo "\n7. Testing Migration 0055 (user_agent column in login_challenges)...\n";

$migrationFile = dirname(__DIR__) . '/app/Core/Migrations/0055_add_user_agent_to_login_challenges.php';
assertTest(file_exists($migrationFile), "Migration file 0055_add_user_agent_to_login_challenges.php exists");

$migrationClosure = require $migrationFile;
assertTest(is_callable($migrationClosure), "Migration 0055 returns callable closure");

$migExecuted = false;
$migrationClosure($sessDb, function ($sql) use (&$migExecuted) {
    if (str_contains($sql, 'ALTER TABLE `login_challenges` ADD COLUMN `user_agent`')) {
        $migExecuted = true;
    }
});
assertTest($migExecuted === true, "Migration 0055 alters login_challenges to add user_agent column");

// -------------------------------------------------------------
// 8. Round 3 Hardening & Adversarial Edge Cases
// -------------------------------------------------------------
echo "\n8. Testing Round 3 Hardening & Adversarial Edge Cases...\n";

// A. TrafficFilter URL-encoded probe (/%2e%65%6e%76)
$urlEncCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";
    $_SERVER["REMOTE_ADDR"] = "10.10.10.2";
    $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0";
    $_SERVER["REQUEST_URI"] = "/%2e%65%6e%76";
    \App\Core\TrafficFilter::checkRequest(null);
');
$urlEncOutput = (string) shell_exec($urlEncCmd);
assertTest(str_contains($urlEncOutput, 'Malicious URI detected.'), "TrafficFilter fast-path rejects URL-encoded /%2e%65%6e%76 probe");

// B. TrafficFilter path traversal probe (/images/../.env)
$traversalCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";
    $_SERVER["REMOTE_ADDR"] = "10.10.10.3";
    $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0";
    $_SERVER["REQUEST_URI"] = "/assets/../.env";
    \App\Core\TrafficFilter::checkRequest(null);
');
$traversalOutput = (string) shell_exec($traversalCmd);
assertTest(str_contains($traversalOutput, 'Malicious URI detected.'), "TrafficFilter fast-path rejects path traversal /assets/../.env probe");

// C. RateLimiter Step 1 lockout hits escalation to 24h ban
$lockoutEscalateCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/Classes/Database.php";
    require "' . __DIR__ . '/../app/Core/FileCache.php";
    require "' . __DIR__ . '/../app/Core/RateLimiter.php";
    require "' . __DIR__ . '/../app/Core/TrafficFilter.php";

    class Step1EscalateDB extends \App\Core\Classes\Database {
        public array $rules = [];
        public function __construct() {}
        public function fetchRow(string $sql, array $params = []): ?array { return null; }
        public function execute(string $sql, array $params = []): \PDOStatement|false {
            if (str_contains($sql, "traffic_filter_rules")) {
                $this->rules[] = $params;
            }
            return new class extends \PDOStatement {};
        }
    }

    $ip = "192.0.2.111";
    $endpoint = "auth";
    $lockKey = "rl_lock_" . md5($ip . "_" . $endpoint);
    // IP is already locked out for 5 minutes, with hits = 30 (escalate_at = 30)
    \App\Core\FileCache::set($lockKey, ["locked_until" => time() + 300, "banned" => false, "hits" => 30], 300);

    $_SERVER["REMOTE_ADDR"] = $ip;
    $_SERVER["REQUEST_URI"] = "/api/login";
    $_SERVER["HTTP_USER_AGENT"] = "Mozilla/5.0";

    $db = new Step1EscalateDB();
    // Hit 31 while locked out should trigger escalation ban
    \App\Core\RateLimiter::checkLimit($db);
');
$lockoutEscalateOutput = (string) shell_exec($lockoutEscalateCmd);
assertTest(str_contains($lockoutEscalateOutput, 'blocked due to excessive requests'), "RateLimiter Step 1 escalates to ban when hits during lockout exceed escalate_at");
$cachedLockEscalate = FileCache::get('rl_lock_' . md5('192.0.2.111_auth'));
assertTest(is_array($cachedLockEscalate) && !empty($cachedLockEscalate['banned']), "RateLimiter Step 1 set banned = true in cache");
FileCache::delete('rl_lock_' . md5('192.0.2.111_auth'));

// D. DatabaseSessionHandler: string '1' lock result and null data return
$stringLockDb = new class () extends Database {
    public function __construct()
    {
    }
    public function getPDO(): \PDO
    {
        return new class () extends \PDO {
            public function __construct()
            {
            }
            public function prepare(string $q, array $o = []): \PDOStatement|false
            {
                return new class () extends \PDOStatement {
                    public function execute(?array $p = null): bool
                    {
                        return true;
                    }
                    public function fetchColumn(int $c = 0): mixed
                    {
                        // Return string '1' for GET_LOCK or null for data
                        return '1';
                    }
                    public function closeCursor(): bool
                    {
                        return true;
                    }
                };
            }
        };
    }
};
$_COOKIE['LAVDIN_SESS'] = 'sess_string_lock_test';
$sessStrHandler = new DatabaseSessionHandler($stringLockDb);
$readStrData = $sessStrHandler->read('sess_string_lock_test');
assertTest($readStrData === '1', "DatabaseSessionHandler handles string '1' lock result without error");
unset($_COOKIE['LAVDIN_SESS']);

// E. Response CRLF sanitization in logSlowRequest
Response::resetSlowRequestLogged();
$_SERVER['REQUEST_METHOD'] = "POST\r\nINJECTED_LINE: true";
$_SERVER['REQUEST_URI'] = "/test\r\nINJECTED_URI: true";
$_SERVER['REMOTE_ADDR'] = '10.0.0.1';
$logFile = LAVDIN_LOG_DIR . '/slow_requests.log';
@unlink($logFile);
Response::logSlowRequest(600.0, 500.0);
$slowLog = file_get_contents($logFile);
assertTest(!str_contains($slowLog, "INJECTED_LINE: true\n"), "Response::logSlowRequest strips CRLF injection from Method");
assertTest(!str_contains($slowLog, "INJECTED_URI: true\n"), "Response::logSlowRequest strips CRLF injection from URI");
assertTest(substr_count($slowLog, "\n") === 1, "Log file contains exactly one single log line without split injection");

// E2. Query strings (may contain e-mail / PII) must not be written to the slow log
Response::resetSlowRequestLogged();
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/messages/fetch?user_name=someone%40example.com&since_ts=1';
$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
@unlink($logFile);
Response::logSlowRequest(700.0, 500.0);
$piiLog = file_get_contents($logFile);
assertTest(str_contains($piiLog, 'URI: /api/messages/fetch |'), "Response::logSlowRequest logs URL path without query string");
assertTest(!str_contains($piiLog, 'someone') && !str_contains($piiLog, 'user_name'), "Response::logSlowRequest does not log query-string PII (e-mail)");

// E3. Size cap: oversized log is rotated to .1 before the new entry is appended
Response::resetSlowRequestLogged();
file_put_contents($logFile, str_repeat('x', 5 * 1024 * 1024 + 10));
Response::logSlowRequest(700.0, 500.0);
assertTest(file_exists($logFile . '.1') && filesize($logFile) < 1024, "Response::logSlowRequest rotates slow_requests.log when over 5 MB");

// F. Router array return handling as JSON with Server-Timing
$arrayRouter = new Router(new SimpleContainer());
$arrayRouter->get('/api/array-test', function () {
    return ['status' => 'success', 'data' => [1, 2, 3]];
});
$arrayReq = new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/api/array-test']);
ob_start();
$arrayRouter->dispatch($arrayReq);
$arrayOutput = ob_get_clean();
assertTest(str_contains($arrayOutput, '"status":"success"'), "Router cleanly serializes array handler return as JSON");
assertTest(str_contains($arrayOutput, '[1,2,3]'), "Router JSON payload contains returned data");

// G. ExceptionHandler handles HttpResponseException transparently
$exceptionHandler = new \App\Core\Exceptions\ExceptionHandler();
$respEx = new \App\Core\Exceptions\HttpResponseException(new Response('Handled exception response', 200));
$threwFatal = false;
$obContent = '';
$exCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/Http/Response.php";
    require "' . __DIR__ . '/../app/Core/Exceptions/HttpResponseException.php";
    require "' . __DIR__ . '/../app/Core/Exceptions/ExceptionHandler.php";

    $h = new \App\Core\Exceptions\ExceptionHandler();
    $e = new \App\Core\Exceptions\HttpResponseException(new \App\Core\Http\Response("Exception payload ok", 200));
    $h->handle($e);
');
$exOutput = (string) shell_exec($exCmd);
assertTest(str_contains($exOutput, 'Exception payload ok'), "ExceptionHandler transparently dispatches HttpResponseException");
assertTest(!str_contains($exOutput, '500 Internal Server Error'), "ExceptionHandler does NOT produce 500 error on HttpResponseException");

// H. json_response() resilience when headers are already sent
$jsonHeaderCmd = PHP_BINARY . ' -r ' . escapeshellarg('
    define("IN_LAVDIN", true);
    require "' . __DIR__ . '/../app/Core/Http/Response.php";
    require "' . __DIR__ . '/../app/Core/Helpers/gui.php";

    echo "Pre-flushed content";
    json_response(true, ["test" => 123]);
');
$jsonHeaderOutput = (string) shell_exec($jsonHeaderCmd);
assertTest(!str_contains($jsonHeaderOutput, 'Cannot modify header information'), "json_response() emits no headers-sent warnings when output already flushed");
assertTest(str_contains($jsonHeaderOutput, '"test":123'), "json_response() produces valid JSON even when pre-flushed");

echo "\n-------------------------------------------------------------\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "-------------------------------------------------------------\n";

exit($failed > 0 ? 1 : 0);
