<?php

/**
 * View: Employee/reservations
 * Employee Reservations List
 *
 * Architectural Role:
 * Staff appointment management list with status filters (confirmed, pending, completed, cancelled) and action controls.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('Employee/reservations').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Employee\EmployeeReservationsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Employee_reservations_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $reservations          Filtered list of assigned reservations
 * @var string         $status                Active reservation status filter
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="res-container">
    <!-- Topbar -->
    <div class="res-topbar">
        <div>
            <h2 class="res-title"><i class="fas fa-calendar-alt text-primary"></i> Moje Rezervácie</h2>
            <p class="res-subtitle">Prehľad rezervácií priradených k vášmu profilu.</p>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="res-stats-grid">
        <?php
        $stat_defs = [
            'pending' => ['label' => 'Čaká', 'icon' => 'fa-hourglass-half', 'color' => '#3b82f6', 'bg' => '#fef3c7'],
            'confirmed' => ['label' => 'Potvrdené', 'icon' => 'fa-check-circle', 'color' => '#3b82f6', 'bg' => '#d1fae5'],
            'paid' => ['label' => 'Zaplatené', 'icon' => 'fa-credit-card', 'color' => '#3b82f6', 'bg' => '#dbeafe'],
            'cancelled' => ['label' => 'Zrušené', 'icon' => 'fa-times-circle', 'color' => '#ef4444', 'bg' => '#fee2e2'],
        ];
        foreach ($stat_defs as $key => $def):
            $isActive = ($active_filter === $key);
            ?>
            <a href="?status=<?= $key; ?>" class="res-stat-card <?= $isActive ? 'active' : ''; ?>">
                <div class="res-stat-icon" style="background:<?= $def['bg']; ?>;color:<?= $def['color']; ?>;">
                    <i class="fas <?= $def['icon']; ?>"></i>
                </div>
                <div>
                    <div class="res-stat-val"><?= $stats[$key]; ?></div>
                    <div class="res-stat-lbl"><?= $def['label']; ?></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="res-filters">
        <form method="GET" class="res-filter-row">
            <?php if ($active_filter): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($active_filter); ?>">
            <?php endif; ?>
            <div class="res-input-group flex-2">
                <label class="res-label"><i class="fas fa-search me-1"></i> Zákazník / Klient</label>
                <input type="text" name="search" class="res-input" placeholder="Zadajte meno..."
                    value="<?= htmlspecialchars($search); ?>">
            </div>
            <div class="res-input-group">
                <label class="res-label"><i class="far fa-calendar-alt me-1"></i> Od Dátumu</label>
                <input type="date" name="date_from" class="res-input" value="<?= htmlspecialchars($date_from); ?>">
            </div>
            <div class="res-input-group">
                <label class="res-label"><i class="far fa-calendar-alt me-1"></i> Do Dátumu</label>
                <input type="date" name="date_to" class="res-input" value="<?= htmlspecialchars($date_to); ?>">
            </div>
            <div class="res-input-group flex-0">
                <button type="submit" class="res-btn-icon"
                    style="background:#2563eb;color:#fff;padding:10px 24px;width:auto;"><i
                        class="fas fa-filter me-2"></i> Filtrovať</button>
            </div>
        </form>
    </div>

    <!-- Data Layouts -->
    <?php if (empty($reservations)): ?>
        <div class="res-empty-state">
            <div class="res-empty-icon">
                <i class="fas fa-calendar-times"></i>
            </div>
            <h4 class="res-empty-title">Žiadne rezervácie</h4>
            <p class="res-empty-desc">Podľa zadaných údajov nemáte naplánované žiadne rezervácie.</p>
        </div>
    <?php else: ?>

        <!-- 1. Desktop Table -->
        <div class="res-table-wrap">
            <table class="res-table">
                <thead>
                    <tr>
                        <th>Zákazník</th>
                        <th>Rezervácia (Služba / Čas)</th>
                        <th>Stav</th>
                        <th class="text-end">Správa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $res):
                        $status_class = 'badge-pending';
                        $status_text = 'Čaká';
                        $status_icon = 'fa-hourglass-start';
                        if ($res['status'] === 'confirmed') {
                            $status_class = 'badge-confirmed';
                            $status_text = 'Potvrdené';
                            $status_icon = 'fa-check';
                        } elseif ($res['status'] === 'paid') {
                            $status_class = 'badge-paid';
                            $status_text = 'Zaplatené';
                            $status_icon = 'fa-check-double';
                        } elseif ($res['status'] === 'cancelled') {
                            $status_class = 'badge-cancelled';
                            $status_text = 'Zrušené';
                            $status_icon = 'fa-times';
                        }

                        $avatarLtr = mb_substr(mb_strtoupper((string) ($res['first_name'] ?? '*')), 0, 1);
                        ?>
                        <tr class="res-tr">
                            <td>
                                <div class="res-user">
                                    <div class="res-avatar"><?= htmlspecialchars($avatarLtr); ?></div>
                                    <div>
                                        <div class="res-user-name"><?= htmlspecialchars($res['full_name']); ?></div>
                                        <div class="res-user-meta"><i class="fas fa-envelope res-meta-icon"></i>
                                            <?= htmlspecialchars($res['email']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="res-service-name">
                                    <?= htmlspecialchars($res['service_name']); ?>
                                </div>
                                <div class="res-date-meta">
                                    <i class="far fa-calendar-alt text-primary"></i> <strong
                                        class="res-date-val"><?= !empty($res['date']) ? date('d.m.Y', strtotime($res['date'])) : 'Neurčené'; ?></strong>
                                    <span class="res-date-sep">|</span>
                                    <i class="far fa-clock text-primary"></i> <strong
                                        class="res-date-val"><?= !empty($res['start_time']) ? date('H:i', strtotime($res['start_time'])) : '--:--'; ?></strong>
                                </div>
                            </td>
                            <td>
                                <span class="badge-premium <?= $status_class; ?>">
                                    <i class="fas <?= $status_icon; ?>"></i> <?= $status_text; ?>
                                </span>
                            </td>
                            <td>
                                <a href="/employee/calendar?date=<?= $res['date']; ?>"
                                    class="badge bg-primary text-decoration-none px-3 py-2">
                                    <i class="fas fa-calendar-day"></i> Pôjsť na kalendár
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- 2. Mobile Cards -->
        <div class="res-mobile-wrap">
            <?php foreach ($reservations as $res):
                $status_class = 'badge-pending';
                $status_text = 'Čaká';
                $status_icon = 'fa-hourglass-start';
                if ($res['status'] === 'confirmed') {
                    $status_class = 'badge-confirmed';
                    $status_text = 'Potvrdené';
                    $status_icon = 'fa-check';
                } elseif ($res['status'] === 'paid') {
                    $status_class = 'badge-paid';
                    $status_text = 'Zaplatené';
                    $status_icon = 'fa-check-double';
                } elseif ($res['status'] === 'cancelled') {
                    $status_class = 'badge-cancelled';
                    $status_text = 'Zrušené';
                    $status_icon = 'fa-times';
                }
                $avatarLtr = mb_substr(mb_strtoupper((string) ($res['first_name'] ?? '*')), 0, 1);
                ?>
                <div class="res-mobile-card">
                    <div class="res-mobile-card-header">
                        <div class="res-user">
                            <div class="res-avatar res-avatar-mobile">
                                <?= htmlspecialchars($avatarLtr); ?>
                            </div>
                            <div>
                                <div class="res-user-name res-name-mobile">
                                    <?= htmlspecialchars($res['full_name']); ?>
                                </div>
                                <div class="res-user-meta"><i class="fas fa-envelope res-meta-icon"></i>
                                    <?= htmlspecialchars($res['email']); ?></div>
                            </div>
                        </div>
                        <span class="badge-premium <?= $status_class; ?> mobile-badge">
                            <i class="fas <?= $status_icon; ?>"></i>
                        </span>
                    </div>
                    <div>
                        <div class="res-service-name">
                            <?= htmlspecialchars($res['service_name']); ?>
                        </div>
                        <div class="res-mobile-card-price">
                            <span class="res-date-meta">
                                <i class="far fa-calendar-alt text-primary"></i> <strong
                                    class="res-date-val"><?= !empty($res['date']) ? date('d.m.Y', strtotime($res['date'])) : 'Neurčené'; ?></strong>
                                <span class="res-date-sep">|</span>
                                <i class="far fa-clock text-primary"></i> <strong
                                    class="res-date-val"><?= !empty($res['start_time']) ? date('H:i', strtotime($res['start_time'])) : '--:--'; ?></strong>
                            </span>
                        </div>
                    </div>
                    <div class="res-mobile-card-actions center-actions">
                        <a href="/employee/calendar?date=<?= $res['date']; ?>"
                            class="badge bg-primary text-decoration-none px-3 py-2 w-100 text-center">
                            <i class="fas fa-calendar-day"></i> Pôjsť na kalendár
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>