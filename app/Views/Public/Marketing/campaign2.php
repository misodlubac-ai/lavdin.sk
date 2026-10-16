<?php

/**
 * View: Public/Marketing/campaign2
 * Targeted Marketing Campaign 2 Landing Page
 *
 * Architectural Role:
 * Targeted promotional campaign page focusing on salon digital presence and online booking advantages.
 *
 * Layout Mode:
 * Layout/master.php (with $is_google_campaign = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::campaign(2) via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $campaign_data         Campaign tracking metadata
 */
// Marketing Campaign 2: Rezervačný systém
if (file_exists(dirname(__DIR__) . '/shared_styles.php')) {
    include dirname(__DIR__) . '/shared_styles.php';
}

$armor ??= '';
?>

<style <?= $armor ?? ''; ?>>
@media (max-width: 768px) {

    #rezervacie-zacnite .bottom-image-overlay,
    #rezervacie-zacnite .image-text-overlay,
    .campaign-bottom-text-overlay {
        display: none !important;
    }
}
</style>
<div class="container-fluid py-0 px-0 lavdin-campaign lnd-marketing-campaign" id="marketing-campaign">
    <!-- Hero Section (Aligned with landing.php) -->
    <section class="custom-light-hero" id="rezervacie-hero" data-block="rezervacie-hero">
        <div class="hero-bg-shapes"></div>
        <div class="container pt-1 pt-lg-5 text-center text-lg-start position-relative z-index-2">
            <div class="row align-items-center">

                <!-- Left Column: Content & Interactive Elements -->
                <div
                    class="col-lg-7 pb-lg-4 text-center text-lg-start col-xl-6 position-relative z-index-2 mb-4 mb-lg-0">
                    <div class="lnd-badge reveal-up mb-3"><i class="fas fa-calendar-check me-2"></i> REZERVAČNÝ SYSTÉM
                        PRE VAŠE PODNIKANIE</div>
                    <h1 class="lnd-anim lnd-fade-in-up hero-title">
                        Viac rezervácií<br>
                        <span class="text-blue"> Menej starostí</span>
                    </h1>

                    <p class="subtitle-text lead lnd-anim lnd-fade-in-up lnd-delay-100 d-none d-md-block hero-desc mx-auto mx-lg-0"
                        style="max-width: 580px;">
                        Moderný rezervačný systém, ktorý vám šetrí čas, udržiava poriadok v termínoch a prináša nových
                        zákazníkov 24/7.
                    </p>



                    <!-- Mascot (Mobile Only) -->
                    <div class="hero-mascot-wrapper mx-auto d-lg-none"
                        style="position: relative; z-index: 1; width: min(100%, 340px); max-width: 340px; margin: 1rem auto 1.5rem auto; display: flex; justify-content: center; align-items: center;">
                        <img src="/assets/images/campaign/hero-3.webp" class="img-fluid hero-mascot-img"
                            style="width: 100%; max-width: 320px; height: auto;" fetchpriority="high" decoding="async"
                            alt="Lavdin - Rezervačný systém pre moderného podnikateľa">
                    </div>

                    <div
                        class="buttons-group flex-column flex-sm-row justify-content-center justify-content-lg-start mt-4">
                        <a href="/register?role=company" class="btn-lnd-primary">
                            Začni od 0 € <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="#rezervacie-blok1" class="btn-lnd-outline">
                            Zistiť viac
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <!-- Category Chips -->
                    <div class="category-chips mt-3 mb-4 d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start"
                        style="position: relative; z-index: 2;">
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-clock text-primary me-1"></i> Rezervácie
                            24/7</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-bell text-warning me-1"></i> SMS & E-mail
                            pripomienky</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-calendar-check text-success me-1"></i> Prehľadný
                            kalendár</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-gift text-info me-1"></i> Štart od 0 €</span>
                    </div>

                </div>

                <!-- Right Column: Mascot (Desktop Only) -->
                <div class="col-lg-5 col-xl-6 text-center position-relative mt-2 mt-lg-0 d-none d-lg-block 
                lnd-anim lnd-fade-in-left lnd-delay-200 lnd-anim-visible">

                    <div class="position-absolute top-50 start-50 
                    translate-middle" style="height: 120%; background: radial-gradient(circle, rgba(13,110,253,0.08) 0%, 
                        rgba(255,255,255,0) 70%); z-index: -1;">
                    </div>

                    <div class="mx-auto position-relative">
                        <img src="/assets/images/campaign/hero-3.webp" class="img-fluid" style="transform-origin: 
                                bottom center; filter: drop-shadow(0 25px 35px rgba(0,0,0,0.1));" fetchpriority="high"
                            decoding="async" alt="Lavdin - Je čas pridať sa do vyhľadávača">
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
                    <div class="card-icon"><i class="fas fa-clock"></i></div>
                    <div class="card-title">1. Rezervácie 24/7</div>
                    <p class="card-desc">Rezervácie, kalendár termínov a správa zákazníkov nonstop bez telefonátov.</p>
                </div>
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-400">
                    <div class="card-icon"><i class="fas fa-bell"></i></div>
                    <div class="card-title">2. Automatické pripomienky</div>
                    <p class="card-desc">Pripomienky termínov rapídne znižujú počet zmeškaných rezervácií.</p>
                </div>
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-500">
                    <div class="card-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="card-title">3. Prehľadný kalendár</div>
                    <p class="card-desc">Náš systém vám ušetrí čas a pomáha zarábať viac peňazí každý mesiac.</p>
                </div>
            </div>

            <div
                class="final-check lnd-anim lnd-fade-in-up lnd-delay-500 d-none d-lg-flex justify-content-center mt-4 mb-5 hero-check">
                <i class="far fa-check-circle"></i> Kalendár, klienti a online rezervácie <strong>na jednom
                    mieste.</strong>
            </div>
        </div>
    </section>

    <!-- BLOK 1 — PRE MODERNÉHO PODNIKATEĽA -->
    <section class="py-5" id="rezervacie-blok1" data-block="rezervacie-blok1">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-briefcase me-2"></i> PRE MODERNÉHO PODNIKATEĽA
                    </div>
                    <h2 class="lnd-h2 mb-4">Rezervačný systém pre<br><span class="text-blue">moderného
                            podnikateľa</span></h2>
                    <p class="lead text-muted mb-3">
                        Rezervácie, kalendár termínov a správa zákazníkov sú samozrejmosťou.
                    </p>
                    <p class="fs-5 text-dark fw-medium mb-4">
                        Náš systém vám ušetrí čas a pomáha zarábať viac peňazí.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="/register?role=company"
                            class="btn btn-primary px-4 py-2 rounded-pill shadow-sm fw-bold border-0">
                            Začať zadarmo <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center d-flex justify-content-center align-items-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 640px; margin: 0 auto;"
                        src="/assets/images/kampan/k2-sprava-prevadzok.webp"
                        alt="Rezervačný systém a správa prevádzky pre moderného podnikateľa - Lavdin" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 2 — GALÉRIA -->
    <section class="py-5 bg-light" id="rezervacie-galeria" data-block="rezervacie-galeria">
        <div class="container py-4">
            <div class="row g-5 align-items-center flex-row-reverse">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-images me-2"></i> PREZENTÁCIA PRÁCE</div>
                    <h2 class="lnd-h2 mb-4">Ukážte svoju prácu<br><span class="text-blue">cez galériu</span></h2>
                    <p class="lead text-muted mb-4">
                        Fotky vašej práce, priestory a služieb pomáhajú zaujať na prvý pohľad. Galéria dodá vášmu
                        profilu viac dôvery a lepšiu prezentáciu.
                    </p>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-4 fw-medium text-dark">
                        <li><i class="fas fa-check-circle text-success me-2"></i> Ukážka vašej skutočnej práce pred
                            objednávkou</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i> Predstavenie čistého a príjemného
                            prostredia</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i> Zákazníci si vyberajú istejšie a
                            rýchlejšie</li>
                    </ul>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 580px;"
                        src="/assets/images/campaign/galeria.png" alt="Ukážte svoju prácu cez galériu - Lavdin"
                        loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 3 — ŠTATISTIKY -->
    <section class="py-5" id="rezervacie-statistiky" data-block="rezervacie-statistiky">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-chart-line me-2"></i> PREHĽAD VÝKONU</div>
                    <h2 class="lnd-h2 mb-4">Štatistiky a<br><span class="text-blue">prehľad výkonu</span></h2>
                    <p class="lead text-muted mb-4">
                        Sledujte rezervácie, tržby a aktivitu zákazníkov na jednom mieste. Jasné štatistiky vám pomôžu
                        lepšie rozumieť rastu vašej prevádzky.
                    </p>
                    <div class="d-flex gap-4 mb-4">
                        <div class="p-3 bg-light border rounded-3 text-center flex-fill">
                            <div class="text-uppercase fw-bold text-primary small">VIAC KONTROLY</div>
                            <div class="fs-4 fw-bold text-dark mt-1">Prehľad 24/7</div>
                        </div>
                        <div class="p-3 bg-light border rounded-3 text-center flex-fill">
                            <div class="text-uppercase fw-bold text-success small">VÄČŠÍ RAST</div>
                            <div class="fs-4 fw-bold text-dark mt-1">+ Tržby</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 580px;"
                        src="/assets/images/campaign/stats.png" alt="Štatistiky a prehľad výkonu - Lavdin"
                        loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 4 — HROMADNÉ PODUJATIA & PHONE RESERVATION -->
    <section class="py-5 bg-light" id="rezervacie-podujatia" data-block="rezervacie-podujatia">
        <div class="container py-4">
            <div class="row g-5 align-items-center flex-row-reverse">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-users-cog me-2"></i> SKUPINOVÉ PODUJATIE</div>
                    <h2 class="lnd-h2 mb-4">Hromadné<br><span class="text-blue">podujatia</span></h2>
                    <p class="lead text-muted mb-3">
                        Organizujte kurzy, workshopy, školenia a ďalšie podujatia. Predávajte vstupenky, spravujte
                        kapacitu a sledujte rezervácie na jednom mieste.
                    </p>
                    <div class="p-3  border-start border-primary border-4 rounded-3 shadow-sm mb-4">
                        <div class="fw-bold text-primary mb-1">Dobrá energia spája ľudí.</div>
                        <div class="small text-muted">Jednoduchá registrácia účastníkov a správa voľných miest.</div>


                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <div class="row g-3 justify-content-center">
                        <div class="col-12">
                            <img class="img-fluid rounded-4 w-100 mb-3" style="max-width: 520px;"
                                src="/assets/images/campaign/yoga.png"
                                alt="Hromadné podujatia, kurzy a workshopy - Lavdin" loading="lazy">
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 5 — EMAILOVÉ UPOZORNENIA -->
    <section class="py-5" id="rezervacie-upozornenia" data-block="rezervacie-upozornenia">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-envelope-open-text me-2"></i> AUTOMATICKÉ
                        SPRÁVY</div>
                    <h2 class="lnd-h2 mb-4">Upozornenia<br><span class="text-blue">emailom</span></h2>
                    <p class="lead text-muted mb-4">
                        Vaši zákazníci dostanú automatické pripomienky termínov emailom. Menej zmeškaných rezervácií a
                        viac spokojných zákazníkov.
                    </p>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-4 fw-medium text-dark">
                        <li><i class="fas fa-check-circle text-success me-2"></i> Okamžité potvrdenie rezervácie po
                            odoslaní</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i> Pripomienka pred termínom znižuje
                            výpadky až o 70 %</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i> Zákazník má kedykoľvek k dispozícii
                            detail rezervácie</li>
                    </ul>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 480px;"
                        src="/assets/images/kampan/email.webp"
                        alt="Upozornenia emailom a automatické pripomienky termínov - Lavdin" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 6 — ONLINE PLATBY -->
    <section class="py-5 bg-light" id="rezervacie-platby" data-block="rezervacie-platby">
        <div class="container py-4">
            <div class="row g-5 align-items-center flex-row-reverse">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fab fa-stripe me-2"></i> BEZPEČNÉ PLATBY</div>
                    <h2 class="lnd-h2 mb-4">Online platby<br><span class="text-blue">cez Stripe</span></h2>
                    <p class="lead text-muted mb-4">
                        Prijímajte platby online pri rezervácii. Bez hotovosti, bez starostí. Bezpečne a pohodlne pre
                        vás aj vašich zákazníkov.
                    </p>
                    <div class="d-flex align-items-center gap-3 p-3  border rounded-3 shadow-sm">
                        <i class="fas fa-shield-alt text-success fs-3"></i>
                        <div>
                            <div class="fw-bold text-dark">Platby kartou, Apple Pay a Google Pay</div>
                            <div class="small text-muted">Okamžité zúčtovanie bez zbytočnej administratívy.</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 580px;"
                        src="/assets/images/campaign/pay-stripe.png" alt="Online platby cez Stripe - Lavdin"
                        loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 7 — PREDAJ PRODUKTOV -->
    <section class="py-5" id="rezervacie-produkty" data-block="rezervacie-produkty">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-shopping-bag me-2"></i> DOPLNKOVÝ PREDAJ</div>
                    <h2 class="lnd-h2 mb-4">Predávajte svoje<br><span class="text-blue">produkty</span></h2>
                    <p class="lead text-muted mb-4">
                        Rozšírte svoju ponuku o predaj produktov priamo na vašom profile.
                    </p>
                    <p class="text-muted mb-4">
                        Či už predávate kozmetiku, doplnky výživy, starostlivosť o vlasy alebo darčekové poukážky,
                        zákazníci si ich môžu zakúpiť online alebo vyzdvihnúť priamo na termíne.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="/register?role=company"
                            class="btn btn-outline-primary px-4 py-2 rounded-pill fw-medium">
                            Funkcia sa pripravuje <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 580px;"
                        src="/assets/images/campaign/idk.png" alt="Predávajte svoje produkty priamo cez profil - Lavdin"
                        loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 8 — ZAČNITE OD 0 € -->
    <section class="py-5 bg-light" id="rezervacie-zacnite" data-block="rezervacie-zacnite">
        <div class="container py-4">
            <div class="row g-5 align-items-center flex-row-reverse">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-gift me-2"></i> ŠTART BEZ RIZIKA</div>
                    <h2 class="lnd-h2 mb-4">Nechcete míňať peniaze na niečo, čo ani neviete<br><span
                            class="text-blue">či využijete?</span></h2>
                    <p class="lead text-muted mb-3">
                        Čo keby sme vám ponúkli používanie zadarmo, kým sa váš podnik rozbehne?
                    </p>
                    <div class="p-3 border rounded-4 shadow-sm mb-4 d-none d-md-block campaign-bottom-text-overlay">
                        <div class="d-flex align-items-baseline gap-3">
                            <del class="text-muted fs-5">10 € mesačne</del>
                            <span class="display-6 fw-bold text-success">0 €</span>
                            <span class="text-muted fw-medium">kým sa rozbehnete</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <div class="badge  text-dark border p-2 px-3 rounded-pill fw-medium"><i
                                class="fas fa-check text-success me-1"></i> Žiadne riziko</div>
                        <div class="badge  text-dark border p-2 px-3 rounded-pill fw-medium"><i
                                class="fas fa-bolt text-primary me-1"></i> Rýchle spustenie</div>
                        <div class="badge  text-dark border p-2 px-3 rounded-pill fw-medium"><i
                                class="fas fa-chart-line text-info me-1"></i> Rastiete vo svojom tempe</div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="/register?role=company"
                            class="btn btn-primary px-4 py-2 rounded-pill shadow-sm fw-bold border-0">
                            Začať hneď od 0 € <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 580px;"
                        src="/assets/images/kampan/k2-zacnite-zadarmo.webp" alt="Začnite od 0 € bez rizika - Lavdin"
                        loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- Target Audience Section -->
    <section class="lnd-section" id="rezervacie-prekoho" data-block="rezervacie-prekoho"
        aria-labelledby="rezervacie-prekoho-title">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-bullseye me-2"></i> PRE KOHO JE VHODNÝ</div>
                    <h2 class="lnd-h2 mb-4" id="rezervacie-prekoho-title">Pre každého, kto si<br>cení svoj čas.</h2>
                    <p class="lnd-subtitle mb-4">Lavdin rezervačný systém je ideálny pre všetky služby, kde si zákazníci
                        dohadujú presný termín. Zabudnite na papierové diáre.</p>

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
                            <div class="cat-icon-wrap"><i class="fas fa-dumbbell"></i></div> Tréneri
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
                            <div class="cat-icon-wrap"><i class="fas fa-camera"></i></div> Foto/Video
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 reveal-up mt-5 mt-lg-0">
                    <div class="lnd-side-hustle-box">
                        <div class="lnd-side-hustle-box-bg"></div>
                        <div class="lnd-side-hustle-box-icon"><i class="fas fa-clock text-warning"></i></div>
                        <div class="lnd-side-hustle-box-title">Zákazníci sa chcú objednať ihneď</div>
                        <p class="lnd-side-hustle-box-text">Väčšina ľudí hľadá termíny večer alebo cez víkend, kedy
                            nezdvíhate telefón. Online rezervačný systém prijíma objednávky 24 hodín denne, 7 dní v
                            týždni.</p>
                    </div>

                    <div class="d-flex gap-3 flex-wrap lnd-stats-row">
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">15 min</div>
                            <div class="lnd-stat-chip-label">Nastavenie</div>
                        </div>
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">24/7</div>
                            <div class="lnd-stat-chip-label">Rezervácie</div>
                        </div>
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">-70 %</div>
                            <div class="lnd-stat-chip-label">Výpadkov</div>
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
                <h2 class="lnd-h2 display-5 fw-bold" id="pricing-title">Vyberte si balík pre svoje <span
                        class="text-primary">podnikanie</span></h2>
                <p class="lnd-subtitle mx-auto">Začnite jednoducho a rozširujte možnosti podľa toho, ako rastiete.</p>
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
                        <p class="text-muted small mb-4">Pre individuálnych podnikateľov.</p>
                        <hr class="mb-4 opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>30 rezervácií
                                    mesačne</span></li>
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
                        <p class="text-muted small mb-4">Pre malé prevádzky a začínajúcich.</p>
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
                        <p class="text-white-50 small mb-4 text-center">Pre rastúce firmy a profesionálov.</p>
                        <hr class="mb-4 opacity-25 border-white">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span>Neobmedzené rezervácie</span>
                            </li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span>Vlastný web</span></li>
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
                        <p class="text-muted small mb-4">Pre väčšie siete a ambiciózne značky.</p>
                        <hr class="mb-4 border-warning opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Viac prevádzok</span>
                            </li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Vlastná doména</span>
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
                                            class="fw-medium text-body"><?= $f[0] ?></span></td>
                                    <td class="py-3 px-3 border-bottom text-center bg-body"><?= $render_val($f[2]) ?>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center bg-body-tertiary">
                                        <?= $render_val($f[3]) ?></td>
                                    <td class="py-3 px-3 border-bottom text-center bg-primary-subtle">
                                        <?= $render_val($f[4]) ?></td>
                                    <td class="py-3 px-3 border-bottom text-center bg-body"><?= $render_val($f[5]) ?>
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
                                    Ako funguje bezplatný štart od 0 €?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Môžete začať s balíkom Free úplne bez rizika a bez zadávania platobnej karty. Získate 30
                                rezervácií mesačne, firemný profil a online rezervačný systém na neobmedzený čas.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Dostanú zákazníci pripomienku termínu automaticky?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Áno, od balíka Starter systém odosiela automatické e-mailové pripomienky pred začiatkom
                                rezervácie, vďaka čomu rapídne klesá počet zabudnutých termínov.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Môžem prijímať platby online kartou?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Áno, Lavdin podporuje online platby cez platobnú bránu Stripe. Zákazník môže zaplatiť
                                priamo pri vytváraní rezervácie, alebo na mieste v hotovosti.
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>