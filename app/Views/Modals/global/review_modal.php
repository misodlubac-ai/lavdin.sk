<?php

/**
 * View: Modals/global/review_modal
 * Customer Service Review Submission Modal
 *
 * Architectural Role:
 * Post-treatment star rating and textual review submission dialog with optional client photo attachments.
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
<div id="review-modal" class="custom-modal">
    <div class="modal-content auth-card review-modal-content" style="max-width: 500px;">
        <button type="button" class="close-btn">&times;</button>
        <h3 class="fw-bold mb-4 text-center">Pridať recenziu</h3>
        <form id="review-form">
            <input type="hidden" id="review-company-id"
                value="<?= e($active_company['id'] ?? $company['id'] ?? $company_id ?? ''); ?>">

            <div class="mb-4 text-center">
                <label class="form-label fw-bold mb-2">Vaše hodnotenie</label>
                <div class="rating-select fs-2 text-warning" style="cursor: pointer;">
                    <i class="far fa-star" data-rating="1"></i>
                    <i class="far fa-star" data-rating="2"></i>
                    <i class="far fa-star" data-rating="3"></i>
                    <i class="far fa-star" data-rating="4"></i>
                    <i class="far fa-star" data-rating="5"></i>
                </div>
                <input type="hidden" id="review-rating">
            </div>

            <div class="mb-4 field">
                <label class="form-label fw-bold">Vaša recenzia</label>
                <textarea id="review-comment" class="form-control textarea-no-resize"
                    style=" color: var(--bs-body-color) !important;" rows="4" placeholder="Podeľte sa o svoju skúsenosť..."
                    required></textarea>
            </div>

            <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold"
                >Odoslať recenziu</button>
            <div id="review-message" class="mt-3 alert d-none small fw-bold text-center"></div>
        </form>
    </div>
</div>