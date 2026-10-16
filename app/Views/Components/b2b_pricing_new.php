<?php



/**
 * View: Components/b2b_pricing_new
 * B2B Pricing Matrix Component
 *
 * Architectural Role:
 * Reusable B2B pricing cards matrix showcasing Free, Pro, and Business subscription tiers
 * with pricing toggles, feature highlights, and registration CTA links.
 *
 * Layout Mode:
 * Partial component included in marketing, pricing, and onboarding views.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController or \App\Controllers\Admin\AdminBillingController.
 *
 * Layout & Partial Dependencies:
 * - Sub-components: app/Views/Components/b2b_pricing_table.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $planParam             Preselected subscription plan query parameter
 * @var bool           $is_logged_in          User authentication state
 */
?>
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
                <?php
                $benefits = [
                    ['fas fa-robot', 'Automatický Marketing', 'Systém sám pošle <strong>pripomienky</strong> pred termínom a <strong>win-back</strong> e-maily.'],
                    ['fas fa-mobile-alt', 'Vždy dostupné 24/7', 'Viac ako <strong>50% zákazníkov</strong> si robí rezervácie večer. Neprichádzajte o nich.'],
                    ['fas fa-search-location', 'Lokálna viditeľnosť', 'Váš profil zaradíme do nášho <strong>katalógu</strong>. Ľudia vás nájdu, keď hľadajú služby.'],
                ];
                foreach ($benefits as $i => $b): ?>
                <div class="col-lg-4 col-md-6 reveal-up benefit-anim-<?= $i ?>">
                    <div
                        class="lnd-benefit-item h-100 p-4 border rounded-3 bg-body shadow-sm d-flex flex-column align-items-center text-center">
                        <div class="lnd-benefit-icon mb-3 fs-1 text-primary"><i class="<?= $b[0] ?>"></i></div>
                        <h4 class="fw-bold mb-2"><?= $b[1] ?></h4>
                        <p class="text-muted mb-0"><?= $b[2] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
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
                                class="fs-6 text-muted fw-normal">/mes</span></div>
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
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>Vlastná webová
                                    subdoména</span></li>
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
                                class="fs-6 text-muted fw-normal">/mes</span></div>
                        <p class="text-muted small mb-4">Pre malé prevádzky a začínajúcich.</p>
                        <hr class="mb-4 opacity-25">
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-3 d-flex align-items-start"><i
                                    class="fas fa-check-circle text-primary mt-1 me-2"></i> <span>100 rezervácií
                                    mesačne</span></li>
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
                    <div class="card h-100 border-0 shadow-lg rounded-3 p-4 position-relative reveal-up text-white bg-primary" style="transform: scale(1.03); z-index: 2;">
                        <div class="position-absolute top-0 start-50 translate-middle badge rounded-pill px-3 py-2 border shadow-sm bg-body text-primary" style="font-size: 0.8rem;">
                            <i class="fas fa-star me-1"></i> Najobľúbenejší
                        </div>
                        <h4 class="fw-bold mb-2 mt-2 text-white text-center">PRO</h4>
                        <div class="display-4 fw-bold mb-2 text-white text-center">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('pro')['price']) ?>€<span
                                class="fs-6 text-white-50 fw-normal">/mes</span></div>
                        <p class="text-white-50 small mb-4 text-center">Pre rastúce firmy a profesionálov.</p>
                        <hr class="mb-4 opacity-25 border-white">
                        <ul class="list-unstyled mb-4 flex-grow-1 text-white">
                            <li class="mb-3 d-flex align-items-start text-white"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span class="text-white">Neobmedzené
                                    rezervácie</span></li>
                            <li class="mb-3 d-flex align-items-start text-white"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span class="text-white">Vlastný
                                    web</span></li>
                            <li class="mb-3 d-flex align-items-start text-white"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span class="text-white">Neobmedzený
                                    počet zamestnancov</span></li>
                            <li class="mb-3 d-flex align-items-start text-white"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span class="text-white">Veľká
                                    galéria</span></li>
                            <li class="mb-3 d-flex align-items-start text-white"><i
                                    class="fas fa-check-circle text-white mt-1 me-2 bg-primary rounded-circle"
                                    style="box-shadow: inset 0 0 0 2px white;"></i> <span class="text-white">Predaj
                                    produktov</span></li>
                        </ul>
                        <a href="<?= PANEL_URL ?>/register?role=company&plan=pro"
                            class="btn btn-light text-primary rounded-pill py-2 fw-bold mt-auto w-100 shadow">Vybrať
                            Pro</a>
                    </div>
                </div>

                <!-- ULTIMATE -->
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-3 p-4 position-relative reveal-up bg-warning-subtle border border-warning-subtle">
                        <h4 class="fw-bold mb-2"><i class="fas fa-crown text-warning me-2"></i>ULTIMATE</h4>
                        <div class="display-4 fw-bold mb-2 text-body">
                            <?= str_replace('.', ',', (string)\App\Core\Plans::getPlan('ultimate')['price']) ?>€<span
                                class="fs-6 text-muted fw-normal">/mes</span></div>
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
        </div>
    </section>