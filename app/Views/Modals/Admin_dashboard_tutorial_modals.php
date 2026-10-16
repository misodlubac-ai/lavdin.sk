<?php

/**
 * View: Modals/Admin_dashboard_tutorial_modals
 * Admin Dashboard Guided Tutorial Modals
 *
 * Architectural Role:
 * Interactive onboarding tutorial modal guides walking tenant admins through initial configuration steps.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/dashboard/tutorial.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/dashboard/tutorial.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Tutorial/Welcome Popup -->
<div class="modal fade" id="tutorialPopup" tabindex="-1" aria-hidden="true" data-bs-backdrop="static"
    style="z-index: 1070;">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow-2xl" >
            <div class="row g-0">
                <div class="col-md-5 d-none d-md-block"
                    style="background: linear-gradient(135deg, #0f172a, #1e293b); color: white; position: relative;">
                    <div class="p-5 h-100 d-flex flex-column justify-content-center text-center position-relative"
                        style="z-index: 2;">
                        <div class="mb-4 d-flex justify-content-center">
                            <div class="bg-primary p-3 rounded-circle align-items-center justify-content-center mb-3 shadow-glow"
                                style="width: 80px; height: 80px; display: flex;">
                                <i class="fas fa-rocket fa-2x"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-3" style="color: rgb(255,255,255); font-family: 'Outfit', sans-serif;">
                            Vitajte v Lavdin!</h3>
                        <p class="opacity-75 small px-2">Váš inteligentný systém na správu rezervácií a rast
                            podnikania
                            je pripravený.</p>

                        <div class="mt-4 pt-3 border-top border-white border-opacity-10">
                            <div class="d-flex align-items-center gap-2 justify-content-center mb-2">
                                <div class="bg-success rounded-circle" style="width: 8px; height: 8px;"></div>
                                <span class="small opacity-75">Účet aktivovaný</span>
                            </div>
                        </div>
                    </div>
                    <div class="dash-page-hero-grid" style="opacity: 0.1;"></div>
                </div>
                <div class="col-md-7 p-4 p-lg-5" style="background: var(--color-bg-card);">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="fw-bold mb-1" style="font-family: 'Outfit', sans-serif;">Rýchly
                                štart
                                🚀</h4>
                            <p class="text-muted small mb-0">Nastavte si systém v 3 jednoduchých krokoch.</p>
                        </div>
                        <button type="button" class="btn-close" aria-label="Close" id="closeTutorialBtn"></button>
                    </div>

                    <div class="tutorial-steps-modern">
                        <div class="d-flex align-items-start mb-4">
                            <div class="step-num-premium">1</div>
                            <div class="ms-3">
                                <h6 class="fw-bold mb-1">Rýchle nastavenie profilu</h6>
                                <p class="small text-muted mb-0">Základné informácie o vašej prevádzke, kontakt a
                                    otváracie hodiny.</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start mb-4">
                            <div class="step-num-premium">2</div>
                            <div class="ms-3">
                                <h6 class="fw-bold mb-1">Ponuka služieb</h6>
                                <p class="small text-muted mb-0">Pridajte služby, ktoré poskytujete, ich cenu a dĺžku
                                    trvania.</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start">
                            <div class="step-num-premium">3</div>
                            <div class="ms-3">
                                <h6 class="fw-bold mb-1">Vzhľad a dizajn</h6>
                                <p class="small text-muted mb-0">Vyberte si tému a upravte vzhľad vašej rezervačnej
                                    stránky.</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="button" class="btn btn-primary w-100 py-3 fw-bold shadow-premium"
                            id="startTutorialBtn"
                            style=" background: linear-gradient(135deg, #2563eb, #1e40af);">
                            Spustiť interaktívneho sprievodcu
                        </button>
                        <p class="text-center mt-3 small text-muted">
                            Potrebujete pomoc? <a href="#" class="fw-bold text-primary open-manual-link">Otvoriť
                                manuál</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
