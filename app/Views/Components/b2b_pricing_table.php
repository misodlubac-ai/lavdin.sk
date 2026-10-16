<?php

/**
 * View: Components/b2b_pricing_table
 * B2B Detailed Features Comparison Table
 *
 * Architectural Role:
 * Comprehensive feature-by-feature matrix comparing Free, Pro, and Business tiers
 * across booking rules, staff management, marketing automation, and analytics.
 *
 * Layout Mode:
 * Partial component included within pricing sections and marketing landing pages.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController via View::render().
 *
 * Layout & Partial Dependencies:
 * - Parent Component: app/Views/Components/b2b_pricing_new.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $currency              Active currency symbol
 */
?>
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
                <div class="card border-0 shadow-sm rounded-3 overflow-hidden" style="background: white;">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="min-width: 900px;">
                            <thead class="bg-light">
                                <tr>
                                    <th class="py-4 px-4 border-0 fs-5">Funkcia</th>
                                    <th class="py-4 px-3 border-0 text-center" style="width: 18%;;">
                                        <i class="fas fa-paper-plane text-muted me-2"></i><br>FREE<br><span
                                            class="badge bg-secondary text-white mt-2 fw-normal rounded-pill">Na
                                            vyskúšanie</span></th>
                                    <th class="py-4 px-3 border-0 text-center" style="width: 18%; background: #f1f5f9;">
                                        <i class="fas fa-seedling text-primary me-2"></i><br>STARTER<br><span
                                            class="badge bg-primary bg-opacity-10 text-primary mt-2 fw-normal rounded-pill">Pre
                                            jednotlivca</span></th>
                                    <th class="py-4 px-3 border-0 text-center text-white"
                                        style="width: 18%; background: #0d6efd;">
                                        <div class="badge text-primary mb-2 rounded-pill shadow-sm"
                                            style="background-color: #ffffff !important;">Najpopulárnejší</div><br><i
                                            class="fas fa-chart-line me-2"></i><br>PRO<br><span
                                            class="badge border border-white text-white mt-2 fw-normal rounded-pill">Pre
                                            rast</span>
                                    </th>
                                    <th class="py-4 px-3 border-0 text-center text-white"
                                        style="width: 18%; background: #0f172a;">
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
                                    ['Vlastná webová subdoména', 'fa-globe', 'Áno', 'Áno', 'Áno', 'Áno'],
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
                                        return '<span class="fw-bold text-dark">' . $val . '</span>';
                                    };
                                    ?>
                                <tr>
                                    <td class="py-3 px-4 border-bottom"><i class="fas <?= $icon ?> text-muted me-3"
                                            style="width: 20px; text-align: center;"></i> <span
                                            class="fw-medium text-dark"><?= $name ?></span></td>
                                    <td class="py-3 px-3 border-bottom text-center" style="background: #f8fafc;">
                                        <?= $render_val($f[2]) ?></td>
                                    <td class="py-3 px-3 border-bottom text-center" style="background: #f1f5f9;">
                                        <?= $render_val($f[3]) ?></td>
                                    <td class="py-3 px-3 border-bottom text-center" style="background: #eff6ff;">
                                        <?= $render_val($f[4]) ?></td>
                                    <td class="py-3 px-3 border-bottom text-center" style="background: #f8fafc;">
                                        <?= $render_val($f[5]) ?></td>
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