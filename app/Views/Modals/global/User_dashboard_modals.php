<?php

/**
 * View: Modals/global/User_dashboard_modals
 * Global Client Appointment Modals
 *
 * Architectural Role:
 * Modal dialogs allowing clients to cancel bookings with policy confirmation, reschedule times, or leave tips.
 *
 * Layout Mode:
 * Global modal partial.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- DETAIL MODAL -->
<div class="modal fade" id="manageReservationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" >
            <div class="modal-header pb-0" style="padding:24px 28px 0">
                <h5 class="fw-bold mb-0" style="color:#0f172a">Detail rezervácie</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:24px 28px" id="manageResBody"></div>
            <div class="modal-footer" style="padding:0 28px 24px;gap:10px">
                <a href="#" id="downloadIcsBtn" class="btn btn-outline-primary fw-bold px-4"
                    style="display:none;">
                    <i class="fas fa-calendar-plus me-2"></i>Pridať do kalendára
                </a>
                <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal"
                    >Zavrieť</button>
                <button type="button" id="confirmCancelBtn" class="btn btn-danger fw-bold px-4"
                    style="display:none">
                    <i class="fas fa-times-circle me-2"></i>Zrušiť rezerváciu
                </button>
            </div>
        </div>
    </div>
</div>

<!-- WIP Modal -->
<div class="modal fade" id="wipModal" tabindex="-1" aria-labelledby="wipModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="wipModalLabel">Work in Progress</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvoriť"></button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="fas fa-tools fa-3x text-warning mb-3"></i>
                <h4>Pripravujeme</h4>
                <p class="text-muted">Táto funkcia sa momentálne pripravuje. Ďakujeme za trpezlivosť.</p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zatvoriť</button>
            </div>
        </div>
    </div>
</div>