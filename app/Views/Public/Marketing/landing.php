<?php

/**
 * View: Public/Marketing/landing
 * Lavdin Consumer Discovery Homepage
 *
 * Architectural Role:
 * Platform consumer homepage presenting hero search, popular service categories, top-rated salons, and booking CTA.
 *
 * Layout Mode:
 * Layout/master.php (with $is_landing_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::landing() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Components: app/Views/Components/katalog_icons.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $top_categories        Featured service categories
 * @var array          $top_salons            Top-rated salon partners
 * @var string         $current_csrf_token    CSRF protection token
 */
namespace App\Views\Public\Marketing;

use function defined;

$armor ??= '';
?>

<style <?= $armor; ?>>
/* Force light mode styling for this specific hero section */
.landing-hero-wrapper {
    background-color: #ffffff !important;
    color: #111827 !important;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
    overflow-x: hidden;
}

.landing-hero-wrapper h1 {
    font-size: 3.25rem;
    font-weight: 800;
    color: #111827 !important;
    line-height: 1.1;
    letter-spacing: -0.03em;
    margin-bottom: 1rem;
}

.landing-hero-wrapper .text-blue {
    color: #0d6efd !important;
}

.landing-hero-wrapper .small-title {
    color: #0d6efd !important;
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 1.5px;
    font-size: 0.85rem;
    margin-bottom: 1rem;
    display: block;
}

.landing-hero-wrapper .subtitle-text {
    font-size: 1.1rem;
    color: #4b5563 !important;
    line-height: 1.5;
    margin-bottom: 2rem;
}


/* Cards (Desktop) */
.cards-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 2rem;
}

.card-item {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 12px;
    padding: 1.25rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.card-icon {
    color: #0d6efd !important;
    font-size: 1.5rem;
    margin-bottom: 0.75rem;
}

.card-title {
    font-weight: 700;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
    color: #0d6efd !important;
}

.card-desc {
    font-size: 0.8rem;
    color: #4b5563 !important;
    line-height: 1.4;
    margin: 0;
}

/* Final check (Desktop) */
.final-check {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 2rem;
    font-weight: 500;
    color: #111827 !important;
}

.final-check i {
    color: #0d6efd !important;
    font-size: 1.2rem;
}

/* Buttons */
.buttons-group {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
}

.btn-lnd-primary {
    background-color: #0d6efd !important;
    color: #ffffff !important;
    border: none !important;
    border-radius: 8px !important;
    padding: 0.875rem 1.75rem !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 0.5rem !important;
    transition: all 0.2s;
}

.btn-lnd-primary:hover {
    background-color: #0b5ed7 !important;
    color: #ffffff !important;
}

.btn-lnd-outline {
    background-color: #ffffff !important;
    color: #0d6efd !important;
    border: 1px solid #0d6efd !important;
    border-radius: 8px !important;
    padding: 0.875rem 1.75rem !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 0.5rem !important;
    transition: all 0.2s;
}

.btn-lnd-outline:hover {
    background-color: #f8f9fa !important;
}

/* Hero Mascot Centralized */
.hero-mascot-wrapper {
    width: 220px;
    margin-top: -20px;
    position: relative;
    z-index: -1;
    margin-bottom: -30px;
}

@media (min-width: 768px) {
    .hero-mascot-wrapper {
        width: 240px;
        margin-top: -20px;
    }
}

.hero-mascot-img {
    width: 100%;
    height: auto;
    display: block;
    transform: rotate(4deg);
    transform-origin: bottom center;
}

.z-index-2 {
    z-index: 2;
}



.lnd-hs-typed {
    color: #4b5563;
    font-weight: 500;
}

.lnd-hs-placeholder {
    color: #4b5563;
}

.lnd-hs-typed:empty {
    display: none;
}

.lnd-hs-typed:not(:empty)+.lnd-hs-placeholder {
    display: none;
}

.lnd-hs-typed::after {
    content: '';
    display: inline-block;
    width: 2px;
    height: 1.1em;
    margin-left: 2px;
    vertical-align: -0.15em;
    background: #4b5563;
    animation: lndHsCaret 1s steps(1) infinite;
}

@keyframes lndHsCaret {
    50% {
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {

    .lnd-hs-typed::after {
        animation: none;
    }
}



/* Mobile Features Grid */
@media (max-width: 991.98px) {
    .landing-hero-wrapper h1 {
        font-size: 1.75rem !important;
        line-height: 1.2 !important;
        text-align: center;
        margin-bottom: 0.5rem;
    }

    .landing-hero-wrapper .small-title {
        text-align: center;
    }



    /* Override feature cards for mobile */
    .hero-cards {
        display: grid !important;
        grid-template-columns: 1fr !important;
        gap: 1rem !important;
        text-align: center !important;
        margin-top: 1rem !important;
        margin-bottom: 2.5rem !important;
    }

    .card-item {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }

    .card-icon {
        width: 50px;
        height: 50px;
        background-color: #e0f2fe !important;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin: 0 auto 0.75rem auto;
    }

    .card-title {
        font-size: 0.8rem;
        color: #111827 !important;
        margin-bottom: 0.25rem;
        line-height: 1.2;
    }

    .card-desc {
        font-size: 0.75rem;
        line-height: 1.3;
    }

    .buttons-group {
        flex-direction: column;
        gap: 0.75rem;
    }

    .btn-lnd-primary,
    .btn-lnd-outline {
        width: 100%;
    }
}

/* Fix for catalog scroll overlap and label wrapping on landing page */
#katalog .katalog-scroll-visible {
    padding-bottom: 15px !important;
}

#katalog .katalog-scroll-visible span {
    white-space: nowrap !important;
}

#katalog .katalog-search-showcase {
    max-width: 100% !important;
}

/* --- ANIMATIONS & TRANSITIONS --- */
@keyframes lndFadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes lndFadeInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }

    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes lndFadeInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }

    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes lndZoomIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.lnd-anim {
    opacity: 0;
    will-change: opacity, transform;
}

.lnd-anim.lnd-anim-visible.lnd-fade-in-up {
    animation: lndFadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.lnd-anim.lnd-anim-visible.lnd-fade-in-left {
    animation: lndFadeInLeft 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.lnd-anim.lnd-anim-visible.lnd-fade-in-right {
    animation: lndFadeInRight 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.lnd-anim.lnd-anim-visible.lnd-zoom-in {
    animation: lndZoomIn 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.lnd-delay-100 {
    animation-delay: 100ms;
}

.lnd-delay-200 {
    animation-delay: 200ms;
}

.lnd-delay-300 {
    animation-delay: 300ms;
}

.lnd-delay-400 {
    animation-delay: 400ms;
}

.lnd-delay-500 {
    animation-delay: 500ms;
}

.search-and-chips {
    margin-bottom: 0;
    width: 100%;
}

.search-and-chips .lnd-search-trigger {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 0.85rem 1.25rem;
    font-size: 1.05rem;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.search-and-chips .lnd-search-trigger:hover {
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.08) !important;
    border-color: #0d6efd !important;
    transform: translateY(-2px);
}

.search-and-chips .trigger-inner {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.search-and-chips .trigger-hint {
    font-size: 0.75rem;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
    font-weight: 600;
}

/* Interactive Hover Transitions */
.card-item,
.f-company,
.btn-lnd-primary,
.btn-lnd-outline,
.katalog-img-wrap img {
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1),
        background-color 0.2s ease !important;
}

.card-item:hover,
.f-company:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15) !important;
}

@media (max-width: 991.98px) {
    .card-item:hover {
        transform: none;
        box-shadow: none !important;
    }
}

.katalog-img-wrap {
    overflow: hidden;
}

.f-company:hover .katalog-img-wrap img {
    transform: scale(1.05);
}

.card-icon {
    transition: transform 0.3s ease, background-color 0.3s ease;
}

.card-item:hover .card-icon {
    transform: scale(1.1) rotate(5deg);
    background-color: #dbeafe !important;
}

/* Fix for imported search bar from /pre-firmy page */
.lnd-search-trigger.lnd-hs-bar-replacement {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 5px !important;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05) !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    color: #4b5563 !important;
}

.lnd-search-trigger.lnd-hs-bar-replacement .trigger-hint {
    background: rgba(0, 0, 0, 0.05);
    color: #4b5563 !important;
    border: 1px solid rgba(0, 0, 0, 0.1) !important;
}

.lnd-search-trigger.lnd-hs-bar-replacement .trigger-inner {
    color: #4b5563;
}

.lnd-search-trigger.lnd-hs-bar-replacement .trigger-inner i {
    color: #0d6efd;
    font-size: 1.1rem;
}
</style>

<div class="landing-hero-wrapper py-2 py-lg-5 overflow-hidden">
    <div class="container pt-1 pt-lg-5 text-center text-lg-start">

        <div class="row align-items-center">

            <!-- Left Column: Content & Interactive Elements -->
            <div class="col-lg-7 col-xl-6 position-relative z-index-2 mb-4 mb-lg-0">
                <span class="small-title lnd-anim lnd-fade-in-up d-none" style="display:none;"></span>
                <h1 class="lnd-anim lnd-fade-in-up hero-title">Služby a produkty vo vašom okolí.<br
                        class="d-none d-xl-block"><span class="text-blue">Všetko na jednom mieste.</span>
                </h1>

                <p class="subtitle-text lnd-anim lnd-fade-in-up lnd-delay-100 d-none d-md-block hero-desc mx-auto mx-lg-0"
                    style="max-width: 580px;">
                    Nájdite najlepších odborníkov, nakúpte u lokálnych predajcov a ihneď si rezervujte termín. Bez
                    zbytočného vyvolávania a zložitého hľadania na internete.
                </p>

                <!-- Interactive Elements Group -->
                <div class="interactive-group lnd-anim lnd-fade-in-up lnd-delay-200 mt-1 mt-lg-5 position-relative">

                    <!-- SEARCH BAR & CHIPS -->
                    <div class="search-and-chips mx-auto mx-lg-0 position-relative z-index-2" style="max-width: 650px;">
                        <?php
                        $hero_search_examples = [
                            'masáž Zvolen',
                            'barber Bratislava',
                            'fyzioterapia Košice',
                            'kaderníctvo Žilina',
                            'autoservis Nitra',
                            'kozmetika Prešov',
                            'veterinár Trnava',
                        ];
?>
                        <div class="lnd-search-trigger lnd-hs-bar-replacement shadow-lg" id="openSearchEngine"
                            role="button" tabindex="0" aria-haspopup="dialog" aria-controls="searchEngineModal"
                            aria-label="Otvoriť vyhľadávač – hľadať firmu, službu alebo lokalitu">
                            <div class="trigger-inner">
                                <i class="fas fa-search"></i>
                                <span aria-hidden="true" class="text-start"
                                    data-lnd-typer="<?= htmlspecialchars(json_encode($hero_search_examples, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="lnd-hs-typed"></span><span class="lnd-hs-placeholder">Hľadať firmu,
                                        službu alebo lokalitu...</span>
                                </span>
                            </div>
                            <div class="trigger-hint">Ctrl+K</div>
                        </div>
                    </div>

                    <!-- Mascot (Mobile Only) -->
                    <div class="hero-mascot-wrapper mx-auto d-lg-none" style="position: relative; z-index: -1;">
                        <img src="/assets/images/landing/hero-vyhlad.webp" class="img-fluid hero-mascot-img"
                            fetchpriority="high" decoding="async" alt="Lavdin - Služby a produkty vo vašom okolí">
                    </div>

                    <div
                        class="buttons-group flex-column flex-sm-row justify-content-center justify-content-lg-start mt-4">
                        <a href="/sluzby" class="btn-lnd-primary">
                            Objaviť služby
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="/pre-firmy" class="btn-lnd-outline">
                            Chcem zistiť viac
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="category-chips mt-3 mb-4 d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start"
                    style="position: relative; z-index: 2;">
                    <?php foreach (($top_categories ?? []) as $top_cat): ?>
                    <a href="/katalog?cat=<?= htmlspecialchars($top_cat['id']) ?>"
                        class="badge rounded-pill  text-dark border text-decoration-none shadow-sm py-2 px-3 fw-medium cat-chip"
                        style="font-size: 0.8rem; transition: all 0.2s;"><i class="fas fa-tag text-primary me-1"></i>
                        <?= htmlspecialchars($top_cat['name']) ?></a>
                    <?php endforeach; ?>
                </div>

            </div>

            <!-- Right Column: Mascot (Desktop Only) -->
            <div
                class="col-lg-5 col-xl-6 text-center position-relative mt-2 mt-lg-0 d-none d-lg-block lnd-anim lnd-fade-in-left lnd-delay-200">
                <!-- Background decorative shape for desktop -->
                <div class="position-absolute top-50 start-50 translate-middle"
                    style="width: 120%; height: 120%; background: radial-gradient(circle, rgba(13,110,253,0.08) 0%, rgba(255,255,255,0) 70%); z-index: -1;">
                </div>

                <div class="mx-auto position-relative" style="width: 100%; max-width: 420px; z-index: 1;">
                    <img src="/assets/images/landing/hero-vyhlad.webp" class="img-fluid"
                        style="transform: rotate(4deg); transform-origin: bottom center; filter: drop-shadow(0 25px 35px rgba(0,0,0,0.1));"
                        fetchpriority="high" decoding="async" alt="Lavdin - Služby a produkty vo vašom okolí">
                </div>
            </div>

        </div>
    </div>
</div>

<section class="lnd-section pb-0 pt-4" aria-labelledby="hero-features-title">
    <div class="container">
        <!-- Unified Features Block (Responsive) -->
        <div class="cards-row hero-cards">
            <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-300">
                <div class="card-icon"><i class="fas fa-search"></i></div>
                <div class="card-title">1. Vyhľadávanie</div>
                <p class="card-desc">Nájdite službu vo vašom okolí podľa hodnotení a dostupnosti.</p>
            </div>
            <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-400">
                <div class="card-icon"><i class="fas fa-mouse-pointer"></i></div>
                <div class="card-title">2. Interakcia</div>
                <p class="card-desc">Rezervujte si termín priamo u nás.</p>
            </div>
            <div class="card-item lnd-anim lnd-fade-in-up lnd-delay-500">
                <div class="card-icon"><i class="fas fa-check-circle"></i></div>
                <div class="card-title">3. Vybavené</div>
                <p class="card-desc">Dostanete pripomienky alebo potvrdenia.</p>
            </div>
        </div>

        <div
            class="final-check lnd-anim lnd-fade-in-up lnd-delay-500 d-none d-lg-flex justify-content-center mt-4 mb-5 hero-check">
            <i class="far fa-check-circle"></i> Váš digitálny most k službám a produktom.
        </div>
    </div>
</section>

<style>
.cat-chip:hover {
    transform: translateY(-2px);
    border-color: #0d6efd !important;
    box-shadow: 0 4px 6px -1px rgba(13, 110, 253, 0.2) !important;
}
</style>


<!-- ══════════════ PRE KOHO + SIDE HUSTLE ══════════════ -->
<section id="pre-koho" class="lnd-section" aria-labelledby="pre-koho-title">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 reveal-up">
                <div class="lnd-section-label"><i class="fas fa-user-check" aria-hidden="true"></i> Pre koho je
                    Lavdin
                </div>
                <h2 class="lnd-h2 pre-koho-title" id="pre-koho-title">Všetko, čo hľadáte<br>vo svojom okolí.
                </h2>
                <p class="lnd-subtitle" style="margin-bottom: 1.5rem;">
                    Platforma je určená pre každého, kto hľadá overené služby, rýchle rezervácie a kvalitné produkty v
                    jednom inteligentnom ekosystéme.
                </p>
                <div class="pre-koho-grid" role="list">
                    <?php foreach ([['fas fa-cut', 'Kaderníctva a barberi'], ['fas fa-spa', 'Masáže a wellness'], ['fas fa-hand-sparkles', 'Kozmetika a nechty'], ['fas fa-dumbbell', 'Fitness tréneri'], ['fas fa-bone', 'Fyzioterapia'], ['fas fa-tools', 'Remeslá a servis'], ['fas fa-graduation-cap', 'Kurzy a doučovanie'], ['fas fa-camera', 'Foto, video, eventy']] as $dummy_cat): ?>
                    <div class="lnd-cat-item" role="listitem">
                        <div class="cat-icon-wrap"><i class="<?= $dummy_cat[0] ?>"></i>
                        </div>
                        <?= $dummy_cat[1] ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-6 reveal-up pre-koho-anim mt-5 mt-lg-0">
                <div class="lnd-side-hustle-box">
                    <div class="lnd-side-hustle-box-bg"></div>
                    <div class="lnd-side-hustle-box-icon" aria-hidden="true"><i
                            class="fas fa-lightbulb text-warning"></i></div>
                    <div class="lnd-side-hustle-box-title">Ľudia nehľadajú firmu, hľadajú riešenie</div>
                    <p class="lnd-side-hustle-box-text">Nemusíte vedieť presný názov podniku. Stačí zadať „masáž
                        Zvolen“, „barber dnes“ alebo „fyzioterapia v okolí“ a my vám ukážeme tie najlepšie možnosti.</p>
                </div>
                <div class="d-flex gap-3 flex-wrap lnd-stats-row">
                    <div class="lnd-stat-chip">
                        <div class="lnd-stat-chip-value text-gradient-primary">24/7</div>
                        <div class="lnd-stat-chip-label">Rezervácie</div>
                    </div>
                    <div class="lnd-stat-chip">
                        <div class="lnd-stat-chip-value text-gradient-primary">100%</div>
                        <div class="lnd-stat-chip-label">Online vybavenie</div>
                    </div>
                    <div class="lnd-stat-chip">
                        <div class="lnd-stat-chip-value text-gradient-primary"><i class="fas fa-star text-warning"></i>
                        </div>
                        <div class="lnd-stat-chip-label">Overené recenzie</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ČO VŠETKO ZÍSKATE -->
<section class="lnd-section lnd-features-bg">
    <div class="container">
        <div class="row align-items-center flex-row-reverse">
            <div class="col-lg-6 offset-lg-1 mb-5 mb-lg-0 lnd-anim lnd-fade-in-right">
                <div class="lnd-section-label"><i class="fas fa-list-ul" aria-hidden="true"></i> ČO ZÍSKATE</div>
                <h2 class="lnd-h2 mb-4">
                    Všetko, čo potrebujete<br class="d-none d-md-inline"> na jednom mieste
                </h2>

                <ul class="list-unstyled fs-5 text-muted mb-4">
                    <li class="mb-3 d-flex align-items-center"><i
                            class="fas fa-check-circle text-primary me-3 fs-4"></i> Vyhľadávanie najlepších služieb</li>
                    <li class="mb-3 d-flex align-items-center"><i
                            class="fas fa-check-circle text-primary me-3 fs-4"></i> Okamžité online rezervácie</li>
                    <li class="mb-3 d-flex align-items-center"><i
                            class="fas fa-check-circle text-primary me-3 fs-4"></i> Prehľadné firemné profily</li>
                    <li class="mb-3 d-flex align-items-center"><i
                            class="fas fa-check-circle text-primary me-3 fs-4"></i> Kontakt, adresa a otváracie hodiny
                    </li>
                    <li class="mb-3 d-flex align-items-center"><i
                            class="fas fa-check-circle text-primary me-3 fs-4"></i> Hodnotenia od skutočných zákazníkov
                    </li>
                    <li class="mb-3 d-flex align-items-center"><i
                            class="fas fa-check-circle text-primary me-3 fs-4"></i> Notifikácie o vašich termínoch</li>
                </ul>

                <div class="glass-card p-4 rounded-3 text-white fw-medium">
                    Váš digitálny asistent pre rýchle a pohodlné vybavenie.
                </div>
            </div>
            <div class="col-lg-6 text-center lnd-anim lnd-fade-in-left">
                <img src="/assets/images/landing/profil-card.webp" class="img-fluid rounded-4 shadow-lg" width="752"
                    height="844" loading="lazy" decoding="async" alt="Všetko na jednom mieste">
            </div>
        </div>
    </div>
</section>

<!-- CATALOG SEARCH COMPONENT -->
<section class="lnd-section f-catalog" id="katalog">
    <div class="container">
        <div class="text-center mb-5 lnd-anim lnd-fade-in-up">
            <div class="lnd-section-label"><i class="fas fa-search" aria-hidden="true"></i> OBJAVTE</div>
            <h2 class="lnd-h2 text-dark">Nájdite tú správnu službu</h2>
            <p class="lnd-subtitle mx-auto">Vyhľadávajte v najväčšom katalógu služieb a profesionálov.</p>
        </div>
        <div class="glass-card mx-auto lnd-anim lnd-zoom-in lnd-delay-100"
            style="max-width: 1000px; border: 1px solid rgba(0,0,0,0.05); padding: 2rem;">
            <?php
            $data = [
                'search' => $search ?? '',
                'loc' => $loc ?? '',
                'cat' => $cat ?? 'any',
                'min_rating' => $min_rating ?? 0,
                'open_now' => $open_now ?? false,
                'is_verified' => $is_verified ?? false,
                'online_booking' => $online_booking ?? false,
                'all_categories' => $all_categories ?? [],
                'cities' => $cities ?? [],
                'top_categories' => $top_categories ?? []
            ]; ?>
            <?php include dirname(__DIR__, 2) . '/Components/katalog_top.php'; ?>
        </div><!-- TOP COMPANIES CARDS --><?php if (!empty($top_katalog_items)): ?>
        <div id="katalogGrid" class="container-fluid mt-5 px-0">
            <div class="f-catalog-cards"
                style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem;">
                <?php $card_delay = 200;
            foreach ($top_katalog_items as $comp):
                $rawLogo = !empty($comp['about_logo']) ? $comp['about_logo'] : (!empty($comp['banner_image']) ? $comp['banner_image'] : '');
                $src = \App\Models\Media::getUrl($rawLogo, 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=300&q=80');

                $link = '//' . $comp['subdomain'] . '.' . (defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk');

                $reviewsCnt = (int) ($comp['reviews'] ?? 0);
                $hasRating = $reviewsCnt > 0 && isset($comp['rating']) && (float) $comp['rating'] > 0;
                $rating = $hasRating ? round((float) $comp['rating'], 1) : 0;
                ?>
                <article
                    class="f-company  border border-light shadow-sm rounded-4 d-flex flex-column h-100 overflow-hidden lnd-anim lnd-fade-in-up"
                    style="animation-delay: <?= $card_delay ?>ms;"
                    data-category="<?= htmlspecialchars($comp['category'] ?? '') ?>" data-rating="<?= $rating ?>"
                    data-name="<?= htmlspecialchars($comp['name']) ?>">
                    <div class="katalog-img-wrap position-relative" style="height: 200px;">
                        <img src="<?= e($src) ?>" alt="<?= e($comp['name']) ?>" class="w-100 h-100 object-fit-cover"
                            loading="lazy">
                        <div class="position-absolute top-0 end-0 m-3  rounded-circle shadow-sm d-flex align-items-center justify-content-center"
                            style="width: 32px; height: 32px; cursor: pointer;">
                            <i class="far fa-heart"></i>
                        </div>
                    </div>
                    <div class="katalog-info p-3 d-flex flex-column flex-grow-1 text-start">
                        <h5 class="katalog-title fw-bold fs-5 mb-1 text-dark">
                            <?= e($comp['name']) ?>
                        </h5>
                        <p class="text-muted fs-sm mb-2" style="font-size: 0.85rem;">
                            <?= e($comp['category'] ?: 'Služba') ?>
                            •
                            <?= e($comp['city'] ?: 'Slovensko') ?>
                        </p>

                        <div class="katalog-rating mb-2 d-flex align-items-center">
                            <?php
                                $fullStars = (int) floor($rating);
                $halfStar = $rating - $fullStars >= 0.5;
                if ($hasRating):
                    ?>
                            <span
                                class="katalog-rating-value fw-bold me-2 text-dark"><?= number_format($rating, 1, ',', '') ?></span>
                            <div class="stars text-warning fs-sm me-1">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= $fullStars): ?>
                                <i class="fas fa-star"></i>
                                <?php elseif ($halfStar && $i === $fullStars + 1): ?>
                                <i class="fas fa-star-half-alt"></i>
                                <?php else: ?>
                                <i class="far fa-star text-light"></i>
                                <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <span class="katalog-rating-count text-muted fs-sm">(<?= $reviewsCnt ?>)</span>
                            <?php else: ?>
                            <span class="katalog-rating-value fw-bold text-muted me-2">N/A</span>
                            <div class="stars text-muted fs-sm me-1">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="far fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="katalog-rating-count text-muted fs-sm">(0)</span>
                            <?php endif; ?>
                        </div>

                        <div class="mt-auto d-grid gap-2 pt-3">
                            <a href="<?= e($link) ?>"
                                class="btn btn-outline-primary flex-grow-1 rounded-3 py-2 fw-medium fs-sm">Zobraziť
                                profil</a>
                        </div>
                    </div>
                </article>
                <?php $card_delay += 100; endforeach; ?>
            </div>

            <div class="text-center mt-5 lnd-anim lnd-fade-in-up">
                <a href="/katalog" class="btn btn-primary px-4 py-3 fw-bold rounded-3 shadow-sm">Zobraziť všetky služby
                    vo vyhľadávači <i class="fas fa-arrow-right ms-2"></i></a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ══════════════════ MODERN TESTIMONIALS ══════════════════ -->
<section class="lnd-section" aria-labelledby="testimonials-title">
    <div class="container">
        <div class="text-center mb-5 lnd-anim lnd-fade-in-up">
            <div class="lnd-section-label"><i class="fas fa-heart" aria-hidden="true"></i> Hodnotenia</div>
            <h2 class="lnd-h2" id="testimonials-title">Prečo ľudia milujú Lavdin</h2>
        </div>

        <div class="row g-4 mt-2">
            <div class="col-md-4 lnd-anim lnd-fade-in-up lnd-delay-100">
                <div class="glass-card p-4 h-100 d-flex flex-column">
                    <div class="text-warning fs-5 mb-3">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i
                            class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="fs-5 mb-4 fst-italic">"Konečne miesto, kde si viem objednať termín u kaderníka a
                        zároveň kúpiť profi vlasovú kozmetiku. Úplná pecka!"</p>
                    <div class="d-flex align-items-center gap-3 mt-auto">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                            style="width: 40px; height: 40px;">M</div>
                        <div>
                            <div class="fw-bold">Michaela K.</div>
                            <div class="small text-success"><i class="fas fa-check-circle"></i> Overený zákazník</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 lnd-anim lnd-fade-in-up lnd-delay-200">
                <div class="glass-card p-4 h-100 d-flex flex-column">
                    <div class="text-warning fs-5 mb-3">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i
                            class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="fs-5 mb-4 fst-italic">"Platforma mi zachránila už niekoľko darčekov. Kúpil som
                        online masáž aj kurz fotenia pre brata okamžite a bez problémov."</p>
                    <div class="d-flex align-items-center gap-3 mt-auto">
                        <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                            style="width: 40px; height: 40px;">T</div>
                        <div>
                            <div class="fw-bold">Tomáš H.</div>
                            <div class="small text-success"><i class="fas fa-check-circle"></i> Overený zákazník</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 lnd-anim lnd-fade-in-up lnd-delay-300">
                <div class="glass-card p-4 h-100 d-flex flex-column">
                    <div class="text-warning fs-5 mb-3">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i
                            class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="fs-5 mb-4 fst-italic">"Od kedy má náš fyzioterapeut profil na Lavdin, už mu
                        nemusím trikrát volať. Len si kliknem, vyberiem čas a hotovo."</p>
                    <div class="d-flex align-items-center gap-3 mt-auto">
                        <div class="bg-warning text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                            style="width: 40px; height: 40px;">L</div>
                        <div>
                            <div class="fw-bold">Lucia B.</div>
                            <div class="small text-success"><i class="fas fa-check-circle"></i> Overený zákazník</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════ FINAL CTA BAND ══════════════════ -->
<section class="lnd-section lnd-features-bg">
    <div class="container">
        <div class="glass-card text-center p-5 lnd-anim lnd-zoom-in">
            <div class="lnd-section-label mb-3"><i class="fas fa-rocket" aria-hidden="true"></i> Pre podnikateľov</div>
            <h2 class="lnd-h2 mb-3">Posuňte svoj biznis na vyššiu úroveň</h2>
            <p class="lnd-subtitle mx-auto mb-3" style="max-width: 650px;">
                Staňte sa súčasťou platformy Lavdin. Vyberte si bezplatný profil v katalógu, samostatný rezervačný
                systém, alebo vlastný web na subdoméne – nezávisle a bez viazanosti.
            </p>
            <div class="d-flex justify-content-center gap-2 flex-wrap mb-4">
                <span class="badge rounded-pill  text-dark border px-3 py-2 small shadow-sm"><i
                        class="fas fa-store text-primary me-1"></i> Profil v katalógu</span>
                <span class="badge rounded-pill  text-dark border px-3 py-2 small shadow-sm"><i
                        class="fas fa-calendar-check text-success me-1"></i> Online rezervácie</span>
                <span class="badge rounded-pill  text-dark border px-3 py-2 small shadow-sm"><i
                        class="fas fa-globe text-info me-1"></i> Web na subdoméne</span>
            </div>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="/pre-firmy#produkty" class="btn-lnd-primary">
                    Spoznať 3 produkty <i class="fas fa-arrow-right ms-1"></i>
                </a>
                <a href="/register?type=company" class="btn-lnd-outline">
                    Pridať firmu zadarmo
                </a>
            </div>
        </div>
    </div>
</section>


<!-- Social Proof Toast -->
<div id="socialProofToast" class="toast align-items-center text-dark  border-0 shadow-lg lnd-anim" role="alert"
    aria-live="assertive" aria-atomic="true"
    style="position: fixed; bottom: 20px; left: 20px; z-index: 1055; border-radius: 12px; display: none;">
    <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-3 py-3 px-4">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                style="width: 40px; height: 40px; flex-shrink: 0;">
                <i class="fas fa-eye"></i>
            </div>
            <div>
                <p class="mb-0 fw-bold" style="font-size: 0.95rem; line-height: 1.2;">
                    <?= $social_proof_count ?? 142 ?> ľudí
                </p>
                <p class="mb-0 text-muted" style="font-size: 0.85rem;">si dnes prezrelo služby</p>
            </div>
        </div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Zavrieť"></button>
    </div>
</div>