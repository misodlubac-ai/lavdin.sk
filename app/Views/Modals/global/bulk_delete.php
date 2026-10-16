<?php

/**
 * View: Modals/global/bulk_delete
 * Generic Bulk Deletion Confirmation Modal
 *
 * Architectural Role:
 * Generic high-friction confirmation dialog for deleting multiple records (clients, products, appointments) simultaneously.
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
<!-- Bulk Action Bar -->
<div class="um-bulk-bar" id="bulkBar">
    <div class="d-grid align-items-center gap-3">
        <span class="fw-bold" id="bulkCount">0 vybraných</span>
        <button class="btn btn-sm btn-secondary rounded-pill px-3 fw-bold bg-opacity-25"
            data-action="um-clear-selection">
            <i class="fas fa-times me-1"></i> Zrušiť
        </button>
    </div>
    <div class="d-grid gap-2">
        <button class="btn btn-sm btn-warning rounded-pill px-3 fw-bold" data-action="um-bulk-suspend">
            <i class="fas fa-ban me-1"></i> Pozastaviť
        </button>
        <button class="btn btn-sm btn-danger rounded-pill px-3 fw-bold" data-action="um-bulk-delete">
            <i class="fas fa-trash me-1"></i> Odstrániť
        </button>
    </div>
</div>