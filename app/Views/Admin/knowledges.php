<?php

/**
 * View: Admin/knowledges
 * Salon Knowledge Base & Articles Editor
 *
 * Architectural Role:
 * Content management view for authoring, editing, and categorizing beauty articles, client FAQs, and treatment instructions.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminKnowledgesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Admin_knowledges_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $articles              Published and draft knowledge base articles
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 font-weight-bold">Kurzy a Vzdelávanie</h1>
            <p class="text-muted mb-0">Vytvárajte interaktívne kurzy a lekcie pre vašich klientov.</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCourseModal">
            <i class="fas fa-plus"></i> Nový Kurz
        </button>
    </div>

    <div class="row">
        <?php if (empty($knowledges)): ?>
            <div class="col-12">
                <div class="card shadow-sm border-0 rounded-3 text-center py-5">
                    <div class="card-body text-muted">
                        <i class="fas fa-graduation-cap fa-3x mb-3 text-light"></i>
                        <h5>Zatiaľ nemáte žiadne kurzy</h5>
                        <p>Začnite budovať svoju vedomostnú databázu vytvorením nového kurzu.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($knowledges as $k): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card shadow-sm border-0 rounded-3 h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <h5 class="card-title font-weight-bold"><?= htmlspecialchars($k['name'] ?? '') ?></h5>
                                <?php if ($k['is_active']): ?>
                                    <span class="badge bg-success mb-auto">Aktívny</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary mb-auto">Zablokovaný</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-muted small mt-2"><?= htmlspecialchars(substr($k['description'] ?? '', 0, 100)) ?>...</p>

                            <div class="mt-3">
                                <strong>Cena: </strong> <?= number_format((float)$k['price'], 2, ',', ' ') ?> €
                            </div>
                        </div>
                        <div class="card-footer border-top-0 pt-0 pb-3 d-flex gap-2">
                            <a href="/admin/lections?knowledge_id=<?= $k['id'] ?>" class="btn btn-sm btn-outline-primary flex-grow-1"><i class="fas fa-book-open"></i> Spravovať Lekcie</a>
                            <button type="button" class="btn btn-sm btn-light border js-edit-course-btn" data-course='<?= htmlspecialchars(json_encode($k), ENT_QUOTES, 'UTF-8') ?>' title="Upraviť"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn btn-sm btn-light border text-danger js-delete-course-btn" data-course-id="<?= $k['id'] ?>" title="Vymazať"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__) . '/Modals/Admin_knowledges_modals.php'; ?>
