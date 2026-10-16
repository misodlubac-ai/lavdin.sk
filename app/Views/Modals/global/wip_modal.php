<?php

/**
 * View: Modals/global/wip_modal
 * Work In Progress Feature Alert Dialog
 *
 * Architectural Role:
 * Friendly popup informing users that a clicked feature is undergoing active engineering and will launch soon.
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
 * @var string|null    $wip_feature           Name of the upcoming feature
 */
?>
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