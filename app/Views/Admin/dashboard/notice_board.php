<?php

/**
 * View: Admin/dashboard/notice_board
 * Admin Dashboard Internal Notice Board
 *
 * Architectural Role:
 * Internal salon notice board allowing managers to broadcast announcements, procedure updates, and reminders to staff.
 *
 * Layout Mode:
 * Partial sub-template included within Admin/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Admin/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $notices               Active staff notice announcements
 */
?>
<!-- ── NOTICE BOARD MANAGEMENT ─────────────────────────── -->
<div class="dash-fade-in delay-180 h-100">
    <div class="card-lavdin position-relative overflow-hidden h-100 d-flex flex-column">
        <!-- Subtle gradient accent line at the top, very elegant -->
        <div
            class="position-absolute top-0 start-0 end-0 h-3px bg-gradient-primary">
        </div>

        <div class="p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center border-bottom border-light">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary icon-box-44 rounded-3">
                    <i class="fas fa-bullhorn fs-5"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1 text-main font-heading fs-5 tracking-tight">
                        Firemná nástenka
                    </h5>
                    <span class="fs-sm text-muted fw-medium">Interné
                        oznamy pre váš tím</span>
                </div>
            </div>
            <button type="button" class="btn btn-lavdin-primary shadow-sm px-3 py-2 d-flex align-items-center gap-2 rounded-2 fs-sm"
                data-bs-toggle="modal" data-bs-target="#addNoticeModal">
                <i class="fas fa-plus"></i>
                <span class="fw-bold">Nový oznam</span>
            </button>
        </div>

        <div class="p-4 bg-transparent flex-grow-1" style="max-height: 500px; overflow-y: auto; overflow-x: hidden;">
            <div id="noticesList" class="row g-4">
                <?php
                try {
                    $notices = Database::getInstance()->fetchAll("SELECT n.*, COALESCE(u.username, u.email, 'Admin') as author_name FROM company_notices n LEFT JOIN users u ON n.author_id = u.id WHERE n.company_id = ? ORDER BY n.created_at DESC LIMIT 6", [$company_id]);
                } catch (Exception $e) {
                    $notices = [];
                    error_log("Notice fetch error (admin): " . $e->getMessage());
                }

                if (empty($notices)): ?>
                    <div class="col-12 py-5 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center mb-3 icon-box-64 rounded-circle bg-gray-soft text-muted">
                            <i class="fas fa-inbox fa-lg"></i>
                        </div>
                        <p class="mb-0 fw-500 fs-sm text-muted">
                            Momentálne nemáte žiadne aktívne oznamy pre váš tím.</p>
                    </div>
                <?php else:
                    foreach ($notices as $ntc):
                        $ntc_colors = ['info' => 'var(--pm-blue, #3b82f6)', 'warning' => '#3b82f6', 'danger' => '#ef4444'];
                        $ntc_bg = ['info' => 'rgba(59,130,246,0.06)', 'warning' => 'rgba(59,130,246,0.06)', 'danger' => 'rgba(239,68,68,0.06)'];
                        $ntc_clr = $ntc_colors[$ntc['type']] ?? 'var(--pm-blue, #3b82f6)';
                        $ntc_bg_clr = $ntc_bg[$ntc['type']] ?? 'rgba(59,130,246,0.06)';
                        ?>
                        <div class="col-12">
                            <div class="p-3 h-100 position-relative rounded-3"
                                style="background: <?= $ntc_bg_clr; ?>; border: 1px solid <?= $ntc_clr; ?>22;  transition: transform 0.2s ease, box-shadow 0.2s ease;">

                                <!-- Left accent bar -->
                                <div
                                    style="position: absolute; left: -1px; top: -1px; bottom: -1px; width: 4px; background: <?= $ntc_clr; ?>; ">
                                </div>

                                <div class="d-flex justify-content-between align-items-start mb-2 ms-2">
                                    <h6 class="fw-bold mb-0"
                                        style="color: <?= $ntc_clr; ?>; font-size: 0.95rem; font-family: var(--font-heading);">
                                        <?= htmlspecialchars($ntc['title']); ?>
                                    </h6>
                                    <button type="button"
                                        class="btn btn-sm p-0 delete-notice-btn d-flex align-items-center justify-content-center icon-box-24 text-muted bg-transparent border-0 opacity-75 transition-all"
                                        data-id="<?= $ntc['id']; ?>" title="Vymazať oznam">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <p class="mb-3 ms-2 fs-sm text-main lh-base line-clamp-3 opacity-75">
                                    <?= nl2br(htmlspecialchars($ntc['content'])); ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center ms-2 mt-auto pt-3 border-top"
                                    style="border-color: <?= $ntc_clr; ?>15 !important;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="d-flex align-items-center justify-content-center icon-box-22 rounded-circle" style="background: <?= $ntc_clr; ?>22; color: <?= $ntc_clr; ?>;">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <span class="fs-xs text-muted fw-medium">
                                            <?= htmlspecialchars($ntc['author_name']); ?>
                                        </span>
                                    </div>
                                    <div class="fs-xs text-muted fw-medium">
                                        <i class="far fa-clock me-1" style="opacity: 0.7;"></i>
                                        <?= date('d.m.Y H:i', strtotime($ntc['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach;
                endif; ?>
            </div>
        </div>
    </div>
</div>