<?php



/**
 * View: Superadmin/analytics
 * Superadmin Platform Analytics & Metrics
 *
 * Architectural Role:
 * Platform-wide macroeconomic telemetry tracking total gross merchandise value (GMV), subscription MRR, and booking volume.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminAnalyticsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Superadmin_analytics_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $metrics               Platform macroeconomic indicators
 * @var array          $charts                Time-series revenue and volume data
 * @var string         $current_csrf_token    CSRF protection token
 * @var int            $range                 Context variable
 * @var int            $avg_duration          Context variable
 * @var int            $total_events          Context variable
 * @var int            $total_pageviews       Context variable
 * @var int            $total_visitors        Context variable
 * @var float          $interactive_rate      Context variable
 * @var string         $range_label           Context variable
 */
?>

<div id="analyticsPageContainer" class="container-fluid pt-4 mt-lg-3 mt-2 pb-5 dash-fade-in" style="min-height: 80vh;">
    <!-- ══ WELCOME HERO HEADER ══ -->
    <div
        class="page-hero-gradient d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
        <div>
            <a href="/" class="text-decoration-none small fw-bold text-primary mb-2 d-inline-block">
                <div class="d-flex align-items-center gap-1">
                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex justify-content-center align-items-center"
                        style="width: 24px; height: 24px;">
                        <i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i>
                    </div>
                    Späť na dashboard
                </div>
            </a>
            <h3 class="fw-bolder mt-1 display-6 mb-1" style="letter-spacing: -0.5px;"><i
                    class="fas fa-chart-bar text-danger me-2"></i> Analytika Webu</h3>
            <p class="text-muted mb-0">Získajte robustné informácie o správaní používateľov, dwell time a preklikov</p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-md-end w-100 w-md-auto">
            <div class="dropdown">
                <button type="button"
                    class="btn btn-primary shadow-sm px-4 py-2 rounded-pill fw-bold dropdown-toggle d-flex align-items-center gap-2"
                    id="analyticsRangeDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-calendar-alt"></i>
                    <?= $range_label; ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="analyticsRangeDropdown">
                    <li><a class="dropdown-item <?= $range === 'today' ? 'active' : ''; ?>"
                            href="?range=today">Dnes</a>
                    </li>
                    <li><a class="dropdown-item <?= $range === '7' ? 'active' : ''; ?>"
                            href="?range=7">Posledných 7
                            dní</a></li>
                    <li><a class="dropdown-item <?= $range === '30' ? 'active' : ''; ?>"
                            href="?range=30">Posledných
                            30 dní</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ══ WIDGETS SECTION ══ -->
    <div class="row g-4 mb-4">
        <!-- Pageviews -->
        <div class="col-12 col-sm-6 col-lg-3 col-xl">
            <div class="card glass-card border-0 shadow-sm h-100"
                style="border-left: 4px solid var(--bs-primary) !important;">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="analytics-stat-icon bg-primary bg-opacity-10 text-primary me-4">
                        <i class="fas fa-eye fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="d-flex fw-bold mb-1 text-uppercase text-muted"
                            style="font-size: 0.8rem; letter-spacing: 1px;">Zobrazenia stránky</h6>
                        <h2 class="fw-bolder mb-0" style="letter-spacing: -0.5px;">
                            <?= number_format($total_pageviews); ?>
                        </h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Uniques -->
        <div class="col-12 col-sm-6 col-lg-3 col-xl">
            <div class="card glass-card border-0 shadow-sm h-100"
                style="border-left: 4px solid var(--bs-info) !important;">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="analytics-stat-icon bg-info bg-opacity-10 text-info me-4">
                        <i class="fas fa-users fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="d-flex fw-bold mb-1 text-uppercase text-muted"
                            style="font-size: 0.8rem; letter-spacing: 1px;">Unikátne relácie</h6>
                        <h2 class="fw-bolder mb-0" style="letter-spacing: -0.5px;">
                            <?= number_format($total_visitors); ?>
                        </h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dwell Time -->
        <div class="col-12 col-sm-6 col-lg-3 col-xl">
            <div class="card glass-card border-0 shadow-sm h-100"
                style="border-left: 4px solid var(--bs-success) !important;">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="analytics-stat-icon bg-success bg-opacity-10 text-success me-4">
                        <i class="fas fa-hourglass-half fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="d-flex fw-bold mb-1 text-uppercase text-muted"
                            style="font-size: 0.8rem; letter-spacing: 1px;">Priemerný čas</h6>
                        <h2 class="fw-bolder mb-0" style="letter-spacing: -0.5px;">
                            <?php
                            if ($avg_duration < 60) {
                                echo "$avg_duration s";
                            } else {
                                echo floor($avg_duration / 60) . " m " . $avg_duration % 60 . " s";
                            }
?>
                        </h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interaction Rate -->
        <div class="col-12 col-sm-6 col-lg-3 col-xl">
            <div class="card glass-card border-0 shadow-sm h-100"
                style="border-left: 4px solid var(--bs-warning) !important;">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="analytics-stat-icon bg-warning bg-opacity-10 text-warning me-4">
                        <i class="fas fa-mouse-pointer fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="d-flex fw-bold mb-1 text-uppercase text-muted"
                            style="font-size: 0.8rem; letter-spacing: 1px;">Interakčný pomer</h6>
                        <h2 class="fw-bolder mb-0" style="letter-spacing: -0.5px;">
                            <?= $interactive_rate; ?>%</h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Events Counter -->
        <div class="col-12 col-sm-6 col-lg-3 col-xl">
            <div class="card glass-card border-0 shadow-sm h-100"
                style="border-left: 4px solid var(--bs-danger) !important;">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="analytics-stat-icon bg-danger bg-opacity-10 text-danger me-4">
                        <i class="fas fa-bolt fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="d-flex fw-bold mb-1 text-uppercase text-muted"
                            style="font-size: 0.8rem; letter-spacing: 1px;">Vlastné udalosti</h6>
                        <h2 class="fw-bolder mb-0" style="letter-spacing: -0.5px;">
                            <?= number_format($total_events); ?>
                        </h2>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ CHARTS SECTION ══ -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card glass-card shadow-sm border-0">
                <div class="card-header bg-transparent border-bottom p-4">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-chart-area text-primary me-2"></i>Návštevnosť a unikátni
                        používatelia</h5>
                </div>
                <div class="card-body p-4">
                    <div style="position: relative; height: 320px; width: 100%;">
                        <canvas id="analyticsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ TABLES: MOST ACTIVE & TOP EXITS ══ -->
    <div class="row g-4 mb-4">
        <!-- Most Visited Pages -->
        <div class="col-lg-6">
            <div class="card glass-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom p-4">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-file-alt text-success me-2"></i>Najnavštevovanejšie
                        stránky</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="">
                                <tr>
                                    <th class="ps-4 border-0">Stránka</th>
                                    <th class="border-0 text-center">Zobrazenia</th>
                                    <th class="pe-4 border-0 text-end">Priemerný čas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($active_pages)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted small">Žiadne aktívne zobrazenia
                                        v tomto období.</td>
                                </tr>
                                <?php else:
                                    foreach ($active_pages as $page):
                                        $url_label = parse_url($page['page_url'], PHP_URL_PATH);
                                        if (empty($url_label) || $url_label === '/') {
                                            $url_label = '/';
                                        }
                                        if (strlen($url_label) > 35) {
                                            $url_label = substr($url_label, 0, 35) . '...';
                                        }
                                        $title_label = !empty($page['page_title']) ? $page['page_title'] : 'Stránka bez názvu';
                                        $avg_sec = round($page['avg_dur']);
                                        ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark small">
                                            <?= htmlspecialchars($title_label); ?>
                                        </div>
                                        <span class="text-muted font-monospace"
                                            style="font-size: 0.7rem;"><?= htmlspecialchars($url_label); ?></span>
                                    </td>
                                    <td class="text-center fw-bold text-primary small">
                                        <?= number_format($page['pvs']); ?>
                                    </td>
                                    <td class="pe-4 text-end small">
                                        <?php
                                                    if ($avg_sec < 60) {
                                                        echo "{$avg_sec}s";
                                                    } else {
                                                        echo floor($avg_sec / 60) . "m " . $avg_sec % 60 . "s";
                                                    }
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Exit Destinations -->
        <div class="col-lg-6">
            <div class="card glass-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom p-4">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-sign-out-alt text-danger me-2"></i>Populárne odchody
                        (Prekliky von)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="">
                                <tr>
                                    <th class="ps-4 border-0">Destinácia odchodu</th>
                                    <th class="pe-4 border-0 text-end">Počet odchodov</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($exit_links)): ?>
                                <tr>
                                    <td colspan="2" class="text-center py-4 text-muted small">Zatiaľ neboli zaznamenané
                                        žiadne prekliky von.</td>
                                </tr>
                                <?php else:
                                    foreach ($exit_links as $exit):
                                        $exit_url = $exit['exit_destination'];
                                        if (strlen($exit_url) > 60) {
                                            $exit_url = substr($exit_url, 0, 57) . '...';
                                        }
                                        ?>
                                <tr>
                                    <td class="ps-4">
                                        <a href="<?= htmlspecialchars($exit['exit_destination']); ?>"
                                            target="_blank" class="text-decoration-none text-dark fw-500 small">
                                            <i class="fas fa-external-link-alt text-muted me-2"
                                                style="font-size: 0.75rem;"></i><?= htmlspecialchars($exit_url); ?>
                                        </a>
                                    </td>
                                    <td class="pe-4 text-end fw-bold text-danger small">
                                        <?= number_format($exit['count']); ?>
                                    </td>
                                </tr>
                                <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ TRAFFIC SOURCES: REFERRER DOMAINS + UTM CAMPAIGNS ══ -->
    <div class="row g-4 mb-4">
        <!-- Referrer Domains -->
        <div class="col-lg-6">
            <div class="card glass-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom p-4">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-globe text-primary me-2"></i>Odkiaľ prichádzajú
                        návštevníci</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($referrer_sources)): ?>
                    <div class="text-center py-5 text-muted small">Žiadne údaje o zdrojoch v tomto období.</div>
                    <?php else:
                        $max_ref_visits = max(array_column($referrer_sources, 'visits'));
                        foreach ($referrer_sources as $ref):
                            $pct = $max_ref_visits > 0 ? round(($ref['visits'] / $max_ref_visits) * 100) : 0;
                            $is_direct = $ref['source_domain'] === 'Priamy vstup';
                            $avatar = \App\Controllers\Superadmin\getInitialsAvatar($ref['source_domain']);
                            ?>
                    <div class="an-list-item">
                        <div class="an-progress-bg"
                            style="width: <?= $pct; ?>%;"></div>

                        <div class="an-avatar"
                            style="background: <?= $avatar['color']; ?>;">
                            <?php if ($is_direct): ?>
                            <i class="fas fa-arrow-right"></i>
                            <?php else: ?>
                            <?= $avatar['init']; ?>
                            <?php endif; ?>
                        </div>

                        <div class="flex-grow-1">
                            <div class="an-domain">
                                <?= htmlspecialchars($ref['source_domain']); ?>
                            </div>
                            <div class="text-muted small" style="font-size: 0.75rem;">
                                <i class="fas fa-user-check me-1"></i>
                                <?= number_format($ref['unique_visitors']); ?>
                                unikátnych
                            </div>
                        </div>

                        <div class="an-stats">
                            <div class="an-stat-val">
                                <?= number_format($ref['visits']); ?>
                            </div>
                            <div class="an-stat-lbl">Návštevy</div>
                        </div>
                    </div>
                    <?php endforeach;
                    endif; ?>
                </div>
            </div>
        </div>

        <!-- UTM Campaign Sources -->
        <div class="col-lg-6">
            <div class="card glass-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom p-4">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-bullseye text-info me-2"></i>UTM Kampane a Zdroje</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($utm_sources)): ?>
                    <div class="text-center py-5 text-muted small">
                        Zatiaľ neboli zaznamenané žiadne UTM kampane.<br>
                        <span class="font-monospace"
                            style="font-size: 0.75rem; margin-top: 8px; display: inline-block;">Pridajte
                            <code>?utm_source=...</code> do vašich odkazov.</span>
                    </div>
                    <?php else:
                        $max_utm_visits = max(array_column($utm_sources, 'visits'));
                        foreach ($utm_sources as $utm):
                            $pct = $max_utm_visits > 0 ? round(($utm['visits'] / $max_utm_visits) * 100) : 0;
                            // Predefined brand colors for common UTM sources
                            $src = strtolower($utm['utm_source']);
                            $brand_color = '#0dcaf0'; // Default info color
                            $brand_icon = 'fa-link';
                            if (strpos($src, 'facebook') !== false || strpos($src, 'fb') !== false) {
                                $brand_color = '#1877F2';
                                $brand_icon = 'fa-facebook-f';
                            } elseif (strpos($src, 'google') !== false) {
                                $brand_color = '#EA4335';
                                $brand_icon = 'fa-google';
                            } elseif (strpos($src, 'instagram') !== false || strpos($src, 'ig') !== false) {
                                $brand_color = '#E1306C';
                                $brand_icon = 'fa-instagram';
                            } elseif (strpos($src, 'linkedin') !== false) {
                                $brand_color = '#0A66C2';
                                $brand_icon = 'fa-linkedin-in';
                            } elseif (strpos($src, 'newsletter') !== false || strpos($src, 'email') !== false) {
                                $brand_color = '#8b5cf6';
                                $brand_icon = 'fa-envelope';
                            }
                            ?>
                    <div class="an-list-item">
                        <div class="an-progress-bg"
                            style="width: <?= $pct; ?>%; background: <?= $brand_color; ?>15; border-right-color: <?= $brand_color; ?>;">
                        </div>

                        <div class="an-avatar"
                            style="background: <?= $brand_color; ?>;">
                            <i class="fab <?= $brand_icon; ?>"></i>
                        </div>

                        <div class="flex-grow-1">
                            <div class="an-domain d-flex align-items-center gap-2">
                                <?= htmlspecialchars($utm['utm_campaign']); ?>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <span class="badge"
                                    style="background: <?= $brand_color; ?>20; color: <?= $brand_color; ?>; font-size: 0.65rem;"><?= htmlspecialchars($utm['utm_source']); ?></span>
                                <span class="text-muted small" style="font-size: 0.7rem;">Médium:
                                    <?= htmlspecialchars($utm['utm_medium']); ?></span>
                            </div>
                        </div>

                        <div class="an-stats">
                            <div class="an-stat-val"
                                style="color: <?= $brand_color; ?>;">
                                <?= number_format($utm['visits']); ?>
                            </div>
                            <div class="an-stat-lbl">Návštevy</div>
                        </div>
                    </div>
                    <?php endforeach;
                    endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ CUSTOM EVENT COUNTERS ══ -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card glass-card shadow-sm border-0">
                <div
                    class="card-header bg-transparent border-bottom p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-bolt text-danger me-2"></i>Vlastné udalosti a počítadlá
                    </h5>
                    <span
                        class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded small fw-bold"><?= number_format($total_events); ?>
                        celkovo</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($event_counters)): ?>
                    <div class="text-center py-5 text-muted small">
                        Zatiaľ neboli zaznamenané žiadne vlastné udalosti.<br>
                        <span class="font-monospace"
                            style="font-size: 0.75rem; margin-top: 8px; display: inline-block;">Použite
                            <code>lavdinTrackEvent('kategória', 'akcia', 'štítok', hodnota)</code> v konzole alebo v
                            kóde.</span>
                    </div>
                    <?php else:
                        $max_ev_count = max(array_column($event_counters, 'total_count'));
                        foreach ($event_counters as $ev):
                            $pct = $max_ev_count > 0 ? round(($ev['total_count'] / $max_ev_count) * 100) : 0;

                            $cat = strtolower($ev['event_category']);
                            $ev_color = '#ef4444';
                            $ev_icon = 'fa-bolt';
                            if (strpos($cat, 'click') !== false || strpos($cat, 'btn') !== false) {
                                $ev_color = '#3b82f6';
                                $ev_icon = 'fa-hand-pointer';
                            } elseif (strpos($cat, 'form') !== false || strpos($cat, 'submit') !== false) {
                                $ev_color = '#10b981';
                                $ev_icon = 'fa-check-circle';
                            } elseif (strpos($cat, 'error') !== false) {
                                $ev_color = '#dc2626';
                                $ev_icon = 'fa-exclamation-triangle';
                            } elseif (strpos($cat, 'video') !== false || strpos($cat, 'play') !== false) {
                                $ev_color = '#8b5cf6';
                                $ev_icon = 'fa-play-circle';
                            }
                            ?>
                    <div class="an-list-item">
                        <div class="an-progress-bg"
                            style="width: <?= $pct; ?>%; background: <?= $ev_color; ?>15; border-right-color: <?= $ev_color; ?>;">
                        </div>

                        <div class="an-avatar"
                            style="background: <?= $ev_color; ?>;">
                            <i class="fas <?= $ev_icon; ?>"></i>
                        </div>

                        <div class="flex-grow-1">
                            <div class="an-domain d-flex align-items-center gap-2">
                                <?= htmlspecialchars($ev['event_action']); ?>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <span class="badge"
                                    style="background: <?= $ev_color; ?>20; color: <?= $ev_color; ?>; font-size: 0.65rem;"><?= htmlspecialchars($ev['event_category']); ?></span>
                                <?php if (!empty($ev['event_label'])): ?>
                                <span class="text-muted small" style="font-size: 0.7rem;">Štítok:
                                    <?= htmlspecialchars($ev['event_label']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="an-stats px-3 text-center d-none d-md-block"
                            style="border-right: 1px solid var(--color-border, rgba(0,0,0,0.05)); min-width: 100px;">
                            <div class="an-stat-val"
                                style="color: <?= $ev_color; ?>;">
                                <?= number_format($ev['total_value']); ?>
                            </div>
                            <div class="an-stat-lbl">Hodnota</div>
                        </div>

                        <div class="an-stats d-none d-md-block px-3 text-center"
                            style="border-right: 1px solid var(--color-border, rgba(0,0,0,0.05)); min-width: 100px;">
                            <div class="an-stat-val text-muted">
                                <?= number_format($ev['unique_sessions']); ?>
                            </div>
                            <div class="an-stat-lbl">Unikátne Relácie</div>
                        </div>

                        <div class="an-stats">
                            <div class="an-stat-val">
                                <?= number_format($ev['total_count']); ?>
                            </div>
                            <div class="an-stat-lbl">Počet</div>
                        </div>
                    </div>
                    <?php endforeach;
endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ RECENT VISITOR STREAM / CLICK MAP TIMELINE ══ -->
    <div class="row">
        <div class="col-12">
            <div class="card glass-card shadow-sm border-0">
                <div
                    class="card-header bg-transparent border-bottom p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-history text-warning me-2"></i>Aktuálny prúd návštevníkov
                        (Live stream)</h5>
                    <span class="badge bg-warning bg-opacity-10 text-warning px-3 py-2 rounded small fw-bold">Posledných
                        30 návštev</span>
                </div>
                <div class="card-body p-4 " style="background: var(--color-bg-card, #f8fafc) !important;">
                    <?php if (empty($recent_sessions)): ?>
                    <div class="text-center py-5 text-muted small">Žiadna zaznamenaná aktivita v tomto období.</div>
                    <?php else:
                        echo '<div class="row g-3">';
                        foreach ($recent_sessions as $sess):
                            $ua = $sess['user_agent'];
                            $device = 'Desktop';
                            $dev_icon = 'fa-laptop';
                            if (preg_match('/mobile|android|iphone|ipad/i', $ua)) {
                                $device = 'Mobil';
                                $dev_icon = 'fa-mobile-alt';
                            }
                            $browser = 'Neznámy';
                            $br_icon = 'fa-globe';
                            if (strpos($ua, 'Chrome') !== false) {
                                $browser = 'Chrome';
                                $br_icon = 'fa-chrome';
                            } elseif (strpos($ua, 'Safari') !== false) {
                                $browser = 'Safari';
                                $br_icon = 'fa-safari';
                            } elseif (strpos($ua, 'Firefox') !== false) {
                                $browser = 'Firefox';
                                $br_icon = 'fa-firefox-browser';
                            } elseif (strpos($ua, 'Edge') !== false) {
                                $browser = 'Edge';
                                $br_icon = 'fa-edge';
                            }

                            $clicks_arr = !empty($sess['clicks_data']) ? json_decode($sess['clicks_data'], true) : [];
                            $clicks_count = is_array($clicks_arr) ? count($clicks_arr) : 0;
                            $entry_parsed = date('d.m.Y H:i:s', strtotime($sess['entry_time']));
                            $ref_clean = $sess['referrer'] ?? 'Priamy vstup';
                            $url_clean = parse_url($sess['page_url'], PHP_URL_PATH) ?: '/';
                            $title_clean = !empty($sess['page_title']) ? $sess['page_title'] : 'Stránka bez názvu';

                            $session_json = htmlspecialchars(json_encode([
                                'entry_time' => $entry_parsed,
                                'page_title' => $title_clean,
                                'page_url' => $sess['page_url'],
                                'referrer' => $sess['referrer'] ?? 'Priamy vstup',
                                'user_agent' => $sess['user_agent'],
                                'duration' => $sess['duration'],
                                'ip' => $sess['ip_address'],
                                'exit_dest' => $sess['exit_destination'] ?? null,
                                'clicks' => $clicks_arr
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                            ?>
                    <div class="col-xl-4 col-md-6">
                        <div class="an-timeline-card h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center"
                                        style="width: 36px; height: 36px; flex-shrink: 0;">
                                        <i
                                            class="fab <?= $br_icon; ?>"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                                            <?= $browser; ?>
                                            &bull; <?= $device; ?>
                                        </div>
                                        <span class="text-muted font-monospace"
                                            style="font-size: 0.7rem;"><?= $entry_parsed; ?></span>
                                    </div>
                                </div>
                                <button type="button"
                                    class="btn btn-sm btn-light border-0 shadow-sm view-journey-btn rounded-pill fw-bold text-primary"
                                    style="font-size: 0.7rem; padding: 4px 12px; background: rgba(59, 130, 246, 0.1); color: #2563eb !important;"
                                    data-session-info='<?= $session_json ?>'>
                                    <i class="fas fa-route me-1"></i> Detail
                                </button>
                            </div>

                            <div class="flex-grow-1">
                                <div class="mb-3">
                                    <span class="an-stat-lbl d-block mb-1">Navštívená stránka</span>
                                    <div class="fw-bold text-dark small text-truncate"
                                        title="<?= htmlspecialchars($sess['page_url']); ?>">
                                        <?= htmlspecialchars($title_clean); ?>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 justify-content-between align-items-end mb-1">
                                    <div>
                                        <span class="an-stat-lbl d-block">Trvanie</span>
                                        <span class="font-monospace fw-bold text-dark"
                                            style="font-size: 0.9rem;"><?= $sess['duration']; ?>s</span>
                                    </div>
                                    <div class="text-center">
                                        <span class="an-stat-lbl d-block">Prekliky</span>
                                        <?php if ($clicks_count > 0): ?>
                                        <span
                                            class="badge bg-success bg-opacity-10 text-success tag-badge"><?= $clicks_count; ?></span>
                                        <?php else: ?>
                                        <span class="text-muted font-monospace small">0</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end" style="max-width: 45%;">
                                        <span class="an-stat-lbl d-block">Zdroj</span>
                                        <span class="text-muted small text-truncate d-inline-block w-100"
                                            title="<?= htmlspecialchars($sess['referrer'] ?? ''); ?>"><?= htmlspecialchars($ref_clean); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach;
                        echo '</div>';
                    endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>



<?php
/**
 * @var string $chart_labels
 * @var string $chart_pvs
 * @var string $chart_uniques
 */
$chart_labels_json = json_encode($chart_labels);
$chart_pvs_json = json_encode($chart_pvs);
$chart_uniques_json = json_encode($chart_uniques);
?>

<?php include dirname(__DIR__) . '/Modals/Superadmin_analytics_modals.php'; ?>