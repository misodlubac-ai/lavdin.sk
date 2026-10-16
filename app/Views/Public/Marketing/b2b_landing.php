<?php



/**
 * View: Public/Marketing/b2b_landing
 * B2B Merchant Acquisition Landing Page
 *
 * Architectural Role:
 * High-converting B2B landing page targeted at salon owners showcasing features, pricing packages, ROI metrics, and registration.
 *
 * Layout Mode:
 * Layout/master.php (with $is_b2blanding_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::b2bLanding() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Components: app/Views/Components/b2b_pricing_new.php
 * - Components: app/Views/Components/b2b_pricing_table.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $ticker_items          Marketing marquee ticker items
 * @var string         $armor                 CSP armor attribute
 * @var string         $current_csrf_token    CSRF protection token
 * @var iterable|object $features              Context variable
 * @var iterable       $benefits              Context variable
 * @var iterable       $steps                 Context variable
 * @var iterable       $faqs                  Context variable
 */

use App\Services\MarketingService;


$armor ??= '';
$all_top = [...$ticker_items, ...$ticker_items, ...$ticker_items];
?>

<style <?= $armor; ?>%pcs-comment-end#* />
/* ══════════════ B2B HERO & LANDING STYLES ══════════════ */
#b2b-hero {
position: relative;
padding-top: clamp(2rem, 5vh, 4rem);
padding-bottom: clamp(3rem, 6vh, 5rem);
background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
overflow: hidden;
}

.b2b-hero-glow {
position: absolute;
top: 50%;
right: 5%;
transform: translate(0, -50%);
width: 650px;
height: 650px;
background: radial-gradient(circle, rgba(13, 110, 253, 0.09) 0%, rgba(13, 202, 240, 0.04) 40%, rgba(255, 255, 255, 0)
70%);
z-index: 0;
pointer-events: none;
}

.b2b-hero-glow-left {
position: absolute;
top: 15%;
left: -10%;
width: 500px;
height: 500px;
background: radial-gradient(circle, rgba(13, 110, 253, 0.05) 0%, rgba(255, 255, 255, 0) 70%);
z-index: 0;
pointer-events: none;
}

.b2b-laptop-wrapper {
position: relative;
width: 100%;
max-width: 560px;
margin: 0 auto;
z-index: 1;
}

.b2b-laptop-img {
width: 100%;
height: auto;
display: block;
filter: drop-shadow(0 25px 40px rgba(0, 0, 0, 0.12));
transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.b2b-laptop-wrapper:hover .b2b-laptop-img {
transform: translateY(-4px) scale(1.01);
}

/* Floating Metric Badges around Hero Mockup */
.b2b-floating-stat {
position: absolute;
background: rgba(255, 255, 255, 0.96);
backdrop-filter: blur(12px);
border: 1px solid rgba(13, 110, 253, 0.15);
box-shadow: 0 14px 30px rgba(0, 0, 0, 0.09);
border-radius: 14px;
padding: 10px 18px;
display: flex;
align-items: center;
gap: 12px;
z-index: 2;
animation: floatStat 4s ease-in-out infinite;
}

.b2b-stat-top {
top: 6%;
left: -20px;
animation-delay: 0s;
}

.b2b-stat-bottom {
bottom: 8%;
right: -15px;
animation-delay: 2s;
}

@keyframes floatStat {

0%,
100% {
transform: translateY(0);
}

50% {
transform: translateY(-8px);
}
}

.b2b-stat-icon {
width: 40px;
height: 40px;
border-radius: 10px;
display: flex;
align-items: center;
justify-content: center;
font-size: 1.15rem;
}

.b2b-stat-val {
font-weight: 800;
font-size: 1.15rem;
line-height: 1.1;
color: #0f172a;
}

.b2b-stat-lbl {
font-size: 0.75rem;
color: #64748b;
font-weight: 600;
text-transform: uppercase;
letter-spacing: 0.5px;
}

/* Feature highlight cards inside Hero */
.b2b-hero-card {
background: #ffffff;
border: 1px solid rgba(0, 0, 0, 0.07);
border-radius: 14px;
padding: 1rem 1.15rem;
box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.b2b-hero-card:hover {
transform: translateY(-3px);
box-shadow: 0 10px 20px rgba(13, 110, 253, 0.08);
border-color: rgba(13, 110, 253, 0.2);
}

/* Decoupled Product cards */
.b2b-product-card {
background: #ffffff;
border: 1px solid rgba(0, 0, 0, 0.08) !important;
border-radius: 20px;
padding: 2rem;
transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1), border-color
0.3s ease;
}

.b2b-product-card:hover {
transform: translateY(-6px);
box-shadow: 0 20px 35px -10px rgba(13, 110, 253, 0.12) !important;
border-color: rgba(13, 110, 253, 0.3) !important;
}

/* Key Benefits bullets in hero */
.b2b-hero-bullets {
display: flex;
flex-direction: column;
gap: 0.85rem;
margin-bottom: 2rem;
}

.b2b-bullet-item {
display: flex;
align-items: center;
gap: 12px;
font-weight: 500;
color: #1e293b;
font-size: 1rem;
}

.b2b-bullet-icon {
width: 32px;
height: 32px;
border-radius: 50%;
background: rgba(13, 110, 253, 0.1);
color: #0d6efd;
display: flex;
align-items: center;
justify-content: center;
font-size: 0.9rem;
flex-shrink: 0;
}

@media (max-width: 991.98px) {
#b2b-hero {
padding-top: 1.5rem !important;
padding-bottom: 2.5rem !important;
text-align: center;
}

.b2b-hero-bullets {
max-width: 440px;
margin-left: auto;
margin-right: auto;
text-align: left;
}

.b2b-floating-stat {
display: none;
}

.b2b-laptop-wrapper {
max-width: 380px;
margin-top: 1.5rem;
margin-bottom: 1.5rem;
}
}
</style>

<div class="container-fluid py-0 px-0 lavdin-campaign lnd-marketing-campaign" id="marketing-campaign">

    <?php if ($is_android_app ?? false): ?>
    <a href="#b2b-hero" class="lnd-slideup-pulltab text-decoration-none" aria-label="Posunúť na obsah">
        <i class="fas fa-chevron-up bouncing-arrow"></i>
    </a>
    <?php endif; ?>

    <!-- ══════════════ HERO SECTION ══════════════ -->
    <section class="custom-light-hero" id="b2b-hero" data-block="b2b-hero">
        <div class="hero-bg-shapes"></div>
        <div class="b2b-hero-glow"></div>
        <div class="b2b-hero-glow-left"></div>
        <div class="container position-relative z-1 h-100">
            <div class="row align-items-center h-100 g-4 g-lg-5">
                <div class="col-lg-7 pb-lg-4 text-center text-lg-start">
                    <div class="lnd-badge reveal-up mb-3"><span class="dot" aria-hidden="true"></span> Lavdin pre firmy
                        a podnikateľov</div>
                    <h1 class="display-4 fw-bold mb-3 mb-lg-4 reveal-up"
                        style="color: #050a12; letter-spacing: -1px; line-height: 1.15;">
                        Kompletný systém<br>
                        <span class="text-primary text-gradient-primary">pre moderné podnikanie</span>
                    </h1>
                    <p class="lead text-muted mb-3 mb-lg-4 mx-auto mx-lg-0 reveal-up"
                        style="max-width: 580px; font-size: clamp(1rem, 1.8vw, 1.15rem); line-height: 1.6;">
                        Všetko, čo vaše podnikanie potrebuje online, na jednom mieste. S Lavdinom zviditeľníte svoju
                        firmu vo vyhľadávači, zjednodušíte objednávanie cez rezervačný systém a predstavíte sa vlastným
                        webom. Vyberte si presne to, čo potrebujete dnes, a ďalšie možnosti pridajte, keď príde čas
                        rásť.
                    </p>

                    <!-- Laptop Reservation Mockup (Mobile Only) -->
                    <div class="campaign-mascot-wrapper mx-auto d-lg-none reveal-up" style="transition-delay: 0.15s;">
                        <div class="campaign-mascot-glow"></div>
                        <img class="img-fluid campaign-mascot-img" src="/assets/images/kampan/rezerv-laptop.webp"
                            srcset="/assets/images/kampan/rezerv-laptop-mobile.webp 600w, /assets/images/kampan/rezerv-laptop.webp 1600w"
                            sizes="(max-width: 768px) 300px, 480px"
                            alt="Online rezervačný systém Lavdin v smartfóne a počítači" width="1122" height="1402"
                            fetchpriority="high">
                    </div>

                    <!-- Mobile Action Buttons (Visible only on mobile directly below hero image) -->
                    <div class="campaign-hero-btns-mobile d-lg-none reveal-up" style="transition-delay: 0.2s;">
                        <a href="#produkty"
                            class="btn btn-primary rounded-pill shadow-sm fw-bold d-flex align-items-center justify-content-center">
                            Vybrať riešenie pre moju firmu
                            <i class="fas fa-arrow-down ms-2"></i>
                        </a>
                        <a href="#ako-to-funguje"
                            class="btn btn-outline-primary rounded-pill fw-bold d-flex align-items-center justify-content-center">
                            Pozrieť, ako Lavdin funguje
                            <i class="fas fa-chevron-down ms-2"></i>
                        </a>
                        <div class="text-center mt-2">
                            <a href="<?= PANEL_URL ?>/register?type=company"
                                class="small text-muted text-decoration-none">
                                Alebo sa zaregistrujte priamo &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Key Benefits List -->
                    <ul class="list-unstyled d-flex flex-column gap-3 mb-4 mb-lg-5 fw-medium text-dark text-start campaign-benefits-list b2b-hero-bullets mx-lg-0 reveal-up"
                        style="transition-delay: 0.25s;">
                        <li class="d-flex align-items-center">
                            <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle me-3"
                                style="width: 28px; height: 28px; font-size: 0.8rem; flex-shrink: 0;"><i
                                    class="fas fa-clock"></i></div>
                            <span>Online rezervácie 24/7 bez zdvíhania telefónu</span>
                        </li>
                        <li class="d-flex align-items-center">
                            <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle me-3"
                                style="width: 28px; height: 28px; font-size: 0.8rem; flex-shrink: 0;"><i
                                    class="fas fa-search-location"></i></div>
                            <span>Noví zákazníci z vášho okolia vo vyhľadávači služieb</span>
                        </li>
                        <li class="d-flex align-items-center">
                            <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle me-3"
                                style="width: 28px; height: 28px; font-size: 0.8rem; flex-shrink: 0;"><i
                                    class="fas fa-cubes"></i></div>
                            <span>3 samostatné nástroje – platíte len za to, čo skutočne potrebujete</span>
                        </li>
                    </ul>

                    <!-- 3 Highlight Cards -->
                    <div class="row g-3 mb-4 reveal-up text-start" style="transition-delay: 0.3s;">
                        <div class="col-sm-4">
                            <div
                                class="p-3  rounded-3 h-100 shadow-sm d-flex flex-column border border-light b2b-hero-card">
                                <div class="text-primary fs-5 mb-2"><i class="fas fa-bolt"></i></div>
                                <h3 class="h6 fw-bold mb-1 text-dark">Nastavenie za 15 min</h3>
                                <p class="small text-muted mb-0 lh-sm">Profil a služby spustíte rýchlo aj priamo z
                                    mobilu.</p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div
                                class="p-3  rounded-3 h-100 shadow-sm d-flex flex-column border border-light b2b-hero-card">
                                <div class="text-primary fs-5 mb-2"><i class="fas fa-bell"></i></div>
                                <h3 class="h6 fw-bold mb-1 text-dark">Pripomienky termínov</h3>
                                <p class="small text-muted mb-0 lh-sm">Automatické SMS a e-maily rapídne znižujú
                                    výpadky.</p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div
                                class="p-3  rounded-3 h-100 shadow-sm d-flex flex-column border border-light b2b-hero-card">
                                <div class="text-primary fs-5 mb-2"><i class="fas fa-percentage"></i></div>
                                <h3 class="h6 fw-bold mb-1 text-dark">0 % provízia</h3>
                                <p class="small text-muted mb-0 lh-sm">Všetky tržby od klientov ostávajú 100% vám.</p>
                            </div>
                        </div>
                    </div>

                    <p class="small text-muted mb-4 fw-medium reveal-up text-center text-lg-start"
                        style="transition-delay: 0.35s;">
                        <i class="fas fa-check-circle text-primary me-1"></i> Vyhľadávanie, kalendár a vlastný web
                        <strong>na jednom mieste.</strong>
                    </p>

                    <!-- Desktop Action Buttons (Visible only on desktop) -->
                    <div class="d-none d-lg-flex flex-wrap gap-3 mt-4 reveal-up align-items-center"
                        style="transition-delay: 0.4s;">
                        <a href="#produkty"
                            class="btn btn-primary px-4 py-2 rounded-pill shadow-sm fw-bold d-inline-flex align-items-center">
                            Vybrať riešenie pre moju firmu <i class="fas fa-arrow-down ms-2"></i>
                        </a>
                        <a href="#ako-to-funguje"
                            class="btn btn-outline-primary px-4 py-2 rounded-pill fw-bold d-inline-flex align-items-center">
                            Pozrieť, ako Lavdin funguje <i class="fas fa-chevron-down ms-2"></i>
                        </a>
                        <div class="w-100 mt-1">
                            <a href="<?= PANEL_URL ?>/register?type=company"
                                class="small text-muted text-decoration-none">
                                Alebo sa zaregistrujte priamo &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Laptop Mockup on Desktop (Visible only on desktop) -->
                <div class="col-lg-5 text-center position-relative d-none d-lg-block">
                    <div
                        class="reveal-up hero-mock-anim text-center h-100 d-flex align-items-end justify-content-center campaign-desktop-mascot-wrap b2b-laptop-wrapper">
                        <!-- Floating Stat Badge Top -->
                        <div class="b2b-floating-stat b2b-stat-top">
                            <div class="b2b-stat-icon bg-primary bg-opacity-10 text-primary"><i
                                    class="fas fa-rocket"></i></div>
                            <div class="text-start">
                                <div class="b2b-stat-val text-primary">15 min</div>
                                <div class="b2b-stat-lbl">Rýchly štart</div>
                            </div>
                        </div>

                        <!-- Main Laptop Image -->
                        <img class="hero-person img-fluid b2b-laptop-img" src="/assets/images/landing/deskmob.png"
                            alt="Lavdin - Online rezervačný systém pre firmy" width="1122" height="1402"
                            fetchpriority="high">

                        <!-- Floating Stat Badge Bottom -->
                        <div class="b2b-floating-stat b2b-stat-bottom">
                            <div class="b2b-stat-icon bg-success bg-opacity-10 text-success"><i
                                    class="fas fa-calendar-check"></i></div>
                            <div class="text-start">
                                <div class="b2b-stat-val text-success">24/7</div>
                                <div class="b2b-stat-lbl">Rezervácie online</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ TOP TICKER (Trust Bar) ══════════════ -->
    <div class="lnd-ticker-wrap-top ticker-wrap-top-style">
        <div class="lnd-ticker ticker-top-inner">
            <div class="lnd-ticker-track">
                <?php foreach ($all_top as $it): ?>
                <span class="lnd-ticker-item"><i class="fas fa-check-circle text-primary"></i>
                    <?= $it; ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ══════════════ 3 DECOUPLED PRODUCTS SHOWCASE ══════════════ -->
    <section id="produkty" class="lnd-section py-5" aria-labelledby="products-showcase-title"
        style="background: linear-gradient(180deg, rgba(248, 250, 252, 0.95) 0%, rgba(241, 245, 249, 0.98) 100%);">
        <div class="container py-4">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label"><i class="fas fa-cubes text-primary" aria-hidden="true"></i> Nezávislé
                    produkty</div>
                <h2 class="lnd-h2" id="products-showcase-title">3 samostatné nástroje pre váš rast.<br><span
                        class="text-gradient-primary">Vyberte si len to, čo skutočne potrebujete.</span></h2>
                <p class="lnd-subtitle mx-auto" style="max-width: 720px;">
                    Už žiadne viazané a neprehľadné balíky. V Lavdine môžete využívať každý produkt samostatne bez
                    nutnosti aktivovať ostatné, alebo ich kedykoľvek prepojiť do jedného silného ekosystému.
                </p>
                <div class="d-flex justify-content-center gap-3 mt-4">
                    <a href="<?= PANEL_URL ?>/register?type=company"
                        class="btn btn-primary rounded-pill px-4 py-2">Registrácia firmy</a>
                    <a href="#cennik" class="btn btn-outline-secondary rounded-pill px-4 py-2">Zobraziť cenník</a>
                </div>
            </div>

            <div class="row g-4 justify-content-center">
                <?php
                $decoupled_products = $products ?? MarketingService::getDecoupledProducts();
foreach ($decoupled_products as $idx => $prod):
    ?>
                <div class="col-lg-4 col-md-6">
                    <div
                        class="card h-100 border-0 shadow-sm rounded-4 p-4 d-flex flex-column  position-relative b2b-product-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rounded-3 p-3 bg-light d-inline-flex align-items-center justify-content-center"
                                style="width: 52px; height: 52px;">
                                <i class="<?= $prod['icon'] ?> fs-4"></i>
                            </div>
                            <span
                                class="badge rounded-pill px-3 py-2 fw-medium <?= $prod['badge_class'] ?>"><?= $prod['badge'] ?></span>
                        </div>

                        <h3 class="h5 fw-bold text-dark mb-1">
                            <?= htmlspecialchars($prod['name']) ?>
                        </h3>
                        <div class="text-muted small fw-medium mb-3">
                            <code
                                class="text-primary px-2 py-1 rounded bg-light"><?= htmlspecialchars($prod['url_pattern']) ?></code>
                        </div>

                        <p class="text-muted small mb-4 flex-grow-0" style="line-height: 1.6;">
                            <?= htmlspecialchars($prod['desc']) ?>
                        </p>

                        <div class="border-top pt-3 mb-4 flex-grow-1">
                            <div class="small fw-bold text-uppercase text-muted mb-2"
                                style="font-size: 0.75rem; letter-spacing: 0.5px;">Hlavné výhody:</div>
                            <ul class="list-unstyled mb-0 small text-muted">
                                <?php foreach ($prod['features'] as $feat): ?>
                                <li class="d-flex align-items-start gap-2 mb-2">
                                    <i class="fas fa-check-circle text-success mt-1 flex-shrink-0"></i>
                                    <span><?= htmlspecialchars($feat) ?></span>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="pt-2">
                            <a href="<?= htmlspecialchars($prod['cta_url']) ?>"
                                class="btn <?= $prod['id'] === 'booking' ? 'btn-primary' : 'btn-outline-primary' ?> w-100 rounded-pill py-2 fw-medium">
                                <?= htmlspecialchars($prod['cta_text']) ?>
                                <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                            <?php if (!empty($prod['cta2_url'])): ?>
                            <a href="<?= htmlspecialchars($prod['cta2_url']) ?>"
                                class="btn <?= $prod['id'] === 'booking' ? 'btn-primary' : 'btn-outline-primary' ?> w-100 rounded-pill py-2 fw-medium mt-2">
                                <?= htmlspecialchars($prod['cta2_text'] ?? '') ?>
                                <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Záverečný blok sekcie produktov -->
            <div class="card mt-5 text-center reveal-up p-4 p-md-5 rounded-4 border shadow-sm mx-auto"
                style="max-width: 820px;">
                <h3 class="h4 fw-bold text-dark mb-2">Stačí si vybrať, čo potrebujete</h3>
                <p class="text-muted mb-4 mx-auto" style="max-width: 640px; font-size: 1.05rem;">
                    Začnite firemným profilom, pridajte rezervácie alebo si vytvorte vlastný web. Jednotlivé možnosti
                    môžete využívať samostatne aj spolu — podľa toho, čo vášmu podnikaniu pomôže najviac.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= PANEL_URL ?>/register?type=company"
                        class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                        Vybrať riešenie <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
                <div class="mt-3">
                    <span class="text-muted small"><i class="fas fa-shield-alt text-primary me-1"></i> Každý produkt
                        môžete kedykoľvek neskôr aktivovať alebo deaktivovať v administrácii na 1 klik.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ FEATURES ══════════════ -->
    <section id="funkcie" class="lnd-section lnd-features-bg" aria-labelledby="features-title">
        <div class="container">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label"><i class="fas fa-info-circle" aria-hidden="true"></i> Čo je Lavdin</div>
                <h2 class="lnd-h2" id="features-title">Google už nie je jediné miesto,<br> kde vás zákazníci hľadajú
                </h2>
                <p class="lnd-subtitle mx-auto">
                    Ľudia dnes hľadajú rýchlo. Chcú vidieť, kto je v okolí, aké služby ponúka, kde sa nachádza a či sa
                    mu dá jednoducho ozvať.
                </p>
            </div>
            <div class="row g-4 mt-4">
                <?php foreach ($features as $i => $f): ?>
                <div class="col-lg-4 col-md-6">
                    <article class="glass-card d-flex flex-column reveal-up feat-anim-<?= $i ?>">
                        <div class="lnd-feat-icon" aria-hidden="true"><i class="<?= $f['icon'] ?>"></i>
                        </div>
                        <h3 class="lnd-feat-title">
                            <?= $f['title'] ?>
                        </h3>
                        <p class="lnd-feat-desc">
                            <?= $f['desc'] ?>
                        </p>
                        <div>
                            <span class="lnd-feat-chip">
                                <i class="fas fa-chart-line" aria-hidden="true"></i>
                                <span class="chip-stat"><?= $f['stat'] ?></span>
                                <?= $f['stat_label'] ?>
                            </span>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ══════════════ STEPS ══════════════ -->
    <section id="ako-to-funguje" class="lnd-section lnd-steps-bg" aria-labelledby="steps-title">
        <div class="container">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label"><i class="fas fa-rocket" aria-hidden="true"></i> Ako to funguje</div>
                <h2 class="lnd-h2" id="steps-title">Pridanie prevádzky za pár minút</h2>
                <p class="lnd-subtitle mx-auto">Stačí vyplniť základné údaje. Profil potom môže slúžiť ako jednoduchá
                    prezentácia alebo ako vstup do kompletného rezervačného systému.</p>
            </div>
            <div class="row g-4 lnd-steps-track mt-4">
                <?php foreach ($steps as $i => $step): ?>
                <div class="col-lg-4">
                    <article class="glass-card glass-card-step reveal-up step-anim-<?= $i ?>">
                        <div class="step-num-wrap">
                            <div class="lnd-step-num" aria-hidden="true">
                                <?= $step[0] ?>
                            </div>
                        </div>
                        <h3 class="lnd-step-title fw-bold mb-3">
                            <?= $step[1] ?>
                        </h3>
                        <p class="lnd-feat-desc" style="margin-bottom:0;">
                            <?= $step[2] ?>
                        </p>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ══════════════ PRE KOHO + SIDE HUSTLE ══════════════ -->
    <section id="pre-koho" class="lnd-section" aria-labelledby="pre-koho-title">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 reveal-up">
                    <div class="lnd-section-label"><i class="fas fa-user-check" aria-hidden="true"></i> Pre koho je
                        vhodný</div>
                    <h2 class="lnd-h2 pre-koho-title" id="pre-koho-title">Pre služby, ktoré ľudia<br>hľadajú lokálne.
                    </h2>
                    <p class="lnd-subtitle" style="margin-bottom: 1.5rem;">
                        Lavdin je vhodný pre samostatných podnikateľov, menšie prevádzky aj firmy, ktoré chcú dostať
                        viac dopytov bez zložitého marketingu.
                    </p>
                    <div class="pre-koho-grid" role="list">
                        <?php foreach ([['fas fa-cut', 'Kaderníctva a barberi'], ['fas fa-spa', 'Masáže a wellness'], ['fas fa-hand-sparkles', 'Kozmetika a nechty'], ['fas fa-dumbbell', 'Fitness tréneri'], ['fas fa-bone', 'Fyzioterapia'], ['fas fa-tools', 'Remeslá a servis'], ['fas fa-graduation-cap', 'Kurzy a doučovanie'], ['fas fa-camera', 'Foto, video, eventy']] as $cat): ?>
                        <div class="lnd-cat-item" role="listitem">
                            <div class="cat-icon-wrap"><i class="<?= $cat[0] ?>"></i></div>
                            <?= $cat[1] ?>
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
                        <p class="lnd-side-hustle-box-text">Nehľadajú vždy presný názov podniku. Hľadajú „masáž Zvolen“,
                            „barber dnes“ alebo „fyzioterapia v okolí“.</p>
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

    <!-- ══════════════ WHY US ══════════════ -->
    <section id="preco-my" class="lnd-section" aria-labelledby="why-us-title">
        <div class="container position-relative z-1">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label"><i class="fas fa-check-circle" aria-hidden="true"></i> Prečo práve my
                </div>
                <h2 class="lnd-h2 mb-4" id="why-us-title">Vyriešte to elegantne,<br><span
                        class="text-gradient-primary">online!</span></h2>
            </div>
            <div class="row justify-content-center g-4">
                <?php foreach ($benefits as $i => $b): ?>
                <div class="col-lg-4 col-md-6 reveal-up benefit-anim-<?= $i ?>">
                    <div
                        class="lnd-benefit-item h-100 p-4 border rounded-4 bg-body shadow-sm d-flex flex-column align-items-center text-center">
                        <div class="lnd-benefit-icon mb-3 fs-1 text-primary"><i class="<?= $b[0] ?>"></i></div>
                        <h4 class="fw-bold mb-2"><?= $b[1] ?></h4>
                        <p class="text-muted mb-0"><?= $b[2] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ══════════════ PRE ZÁKAZNÍKOV ══════════════ -->
    <section id="pre-zakaznikov" class="lnd-section py-5 bg-light" aria-labelledby="pre-zakaznikov-title">
        <div class="container py-4">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label"><i class="fas fa-users text-primary" aria-hidden="true"></i> Pre
                    zákazníkov</div>
                <h2 class="lnd-h2" id="pre-zakaznikov-title">Prečo hľadať služby <span class="text-gradient-primary">na
                        Lavdine</span></h2>
                <p class="lnd-subtitle mx-auto" style="max-width: 720px;">
                    Lavdin vám pomôže nájsť služby vo vašom okolí, porovnať ponuky, pozrieť si profily prevádzok a
                    jednoducho si rezervovať termín. Všetko prehľadne na jednom mieste.
                </p>
            </div>


            <div class="row g-4 justify-content-center">
                <!-- KARTIČKA 1 -->
                <div class="col-lg-4 col-md-6 reveal-up">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 ">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rounded-3 p-3 bg-light text-primary d-inline-flex align-items-center justify-content-center"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-map-marker-alt fs-5"></i>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 bg-primary-subtle text-primary fw-medium">+ rýchle
                                hľadanie</span>
                        </div>
                        <h3 class="h5 fw-bold text-dark mb-2">Služby vo vašom okolí</h3>
                        <p class="text-muted small mb-0" style="line-height: 1.6;">
                            Nájdite kaderníctva, masáže, barberov, trénerov aj ďalšie služby podľa mesta a kategórie.
                        </p>
                    </div>
                </div>

                <!-- KARTIČKA 2 -->
                <div class="col-lg-4 col-md-6 reveal-up">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 ">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rounded-3 p-3 bg-light text-info d-inline-flex align-items-center justify-content-center"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-images fs-5"></i>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 bg-info-subtle text-info fw-medium">+ viac
                                informácií</span>
                        </div>
                        <h3 class="h5 fw-bold text-dark mb-2">Profily, fotky a kontakty</h3>
                        <p class="text-muted small mb-0" style="line-height: 1.6;">
                            Pozrite si ponuku služieb, cenník, otváracie hodiny, galériu aj kontaktné údaje na jednom
                            profile.
                        </p>
                    </div>
                </div>

                <!-- KARTIČKA 3 -->
                <div class="col-lg-4 col-md-6 reveal-up">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 ">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rounded-3 p-3 bg-light text-success d-inline-flex align-items-center justify-content-center"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-calendar-check fs-5"></i>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 bg-success-subtle text-success fw-medium">24/7
                                rezervácia</span>
                        </div>
                        <h3 class="h5 fw-bold text-dark mb-2">Jednoduchá rezervácia</h3>
                        <p class="text-muted small mb-0" style="line-height: 1.6;">
                            Vyberte si službu a rezervujte si termín online bez zbytočného telefonovania.
                        </p>
                    </div>
                </div>

                <!-- KARTIČKA 4 -->
                <div class="col-lg-4 col-md-6 reveal-up">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 ">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rounded-3 p-3 bg-light text-warning d-inline-flex align-items-center justify-content-center"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-balance-scale fs-5"></i>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 bg-warning-subtle text-warning fw-medium">+ lepší
                                výber</span>
                        </div>
                        <h3 class="h5 fw-bold text-dark mb-2">Prehľadné porovnanie</h3>
                        <p class="text-muted small mb-0" style="line-height: 1.6;">
                            Rýchlo zistíte, kto je vo vašom okolí, čo ponúka a ktorý termín vám vyhovuje najviac.
                        </p>
                    </div>
                </div>

                <!-- KARTIČKA 5 -->
                <div class="col-lg-4 col-md-6 reveal-up">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 ">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rounded-3 p-3 bg-light text-primary d-inline-flex align-items-center justify-content-center"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-shield-alt fs-5"></i>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 bg-primary-subtle text-primary fw-medium">+ väčšia
                                istota</span>
                        </div>
                        <h3 class="h5 fw-bold text-dark mb-2">Viac dôvery</h3>
                        <p class="text-muted small mb-0" style="line-height: 1.6;">
                            Kompletné profily, fotky prevádzok a jasné informácie vám pomôžu rozhodnúť sa istejšie.
                        </p>
                    </div>
                </div>

                <!-- KARTIČKA 6 -->
                <div class="col-lg-4 col-md-6 reveal-up">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 ">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rounded-3 p-3 bg-light text-secondary d-inline-flex align-items-center justify-content-center"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-layer-group fs-5"></i>
                            </div>
                            <span
                                class="badge rounded-pill px-3 py-2 bg-secondary-subtle text-secondary fw-medium">menej
                                hľadania</span>
                        </div>
                        <h3 class="h5 fw-bold text-dark mb-2">Všetko na jednom mieste</h3>
                        <p class="text-muted small mb-0" style="line-height: 1.6;">
                            Objavovanie služieb, rezervácia, kontakt aj dôležité informácie bez hľadania na viacerých
                            stránkach.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Záverečný text bloku pre zákazníkov -->
            <div class="mt-4 text-center reveal-up">
                <span class="badge rounded-pill px-3 py-2  text-muted border shadow-xs">
                    <i class="fas fa-sparkles text-warning me-1"></i> Nové profily a služby neustále pribúdajú.
                </span>
            </div>
        </div>
    </section>

    <!-- ══════════════ B2B TESTIMONIALS ══════════════ -->
    <section id="referencie" class="py-5 bg-body">
        <div class="container py-5 reveal-up">
            <h2 class="text-center fw-bold display-6 mb-5 text-body" style="letter-spacing: -1px;">Čo hovoria naši <span
                    class="text-primary">partneri</span></h2>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="p-4 bg-body-tertiary rounded-4 h-100 d-flex flex-column border border-subtle">
                        <div class="text-warning fs-5 mb-3">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i
                                class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="fs-5 text-body mb-4 fst-italic">"Predtým som strávil hodinu denne na telefóne. Teraz
                            sa klienti objednajú sami aj o polnoci a mne len pípne notifikácia."</p>
                        <div class="d-flex align-items-center gap-3 mt-auto">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-cut"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-body">Peter, Barber Shop</div>
                                <div class="small text-muted">Používa PRO balík</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 bg-body-tertiary rounded-4 h-100 d-flex flex-column border border-subtle">
                        <div class="text-warning fs-5 mb-3">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i
                                class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="fs-5 text-body mb-4 fst-italic">"Ako fyzioterapeutovi mi Lavdin priniesol nielen
                            systém v kalendári, ale aj nových klientov priamo z okolia, ktorí hľadali voľný termín."</p>
                        <div class="d-flex align-items-center gap-3 mt-auto">
                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-bone"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-body">MUDr. Kováč</div>
                                <div class="small text-muted">Fyziocentrum</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 bg-body-tertiary rounded-4 h-100 d-flex flex-column border border-subtle">
                        <div class="text-warning fs-5 mb-3">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i
                                class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="fs-5 text-body mb-4 fst-italic">"Nemusela som platiť stovky eur za vlastný web s
                            e-shopom. Lavdin mi poskytol všetko, predávam kurzy jogy a podložky na jednom mieste."</p>
                        <div class="d-flex align-items-center gap-3 mt-auto">
                            <div class="bg-warning text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                style="width: 48px; height: 48px;">
                                <i class="fas fa-leaf"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-body">Jana M.</div>
                                <div class="small text-muted">Joga štúdio</div>
                            </div>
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
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 position-relative reveal-up bg-body">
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
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 position-relative reveal-up bg-body">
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
                    <div class="card h-100 border-0 rounded-4 p-4 position-relative reveal-up text-white bg-primary"
                        style="transform: scale(1.03); z-index: 2;">
                        <div class="text-center mb-3">
                            <span class="badge rounded-pill text-primary px-3 py-2 border shadow-sm bg-body"
                                style="font-size: 0.8rem;">
                                <i class="fas fa-star me-1"></i> Najobľúbenejší
                            </span>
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
                        class="card h-100 border-0 shadow-sm rounded-4 p-4 position-relative reveal-up bg-warning-subtle border border-warning-subtle">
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
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="min-width: 900px;">
                            <thead class="bg-body-tertiary">
                                <tr>
                                    <th class="py-4 px-4 border-0 fs-5">Funkcia</th>
                                    <th class="py-4 px-3 border-0 text-center bg-body" style="width: 18%;">
                                        <i class="fas fa-paper-plane text-muted me-2"></i><br>FREE<br>
                                        <span class="badge bg-secondary text-white mt-2 fw-normal rounded-pill">Na
                                            vyskúšanie</span>
                                    </th>
                                    <th class="py-4 px-3 border-0 text-center bg-body-tertiary" style="width: 18%;">
                                        <i class="fas fa-seedling text-primary me-2"></i><br>STARTER<br>
                                        <span
                                            class="badge bg-primary bg-opacity-10 text-primary mt-2 fw-normal rounded-pill">Pre
                                            jednotlivca</span>
                                    </th>
                                    <th class="py-4 px-3 border-0 text-center text-white bg-primary"
                                        style="width: 18%;">
                                        <div class="badge text-primary mb-2 rounded-pill shadow-sm bg-body">
                                            Najpopulárnejší</div><br>
                                        <i class="fas fa-chart-line me-2"></i><br>PRO<br>
                                        <span
                                            class="badge border border-white text-white mt-2 fw-normal rounded-pill">Pre
                                            rast</span>
                                    </th>
                                    <th class="py-4 px-3 border-0 text-center text-white bg-dark" style="width: 18%;">
                                        <div class="badge bg-warning text-body mb-2 rounded-pill shadow-sm">Pre
                                            náročných</div><br>
                                        <i class="fas fa-crown text-warning me-2"></i><br>ULTIMATE<br>
                                        <span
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
    $name = $f[0];
    $icon = $f[1];
    ?>
                                <tr>
                                    <td class="py-3 px-4 border-bottom">
                                        <i class="fas <?= $icon ?> text-muted me-3"
                                            style="width: 20px; text-align: center;"></i>
                                        <span class="fw-medium text-body"><?= $name ?></span>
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
                        class="bg-body-tertiary p-3 text-muted small d-flex flex-column flex-md-row align-items-center justify-content-between gap-2">
                        <div><i class="fas fa-info-circle me-2"></i> Neobmedzená galéria = marketingové označenie,
                            chránená štandardnými fair-use pravidlami.</div>
                        <div><i class="fas fa-shield-alt me-2"></i> Všetky balíky zahŕňajú 21 dní plného testovania
                            zadarmo.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ COMPARISON CALCULATOR ══════════════ -->
    <section id="calculator" class="lnd-section pb-0 lnd-features-bg" aria-labelledby="calc-title">
        <div class="container">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label"><i class="fas fa-calculator" aria-hidden="true"></i> Zistite, koľko
                    ušetríte</div>
                <h2 class="lnd-h2" id="calc-title">Prečo platiť viac za menej?</h2>
                <p class="lnd-subtitle mx-auto">Zlúčte všetky nástroje do jedného a sledujte, ako vaše náklady klesajú.
                </p>
            </div>
            <div class="row g-4 align-items-center justify-content-center reveal-up">
                <div class="col-lg-5">
                    <div class="lnd-calc-card without-lavdin">
                        <h3 class="calc-card-title text-muted">Bez Lavdin</h3>
                        <div class="calc-item">
                            <span><i class="fas fa-laptop me-2"></i> Webstránka (Wix/WP)</span>
                            <span class="calc-cost">~ 20 € / mes.</span>
                        </div>
                        <div class="calc-item">
                            <span><i class="far fa-calendar-check me-2"></i> Rezervačný systém</span>
                            <span class="calc-cost">~ 15 € / mes.</span>
                        </div>
                        <div class="calc-item">
                            <span><i class="fas fa-bullhorn me-2"></i> Zaradenie do katalógov</span>
                            <span class="calc-cost">~ 30 € / mes.</span>
                        </div>
                        <div class="calc-item">
                            <span><i class="fas fa-star me-2"></i> Systém hodnotení</span>
                            <span class="calc-cost text-muted small">Len Google</span>
                        </div>
                        <div class="calc-total text-muted">Spolu: ~ 65 € / mesačne</div>
                    </div>
                </div>
                <div class="col-lg-2 text-center d-none d-lg-block">
                    <div class="calc-vs">VS</div>
                </div>
                <div class="col-lg-5">
                    <div class="lnd-calc-card with-lavdin">
                        <div class="calc-badge">Odporúčané</div>
                        <h3 class="calc-card-title text-primary">S Lavdin</h3>
                        <div class="calc-item">
                            <span class="fw-bold"><i class="fas fa-check-circle text-success me-2"></i> Všetko v jednom
                                (PRO)</span>
                            <span class="calc-cost fw-bold text-primary">5 € / mes.</span>
                        </div>
                        <div class="calc-features mt-3">
                            <span class="calc-feat-pill"><i class="fas fa-check"></i> Vlastný web</span>
                            <span class="calc-feat-pill"><i class="fas fa-check"></i> Rezervácie</span>
                            <span class="calc-feat-pill"><i class="fas fa-check"></i> Klienti</span>
                            <span class="calc-feat-pill"><i class="fas fa-check"></i> Vyhľadávač</span>
                        </div>
                        <div class="calc-total bg-primary-subtle text-primary" style="font-weight: 800;">Spolu: len 5 €
                            / mesačne!</div>
                    </div>
                </div>
            </div>
            <div class="row mt-5 mb-5 pb-4">
                <div class="col-12 text-center reveal-up">
                    <div class="savings-counter-wrap">
                        Zostane vám vo vrecku: <span class="savings-counter">720 €</span> ročne
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ FAQ ══════════════ -->
    <section id="faq" class="lnd-section" aria-labelledby="faq-title">
        <div class="container">
            <div class="text-center mb-5 reveal-up">
                <div class="lnd-section-label"><i class="fas fa-question-circle" aria-hidden="true"></i> Časté otázky
                </div>
                <h2 class="lnd-h2" id="faq-title">Máte otázky? My máme odpovede.</h2>
            </div>
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <?php foreach ($faqs as $i => $faq): ?>
                    <div class="lnd-faq-item reveal-up <?= $i === 0 ? 'open' : '' ?>" data-faq>
                        <button type="button" class="lnd-faq-btn" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>">
                            <span><?= $faq['q'] ?></span>
                            <div class="icon" aria-hidden="true"><i class="fas fa-plus"></i></div>
                        </button>
                        <div class="lnd-faq-body" role="region" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
                            <?= $faq['a'] ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ FINAL CTA ══════════════ -->
    <section id="cta" class="lnd-final-cta" aria-labelledby="final-cta-title">
        <div class="container position-relative z-1">
            <div class="lnd-final-cta-inner">
                <div class="lnd-badge reveal-up"><span class="dot" aria-hidden="true"></span> Začnite ešte dnes</div>
                <h2 class="lnd-final-cta-h reveal-up" id="final-cta-title">
                    Pridajte svoju prevádzku<br>do novej éry <span class="final-cta-gradient-text">vyhľadávania
                        služieb</span>
                </h2>
                <p class="lnd-final-cta-sub reveal-up">
                    Nečakajte, kým vás zákazník nájde náhodou. Dajte mu jasné miesto, kde uvidí vašu službu, lokalitu,
                    kontakt a možnosť rezervácie.
                </p>
                <div class="reveal-up mt-5">
                    <a href="<?= PANEL_URL ?>/register?type=company" class="btn-premium final-cta-btn">
                        Vytvoriť firemný profil zadarmo <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="lnd-final-cta-trust reveal-up">
                    <div class="lnd-final-cta-trust-item"><i class="fas fa-check-circle"></i> Žiadna kreditná karta
                    </div>
                    <div class="lnd-final-cta-trust-item"><i class="fas fa-shield-alt"></i> 99.9% uptime</div>
                    <div class="lnd-final-cta-trust-item"><i class="fas fa-headset"></i> Podpora v SK</div>
                    <div class="lnd-final-cta-trust-item"><i class="fas fa-star"></i> 21 dní zadarmo</div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ TICKER (Bottom) ══════════════ -->
    <div id="tickerWrap" class="ticker-wrap-bottom">
        <div id="mainTicker" class="lnd-ticker ticker-top-inner">
            <div class="lnd-ticker-track">
                <?php foreach ($all_top as $it): ?>
                <span class="lnd-ticker-item"><i class="fas fa-check-circle text-primary"></i>
                    <?= $it ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>