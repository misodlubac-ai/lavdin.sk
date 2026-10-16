<?php

/**
 * View: Public/Marketing/campaign1
 * Targeted Marketing Campaign 1 Landing Page
 *
 * Architectural Role:
 * Promotional campaign landing page optimized for paid ad traffic, service highlights, and conversion triggers.
 *
 * Layout Mode:
 * Layout/master.php (with $is_google_campaign = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::campaign(1) via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $campaign_data         Campaign parameters and conversion tracking tags
 */
// Marketing Campaign 1: Vyhľadávač
if (file_exists(dirname(__DIR__) . '/shared_styles.php')) {
    include dirname(__DIR__) . '/shared_styles.php';
}

$armor ??= '';
?>

<style <?= $armor ?? ''; ?>>
img.hero-mascot-img {
    top: 30px;
    position: relative;
}
</style>

<div class="container-fluid py-0 px-0 lavdin-campaign lnd-marketing-campaign" id="marketing-campaign">
    <!-- Hero Section (Aligned with landing.php) -->
    <section class="custom-light-hero" id="vyhlad-hero" data-block="vyhlad-hero">
        <div class="hero-bg-shapes"></div>
        <div class="container pt-1 pt-lg-5 text-center text-lg-start position-relative z-index-2">
            <div class="row align-items-center">

                <!-- Left Column: Content & Interactive Elements -->
                <div
                    class="col-lg-7 pb-lg-4 text-center text-lg-start col-xl-6 position-relative z-index-2 mb-4 mb-lg-0">
                    <div class="lnd-badge reveal-up mb-3"><i class="fas fa-search me-2"></i> VYHĽADÁVAČ PRE VAŠU FIRMU
                    </div>
                    <h1 class="lnd-anim lnd-fade-in-up hero-title">
                        Je čas pridať sa<br class="d-none d-xl-block">
                        <span class="text-blue">do vyhľadávača</span>
                    </h1>

                    <p class="subtitle-text lead lnd-anim lnd-fade-in-up lnd-delay-100 d-none d-md-block hero-desc mx-auto mx-lg-0"
                        style="max-width: 580px;">
                        Od vyhľadávača cez firemný profil až po rezervačný systém — Lavdin vám pomáha získať viac
                        zákazníkov a spravovať vaše služby na jednom mieste.
                    </p>

                    <!-- Interactive Elements Group -->
                    <div class="interactive-group lnd-anim lnd-fade-in-up lnd-delay-200 mt-1 mt-lg-5 position-relative">

                        <!-- SEARCH BAR & TYPER -->
                        <?php
                        $c1_search_examples = [
                            'barber Bratislava',
                            'masáže Žilina',
                            'kaderníctvo Košice',
                            'autoservis Trnava',
                            'fitness tréner Poprad',
                            'fyzioterapia Zvolen',
                        ]; ?>
                        <div class="search-and-chips mx-auto mx-lg-0 position-relative z-index-2"
                            style="max-width: 650px;">
                            <div class="lnd-search-trigger lnd-hs-bar-replacement" id="openSearchEngine" role="button"
                                tabindex="0" aria-haspopup="dialog" aria-controls="searchEngineModal"
                                aria-label="Vyhľadávač služieb a firiem vo vašom okolí">
                                <div class="trigger-inner">
                                    <i class="fas fa-search text-primary"></i>
                                    <span aria-hidden="true" class="text-start"
                                        data-lnd-typer="<?= htmlspecialchars(json_encode($c1_search_examples, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="lnd-hs-typed"></span><span class="lnd-hs-placeholder">Vyhľadajte
                                            službu alebo podnik vo vašom okolí...</span>
                                    </span>
                                </div>
                                <div class="trigger-hint">Vyhľadávanie</div>
                            </div>
                        </div>

                        <!-- Mascot (Mobile Only) -->
                        <div class="hero-mascot-wrapper mx-auto d-lg-none" style="position: relative; z-index: -1;">
                            <img src="/assets/images/landing/peto2.png" class="img-fluid hero-mascot-img"
                                fetchpriority="high" decoding="async" alt="Lavdin - Je čas pridať sa do vyhľadávača">
                        </div>

                        <div
                            class="buttons-group flex-column flex-sm-row justify-content-center justify-content-lg-start mt-4">
                            <a href="/register?role=company" class="btn-lnd-primary">
                                Pridať firmu zadarmo
                                <i class="fas fa-arrow-right"></i>
                            </a>
                            <a href="/#katalog" class="btn-lnd-outline">
                                Pozrieť vyhľadávač
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Category Chips / Short Benefits -->
                    <div class="category-chips mt-3 mb-4 d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start"
                        style="position: relative; z-index: 2;">
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-check-circle text-success me-1"></i> Bez
                            viazaných zmlúv</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-bolt text-primary me-1"></i> Rýchle a
                            jednoduché</span>
                        <span class="badge rounded-pill  text-dark border shadow-sm py-2 px-3 fw-medium cat-chip"
                            style="font-size: 0.8rem;"><i class="fas fa-map-marker-alt text-danger me-1"></i>
                            Zviditeľnite sa lokálne aj celoslovensky</span>
                    </div>

                </div>

                <!-- Right Column: Mascot (Desktop Only) -->
                <div
                    class="col-lg-5 col-xl-6 text-center position-relative mt-2 mt-lg-0 d-none d-lg-block lnd-anim lnd-fade-in-left lnd-delay-200">
                    <div class="position-absolute top-50 start-50 translate-middle"
                        style="height: 120%; background: radial-gradient(circle, rgba(13,110,253,0.08) 0%, rgba(255,255,255,0) 70%); z-index: -1;">
                    </div>

                    <div class="mx-auto position-relative">
                        <img src="/assets/images/landing/peto2.png" class="img-fluid" style="transform: rotate(8deg); transform-origin: 
                                bottom center; filter: drop-shadow(0 25px 35px rgba(0,0,0,0.1));" fetchpriority="high"
                            decoding="async" alt="Lavdin - Je čas pridať sa do vyhľadávača">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Unified Features Block: VÝHODY (Aligned with landing.php) -->
    <section class="lnd-section pb-0 pt-4" aria-labelledby="hero-features-title">
        <div class="container">
            <div class="cards-row hero-cards campaign-benefits-list">
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-300">
                    <div class="card-icon"><i class="fas fa-users"></i></div>
                    <div class="card-title">1. Viac zákazníkov</div>
                    <p class="card-desc">Buďte viditeľní pre ľudí vo vašom okolí.</p>
                </div>
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-400">
                    <div class="card-icon"><i class="fas fa-id-card"></i></div>
                    <div class="card-title">2. Profesionálny profil</div>
                    <p class="card-desc">Predstavte svoju firmu, služby a recenzie.</p>
                </div>
                <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-500">
                    <div class="card-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="card-title">3. Rezervácie</div>
                    <p class="card-desc">Prepnite sa na online rezervácie a objednávky.</p>
                </div>
            </div>

            <div
                class="final-check lnd-anim lnd-fade-in-up lnd-delay-500 d-none d-lg-flex justify-content-center mt-4 mb-5 hero-check">
                <i class="far fa-check-circle"></i> Vyhľadávanie, firemný profil a online rezervácie <strong>na jednom
                    mieste.</strong>
            </div>
        </div>
    </section>

    <!-- BLOK 1 — ZVIDITEĽNENIE FIRMY -->
    <section class="py-5" id="vyhlad-blok1" data-block="vyhlad-blok1">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-eye me-2"></i> ZVIDITEĽNENIE FIRMY</div>
                    <h2 class="lnd-h2 mb-4">Buďte tam, kde vás<br><span class="text-blue">zákazníci hľadajú</span></h2>
                    <p class="lead text-muted mb-4">
                        Pridajte svoju firmu do vyhľadávača Lavdin a predstavte svoje služby ľuďom, ktorí ich potrebujú.
                        Prehľadný profil s kontaktmi, fotografiami a ponukou pomôže zákazníkom zistiť, čo robíte a ako
                        sa s vami spojiť.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="/register?role=company"
                            class="btn btn-primary px-4 py-2 rounded-pill shadow-sm fw-bold border-0">
                            Pridať firmu zadarmo <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 440px;"
                        src="/assets/images/campaign/mob1.png"
                        alt="Buďte tam, kde vás zákazníci hľadajú - Lavdin vyhľadávač" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 2 — FIREMNÝ PROFIL -->
    <section class="py-5 bg-light" id="vyhlad-blok2" data-block="vyhlad-blok2">
        <div class="container py-4">
            <div class="row g-5 align-items-center flex-row-reverse">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-mobile-alt me-2"></i> FIREMNÝ PROFIL</div>
                    <h2 class="lnd-h2 mb-4">Vaša firma v jednom<br><span class="text-blue">prehľadnom profile</span>
                    </h2>
                    <p class="lead text-muted mb-4">
                        Ukážte svoju prácu, predstavte služby a pridajte dôležité informácie na jedno miesto. Zákazníci
                        si môžu pozrieť vašu ponuku, nájsť kontakt a jednoducho sa rozhodnúť pre ďalší krok.
                    </p>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-4 fw-medium text-dark">
                        <li><i class="fas fa-check-circle text-success me-2"></i> Prehľad služieb, cien a otváracích
                            hodín</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i> Galéria fotiek vašej práce a
                            priestorov</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i> Overené hodnotenia a recenzie
                            zákazníkov</li>
                    </ul>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="/register?role=company"
                            class="btn btn-primary px-4 py-2 rounded-pill shadow-sm fw-bold border-0">
                            Vytvoriť firemný profil <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 520px;"
                        src="/assets/images/kampan/profil-card.webp"
                        alt="Vaša firma v jednom prehľadnom profile - Lavdin" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- BLOK 3 — OD VYHĽADANIA K REZERVÁCII -->
    <section class="py-5" id="vyhlad-blok3" data-block="vyhlad-blok3">
        <div class="container py-4">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-calendar-alt me-2"></i> OD VYHĽADANIA K
                        REZERVÁCII</div>
                    <h2 class="lnd-h2 mb-4">Zákazníci vás nájdu.<br><span class="text-blue">A rovno si vyberú
                            termín.</span>
                    </h2>
                    <p class="lead text-muted mb-4">
                        Zviditeľnením sa to nemusí skončiť. K firemnému profilu si môžete pridať rezervačný systém a
                        umožniť zákazníkom objednať sa online. Vyberte si, čo vaše podnikanie potrebuje, a rozšírte si
                        služby vtedy, keď vám to bude dávať zmysel.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="/register?role=company"
                            class="btn btn-primary px-4 py-2 rounded-pill shadow-sm fw-bold border-0">
                            Začať hneď <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                        <a href="/kampan-2"
                            class="btn btn-outline-primary px-4 py-2 rounded-pill fw-medium d-flex align-items-center">
                            Dozvedieť sa viac
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 reveal-up text-center">
                    <img class="img-fluid rounded-4 w-100" style="max-width: 600px;"
                        src="/assets/images/kampan/rezerv-laptop.webp"
                        srcset="/assets/images/landing/deskmob.png 600w, /assets/images/landing/deskmob.png 1600w"
                        sizes="(max-width:700px) 300px, 850px" alt="Online rezervácie a objednávky termínov - Lavdin"
                        loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- Target Audience Section -->
    <section class="lnd-section" id="vyhlad-prekoho" data-block="vyhlad-prekoho" aria-labelledby="vyhlad-prekoho-title">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label mb-3"><i class="fas fa-bullseye me-2"></i> PRE KOHO JE VHODNÝ</div>
                    <h2 class="lnd-h2 mb-4" id="vyhlad-prekoho-title">Pre služby, ktoré ľudia<br>hľadajú lokálne.</h2>
                    <p class="lnd-subtitle mb-4">Lavdin je vhodný pre samostatných podnikateľov, menšie prevádzky aj
                        firmy, ktoré chcú dostať viac dopytov bez zložitého marketingu.</p>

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
                        <div class="lnd-side-hustle-box-icon"><i class="fas fa-sun text-warning"></i></div>
                        <div class="lnd-side-hustle-box-title">Ľudia nehľadajú firmu, hľadajú riešenie</div>
                        <p class="lnd-side-hustle-box-text">Nehľadajú vždy presný názov podniku. Hľadajú „masáž Zvolen“,
                            „barber dnes“ alebo „fyzioterapia v okolí“. Vďaka Lavdinu vás ľahko nájdu — bez ďalšieho
                            nastavovania.</p>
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
                            <div class="lnd-stat-chip-value text-gradient-primary">€€€</div>
                            <div class="lnd-stat-chip-label">Príjem navyše</div>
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
                                    Čo obsahuje registrácia do vyhľadávača zadarmo?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Zaradenie do lokálneho katalógu firiem a služieb, prehľadný firemný profil s kontaktmi,
                                adresou a mapou, zobrazenie vašej ponuky služieb a možnosť prijímať až 30 online
                                rezervácií mesačne úplne zadarmo.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Môžem si kedykoľvek pridať aj online rezervácie?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Áno. Online rezervačný systém je integrovanou súčasťou platformy Lavdin. Môžete začať
                                jednoduchým profilom a online rezervácie aktivovať jedným kliknutím kedykoľvek.
                            </p>
                        </details>

                        <details class=" border rounded-3 shadow-sm p-3" name="faq-group">
                            <summary class="fw-bold fs-5 text-dark position-relative"
                                style="cursor: pointer; list-style: none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    Sú v registrácii nejaké skryté poplatky alebo viazanosť?
                                    <i class="fas fa-chevron-down text-muted small"></i>
                                </div>
                            </summary>
                            <p class="text-muted mt-3 mb-0 ps-1">
                                Žiadne skryté poplatky ani viazanosť. Balík Free je trvalo zadarmo bez nutnosti zadávať
                                platobnú kartu. Vyššie balíky môžete kedykoľvek zmeniť alebo zrušiť.
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>