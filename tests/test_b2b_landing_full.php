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
    if (!defined('APP_PROTOCOL')) {
        define('APP_PROTOCOL', 'https://');
    }
    if (!defined('APP_VERSION')) {
        define('APP_VERSION', '1.0');
    }

    if (!function_exists('env')) {
        function env(string $key, mixed $default = null): mixed
        {
            return $default;
        }
    }

    require_once __DIR__ . '/../app/Core/Helpers/escape.php';
    require_once __DIR__ . '/../app/Core/Plans.php';
    require_once __DIR__ . '/../app/Services/MarketingService.php';
    require_once __DIR__ . '/../app/Core/Classes/JsLoader.php';

    $passed = 0;
    $failed = 0;

    function assertTest(bool $condition, string $description): void
    {
        global $passed, $failed;
        if ($condition) {
            echo "  [PASS] $description\n";
            $passed++;
        } else {
            echo "  [FAIL] $description\n";
            $failed++;
        }
    }

    echo "=== Test Suite: /pre-firmy (B2B Landing) Full Verification ===\n\n";

    $b2bFile = dirname(__DIR__) . '/app/Views/Public/Marketing/b2b_landing.php';
    assertTest(file_exists($b2bFile), "b2b_landing.php exists on filesystem");
    $content = file_get_contents($b2bFile);

    // 1. Semantic container and wrapper
    echo "\n1. Checking Semantic Container & Layout Structure...\n";
    assertTest(str_contains($content, 'class="container-fluid py-0 px-0 lavdin-campaign lnd-marketing-campaign"'), "Main container has lavdin-campaign and lnd-marketing-campaign classes");
    assertTest(!str_contains($content, '<main'), "No invalid nested <main> tag inside b2b_landing.php");

    // 2. Hero Section
    echo "\n2. Checking B2B Hero Section (#b2b-hero)...\n";
    assertTest(str_contains($content, 'id="b2b-hero"'), "Hero has #b2b-hero identifier");
    assertTest(str_contains($content, 'class="custom-light-hero"'), "Hero uses unified .custom-light-hero class");
    assertTest(str_contains($content, 'class="hero-bg-shapes"'), "Hero contains .hero-bg-shapes background lighting");
    assertTest(str_contains($content, 'class="b2b-hero-glow"'), "Hero contains .b2b-hero-glow ambient layer");
    assertTest(str_contains($content, 'class="lnd-badge reveal-up mb-3"'), "Hero displays .lnd-badge context chip");
    assertTest(str_contains($content, 'Kompletný systém'), "Hero displays headline 'Kompletný systém'");
    assertTest(str_contains($content, 'text-gradient-primary'), "Hero applies text-gradient-primary accent");

    // Mobile hero layout alignment with campaign1-campaign4
    assertTest(str_contains($content, 'class="campaign-mascot-wrapper mx-auto d-lg-none reveal-up"'), "Hero provides mobile mascot/mockup wrapper hidden on desktop (d-lg-none)");
    assertTest(str_contains($content, 'class="img-fluid campaign-mascot-img"'), "Mobile image has .campaign-mascot-img class");
    assertTest(str_contains($content, 'class="campaign-hero-btns-mobile d-lg-none reveal-up"'), "Hero provides mobile CTA buttons directly under image");
    assertTest(str_contains($content, 'campaign-benefits-list'), "Benefits list uses .campaign-benefits-list for responsive clamp scaling");
    assertTest(str_contains($content, 'class="d-none d-lg-flex flex-wrap gap-3'), "Desktop CTAs hidden on mobile with d-none d-lg-flex");
    assertTest(str_contains($content, 'class="col-lg-5 text-center position-relative d-none d-lg-block"'), "Desktop mockup column hidden on mobile (d-none d-lg-block)");
    assertTest(str_contains($content, 'b2b-stat-top'), "Desktop mockup includes floating stat badge (top)");
    assertTest(str_contains($content, 'b2b-stat-bottom'), "Desktop mockup includes floating stat badge (bottom)");
    assertTest(str_contains($content, 'b2b-hero-card'), "Hero highlights use .b2b-hero-card");

    // 3. Ticker
    echo "\n3. Checking Top & Bottom Ticker Bars...\n";
    assertTest(str_contains($content, 'class="lnd-ticker-wrap-top ticker-wrap-top-style"'), "Top ticker bar directly follows hero section");
    assertTest(str_contains($content, 'id="tickerWrap" class="ticker-wrap-bottom"'), "Bottom ticker bar present before footer");

    // 4. Decoupled Products Showcase (#produkty)
    echo "\n4. Checking Decoupled Products Showcase (#produkty)...\n";
    assertTest(str_contains($content, 'id="produkty"'), "Dedicated #produkty section exists");
    assertTest(str_contains($content, 'MarketingService::getDecoupledProducts'), "Calls MarketingService::getDecoupledProducts()");
    assertTest(str_contains($content, 'Nezávislé produkty'), "Highlights independent decoupled products");
    assertTest(str_contains($content, 'href="#cennik"'), "Produkty header button links to #cennik");
    assertTest(str_contains($content, 'b2b-product-card'), "Product cards use .b2b-product-card class");
    assertTest(str_contains($content, 'url_pattern'), "Product cards display url_pattern code tag");

    // 5. Value Proposition & Social Proof Sections
    echo "\n5. Checking Core Value Proposition Sections...\n";
    assertTest(str_contains($content, 'id="funkcie"'), "Features section #funkcie present");
    assertTest(str_contains($content, 'id="ako-to-funguje"'), "3-step onboarding section #ako-to-funguje present");
    assertTest(str_contains($content, 'id="pre-koho"'), "Target audience section #pre-koho present");
    assertTest(str_contains($content, 'lnd-side-hustle-box'), "Side hustle advisory box present");
    assertTest(str_contains($content, 'id="preco-my"'), "Why Us section #preco-my present");
    assertTest(str_contains($content, 'id="referencie"'), "Partner testimonials section #referencie present");

    // 6. Pricing & Full Comparison Table (#cennik)
    echo "\n6. Checking Pricing Section & Collapsible Comparison Table (#cennik)...\n";
    assertTest(str_contains($content, 'id="cennik"'), "Pricing section #cennik present");
    assertTest(str_contains($content, "Plans::getPlan('free')"), "Free plan price fetched dynamically");
    assertTest(str_contains($content, "Plans::getPlan('starter')"), "Starter plan price fetched dynamically");
    assertTest(str_contains($content, "Plans::getPlan('pro')"), "Pro plan price fetched dynamically");
    assertTest(str_contains($content, "Plans::getPlan('ultimate')"), "Ultimate plan price fetched dynamically");
    assertTest(str_contains($content, 'id="fullComparisonTable"'), "Full comparison table #fullComparisonTable present");
    assertTest(str_contains($content, "['Vlastná webová subdoména', 'fa-globe', 'Nie', 'Áno', 'Áno', 'Áno']"), "Subdomain row in comparison table shows Nie for Free and Áno for Starter+");

    // 7. Cost Savings Calculator (#calculator)
    echo "\n7. Checking Cost Savings Calculator (#calculator)...\n";
    assertTest(str_contains($content, 'id="calculator"'), "Calculator section #calculator present");
    assertTest(str_contains($content, 'without-lavdin'), "Displays without-Lavdin card");
    assertTest(str_contains($content, 'with-lavdin'), "Displays with-Lavdin card");
    assertTest(str_contains($content, '720 €'), "Savings counter highlights 720 € yearly savings");

    // 8. FAQ Accordion (#faq) & Final CTA (#cta)
    echo "\n8. Checking FAQ Accordion (#faq) & Final CTA (#cta)...\n";
    assertTest(str_contains($content, 'id="faq"'), "FAQ section #faq present");
    assertTest(str_contains($content, 'data-faq'), "FAQ items have data-faq attribute");
    assertTest(str_contains($content, 'class="lnd-faq-btn"'), "FAQ buttons use .lnd-faq-btn");
    assertTest(str_contains($content, 'id="cta"'), "Final CTA banner #cta present");
    assertTest(str_contains($content, 'PANEL_URL ?>/register?type=company'), "Final CTA links to company registration");

    // 9. Full PHP Evaluation / Rendering
    echo "\n9. Testing Full PHP View Rendering...\n";
    $_SERVER['HTTP_HOST'] = 'www.lavdin.sk';
    $_SERVER['REQUEST_URI'] = '/pre-firmy';
    $ticker_items = \App\Services\MarketingService::getB2BTickerItems();
    $features = \App\Services\MarketingService::getB2BFeatures();
    $benefits = \App\Services\MarketingService::getB2BBenefits();
    $steps = \App\Services\MarketingService::getB2BSteps();
    $faqs = \App\Services\MarketingService::getB2BFaqs();
    $products = \App\Services\MarketingService::getDecoupledProducts();

    ob_start();
    include $b2bFile;
    $renderedHtml = ob_get_clean();

    assertTest(strlen($renderedHtml) > 50000, "b2b_landing.php rendered cleanly without errors (" . strlen($renderedHtml) . " bytes)");
    assertTest(str_contains($renderedHtml, 'Nezávislé produkty'), "Rendered HTML contains decoupled products heading");
    assertTest(str_contains($renderedHtml, '720 €'), "Rendered HTML contains calculated savings");

    echo "\n-------------------------------------------------------------\n";
    echo "Results: $passed Passed, $failed Failed\n";
    echo "-------------------------------------------------------------\n";

    if ($failed > 0) {
        exit(1);
    }
}
