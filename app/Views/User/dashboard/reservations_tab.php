<?php



/**
 * View: User/dashboard/reservations_tab
 * User Dashboard All Reservations Tab
 *
 * Architectural Role:
 * Full reservation history tab with status filter tabs (confirmed, completed, cancelled) and re-book triggers.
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
 * @var array          $reservations          Complete list of user reservations
 * @var mixed          $ongoing_res           Context variable
 * @var mixed          $upcoming_res          Context variable
 * @var mixed          $past_res              Context variable
 * @var mixed          $cancelled_res         Context variable
 */

$armor ??= "";

if (!defined('IN_LAVDIN')) {
    exit;
}
?>

<style <?= $armor; ?>>
.timeline-container {
    position: relative;
    padding-left: 40px;
    margin-top: 20px;
}

.timeline-container::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: rgba(59, 130, 246, 0.2);
    border-radius: 2px;
}

.timeline-item {
    position: relative;
    margin-bottom: 30px;
}

.timeline-dot {
    position: absolute;
    left: -40px;
    top: 20px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #3b82f6;
    border: 3px solid var(--dash-card-bg);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
    transform: translateX(10.5px);
    z-index: 2;
}

.timeline-item.ongoing .timeline-dot {
    background: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
    animation: pulse-dot 2s infinite;
}

@keyframes pulse-dot {
    0% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4);
    }

    70% {
        box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
    }

    100% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
    }
}

.timeline-content {
    background: var(--dash-card-bg);
    border: 1px solid var(--dash-border);
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
    transition: transform 0.2s, box-shadow 0.2s;
}

.timeline-content:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
}

.timeline-date-badge {
    display: inline-block;
    background: rgba(59, 130, 246, 0.1);
    color: #3b82f6;
    padding: 6px 12px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.85rem;
    margin-bottom: 12px;
}

.timeline-item.ongoing .timeline-date-badge {
    background: rgba(16, 185, 129, 0.1);
    color: #10b981;
}
</style>

<div class="dash-card reveal-up mb-4">
    <div class="dash-card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0 fw-bold">Tvoje Rezervácie</h5>
            <p class="mb-0 text-muted small">Prehľad tvojich plánovaných a minulých termínov.</p>
        </div>
    </div>

    <div class="dash-card-body p-4">
        <!-- Tabs -->
        <ul class="nav nav-pills dash-nav-pills mb-4" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#pills-upcoming" type="button"
                    role="tab">
                    Nadchádzajúce <span
                        class="badge bg-primary ms-1"><?= count($ongoing_res) + count($upcoming_res); ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pills-history" type="button" role="tab">
                    História <span class="badge bg-secondary ms-1"><?= count($past_res); ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#pills-cancelled" type="button"
                    role="tab">
                    Zrušené <span class="badge bg-secondary ms-1"><?= count($cancelled_res); ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContent">
            <!-- UPCOMING -->
            <div class="tab-pane fade show active" id="pills-upcoming" role="tabpanel">
                <?php if (empty($ongoing_res) && empty($upcoming_res)): ?>
                <div class="text-center py-5">
                    <div class="mb-3">
                        <div
                            style="width: 64px; height: 64px; border-radius: 50%; background: rgba(59,130,246,0.1); color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin: 0 auto;">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                    </div>
                    <h6 class="fw-bold mb-1">Žiadne nadchádzajúce termíny</h6>
                    <p class="text-muted small mb-4">Nemáte naplánované žiadne rezervácie.</p>
                    <a href="<?= PANEL_URL; ?>/katalog" class="btn btn-primary rounded-1px px-4">
                        Objavovať salóny
                    </a>
                </div>
                <?php else: ?>
                <div class="timeline-container">
                    <?php foreach ([...$ongoing_res, ...$upcoming_res] as $i => $res): ?>
                    <?php $is_ongoing = in_array($res, $ongoing_res); ?>
                    <div class="timeline-item <?= $is_ongoing ? 'ongoing' : '' ?> reveal-up"
                        style="transition-delay: <?= $i * 0.05 + 0.1; ?>s">
                        <div class="timeline-dot"></div>
                        <div class="timeline-content">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="timeline-date-badge">
                                        <i class="fas fa-calendar-day me-1"></i>
                                        <?= date('d.m.Y', strtotime($res['date'])); ?>
                                        |
                                        <?= date('H:i', strtotime($res['start_time'])); ?>
                                        -
                                        <?= date('H:i', strtotime($res['end_time'])); ?>
                                    </div>
                                    <h5 class="fw-bold mb-1">
                                        <?= htmlspecialchars($res['sluzba_name']); ?>
                                    </h5>
                                    <div class="text-muted small mb-3">
                                        <span class="me-3"><i class="fas fa-building me-1"></i>
                                            <?= htmlspecialchars($res['firma_name']); ?></span>
                                        <?php if (!empty($res['emp_firstname'])): ?>
                                        <span><i class="fas fa-user-tie me-1"></i>
                                            <?= htmlspecialchars($res['emp_firstname'] . ' ' . $res['emp_lastname']); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex gap-2 align-items-center">
                                        <?php if ($is_ongoing): ?>
                                        <span
                                            class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25"><span
                                                class="live-dot me-1"
                                                style="width:6px;height:6px;display:inline-block;background:#10b981;animation:pulse-dot 2s infinite;"></span>
                                            Prebieha</span>
                                        <?php elseif (($res['status'] ?? '') === 'pending_payment'): ?>
                                        <span
                                            class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25"><i
                                                class="fas fa-wallet me-1"></i> Čaká na platbu</span>
                                        <?php elseif (($res['status'] ?? '') === 'pending'): ?>
                                        <span
                                            class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25"><i
                                                class="fas fa-hourglass-half me-1"></i> Čaká na potvrdenie</span>
                                        <?php else: ?>
                                        <span
                                            class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25"><i
                                                class="far fa-clock me-1"></i> Potvrdené</span>
                                        <?php endif; ?>

                                        <span class="fw-bold ms-2"
                                            style="color: var(--dash-text);"><?= number_format($res['price'], 2, ',', ' '); ?>
                                            €</span>
                                    </div>
                                </div>
                                <div>
                                    <button type="button"
                                        class="btn btn-sm <?= $is_ongoing ? 'btn-success' : 'btn-outline-primary' ?> rounded-1px manage-res-btn"
                                        data-res-id="<?= $res['id']; ?>"
                                        data-res-json='<?= htmlspecialchars(json_encode(["sluzba_name" => $res['sluzba_name'], "firma_name" => $res['firma_name'], "date_sk" => date('d.m.Y', strtotime($res['date'])), "time_range" => date('H:i', strtotime($res['start_time'])) . ' – ' . date('H:i', strtotime($res['end_time'])), "city" => $res['city'], "price" => number_format($res['price'], 2, ',', '') . ' €', "employee" => (!empty($res['emp_firstname']) ? $res['emp_firstname'] . ' ' . $res['emp_lastname'] : null)]), ENT_QUOTES); ?>'>
                                        Spravovať
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- HISTORY -->
            <div class="tab-pane fade" id="pills-history" role="tabpanel">
                <?php if (empty($past_res)): ?>
                <div class="text-center py-5 text-muted">Zatiaľ ste u nás neboli na žiadnom termíne.</div>
                <?php else: ?>
                <div class="timeline-container" style="opacity: 0.85;">
                    <?php foreach ($past_res as $i => $res): ?>
                    <div class="timeline-item reveal-up" style="transition-delay: <?= $i * 0.05; ?>s">
                        <div class="timeline-dot"
                            style="background: var(--dash-border); box-shadow: 0 0 0 3px var(--dash-border);">
                        </div>
                        <div class="timeline-content" style="background: var(--dash-bg);">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="timeline-date-badge"
                                        style="background: rgba(156, 163, 175, 0.1); color: var(--dash-text-muted);">
                                        <i class="fas fa-calendar-check me-1"></i>
                                        <?= date('d.m.Y', strtotime($res['date'])); ?>
                                        |
                                        <?= date('H:i', strtotime($res['start_time'])); ?>
                                    </div>
                                    <h6 class="fw-bold mb-1" style="color: var(--dash-text);">
                                        <?= htmlspecialchars($res['sluzba_name']); ?>
                                    </h6>
                                    <div class="text-muted small mb-2">
                                        <i class="fas fa-building me-1"></i>
                                        <?= htmlspecialchars($res['firma_name']); ?>
                                    </div>
                                </div>
                                <div class="d-flex flex-column align-items-end gap-2">
                                    <span class="fw-bold"
                                        style="color: var(--dash-text);"><?= number_format($res['price'], 2, ',', ' '); ?>
                                        €</span>
                                    <div class="d-flex gap-2 mt-2">
                                        <a href="<?= $GLOBALS["app"]->get(\App\Models\Company::class)->getPreviewLink(null, $res['subdomain']); ?>?review=1"
                                            class="btn btn-sm btn-outline-primary rounded-1px">
                                            <i class="fas fa-star"></i> Hodnotiť
                                        </a>
                                        <a href="<?= $GLOBALS["app"]->get(\App\Models\Company::class)->getPreviewLink(null, $res['subdomain']); ?>"
                                            class="btn btn-sm btn-primary rounded-1px">
                                            <i class="fas fa-redo-alt"></i> Znovu
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- CANCELLED -->
            <div class="tab-pane fade" id="pills-cancelled" role="tabpanel">
                <div class="d-flex flex-column gap-2">
                    <?php if (empty($cancelled_res)): ?>
                    <div class="text-center py-5 text-muted">Vaša história je čistá, žiadne zrušené termíny.</div>
                    <?php else: ?>
                    <?php foreach ($cancelled_res as $res): ?>
                    <div class="d-cancelled-row">
                        <div class="d-cancelled-name">
                            <?= htmlspecialchars($res['sluzba_name']); ?>
                        </div>
                        <div class="d-cancelled-date">
                            <?= date('d.m.Y', strtotime($res['date'])); ?>
                        </div>
                        <span class="badge bg-danger bg-opacity-10 text-danger">Zrušené</span>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>