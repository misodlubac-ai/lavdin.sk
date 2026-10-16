<?php

/**
 * View: Public/Forum/topic
 * Forum Topic Thread & Discussion
 *
 * Architectural Role:
 * Single forum discussion thread displaying original post, author info, nested replies, and response submission box.
 *
 * Layout Mode:
 * Layout/master.php (with $is_forum_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ForumController::topic() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $topic                 Topic discussion entity
 * @var array          $replies               Chronological user replies
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="forum-page-main">
    <!-- ═══ HERO ═══ -->
    <section class="forum-hero fr-themed" style="<?= $cat_style ?? ''; ?>">
        <div class="container forum-hero-content text-center">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center p-0 mb-4">
                    <li class="breadcrumb-item">
                        <a href="/" class="text-decoration-none hover-primary transition-base"
                            style="color:var(--fr-text-dim);">
                            <i class="fas fa-home me-1"></i>Fórum
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="/category?id=<?= $topic['category_id'] ?? []; ?>"
                            class="text-decoration-none hover-primary transition-base"
                            style="color:var(--fr-text-dim);">
                            <?= htmlspecialchars(string: $topic['category_name'] ?? []); ?>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" style="color:var(--fr-text);" aria-current="page">Diskusia</li>
                </ol>
            </nav>
            <h1 class="fw-800 mb-3 animate-fade-up"
                style="color:var(--fr-text);letter-spacing:-0.5px;max-width:800px;margin-inline:auto;">
                <?= htmlspecialchars(string: $topic['title'] ?? []); ?>
            </h1>
            <div class="d-flex align-items-center justify-content-center gap-4 animate-fade-up"
                style="animation-delay:0.1s;color:var(--fr-text-muted);font-size:0.85rem;">
                <span><i class="far fa-user me-2"
                        style="color:var(--fr-text-dim);"></i><?= $topic_author ?? ''; ?></span>
                <span><i class="far fa-clock me-2"
                        style="color:var(--fr-text-dim);"></i><?= isset($topic['created_at']) ? date('d.m.Y H:i', strtotime($topic['created_at'])) : 'n/a'; ?></span>
                <span><i class="far fa-eye me-2"
                        style="color:var(--fr-text-dim);"></i><?= (int) ($topic['views'] ?? 0); ?>
                    videní</span>
                <span><i class="far fa-comment me-2" style="color:var(--fr-text-dim);"></i><?php
    // UPDATE 2 [FOR-004]: $posts includes the initial topic body; only subsequent rows are replies.
    $rc = max(count($posts ?? []) - 1, 0);
    echo $rc . ' ' . ($rc == 1 ? 'odpoveď' : ($rc >= 2 && $rc <= 4 ? 'odpovede' : 'odpovedí')); ?></span>
            </div>
        </div>
    </section>

    <!-- ═══ POSTS ═══ -->
    <section class="py-5">
        <div class="container" id="posts-container" data-topic-id="<?= (int) ($topic_id ?? null); ?>">

            <?php

    if ($error ?? (bool) false): ?>
            <div class="alert alert-danger rounded-1 small mb-4 animate-fade-up">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars(string: $error ?? (bool) false); ?>
            </div>
            <?php endif;
    $post_colors = ['#6366f1', '#3b82f6', '#3b82f6', '#3b82f6', '#ef4444', '#3b82f6'];
    foreach ($posts ?? [] as $index => $post):
        $display_name = trim(string: $post['username'] ?: (($post['firstname'] ?? '') . ' ' . ($post['lastname'] ?? '')));
        if (!$display_name) {
            $display_name = $post['guest_name'] ?: 'Anonym';
        }
        $initial = strtoupper(string: mb_substr(string: $display_name, start: 0, length: 1));
        $avatar_bg = $post_colors[ord(character: $initial) % count(value: $post_colors)];
        $topic_uid = $topic['user_id'] ?? null;
        $post_uid = $post['user_id'] ?? null;
        $is_starter = $post_uid && $topic_uid && (int) $post_uid === (int) $topic_uid;
        ?>
            <div class="d-flex gap-0 mb-4 animate-fade-up" id="post-<?= $post['id']; ?>"
                style="animation-delay:<?= $index * 0.04; ?>s;">
                <!-- Sidebar -->
                <div class="d-none d-md-flex flex-column align-items-center text-center p-4 rounded-start-3"
                    style="width:160px;flex-shrink:0;background:var(--fr-surface);border:1px solid var(--fr-border);border-right:none;">

                    <?php if ($post['user_id']): ?>
                    <a href="/profile?id=<?= $post['user_id']; ?>" class="d-block mb-3 text-decoration-none"
                        style=" overflow:hidden;">
                        <?php endif; ?>
                        <?php if (!empty($post['user_profile'])): ?>
                        <img src="<?= \App\Models\Media::getUrl($post['user_profile']); ?>"
                            class="<?= $post['user_id'] ? '' : 'mb-3'; ?>"
                            style="width:66px;height:66px;object-fit:cover;box-shadow:0 4px 16px rgba(0,0,0,0.4);"
                            alt="Avatar">
                        <?php else: ?>
                        <div class="<?= $post['user_id'] ? '' : 'mb-3'; ?> d-flex align-items-center justify-content-center fw-800 "
                            style="width:66px;height:66px;background:<?= $avatar_bg; ?>;font-size:1.4rem;box-shadow:0 4px 16px rgba(0,0,0,0.3);">
                            <?= $initial; ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($post['user_id']): ?>
                    </a>
                    <?php endif; ?>

                    <div class="fw-800 text-truncate mb-2"
                        style="max-width:130px;font-size:0.85rem;color:var(--fr-text);">
                        <?php if ($post['user_id']): ?>
                        <a href="/profile?id=<?= $post['user_id']; ?>"
                            class="text-decoration-none hover-primary transition-base" style="color:var(--fr-text);">
                            <?= htmlspecialchars($display_name); ?>
                        </a>
                        <?php else: ?>
                        <span><?= htmlspecialchars($display_name); ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($post['role'] === 'company_admin' || $post['role'] === 'superadmin'): ?>
                    <span class="fr-author-badge"
                        style="background:rgba(37,99,235,0.1);color:var(--fr-primary);">Admin</span>
                    <?php elseif ($is_starter): ?>
                    <span class="fr-author-badge"
                        style="background:rgba(59,130,246,0.1);color:var(--fr-success);">Autor</span>
                    <?php endif; ?>
                </div>

                <!-- Post body -->
                <div class="flex-grow-1 p-4 rounded-end-3 d-md-block"
                    style="background:var(--fr-card);border:1px solid var(--fr-border);min-width:0;">

                    <!-- Mobile author row -->
                    <div class="d-flex d-md-none align-items-center gap-3 mb-3 pb-3"
                        style="border-bottom:1px solid var(--fr-border);">
                        <?php if ($post['user_id']): ?>
                        <a href="/profile?id=<?= $post['user_id']; ?>" class="d-inline-block text-decoration-none"
                            style="flex-shrink:0; overflow:hidden;">
                            <?php endif; ?>
                            <?php if (!empty($post['user_profile'])): ?>
                            <img src="<?= \App\Models\Media::getUrl(path: $post['user_profile']); ?>"
                                style="width:38px;height:38px;object-fit:cover;" alt="">
                            <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center fw-800"
                                style="width:38px;height:38px;flex-shrink:0;background:<?= $avatar_bg; ?>;font-size:0.9rem;">
                                <?= $initial; ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($post['user_id']): ?>
                        </a>
                        <?php endif; ?>
                        <span class="fw-800"
                            style="color:var(--fr-text);font-size:0.9rem;"><?= htmlspecialchars($display_name); ?></span>
                    </div>

                    <!-- Header row -->
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-3"
                        style="border-bottom:1px solid var(--fr-border);">
                        <span style="font-size:0.8rem;color:var(--fr-text-muted);font-weight:600;">
                            <i
                                class="far fa-clock me-1 opacity-50"></i><?= date('d.m.Y H:i', strtotime($post['created_at'])); ?>
                        </span>
                        <div class="d-flex align-items-center gap-2">
                            <span
                                style="font-size:0.8rem;font-weight:800;color:var(--fr-text-dim);">#<?= $index + 1; ?></span>
                            <div class="dropdown">
                                <button class="btn btn-sm text-muted p-0 border-0" type="button"
                                    data-bs-toggle="dropdown" aria-expanded="false"
                                    style="background:transparent;box-shadow:none;">
                                    <i class="fas fa-ellipsis-h"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 0.9rem;">
                                    <li>
                                        <a class="dropdown-item text-danger report-post-btn" href="#"
                                            data-post-id="<?= $post['id']; ?>"
                                            data-content-url="/topic?id=<?= $topic['id'] ?? []; ?>#post-<?= $post['id']; ?>"
                                            data-content-type="forum_post">
                                            <i class="fas fa-flag me-2"></i>Nahlásiť
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Content -->
                    <div style="line-height:1.85;font-size:0.98rem;color:var(--fr-text);">
                        <?= nl2br(string: htmlspecialchars(string: $post['content'])); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- ═══ REPLY FORM ═══ -->
            <div class="fr-reply-box animate-fade-up" id="reply-form" style="animation-delay:0.2s;">
                <h4 class="fw-800 mb-4" style="color:var(--fr-text);letter-spacing:-0.3px;">
                    <i class="fas fa-reply me-2" style="color:var(--fr-primary);font-size:0.9em;"></i>Pridať odpoveď
                </h4>
                <?php if ($is_logged_in ?? false): ?>
                <form action="topic.php?id=<?= $topic_id ?? null; ?>" method="POST" id="reply-form-el">
                    <?php csrf_field(); ?>
                    <div class="mb-4">
                        <label class="form-label">Vaša odpoveď</label>
                        <textarea name="content" class="form-control p-3" rows="6" required
                            placeholder="Napíšte svoju odpoveď..."><?= htmlspecialchars(string: $content ?? ''); ?></textarea>
                    </div>
                    <!-- UPDATE 1: informational link only; acceptance itself belongs to the future versioned first-use modal/DB gate. -->
                    <p class="small mb-3" style="color:var(--fr-text-muted);">Príspevky sa riadia <a
                            href="/legal/community" target="_blank" class="fw-bold">Pravidlami komunity Lavdin</a>.</p>
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary rounded-pill px-5 py-3 fw-bold transition-base">
                            <i class="fas fa-paper-plane me-2"></i>Odoslať odpoveď
                        </button>
                    </div>
                </form>
                <?php else: ?>
                <!-- UPDATE 1: anonymous replies are no longer offered; backend is protected independently as well. -->
                <a href="/login" class="btn btn-primary rounded-pill px-4 py-3 fw-bold"><i
                        class="fas fa-lock me-2"></i>Prihlásiť sa pre odpoveď</a>
                <?php endif; ?>
            </div>

        </div>
    </section>
</div>