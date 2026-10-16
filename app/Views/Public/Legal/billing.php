<?php

/**
 * View: Public/Legal/billing
 * Legal Terms of Billing & Subscriptions
 *
 * Architectural Role:
 * Platform billing policy document explaining recurring subscriptions, trial periods, payment methods, and refund terms.
 *
 * Layout Mode:
 * Layout/master.php (with $is_gdpr_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\LegalController::billing() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $page_title            Document page title
 */
?>
<!-- ══════ DOC HERO ══════ -->
<div class="lnd-doc-hero">
    <div class="lnd-doc-hero-grid" aria-hidden="true"></div>
    <div class="container">
        <div class="lnd-doc-hero-content reveal-up">
            <div class="lnd-doc-hero-icon" aria-hidden="true"><i class="fas fa-file-invoice-dollar"></i></div>
            <div class="lnd-doc-hero-label"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i> Fakturácia
            </div>
            <h1 class="lnd-doc-hero-title">Fakturačná politika</h1>
        </div>
    </div>
</div>
<!-- ══════ DOC CARD ══════ -->
<div class="lnd-doc-wrap">
    <div class="container">
        <div class="lnd-doc-card reveal-up active">
            <div class="lnd-doc-badge"><i class="fas fa-file-invoice-dollar"></i> Fakturácia</div>
            <h2 class="lnd-doc-title">Fakturačná politika</h2>

            <div class="lnd-doc-content mt-4">
                <p>V Lavdine sa snažíme o maximálnu transparentnosť a prehľadnosť poplatkov za naše služby pre
                    podnikateľov a poskytovateľov služieb (ďalej len „Poskytovatelia“). Táto Obchodná a fakturačná politika podrobne
                    opisuje spôsob platieb, fakturácie a správy predplatného.</p>

                <h3 class="lnd-doc-heading">1. Modely predplatného a fakturačné obdobie</h3>
                <p>Platforma Lavdin funguje na báze softvéru ako služby (SaaS). Prístup k platforme je
                    spoplatnený na základe zvoleného balíka (napr. Základný, Prémiový, Enterprise). Predplatné sa
                    uhrádza vopred na pravidelnej <strong>mesačnej alebo ročnej báze</strong>. Ročné predplatné zvyčajne
                    zahŕňa cenové zvýhodnenie. Fakturačné obdobie začína dňom úspešného zaplatenia prvého poplatku.</p>

                <h3 class="lnd-doc-heading">2. Automatické obnovenie a Platobné metódy</h3>
                <p>Z dôvodu zabezpečenia nepretržitého chodu vášho podnikania sa predplatné <strong>automaticky
                        obnovuje</strong> na konci každého fakturačného cyklu. Akceptujeme bezpečné online platby
                    prostredníctvom kreditných a debetných kariet (Visa, Mastercard, Maestro) a moderných digitálnych
                    peňaženiek (Apple Pay, Google Pay). Vaše platobné údaje neskladujeme na našich serveroch – sú
                    spracovávané výhradne certifikovanou a bezpečnou platobnou bránou na úrovni štandardu PCI-DSS.</p>

                <h3 class="lnd-doc-heading">3. Prechody medzi balíkmi (Upgrade / Downgrade)</h3>
                <p>Váš aktuálny plán predplatného môžete kedykoľvek zmeniť v nastaveniach fakturácie vo vašom konte:</p>
                <ul>
                    <li><strong>Pri prechode na vyšší balík (Upgrade):</strong> Zmena je okamžitá a získate okamžitý
                        prístup k novým funkciám. Cenový rozdiel za zostávajúcu časť fakturačného obdobia vám bude
                        adekvátne naúčtovaný.</li>
                    <li><strong>Pri prechode na nižší balík (Downgrade):</strong> Zmena sa prejaví až od nasledujúceho
                        fakturačného obdobia. Za aktuálne bežiace obdobie sa peniaze nevracajú.</li>
                </ul>

                <h3 class="lnd-doc-heading">4. Zrušenie predplatného a Storno podmienky</h3>
                <p>Predplatné môžete zrušiť kedykoľvek pred koncom aktuálneho predplateného obdobia. Po zrušení nebudú
                    nasledovať ďalšie poplatky a prístup k prémiovým funkciám vám zostane zachovaný do konca už
                    zaplateného obdobia. Lavdin neposkytuje <strong>žiadne pomerné refundácie</strong> za nevyužité
                    obdobie po zaplatení a aktivácii služby.</p>

                <h3 class="lnd-doc-heading">5. Zlyhanie platby a Pozastavenie účtu</h3>
                <p>Ak automatická obnova platby zlyhá (napríklad z dôvodu exspirovanej karty alebo nedostatku
                    prostriedkov), systém sa pokúsi platbu zopakovať počas nasledujúcich dní a budeme vás o tom
                    informovať e-mailom. Ak po stanovenom období „Grace period“ (zvyčajne 7 dní) nebude platba úspešná,
                    vyhradzujeme si právo obmedziť alebo dočasne pozastaviť váš prístup k prémiovým funkciám Platformy.
                </p>

                <h3 class="lnd-doc-heading">6. Dane a vystavovanie faktúr</h3>
                <p>Všetky uvedené ceny za predplatné pre firemných zákazníkov (Poskytovateľov) sú bez DPH, ak nie je výslovne
                    uvedené inak. Sme platcami DPH a všetky príslušné dane sú riadne vyčíslené na elektronickej faktúre
                    v súlade s platnou legislatívou Slovenskej republiky. Faktúra (daňový doklad) je automaticky
                    vygenerovaná po každej úspešnej platbe a odoslaná na e-mailovú adresu správcu účtu. Archív faktúr je
                    zároveň k dispozícii priamo v administračnom rozhraní.</p>
            </div>

            <div class="lnd-doc-footer">
                <a href="/" class="lnd-btn-primary">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Späť na domov
                </a>
                <span class="lnd-doc-footer-note"><i class="fas fa-calendar-alt me-1"></i> Platné od 1.1.2025</span>
            </div>
        </div>
    </div>
</div>