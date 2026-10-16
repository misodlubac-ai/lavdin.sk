<?php

/**
 * View: Modals/global/Admin_reservation_modals
 * Global Reservation Management Modals
 *
 * Architectural Role:
 * Modal dialogs for rescheduling appointments, cancelling bookings, marking as completed, and logging payments.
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
<!-- Reservation Note Modal -->
<div class="modal fade" id="reservationNoteModal" tabindex="-1" aria-labelledby="reservationNoteModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style=" border:none; box-shadow:0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header pb-0">
                <h5 class="modal-title fw-bold" id="reservationNoteModalLabel"><i
                        class="fas fa-sticky-note text-warning me-2"></i>Poznámka k rezervácii</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <form id="reservationNoteForm">
                    <input type="hidden" id="reservationNoteOrderId" name="order_id" value="">

                    <!-- Mode: Create Note -->
                    <div id="noteCreateMode" class="mb-3">
                        <label for="reservationNoteText"
                            class="form-label text-muted small fw-bold text-uppercase">Interná poznámka k tejto
                            rezervácii</label>
                        <textarea class="form-control" id="reservationNoteText" name="note" rows="5"
                            style=" border:1px solid var(--color-border);"
                            placeholder="Sem napíšte poznámku k rezervácii..."></textarea>
                    </div>

                    <!-- Mode: View Note -->
                    <div id="noteViewMode" class="mb-3" style="display:none;">
                        <label class="form-label text-muted small fw-bold text-uppercase">Uložená poznámka</label>
                        <div id="reservationNoteDisplay" class="p-3"
                            style="background:var(--color-bg-card);  border:1px solid var(--color-border); white-space: pre-wrap; font-size: 0.95rem;">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer pt-0">
                <button type="button" class="btn fw-bold px-4 text-muted" data-bs-dismiss="modal"
                    style="background:var(--color-bg-elevated); ">Zavrieť</button>
                <button type="button" class="btn btn-warning fw-bold px-4" id="saveReservationNoteBtn"
                    style=" color:#fff;">Uložiť poznámku</button>
                <button type="button" class="btn btn-danger fw-bold px-4" id="deleteReservationNoteBtn"
                    style=" display:none;">Vymazať poznámku</button>
            </div>
        </div>
    </div>
</div>