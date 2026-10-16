<?php

/**
 * View: Modals/Admin_lections_modals
 * Admin Course Lessons Modals
 *
 * Architectural Role:
 * Modal dialogues for uploading video lessons, creating curriculum modules, and attaching student course resources.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/lections.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminLectionsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/lections.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Create Lection Modal -->
<div class="modal fade" id="createLectionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold">Pridať Lekciu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <form id="createLectionForm">
                    <input type="hidden" name="knowledge_id" value="<?= ($knowledge_id ?? false) ?>">
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Názov Lekcie <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" required
                            placeholder="Napr. Úvod do problematiky">
                    </div>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">Video URL
                                (YouTube/Vimeo)</label>
                            <input type="url" class="form-control" name="video_url"
                                placeholder="https://youtube.com/...">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">Trvanie (min)</label>
                            <input type="number" class="form-control" name="duration_minutes" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Textový Obsah (HTML)</label>
                        <textarea class="form-control" name="content_html" rows="5"
                            placeholder="Podporuje HTML tagy pre formátovanie..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-primary" id="saveLectionBtn">
                    <i class="fas fa-save me-1"></i> Uložiť Lekciu
                </button>
            </div>
        </div>
    </div>
</div>