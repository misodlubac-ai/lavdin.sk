<?php

/**
 * View: Modals/Public_Forum_category_modals
 * Public Forum Category Modals
 *
 * Architectural Role:
 * Modal dialogues for creating new discussion threads, reporting spam topics, and viewing category rules.
 *
 * Layout Mode:
 * Modal dialog component included in Public/Forum/category.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ForumController::category().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Public/Forum/category.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- QUICK TOPIC MODAL -->
<div class="custom-modal" id="quick-topic-modal">
    <div class="modal-content animate-fade-up" style="max-width:700px;">
        <div class="modal-header d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-800 mb-0">Založiť Novú Tému</h4>
            <button class="btn-close-custom close-quick-topic"><i class="fas fa-times"></i></button>
        </div>
        <form id="quick-topic-form">
            <?php csrf_field(); ?>
            <input type="hidden" name="category_id" value="<?= $category_id; ?>">

            <div class="mb-3">
                <label class="form-label">Názov Témy</label>
                <input type="text" name="title" class="form-control p-3 fw-bold" required
                    placeholder="O čom bude diskusia?">
            </div>
            <div class="mb-4">
                <label class="form-label">Váš Príspevok</label>
                <textarea name="content" class="form-control p-3" rows="8" required
                    placeholder="Podeľte sa o svoje myšlienky..."></textarea>
            </div>

            <!-- UPDATE 1: Community Rules are visible here, but this link is not a substitute for the future first-use acceptance record. -->
            <p class="small text-muted mb-3">Príspevky sa riadia <a href="/legal/community" target="_blank" class="fw-bold">Pravidlami komunity Lavdin</a>.</p>


            <div class="text-end">
                <button type="button"
                    class="btn btn-outline-light rounded-pill px-4 py-2 me-2 close-quick-topic">Zrušiť</button>
                <button type="submit" id="quick-topic-submit"
                    class="btn btn-primary rounded-pill px-5 py-2 fw-bold">Zverejniť</button>
            </div>
        </form>
    </div>
</div>
