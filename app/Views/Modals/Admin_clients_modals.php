<?php

/**
 * View: Modals/Admin_clients_modals
 * Admin Clients Management Modals
 *
 * Architectural Role:
 * Modal dialogues for adding new CRM clients, editing contact profiles, viewing booking history, and logging private notes.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/clients.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminClientsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/clients.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Client Note Modal -->
<div class="modal fade" id="clientNoteModal" tabindex="-1" aria-labelledby="clientNoteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content"
            style=" border:none; box-shadow: var(--shadow-glass);">
            <div class="modal-header pb-0">
                <h5 class="modal-title fw-bold" id="clientNoteModalLabel"><i
                        class="fas fa-sticky-note text-warning me-2"></i>Poznámka ku klientovi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <form id="clientNoteForm">
                    <input type="hidden" id="clientNoteKey" name="client_key" value="">

                    <!-- Mode: Create Note -->
                    <div id="clientNoteCreateMode" class="mb-3">
                        <label for="clientNoteText" class="form-label text-muted small fw-bold text-uppercase">Interná
                            poznámka (viditeľná iba pre adminov)</label>
                        <textarea class="form-control rounded-3" id="clientNoteText" name="note" rows="5"
                            placeholder="Sem napíšte poznámku ku klientovi..."></textarea>
                    </div>

                    <!-- Mode: View Note -->
                    <div id="clientNoteViewMode" class="mb-3" style="display:none;">
                        <label class="form-label text-muted small fw-bold text-uppercase">Uložená poznámka</label>
                        <div id="clientNoteDisplay" class="p-3 rounded-3">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer pt-0">
                <button type="button" class="btn fw-bold px-4 text-muted rounded-3" data-bs-dismiss="modal">Zavrieť</button>
                <button type="button" class="btn btn-warning fw-bold px-4 rounded-3" id="saveClientNoteBtn">Uložiť poznámku</button>
                <button type="button" class="btn btn-danger fw-bold px-4 rounded-3" id="deleteClientNoteBtn">Vymazať poznámku</button>
            </div>
        </div>
    </div>
</div>