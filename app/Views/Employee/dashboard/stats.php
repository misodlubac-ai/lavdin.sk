<?php

/**
 * View: Employee/dashboard/stats
 * Employee Dashboard KPI Cards
 *
 * Architectural Role:
 * Key performance indicator metrics cards displaying today's appointments, completed clients, and pending reviews.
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
 * @var array          $stats                 Staff operational metrics dictionary
 */
?>
    <!-- ── STAT CARDS ────────────────────────────────────────── -->
    <div class="emp-stat-cards dash-fade-in" style="animation-delay:0.07s">
        <div class="emp-stat-card">
            <div class="emp-stat-ico" style="background:rgba(37,99,235,0.1)"><i class="fas fa-calendar-day"
                    style="color:#2563eb"></i></div>
            <div>
                <div class="emp-stat-val"><?= $stats['today']; ?></div>
                <div class="emp-stat-lbl">Dnes</div>
            </div>
        </div>
        <div class="emp-stat-card">
            <div class="emp-stat-ico" style="background:rgba(37, 99, 235,0.1)"><i class="fas fa-calendar-week"
                    style="color:#2563eb"></i></div>
            <div>
                <div class="emp-stat-val"><?= $stats['week']; ?></div>
                <div class="emp-stat-lbl">Tento týždeň</div>
            </div>
        </div>
        <div class="emp-stat-card">
            <div class="emp-stat-ico" style="background:rgba(59,130,246,0.1)"><i class="fas fa-users"
                    style="color:#3b82f6"></i></div>
            <div>
                <div class="emp-stat-val"><?= $stats['clients']; ?></div>
                <div class="emp-stat-lbl">Moji klienti</div>
            </div>
        </div>
        <div class="emp-stat-card">
            <div class="emp-stat-ico" style="background:rgba(59,130,246,0.1)"><i class="fas fa-check-circle"
                    style="color:#3b82f6"></i></div>
            <div>
                <div class="emp-stat-val"><?= $stats['total']; ?></div>
                <div class="emp-stat-lbl">Celkovo</div>
            </div>
        </div>
    </div>
