<?php

/**
 * View: User/dashboard/stats
 * User Dashboard Stats Counters Widget
 *
 * Architectural Role:
 * Key statistic metric counters (completed appointments, reward points earned, saved favorites).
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
 * @var array          $stats                 Client metrics summary dictionary
 */
?>
<!-- ── STAT CARDS ─────────────────────────────────────────── -->
<div class="d-stat-row reveal-up">
    <div class="d-stat-card" style="--stripe:#2563eb">
        <div class="d-stat-icon" style="background:rgba(37,99,235,0.1)"><i class="fas fa-calendar-alt"
                style="color:#2563eb"></i></div>
        <div class="d-stat-val"><?= count($reservations); ?></div>
        <div class="d-stat-label">Celkovo rezervácií</div>
    </div>
    <div class="d-stat-card" style="--stripe:#3b82f6">
        <div class="d-stat-icon" style="background:rgba(59,130,246,0.1)"><i class="fas fa-check-circle"
                style="color:#3b82f6"></i></div>
        <div class="d-stat-val"><?= $completed_count; ?></div>
        <div class="d-stat-label">Absolvované</div>
    </div>
    <div class="d-stat-card" style="--stripe:#3b82f6">
        <div class="d-stat-icon" style="background:rgba(59,130,246,0.1)"><i class="fas fa-clock"
                style="color:#3b82f6"></i></div>
        <div class="d-stat-val"><?= $upcoming_count; ?></div>
        <div class="d-stat-label">Nadchádzajúce</div>
    </div>
    <div class="d-stat-card" style="--stripe:<?= $current_rank['color']; ?>">
        <div class="d-stat-icon" style="background:<?= $current_rank['gradient']; ?>22"><i
                class="<?= $current_rank['icon']; ?>" style="color:<?= $current_rank['color']; ?>"></i></div>
        <div class="d-stat-val" style="font-size:1.35rem"><?= htmlspecialchars($current_rank['name']); ?>
        </div>
        <div class="d-stat-label" style="word-break: break-word; hyphens: auto;">Rank ·
            <?= number_format($xp); ?> XP
        </div>
    </div>
</div>