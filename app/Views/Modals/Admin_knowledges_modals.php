<?php

/**
 * View: Modals/Admin_knowledges_modals
 * Admin Knowledge Articles Modals
 *
 * Architectural Role:
 * Modal dialogues for creating, editing, categorizing, and publishing salon beauty tips, FAQs, and articles.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/knowledges.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminKnowledgesController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/knowledges.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- UPDATE 2 [COURSE-VALID-001]: course prices cannot be negative; mirror server validation in both forms. -->
<!-- Create Course Modal -->
<div class="modal fade" id="createCourseModal" tabindex="-1" aria-labelledby="createCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold" id="createCourseModalLabel">Vytvoriť Nový Kurz</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <form id="createCourseForm">
                    <input type="hidden" name="company_id" value="<?= htmlspecialchars($company_id) ?>">
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Názov Kurzu <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required placeholder="Napr. Základy programovania">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Popis</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="O čom bude tento kurz..."></textarea>
                    </div>
                    <!-- UPDATE 2 [COURSE-VALID-001]: create course form mirrors the server-side non-negative price rule. -->
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Cena (€) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" name="price" min="0" required placeholder="0.00" value="0.00">
                        <small class="text-muted">Pre bezplatný kurz zadajte 0.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-primary" id="saveCourseBtn">
                    <i class="fas fa-save me-1"></i> Vytvoriť Kurz
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Course Modal -->
<div class="modal fade" id="editCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold">Upraviť Kurz</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <form id="editCourseForm">
                    <input type="hidden" name="company_id" value="<?= htmlspecialchars($company_id) ?>">
                    <input type="hidden" name="id" id="editCourseId">
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Názov Kurzu <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="editCourseName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Popis</label>
                        <textarea class="form-control" name="description" id="editCourseDesc" rows="3"></textarea>
                    </div>
                    <!-- UPDATE 2 [COURSE-VALID-001]: edit course form mirrors the server-side non-negative price rule. -->
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-bold">Cena (€) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" name="price" id="editCoursePrice" min="0" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-primary" id="updateCourseBtn">
                    <i class="fas fa-save me-1"></i> Uložiť Zmeny
                </button>
            </div>
        </div>
    </div>
</div>