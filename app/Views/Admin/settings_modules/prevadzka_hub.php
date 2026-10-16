<?php

/**
 * View: Admin/settings_modules/prevadzka_hub
 * Admin Settings Multi-Branch Operational Hub
 *
 * Architectural Role:
 * Enterprise multi-branch management hub organizing chain salon locations, cross-branch staff assignments, and consolidated reporting.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $branches              List of enterprise salon branches
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'prevadzka' ? 'show active' : ''; ?>" id="v-pills-prevadzka" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-th-large"></i></div>
        <div>
            <h4>Centrála Prevádzky</h4>
            <p class="section-desc mb-0">Rýchla správa služieb, personálu a prevádzkových
                nastavení.</p>
        </div>
    </div>

    <div class="hub-grid">
        <button type="button" class="nav-card-link text-start w-100" data-bs-target="#v-pills-categories">
            <div class="card-icon"><i class="fas fa-tags"></i></div>
            <div class="flex-grow-1">
                <div class="fw-bold">Kategórie služieb</div>
                <div class="small text-muted fw-normal">Správa kategórií pre vaše služby.</div>
            </div>
            <i class="fas fa-chevron-right text-muted opacity-25"></i>
        </button>
        <button type="button" class="nav-card-link text-start w-100" data-bs-target="#v-pills-services">
            <div class="card-icon"><i class="fas fa-concierge-bell"></i></div>
            <div class="flex-grow-1">
                <div class="fw-bold">Zoznam služieb</div>
                <div class="small text-muted fw-normal">Pridávanie a úprava vašej ponuky.</div>
            </div>
            <i class="fas fa-chevron-right text-muted opacity-25"></i>
        </button>
        <button type="button" class="nav-card-link text-start w-100" data-bs-target="#v-pills-hours">
            <div class="card-icon"><i class="fas fa-clock"></i></div>
            <div class="flex-grow-1">
                <div class="fw-bold">Otváracie hodiny</div>
                <div class="small text-muted fw-normal">Nastavenie pracovnej doby salónu.</div>
            </div>
            <i class="fas fa-chevron-right text-muted opacity-25"></i>
        </button>
        <button type="button" class="nav-card-link text-start w-100" data-bs-target="#v-pills-holidays">
            <div class="card-icon"><i class="fas fa-plane-departure"></i></div>
            <div class="flex-grow-1">
                <div class="fw-bold">Dovolenky a voľno</div>
                <div class="small text-muted fw-normal">Plánovanie voľných dní a prestávok.
                </div>
            </div>
            <i class="fas fa-chevron-right text-muted opacity-25"></i>
        </button>
        <button type="button" class="nav-card-link text-start w-100" data-bs-target="#v-pills-showcase">
            <div class="card-icon"><i class="fas fa-images"></i></div>
            <div class="flex-grow-1">
                <div class="fw-bold">Showcase služieb</div>
                <div class="small text-muted fw-normal">Galéria ukážok vašej práce.</div>
            </div>
            <i class="fas fa-chevron-right text-muted opacity-25"></i>
        </button>
        <button type="button" class="nav-card-link text-start w-100" data-bs-target="#v-pills-team">
            <div class="card-icon"><i class="fas fa-users"></i></div>
            <div class="flex-grow-1">
                <div class="fw-bold">Tím a personál</div>
                <div class="small text-muted fw-normal">Správa prístupov a zamestnancov.</div>
            </div>
            <i class="fas fa-chevron-right text-muted opacity-25"></i>
        </button>
        <a href="<?= PANEL_URL; ?>/admin/reviews"
            class="nav-card-link text-start w-100 text-decoration-none">
            <div class="card-icon"><i class="fas fa-star"></i></div>
            <div class="flex-grow-1">
                <div class="fw-bold">Hodnotenia</div>
                <div class="small text-muted fw-normal">Spätná väzba od vašich zákazníkov.</div>
            </div>
            <i class="fas fa-chevron-right text-muted opacity-25"></i>
        </a>
    </div>
</div>