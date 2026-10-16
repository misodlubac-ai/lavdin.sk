<?php

/**
 * Empirical Challenger Verification Harness - Milestone 2 (Models & Services)
 *
 * Mandate:
 * 1. Load and reflect all 21 models and traits in app/Models/
 * 2. Load and reflect all 40 services in app/Services/
 * 3. Inspect constructors, trait composition, and method reflection
 * 4. Verify instantiation without runtime fatal errors or signature mismatches
 * 5. Verify functional token equivalence against pre-edit baseline (/tmp/lavdin_m2_orig/)
 * 6. Run domain regression test suites (test_search_engine_backend, test_subscription_lifecycle,
 *    PriceCalculationTest, BookingTest)
 */

declare(strict_types=1);

namespace App\Core\Classes {
    if (!class_exists('App\Core\Classes\Database', false)) {
        class Database
        {
            private static ?Database $instance = null;
            public static function getInstance(): self
            {
                if (self::$instance === null) {
                    self::$instance = new self();
                }
                return self::$instance;
            }
            public function fetchRow(string $sql, array $params = []): ?array { return null; }
            public function fetchAll(string $sql, array $params = []): array { return []; }
            public function fetchValue(string $sql, array $params = []): mixed { return null; }
            public function execute(string $sql, array $params = []): bool { return true; }
        }
    }
}

namespace App\Core {
    if (!class_exists('App\Core\Auth', false)) {
        class Auth
        {
            public static function user(): ?array { return null; }
            public static function id(): ?int { return 1; }
            public static function check(): bool { return true; }
        }
    }
    if (!class_exists('App\Core\FileCache', false)) {
        class FileCache
        {
            public static function get(string $key): mixed { return null; }
            public static function set(string $key, mixed $val, int $ttl = 3600): bool { return true; }
            public static function clear(): bool { return true; }
        }
    }
    if (!class_exists('App\Core\Mail', false)) {
        class Mail
        {
            public static function send(string $to, string $subject, string $body): bool { return true; }
        }
    }
}

namespace PHPUnit\Framework {
    if (!class_exists('PHPUnit\Framework\TestCase', false)) {
        abstract class TestCase
        {
            public function assertEquals($expected, $actual, string $message = ''): void
            {
                if ($expected != $actual) {
                    throw new \RuntimeException("AssertEquals failed: " . var_export($actual, true) . " !== expected " . var_export($expected, true) . ". " . $message);
                }
            }
            public function assertTrue($condition, string $message = ''): void
            {
                if (!$condition) {
                    throw new \RuntimeException("AssertTrue failed: condition is not true. " . $message);
                }
            }
            public function assertFalse($condition, string $message = ''): void
            {
                if ($condition) {
                    throw new \RuntimeException("AssertFalse failed: condition is not false. " . $message);
                }
            }
        }
    }
}

namespace {
    define('IN_LAVDIN', true);
    if (!defined('APP_DOMAIN')) {
        define('APP_DOMAIN', 'lavdin.sk');
    }

    $projectRoot = dirname(__DIR__);

    // Register PSR-4 autoloader for App\
    spl_autoload_register(function ($class) use ($projectRoot) {
        $prefix = 'App\\';
        $base_dir = $projectRoot . '/app/';
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }
        $relative_class = substr($class, $len);
        $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    });

    echo "======================================================================\n";
    echo "=== Challenger Empirical Stress Harness: Milestone 2 Models & Services ===\n";
    echo "======================================================================\n\n";

    $totalPassed = 0;
    $totalFailed = 0;
    $findings = [];

    function recordAssertion(bool $cond, string $desc, ?string $detail = null): void
    {
        global $totalPassed, $totalFailed, $findings;
        if ($cond) {
            echo "  [PASS] {$desc}\n";
            $totalPassed++;
        } else {
            echo "  [FAIL] {$desc}\n";
            $totalFailed++;
            $msg = $detail !== null ? "{$desc} - {$detail}" : $desc;
            $findings[] = $msg;
        }
    }

    // -------------------------------------------------------------------------
    // Phase 1: Models & Traits Reflection (21 Files)
    // -------------------------------------------------------------------------
    echo "--- PHASE 1: Models & Traits Empirical Reflection (21 Files) ---\n";

    $modelFiles = glob($projectRoot . '/app/Models/*.php');
    sort($modelFiles);
    recordAssertion(count($modelFiles) === 21, "Exact 21 model files found in app/Models/ (found " . count($modelFiles) . ")");

    $expectedModelClasses = [
        'Analytics' => 'class',
        'BaseModel' => 'abstract',
        'Booking' => 'class',
        'BookingAvailabilityTrait' => 'trait',
        'BookingNotificationTrait' => 'trait',
        'BookingOrderTrait' => 'trait',
        'BookingQueryTrait' => 'trait',
        'CRM' => 'class',
        'Chat' => 'class',
        'Client' => 'class',
        'Company' => 'class',
        'Employee' => 'class',
        'Forum' => 'class',
        'LegalAcceptance' => 'class',
        'Marketing' => 'class',
        'Media' => 'class',
        'Order' => 'class',
        'Product' => 'class',
        'Review' => 'class',
        'Support' => 'class',
        'User' => 'class',
    ];

    foreach ($modelFiles as $filePath) {
        $baseName = basename($filePath, '.php');
        require_once $filePath;
        $fqcn = "App\\Models\\{$baseName}";

        recordAssertion(class_exists($fqcn) || trait_exists($fqcn), "Symbol {$fqcn} declared and loadable");

        $ref = new \ReflectionClass($fqcn);
        $expectedType = $expectedModelClasses[$baseName] ?? 'unknown';

        if ($expectedType === 'trait') {
            recordAssertion($ref->isTrait(), "Model symbol {$baseName} reflects as a Trait");
            $methods = $ref->getMethods();
            recordAssertion(count($methods) > 0, "Trait {$baseName} declares valid methods (" . count($methods) . " methods)");
        } elseif ($expectedType === 'abstract') {
            recordAssertion($ref->isAbstract(), "Model symbol {$baseName} reflects as an Abstract Class");
        } else {
            recordAssertion($ref->isInstantiable(), "Model class {$baseName} is instantiable");
            // Attempt clean instantiation
            try {
                $instance = $ref->newInstanceWithoutConstructor();
                recordAssertion($instance instanceof $fqcn, "Model {$baseName} instantiated safely without constructor");
            } catch (\Throwable $e) {
                recordAssertion(false, "Model {$baseName} instantiated safely", $e->getMessage());
            }
        }
    }

    // Specific Trait Composition Check on Booking
    echo "\n--- Trait Composition on App\Models\Booking ---\n";
    $bookingRef = new \ReflectionClass('App\Models\Booking');
    $traitsUsed = $bookingRef->getTraitNames();
    $requiredTraits = [
        'App\Models\BookingAvailabilityTrait',
        'App\Models\BookingNotificationTrait',
        'App\Models\BookingOrderTrait',
        'App\Models\BookingQueryTrait',
    ];
    foreach ($requiredTraits as $rt) {
        recordAssertion(in_array($rt, $traitsUsed, true), "App\Models\Booking uses trait {$rt}");
    }

    // -------------------------------------------------------------------------
    // Phase 2: Services Reflection & Signature Inspection (40 Files)
    // -------------------------------------------------------------------------
    echo "\n--- PHASE 2: Services Reflection & Signature Inspection (40 Files) ---\n";

    $serviceFiles = array_merge(
        glob($projectRoot . '/app/Services/*.php'),
        glob($projectRoot . '/app/Services/*/*.php')
    );
    sort($serviceFiles);
    recordAssertion(count($serviceFiles) === 40, "Exact 40 service files found in app/Services/ (found " . count($serviceFiles) . ")");

    foreach ($serviceFiles as $filePath) {
        $relPath = str_replace($projectRoot . '/app/Services/', '', $filePath);
        $classPart = str_replace(['/', '.php'], ['\\', ''], $relPath);
        $fqcn = "App\\Services\\{$classPart}";

        require_once $filePath;
        recordAssertion(class_exists($fqcn) || trait_exists($fqcn) || interface_exists($fqcn), "Service {$fqcn} declared and loadable");

        $ref = new \ReflectionClass($fqcn);
        $ctor = $ref->getConstructor();
        if ($ctor !== null) {
            $params = $ctor->getParameters();
            $paramSignatures = [];
            foreach ($params as $p) {
                $type = $p->getType();
                $paramSignatures[] = ($type ? $type->getName() . ' ' : '') . '$' . $p->getName() . ($p->isOptional() ? ' = default' : '');
            }
            recordAssertion(true, "Service {$classPart} constructor reflected cleanly (" . implode(', ', $paramSignatures) . ")");
        } else {
            recordAssertion(true, "Service {$classPart} has default / implicit constructor");
        }

        if ($ref->isInstantiable()) {
            try {
                $instance = $ref->newInstanceWithoutConstructor();
                recordAssertion($instance instanceof $fqcn, "Service {$classPart} instantiated via reflection");
            } catch (\Throwable $e) {
                recordAssertion(false, "Service {$classPart} instantiated via reflection", $e->getMessage());
            }
        }
    }

    // -------------------------------------------------------------------------
    // Phase 3: Token Equivalence Oracle vs Baseline (/tmp/lavdin_m2_orig/)
    // -------------------------------------------------------------------------
    echo "\n--- PHASE 3: Functional Token Stream Equivalence Oracle vs Baseline ---\n";

    function extractSignificantTokens(string $code): array
    {
        $tokens = token_get_all($code);
        $sig = [];
        foreach ($tokens as $t) {
            if (is_array($t)) {
                if ($t[0] !== T_WHITESPACE && $t[0] !== T_COMMENT && $t[0] !== T_DOC_COMMENT) {
                    $sig[] = [$t[0], $t[1], $t[2]];
                }
            } else {
                $sig[] = [null, $t, 0];
            }
        }
        return $sig;
    }

    $allM2Files = array_merge($modelFiles, $serviceFiles);
    $tokenDriftFiles = [];

    foreach ($allM2Files as $file) {
        $relPath = str_replace($projectRoot . '/', '', $file);
        $origFile = str_replace(
            ['app/Models/', 'app/Services/'],
            ['/tmp/lavdin_m2_orig/Models/', '/tmp/lavdin_m2_orig/Services/'],
            $relPath
        );

        if (!file_exists($origFile)) {
            recordAssertion(false, "Baseline file exists for {$relPath} at {$origFile}");
            $tokenDriftFiles[] = $relPath;
            continue;
        }

        $origTokens = extractSignificantTokens(file_get_contents($origFile));
        $curTokens = extractSignificantTokens(file_get_contents($file));

        if (count($origTokens) !== count($curTokens)) {
            recordAssertion(
                false,
                "Token count match on {$relPath}",
                "Orig tokens: " . count($origTokens) . " vs Current tokens: " . count($curTokens) . " (Difference: " . (count($curTokens) - count($origTokens)) . ")"
            );
            $tokenDriftFiles[] = $relPath;
            continue;
        }

        $hasMismatch = false;
        for ($i = 0; $i < count($origTokens); $i++) {
            if ($origTokens[$i][0] !== $curTokens[$i][0] || $origTokens[$i][1] !== $curTokens[$i][1]) {
                $origDesc = ($origTokens[$i][0] ? token_name($origTokens[$i][0]) : 'CHAR') . "('" . $origTokens[$i][1] . "') at line " . $origTokens[$i][2];
                $curDesc = ($curTokens[$i][0] ? token_name($curTokens[$i][0]) : 'CHAR') . "('" . $curTokens[$i][1] . "') at line " . $curTokens[$i][2];
                recordAssertion(false, "Token stream identity on {$relPath}", "Mismatch at index {$i}: {$origDesc} vs {$curDesc}");
                $hasMismatch = true;
                $tokenDriftFiles[] = $relPath;
                break;
            }
        }

        if (!$hasMismatch) {
            recordAssertion(true, "Token stream identical on {$relPath} (" . count($curTokens) . " tokens)");
        }
    }

    // -------------------------------------------------------------------------
    // Phase 4: Domain Regression Suites
    // -------------------------------------------------------------------------
    echo "\n--- PHASE 4: Domain Regression Suites Execution ---\n";

    // 4.1 test_search_engine_backend.php
    echo ">> Running tests/test_search_engine_backend.php...\n";
    $searchOut = [];
    $searchCode = 0;
    exec("php " . escapeshellarg($projectRoot . '/tests/test_search_engine_backend.php'), $searchOut, $searchCode);
    $searchStr = implode("\n", $searchOut);
    recordAssertion($searchCode === 0 && str_contains($searchStr, 'Results: 48 Passed, 0 Failed'), "tests/test_search_engine_backend.php passes (48/48)");

    // 4.2 test_subscription_lifecycle.php
    echo ">> Running tests/test_subscription_lifecycle.php...\n";
    $subOut = [];
    $subCode = 0;
    exec("php " . escapeshellarg($projectRoot . '/tests/test_subscription_lifecycle.php'), $subOut, $subCode);
    $subStr = implode("\n", $subOut);
    recordAssertion($subCode === 0 && str_contains($subStr, 'Results: 65 Passed, 0 Failed'), "tests/test_subscription_lifecycle.php passes (65/65)");

    // 4.3 tests/PriceCalculationTest.php
    echo ">> Running tests/PriceCalculationTest.php with TestCase runner...\n";
    try {
        require_once $projectRoot . '/tests/PriceCalculationTest.php';
        $pct = new \Tests\PriceCalculationTest();
        $pct->testCouponAppliedCorrectly();
        $pct->testGiftCardAppliedCorrectly();
        recordAssertion(true, "tests/PriceCalculationTest.php executed with 0 failures");
    } catch (\Throwable $e) {
        recordAssertion(false, "tests/PriceCalculationTest.php execution", $e->getMessage());
    }

    // 4.4 tests/BookingTest.php
    echo ">> Running tests/BookingTest.php with TestCase runner...\n";
    try {
        require_once $projectRoot . '/tests/BookingTest.php';
        $bt = new \Tests\BookingTest();
        $bt->testBookingOverlapIsPrevented();
        $bt->testCapacityLimitRespected();
        recordAssertion(true, "tests/BookingTest.php executed with 0 failures");
    } catch (\Throwable $e) {
        recordAssertion(false, "tests/BookingTest.php execution", $e->getMessage());
    }

    // -------------------------------------------------------------------------
    // Summary & Verdict
    // -------------------------------------------------------------------------
    echo "\n======================================================================\n";
    echo "=== CHALLENGER TEST SUITE SUMMARY                                  ===\n";
    echo "======================================================================\n";
    echo "Total Assertions: " . ($totalPassed + $totalFailed) . "\n";
    echo "Passed:           $totalPassed\n";
    echo "Failed:           $totalFailed\n";
    echo "======================================================================\n";

    if (!empty($findings)) {
        echo "\nEmpirical Findings & Regressions Detected (" . count($findings) . "):\n";
        foreach ($findings as $idx => $f) {
            echo "  " . ($idx + 1) . ". {$f}\n";
        }
    }

    if ($totalFailed > 0) {
        echo "\nVERDICT: REQUEST_CHANGES (Failures detected)\n";
        exit(1);
    } else {
        echo "\nVERDICT: APPROVE (Zero failures)\n";
        exit(0);
    }
}
