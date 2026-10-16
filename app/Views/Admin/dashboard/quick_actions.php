<?php

/**
 * View: Admin/dashboard/quick_actions
 * Admin Dashboard Action Shortcuts Strip
 *
 * Architectural Role:
 * Action shortcuts ribbon for fast navigation to new appointments, adding services, and viewing calendar.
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
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- ══ DASHBOARD ANIMATIONS ══ -->
<div class="dash-fade-in delay-150 mb-4 h-100">
    <div class="text-center mb-4">
        <div
            class="d-inline-flex align-items-center justify-content-center gap-2 px-3 py-2 rounded-pill shadow-sm bg-card text-main border border-light">
            <div
                class="d-flex align-items-center justify-content-center rounded-circle bg-primary-soft text-primary icon-box-24">
                <i class="fas fa-rocket fs-xs"></i>
            </div>
            <span class="fw-bold fs-sm">Rýchle akcie</span>
        </div>
    </div>

    <div class="row g-3 justify-content-center">
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a href="fast_setup" class="quick-action-premium h-100">
                <div class="icon-wrapper bg-primary-soft text-primary">
                    <i class="fas fa-bolt"></i>
                </div>
                <span class="fw-bold fs-sm">Rýchly štart</span>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a href="/admin/settings?view=services" class="quick-action-premium h-100">
                <div class="icon-wrapper bg-primary-soft text-primary">
                    <i class="fas fa-concierge-bell"></i>
                </div>
                <span class="fw-bold fs-sm">Služby</span>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a href="#" class="quick-action-premium h-100" data-no-ajax="true" data-bs-toggle="modal"
                data-bs-target="#wipModal">
                <div class="icon-wrapper bg-success-soft text-success">
                    <i class="fas fa-box-open"></i>
                </div>
                <span class="fw-bold fs-sm">Produkty <span class="badge bg-warning text-dark ms-1"
                        style="font-size:0.5rem; padding:0.2em 0.4em;">WIP</span></span>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a href="#" class="quick-action-premium h-100" data-no-ajax="true" data-bs-toggle="modal"
                data-bs-target="#wipModal">
                <div class="icon-wrapper bg-info-soft text-info">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <span class="fw-bold fs-sm">Kurzy <span class="badge bg-warning text-dark ms-1"
                        style="font-size:0.5rem; padding:0.2em 0.4em;">WIP</span></span>
            </a>
        </div>
        <?php if ($has_booking ?? true): ?>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a href="/admin/settings?view=team" class="quick-action-premium h-100">
                <div class="icon-wrapper bg-primary-soft text-primary">
                    <i class="fas fa-users-cog"></i>
                </div>
                <span class="fw-bold fs-sm">Zamestnanci</span>
            </a>
        </div>
        <?php endif; ?>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a href="/admin/settings?view=hours" class="quick-action-premium h-100">
                <div class="icon-wrapper bg-primary-soft text-primary">
                    <i class="fas fa-clock"></i>
                </div>
                <span class="fw-bold fs-sm">Hodiny</span>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a href="/admin/modules" class="quick-action-premium h-100">
                <div class="icon-wrapper bg-primary-soft text-primary">
                    <i class="fas fa-cubes"></i>
                </div>
                <span class="fw-bold fs-sm">Produkty</span>
            </a>
        </div>
        <?php
        $previewTitle = 'Môj Web';
        $previewIcon = 'fas fa-external-link-alt';
        if (!($has_website ?? true)) {
            if ($has_booking ?? true) {
                $previewTitle = 'Rezervačná linka';
                $previewIcon = 'fas fa-calendar-check';
            } else {
                $previewTitle = 'Profil v katalógu';
                $previewIcon = 'fas fa-store';
            }
        }
        ?>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a href="<?= htmlspecialchars($GLOBALS["app"]->get(\App\Models\Company::class)->getPreviewLink(($company_id ?? null))); ?>"
                target="_blank" class="quick-action-premium h-100">
                <div class="icon-wrapper bg-gray-soft text-main">
                    <i class="<?= $previewIcon ?>"></i>
                </div>
                <span class="fw-bold fs-sm"><?= $previewTitle ?></span>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
            <a id="restartTutorialBtnTwo" type="button" class="quick-action-premium h-100">
                <div class="icon-wrapper bg-gray-soft text-main">
                    <i class="fas fa-question-circle"></i>
                </div>
                <span class="fw-bold fs-sm">Pomoc</span>
            </a>
        </div>
    </div>
</div>