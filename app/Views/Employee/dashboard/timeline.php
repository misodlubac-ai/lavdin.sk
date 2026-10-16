<?php

/**
 * View: Employee/dashboard/timeline
 * Employee Dashboard Appointment Timeline
 *
 * Architectural Role:
 * Interactive visual timeline organizing today's client appointments by hour with status badges and quick details.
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
 * @var array          $timeline              Chronological appointment slots and reservation data
 */
?>
    <!-- ── TIMELINE ───────────────────────────────────────────── -->
    <div class="emp-section-head dash-fade-in" style="animation-delay:0.13s">
        <div class="emp-section-title">
            <span class="ico" style="background:rgba(37,99,235,0.1);color:#2563eb"><i class="fas fa-stream"></i></span>
            Dnešný rozvrh
        </div>
        <span
            style="background:rgba(37,99,235,0.1);color:#2563eb;padding:4px 14px;font-size:0.72rem;font-weight:800;"><?= $today_sk; ?></span>
    </div>

    <?php if (!$employee_id): ?>
        <div class="alert alert-warning" >Váš účet nie je správne prepojený s profilom
            zamestnanca. Kontaktujte administrátora.</div>

    <?php elseif (empty($today_reservations)): ?>
        <div class="emp-empty dash-fade-in" style="animation-delay:0.15s">
            <div class="emp-empty-icon"><i class="far fa-calendar"></i></div>
            <h5 style="font-weight:800;color:#0f172a;margin-bottom:8px;">Žiadne rezervácie dnes</h5>
            <p style="color:#64748b;font-size:0.87rem;max-width:280px;margin:0 auto;">Uži si voľný deň! Budúce termíny sa
                zobrazia tu.</p>
        </div>

    <?php else: ?>
        <?php $now_ts = time(); ?>
        <div class="emp-timeline dash-fade-in" style="animation-delay:0.15s">
            <?php foreach ($today_reservations as $res):
                $start_ts = strtotime($today . ' ' . $res['start_time']);
                $end_ts = strtotime($today . ' ' . $res['end_time']);
                $is_now = ($now_ts >= $start_ts && $now_ts <= $end_ts);
                $item_class = $is_now ? 'in-progress' : 'upcoming';
                $status_colors = [
                    'confirmed' => ['bg' => 'rgba(59,130,246,0.1)', 'color' => '#2563eb', 'label' => 'Potvrdené'],
                    'pending' => ['bg' => 'rgba(59,130,246,0.1)', 'color' => '#b45309', 'label' => 'Čaká'],
                    'paid' => ['bg' => 'rgba(8,145,178,0.1)', 'color' => '#0369a1', 'label' => 'Zaplatené'],
                    'blocked' => ['bg' => 'rgba(0,0,0,0.06)', 'color' => '#64748b', 'label' => 'Blokované'],
                ];
                $sc = $status_colors[$res['status']] ?? ['bg' => 'rgba(0,0,0,0.06)', 'color' => '#64748b', 'label' => ucfirst($res['status'])];
                ?>
                <div class="emp-timeline-item <?= $item_class; ?>">
                    <div class="emp-timeline-dot"></div>
                    <div class="emp-timeline-time">
                        <?= substr($res['start_time'], 0, 5); ?><span style="font-weight:400;color:#94a3b8;font-size:0.78rem;">
                            –
                            <?= substr($res['end_time'], 0, 5); ?></span>
                        <?php if ($is_now): ?>
                            <div
                                style="font-size:0.6rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:#3b82f6;margin-top:3px;display:flex;align-items:center;gap:4px;">
                                <span
                                    style="width:6px;height:6px;background:#3b82f6;display:inline-block;animation:dotpulse2 1.5s infinite;"></span>
                                Prebieha
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="emp-timeline-client">
                            <?= htmlspecialchars($res['first_name'] . ' ' . $res['last_name']); ?>
                        </div>
                        <div class="emp-timeline-service">
                            <span
                                style="background:rgba(37,99,235,0.08);color:#2563eb;padding:2px 10px;font-weight:700;font-size:0.75rem;"><?= htmlspecialchars($res['service_name']); ?></span>
                            <span style="color:#94a3b8;"><i class="far fa-clock" style="font-size:0.7rem;"></i>
                                <?= $res['duration']; ?> min</span>
                            <span style="color:#94a3b8;"><i class="fas fa-euro-sign" style="font-size:0.7rem;"></i>
                                <?= number_format($res['price'], 2, ',', ' '); ?> €</span>
                        </div>
                        <div class="emp-timeline-contact">
                            <?php if (!empty($res['phone'])): ?>
                                <span><i class="fas fa-phone" style="color:#94a3b8;font-size:0.68rem;"></i>
                                    <?= htmlspecialchars($res['phone']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($res['email'])): ?>
                                <span><i class="fas fa-envelope" style="color:#94a3b8;font-size:0.68rem;"></i>
                                    <?= htmlspecialchars($res['email']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="flex-shrink:0; display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                        <span
                            style="background:<?= $sc['bg']; ?>;color:<?= $sc['color']; ?>;padding:3px 12px;font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.8px;">
                            <?= $sc['label']; ?>
                        </span>

                        <div class="dropdown">
                            <button class="btn btn-sm btn-light dropdown-toggle" type="button"
                                data-bs-toggle="dropdown" style="font-size:0.75rem;  padding:2px 8px;">
                                Akcie
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm"
                                style="font-size:0.85rem;  min-width: 140px;">
                                <?php if ($res['status'] !== 'completed'): ?>
                                    <li><a class="dropdown-item fw-bold text-success js-update-status" href="#"
                                            data-order-id="<?= $res['order_id']; ?>" data-status="completed"><i
                                                class="fas fa-check-double me-2"></i>Hotovo</a></li>
                                <?php endif; ?>
                                <?php if ($res['status'] !== 'confirmed'): ?>
                                    <li><a class="dropdown-item fw-bold text-primary js-update-status" href="#"
                                            data-order-id="<?= $res['order_id']; ?>" data-status="confirmed"><i
                                                class="fas fa-check-circle me-2"></i>Potvrdiť</a></li>
                                <?php endif; ?>
                                <?php if ($res['status'] !== 'paid'): ?>
                                    <li><a class="dropdown-item fw-bold text-info js-update-status" href="#"
                                            data-order-id="<?= $res['order_id']; ?>" data-status="paid"><i
                                                class="fas fa-euro-sign me-2"></i>Zaplatené</a></li>
                                <?php endif; ?>
                                <?php if ($res['status'] !== 'no_show'): ?>
                                    <li><a class="dropdown-item fw-bold text-warning js-update-status" href="#"
                                            data-order-id="<?= $res['order_id']; ?>" data-status="no_show"><i
                                                class="fas fa-user-slash me-2"></i>Neprišiel</a></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
