<?php

/**
 * View: Admin/dashboard/upcoming
 * Admin Dashboard Recent Orders & Bookings Tab
 *
 * Architectural Role:
 * Tabbed queue displaying today's upcoming appointments and recent retail e-shop orders with status badges.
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
 * @var array          $upcoming_reservations Today's scheduled appointment reservations
 */
?>
<!-- Upcoming Reservations & Activity -->
<div class="row mb-4 g-4">
    <div class="col-lg-8">
        <div class="card-lavdin h-100">
            <div
                class="p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center border-bottom border-light">
                <div class="d-flex align-items-center gap-3">
                    <div
                        class="d-flex align-items-center justify-content-center shadow-sm bg-primary-soft text-primary icon-box-48 rounded-3">
                        <i class="fas fa-list-ul fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1 text-main fs-5 tracking-tight">
                            Najnovšie objednávky</h5>
                        <span class="text-muted fs-sm fw-medium">Prehľad rezervácií a predajov</span>
                    </div>
                </div>
                <a href="reservations"
                    class="btn btn-sm d-flex align-items-center gap-2 fw-bold text-primary bg-primary-soft text-decoration-none fs-sm">
                    Zobraziť všetky <i class="fas fa-arrow-right fs-xs"></i></a>
            </div>
            <ul class="nav nav-pills mb-4 gap-2 flex-nowrap overflow-auto pb-1" id="dashboardOrdersTab" role="tablist"
                style="-ms-overflow-style: none; scrollbar-width: none;">
                <style>
                #dashboardOrdersTab::-webkit-scrollbar {
                    display: none;
                }
                </style>
                <li class="nav-item flex-shrink-0" role="presentation">
                    <button class="nav-link active rounded-pill px-4 fw-bold shadow-sm fs-sm" id="tab-sluzby"
                        data-bs-toggle="pill" data-bs-target="#pane-sluzby" type="button" role="tab">Služby</button>
                </li>
                <li class="nav-item flex-shrink-0" role="presentation">
                    <button class="nav-link rounded-pill px-4 fw-bold fs-sm text-muted" id="tab-produkty" type="button"
                        data-bs-toggle="modal" data-bs-target="#wipModal">Produkty <span
                            class="badge bg-warning text-dark ms-1" style="font-size:0.6rem;">WIP</span></button>
                </li>
                <li class="nav-item flex-shrink-0" role="presentation">
                    <button class="nav-link rounded-pill px-4 fw-bold fs-sm text-muted" id="tab-kurzy" type="button"
                        data-bs-toggle="modal" data-bs-target="#wipModal">Kurzy <span
                            class="badge bg-warning text-dark ms-1" style="font-size:0.6rem;">WIP</span></button>
                </li>
            </ul>

            <div class="tab-content" id="dashboardOrdersTabContent">
                <div class="tab-pane fade show active" id="pane-sluzby" role="tabpanel">
                    <?php if (!($has_booking ?? true)): ?>
                    <div class="py-5 text-center">
                        <div
                            class="d-inline-flex align-items-center justify-content-center mb-3 icon-box-80 bg-info-soft text-info rounded-circle">
                            <i class="fas fa-calendar-times fa-2x"></i>
                        </div>
                        <h4 class="fw-bold mb-2 font-heading">Online rezervácie nie sú aktívne</h4>
                        <p class="text-muted mb-4 mx-auto max-w-350">Váš podnik momentálne funguje v režime bez automatického kalendára termínov. Rezervácie si môžete kedykoľvek zapnúť.</p>
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            <a href="/admin/modules" class="btn btn-primary px-4 shadow-sm rounded-3"><i
                                    class="fas fa-toggle-on me-2"></i>Aktivovať online rezervácie</a>
                            <a href="/admin/settings?view=services" class="btn btn-outline-secondary px-4 rounded-3">
                                <i class="fas fa-list me-2"></i>Upraviť služby
                            </a>
                        </div>
                    </div>
                    <?php elseif (empty($upcoming_reservations ?? [])): ?>
                    <div class="py-5 text-center">
                        <div
                            class="d-inline-flex align-items-center justify-content-center mb-3 icon-box-80 bg-primary-soft text-primary rounded-circle">
                            <i class="far fa-calendar-alt fa-2x"></i>
                        </div>
                        <h4 class="fw-bold mb-2 font-heading">Zatiaľ žiadne rezervácie</h4>
                        <p class="text-muted mb-4 mx-auto max-w-350">Keď si zákazníci zarezervujú vaše
                            služby, zobrazia sa tu.</p>
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            <a href="/admin/settings?view=services" class="btn btn-primary px-4 shadow-sm rounded-3"><i
                                    class="fas fa-plus me-2"></i>Pridať službu</a>
                            <button type="button"
                                class="btn btn-outline-secondary px-4 rounded-3 js-trigger-share-link">
                                <i class="fas fa-share me-2"></i>Zdieľať odkaz
                            </button>
                        </div>
                        <div
                            class="mt-4 p-3 rounded-3 text-start mx-auto max-w-400 border-start border-4 border-primary">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="fas fa-lightbulb text-warning"></i> <span class="fw-bold small">Tip pre viac
                                    rezervácií</span>
                            </div>
                            <p class="mb-0 small text-muted">Salóny s aspoň 3 rôznymi službami a vyplneným popisom
                                získavajú
                                v priemere 2× viac rezervácií.</p>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php
                            /** @var array $upcoming_reservations */
                            foreach ($upcoming_reservations as $ur):
                                $sc_map = ['confirmed' => ['d1fae5', '065f46', 'Potvrdené'], 'pending' => ['fef3c7', '92400e', 'Čaká'], 'paid' => ['dbeafe', '1e40af', 'Zaplatené']];
                                $sc = $sc_map[$ur['status']] ?? ['f1f5f9', '64748b', ucfirst($ur['status'])];
                                $res_date = lavdin_date_format($ur['date']);
                                $is_today = ($ur['date'] === date('Y-m-d'));
                                ?>
                        <div class="d-flex align-items-center gap-4 p-3 ur-card-item"
                            style=" transition: all 0.3s ease; border: 1px solid rgba(0,0,0,0.03);">
                            <!-- Date box -->
                            <div class="text-center flex-shrink-0 shadow-sm"
                                style="min-width:60px; background: var(--color-bg-card); border:1px solid rgba(0,0,0,0.05);  padding:10px 6px;">
                                <div
                                    style="font-size: 1.4rem; font-weight:800; color: var(--color-text-main); line-height:1; font-family: 'Outfit', sans-serif;">
                                    <?= lavdin_date_format($ur['date'], 'd'); ?>
                                </div>
                                <div
                                    style="font-size:0.6rem; font-weight:700; text-transform:uppercase; letter-spacing:1px; color: var(--pm-blue, #2563eb); margin-top: 2px;">
                                    <?= lavdin_date_format($ur['date'], 'M'); ?>
                                </div>
                            </div>
                            <!-- Info -->
                            <div style="flex:1; min-width:0;">
                                <div class="d-flex align-items-center mb-1"
                                    style="font-size:1rem; font-weight:700; color: var(--color-text-main); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    <?= htmlspecialchars($ur['first_name'] . ' ' . $ur['last_name']); ?>
                                    <?php if (!empty($ur['company_name'])): ?>
                                    <span class="badge fw-normal ms-2"
                                        style="font-size: 0.65rem; background: var(--color-bg-subtle); color: var(--color-text-muted);  padding: 4px 8px;"><?= htmlspecialchars($ur['company_name']); ?></span>
                                    <?php endif; ?>
                                    <?php if ($is_today): ?><span
                                        style="font-size:0.65rem; font-weight:700; color:#2563eb; background:rgba(59,130,246,0.1); padding:4px 8px;  margin-left:8px;">Dnes</span><?php endif; ?>
                                </div>
                                <div class="d-flex align-items-center gap-2"
                                    style="font-size:0.85rem; color: var(--color-text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    <span class="fw-medium"><i class="fas fa-cut me-1"
                                            style="font-size: 0.75rem; opacity: 0.7;"></i>
                                        <?= htmlspecialchars($ur['service_name']); ?></span>
                                    <span style="opacity: 0.5;">•</span>
                                    <span>
                                        <i class="far fa-clock me-1" style="font-size:0.75rem; opacity: 0.7;"></i>
                                        <?= substr($ur['start_time'], 0, 5); ?>&ndash;<?= substr($ur['end_time'], 0, 5); ?>
                                    </span>
                                </div>
                            </div>
                            <!-- Price + status -->
                            <div class="text-end flex-shrink-0 d-flex flex-column align-items-end gap-1">
                                <div
                                    style="font-size:1.1rem; font-weight:800; color: var(--color-text-main); font-family: 'Outfit', sans-serif;">
                                    <?= number_format($ur['price'], 2, ',', '&nbsp;'); ?>&nbsp;€
                                </div>
                                <div>
                                    <span
                                        style="background:#<?= $sc[0]; ?>; color:#<?= $sc[1]; ?>; padding:4px 10px;  font-size:0.65rem; font-weight:700; letter-spacing:0.5px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);"><?= $sc[2]; ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div> <!-- /pane-sluzby -->

                <div class="tab-pane fade" id="pane-produkty" role="tabpanel">
                    <div class="py-5 text-center">
                        <div
                            class="d-inline-flex align-items-center justify-content-center mb-3 icon-box-80 bg-success-soft text-success rounded-circle">
                            <i class="fas fa-box-open fa-2x"></i>
                        </div>
                        <h4 class="fw-bold mb-2 font-heading">Zatiaľ žiadne objednávky</h4>
                        <p class="text-muted mb-4 mx-auto max-w-350">Predávajte fyzické alebo digitálne produkty priamo
                            cez Lavdin.</p>
                        <a href="products" class="btn btn-primary px-4 shadow-sm rounded-3"><i
                                class="fas fa-plus me-2"></i>Pridať produkt</a>
                    </div>
                </div> <!-- /pane-produkty -->

                <div class="tab-pane fade" id="pane-kurzy" role="tabpanel">
                    <div class="py-5 text-center">
                        <div
                            class="d-inline-flex align-items-center justify-content-center mb-3 icon-box-80 bg-purple-soft text-purple rounded-circle">
                            <i class="fas fa-graduation-cap fa-2x"></i>
                        </div>
                        <h4 class="fw-bold mb-2 font-heading">Zatiaľ žiadne zápisy</h4>
                        <p class="text-muted mb-4 mx-auto max-w-350">Vytvorte si vlastné kurzy a zdieľajte svoje
                            vedomosti za predplatné alebo jednorazový poplatok.</p>
                        <a href="knowledges" class="btn btn-primary px-4 shadow-sm rounded-3"><i
                                class="fas fa-plus me-2"></i>Vytvoriť kurz</a>
                    </div>
                </div> <!-- /pane-kurzy -->
            </div> <!-- /tab-content -->
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-lavdin h-100 mb-0">
            <div
                class="p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center border-bottom border-light">
                <div class="d-flex align-items-center gap-3">
                    <div
                        class="d-flex align-items-center justify-content-center shadow-sm bg-primary-soft text-primary icon-box-48 rounded-3">
                        <i class="fas fa-bolt fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1 text-main fs-5 tracking-tight">
                            Aktivita</h5>
                        <span class="text-muted fs-sm fw-medium">Najnovšie
                            zmeny</span>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <div class="timeline-widget">
                    <?php
                    $recent_activities = \App\Core\Classes\Database::getInstance()->fetchAll(
                        "SELECT o.created_at, o.status, s.name as service_name, o.first_name, o.last_name 
                        FROM orders o JOIN services s ON o.service_id = s.id WHERE o.company_id = ? 
                        ORDER BY o.created_at DESC LIMIT 5", [$company_id ?? null]);
                    if (empty($recent_activities)):
                        ?>
                    <div class="text-center py-4 text-muted small">Žiadna nedávna aktivita.</div>
                    <?php else:
                        foreach ($recent_activities as $act):
                            $time_diff = time() - strtotime($act['created_at']);
                            if ($time_diff < 3600) {
                                $time_str = floor($time_diff / 60) . ' min pred';
                            } elseif ($time_diff < 86400) {
                                $time_str = floor($time_diff / 3600) . ' hod pred';
                            } else {
                                $time_str = floor($time_diff / 86400) . ' dní pred';
                            }

                            $dot_class = 'timeline-dot';
                            $act_text = "Nová rezervácia";
                            if ($act['status'] === 'confirmed' || $act['status'] === 'paid') {
                                $dot_class .= ' success';
                                $act_text = "Potvrdená rezervácia";
                            } elseif ($act['status'] === 'cancelled') {
                                $dot_class .= ' danger';
                                $act_text = "Zrušená rezervácia";
                            } else {
                                $dot_class .= ' warning';
                            }
                            ?>
                    <div class="timeline-item pb-3"
                        style="border-bottom: 1px solid rgba(0,0,0,0.03); margin-bottom: 12px; padding-left: 20px;">
                        <div class="<?= $dot_class ?>" style="left: -4px;"></div>
                        <div class="timeline-time fw-bold text-muted"
                            style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">
                            <?= $time_str ?>
                        </div>
                        <div class="timeline-content mt-1">
                            <strong
                                style="color: var(--color-text-main); font-size: 0.95rem;"><?= $act_text ?></strong><br>
                            <div class="text-muted d-flex align-items-center flex-wrap gap-1 mt-1"
                                style="font-size:0.85rem;">
                                <span
                                    class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25"
                                    style="font-size: 0.65rem;">Služba</span>
                                <i class="fas fa-user-circle opacity-50 ms-1"></i>
                                <?= htmlspecialchars($act['first_name'] . ' ' . $act['last_name']) ?>
                                <span style="opacity: 0.5;">•</span>
                                <?= htmlspecialchars($act['service_name']) ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach;
                    endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

