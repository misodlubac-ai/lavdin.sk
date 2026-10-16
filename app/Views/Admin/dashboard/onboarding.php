<?php



/**
 * View: Admin/dashboard/onboarding
 * Admin Dashboard Onboarding Checklist
 *
 * Architectural Role:
 * Launch progress checklist tracking business profile completeness, service setup, opening hours, and domain connection.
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
 * @var array          $onboarding            Checklist step completion flags and percentages
 */
?>
<!-- ══ ONBOARDING ASSISTANT ══ -->
<div class="row mb-4 dash-fade-in delay-100">
    <div class="col-12">
        <div class="card shadow-lg overflow-hidden"
            style=" background: linear-gradient(135deg, #2563eb, #1d4ed8);">
            <div class="card-body p-4 p-lg-5 text-white position-relative">
                <div
                    style="position:absolute; top:-20px; right:-20px; font-size:12rem; opacity:0.1; transform:rotate(-15deg);">
                    <i class="fas fa-check-double"></i>
                </div>

                <div class="row align-items-center">
                    <div class="col-lg-7">
                        <h3 class="fw-bold mb-2" style="color: #ffffff !important;">Pripravte svoju prevádzku na
                            spustenie 🚀</h3>
                        <p class="mb-4 opacity-75" style="color: #ffffff !important;">Ešte pár krokov a ste online.</p>

                        <div class="onboarding-progress-container mb-4" style="color: #ffffff !important;">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="small fw-bold" style="color: #ffffff !important;">Postup
                                    nastavenia</span>
                                <span class="small fw-bold"
                                    style="color: #ffffff !important;"><?= round(($onboarding['completed_steps'] / $onboarding['total_steps']) * 100); ?>%</span>
                            </div>
                            <div class="progress"
                                style="height: 10px; background: rgba(255,255,255,0.2); ">
                                <div class="progress-bar" role="progressbar"
                                    style="width: <?= ($onboarding['completed_steps'] / $onboarding['total_steps']) * 100; ?>%; ">
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center gap-2">
                                    <div
                                        class="icon-circle-24 <?= $onboarding['profile'] ? 'bg-success' : ' bg-opacity-20'; ?>">
                                        <i
                                            class="fas <?= $onboarding['profile'] ? 'fa-check' : 'fa-info'; ?> fa-xs"></i>
                                    </div>
                                    <span style="color: #ffffff !important;"
                                        class="<?= $onboarding['profile'] ? ' opacity-100 text-decoration-line-through' : ' opacity-75'; ?> small">Ako
                                        vyzeráte</span>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center gap-2">
                                    <div
                                        class="icon-circle-24 <?= $onboarding['services'] ? 'bg-success' : ' bg-opacity-20'; ?>">
                                        <i
                                            class="fas <?= $onboarding['services'] ? 'fa-check' : 'fa-info'; ?> fa-xs"></i>
                                    </div>
                                    <span style="color: #ffffff !important;"
                                        class="<?= $onboarding['services'] ? ' opacity-100 text-decoration-line-through' : ' opacity-75'; ?> small">Čo
                                        ponúkate</span>
                                </div>
                            </div>
                            <?php if ($has_booking ?? true): ?>
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center gap-2">
                                    <div
                                        class="icon-circle-24 <?= $onboarding['employees'] ? 'bg-success' : ' bg-opacity-20'; ?>">
                                        <i
                                            class="fas <?= $onboarding['employees'] ? 'fa-check' : 'fa-info'; ?> fa-xs"></i>
                                    </div>
                                    <span style="color: #ffffff !important;"
                                        class="<?= $onboarding['employees'] ? ' opacity-100 text-decoration-line-through' : ' opacity-75'; ?> small">Kto
                                        u vás pracuje</span>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center gap-2">
                                    <div
                                        class="icon-circle-24 <?= $onboarding['hours'] ? 'bg-success' : ' bg-opacity-20'; ?>">
                                        <i class="fas <?= $onboarding['hours'] ? 'fa-check' : 'fa-info'; ?> fa-xs"></i>
                                    </div>
                                    <span style="color: #ffffff !important;"
                                        class="<?= $onboarding['hours'] ? ' opacity-100 text-decoration-line-through' : ' opacity-75'; ?> small">Kedy
                                        máte otvorené</span>
                                </div>
                            </div>
                            <?php if ($is_premium_tier ?? false): ?>
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center gap-2">
                                    <div
                                        class="icon-circle-24 <?= $onboarding['premium_unlocked'] ? 'bg-success' : ' bg-opacity-20'; ?>">
                                        <i class="fas <?= $onboarding['premium_unlocked'] ? 'fa-check' : 'fa-gem'; ?> fa-xs text-white"></i>
                                    </div>
                                    <span style="color: #ffffff !important;"
                                        class="<?= $onboarding['premium_unlocked'] ? ' opacity-100 text-decoration-line-through' : ' opacity-75'; ?> fw-bold small">Odomknuté prémiové funkcie <i class="fas fa-crown text-warning ms-1" style="font-size:10px;"></i></span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-lg-5 mt-4 mt-lg-0 text-center text-lg-end">
                        <?php
                        $next_link = "personal_profile.php";
$next_text = "Upraviť profil";
if (!$onboarding['profile']) {
    $next_link = "settings?view=personal";
    $next_text = "Upraviť profil";
} elseif (!$onboarding['services']) {
    $next_link = "settings?view=services";
    $next_text = "Pridať služby";
} elseif (!$onboarding['hours']) {
    $next_link = "settings?view=hours";
    $next_text = "Nastaviť čas";
} elseif (($has_booking ?? true) && !$onboarding['employees']) {
    $next_link = "settings?view=team";
    $next_text = "Pridať tím";
} elseif (isset($is_premium_tier) && $is_premium_tier && empty($onboarding['premium_unlocked'])) {
    $next_link = "subscription.php";
    $next_text = "Odomknúť Premium";
}
?>
                        <div class="d-flex flex-column gap-2 mt-4 mt-lg-0 w-100">
                            <a href="fast_setup" class="btn btn-warning py-3 fw-bold shadow-sm"
                                >
                                <i class="fas fa-bolt me-2"></i>Rýchle nastavenie
                            </a>
                            <a href="<?= $next_link; ?>" class="btn btn-light py-3 fw-bold shadow-sm"
                                style="color: #2563eb; ">
                                <?= $next_text; ?> <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>