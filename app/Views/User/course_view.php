<?php

/**
 * View: User/course_view
 * Customer Course Video Player & Curriculum
 *
 * Architectural Role:
 * Purchased course learning interface featuring video player, lesson curriculum, downloadable resources, and completion tracking.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('User/course_view').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserCourseController::view() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $course                Course entity data and lesson curriculum tree
 * @var array|null     $active_lesson         Currently playing lesson details
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>

<?php require_once dirname(__DIR__) . '/Layout/navbar/navbar.php'; ?>

<div class="container py-5 mt-5">
    <div class="mb-4">
        <a href="/user/?view=knowledges" class="text-decoration-none text-muted mb-2 d-inline-block"><i class="fas fa-arrow-left"></i> Späť na moje kurzy</a>
        <h1 class="h2 fw-bold"><?= htmlspecialchars($knowledge['name']) ?></h1>
        <p class="text-muted"><i class="fas fa-store"></i> <?= htmlspecialchars($knowledge['company_name']) ?></p>
    </div>

    <div class="row">
        <!-- Sidebar: Lections List -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 rounded-3 sticky-top" style="top: 100px; z-index: 1;">
                <div class="card-header  border-bottom-0 pt-4 pb-0">
                    <h5 class="fw-bold mb-3">Obsah kurzu</h5>
                    <?php
                        $total_lections = count($lections);
$completed_count = count(array_intersect(array_column($lections, 'id'), $completed_lections));
$progress_pct = $total_lections > 0 ? round(($completed_count / $total_lections) * 100) : 0;
?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-muted fw-bold">Pokrok: <?= $completed_count ?> / <?= $total_lections ?> lekcií</small>
                        <small class="text-primary fw-bold"><?= $progress_pct ?>%</small>
                    </div>
                    <div class="progress mb-3" style="height: 8px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $progress_pct ?>%;" aria-valuenow="<?= $progress_pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
                <div class="card-body p-0 mt-3">
                    <div class="list-group list-group-flush border-top">
                        <?php if (empty($lections)): ?>
                            <div class="p-4 text-muted text-center">
                                Zatiaľ žiadne lekcie.
                            </div>
                        <?php else: ?>
                            <?php foreach ($lections as $idx => $l): ?>
                                <?php
                $isActive = ($active_lection && $active_lection['id'] == $l['id']);
                                $isCompleted = in_array($l['id'], $completed_lections);
                                ?>
                                <a href="/user/course?id=<?= $knowledge['id'] ?>&lection=<?= $l['id'] ?>" 
                                   class="list-group-item list-group-item-action py-3 px-4 <?= $isActive ? 'active bg-primary text-white border-primary' : '' ?>"
                                   style="<?= $isActive ? '' : 'border-left: 3px solid transparent;' ?>">
                                    <div class="d-flex w-100 justify-content-between align-items-center">
                                        <div class="d-flex align-items-center">
                                            <?php if ($isCompleted): ?>
                                                <i class="fas fa-check-circle me-2 <?= $isActive ? 'text-light' : 'text-success' ?>"></i>
                                            <?php else: ?>
                                                <i class="far fa-circle me-2 <?= $isActive ? 'text-light' : 'text-muted' ?>"></i>
                                            <?php endif; ?>
                                            <h6 class="mb-0 fw-bold <?= $isActive ? 'text-white' : '' ?>"><?= $idx + 1 ?>. <?= htmlspecialchars($l['title']) ?></h6>
                                        </div>
                                        <?php if ($l['duration_minutes'] > 0): ?>
                                            <small class="<?= $isActive ? 'text-light' : 'text-muted' ?>"><?= (int)$l['duration_minutes'] ?> min</small>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content: Video & Text -->
        <div class="col-lg-8">
            <?php if ($active_lection): ?>
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <?php if (!empty($active_lection['video_url'])): ?>
                        <?php
                            $video_url = $active_lection['video_url'];
                        $embed_url = '';
                        if (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
                            preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $video_url, $matches);
                            if (isset($matches[1])) {
                                $embed_url = 'https://www.youtube.com/embed/' . $matches[1];
                            }
                        } elseif (strpos($video_url, 'vimeo.com') !== false) {
                            preg_match('/(?:www\.|player\.)?vimeo.com\/(?:channels\/(?:\w+\/)?|groups\/(?:[^\/]*)\/videos\/|album\/(?:\d+)\/video\/|video\/|)(\d+)(?:[a-zA-Z0-9_\-]+)?/i', $video_url, $matches);
                            if (isset($matches[1])) {
                                $embed_url = 'https://player.vimeo.com/video/' . $matches[1];
                            }
                        }
                ?>
                        <?php if ($embed_url): ?>
                            <div class="ratio ratio-16x9 rounded-top overflow-hidden">
                                <iframe src="<?= htmlspecialchars($embed_url) ?>" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                            </div>
                        <?php else: ?>
                            <div class="p-4 bg-light text-center rounded-top">
                                <a href="<?= htmlspecialchars($video_url) ?>" target="_blank" class="btn btn-primary"><i class="fas fa-play me-2"></i> Prehrať Video Externo</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="card-body p-4 p-md-5">
                        <h2 class="h3 fw-bold mb-4"><?= htmlspecialchars($active_lection['title']) ?></h2>
                        <?php if (!empty($active_lection['content_html'])): ?>
                            <div class="lection-content">
                                <?= $active_lection['content_html'] ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Táto lekcia nemá žiadny textový obsah.</p>
                        <?php endif; ?>

                        <div class="mt-5 pt-4 border-top text-center">
                            <?php $isCurrentlyCompleted = in_array($active_lection['id'], $completed_lections); ?>
                            <?php if (!$isCurrentlyCompleted): ?>
                                <button class="btn btn-success btn-lg px-5 py-3 rounded-pill shadow-sm complete-lection-btn" 
                                    data-lection-id="<?= $active_lection['id'] ?>"
                                    data-next-url="<?= $next_lection ? '/user/course?id=' . $knowledge['id'] . '&lection=' . $next_lection['id'] : '' ?>">
                                    <i class="fas fa-check-circle me-2"></i> Označiť ako dokončené
                                </button>
                            <?php else: ?>
                                <div class="text-success fw-bold mb-3"><i class="fas fa-check-circle me-1"></i> Lekcia dokončená</div>
                                <?php if ($next_lection): ?>
                                    <a href="/user/course?id=<?= $knowledge['id'] ?>&lection=<?= $next_lection['id'] ?>" class="btn btn-primary rounded-pill px-4">Pokračovať na ďalšiu lekciu <i class="fas fa-arrow-right ms-2"></i></a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <h4 class="text-muted">Vyberte si lekciu zo zoznamu</h4>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once dirname(path: __DIR__) . '/Layout/core/footer.php'; ?>
