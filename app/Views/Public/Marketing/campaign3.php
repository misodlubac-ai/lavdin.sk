<?php

/**
 * View: Public/Marketing/campaign3
 * Targeted Marketing Campaign 3 Landing Page
 *
 * Architectural Role:
 * Targeted promotional campaign page focusing on automated SMS reminders and client retention.
 *
 * Layout Mode:
 * Layout/master.php (with $is_google_campaign = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::campaign(3) via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $campaign_data         Campaign tracking metadata
 */
// Marketing Campaign 3: Vlastný web
if (file_exists(dirname(__DIR__) . '/shared_styles.php')) {
    include dirname(__DIR__) . '/shared_styles.php';
}

$armor ??= '';
?>

<div class="container-fluid py-0 px-0 lavdin-campaign lnd-marketing-campaign" id="marketing-campaign">
    <!-- Hero Section (Aligned with landing.php) -->
    <section class="custom-light-hero" id="web-hero" data-block="web-hero">
        <div class="hero-bg-shapes"></div>
        <div class="container pt-1 pt-lg-5 text-center text-lg-start position-relative z-index-2">
            <div class="row align-items-center">

                <!-- Left Column: Content & Interactive Elements -->
                <div
                    class="col-lg-7 pb-lg-4 text-center text-lg-start col-xl-6 position-relative z-index-2 mb-4 mb-lg-0">
                    <div class="lnd-badge reveal-up mb-3"><i class="fas fa-laptop-code me-2"></i> WEBY PRE VAŠE
                        PODNIKANIE</div>
                    <h1 class="lnd-anim lnd-fade-in-up hero-title">
                        Profesionálny <br class="d-none d-xl-block">
                        <span class="text-blue">vlastný web na mieru</span>
                    </h1>

                    <div
                        class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 py-2 px-3 rounded-pill fw-bold mb-3 d-inline-block">
                        <i class="fas fa-tag me-1"></i> Web od 150 € • Aj s rezervačným systémom za 0 €
                    </div>

                    <p class="subtitle-text lead lnd-anim lnd-fade-in-up lnd-delay-100 d-none d-md-block hero-desc mx-auto mx-lg-0"
                        style="max-width: 580px;">
                        Vytvoríme vám moderný a rýchly web, ktorý bude skvele vyzerať, fungovať a prinášať nových
                        zákazníkov. Na mieru vašim službám, značke aj cieľom.
                    </p>

                    <!-- Interactive Elements Group -->
                    <div class="interactive-group lnd-anim lnd-fade-in-up lnd-delay-200 mt-1 mt-lg-5 position-relative">

                        <!-- SEARCH BAR & TYPER -->
                        <?php
                        $c3_search_examples = [
                            'mojasluzba.lavdin.sk',
                            'barber-bratislava.lavdin.sk',
                            'masaze-tatry.lavdin.sk',
                            'fitness-kosice.lavdin.sk',
                            'fyzio-zilina.lavdin.sk',
                            'autoservis-trnava.lavdin.sk',
                        ]; ?>
                        <div class="search-and-chips mx-auto mx-lg-0 position-relative z-index-2"
                            style="max-width: 650px;">
                            <div class="lnd-search-trigger lnd-hs-bar-replacement" id="openSearchEngine" role="button"
                                tabindex="0" aria-haspopup="dialog" aria-controls="searchEngineModal"
                                aria-label="Ukážka webovej adresy – vlastná doména alebo subdoména">
                                <div class="trigger-inner">
                                    <i class="fas fa-globe text-primary"></i>
                                    <span aria-hidden="true" class="text-start"
                                        data-lnd-typer="<?= htmlspecialchars(json_encode($c3_search_examples, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="lnd-hs-typed"></span><span class="lnd-hs-placeholder">Ukážka webu:
                                            vaša-firma.lavdin.sk alebo vlastná doména...</span>
                                    </span>
                                </div>
                                <div class="trigger-hint">Webová adresa</div>
                            </div>
                        </div>

                        <!-- Mascot (Mobile Only) -->
                        <div class="hero-mascot-wrapper mx-auto d-lg-none" style="position: relative; z-index: -1;">
                            <img src="/assets/images/landing/vweb.png" class="img-fluid hero-mascot-img"
                                fetchpriority="high" decoding="async" alt="Lavdin - Vlastný web na mieru">
                        </div>

                        <div
                            class="buttons-group flex-column flex-sm-row justify-content-center justify-content-lg-start mt-4">
                            <a href="#web-ukazka-form" class="btn-lnd-primary text-decoration-none">
                                Chcem svoj web
                                <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="#web-v-dobe-ai" class="btn-lnd-outline">
                                Zistiť viac
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Category Chips -->
                    <div class="category-chips mt-3 mb-4 d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start"
                        style="position: relative; z-index: 2;">
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-palette text-primary me-1"></i> Moderný
                            dizajn</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-mobile-alt text-success me-1"></i> Responzívny
                            na mobil aj PC</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-shield-alt text-info me-1"></i> Dôveryhodnejšia
                            prezentácia</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-calendar-alt text-warning me-1"></i> Prepojenie
                            s rezerváciami</span>
                    </div>

                </div>

                <!-- Right Column: Mascot (Desktop Only) -->
                <div
                    class="col-lg-5 col-xl-6 text-center position-relative mt-2 mt-lg-0 d-none d-lg-block lnd-anim lnd-fade-in-left lnd-delay-200">
                    <div class="position-absolute top-50 start-50 translate-middle"
                        style="width: 120%; height: 120%; background: radial-gradient(circle, rgba(13,110,253,0.08) 0%, rgba(255,255,255,0) 70%); z-index: -1;">
                    </div>

                    <div class="mx-auto position-relative">
                        <img src="/assets/images/landing/vweb.png" class="img-fluid"
                            style="transform-origin: bottom center; filter: drop-shadow(0 25px 35px rgba(0,0,0,0.1));"
                            fetchpriority="high" decoding="async" alt="Lavdin - Vlastný web na mieru">
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Unified Features Block (Aligned with landing.php) -->
    <section class="lnd-section pb-0 pt-4" aria-labelledby="hero-features-title">
        <div class="container">
            <div class="cards-row hero-cards campaign-benefits-list">
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-300">
                    <div class="card-icon"><i class="fas fa-bolt"></i></div>
                    <div class="card-title">1. Bleskový štart</div>
                    <p class="card-desc">Web na vlastnej subdoméne je funkčný a online už pár minút po registrácii.</p>
                </div>
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-400">
                    <div class="card-icon"><i class="fas fa-shield-alt"></i></div>
                    <div class="card-title">2. Hosting a bezpečnosť</div>
                    <p class="card-desc">Rýchly SSD hosting, automatický SSL certifikát a technická správa sú v cene.
                    </p>
                </div>
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-500">
                    <div class="card-icon"><i class="fas fa-globe"></i></div>
                    <div class="card-title">3. Vlastná adresa</div>
                    <p class="card-desc">Vyberte si subdoménu alebo prepojte vlastnú .sk doménu bez programátora.</p>
                </div>
            </div>

            <div
                class="final-check lnd-anim lnd-fade-in-up lnd-delay-500 d-none d-lg-flex justify-content-center mt-4 mb-5 hero-check">
                <i class="far fa-check-circle"></i> Moderná webstránka, rýchly hosting a SSL certifikát <strong>na
                    jednom mieste.</strong>
            </div>
        </div>
    </section>

    <!-- UKÁŽKA WEBU NA MIERU (Harmónia dotyku) -->
    <section class="py-5" id="web-ukazka-v-praxi" data-block="web-ukazka-v-praxi">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-desktop me-2"></i> MODERNÝ DIZAJN V PRAXI</div>
                    <h2 class="lnd-h2 mb-4">Váš web, ktorý zaujme<br><span class="text-blue">na prvý pohľad</span></h2>
                    <p class="lead text-muted mb-4">
                        Pripravíme pre vás reprezentatívny web na mieru vašim službám. Ukážte svoju ponuku, recenzie,
                        kontakty a umožnite zákazníkom pohodlne si rezervovať termín priamo cez stránku.
                    </p>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="p-3 bg-light border rounded-3 h-100">
                                <div class="text-primary fs-4 mb-2"><i class="fas fa-calendar-alt"></i></div>
                                <h3 class="h6 fw-bold mb-1">Rezervácie</h3>
                                <p class="small text-muted mb-0">Online rezervácie a kalendár pre zákazníkov 24/7.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light border rounded-3 h-100">
                                <div class="text-primary fs-4 mb-2"><i class="fas fa-chart-bar"></i></div>
                                <h3 class="h6 fw-bold mb-1">Prehľad a štatistiky</h3>
                                <p class="small text-muted mb-0">Výkonnosť, tržby a návštevnosť prehľadne na jednom
                                    mieste.</p>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="#web-ukazka-form"
                            class="btn btn-primary px-4 py-2 rounded-pill shadow-sm fw-bold border-0 text-decoration-none">
                            Chcem svoj web <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 600px;"
                        src="/assets/images/kampan/k3-web-na-mieru.webp"
                        alt="Profesionálny web na mieru pre vašu firmu - Lavdin" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 1 — VLASTNÝ WEB V DOBE AI -->
    <section class="py-5 bg-light" id="web-v-dobe-ai" data-block="web-v-dobe-ai">
        <div class="container py-4">
            <div class="row g-5 align-items-center flex-row-reverse">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-robot me-2"></i> LAVDIN — VÁŠ BIZNIS NA JEDNOM
                        MIESTE</div>
                    <h2 class="lnd-h2 mb-4">Má vlastný web<br><span class="text-blue">zmysel aj v dobe AI?</span></h2>
                    <p class="lead text-muted mb-3">
                        Áno. AI nástroje čerpajú informácie priamo z webových stránok. Vlastný web preto nie je len
                        prezentáciou pre ľudí, ale aj zdrojom informácií pre AI.
                    </p>
                    <div class="p-3  border-start border-primary border-4 rounded-3 shadow-sm mb-4">
                        <div class="fw-bold text-primary mb-0">Ak chcete byť viditeľní, vlastný web je stále kľúčový.
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="p-3  border rounded-3 h-100 shadow-sm">
                                <div class="text-primary fs-5 mb-2"><i class="fas fa-eye"></i></div>
                                <h3 class="h6 fw-bold mb-1">Lepšia viditeľnosť</h3>
                                <p class="small text-muted mb-0">Zobrazíte sa vo vyhľadávaní aj v AI odpovediach.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3  border rounded-3 h-100 shadow-sm">
                                <div class="text-primary fs-5 mb-2"><i class="fas fa-shield-alt"></i></div>
                                <h3 class="h6 fw-bold mb-1">Väčšia dôveryhodnosť</h3>
                                <p class="small text-muted mb-0">Profesionálny web buduje dôveru a posilňuje vašu
                                    značku.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3  border rounded-3 h-100 shadow-sm">
                                <div class="text-primary fs-5 mb-2"><i class="fas fa-rocket"></i></div>
                                <h3 class="h6 fw-bold mb-1">Viac príležitostí</h3>
                                <p class="small text-muted mb-0">Získate nových zákazníkov, dopyty a viac možností
                                    rastu.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <!-- Second Image Asset: /assets/images/kampan/k3-web-v-dobe-ai.webp (Source: k3-web-v-dobe-ai.png) -->
                    <img class="img-fluid rounded-4 w-100" style="max-width: 600px;"
                        src="/assets/images/kampan/k3-web-v-dobe-ai.webp"
                        alt="Má vlastný web zmysel aj v dobe AI? - Lavdin" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 2 — MODERNÝ WEB A REZERVAČNÝ SYSTÉM -->
    <section class="py-5" id="web-a-rezervacie" data-block="web-a-rezervacie">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-layer-group me-2"></i> KOMPLETNÉ RIEŠENIE</div>
                    <h2 class="lnd-h2 mb-3">Moderný web a<br><span class="text-blue">rezervačný systém pre vašu
                            firmu</span></h2>
                    <div class="badge bg-light text-dark border p-2 px-3 rounded-pill fw-medium mb-4">
                        Web od 150 € • Platforma od 10 €/mes. • Rezervačný systém aj od 0 €
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="p-3 bg-light border rounded-3 h-100">
                                <div class="fw-bold text-primary mb-1">Rezervačný systém</div>
                                <div
                                    class="badge bg-success-subtle text-success border border-success-subtle rounded-pill mb-2">
                                    od 0 €</div>
                                <div class="small fw-semibold text-dark mb-2">Online objednávky bez chaosu</div>
                                <ul class="list-unstyled small text-muted mb-0">
                                    <li><i class="fas fa-check text-success me-1"></i> Rezervácie 24/7</li>
                                    <li><i class="fas fa-check text-success me-1"></i> Správa termínov</li>
                                    <li><i class="fas fa-check text-success me-1"></i> Pripomienky</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light border rounded-3 h-100">
                                <div class="fw-bold text-primary mb-1">Webová stránka</div>
                                <div
                                    class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill mb-2">
                                    150 € + 10 €/mes.</div>
                                <div class="small fw-semibold text-dark mb-2">Profesionálny web za férovú cenu</div>
                                <ul class="list-unstyled small text-muted mb-0">
                                    <li><i class="fas fa-check text-success me-1"></i> Moderný dizajn</li>
                                    <li><i class="fas fa-check text-success me-1"></i> Služby, kontakty, galéria</li>
                                    <li><i class="fas fa-check text-success me-1"></i> Mobilná verzia</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light border rounded-3 h-100">
                                <div class="fw-bold text-primary mb-1">Kompletné riešenie</div>
                                <div
                                    class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill mb-2">
                                    Všetko spolu</div>
                                <div class="small fw-semibold text-dark mb-2">Web + rezervácie na jednom mieste</div>
                                <ul class="list-unstyled small text-muted mb-0">
                                    <li><i class="fas fa-check text-success me-1"></i> Viac objednávok</li>
                                    <li><i class="fas fa-check text-success me-1"></i> Menej telefonátov</li>
                                    <li><i class="fas fa-check text-success me-1"></i> Lepší dojem pre firmu</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="#web-ukazka-form"
                            class="btn btn-primary px-4 py-2 rounded-pill shadow-sm fw-bold border-0 text-decoration-none">
                            Chcem ponuku <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                        <a href="#cennik" class="btn btn-outline-primary px-4 py-2 rounded-pill fw-medium">
                            Zistiť viac
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <!-- Third Image Asset: /assets/images/campaign/hero-3.png (Transparent background version) -->
                    <img class="img-fluid rounded-4 w-100" style="max-width: 520px;"
                        src="/assets/images/campaign/hero-3.png"
                        alt="Moderný web a rezervačný systém pre vašu firmu - Lavdin" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 3 — BEZPLATNÁ NEZÁVÄZNÁ UKÁŽKA -->
    <section class="py-5 bg-light" id="web-ukazka-form" data-block="web-ukazka-form">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-magic me-2"></i> VÁŠ WEB NA JEDNO MIESTO</div>
                    <h2 class="lnd-h2 mb-4">Získajte bezplatnú<br><span class="text-blue">nezáväznú ukážku</span> vášho
                        nového webu</h2>
                    <p class="lead text-muted mb-4">
                        Povedzte nám, aký web by ste chceli. Pripravíme pre vás prvú ukážku návrhu úplne zdarma,
                        nezáväzne a rýchlo. Uvidíte, ako môže vyzerať váš nový web, ešte predtým, ako sa rozhodnete.
                    </p>

                    <div class="d-flex flex-column gap-3 mb-4">
                        <div class="d-flex align-items-start gap-3 p-3  border rounded-3 shadow-sm">
                            <span class="badge bg-primary text-white rounded-pill px-3 py-2 fw-bold fs-6">01</span>
                            <div>
                                <div class="fw-bold text-dark">Poviete nám, čo sa vám páči</div>
                                <div class="small text-muted">Vyplňte krátky dopyt o vašom podnikaní, štýle a službách.
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3 p-3  border rounded-3 shadow-sm">
                            <span class="badge bg-primary text-white rounded-pill px-3 py-2 fw-bold fs-6">02</span>
                            <div>
                                <div class="fw-bold text-dark">Pripravíme nezáväzný návrh</div>
                                <div class="small text-muted">Vytvoríme prvú ukážku prispôsobenú vašim fotografiám a
                                    textom.</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3 p-3  border rounded-3 shadow-sm">
                            <span class="badge bg-primary text-white rounded-pill px-3 py-2 fw-bold fs-6">03</span>
                            <div>
                                <div class="fw-bold text-dark">Doladíme detaily a spustíme web</div>
                                <div class="small text-muted">Až keď budete s výsledkom spokojní, dohodneme finálnu
                                    integráciu.</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3  border-start border-primary border-4 rounded-3 shadow-sm">
                        <div class="small text-muted"><i class="fas fa-shield-alt text-success me-1"></i> Žiadne skryté
                            poplatky, nezáväzná žiadosť a rýchla odpoveď.</div>
                    </div>
                </div>

                <div class="col-lg-6 reveal-up">
                    <div class="card border-0 shadow rounded-4 p-4 p-md-5 ">
                        <h3 class="h5 fw-bold text-dark mb-4"><i
                                class="fas fa-envelope-open-text text-primary me-2"></i> Kontaktujte nás</h3>
                        <form id="campaignWebRequestForm" action="/api/marketing/lead" method="POST" novalidate>
                            <input type="hidden" name="csrf_token"
                                value="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
                            <input type="hidden" name="source" value="campaign3_web_ukazka">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted" for="c3-name">Meno a priezvisko
                                        *</label>
                                    <input type="text" id="c3-name" name="name" class="form-control rounded-3"
                                        placeholder="Ján Novák" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted" for="c3-email">E-mail *</label>
                                    <input type="email" id="c3-email" name="email" class="form-control rounded-3"
                                        placeholder="jan@firma.sk" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted" for="c3-phone">Telefón *</label>
                                    <input type="tel" id="c3-phone" name="phone" class="form-control rounded-3"
                                        placeholder="+421 903 123 456" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted" for="c3-has-web">Máte už web
                                        stránku?</label>
                                    <select id="c3-has-web" name="has_website" class="form-select rounded-3">
                                        <option value="no">Nie, potrebujem nový web</option>
                                        <option value="yes">Áno, mám existujúci web</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold text-muted" for="c3-web-url">Ak už máte web,
                                        uveďte jeho
                                        adresu</label>
                                    <input type="url" id="c3-web-url" name="website_url" class="form-control rounded-3"
                                        placeholder="https://www.vasweb.sk">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold text-muted" for="c3-desc">Stručne popíšte,
                                        aký web
                                        potrebujete *</label>
                                    <textarea id="c3-desc" name="message" class="form-control rounded-3" rows="3"
                                        maxlength="500"
                                        placeholder="Napíšte napr. typ podnikania, požiadavky, čo by mal web obsahovať, prípadne doplňujúce informácie..."
                                        required></textarea>
                                </div>
                                <div class="col-12 d-none" id="campaignWebRequestFeedback" aria-live="polite"></div>
                                <div class="col-12 mt-4">
                                    <button type="submit" id="campaignWebRequestSubmit"
                                        class="btn btn-primary w-100 rounded-pill py-3 fw-bold shadow-sm border-0">
                                        Odoslať požiadavku <i class="fas fa-arrow-right ms-2"></i>
                                    </button>
                                    <p class="small text-muted text-center mt-2 mb-0">Nezáväzná žiadosť. Ozveme sa vám
                                        čo najskôr.</p>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Target Audience Section -->
    <section class="lnd-section" id="web-prekoho" data-block="web-prekoho" aria-labelledby="web-prekoho-title">
        <div class="container">

            <div class="row align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-bullseye me-2"></i> PRE KOHO JE VHODNÝ</div>
                    <h2 class="lnd-h2 mb-4" id="web-prekoho-title">Pre každého, kto chce<br>vyzerať profesionálne.</h2>
                    <p class="lnd-subtitle mb-4">Lavdin webové riešenia sú ideálne pre podnikateľov, ktorí nemajú čas
                        učiť sa zložité systémy. Získate hotový web s moderným dizajnom.</p>

                    <div class="pre-koho-grid" role="list">
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="fas fa-cut"></i></div> Barberi
                        </div>
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="fas fa-spa"></i></div> Masáže
                        </div>
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="fas fa-magic"></i></div> Kozmetika
                        </div>
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="fas fa-dumbbell"></i></div> Fitness
                        </div>
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="fas fa-heartbeat"></i></div> Fyzio
                        </div>
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="fas fa-tools"></i></div> Servis
                        </div>
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="fas fa-graduation-cap"></i></div> Kurzy
                        </div>
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="fas fa-camera"></i></div> Foto & video
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 reveal-up mt-5 mt-lg-0">
                    <div class="lnd-side-hustle-box">
                        <div class="lnd-side-hustle-box-bg"></div>
                        <div class="lnd-side-hustle-box-icon"><i class="fas fa-laptop-code text-warning"></i></div>
                        <div class="lnd-side-hustle-box-title">Web, ktorý premení návštevníkov na klientov</div>
                        <p class="lnd-side-hustle-box-text">Až 80 % ľudí si pred prvou návštevou overí firmu online. S
                            moderným webom od Lavdinu získate profesionálny imidž, dôveru a nových zákazníkov.</p>
                    </div>

                    <div class="d-flex gap-3 flex-wrap lnd-stats-row">
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">5 min</div>
                            <div class="lnd-stat-chip-label">Spustenie</div>
                        </div>
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">100 %</div>
                            <div class="lnd-stat-chip-label">Responzívny</div>
                        </div>
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">od 0 €</div>
                            <div class="lnd-stat-chip-label">Rezervácie</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ PRICING ══════════════ -->
    <section id="cennik" class="lnd-section bg-body-tertiary" aria-labelledby="pricing-title">
        <div class="container position-relative z-1">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label text-uppercase text-muted fw-bold mb-2"
                    style="letter-spacing: 2px; font-size: 0.8rem;">Tvoje podnikanie, jednoduchšie</div>
                <h2 class="lnd-h2 display-5 fw-bold" id="pricing-title">Vyberte si balík pre svoj <span
                        class="text-primary">web</span></h2>
                <p class="lnd-subtitle mx-auto">Vyberte si úroveň webovej prezentácie, ktorá najlepšie vyhovuje vašim
                    potrebám.</p>
            </div>

            <div class="row g-4 align-items-stretch justify-content-center mb-5">
                <!-- FREE -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-3 p-4 position-relative reveal-up bg-body">
                        <h4 class="fw-bold mb-2">FREE</h4>
                        <div class="display-4 fw-bold mb-2">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('free')['price']) ?>€<span
                                class="fs-6 text-muted fw-normal">/mes</span>
                        </div>
                        <p class="text-muted small mb-4">Základná online vizitka zadarmo.</p>
                        <hr class="mb-4 opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Základná online
                                    vizitka</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Firemný profil vo
                                    vyhľadávači</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Online rezervačný
                                    systém</span></li>
                            <li class="mb-3 d-flex align-items-start text-muted opacity-50"><i
                                    class="fas fa-times me-2 mt-1"></i> <span>Bez vlastnej subdomény</span></li>
                        </ul>
                        <a href="<?= PANEL_URL ?>/register?role=company&plan=free"
                            class="btn btn-outline-primary rounded-pill py-2 fw-bold mt-auto w-100">Začať zadarmo</a>
                    </div>
                </div>

                <!-- STARTER -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-3 p-4 position-relative reveal-up bg-body">
                        <h4 class="fw-bold mb-2">STARTER</h4>
                        <div class="display-4 fw-bold mb-2">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('starter')['price']) ?>€<span
                                class="fs-6 text-muted fw-normal">/mes</span>
                        </div>
                        <p class="text-muted small mb-4">Vlastná subdoména a prezentácia.</p>
                        <hr class="mb-4 opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>100 rezervácií
                                    mesačne</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Vlastná webová
                                    subdoména</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>E-mail
                                    pripomienky</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>E-mail spätnej
                                    väzby</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>1 zamestnanec</span>
                            </li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Malá galéria</span>
                            </li>
                        </ul>
                        <a href="<?= PANEL_URL ?>/register?role=company&plan=starter"
                            class="btn btn-outline-primary rounded-pill py-2 fw-bold mt-auto w-100">Vybrať Starter</a>
                    </div>
                </div>

                <!-- PRO -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card h-100 border-0 rounded-3 p-4 position-relative reveal-up text-white bg-primary"
                        style="transform: scale(1.03); z-index: 2;">
                        <div class="text-center mb-3">
                            <span class="badge rounded-pill text-primary px-3 py-2 border shadow-sm bg-body"
                                style="font-size: 0.8rem;"><i class="fas fa-star me-1"></i> Najobľúbenejší</span>
                        </div>
                        <h4 class="fw-bold mb-2 text-center">PRO</h4>
                        <div class="display-4 fw-bold mb-2 text-center">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('pro')['price']) ?>€<span
                                class="fs-6 text-white-50 fw-normal">/mes</span>
                        </div>
                        <p class="text-white-50 small mb-4 text-center">Pre profesionálov s vlastným webom.</p>
                        <hr class="mb-4 opacity-25 border-white">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span>Vlastný web</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span>Neobmedzené rezervácie</span>
                            </li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span>Neobmedzený počet
                                    zamestnancov</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span>Veľká galéria</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span>Predaj produktov</span></li>
                        </ul>
                        <a href="<?= PANEL_URL ?>/register?role=company&plan=pro"
                            class="btn btn-light text-primary rounded-pill py-2 fw-bold mt-auto w-100 shadow">Vybrať
                            Pro</a>
                    </div>
                </div>

                <!-- ULTIMATE -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div
                        class="card h-100 border-0 shadow-sm rounded-3 p-4 position-relative reveal-up bg-warning-subtle border border-warning-subtle">
                        <h4 class="fw-bold mb-2"><i class="fas fa-crown text-warning me-2"></i>ULTIMATE</h4>
                        <div class="display-4 fw-bold mb-2 text-body">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('ultimate')['price']) ?>€<span
                                class="fs-6 text-muted fw-normal">/mes</span>
                        </div>
                        <p class="text-muted small mb-4">Vlastná doména a neobmedzené možnosti.</p>
                        <hr class="mb-4 border-warning opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Vlastná doména</span>
                            </li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Viac prevádzok</span>
                            </li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Neobmedzené
                                    rezervácie</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Neobmedzená
                                    galéria</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Najvyššia pozícia vo
                                    vyhľadávači</span></li>
                        </ul>
                        <a href="<?= PANEL_URL ?>/register?role=company&plan=ultimate"
                            class="btn btn-outline-warning text-body border-warning rounded-pill py-2 fw-bold mt-auto w-100">Vybrať
                            Ultimate</a>
                    </div>
                </div>
            </div>

            <!-- FULL COMPARISON TABLE -->
            <div class="text-center mt-5 mb-4 reveal-up">
                <button class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm" type="button"
                    data-bs-toggle="collapse" data-bs-target="#fullComparisonTable" aria-expanded="false"
                    aria-controls="fullComparisonTable">
                    <i class="fas fa-chart-bar me-2"></i> Porovnať plány <i class="fas fa-arrow-down ms-1"></i>
                </button>
                <div class="mt-2 text-muted small"><i class="fas fa-info-circle me-1"></i> Zobrazené sú len hlavné body
                    balíkov.<br>Kompletné porovnanie funkcií nájdete po kliknutí.</div>
            </div>

            <div class="collapse mt-4 reveal-up" id="fullComparisonTable">
                <div class="card border-0 shadow-sm rounded-3 overflow-hidden bg-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="min-width: 900px;">
                            <thead class="bg-body-tertiary">
                                <tr>
                                    <th class="py-4 px-4 border-0 fs-5">Funkcia</th>
                                    <th class="py-4 px-3 border-0 text-center bg-body" style="width: 18%;"><i
                                            class="fas fa-paper-plane text-muted me-2"></i><br>FREE<br><span
                                            class="badge bg-secondary text-white mt-2 fw-normal rounded-pill">Na
                                            vyskúšanie</span></th>
                                    <th class="py-4 px-3 border-0 text-center bg-body-tertiary" style="width: 18%;"><i
                                            class="fas fa-seedling text-primary me-2"></i><br>STARTER<br><span
                                            class="badge bg-primary bg-opacity-10 text-primary mt-2 fw-normal rounded-pill">Pre
                                            jednotlivca</span></th>
                                    <th class="py-4 px-3 border-0 text-center text-white bg-primary"
                                        style="width: 18%;">
                                        <div class="badge text-primary mb-2 rounded-pill shadow-sm bg-body">
                                            Najpopulárnejší</div><br><i
                                            class="fas fa-chart-line me-2"></i><br>PRO<br><span
                                            class="badge border border-white text-white mt-2 fw-normal rounded-pill">Pre
                                            rast</span>
                                    </th>
                                    <th class="py-4 px-3 border-0 text-center text-white bg-dark" style="width: 18%;">
                                        <div class="badge bg-warning text-body mb-2 rounded-pill shadow-sm">Pre
                                            náročných</div><br><i
                                            class="fas fa-crown text-warning me-2"></i><br>ULTIMATE<br><span
                                            class="badge border border-secondary text-secondary mt-2 fw-normal rounded-pill">Pre
                                            firmu</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $pricing_features = [
                                    ['Firemný profil vo vyhľadávači', 'fa-search', 'Áno', 'Áno', 'Áno', 'Áno'],
                                    ['Zobrazovanie služieb', 'fa-th-large', 'Áno', 'Áno', 'Áno', 'Áno'],
                                    ['Online rezervačný systém', 'fa-calendar-alt', 'Áno', 'Áno', 'Áno', 'Áno'],
                                    ['E-mail potvrdenia rezervácie', 'fa-envelope', 'Áno', 'Áno', 'Áno', 'Áno'],
                                    ['Rezervácie / mesiac', 'fa-users', '30', '100', 'Neobmedzené', 'Neobmedzené'],
                                    ['E-mail pripomienky', 'fa-bell', 'Nie', 'Áno', 'Áno', 'Áno'],
                                    ['E-mail spätnej väzby po rezervácii', 'fa-comment-alt', 'Nie', 'Áno', 'Áno', 'Áno'],
                                    ['Galéria', 'fa-image', 'Nie', 'Malá galéria', 'Veľká galéria', 'Neobmedzená galéria'],
                                    ['Zamestnanci', 'fa-user', '—', '1', 'Neobmedzené', 'Neobmedzené'],
                                    ['Individuálny kalendár zamestnancov', 'fa-calendar-day', 'Nie', 'Áno', 'Áno', 'Áno'],
                                    ['Vlastná webová subdoména', 'fa-globe', 'Nie', 'Áno', 'Áno', 'Áno'],
                                    ['Vlastný web', 'fa-laptop-code', 'Nie', 'Nie', 'Áno', 'Áno'],
                                    ['Počet prevádzok', 'fa-building', '1', '1', '1', 'Viac prevádzok'],
                                    ['Štatistiky', 'fa-chart-bar', 'Áno', 'Áno', 'Áno', 'Áno'],
                                    ['Hromadné udalosti / skupinové rezervácie', 'fa-users-cog', 'Nie', 'Áno', 'Áno', 'Áno'],
                                    ['Predaj produktov', 'fa-shopping-cart', 'Nie', 'Nie', 'Áno', 'Áno'],
                                    ['Pozícia vo vyhľadávači', 'fa-arrow-trend-up', 'Základná', 'Vyššia', 'Ešte vyššia', 'Najvyššia'],
                                    ['Vlastná doména', 'fa-link', 'Nie', 'Nie', 'Nie', 'Áno'],
                                ];

$render_val = function ($val) {
    if ($val === 'Áno') {
        return '<i class="fas fa-check-circle text-success fs-5"></i> <span class="d-none d-md-inline ms-1">Áno</span>';
    }
    if ($val === 'Nie') {
        return '<i class="fas fa-times-circle text-danger fs-5"></i> <span class="d-none d-md-inline text-muted ms-1">Nie</span>';
    }
    if ($val === '—') {
        return '<span class="text-muted fw-bold">—</span>';
    }
    return "<span class=\"fw-bold text-body\">$val</span>";
};

foreach ($pricing_features as $f):
    ?>
                                <tr>
                                    <td class="py-3 px-4 border-bottom"><i class="fas <?= $f[1] ?> text-muted me-3"
                                            style="width: 20px; text-align: center;"></i> <span
                                            class="fw-medium text-body"><?= $f[0] ?></span>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center bg-body">
                                        <?= $render_val($f[2]) ?>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center bg-body-tertiary">
                                        <?= $render_val($f[3]) ?>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center bg-primary-subtle">
                                        <?= $render_val($f[4]) ?>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center bg-body">
                                        <?= $render_val($f[5]) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div
                        class="bg-body-tertiary p-3 text-muted small d-flex align-items-center justify-content-between">
                        <div><i class="fas fa-info-circle me-2"></i> Neobmedzená galéria = marketingové označenie,
                            technicky môže byť chránená fair-use limitmi.</div>
                        <div><i class="fas fa-shield-alt me-2"></i> Všetky balíky zahŕňajú bezplatné vyskúšanie.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="py-5" id="faq" data-block="faq">
        <div class="container py-4">
            <div class="text-center mb-5 reveal-up">
                <h2 class="lnd-h2">Často kladené otázky</h2>
            </div>
            <div class="row justify-content-center reveal-up">
                <div class="col-lg-8">
                    <div class="d-flex flex-column gap-3">
                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Ako funguje bezplatná nezáväzná ukážka nového webu?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Vyplníte krátky formulár s vašimi predstavami. My pre vás pripravíme prvú ukážku dizajnu
                                úplne zdarma a nezáväzne. Až potom sa rozhodnete, či chcete web spustiť.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Je súčasťou webu aj online rezervačný systém?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Áno. Váš nový web je priamo prepojený s rezervačným systémom Lavdin, vďaka čomu si
                                zákazníci môžu okamžite vybrať službu a termín priamo na vašej stránke.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Môžem použiť vlastnú .sk doménu?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Áno. V balíku Ultimate si môžete prepojiť vlastnú doménu (napr. vasafirma.sk). V
                                balíkoch Starter a Pro máte k dispozícii okamžitú vlastnú subdoménu s SSL certifikátom
                                zadarmo.
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>