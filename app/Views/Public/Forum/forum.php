<?php


/**
 * View: Public/Forum/forum
 * Community Forum Homepage Hub
 *
 * Architectural Role:
 * Main community forum hub listing discussion boards, categories, trending topics, and community stats.
 *
 * Layout Mode:
 * Layout/master.php (with $is_forum_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ForumController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $categories            List of forum categories and thread counts
 * @var array          $trending              Trending discussion threads
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="forum-page-main">

    <!-- ═══ HERO ═══ -->
    <section class="forum-hero">
        <div class="container forum-hero-content">
            <div class="row align-items-center">
                <div class="col-lg-7 animate-fade-up">
                    <div class="lnd-badge mb-4"><i class="fas fa-users me-2"></i>Komunitná zóna</div>
                    <h1 class="display-4 fw-800 mb-3"
                        style="letter-spacing:-1.5px; line-height:1.1; color:var(--fr-text);">
                        Lavdin<br><span
                            style="background:linear-gradient(135deg,var(--fr-primary),#60a5fa);background-clip:text;-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Community</span>
                    </h1>
                    <p class="mb-4" style="color:var(--fr-text-muted); font-size:1.05rem; max-width:480px;">
                        Miesto pre vaše otázky, zdieľanie skúseností a novinky zo sveta Lavdinu.
                    </p>
                    <div class="forum-search-wrap position-relative">
                        <i class="fas fa-search forum-search-icon"></i>
                        <input type="text" id="forum-search-input" class="form-control forum-search-input"
                            placeholder="Hľadať v téme alebo kategórii..." autocomplete="off">
                        <div id="forum-search-results" class="forum-search-results"></div>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-flex justify-content-end animate-fade-up"
                    style="animation-delay:0.15s;">
                    <div class="d-flex gap-3">
                        <div class="text-center px-5 py-4 rounded-1"
                            style="background:rgba(37,99,235,0.05);border:1px solid rgba(37,99,235,0.1);">
                            <div class="fw-800 mb-1"
                                style="font-size:2.2rem;letter-spacing:-1px;color:var(--fr-primary);">
                                <?= $total_topics; ?>
                            </div>
                            <div
                                style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:2px;color:var(--fr-text-dim);">
                                Tém</div>
                        </div>
                        <div class="text-center px-5 py-4 rounded-1"
                            style="background:rgba(59,130,246,0.05);border:1px solid rgba(59,130,246,0.1);">
                            <div class="fw-800 mb-1"
                                style="font-size:2.2rem;letter-spacing:-1px;color:var(--fr-accent);">
                                <?= $total_posts; ?>
                            </div>
                            <div
                                style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:2px;color:var(--fr-text-dim);">
                                Príspevkov</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══ CATEGORIES ═══ -->
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-up"
                style="animation-delay:0.2s;">
                <div>
                    <div class="fr-section-label">Kategórie</div>
                    <h3 class="fw-800 mb-0" style="color:var(--fr-text);letter-spacing:-0.5px;">Tematické Okruhy</h3>
                </div>
                <?php if (!$is_logged_in): ?>
                    <a href="/login"
                        class="btn btn-primary rounded-pill px-4 py-2 d-inline-flex align-items-center gap-2 transition-base">
                        <i class="fas fa-sign-in-alt"></i> Prihlásiť sa
                    </a>
                <?php else: ?>
                    <span class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill"
                        style="background:rgba(59,130,246,0.1);border:1px solid rgba(59,130,246,0.2);color:#6ee7b7;font-size:0.8rem;font-weight:700;">
                        <i class="fas fa-circle" style="font-size:0.5rem;"></i> Online
                    </span>
                <?php endif; ?>
            </div>

            <div class="row g-4">
                <?php if (empty($categories)): ?>
                    <div class="col-12 py-5 text-center animate-fade-up">
                        <div class="fr-category-card py-5 mx-auto" style="max-width:400px;">
                            <div class="fr-icon-box mx-auto"><i class="fas fa-comments"></i></div>
                            <h5 class="fw-800">Žiadne Kategórie</h5>
                            <p class="mb-0" style="color:var(--fr-text-muted);">Fórum zatiaľ neobsahuje žiadne kategórie.
                            </p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php
                    $delay = 0.25;
                    foreach ($categories as $cat):
                        $cat_color = $cat['color'] ?? '#6366f1';
                        $sscan = sscanf($cat_color, "#%02x%02x%02x");
                        $cr = $sscan[0] ?? 99;
                        $cg = $sscan[1] ?? 102;
                        $cb = $sscan[2] ?? 241;
                        $cat_rgb = "{$cr}, {$cg}, {$cb}";
                        ?>
                        <div class="col-md-6 col-lg-4 animate-fade-up" style="animation-delay:<?= $delay; ?>s;">
                            <a href="/category?id=<?= (int) $cat['id']; ?>" class="text-decoration-none d-block h-100">
                                <div class="fr-category-card fr-themed"
                                    style="--cat-color:<?= $cat_color; ?>;--cat-color-rgb:<?= $cat_rgb; ?>;">
                                    <div class="fr-icon-box">
                                        <i class="<?= htmlspecialchars($cat['icon_class'] ?: 'fas fa-folder-open'); ?>"></i>
                                    </div>
                                    <h4 class="fw-800 mb-2" style="color:var(--fr-text);letter-spacing:-0.3px;">
                                        <?= htmlspecialchars($cat['name']); ?>
                                    </h4>
                                    <p class="small mb-4 flex-grow-1" style="color:var(--fr-text-muted);line-height:1.6;">
                                        <?= htmlspecialchars($cat['description']); ?>
                                    </p>
                                    <div class="d-flex gap-3 pt-3" style="border-top:1px solid var(--fr-border);">
                                        <div class="d-flex align-items-center gap-2">
                                            <span
                                                class="badge rounded-pill border badge-cat"><?= $cat['topics_count']; ?></span>
                                            <span class="small fw-bold"
                                                style="font-size:0.68rem;text-transform:uppercase;letter-spacing:0.5px;color:var(--fr-text-dim);">Témy</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge rounded-pill border badge-cat"><?= $cat['posts_count']; ?></span>
                                            <span class="small fw-bold"
                                                style="font-size:0.68rem;text-transform:uppercase;letter-spacing:0.5px;color:var(--fr-text-dim);">Príspevky</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php
                        $delay += 0.05;
                    endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

</div>

