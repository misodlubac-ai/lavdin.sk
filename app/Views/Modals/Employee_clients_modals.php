<?php

/**
 * View: Modals/Employee_clients_modals
 * Employee Staff Client Notes Modals
 *
 * Architectural Role:
 * Modal dialogues for salon staff to record private treatment formulas, preferences, and consultation notes for clients.
 *
 * Layout Mode:
 * Modal dialog component included in Employee/clients.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Employee\EmployeeClientsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Employee/clients.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Modal pre poznámky -->
<div class="modal fade" id="clientNoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow" >
            <div class="modal-header pb-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-sticky-note text-info me-2"></i>Poznámka
                    klienta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="text-muted small mb-3">Interná poznámka pre klienta: <strong id="noteClientName"></strong></p>
                <textarea id="clientNoteText" class="form-control" rows="4"
                    placeholder="Alergie, preferencie, špeciálne požiadavky..."
                    style=" border: 1px solid rgba(0,0,0,0.1);"></textarea>
                <input type="hidden" id="clientNoteKey">
            </div>
            <div class="modal-footer pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-info text-white fw-bold" id="saveClientNoteBtn">Uložiť
                    poznámku</button>
            </div>
        </div>
    </div>
</div>