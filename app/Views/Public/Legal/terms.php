<?php

/**
 * View: Public/Legal/terms
 * Platform Terms of Service Agreement
 *
 * Architectural Role:
 * Comprehensive platform terms of service defining user obligations, merchant contracts, platform responsibilities, and dispute terms.
 *
 * Layout Mode:
 * Layout/master.php (with $is_gdpr_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\LegalController::terms() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $page_title            Terms page title
 */
?>

<!-- ══════ DOC HERO ══════ -->
<div class="lnd-doc-hero">
    <div class="lnd-doc-hero-grid" aria-hidden="true"></div>
    <div class="container">
        <div class="lnd-doc-hero-content reveal-up">
            <div class="lnd-doc-hero-icon" aria-hidden="true"><i class="fas fa-file-contract"></i></div>
            <div class="lnd-doc-hero-label"><i class="fas fa-file-contract" aria-hidden="true"></i> Právne dokumenty
            </div>
            <h1 class="lnd-doc-hero-title">Podmienky služby</h1>
        </div>
    </div>
</div>

<!-- ══════ DOC CARD ══════ -->
<div class="lnd-doc-wrap">
    <div class="container">
        <div class="lnd-doc-card reveal-up active">
            <div class="lnd-doc-badge"><i class="fas fa-file-contract"></i> Podmienky používania</div>
            <h2 class="lnd-doc-title">Podmienky služby</h2>

            <div class="lnd-doc-content mt-4">
                <p>Tieto Všeobecné obchodné podmienky (ďalej len „Podmienky“) upravujú práva a povinnosti pri používaní
                    rezervačnej a manažérskej platformy Lavdin (ďalej len „Platforma“ alebo „Služba“). Používaním našej
                    Platformy vyjadrujete bezvýhradný súhlas s týmito Podmienkami.</p>

                <h3 class="lnd-doc-heading">1. Popis služby Lavdin</h3>
                <p>Lavdin je softvér ako služba (SaaS) poskytujúca komplexné riešenie pre poskytovateľov služieb
                    v rôznych odvetviach – vrátane beauty, wellness, zdravia, fitness, vzdelávania a ďalších oblastí
                    (ďalej len „Poskytovatelia"). Platforma umožňuje
                    Poskytovateľom prijímať online rezervácie, spravovať klientov, kalendáre a zamestnancov. Pre
                    koncových zákazníkov (ďalej len „Zákazníci") Platforma slúži ako nástroj na pohodlné vyhľadávanie a
                    rezervovanie termínov.</p>

                <h3 class="lnd-doc-heading">2. Registrácia a používateľský účet</h3>
                <p>Pre plnohodnotné využívanie Služby je potrebná registrácia. Pri registrácii ste povinní uvádzať
                    pravdivé, aktuálne a presné údaje. Ste výhradne zodpovední za udržiavanie dôvernosti vašich
                    prihlasovacích údajov a za všetky aktivity, ktoré sa pod vaším účtom uskutočnia. V prípade
                    podozrenia na zneužitie účtu nás bezodkladne kontaktujte.</p>

                <h3 class="lnd-doc-heading">3. Práva a povinnosti Poskytovateľov (Salónov)</h3>
                <p>Poskytovatelia nesú plnú zodpovednosť za služby, ktoré ponúkajú Zákazníkom prostredníctvom našej
                    Platformy. Zaväzujú sa udržiavať aktuálne informácie o svojich službách, cenníkoch a otváracích
                    hodinách. Platforma Lavdin nenesie žiadnu zodpovednosť za kvalitu, bezpečnosť alebo legálnosť
                    služieb poskytovaných prevádzkami koncovým Zákazníkom.</p>

                <h3 class="lnd-doc-heading">4. Práva a povinnosti Zákazníkov</h3>
                <p>Zákazníci sa zaväzujú využívať rezervačný systém zodpovedne a termíny rezervovať len v prípade
                    skutočného záujmu o službu. V prípade nemožnosti dostaviť sa na termín sú povinní rezerváciu včas
                    zrušiť v súlade s podmienkami konkrétnej prevádzky. Opakované neospravedlnené nedostavenie sa na
                    termín môže viesť k zablokovaniu používateľského účtu.</p>

                <h3 class="lnd-doc-heading">5. Duševné vlastníctvo</h3>
                <p>Všetok obsah, dizajn, softvérový kód, logá a grafika Platformy sú chránené autorským právom a sú
                    výhradným vlastníctvom prevádzkovateľa Služby Lavdin. Kopírovanie, úprava alebo distribúcia
                    akejkoľvek časti Platformy bez nášho predchádzajúceho písomného súhlasu je prísne zakázaná.</p>

                <h3 class="lnd-doc-heading">6. Obmedzenie zodpovednosti</h3>
                <p>Služba je poskytovaná „tak, ako je“ (as is) a „ako je dostupná“ (as available). Nezaručujeme
                    nepretržitú, neprerušenú a bezchybnú prevádzku Platformy, aj keď vyvíjame maximálne úsilie na
                    zabezpečenie vysokej dostupnosti. Lavdin nezodpovedá za žiadne priame, nepriame, náhodné alebo
                    následné škody, stratu zisku alebo dát vzniknuté v súvislosti s používaním našej Platformy, ani za
                    spory vzniknuté priamo medzi Poskytovateľom a Zákazníkom.</p>

                <h3 class="lnd-doc-heading">7. Záverečné ustanovenia a zmeny podmienok</h3>
                <p>Vyhradzujeme si právo kedykoľvek jednostranne meniť alebo upravovať tieto Podmienky. O významných
                    zmenách vás budeme informovať prostredníctvom e-mailu alebo upozornením priamo v systéme.
                    Pokračovaním v používaní Služby po nadobudnutí účinnosti zmien vyjadrujete s novými Podmienkami
                    súhlas.</p>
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