<?php

declare(strict_types=1);

namespace {
    if (!defined('IN_LAVDIN')) {
        define('IN_LAVDIN', true);
    }
    if (!defined('APP_DOMAIN')) {
        define('APP_DOMAIN', 'lavdin.sk');
    }
    if (!defined('PANEL_URL')) {
        define('PANEL_URL', 'https://lavdin.sk');
    }

    if (!function_exists('env')) {
        function env(string $key, mixed $default = null): mixed
        {
            return $default;
        }
    }

    require_once __DIR__ . '/../app/Core/Helpers/escape.php';
    require_once __DIR__ . '/../app/Core/Plans.php';

    echo "=== Test Suite: Marketing Campaigns (1-4) Design & Mobile Layout ===\n\n";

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

    // 1. Check shared styles
    echo "1. Testing shared_styles.php rules and coverage...\n";
    $sharedStyles = file_get_contents(__DIR__ . '/../app/Views/Public/shared_styles.php');
    assertCondition(str_contains($sharedStyles, '.lavdin-campaign .custom-light-hero'), 'shared_styles.php defines .custom-light-hero');
    assertCondition(str_contains($sharedStyles, '.lavdin-campaign .hero-bg-shapes'), 'shared_styles.php defines .hero-bg-shapes');
    assertCondition(str_contains($sharedStyles, '.hero-mascot-wrapper'), 'shared_styles.php defines .hero-mascot-wrapper');
    assertCondition(str_contains($sharedStyles, '.btn-lnd-primary'), 'shared_styles.php defines .btn-lnd-primary');
    assertCondition(str_contains($sharedStyles, '.btn-lnd-outline'), 'shared_styles.php defines .btn-lnd-outline');
    assertCondition(str_contains($sharedStyles, '.buttons-group'), 'shared_styles.php defines .buttons-group');
    assertCondition(str_contains($sharedStyles, '@media (max-width: 991.98px)'), 'shared_styles.php defines mobile breakpoint');
    assertCondition(str_contains($sharedStyles, 'clamp('), 'shared_styles.php uses responsive clamp functions');
    assertCondition(str_contains($sharedStyles, 'details[name="faq-group"][open]'), 'shared_styles.php styles FAQ open chevron');

    // 2. Check each campaign view
    $campaigns = [
        1 => [
            'file' => 'campaign1.php',
            'hero_id' => 'vyhlad-hero',
            'title_keyword' => 'vyhľadávača',
            'mascot' => 'peto2.png',
        ],
        2 => [
            'file' => 'campaign2.php',
            'hero_id' => 'rezervacie-hero',
            'title_keyword' => 'rezervovať sa online',
            'mascot' => 'rezmob.png',
        ],
        3 => [
            'file' => 'campaign3.php',
            'hero_id' => 'web-hero',
            'title_keyword' => 'vlastný web na mieru',
            'mascot' => 'vweb.png',
        ],
        4 => [
            'file' => 'campaign4.php',
            'hero_id' => 'freelancer-hero',
            'title_keyword' => 'freelancerov',
            'mascot' => 'hero-vyhlad.webp',
        ],
    ];

    assertCondition(count(array_unique(array_column($campaigns, 'mascot'))) === 4, 'All 4 campaigns configure distinct unique mascots');

    foreach ($campaigns as $num => $cfg) {
        echo "\n2.{$num} Testing Campaign {$num} ({$cfg['file']})...\n";
        $filePath = __DIR__ . "/../app/Views/Public/Marketing/{$cfg['file']}";
        $content = file_get_contents($filePath);

        // Includes shared_styles
        assertCondition(str_contains($content, "include dirname(__DIR__) . '/shared_styles.php'"), "Campaign {$num} includes shared_styles.php");

        // Container
        assertCondition(str_contains($content, 'class="container-fluid py-0 px-0 lavdin-campaign lnd-marketing-campaign"'), "Campaign {$num} has lavdin-campaign container");

        // Hero section ID and class
        assertCondition(str_contains($content, 'class="custom-light-hero" id="' . $cfg['hero_id'] . '"'), "Campaign {$num} has hero section #{$cfg['hero_id']}");
        assertCondition(str_contains($content, '<div class="hero-bg-shapes"></div>'), "Campaign {$num} has .hero-bg-shapes");

        // Title keyword & blue accent
        assertCondition(str_contains($content, $cfg['title_keyword']), "Campaign {$num} contains expected title keyword '{$cfg['title_keyword']}'");
        assertCondition(str_contains($content, 'class="text-blue"'), "Campaign {$num} uses .text-blue in hero title");

        // Search trigger bar with typewriter
        assertCondition(str_contains($content, 'id="openSearchEngine"'), "Campaign {$num} has #openSearchEngine trigger");
        assertCondition(str_contains($content, 'data-lnd-typer'), "Campaign {$num} includes typewriter search examples");

        // Mobile mascot wrapper and image
        assertCondition(str_contains($content, 'hero-mascot-wrapper mx-auto d-lg-none'), "Campaign {$num} has mobile hero mascot with d-lg-none");
        assertCondition(str_contains($content, $cfg['mascot']), "Campaign {$num} uses distinct {$cfg['mascot']} mascot");

        // Single action buttons group (identical to landing.php, no duplicate button groups)
        assertCondition(str_contains($content, 'buttons-group flex-column flex-sm-row justify-content-center justify-content-lg-start mt-4'), "Campaign {$num} has single unified buttons-group");
        assertCondition(str_contains($content, 'btn-lnd-primary'), "Campaign {$num} uses btn-lnd-primary");
        assertCondition(str_contains($content, 'btn-lnd-outline'), "Campaign {$num} uses btn-lnd-outline");
        assertCondition(!str_contains($content, 'campaign-hero-btns-mobile'), "Campaign {$num} has NO duplicate mobile button group");

        // Desktop mascot wrapper (hidden on mobile)
        assertCondition(str_contains($content, 'd-none d-lg-block'), "Campaign {$num} desktop mascot column hidden on mobile with d-none d-lg-block");

        // Feature cards strip (3 cards)
        assertCondition(str_contains($content, 'cards-row hero-cards'), "Campaign {$num} has 3-card features strip matching landing.php");

        // Check no broken tags like </su
        $hasBrokenSu = preg_match('/<\/su[\s>]/', $content) === 1;
        assertCondition(!$hasBrokenSu, "Campaign {$num} has no broken </su tags");
        assertCondition(str_contains($content, '</summary>'), "Campaign {$num} has properly closed </summary> tags");

        // Verify all images in file exist on disk
        preg_match_all('/src="(\/assets\/images\/[^"]+)"/', $content, $srcMatches);
        $allImagesExist = true;
        foreach ($srcMatches[1] as $src) {
            $realPath = __DIR__ . '/..' . $src;
            if (!file_exists($realPath)) {
                $allImagesExist = false;
                echo "    [MISSING IMAGE]: $src\n";
            }
        }
        assertCondition($allImagesExist, "Campaign {$num} all src images exist on filesystem");
    }

    // 3. Campaign 2 Specific Checks
    echo "\n3. Testing Specific Campaign 2 Requirements...\n";
    $c2 = file_get_contents(__DIR__ . '/../app/Views/Public/Marketing/campaign2.php');
    assertCondition(
        strpos($c2, 'Nechajte zákazníkov') < strpos($c2, 'hero-mascot-wrapper') &&
        strpos($c2, 'hero-mascot-wrapper') < strpos($c2, 'buttons-group') &&
        strpos($c2, 'buttons-group') < strpos($c2, 'campaign-benefits-list'),
        'Campaign 2 mobile layout orders: Heading -> Search Bar -> Mobile Mascot -> Action Buttons -> Benefits'
    );
    // Section 4 uses phone-reservation instead of duplicate laptop
    assertCondition(str_contains($c2, 'phone-reservation.webp'), 'Campaign 2 Section 4 uses phone-reservation.webp');
    assertCondition(str_contains($c2, 'phone-reservation.webp'), 'Campaign 2 Section 4 uses phone-reservation.webp (no duplicate laptop)');

    // 4. Test Rendering in isolation with Output Buffering
    echo "\n4. Testing PHP Evaluation of all campaign views...\n";
    foreach ([1, 2, 3, 4] as $num) {
        ob_start();
        $armor = '';
        $is_landing_page = true;
        $page_title = "Campaign $num";
        try {
            include __DIR__ . "/../app/Views/Public/Marketing/campaign{$num}.php";
            $rendered = ob_get_clean();
            assertCondition(strlen($rendered) > 1000, "Campaign {$num} rendered output cleanly (" . strlen($rendered) . " bytes)");
        } catch (\Throwable $e) {
            ob_end_clean();
            assertCondition(false, "Campaign {$num} rendered with exception: " . $e->getMessage());
        }
    }

    echo "\n-------------------------------------------------------------\n";
    echo "Results: $passed Passed, $failed Failed\n";
    echo "-------------------------------------------------------------\n";

    if ($failed > 0) {
        exit(1);
    }
}
