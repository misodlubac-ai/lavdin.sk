<?php

/**
 * View: Public/Legal/privacy
 * GDPR Privacy Policy Statement
 *
 * Architectural Role:
 * Official platform GDPR privacy policy detailing personal data collection, processing purposes, cookies, and user rights.
 *
 * Layout Mode:
 * Layout/master.php (with $is_gdpr_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\LegalController::privacy() via View::renderPage().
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
            <div class="lnd-doc-hero-icon" aria-hidden="true"><i class="fas fa-shield-alt"></i></div>
            <div class="lnd-doc-hero-label"><i class="fas fa-shield-alt" aria-hidden="true"></i> Ochrana súkromia</div>
            <h1 class="lnd-doc-hero-title">Zásady ochrany osobných údajov</h1>
        </div>
    </div>
</div>

<!-- ══════ DOC CARD ══════ -->
<div class="lnd-doc-wrap">
    <div class="container">
        <div class="lnd-doc-card reveal-up active">
            <div class="lnd-doc-badge"><i class="fas fa-shield-alt"></i> GDPR &amp; Súkromie</div>
            <h2 class="lnd-doc-title">Zásady ochrany osobných údajov</h2>

            <div class="lnd-doc-content mt-4">
                <p>Vaše súkromie berieme vážne. Tieto Zásady ochrany osobných údajov vysvetľujú, ako zhromažďujeme,
                    používame, zdieľame a chránime vaše osobné údaje v súlade s Nariadením Európskeho parlamentu a Rady
                    (EÚ) 2016/679 (GDPR) a príslušnými zákonmi Slovenskej republiky.</p>

                <h3 class="lnd-doc-heading">1. Aké údaje zhromažďujeme</h3>
                <p>Pri používaní našej platformy spracúvame nasledujúce kategórie osobných údajov:</p>
                <ul>
                    <li><strong>Identifikačné a kontaktné údaje:</strong> Meno, priezvisko, e-mailová adresa, telefónne
                        číslo.</li>
                    <li><strong>Fakturačné údaje (pre Poskytovateľov):</strong> Názov spoločnosti, IČO, DIČ, IČ DPH, adresa
                        sídla, platobné informácie.</li>
                    <li><strong>Údaje o rezerváciách:</strong> História vašich rezervácií, preferencie služieb,
                        hodnotenia a recenzie.</li>
                    <li><strong>Technické údaje:</strong> IP adresa, typ prehliadača, údaje o zariadení a logy aktivity
                        na vylepšenie bezpečnosti a výkonu Služby.</li>
                </ul>

                <h3 class="lnd-doc-heading">2. Účel spracúvania a právny základ</h3>
                <p>Vaše osobné údaje spracúvame najmä na nasledujúce účely:</p>
                <ul>
                    <li><strong>Poskytovanie Služby (Plnenie zmluvy):</strong> Vytvorenie a správa účtu,
                        sprostredkovanie rezervácií medzi zákazníkmi a Poskytovateľmi, spracovanie platieb.</li>
                    <li><strong>Zlepšovanie služieb (Oprávnený záujem):</strong> Analýza používania platformy,
                        odstraňovanie technických chýb a zvyšovanie bezpečnosti systému.</li>
                    <li><strong>Marketing (Súhlas alebo Oprávnený záujem):</strong> Zasielanie systémových notifikácií a
                        noviniek. Z odberu marketingových správ sa môžete kedykoľvek odhlásiť.</li>
                </ul>

                <h3 class="lnd-doc-heading">3. Zdieľanie údajov s tretími stranami</h3>
                <p>Vaše osobné údaje nepredávame. Údaje zdieľame výlučne v nevyhnutnom rozsahu s našimi dôveryhodnými
                    partnermi (sprostredkovateľmi), ako sú poskytovatelia cloudového hostingu, poskytovatelia platobných
                    brán (napr. Stripe) a poskytovatelia e-mailových služieb. Zákaznícke dáta sú taktiež zdieľané s
                    konkrétnym Poskytovateľom, u ktorého si zákazník vytvorí rezerváciu, avšak výlučne za účelom poskytnutia
                    dohodnutej služby.</p>

                <h3 class="lnd-doc-heading">4. Doba uchovávania údajov</h3>
                <p>Osobné údaje uchovávame len po dobu nevyhnutnú na dosiahnutie účelu, na ktorý boli zhromaždené, alebo
                    po dobu vyžadovanú platnými právnymi predpismi (napr. účtovné a daňové predpisy vyžadujú uchovávanie
                    faktúr po dobu 10 rokov). Po uplynutí tejto doby sú údaje bezpečne vymazané alebo anonymizované.</p>

                <h3 class="lnd-doc-heading">5. Vaše práva (GDPR)</h3>
                <p>Ako dotknutá osoba máte právo požadovať:</p>
                <ul>
                    <li><strong>Prístup</strong> k vašim osobným údajom a informáciám o ich spracúvaní.</li>
                    <li><strong>Opravu</strong> nepresných alebo neaktuálnych údajov.</li>
                    <li><strong>Vymazanie</strong> ("právo na zabudnutie"), ak už údaje nie sú potrebné pre účely
                        spracúvania.</li>
                    <li><strong>Obmedzenie spracúvania</strong> a <strong>Prenosnosť údajov</strong>.</li>
                    <li><strong>Namietať</strong> proti spracúvaniu na základe oprávneného záujmu.</li>
                </ul>

                <h3 class="lnd-doc-heading">6. Cookies a sledovacie technológie</h3>
                <p>Platforma Lavdin využíva súbory cookies na zabezpečenie základného fungovania systému (technické
                    cookies), udržanie prihlásenia používateľa a analytické účely. Pri prvej návšteve platformy máte
                    možnosť nastaviť si preferencie používania nepovinných cookies.</p>
            </div>

            <div class="lnd-doc-footer">
                <a href="/" class="lnd-btn-primary">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Späť na domov
                </a>
                <span class="lnd-doc-footer-note"><i class="fas fa-calendar-alt me-1"></i> Platné od 1.1.2025 ·
                    GDPR</span>
            </div>
        </div>
    </div>
</div>