<?php

/**
 * View: Admin/lections
 * Salon Academy Course Lessons Editor
 *
 * Architectural Role:
 * Curriculum management desk for organizing video lessons, attaching study materials, and managing student access for training courses.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminLectionsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Admin_lections_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $lessons               Course lessons curriculum data
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="/admin/knowledges" class="text-muted text-decoration-none mb-2 d-inline-block"><i class="fas fa-arrow-left"></i> Späť na kurzy</a>
            <h1 class="h3 mb-1 font-weight-bold">Lekcie: <?= htmlspecialchars($knowledge['name'] ?? '') ?></h1>
            <p class="text-muted mb-0">Pridávajte videá a obsah pre študentov tohto kurzu.</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createLectionModal">
            <i class="fas fa-plus"></i> Nová Lekcia
        </button>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Názov Lekcie</th>
                            <th class="px-4 py-3">Video URL</th>
                            <th class="px-4 py-3">Trvanie (min)</th>
                            <th class="px-4 py-3 text-end">Akcie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lections)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-play-circle fa-3x mb-3 text-light"></i>
                                    <h5>Tento kurz zatiaľ nemá žiadne lekcie</h5>
                                    <p>Kliknite na tlačidlo "Nová Lekcia" vpravo hore.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lections as $idx => $l): ?>
                                <tr>
                                    <td class="px-4 py-3 font-weight-bold text-muted"><?= $idx + 1 ?></td>
                                    <td class="px-4 py-3 font-weight-bold"><?= htmlspecialchars($l['title']) ?></td>
                                    <td class="px-4 py-3 text-muted small"><?= htmlspecialchars($l['video_url'] ?: '-') ?></td>
                                    <td class="px-4 py-3"><?= (int)$l['duration_minutes'] ?> min</td>
                                    <td class="px-4 py-3 text-end">
                                        <button class="btn btn-sm btn-outline-danger js-delete-lection" data-lection-id="<?= $l['id'] ?>"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/Modals/Admin_lections_modals.php'; ?>
