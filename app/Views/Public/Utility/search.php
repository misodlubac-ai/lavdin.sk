<?php

/**
 * View: Public/Utility/search
 * Global Search Results Page
 *
 * Architectural Role:
 * Global platform search view presenting unified results across marketplace salons, treatments, and community discussions.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\UtilityController::search() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $results               Unified search result records
 * @var string         $query                 Active search query string
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<main class="forum-page-main">
    <!-- HERO SECTION -->
    <section class="forum-hero py-5 mb-4" >
        <div class="container forum-hero-content text-center">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center bg-transparent p-0 mb-3">
                    <li class="breadcrumb-item"><a href="/" class="text-decoration-none hover-primary transition-base"
                            style="color:var(--fr-text-dim);"><i class="fas fa-home me-1"></i>Fórum</a></li>
                    <li class="breadcrumb-item active" style="color:var(--fr-text);" aria-current="page">Vyhľadávanie
                    </li>
                </ol>
            </nav>
            <h1 class="fw-800 font-heading mb-4" style="color:var(--fr-text);">Výsledky hľadania</h1>

            <form action="search.php" method="GET" class="forum-search-wrap mx-auto position-relative">
                <i class="fas fa-search forum-search-icon"></i>
                <input type="text" name="q" class="form-control forum-search-input" placeholder="Hľadať v diskusiách..."
                    value="<?php /** @var string $q */ echo htmlspecialchars($q); ?>" minlength="3">
            </form>
        </div>
    </section>

    <section class="pb-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php if (strlen($q) < 3): ?>
                        <div class="text-center py-5 animate-fade-up">
                            <i class="fas fa-keyboard fa-4x mb-4 text-muted opacity-25"></i>
                            <h3 class="fw-bold">Zadajte aspoň 3 znaky</h3>
                            <p class="text-muted">Pre presnejšie výsledky potrebujeme trochu viac informácií.</p>
                        </div>
                    <?php elseif (empty($results)): ?>
                        <div class="text-center py-5 animate-fade-up">
                            <i class="fas fa-search-minus fa-4x mb-4 text-muted opacity-25"></i>
                            <h3 class="fw-bold">Nenašli sme žiadne výsledky</h3>
                            <p class="text-muted">Skúste použiť iné kľúčové slová alebo skontrolujte preklepy.</p>
                            <a href="/" class="btn btn-primary rounded-pill px-5 py-3 fw-bold mt-3 transition-base">
                                Späť na hlavnú stránku
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex align-items-center justify-content-between mb-4 animate-fade-up">
                            <h5 class="fw-800 mb-0">Nájdené témy (<?= count($results); ?>)</h5>
                        </div>

                        <?php foreach ($results as $index => $t):
                            $initial = strtoupper(mb_substr($t['username'] ?: 'H', 0, 1));
                            $colors = ['#3b82f6', '#3b82f6', '#3b82f6', '#3b82f6', '#ef4444', '#3b82f6'];
                            $avatar_bg = $colors[ord($initial) % count($colors)];
                            ?>
                            <div class="fr-topic-row animate-fade-up" style="animation-delay: <?= $index * 0.05; ?>s;">
                                <div class="fr-avatar" style="background: <?= $avatar_bg; ?>;">
                                    <?= $initial; ?>
                                </div>
                                <div class="fr-topic-main">
                                    <a href="topic?id=<?= $t['id']; ?>" class="fr-topic-title">
                                        <?= htmlspecialchars($t['title']); ?>
                                    </a>
                                    <div class="fr-topic-meta">
                                        <span><i
                                                class="far fa-folder me-1"></i><?= htmlspecialchars($t['category_name']); ?></span>
                                        <span><i
                                                class="far fa-user me-1"></i><?= htmlspecialchars($t['username'] ?: 'Hosť'); ?></span>
                                        <span><i
                                                class="far fa-clock me-1"></i><?= date('d.m.Y', strtotime($t['created_at'])); ?></span>
                                    </div>
                                </div>
                                <div class="fr-stat d-none d-md-flex">
                                    <?php // UPDATE 2 [FOR-004]: inflect the corrected reply count in Slovak.?>
                                    <span class="fr-stat-val"><?= (int) $t['replies']; ?></span>
                                    <span class="fr-stat-label"><?php $searchReplyCount = (int) $t['replies'];
                            echo $searchReplyCount === 1 ? 'Odpoveď' : ($searchReplyCount >= 2 && $searchReplyCount <= 4 ? 'Odpovede' : 'Odpovedí'); ?></span>
                                </div>
                                <div class="fr-stat d-none d-md-flex">
                                    <span class="fr-stat-val"><?= (int) $t['views']; ?></span>
                                    <span class="fr-stat-label">Videní</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>