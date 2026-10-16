<?php

/**
 * View: Public/Marketing/campaign4
 * Targeted Marketing Campaign 4 Landing Page
 *
 * Architectural Role:
 * Targeted promotional campaign page focusing on Google Calendar synchronization and staff scheduling.
 *
 * Layout Mode:
 * Layout/master.php (with $is_google_campaign = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::campaign(4) via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $campaign_data         Campaign tracking metadata
 */
// Marketing Campaign 4: Freelanceri a jednotlivci
if (file_exists(dirname(__DIR__) . '/shared_styles.php')) {
    include dirname(__DIR__) . '/shared_styles.php';
}
$armor ??= ''; ?>
<div class="container-fluid py-0 px-0 lavdin-campaign lnd-marketing-campaign" id="marketing-campaign">
    <!-- Hero Section (Aligned with landing.php) -->
    <section class="custom-light-hero" id="freelancer-hero" data-block="freelancer-hero">
        <div class="hero-bg-shapes"></div>
        <div class="container pt-1 pt-lg-5 text-center text-lg-start position-relative z-index-2">
            <div class="row align-items-center">

                <!-- Left Column: Content & Interactive Elements -->
                <div
                    class="col-lg-7 pb-lg-4 text-center text-lg-start col-xl-6 position-relative z-index-2 mb-4 mb-lg-0">
                    <span class="small-title lnd-anim lnd-fade-in-up d-none" style="display:none;"></span>
                    <h1 class="lnd-anim lnd-fade-in-up hero-title">Ideálne riešenie pre <br
                            class="d-none d-xl-block"><span class="text-blue">freelancerov a jednotlivcov</span></h1>

                    <p class="subtitle-text lead lnd-anim lnd-fade-in-up lnd-delay-100 d-none d-md-block hero-desc mx-auto mx-lg-0"
                        style="max-width: 580px;">
                        Podnikáte sami? Získajte overený profil, online rezervácie a správu termínov v mobile, všetko od
                        0 €.
                    </p>

                    <!-- Interactive Elements Group -->
                    <div class="interactive-group lnd-anim lnd-fade-in-up lnd-delay-200 mt-1 mt-lg-5 position-relative">

                        <!-- SEARCH BAR & TYPER -->
                        <?php
                        $c4_search_examples = [
                            'osobný fitness tréner',
                            'svadobný fotograf',
                            'masérka na voľnej nohe',
                            'kozmetička Bratislava',
                            'mobilný barber Žilina',
                            'fyzioterapeut Košice',
                        ];
?>
                        <div class="search-and-chips mx-auto mx-lg-0 position-relative z-index-2"
                            style="max-width: 650px;">
                            <div class="lnd-search-trigger lnd-hs-bar-replacement" id="openSearchEngine" role="button"
                                tabindex="0" aria-haspopup="dialog" aria-controls="searchEngineModal"
                                aria-label="Ukážka profilu jednotlivca – profesia, služby a termíny">
                                <div class="trigger-inner">
                                    <i class="fas fa-user-check text-primary"></i>
                                    <span aria-hidden="true" class="text-start"
                                        data-lnd-typer="<?= htmlspecialchars(json_encode($c4_search_examples, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="lnd-hs-typed"></span><span class="lnd-hs-placeholder">Ukážka
                                            profesie: vyberte profesiu a rezervujte sa...</span>
                                    </span>
                                </div>
                                <div class="trigger-hint">Ukážka</div>
                            </div>
                        </div>

                        <!-- Mascot (Mobile Only) -->
                        <div class="hero-mascot-wrapper mx-auto d-lg-none" style="position: relative; z-index: -1;">
                            <img src="/assets/images/landing/hero-vyhlad.webp" class="img-fluid hero-mascot-img"
                                fetchpriority="high" decoding="async"
                                alt="Lavdin - Riešenie pre freelancerov a jednotlivcov">
                        </div>

                        <div
                            class="buttons-group flex-column flex-sm-row justify-content-center justify-content-lg-start mt-4">
                            <a href="/register?role=company" class="btn-lnd-primary">
                                Začať zadarmo
                                <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="#freelancer-nastroje" class="btn-lnd-outline">
                                Zistiť viac
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Freelancer Feature Badges -->
                    <div class="category-chips mt-3 mb-4 d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start"
                        style="position: relative; z-index: 2;">
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-gift text-success me-1"></i> Začiatok od 0
                            €</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-mobile-alt text-primary me-1"></i> Správa v
                            mobile</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-link text-info me-1"></i> Rezervačný link do
                            bio</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-clock text-warning me-1"></i> Pokoj pri
                            práci</span>
                    </div>

                </div>

                <!-- Right Column: Mascot (Desktop Only) -->
                <div
                    class="col-lg-5 col-xl-6 text-center position-relative mt-2 mt-lg-0 d-none d-lg-block lnd-anim lnd-fade-in-left lnd-delay-200">
                    <div class="position-absolute top-50 start-50 translate-middle"
                        style="width: 120%; height: 120%; background: radial-gradient(circle, rgba(13,110,253,0.08) 0%, rgba(255,255,255,0) 70%); z-index: -1;">
                    </div>

                    <div class="mx-auto position-relative" style="width: 100%; max-width: 420px; z-index: 1;">
                        <img src="/assets/images/landing/hero-vyhlad.webp" class="img-fluid"
                            style="transform-origin: bottom center; filter: drop-shadow(0 25px 35px rgba(0,0,0,0.1));"
                            fetchpriority="high" decoding="async"
                            alt="Lavdin - Riešenie pre freelancerov a jednotlivcov">
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Unified Features Block (Responsive - Exactly like landing.php) -->
    <section class="lnd-section pb-0 pt-4" aria-labelledby="hero-features-title">
        <div class="container">
            <div class="cards-row hero-cards campaign-benefits-list">
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-300">
                    <div class="card-icon"><i class="fas fa-star"></i></div>
                    <div class="card-title">1. Profi imidž</div>
                    <p class="card-desc">Dôveryhodný profil a vizitka pre vašich klientov od prvého dňa.</p>
                </div>
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-400">
                    <div class="card-icon"><i class="fas fa-link"></i></div>
                    <div class="card-title">2. Link do bio</div>
                    <p class="card-desc">Vložte lavdin.sk/book/{slug} na sociálne siete a prijímajte rezervácie 24/7.
                    </p>
                </div>
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-500">
                    <div class="card-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="card-title">3. Pokoj pri práci</div>
                    <p class="card-desc">Koniec neustáleho zdvíhania telefónu. Klienti sa objednajú online sami.</p>
                </div>
            </div>

            <div
                class="final-check lnd-anim lnd-fade-in-up lnd-delay-500 d-none d-lg-flex justify-content-center mt-4 mb-5 hero-check">
                <i class="far fa-check-circle"></i> Profil, rezervácie a správa v mobile <strong>od 0 € bez
                    viazanosti.</strong>
            </div>
        </div>
    </section>

    <!-- Audience Section (Pre koho + Side Hustle) -->
    <section class="lnd-section" id="freelancer-prekoho" data-block="freelancer-prekoho"
        aria-labelledby="freelancer-prekoho-title">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-bullseye me-2"></i> PRE KOHO JE VHODNÝ</div>
                    <h2 class="lnd-h2 mb-4" id="freelancer-prekoho-title">Pre každého na<br>voľnej nohe.</h2>
                    <p class="lnd-subtitle mb-4">Lavdin je ideálny pre nezávislých profesionálov, ktorí chcú
                        profil, online rezervácie a správu klientov v mobile od 0 €.</p>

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
                        <div class="lnd-side-hustle-box-icon"><i class="fas fa-user-shield text-warning"></i></div>
                        <div class="lnd-side-hustle-box-title">Všetko potrebné pre samostatný rast</div>
                        <p class="lnd-side-hustle-box-text">Nemusíte platiť programátorov ani marketingové agentúry.
                            Lavdin vám poskytne kompletný balík nástrojov od profilu až po rezervácie od 0 €.</p>
                    </div>

                    <div class="d-flex gap-3 flex-wrap lnd-stats-row">
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">15 min</div>
                            <div class="lnd-stat-chip-label">Nastavenie</div>
                        </div>
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">0 €</div>
                            <div class="lnd-stat-chip-label">Bez poplatkov</div>
                        </div>
                        <div class="lnd-stat-chip">
                            <div class="lnd-stat-chip-value text-gradient-primary">24/7</div>
                            <div class="lnd-stat-chip-label">Dostupnosť</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Freelancer Mobile Tool Spotlight Section -->
    <section class="lnd-section lnd-features-bg" id="freelancer-nastroje" data-block="freelancer-nastroje">
        <div class="container">
            <div class="row g-5 align-items-center flex-row-reverse">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-mobile-alt me-2"></i> VO VAŠOM VRECKU</div>
                    <h2 class="lnd-h2 mb-4">Majte celý svoj biznis<br><span class="text-blue">v smartfóne</span></h2>
                    <ul class="list-unstyled fs-5 text-muted mb-4">
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-primary me-3 fs-4"></i> Okamžitý prehľad o rezerváciách
                            kedykoľvek a kdekoľvek</li>
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-primary me-3 fs-4"></i> Žiadne rušenie hovormi počas
                            práce s klientom</li>
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-primary me-3 fs-4"></i> Automatické SMS a e-mailové
                            pripomienky termínov</li>
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-primary me-3 fs-4"></i> Flexibilné nastavenie voľných
                            dní a pracovnej doby</li>
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-primary me-3 fs-4"></i> Prehľad o tržbách a
                            najžiadanejších službách</li>
                        <li class="mb-3 d-flex align-items-center"><i
                                class="fas fa-check-circle text-primary me-3 fs-4"></i> Úplne zadarmo bez skrytých
                            poplatkov</li>
                    </ul>
                    <div class="glass-card p-4 rounded-3 text-dark border shadow-sm">
                        <div class="d-flex align-items-start mb-2">
                            <i class="fas fa-bolt text-warning me-2 mt-1"></i>
                            <div>
                                <strong class="d-block mb-1">Rýchly štart pre jednotlivca v 3 krokoch:</strong>
                                <span class="text-muted small">
                                    <strong>1.</strong> Zaregistrujte sa za 2 minúty &bull;
                                    <strong>2.</strong> Vložte svoj link
                                    <code>https://<?= APP_DOMAIN ?>/book/{slug}</code> do bio na
                                    sociálnych sieťach &bull;
                                    <strong>3.</strong> Prijímajte rezervácie priamo do mobilu.
                                </span>
                            </div>
                        </div>
                        <div class="small text-muted pt-2 border-top mt-2">
                            <i class="fas fa-info-circle text-primary me-1"></i> Ideálne pre kozmetičky, masérov,
                            barberov, trénerov a všetkých na voľnej nohe.
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 text-center reveal-up">
                    <div class="position-relative d-inline-block w-100" style="max-width: 480px;">
                        <img class="img-fluid rounded-4 w-100" src="/assets/images/kampan/phone-reservation.webp"
                            srcset="/assets/images/kampan/phone-reservation-mobile.webp 600w, /assets/images/kampan/phone-reservation.webp 1600w"
                            sizes="(max-width:700px) 300px, 850px" alt="Správa rezervácií v mobile pre jednotlivcov"
                            loading="lazy">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ PRICING ══════════════ -->
    <section id="cennik" class="lnd-section" aria-labelledby="pricing-title">
        <div class="container position-relative z-1">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label mb-2"><i class="fas fa-tags me-2"></i> TVOJE PODNIKANIE, JEDNODUCHŠIE
                </div>
                <h2 class="lnd-h2" id="pricing-title">Vyberte si balík pre svoje <span class="text-blue">sólo
                        podnikanie</span></h2>
                <p class="lnd-subtitle mx-auto">Začnite úplne zadarmo od 0 € a rozširujte možnosti podľa toho, ako
                    rastiete.</p>
            </div>

            <div class="row g-4 align-items-stretch justify-content-center mb-5">
                <!-- FREE -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 position-relative reveal-up ">
                        <h4 class="fw-bold mb-2 text-dark">FREE</h4>
                        <div class="display-5 fw-bold mb-2 text-dark">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('free')['price']) ?>€<span
                                class="fs-6 text-muted fw-normal">/mes</span>
                        </div>
                        <p class="text-muted small mb-4">Plnohodnotný štart pre jedného človeka.</p>
                        <hr class="mb-4 opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1 text-dark">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>30 rezervácií
                                    mesačne</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Link do bio:
                                    lavdin.sk/book/{slug}</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Firemný profil vo
                                    vyhľadávači</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Správa rezervácií
                                    v mobile</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>E-mail potvrdenia
                                    klientom</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Prehľadný rozvrh
                                    termínov</span></li>
                        </ul>
                        <a href="<?= PANEL_URL ?>/register?role=company&plan=free"
                            class="btn btn-outline-primary rounded-pill py-2 fw-bold mt-auto w-100">Začať zadarmo</a>
                    </div>
                </div>

                <!-- STARTER -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 position-relative reveal-up ">
                        <h4 class="fw-bold mb-2 text-dark">STARTER</h4>
                        <div class="display-5 fw-bold mb-2 text-dark">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('starter')['price']) ?>€<span
                                class="fs-6 text-muted fw-normal">/mes</span>
                        </div>
                        <p class="text-muted small mb-4">Pre aktívnych SZČO s vyšším počtom klientov.</p>
                        <hr class="mb-4 opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1 text-dark">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>100 rezervácií
                                    mesačne</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Kalendár na mieru pre
                                    1 osobu</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Automatické e-mail
                                    pripomienky</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>E-mail spätnej
                                    väzby a recenzií</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>1 pracovník
                                    (vy)</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Malá fotogaléria
                                    prác</span></li>
                        </ul>
                        <a href="<?= PANEL_URL ?>/register?role=company&plan=starter"
                            class="btn btn-outline-primary rounded-pill py-2 fw-bold mt-auto w-100">Vybrať Starter</a>
                    </div>
                </div>

                <!-- PRO -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card h-100 border-0 rounded-4 p-4 position-relative reveal-up text-white"
                        style="background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%); transform: scale(1.03); z-index: 2;">
                        <div class="text-center mb-3">
                            <span class="badge rounded-pill text-primary px-3 py-2 border shadow-sm "
                                style="font-size: 0.8rem;"><i class="fas fa-star me-1"></i> Najobľúbenejší</span>
                        </div>
                        <h4 class="fw-bold mb-2 text-center text-white">PRO</h4>
                        <div class="display-5 fw-bold mb-2 text-center text-white">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('pro')['price']) ?>€<span
                                class="fs-6 text-white-50 fw-normal">/mes</span>
                        </div>
                        <p class="text-white-50 small mb-4 text-center">Neobmedzený rast a automatizácia solo biznisu.
                        </p>
                        <hr class="mb-4 opacity-25 border-white">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2"></i> <span>Neobmedzené
                                    rezervácie mesačne</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2"></i> <span>Prioritná podpora a
                                    štatistiky</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2"></i> <span>SMS notifikácie
                                    klientom</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2"></i> <span>Veľká galéria
                                    referencií</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-white mt-1 me-2"></i> <span>Predaj produktov
                                    a kurzov</span></li>
                        </ul>
                        <a href="<?= PANEL_URL ?>/register?role=company&plan=pro"
                            class="btn btn-light text-primary rounded-pill py-2 fw-bold mt-auto w-100 shadow">Vybrať
                            Pro</a>
                    </div>
                </div>

                <!-- ULTIMATE -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div
                        class="card h-100 border-0 shadow-sm rounded-4 p-4 position-relative reveal-up  border border-warning">
                        <h4 class="fw-bold mb-2 text-dark"><i class="fas fa-crown text-warning me-2"></i>ULTIMATE</h4>
                        <div class="display-5 fw-bold mb-2 text-dark">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('ultimate')['price']) ?>€<span
                                class="fs-6 text-muted fw-normal">/mes</span>
                        </div>
                        <p class="text-muted small mb-4">Vlastná značka, viac štúdií a VIP podpora.</p>
                        <hr class="mb-4 border-warning opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1 text-dark">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>VIP podpora a
                                    nastavenie na kľúč</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Viac prevádzok
                                    či štúdií</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Najvyššia pozícia vo
                                    vyhľadávači</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Neobmedzená
                                    galéria a obsah</span></li>
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Prioritná technická
                                    podpora</span></li>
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
                    balíkov. Kompletné porovnanie funkcií nájdete po kliknutí.</div>
            </div>

            <div class="collapse mt-4 reveal-up" id="fullComparisonTable">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden ">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="min-width: 900px;">
                            <thead class="bg-light">
                                <tr>
                                    <th class="py-4 px-4 border-0 fs-5">Funkcia</th>
                                    <th class="py-4 px-3 border-0 text-center " style="width: 18%;"><i
                                            class="fas fa-paper-plane text-muted me-2"></i><br>FREE<br><span
                                            class="badge bg-secondary text-white mt-2 fw-normal rounded-pill">Na
                                            vyskúšanie</span></th>
                                    <th class="py-4 px-3 border-0 text-center bg-light" style="width: 18%;"><i
                                            class="fas fa-seedling text-primary me-2"></i><br>STARTER<br><span
                                            class="badge bg-primary bg-opacity-10 text-primary mt-2 fw-normal rounded-pill">Pre
                                            jednotlivca</span></th>
                                    <th class="py-4 px-3 border-0 text-center text-white bg-primary"
                                        style="width: 18%;">
                                        <div class="badge text-primary mb-2 rounded-pill shadow-sm ">
                                            Najpopulárnejší</div><br><i
                                            class="fas fa-chart-line me-2"></i><br>PRO<br><span
                                            class="badge border border-white text-white mt-2 fw-normal rounded-pill">Pre
                                            rast</span>
                                    </th>
                                    <th class="py-4 px-3 border-0 text-center text-white bg-dark" style="width: 18%;">
                                        <div class="badge bg-warning text-dark mb-2 rounded-pill shadow-sm">Pre
                                            náročných</div><br><i
                                            class="fas fa-crown text-warning me-2"></i><br>ULTIMATE<br><span
                                            class="badge border border-secondary text-secondary mt-2 fw-normal rounded-pill">Pre
                                            firmu</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $features = [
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

foreach ($features as $f):
    $icon = $f[1];
    $name = $f[0];

    // Helper function for yes/no icons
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
        return "<span class=\"fw-bold text-dark\">$val</span>";
    };
    ?>
                                <tr>
                                    <td class="py-3 px-4 border-bottom"><i class="fas <?= $icon ?> text-muted me-3"
                                            style="width: 20px; text-align: center;"></i> <span
                                            class="fw-medium text-dark"><?= $name ?></span>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center ">
                                        <?= $render_val($f[2]) ?>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center bg-light">
                                        <?= $render_val($f[3]) ?>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center bg-primary-subtle">
                                        <?= $render_val($f[4]) ?>
                                    </td>
                                    <td class="py-3 px-3 border-bottom text-center ">
                                        <?= $render_val($f[5]) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="bg-light p-3 text-muted small d-flex align-items-center justify-content-between">
                        <div><i class="fas fa-info-circle me-2"></i> Neobmedzená galéria = marketingové označenie,
                            technicky môže byť chránená fair-use limitmi.</div>
                        <div><i class="fas fa-cog me-2"></i> Možné ďalej upraviť podľa finálnej cenovej stratégie.</div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- FAQ Section -->
    <section class="lnd-section lnd-features-bg" id="faq" data-block="faq">
        <div class="container py-4">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label mb-2"><i class="fas fa-question-circle me-2"></i> ODPOVEDE</div>
                <h2 class="lnd-h2">Často kladené otázky</h2>
            </div>
            <div class="row justify-content-center reveal-up">
                <div class="col-lg-8">
                    <div class="d-flex flex-column gap-3">
                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Je naozaj balík Free úplne zadarmo?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Áno, balík Free je trvalo zadarmo bez skrytých poplatkov a bez zadávania platobnej
                                karty. Získate v ňom firemný profil vo vyhľadávači, zobrazenie služieb a 30 rezervácií
                                mesačne.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Zvládnem systém nastaviť sám bez pomoci ITčkára?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Úplne bez problémov! Administrácia je v slovenčine, jednoduchá a intuitívna. Celé
                                nastavenie profilu, služieb a rezervačného kalendára zvládnete do 15 minút.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Môžem systém začať používať, aj keď ešte nemám vlastný web?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Presne na to je Lavdin ideálny. Nemusíte mať vlastnú webstránku – systém vám vygeneruje
                                verejný profil vo vyhľadávači (<code>lavdin.sk/podnik/{slug}</code>) a priamy rezervačný
                                odkaz (<code>lavdin.sk/book/{slug}</code>),
                                ktorý môžete rovno zdieľať na Instagrame, Facebooku alebo posielať klientom.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Čo ak prekročím limit 30 rezervácií mesačne?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Keď sa váš biznis rozrastie, môžete kedykoľvek jedným kliknutím prejsť na balík Starter
                                so 100 rezerváciami alebo Pro s neobmedzenými rezerváciami a SMS pripomienkami.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Pomôže mi Lavdin získať nových klientov z môjho mesta?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Áno. Váš profil je automaticky indexovaný v lokálnom katalógu Lavdin, takže zákazníci
                                hľadajúci vaše služby v danom meste vás nájdu jednoduchšie.
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Final CTA Band -->
    <section class="lnd-section">
        <div class="container">
            <div class="glass-card text-center p-5 lnd-anim lnd-zoom-in">
                <div class="lnd-section-label mb-3"><i class="fas fa-rocket" aria-hidden="true"></i> Pre jednotlivcov a
                    freelancerov
                </div>
                <h2 class="lnd-h2 mb-3">Začnite spravovať svoje sólo podnikanie ešte dnes</h2>
                <p class="lnd-subtitle mx-auto mb-3" style="max-width: 650px;">
                    Doprajte si profesionálny profil, online rezervácie a pokoj pri práci bez nutnosti platiť
                    programátorov či agentúry.
                </p>
                <div class="d-flex justify-content-center gap-2 flex-wrap mb-4">
                    <span class="badge rounded-pill  text-dark border px-3 py-2 small shadow-sm"><i
                            class="fas fa-gift text-success me-1"></i> Plán zadarmo od 0 €</span>
                    <span class="badge rounded-pill  text-dark border px-3 py-2 small shadow-sm"><i
                            class="fas fa-link text-primary me-1"></i> Link do bio: lavdin.sk/book/{slug}</span>
                    <span class="badge rounded-pill  text-dark border px-3 py-2 small shadow-sm"><i
                            class="fas fa-mobile-alt text-info me-1"></i> Správa priamo v mobile</span>
                </div>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="/register?role=company" class="btn-lnd-primary">
                        Začať zadarmo od 0 € <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                    <a href="#freelancer-nastroje" class="btn-lnd-outline">
                        Pozrieť nástroje
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>