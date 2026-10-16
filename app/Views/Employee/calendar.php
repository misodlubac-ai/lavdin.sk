<?php

/**
 * View: Employee/calendar
 * Employee Staff Calendar & Shifts
 *
 * Architectural Role:
 * Interactive staff calendar displaying personal appointment schedule, work shifts, breaks, and client bookings.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('Employee/calendar').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Employee\EmployeeCalendarController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Employee_calendar_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $reservations          Bookings assigned to the authenticated employee
 * @var array          $shifts                Staff shift hours and schedule breaks
 * @var int            $employee_id           Authenticated staff employee ID
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<style <?= $armor ?? ''; ?>>
    /* Scoped overrides — beat dashboard.css global .cal-header / .cal-nav-btn */
    .emp-calendar .cal-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%) !important;
        border-radius: 8px !important;
        padding: 24px !important;
        color: #fff !important;
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        margin-bottom: 24px !important;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08) !important;
    }

    .emp-calendar .cal-nav-btn {
        background: rgba(255, 255, 255, 0.1) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        color: #fff !important;
        border-radius: 6px !important;
        padding: 8px 16px !important;
        width: auto !important;
        height: auto !important;
        text-decoration: none;
        transition: all 0.2s;
        font-weight: 600;
        font-size: 0.9rem;
        display: inline-flex !important;
        align-items: center;
        gap: 8px;
    }

    .emp-calendar .cal-nav-btn:hover {
        background: rgba(255, 255, 255, 0.2) !important;
        color: #fff !important;
    }

    .emp-calendar .cal-date-display {
        text-align: center;
    }

    .emp-calendar .cal-date-title {
        font-size: 1.8rem;
        font-weight: 800;
        margin: 0;
        color: #fff;
        font-family: 'Outfit', sans-serif;
    }

    .emp-calendar .cal-date-subtitle {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .emp-calendar .timeline-container {
        background: var(--color-bg-card, #fff);
        border-radius: 8px;
        padding: 24px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .emp-calendar .timeline-item {
        display: flex;
        gap: 20px;
        padding: 16px 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .emp-calendar .timeline-item:last-child {
        border-bottom: none;
    }

    .emp-calendar .timeline-time {
        width: 80px;
        flex-shrink: 0;
        font-weight: 800;
        color: #2563eb;
        font-size: 1.1rem;
        text-align: right;
        padding-top: 4px;
    }

    .emp-calendar .timeline-content {
        flex: 1;
       ;
        border-radius: 8px;
        padding: 16px 20px;
        border-left: 4px solid #3b82f6;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .emp-calendar .timeline-content:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .emp-calendar .timeline-client {
        font-weight: 800;
        font-size: 1.1rem;
        color: #0f172a;
        margin-bottom: 4px;
    }

    .emp-calendar .timeline-service {
        color: #475569;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 12px;
    }

    .emp-calendar .timeline-meta {
        display: flex;
        gap: 16px;
        font-size: 0.85rem;
        color: #64748b;
        flex-wrap: wrap;
    }

    .emp-calendar .status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .emp-calendar .status-confirmed {
        background: #d1fae5;
        color: #2563eb;
    }

    .emp-calendar .status-pending {
        background: #fef3c7;
        color: #b45309;
    }

    .emp-calendar .status-paid {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .emp-calendar .btn-today {
        position: relative;
        z-index: 2;
    }
</style>

<div class="emp-calendar">
    <div class="container-fluid py-4 dash-fade-in">
        <div class="cal-header">
            <a href="?date=<?= $prev_date ?>" class="cal-nav-btn">
                <i class="fas fa-chevron-left"></i> Predchádzajúci
            </a>

            <div class="cal-date-display" style="position: relative;">
                <h2 class="cal-date-title d-flex align-items-center justify-content-center gap-2">
                    <?= $today_sk ?> <i class="fas fa-caret-down" style="font-size:0.6em; opacity:0.7;"></i>
                </h2>
                <div class="cal-date-subtitle"><?= $day_name ?></div>
                <input type="date" value="<?= $target_date ?>" class="js-calendar-date-picker"
                    style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer;">
            </div>

            <a href="?date=<?= $next_date ?>" class="cal-nav-btn">
                Ďalší <i class="fas fa-chevron-right"></i>
            </a>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold m-0" style="color: #0f172a;">Plánované rezervácie</h4>
            <a href="?date=<?= date('Y-m-d') ?>" class="btn btn-outline-primary btn-sm fw-bold btn-today">
                <i class="fas fa-calendar-day me-1"></i> Dnes
            </a>
        </div>

        <div class="timeline-container">
            <?php if (empty($reservations)): ?>
                <div class="text-center py-5">
                    <i class="far fa-calendar text-muted mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                    <h5 class="fw-bold">Žiadne rezervácie</h5>
                    <p class="text-muted">Na tento deň nemáte naplánované žiadne práce.</p>
                </div>
            <?php else: ?>
                <?php foreach ($reservations as $res):
                    $status_class = match ($res['status']) {
                        'confirmed' => 'status-confirmed',
                        'paid' => 'status-paid',
                        default => 'status-pending'
                    };
                    $status_label = match ($res['status']) {
                        'confirmed' => 'Potvrdené',
                        'paid' => 'Zaplatené',
                        default => 'Čaká'
                    };
                    ?>
                    <div class="timeline-item">
                        <div class="timeline-time">
                            <?= substr($res['start_time'], 0, 5) ?><br>
                            <span
                                style="font-size: 0.8rem; color: #94a3b8; font-weight: 600;"><?= substr($res['end_time'], 0, 5) ?></span>
                        </div>
                        <div class="timeline-content">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="timeline-client">
                                        <?= htmlspecialchars($res['first_name'] . ' ' . $res['last_name']) ?>
                                    </div>
                                    <div class="timeline-service"><?= htmlspecialchars($res['service_name']) ?></div>
                                </div>
                                <span class="status-badge <?= $status_class ?>"><?= $status_label ?></span>
                            </div>
                            <div class="timeline-meta">
                                <?php if ($res['phone']): ?>
                                    <span><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($res['phone']) ?></span>
                                <?php endif; ?>
                                <?php if ($res['email']): ?>
                                    <span><i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($res['email']) ?></span>
                                <?php endif; ?>
                                <span><i class="fas fa-euro-sign me-1"></i> <?= number_format($res['price'], 2, ',', ' ') ?>
                                    €</span>
                                <span><i class="far fa-clock me-1"></i> <?= $res['duration'] ?> min</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

