<?php

/**
 * View: Modals/global/report_modal
 * Abusive Content Reporting Modal
 *
 * Architectural Role:
 * Reporting dialog enabling users to submit abuse reports regarding fraudulent salon profiles or offensive forum posts.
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
<!-- Report Modal -->
<div class="modal fade" id="reportContentModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg" style=" background: var(--color-bg-card, #fff);">
            <div class="modal-header border-bottom py-3 px-4" style="border-color: var(--color-border) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center"
                        style="width: 36px; height: 36px;  background: rgba(239,68,68,0.1); color: var(--pm-red, #ef4444);">
                        <i class="fas fa-flag"></i>
                    </div>
                    <h5 class="modal-title fw-bold mb-0" style="color: var(--color-text-main); font-size: 1.05rem;">
                        Nahlásiť obsah</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvoriť"></button>
            </div>
            <div class="modal-body p-4">
                <form id="reportContentForm">
                    <input type="hidden" name="content_type" id="reportContentType" value="">
                    <input type="hidden" name="content_id" id="reportContentId" value="">
                    <input type="hidden" name="content_url" id="reportContentUrl" value="">
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2" style="font-size: 0.85rem; color: var(--color-text-main); letter-spacing: 0.3px;">Dôvod nahlásenia</label>
                        <select class="form-select" name="reason_category" id="reportReasonCategory" style=" border: 1px solid var(--color-border); background: var(--color-bg-subtle, #f8f9fa); padding: 10px 14px; font-size: 0.9rem;">
                            <option value="">Vyberte dôvod...</option>
                            <option value="spam">Spam alebo podvod</option>
                            <option value="harassment">Obťažovanie alebo šikana</option>
                            <option value="inappropriate">Nevhodný obsah (násilie, nahota)</option>
                            <option value="illegal">Nezákonný obsah</option>
                            <option value="other">Iné</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2" style="font-size: 0.85rem; color: var(--color-text-main); letter-spacing: 0.3px;">Viac informácií (voliteľné)</label>
                        <textarea class="form-control" name="details" id="reportDetails" rows="3" placeholder="Prosím, uveďte viac detailov o probléme..." style=" border: 1px solid var(--color-border); background: var(--color-bg-subtle, #f8f9fa); padding: 10px 14px; font-size: 0.9rem; resize: vertical;"></textarea>
                    </div>
                    
                    <div class="alert alert-danger d-none" id="reportErrorMsg"></div>
                </form>
            </div>
            <div class="modal-footer border-top py-3 px-4 d-flex justify-content-end gap-2" style="border-color: var(--color-border) !important;">
                <button type="button" class="btn px-4 py-2 fw-bold" data-bs-dismiss="modal" style=" border: 1px solid var(--color-border); background: var(--color-bg-card); color: var(--color-text-muted); font-size: 0.9rem;">Zrušiť</button>
                <button type="button" class="btn btn-danger px-4 py-2 fw-bold" id="btnSubmitReport" style=" font-size: 0.9rem;">Odoslať nahlásenie</button>
            </div>
        </div>
    </div>
</div>
