<?php

/**
 * View: Public/Marketing/google_verification
 * Google Site Verification Helper
 *
 * Architectural Role:
 * Site ownership confirmation endpoint rendering required Google Search Console verification meta strings.
 *
 * Layout Mode:
 * Standalone HTML verification file.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::googleVerification().
 *
 * Layout & Partial Dependencies:
 * - Standalone endpoint
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $verification_code     Google verification token
 */
?>
<!DOCTYPE html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAVDIN - Rezervačný Systém</title>
    <style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        line-height: 1.6;
        color: #333;
        max-width: 800px;
        margin: 0 auto;
        padding: 40px 20px;
    }

    h1 {
        color: #2563eb;
        font-size: 2.5rem;
        margin-bottom: 20px;
    }

    .header {
        text-align: center;
        margin-bottom: 40px;
    }

    .content {
        padding: 30px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }

    .footer {
        margin-top: 40px;
        text-align: center;
        font-size: 0.9rem;
        color: #64748b;
    }

    .footer a {
        color: #2563eb;
        text-decoration: none;
        margin: 0 10px;
    }

    .footer a:hover {
        text-decoration: underline;
    }
    </style>
</head>

<body>
    <div class="header">
        <h1>LAVDIN</h1>
        <p><strong>Komplexný rezervačný a riadiaci systém pre beauty a wellness segment.</strong></p>
    </div>

    <div class="content">
        <h2>O aplikácii LAVDIN</h2>
        <p>
            LAVDIN je softvérová platforma (SaaS) navrhnutá pre firmy, kliniky a profesionálov z rôznych oblastí.
            Naším cieľom je zjednodušiť správu rezervácií, zamestnancov a zákazníkov prostredníctvom moderného
            rozhrania.
        </p>

        <h3>Prečo vyžadujeme prístup k Vášmu Google Kalendáru?</h3>
        <p>
            LAVDIN ponúka voliteľnú integráciu s Google Kalendárom, ktorá umožňuje používateľom (administrátorom a
            zamestnancom)
            automaticky synchronizovať ich rezervácie priamo do ich osobného alebo firemného kalendára.
        </p>
        <p>
            Pre fungovanie tejto synchronizácie naša aplikácia vyžaduje prístup k čítaniu a zápisu udalostí vo vašom
            Google Kalendári.
            Tieto údaje využívame výhradne na účely zrkadlenia rezervácií z platformy LAVDIN a neposkytujeme ich žiadnym
            tretím stranám.
        </p>
    </div>

    <div class="footer">
        <p>&copy; <?= date('Y') ?> LAVDIN. Všetky práva vyhradené.</p>
        <p>
            <a href="https://www.lavdin.sk/privacy">Zásady ochrany osobných údajov</a> |
            <!-- UPDATE 1: label "Obchodné podmienky" now points to the canonical business terms document. -->
            <a href="https://www.lavdin.sk/legal/business">Obchodné podmienky</a>
        </p>
    </div>
</body>

</html>