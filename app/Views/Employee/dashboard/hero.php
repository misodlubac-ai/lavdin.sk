<?php

/**
 * View: Employee/dashboard/hero
 * Employee Dashboard Hero Welcome Banner
 *
 * Architectural Role:
 * Staff dashboard welcome banner displaying personal greeting, quick status indicators, and quick action shortcuts.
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
 * @var string         $employee_name         Logged in staff employee name
 */
?>
    <!-- ── HERO ─────────────────────────────────────────────── -->
    <div class="emp-day-hero dash-fade-in" style="position:relative;z-index:1;">
        <div class="emp-day-date-badge">
            <i class="fas fa-calendar-day" style="color:#60a5fa;font-size:0.7rem;"></i>
            <?= $today_day_sk; ?>, <?= $today_sk; ?>
        </div>
        <div class="emp-day-title">
            <?= $greeting; ?>, <span class="grad"><?= htmlspecialchars($employee_name); ?></span>
            <?= $greeting_emoji; ?>
        </div>
        <p style="font-size:0.92rem;color:rgba(255,255,255,0.5);margin:0;max-width:480px;">
            <?php if ($stats['today'] > 0): ?>
                Dnes máš <strong style="color:#93c5fd"><?= $stats['today']; ?></strong>
                <?= $stats['today'] === 1 ? 'rezerváciu' : ($stats['today'] < 5 ? 'rezervácie' : 'rezervácií'); ?>.
                Všetko pripravené!
            <?php else: ?>
                Na dnes nemáš žiadne rezervácie. Uži si pokojný deň!
            <?php endif; ?>
        </p>
    </div>
