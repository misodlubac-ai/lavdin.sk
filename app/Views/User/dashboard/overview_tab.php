<?php

/**
 * View: User/dashboard/overview_tab
 * User Dashboard Central Overview Tab
 *
 * Architectural Role:
 * Consolidated dashboard view showing upcoming appointments, recent transactions, recommended salons, and alerts.
 *
 * Layout Mode:
 * Partial sub-template included in User/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/User/index.php
 * - Sub-templates: app/Views/User/dashboard/stats.php
 * - Sub-templates: app/Views/User/dashboard/pinned.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $upcoming              Upcoming client reservations
 * @var array          $recent                Past completed appointment history
 */
?>
<!-- APPOINTMENTS + HISTORY -->
<div class="d-flex flex-column gap-4 reveal-up">
    <!-- Ongoing / Upcoming appointments (system.php style) -->
    <?php
use App\Models\Company;

    if (!empty($ongoing_res) || !empty($upcoming_res)): ?>
        <div class="dash-card mb-4 reveal-up" style="transition-delay:0.1s; padding:24px 26px">
            <div class="d-section-head">
                <h4 class="d-section-title">
                    <span class="ico" style="background:rgba(37,99,235,.1);color:#2563eb"><i
                            class="fas fa-calendar-check"></i></span>
                    Aktuálne termíny
                </h4>
                <button type="button" class="d-section-link btn btn-link p-0" data-bs-toggle="collapse"
                    data-bs-target="#upcomingSection">Všetky →</button>
            </div>
            <div id="upcomingSection" class="d-appt-list">
                <?php foreach ($ongoing_res as $i => $res): ?>
                    <div class="d-appt-card ongoing">
                        <div class="d-appt-datebox">
                            <div class="d-appt-day"><?= date('d', strtotime($res['date'])); ?></div>
                            <div class="d-appt-month"><?= date('M', strtotime($res['date'])); ?>
                            </div>
                        </div>
                        <div class="d-appt-body">
                            <div class="d-appt-status live"><span class="live-dot"></span>Prebieha</div>
                            <div class="d-appt-name"><?= htmlspecialchars($res['sluzba_name']); ?>
                            </div>
                            <div class="d-appt-meta">
                                <span><i class="fas fa-building"></i><?= htmlspecialchars($res['firma_name']); ?></span>
                                <span><i class="fas fa-clock"></i><?= date('H:i', strtotime($res['start_time'])); ?>
                                    – <?= date('H:i', strtotime($res['end_time'])); ?></span>
                            </div>
                        </div>
                        <div class="d-appt-right">
                            <div class="d-appt-price">
                                <?= number_format($res['price'], 2, ',', ' '); ?> €
                            </div>
                            <button type="button" class="d-appt-btn d-appt-btn-primary manage-res-btn"
                                data-res-id="<?= $res['id']; ?>"
                                data-res-json='<?= htmlspecialchars(json_encode(["sluzba_name" => $res['sluzba_name'], "firma_name" => $res['firma_name'], "date_sk" => date('d.m.Y', strtotime($res['date'])), "time_range" => date('H:i', strtotime($res['start_time'])) . ' – ' . date('H:i', strtotime($res['end_time'])), "city" => $res['city'], "price" => number_format($res['price'], 2, ',', '') . ' €', "employee" => (!empty($res['emp_firstname']) ? $res['emp_firstname'] . ' ' . $res['emp_lastname'] : null)]), ENT_QUOTES); ?>'>
                                <i class="fas fa-arrow-right"></i> Detail
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($upcoming_res as $i => $res): ?>
                    <div class="d-appt-card reveal-up" style="transition-delay: <?= $i * 0.05 + 0.1; ?>s">
                        <div class="d-appt-datebox">
                            <div class="d-appt-day"><?= date('d', strtotime($res['date'])); ?></div>
                            <div class="d-appt-month"><?= date('M', strtotime($res['date'])); ?>
                            </div>
                        </div>
                        <div class="d-appt-body">
                            <?php if (($res['status'] ?? '') === 'pending_payment'): ?>
                                <div class="d-appt-status" style="color: #dc2626; background: rgba(220,38,38,0.1);"><i class="fas fa-wallet" style="font-size:.55rem"></i> Čaká na platbu</div>
                            <?php elseif (($res['status'] ?? '') === 'pending'): ?>
                                <div class="d-appt-status" style="color: #ca8a04; background: rgba(202,138,4,0.1);"><i class="fas fa-hourglass-half" style="font-size:.55rem"></i> Čaká na potvrdenie</div>
                            <?php else: ?>
                                <div class="d-appt-status upcoming"><i class="far fa-clock" style="font-size:.55rem"></i> Potvrdené</div>
                            <?php endif; ?>
                            <div class="d-appt-name"><?= htmlspecialchars($res['sluzba_name']); ?>
                            </div>
                            <div class="d-appt-meta">
                                <span><i class="fas fa-clock"></i><?= date('H:i', strtotime($res['start_time'])); ?>
                                    – <?= date('H:i', strtotime($res['end_time'])); ?></span>
                                <span><i class="fas fa-building"></i><?= htmlspecialchars($res['firma_name']); ?></span>
                                <?php if (!empty($res['emp_firstname'])): ?><span><i
                                            class="fas fa-user-circle"></i><?= htmlspecialchars($res['emp_firstname'] . ' ' . $res['emp_lastname']); ?></span><?php endif; ?>
                            </div>
                        </div>
                        <div class="d-appt-right">
                            <div class="d-appt-price">
                                <?= number_format($res['price'], 2, ',', ' '); ?> €
                            </div>
                            <button type="button" class="d-appt-btn d-appt-btn-ghost manage-res-btn"
                                data-res-id="<?= $res['id']; ?>"
                                data-res-json='<?= htmlspecialchars(json_encode(["sluzba_name" => $res['sluzba_name'], "firma_name" => $res['firma_name'], "date_sk" => date('d.m.Y', strtotime($res['date'])), "time_range" => date('H:i', strtotime($res['start_time'])) . ' – ' . date('H:i', strtotime($res['end_time'])), "city" => $res['city'], "price" => number_format($res['price'], 2, ',', '') . ' €', "employee" => (!empty($res['emp_firstname']) ? $res['emp_firstname'] . ' ' . $res['emp_lastname'] : null)]), ENT_QUOTES); ?>'>
                                Spravovať
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="d-empty reveal-up mb-4">
            <div class="d-empty-icon"><i class="far fa-calendar"></i></div>
            <h5>Zatiaľ žiadne termíny</h5>
            <p>Objavte salóny vo vašom okolí a zarezervujte si prvý termín ešte dnes.</p>
            <a href="/katalog" class="d-cta-btn"><i class="fas fa-search"></i> Nájsť salón</a>
        </div>
    <?php endif; ?>

    <!-- Past history (collapsed) -->
    <?php if (!empty($past_res)): ?>
        <div class="dash-card mb-4 reveal-up" style="padding:24px 26px">
            <div class="d-section-head mb-3">
                <h5 class="d-section-title" style="font-size:1rem">
                    <span class="ico" style="background:rgba(100,116,139,.1);color:#64748b"><i
                            class="fas fa-history"></i></span>
                    História
                </h5>
                <span class="d-section-link"><?= count($past_res); ?> termínov</span>
            </div>
            <div class="d-appt-list">
                <?php foreach (array_slice($past_res, 0, 4) as $i => $res): ?>
                    <div class="d-appt-card" style="opacity:.75">
                        <div class="d-appt-datebox" style="opacity:.6">
                            <div class="d-appt-day" style="font-size:1.2rem">
                                <?= date('d', strtotime($res['date'])); ?>
                            </div>
                            <div class="d-appt-month"><?= date('M', strtotime($res['date'])); ?>
                            </div>
                        </div>
                        <div class="d-appt-body">
                            <div class="d-appt-name" style="font-size:.9rem">
                                <?= htmlspecialchars($res['sluzba_name']); ?>
                            </div>
                            <div class="d-appt-meta">
                                <span><i class="fas fa-building"></i><?= htmlspecialchars($res['firma_name']); ?></span>
                                <span><i class="fas fa-calendar"></i><?= date('d.m.Y', strtotime($res['date'])); ?></span>
                            </div>
                        </div>
                        <div class="d-appt-right">
                            <div class="d-appt-price" style="font-size:.95rem;color:#64748b; font-weight: 800;">
                                <?= number_format($res['price'], 2, ',', ' '); ?> €
                            </div>
                            <div class="d-flex flex-column gap-2 mt-1">
                                <a href="<?= $GLOBALS["app"]->get(Company::class)->getPreviewLink(null, $res['subdomain']); ?>?review=1"
                                    class="d-appt-btn d-appt-btn-ghost w-100 justify-content-center"
                                    ><i class="fas fa-star me-1"
                                        style="color:#3b82f6"></i>Ohodnotiť</a>
                                <a href="<?= $GLOBALS["app"]->get(Company::class)->getPreviewLink(null, $res['subdomain']); ?>"
                                    class="d-appt-btn d-appt-btn-primary w-100 justify-content-center"
                                    ><i class="fas fa-redo-alt me-1"></i>Znovu
                                    rezervovať</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Cancelled (compact) -->
    <?php if (!empty($cancelled_res)): ?>
        <div class="dash-card mb-4 reveal-up" style="padding:18px 22px">
            <div class="d-section-head mb-2">
                <h6 class="d-section-title" style="font-size:.9rem">
                    <span class="ico" style="background:rgba(239,68,68,.08);color:#ef4444"><i class="fas fa-ban"></i></span>
                    Zrušené termíny
                </h6>
                <span class="d-section-link text-danger"><?= count($cancelled_res); ?></span>
            </div>
            <div class="d-flex flex-column gap-2">
                <?php foreach (array_slice($cancelled_res, 0, 3) as $res): ?>
                    <div class="d-cancelled-row">
                        <div class="d-cancelled-name"><?= htmlspecialchars($res['sluzba_name']); ?>
                        </div>
                        <div class="d-cancelled-date"><?= date('d.m.Y', strtotime($res['date'])); ?>
                        </div>
                        <span class="badge"
                            style="background:rgba(239,68,68,0.1);color:#ef4444;font-size:0.65rem;font-weight:800;letter-spacing:.5px;">Zrušené</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>