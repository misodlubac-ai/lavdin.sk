<?php

/**
 * View: User/dashboard/knowledges_tab
 * User Dashboard Knowledge & Articles Tab
 *
 * Architectural Role:
 * Client educational tab providing access to articles, beauty tips, and guides shared by salons.
 *
 * Layout Mode:
 * Partial sub-template included in User/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/User/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $articles              Published articles and knowledge base guides
 */
?>
<div class="reveal-up">
    <div class="dash-card mb-4" style="padding:24px 26px">
        <div class="d-section-head mb-4">
            <h4 class="d-section-title">
                <span class="ico" style="background:rgba(37,99,235,.1);color:#2563eb"><i
                        class="fas fa-graduation-cap"></i></span>
                Moje Vzdelávacie Kurzy
            </h4>
        </div>

        <div class="d-appt-list">
            <?php if (empty($my_knowledges)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-graduation-cap fs-1 mb-3 opacity-25"></i>
                <p>Zatiaľ ste sa nezapísali do žiadneho kurzu.</p>
            </div>
            <?php else: ?>
            <?php foreach ($my_knowledges as $i => $knowledge): ?>
            <div class="d-appt-card reveal-up" style="transition-delay: <?= $i * 0.05 + 0.1; ?>s">
                <div class="d-appt-datebox">
                    <div class="d-appt-day"><?= date('d', strtotime($knowledge['enrolled_at'])); ?></div>
                    <div class="d-appt-month"><?= date('M', strtotime($knowledge['enrolled_at'])); ?></div>
                </div>
                <div class="d-appt-body">
                    <div class="d-appt-status live" style="color: #2563eb;"><span class="live-dot"
                            style="background: #2563eb"></span>Aktívny prístup</div>

                    <div class="d-appt-name">
                        <?= htmlspecialchars($knowledge['course_name']); ?>
                    </div>
                    <div class="d-appt-meta mt-1">
                        <span><i class="fas fa-store"></i><?= htmlspecialchars($knowledge['company_name']); ?></span>
                        <span><i class="fas fa-file-video"></i> Video lekcie</span>
                    </div>
                </div>
                <div class="d-appt-right">
                    <a href="/user/course?id=<?= $knowledge['knowledge_id'] ?>" class="d-appt-btn d-appt-btn-primary w-100 mt-2 text-decoration-none text-center"><i class="fas fa-play me-2"></i>Spustiť kurz</a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

