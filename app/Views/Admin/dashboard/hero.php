<?php

/**
 * View: Admin/dashboard/hero
 * Admin Dashboard Hero Welcome Banner
 *
 * Architectural Role:
 * Dashboard welcome header greeting the salon manager with today's operational summary and quick booking shortcuts.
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
 * @var string         $company_name          Tenant salon business name
 */
$current_hour = (int) date('H');

if ($current_hour >= 5 && $current_hour < 12) {
    $greeting = "Dobré ráno";

} elseif ($current_hour >= 12 && $current_hour < 18) {
    $greeting = "Dobrý deň";
} elseif ($current_hour >= 18 && $current_hour < 22) {
    $greeting = "Dobrý večer";

} else {
    $greeting = "Dobrú noc";
}

$greeting_emoji = match (true) {
    $current_hour >= 5 && $current_hour < 12  => "<i class=\"fas fa-sun text-warning\"></i>",
    $current_hour >= 12 && $current_hour < 18 => "<i class=\"fas fa-cloud-sun text-secondary\"></i>",
    $current_hour >= 18 && $current_hour < 22 => "<i class=\"fas fa-moon text-primary\"></i>",
    default => "<i class=\"fas fa-star text-dark\"></i>",
}; ?>

<!-- ══ PREMIUM DASHBOARD HERO ══ -->
<div class="premium-hero dash-fade-in p-4 p-md-5 mb-4">
    <div class="premium-hero-bg"></div>
    <span style="font-size: 2.2rem; display: inline-block; animation: floatOrb 5s infinite alternate;">
        <?= $greeting_emoji; ?>
    </span>
    <div class="row align-items-center g-4 m-0 position-relative z-1">
        <div class="col-lg-8">
            <h1 class="dash-h1 mb-2" style="color: var(--color-text-main);">
                <?= "$greeting, <span class=\"text-gradient-primary\">"; ?>
                <?php if (!empty($user) && !empty($user["firstname"])) {
                    echo htmlspecialchars($user["firstname"]);
                } elseif (!empty($user) && !empty($user["username"])) {
                    echo htmlspecialchars($user["username"]);
                } ?>
            </h1>
            <p class="mb-4 mt-3"
                style="font-size: 1.15rem; color: var(--color-text-muted); max-width: 600px; line-height: 1.6;">
                <?php if ($has_booking ?? true): ?>
                    Pozrite sa, ako sa vám dnes darí. Skontrolujte rezervácie alebo si vytvorte nový termín.
                <?php else: ?>
                    Pozrite sa, ako sa vám dnes darí. Spravujte svoj profil a prezentáciu podniku.
                <?php endif; ?>
            </p>
            <div class="d-flex flex-wrap gap-3 mt-4">
                <?php if ($has_booking ?? true): ?>
                    <a href="/admin/reservations" class="btn btn-primary premium-btn px-4 py-3 shadow-premium"
                        style="background: linear-gradient(135deg, #2563eb, #3b82f6); border: none; font-size: 1rem;">
                        <i class="fas fa-calendar-check me-2"></i>Moje rezervácie
                    </a>
                    <a href="/admin/book_manual" class="btn premium-btn px-4 py-3"
                        style="background: var(--color-bg-card); border: 1px solid var(--color-border); color: var(--color-text-main); font-size: 1rem;">
                        <i class="fas fa-plus me-2 text-primary"></i>Nový termín
                    </a>
                <?php else: ?>
                    <?php if ($has_website ?? false): ?>
                        <a href="/admin/settings" class="btn btn-primary premium-btn px-4 py-3 shadow-premium"
                            style="background: linear-gradient(135deg, #2563eb, #3b82f6); border: none; font-size: 1rem;">
                            <i class="fas fa-globe me-2"></i>Spravovať web
                        </a>
                    <?php endif; ?>
                    <a href="/admin/settings?view=services" class="btn premium-btn px-4 py-3"
                        style="background: var(--color-bg-card); border: 1px solid var(--color-border); color: var(--color-text-main); font-size: 1rem;">
                        <i class="fas fa-store me-2 text-primary"></i>Moje služby
                    </a>
                    <a href="/admin/modules" class="btn premium-btn px-4 py-3"
                        style="background: var(--color-bg-card); border: 1px solid var(--color-border); color: var(--color-text-main); font-size: 1rem;">
                        <i class="fas fa-cubes me-2 text-primary"></i>Produkty
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-4 d-none d-lg-flex justify-content-end">
            <?php if ($has_booking ?? true): ?>
            <div class="glass-stat-card p-4 text-center"
                style="min-width: 260px; border-bottom: 3px solid #3b82f6; backdrop-filter: blur(20px);">
                <div class="d-flex align-items-center justify-content-center gap-3 mb-4">
                    <div class="bg-success rounded-circle"
                        style="width: 14px; height: 14px; box-shadow: 0 0 15px #3b82f6; animation: pulse 2s infinite;">
                    </div>
                    <span class="fw-bold text-uppercase"
                        style="font-size: 0.85rem; letter-spacing: 1.5px; color: var(--color-text-muted);">Dnešné
                        rezervácie</span>
                </div>
                <h2 class="fw-bold mb-3"
                    style="font-size: 4rem; line-height: 1; color: var(--color-text-main); font-family: 'Outfit', sans-serif;">
                    <?= number_format($stats['today_reservations'] ?? 0, 0, ',', ' '); ?>
                </h2>
                <div class="progress rounded-pill bg-success bg-opacity-10" style="height: 8px; overflow: visible;">
                    <div class="progress-bar bg-success rounded-pill"
                        style="width: <?= (($stats['today_reservations'] ?? 0) > 0) ? '100%' : '10%'; ?>; position: relative;">
                        <div
                            style="position: absolute; right: 0; top: -3px; width: 14px; height: 14px; background: #fff;  box-shadow: 0 0 10px #3b82f6;">
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="glass-stat-card p-4 text-center"
                style="min-width: 260px; border-bottom: 3px solid #10b981; backdrop-filter: blur(20px);">
                <div class="d-flex align-items-center justify-content-center gap-3 mb-4">
                    <div class="bg-success rounded-circle"
                        style="width: 14px; height: 14px; box-shadow: 0 0 15px #10b981; animation: pulse 2s infinite;">
                    </div>
                    <span class="fw-bold text-uppercase"
                        style="font-size: 0.85rem; letter-spacing: 1.5px; color: var(--color-text-muted);"><?= ($has_website ?? false) ? 'Profil Podniku' : 'Katalógový Profil'; ?></span>
                </div>
                <h2 class="fw-bold mb-3"
                    style="font-size: 2.75rem; line-height: 1.2; color: var(--color-text-main); font-family: 'Outfit', sans-serif;">
                    Aktívny
                </h2>
                <?php
                $readiness = !empty($onboarding['total_steps']) ? round((($onboarding['completed_steps'] ?? 0) / $onboarding['total_steps']) * 100) : 100;
                ?>
                <div class="progress rounded-pill bg-success bg-opacity-10" style="height: 8px; overflow: visible;" title="Pripravenosť profilu: <?= $readiness; ?>%">
                    <div class="progress-bar bg-success rounded-pill"
                        style="width: <?= max(10, min(100, $readiness)); ?>%; position: relative;">
                        <div
                            style="position: absolute; right: 0; top: -3px; width: 14px; height: 14px; background: #fff;  box-shadow: 0 0 10px #10b981;">
                        </div>
                    </div>
                </div>
                <div class="mt-2 small text-muted">
                    Pripravenosť profilu: <span class="fw-bold text-success"><?= $readiness; ?>%</span>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>