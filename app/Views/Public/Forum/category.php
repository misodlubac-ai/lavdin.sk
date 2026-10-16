<?php


/**
 * View: Public/Forum/category
 * Forum Category Topics Directory
 *
 * Architectural Role:
 * Community forum category view displaying discussion threads, topic author, reply count, and last activity timestamp.
 *
 * Layout Mode:
 * Layout/master.php (with $is_forum_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ForumController::category() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Public_Forum_category_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $category              Forum category entity
 * @var array          $topics                List of discussion topics in category
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="forum-page-main">

    <!-- ═══ HERO ═══ -->
    <section class="forum-hero fr-themed" style="<?= $cat_style; ?>">
        <div class="container forum-hero-content">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb p-0 mb-3">
                    <li class="breadcrumb-item">
                        <a href="/" class="text-decoration-none hover-primary transition-base"
                            style="color:var(--fr-text-dim);">
                            <i class="fas fa-home me-1"></i>Fórum
                        </a>
                    </li>
                    <li class="breadcrumb-item active" style="color:var(--fr-text);" aria-current="page">
                        <?= htmlspecialchars($category['name']); ?>
                    </li>
                </ol>
            </nav>
            <div
                class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4 animate-fade-up">
                <div>
                    <div class="lnd-badge mb-3"
                        style="background:rgba(var(--cat-color-rgb),0.1);border-color:rgba(var(--cat-color-rgb),0.2);color:var(--cat-color);">
                        <i
                            class="<?= htmlspecialchars($category['icon_class'] ?? 'fas fa-folder'); ?> me-2"></i>Kategória
                    </div>
                    <h1 class="fw-800 mb-2" style="letter-spacing:-0.5px;color:var(--fr-text);">
                        <?= htmlspecialchars($category['name']); ?>
                    </h1>
                    <p class="mb-0" style="color:var(--fr-text-muted);">
                        <?= htmlspecialchars($category['description']); ?>
                    </p>
                </div>
                <div class="flex-shrink-0">
                    <?php if ($is_logged_in): ?>
                        <button id="trigger-quick-topic"
                            class="btn btn-primary rounded-pill px-4 py-2 d-inline-flex align-items-center gap-2 transition-base">
                            <i class="fas fa-plus"></i> Nová Téma
                        </button>
                    <?php else: ?>
                        <a href="/login"
                            class="btn btn-outline-light rounded-pill px-4 py-2 d-inline-flex align-items-center gap-2 transition-base">
                            <i class="fas fa-lock"></i> Prihlásiť sa pre tému
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══ TOPIC LIST ═══ -->
    <section class="py-5">
        <div class="container">

            <!-- Table header -->
            <div class="fr-topics-header d-none d-md-flex align-items-center">
                <div style="flex:1;">Diskusia</div>
                <div class="text-center" style="width:180px;flex-shrink:0;">Štatistiky</div>
                <div class="text-end" style="width:130px;flex-shrink:0;">Aktivita</div>
            </div>

            <div id="topics-list" class="topics-container">
                <?php if (empty($topics)): ?>
                    <div id="empty-state" class="fr-category-card p-5 text-center animate-fade-up"
                        style="--cat-color:<?= $cat_color; ?>;--cat-color-rgb:<?= $cat_rgb; ?>;">
                        <div class="fr-icon-box mx-auto"><i class="fas fa-folder-open"></i></div>
                        <h4 class="fw-800">Zatiaľ prázdne</h4>
                        <p style="color:var(--fr-text-muted);" class="mb-0">V tejto kategórii nie sú žiadne témy. Buďte
                            prvý!</p>
                    </div>
                <?php else: ?>
                    <?php
                    $delay = 0.05;
                    $colors = ['#6366f1', '#3b82f6', '#3b82f6', '#3b82f6', '#ef4444', '#3b82f6'];
                    foreach ($topics as $topic):
                        $name = $topic['username'] ?: ($topic['user_fullname'] ?: ($topic['guest_name'] ?? 'Hosť'));
                        $initial = strtoupper(mb_substr(trim($name), 0, 1)) ?: 'H';
                        $avatar_bg = $colors[ord($initial) % count($colors)];
                        $act = $topic['last_post_at'] ?? $topic['created_at'];
                        ?>
                        <div class="fr-topic-row animate-fade-up"
                            style="animation-delay:<?= $delay; ?>s;border-left:3px solid <?= $avatar_bg; ?>;">
                            <!-- Avatar + Info -->
                            <div class="d-flex align-items-center gap-3" style="flex:1;min-width:0;">
                                <div class="d-flex align-items-center justify-content-center fw-bold rounded-1 flex-shrink-0"
                                    style="width:46px;height:46px;background:<?= $avatar_bg; ?>;font-size:1.1rem;">
                                    <?= $initial; ?>
                                </div>
                                <div class="overflow-hidden">
                                    <a href="/topic?id=<?= $topic['id']; ?>"
                                        class="fw-800 d-block text-truncate mb-1 text-decoration-none hover-primary transition-base"
                                        style="color:var(--fr-text);font-size:0.98rem;">
                                        <?= htmlspecialchars($topic['title']); ?>
                                    </a>
                                    <div class="d-flex align-items-center flex-wrap gap-2"
                                        style="font-size:0.78rem;color:var(--fr-text-muted);">
                                        <span class="fw-bold" style="color:var(--fr-text-muted);">
                                            <i
                                                class="fas fa-user-circle me-1 opacity-50"></i><?= htmlspecialchars(trim($name)); ?>
                                        </span>
                                        <span style="opacity:0.3;">•</span>
                                        <span><i
                                                class="far fa-clock me-1 opacity-50"></i><?= date('d.m.Y H:i', strtotime($topic['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Stats -->
                            <div class="d-none d-md-flex align-items-center justify-content-center gap-5 text-center"
                                style="width:180px;flex-shrink:0;">
                                <div>
                                    <div class="fw-800" style="font-size:1.3rem;color:var(--fr-primary);">
                                        <?= $topic['replies_count']; ?>
                                    </div>
                                    <div
                                        style="font-size:0.6rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:var(--fr-text-dim);">
                                        <?php $rc2 = (int)$topic['replies_count'];
                        echo $rc2 == 1 ? 'Odpoveď' : ($rc2 >= 2 && $rc2 <= 4 ? 'Odpovede' : 'Odpovedí'); ?></div>
                                </div>
                                <div>
                                    <div class="fw-800" style="font-size:1.3rem;color:var(--fr-text);">
                                        <?= $topic['views']; ?>
                                    </div>
                                    <div
                                        style="font-size:0.6rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:var(--fr-text-dim);">
                                        Videní</div>
                                </div>
                            </div>

                            <!-- Last activity -->
                            <div class="d-none d-md-block text-end" style="width:130px;flex-shrink:0;">
                                <div class="fw-800 mb-1" style="font-size:0.85rem;color:var(--fr-text);">
                                    <?= date('d.m.Y', strtotime($act)); ?>
                                </div>
                                <div style="font-size:0.75rem;color:var(--fr-text-muted);"><i
                                        class="far fa-clock me-1 opacity-50"></i><?= date('H:i', strtotime($act)); ?>
                                </div>
                            </div>
                        </div>
                        <?php
                        $delay += 0.04;
                    endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

</div>



<style <?= $armor ?? ''; ?>>
    .custom-modal {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 10000;
    }

    .custom-modal.active {
        display: flex;
    }

    .modal-content {
        background: var(--fr-card);
        border-radius: var(--fr-radius-xl);
        padding: 40px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
        border: 1px solid var(--fr-border);
    }

    .btn-close-custom {
        background: none;
        border: none;
        color: var(--fr-text-muted);
        font-size: 1.5rem;
        transition: color 0.2s;
    }

    .btn-close-custom:hover {
        color: var(--fr-primary);
    }
</style>


<?php include dirname(__DIR__, 2) . '/Modals/Public_Forum_category_modals.php'; ?>
