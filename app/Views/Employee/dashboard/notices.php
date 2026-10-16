    <?php



/**
 * View: Employee/dashboard/notices
 * Employee Dashboard Notice Board
 *
 * Architectural Role:
 * Internal team announcements and salon management notice board for staff.
 *
 * Layout Mode:
 * Partial sub-template included within Employee/index.php dashboard view.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Employee\EmployeeIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Employee/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $admin_notes           Notes or direct announcements from salon management
 * @var int            $company_id            Associated tenant company ID
 */

    if (!empty($admin_notes)): ?>
        <div class="alert d-flex align-items-start gap-3 mb-4 dash-fade-in"
            style="background:rgba(14,165,233,0.08);border:1.5px solid rgba(14,165,233,0.25);padding:16px 20px;animation-delay:0.1s;">
            <i class="fas fa-bullhorn fa-lg mt-1" style="color:#0891b2;flex-shrink:0;"></i>
            <div>
                <div style="font-size:0.82rem;font-weight:800;color:#0369a1;margin-bottom:4px;">Odkaz od vedenia</div>
                <p class="mb-0 small" style="color:#334155;"><?= nl2br(htmlspecialchars($admin_notes)); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- ── OZNAMY / NÁSTENKA ────────────────────────────────── -->
    <?php
    try {
        $notices = Database::getInstance()->fetchAll("SELECT n.*, u.username as author_name FROM company_notices n JOIN users u ON n.author_id = u.id WHERE n.company_id = ? ORDER BY n.created_at DESC LIMIT 3", [$company_id]);
    } catch (Exception $e) {
        $notices = [];
        error_log("Notice fetch error (employee): " . $e->getMessage());
    }
if (!empty($notices)):
    ?>
        <div class="row mb-4 dash-fade-in" style="animation-delay:0.05s">
            <div class="col-12">
                <div class="card shadow-sm"
                    style=" background: var(--color-bg-card, #fff); overflow: hidden; border-left: 4px solid #2563eb !important;">
                    <div class="card-header pt-3 px-4 pb-0 d-flex justify-content-between align-items-center"
                        style="background: transparent;">
                        <h6 class="mb-0 fw-bold d-flex align-items-center gap-2"
                            style="color: var(--color-text-main, #0f172a);">
                            <i class="fas fa-bullhorn text-primary"></i> Firemná nástenka
                        </h6>
                        <span class="text-muted small" style="font-size: 0.7rem;">Najnovšie oznamy</span>
                    </div>
                    <div class="card-body p-4 pt-2">
                        <div class="row g-3">
                            <?php foreach ($notices as $ntc):
                                $ntc_colors = ['info' => '#3b82f6', 'warning' => '#3b82f6', 'danger' => '#ef4444'];
                                $ntc_clr = $ntc_colors[$ntc['type']] ?? '#3b82f6';
                                ?>
                                <div class="col-md-4">
                                    <div class="p-3 h-100 rounded-1"
                                        style="background: rgba(0,0,0,0.02); border: 1px dashed rgba(0,0,0,0.1);">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span
                                                style="width: 8px; height: 8px;  background: <?= $ntc_clr; ?>;"></span>
                                            <h6 class="fw-bold mb-0 small" style="color: var(--color-text-main, #0f172a);">
                                                <?= htmlspecialchars($ntc['title']); ?>
                                            </h6>
                                        </div>
                                        <p class="small text-muted mb-0" style="font-size: 0.8rem; line-height: 1.4;">
                                            <?= nl2br(htmlspecialchars($ntc['content'])); ?>
                                        </p>
                                        <div class="mt-2 text-end"
                                            style="font-size: 0.62rem; color: #94a3b8; font-weight: 700;">
                                            <i class="fas fa-user-edit me-1"></i>
                                            <?= htmlspecialchars($ntc['author_name']); ?> ·
                                            <?= date('d.m.', strtotime($ntc['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
