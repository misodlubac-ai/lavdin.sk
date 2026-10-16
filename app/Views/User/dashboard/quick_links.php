<?php

/**
 * View: User/dashboard/quick_links
 * User Dashboard Quick Actions Widget
 *
 * Architectural Role:
 * Action shortcuts widget allowing quick navigation to booking, loyalty balance, profile, and invoices.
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
 * @var string         $dashboard_link        Base URL to dashboard
 */
?>
<!-- ── QUICK LINKS CARD ────────────────────────────────────── -->
<div class="dash-card mb-4 reveal-up quick-links-card" style="transition-delay:0.05s">
    <div class="p-3 d-flex align-items-center justify-content-start flex-wrap gap-3">
        <div class="d-flex align-items-center gap-2 me-lg-4">
            <div
                style="width:34px;height:34px;background:rgba(37,99,235,0.1);color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:0.85rem;flex-shrink:0;">
                <i class="fas fa-rocket"></i>
            </div>
            <span class="fw-bold text-nowrap" style="color:var(--dash-text);font-size:0.93rem;">Rýchle
                akcie</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/katalog" class="btn btn-premium px-4 py-2">
                <i class="fas fa-search"></i> Vyhľadať salón
            </a>
            <a href="/user/favorites" class="ql-btn ql-btn-light">
                <i class="fas fa-heart"></i> Obľúbené
                <?php if ($fav_count > 0): ?><span class="ql-badge"><?= $fav_count; ?></span><?php endif; ?>
            </a>
            <a href="?view=settings" class="ql-btn ql-btn-light <?= $view === 'settings' ? 'active' : ''; ?>"
                data-view="settings">
                <i class="fas fa-user-circle"></i> Môj profil
            </a>
            <a href="/chat" class="ql-btn ql-btn-light">
                <i class="fas fa-comment-dots text-primary"></i> Správy
            </a>
            <?php if ($upcoming_count > 0): ?>
                <a href="#tab_upcoming" class="ql-btn ql-btn-upcoming" id="triggerUpcomingTab">
                    <?php
                    // UPDATE 2 [Nesprávne skloňovanie nadchádzajúcich rezervácií]: include the noun, not only the adjective.
                    $upcomingLabel = $upcoming_count === 1
                        ? 'nadchádzajúca rezervácia'
                        : (($upcoming_count >= 2 && $upcoming_count <= 4) ? 'nadchádzajúce rezervácie' : 'nadchádzajúcich rezervácií');
                ?>
                    <i class="fas fa-calendar-check"></i> <?= $upcoming_count; ?> <?= $upcomingLabel; ?>
                </a>
            <?php endif; ?>
            <button type="button" id="btnStartTourManual" class="ql-btn"
                style="background:#3b82f6; color:#0f172a; font-weight:700; border:none; ">
                <i class="fas fa-magic"></i> Sprievodca
            </button>
        </div>
    </div>
</div>