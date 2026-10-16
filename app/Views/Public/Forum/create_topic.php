<?php

/**
 * View: Public/Forum/create_topic
 * Forum New Topic Creation Form
 *
 * Architectural Role:
 * Community forum topic editor form allowing registered users to post questions, discussions, or beauty advice.
 *
 * Layout Mode:
 * Layout/master.php (with $is_forum_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ForumController::createTopic() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $category              Parent forum category entity
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="forum-page-main">

    <!-- ═══ HERO ═══ -->
    <section class="forum-hero fr-themed" style="<?= $cat_style; ?>">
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
                        <a href="category?id=<?= $category['id']; ?>"
                            class="text-decoration-none hover-primary transition-base"
                            style="color:var(--fr-text-dim);">
                            <?= htmlspecialchars($category['name']); ?>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" style="color:var(--fr-text);" aria-current="page">Nová Téma</li>
                </ol>
            </nav>
            <div class="lnd-badge mb-4 mx-auto"
                style="display:inline-flex;background:rgba(var(--cat-color-rgb),0.1);border-color:rgba(var(--cat-color-rgb),0.2);color:var(--cat-color);">
                <i class="fas fa-pen-fancy me-2"></i>Nová diskusia
            </div>
            <h1 class="fw-800 mb-2 animate-fade-up" style="color:var(--fr-text);letter-spacing:-0.5px;">Založiť Novú
                Tému</h1>
            <p class="animate-fade-up" style="animation-delay:0.1s;color:var(--fr-text-muted);">Podeľte sa o svoje
                myšlienky s komunitou</p>
        </div>
    </section>

    <!-- ═══ FORM ═══ -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 col-xl-7">

                    <?php if ($error): ?>
                    <div class="alert alert-danger rounded-1 small mb-4 animate-fade-up">
                        <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error); ?>
                    </div>
                    <?php endif; ?>

                    <div class="fr-reply-box animate-fade-up">
                        <form method="POST" id="create-topic-form">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="category_id" value="<?= $category_id; ?>">

                            <!-- UPDATE 1: anonymous topic creation removed. Controller + API enforce authentication independently. -->


                            <div class="mb-4">
                                <label class="form-label">Názov Témy</label>
                                <input type="text" name="title" class="form-control p-3 fw-bold" required
                                    placeholder="O čom bude diskusia?" style="font-size:1.05rem;"
                                    value="<?= htmlspecialchars($title ?? ''); ?>">
                            </div>

                            <div class="mb-5">
                                <label class="form-label">Váš Príspevok</label>
                                <textarea name="content" class="form-control p-3" rows="10" required
                                    placeholder="Podeľte sa o svoje myšlienky..."><?= htmlspecialchars($content ?? ''); ?></textarea>
                            </div>

                            <p class="small mb-4" style="color:var(--fr-text-muted);">Príspevky sa riadia <a
                                    href="/legal/community" target="_blank" class="fw-bold">Pravidlami komunity
                                    Lavdin</a>. Ich prvé aktívne prijatie musí neskôr zabezpečiť samostatný first-use
                                proces.</p>

                            <div
                                class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                                <a href="category?id=<?= $category['id']; ?>"
                                    class="text-decoration-none hover-primary transition-base d-inline-flex align-items-center gap-2"
                                    style="color:var(--fr-text-muted);font-size:0.9rem;font-weight:600;">
                                    <i class="fas fa-arrow-left"></i> Späť do kategórie
                                </a>
                                <button type="submit" id="submit-btn"
                                    class="btn btn-primary rounded-pill px-5 py-3 fw-bold transition-base">
                                    <i class="fas fa-paper-plane me-2"></i>Zverejniť Tému
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </section>

</div>