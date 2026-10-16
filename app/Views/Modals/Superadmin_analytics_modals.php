<?php

/**
 * View: Modals/Superadmin_analytics_modals
 * Superadmin Analytics Export Modals
 *
 * Architectural Role:
 * Modal dialogues for selecting custom date ranges, filtering platform metrics, and triggering CSV report exports.
 *
 * Layout Mode:
 * Modal dialog component included in Superadmin/analytics.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminAnalyticsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Superadmin/analytics.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- ══ JOURNEY MODAL DETAIL ══ -->
<div class="modal fade" id="journeyModal" tabindex="-1" aria-labelledby="journeyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content cat-style-34">

            <!-- Modal Header: Light, Premium, Elegant -->
            <div class="modal-header pb-0 cat-style-35">
                <h5 class="modal-title fw-bold d-flex align-items-center cat-style-36" id="journeyModalLabel">
                    <span
                        class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle me-2"
                        style="width: 32px; height: 32px; background: rgba(59, 130, 246, 0.1);">
                        <i class="fas fa-route" style="font-size: 0.95rem;"></i>
                    </span>
                    Trasa a interakčná mapa návštevníka
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 pt-3 custom-scroll" style="max-height: 80vh; overflow-y: auto;">

                <!-- Premium Info Grid (Vibrant border cards instead of a generic gray box) -->
                <div class="row g-3 mb-4">
                    <!-- entry time -->
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 rounded border-start border-3 border-primary h-100 shadow-sm"
                            style="background: var(--bs-card-bg, #fff);">
                            <span class="text-muted fw-600 d-block mb-1"
                                style="font-size: 0.68rem; letter-spacing: 0.5px; text-transform: uppercase;">Čas
                                vstupu</span>
                            <span class="fw-700 text-dark" id="modalEntryTime" style="font-size: 0.85rem;">—</span>
                        </div>
                    </div>
                    <!-- dwell time -->
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 rounded border-start border-3 border-info h-100 shadow-sm"
                            style="background: var(--bs-card-bg, #fff);">
                            <span class="text-muted fw-600 d-block mb-1"
                                style="font-size: 0.68rem; letter-spacing: 0.5px; text-transform: uppercase;">Dwell
                                Time</span>
                            <span class="fw-700 text-info" id="modalDwellTime" style="font-size: 0.9rem;">—</span>
                        </div>
                    </div>
                    <!-- IP address -->
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 rounded border-start border-3 border-secondary h-100 shadow-sm"
                            style="background: var(--bs-card-bg, #fff);">
                            <span class="text-muted fw-600 d-block mb-1"
                                style="font-size: 0.68rem; letter-spacing: 0.5px; text-transform: uppercase;">IP
                                Adresa</span>
                            <span class="fw-700 text-dark font-monospace" id="modalIp"
                                style="font-size: 0.85rem;">—</span>
                        </div>
                    </div>
                    <!-- Clicks -->
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 rounded border-start border-3 border-success h-100 shadow-sm"
                            style="background: var(--bs-card-bg, #fff);">
                            <span class="text-muted fw-600 d-block mb-1"
                                style="font-size: 0.68rem; letter-spacing: 0.5px; text-transform: uppercase;">Počet
                                kliknutí</span>
                            <span class="fw-800 text-success" id="modalClicksCount"
                                style="font-size: 1.1rem; line-height: 1.5;">0</span>
                        </div>
                    </div>
                </div>

                <!-- URL Cards -->
                <div class="d-flex flex-column gap-3 mb-4">
                    <!-- page URL -->
                    <div class="p-3 rounded shadow-sm"
                        style="background: var(--color-bg-card, #f8fafc); border: 1px solid var(--color-border, #edf2f7);">
                        <span class="text-muted fw-600 d-block mb-2"
                            style="font-size: 0.68rem; letter-spacing: 0.5px; text-transform: uppercase;">
                            <i class="fas fa-link text-primary me-1"></i> Navštívená URL adresa
                        </span>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="text-dark font-monospace small text-truncate" id="modalPageUrl"
                                style="word-break: break-all;">—</span>
                        </div>
                    </div>

                    <!-- referrer -->
                    <div class="p-3 rounded shadow-sm"
                        style="background: var(--color-bg-card, #f8fafc); border: 1px solid var(--color-border, #edf2f7);">
                        <span class="text-muted fw-600 d-block mb-2"
                            style="font-size: 0.68rem; letter-spacing: 0.5px; text-transform: uppercase;">
                            <i class="fas fa-sign-in-alt text-success me-1"></i> Referrer (Zdroj prekliku)
                        </span>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="text-dark font-monospace small text-truncate" id="modalReferrer"
                                style="word-break: break-all;">—</span>
                        </div>
                    </div>

                    <!-- exit destination -->
                    <div class="p-3 rounded shadow-sm border border-danger-subtle" id="modalExitDestBlock"
                        style="display:none; background: var(--color-bg-subtle, rgba(239, 68, 68, 0.02));">
                        <span class="text-danger fw-700 d-block mb-2"
                            style="font-size: 0.68rem; letter-spacing: 0.5px; text-transform: uppercase;">
                            <i class="fas fa-door-open me-1"></i> Predpokladaný preklik von (Exit)
                        </span>
                        <span class="text-danger font-monospace fw-700 small" id="modalExitDest">—</span>
                    </div>
                </div>

                <!-- Delineator -->
                <hr class="my-4" style="opacity: 0.08;">

                <!-- Clickstream Section -->
                <h6 class="fw-700 text-dark mb-4 d-flex align-items-center gap-2"
                    style="font-size: 0.95rem; font-family: 'Outfit', sans-serif;">
                    <span
                        class="d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning rounded-circle"
                        style="width: 26px; height: 26px; background: rgba(245, 158, 11, 0.1);">
                        <i class="fas fa-mouse-pointer" style="font-size: 0.8rem;"></i>
                    </span>
                    Časová os kliknutí a interakcií
                </h6>

                <div class="click-timeline-container" style="position: relative;">
                    <div class="click-timeline" id="modalTimeline" style="margin-left: 15px;">
                        <!-- Items injected dynamically -->
                    </div>
                </div>
            </div>

            <div class="modal-footer px-4 py-3 border-0 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-primary px-4 fw-600 shadow-sm" data-bs-dismiss="modal"
                    style=" border: 0; background: var(--pm-blue, #2563eb); font-size: 0.85rem; padding: 0.5rem 1.5rem;">
                    Zatvoriť analytiku
                </button>
            </div>
        </div>
    </div>
</div>
