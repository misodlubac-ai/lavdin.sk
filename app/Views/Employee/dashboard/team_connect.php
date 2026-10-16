<?php

/**
 * View: Employee/dashboard/team_connect
 * Employee Dashboard Team Shift Connect
 *
 * Architectural Role:
 * Colleague shift presence and internal staff communication widget showing active team members on shift today.
 *
 * Layout Mode:
 * Partial sub-template included within Employee/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Employee\EmployeeIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Template: app/Views/Employee/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $coworkers             List of staff members working on current date
 */
?>
    <!-- ── TEAM CONNECT / TÍMOVÁ ZÓNA ───────────────────────────── -->
    <div class="row g-4 mb-4 dash-fade-in" style="animation-delay:0.1s;">
        <!-- Spoločný úspech -->
        <div class="col-md-4">
            <div class="card h-100"
                style="background: linear-gradient(135deg, #1e293b, #0f172a);  padding: 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); color: #fff;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="mb-0 fw-bold d-flex align-items-center gap-2" style="font-size: 0.95rem;">
                        <i class="fas fa-users" style="color: #60a5fa;"></i> Zdieľaný úspech
                    </h6>
                    <span
                        class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25">Dnes</span>
                </div>
                <div class="d-flex align-items-end gap-3 mb-2">
                    <div style="font-size: 2.5rem; font-weight: 900; line-height: 1.5;">
                        <?= $team_stats['today_total']; ?>
                    </div>
                    <div
                        style="font-weight: 700; color: #94a3b8; font-size: 0.8rem; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.5px;">
                        Tímových rezervácií</div>
                </div>
                <!-- Mini progress bar logic: your share vs total -->
                <?php

use App\Models\Media;

                        $my_percent = $team_stats['today_total'] > 0 ? round(($stats['today'] / $team_stats['today_total']) * 100) : 0;
                        ?>
                <p style="font-size: 0.8rem; color: #cbd5e1; margin-top: 10px; margin-bottom: 5px;">Tvoj podiel na
                    dnešku tvorí úžasných <strong><?= $my_percent; ?>%</strong>!</p>
                <div class="progress" style="height: 6px; background: rgba(255,255,255,0.1); ">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $my_percent; ?>%;"
                        aria-valuenow="<?= $my_percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>

        <!-- Kolegovia v práci -->
        <div class="col-md-8">
            <div class="card h-100"
                style="background: var(--color-bg-card, #fff); border: 1px solid var(--color-border, rgba(0,0,0,0.05)) !important;  box-shadow: 0 4px 14px rgba(0,0,0,0.02);">
                <div class="card-header pt-3 px-4 pb-0" style="background: transparent;">
                    <h6 class="mb-0 fw-bold d-flex align-items-center gap-2"
                        style="color: var(--color-text-main, #0f172a); font-size: 0.95rem;">
                        <i class="fas fa-street-view" style="color: #0891b2;"></i> Tím a Kolegovia
                    </h6>
                    <p class="small text-muted mb-0" style="font-size: 0.8rem;">Buďte v spojení so svojím tímom.</p>
                </div>
                <div class="card-body px-4 py-3 pb-4">
                    <div class="d-flex flex-nowrap overflow-auto pb-2" style="scrollbar-width: thin; gap: 16px;">
                        <?php if (empty($colleagues)): ?>
                            <div class="text-muted small py-3"><i class="fas fa-info-circle me-1"></i> Vo vašom tíme
                                momentálne nie sú ďalší zamestnanci.</div>
                        <?php else: ?>
                            <?php foreach ($colleagues as $coll):
                                $is_online = is_user_online($coll['user_id'] ?? 0, $coll['last_active']);
                                $avatar = Media::getUrl($coll['avatar'] ?? '', '/assets/images/avatars/prof1.png');
                                ?>
                                <!-- Colleague Card -->
                                <div
                                    style="min-width: 130px; background: var(--color-bg-subtle, var(--color-bg-card, #f8fafc)); border: 1px solid var(--color-border, #e2e8f0);  padding: 12px; text-align: center; position: relative;">
                                    <div style="position: relative; display: inline-block; margin-bottom: 8px;">
                                        <img src="<?= $avatar; ?>"
                                            style="width: 48px; height: 48px;  object-fit: cover; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1);"
                                            alt="Avatar">
                                        <span
                                            style="position: absolute; bottom: 2px; right: 2px; width: 12px; height: 12px;  border: 2px solid #fff; background: <?= $is_online ? '#3b82f6' : '#94a3b8'; ?>;"
                                            title="<?= $is_online ? 'Zastihneš hneď' : 'Offline'; ?>"></span>
                                    </div>
                                    <div style="font-weight: 800; color: var(--color-text-main, #0f172a); font-size: 0.8rem; line-height: 1.1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                        title="<?= htmlspecialchars($coll['firstname'] . ' ' . $coll['lastname']); ?>">
                                        <?= htmlspecialchars($coll['firstname']); ?>
                                    </div>
                                    <div
                                        style="font-size: 0.65rem; font-weight: 700; color: #64748b; margin-top: 2px; text-transform: uppercase;">
                                        <i class="fas fa-calendar-check text-primary opacity-75"></i>
                                        <?= $coll['today_res']; ?> dnes
                                    </div>
                                    <a href="/chat?user_name=<?= urlencode($coll['username']); ?>"
                                        class="btn btn-outline-primary mt-2 w-100"
                                        style="padding: 3px 0; font-size: 0.65rem; font-weight: 800; ">
                                        <i class="fas fa-paper-plane"></i> Napísať
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
