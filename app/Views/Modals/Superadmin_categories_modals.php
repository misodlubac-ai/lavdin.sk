<?php

/**
 * View: Modals/Superadmin_categories_modals
 * Superadmin Category Hierarchy Modals
 *
 * Architectural Role:
 * Modal dialogues for creating global marketplace categories, uploading category SVG icons, and configuring SEO slugs.
 *
 * Layout Mode:
 * Modal dialog component included in Superadmin/categories.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminCategoriesController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Superadmin/categories.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Modal pre vytvorenie/úpravu kategórie -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style=" overflow: hidden; background: var(--color-bg-card);">
            <div class="modal-header border-bottom pb-3 pt-4 px-4" style="background: rgba(0,0,0,0.02); border-color: var(--color-border) !important;">
                <h5 class="modal-title fw-bolder d-flex align-items-center" id="modalTitle" style="color: var(--color-text-main);">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 42px; height: 42px;">
                        <i class="fas fa-tags"></i>
                    </div>
                    <span>Pridať kategóriu</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" style="overflow-y: auto; max-height: 65vh;">
                <form id="categoryForm">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" id="catAction" value="create">
                    <input type="hidden" name="id" id="catId" value="">

                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-uppercase" style="letter-spacing: 0.5px; color: var(--color-text-muted);">Názov kategórie <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg sa-input" name="name" id="catName" placeholder="Napr. Kaderníctvo" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-uppercase" style="letter-spacing: 0.5px; color: var(--color-text-muted);">Slug (URL Identifikátor)</label>
                            <input type="text" class="form-control form-control-lg sa-input" name="slug" id="catSlug" placeholder="Automaticky vygenerované">
                            <div class="form-text text-danger mt-2 fw-semibold" id="slugWarning" style="display:none; font-size: 0.75rem;">
                                <i class="fas fa-exclamation-triangle"></i> Zmena slugu môže znefunkčniť existujúce SEO odkazy!
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold small text-uppercase" style="letter-spacing: 0.5px; color: var(--color-text-muted);">Nadradená kategória</label>
                            <select class="form-select form-select-lg sa-input" name="parent_id" id="catParentId">
                                <option value="">Žiadna (Hlavná kategória)</option>
                                <?php foreach ($flatCategories as $fc): ?>
                                    <?php if (empty($fc['parent_id'])): ?>
                                        <option value="<?= $fc['id'] ?>"><?= htmlspecialchars($fc['name']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text text-muted mt-2" style="font-size: 0.75rem;"><i class="fas fa-info-circle"></i> Kategórie podporujú maximálne 1 úroveň vnorenia (Rodič &rarr; Dieťa).</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold small text-uppercase" style="letter-spacing: 0.5px; color: var(--color-text-muted);">Synonymá pre vyhľadávanie</label>
                            <input type="text" class="form-control form-control-lg sa-input" name="synonyms" id="catSynonyms" placeholder="kaderníctva, vlasy, strihanie, farbenie">
                            <div class="form-text text-muted mt-2" style="font-size: 0.75rem;"><i class="fas fa-robot text-primary"></i> Synonymá pomáhajú nášmu AI vyhľadávaniu spojiť rôzne výrazy s touto kategóriou. Oddeľujte ich čiarkou.</div>
                        </div>

                        <div class="col-md-12">
                            <div class="d-flex justify-content-between align-items-end mb-2">
                                <label class="form-label fw-bold small text-uppercase mb-0" style="letter-spacing: 0.5px; color: var(--color-text-muted);">Ikona kategórie</label>
                                <button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-pill px-3 fw-bold" id="btnClearIcon" style="font-size: 0.75rem;"><i class="fas fa-times me-1"></i> Vymazať ikonu</button>
                            </div>
                            <div class="card border-0 sa-icon-picker-card p-3" style="background: rgba(0,0,0,0.02);  border: 1px solid var(--color-border) !important;">
                                <div class="d-flex align-items-center gap-3 mb-3 p-2 rounded-3" style="background: var(--color-bg-card); border: 1px solid var(--color-border);">
                                    <div class="icon-container rounded-3 d-flex align-items-center justify-content-center" id="iconPreview" style="font-size: 1.5rem; width: 48px; height: 48px; background: rgba(59,130,246,0.1); color: #3b82f6;">
                                        <i class="fas fa-folder"></i>
                                    </div>
                                    <input type="text" class="form-control border-0 bg-transparent fw-bold" name="icon" id="catIcon" placeholder="Vyberte ikonu nižšie..." readonly style="color: var(--color-text-main);">
                                </div>
                                <div class="input-group mb-3 rounded-3 overflow-hidden shadow-sm" style="border: 1px solid var(--color-border);">
                                    <span class="input-group-text border-0" style="background: var(--color-bg-card); color: var(--color-text-muted);"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control border-0 sa-input-search" id="iconSearch" placeholder="Vyhľadať ikonu (napr. cut, car, star)..." style="background: var(--color-bg-card); color: var(--color-text-main);">
                                </div>
                                <div class="icon-picker-grid custom-scroll" id="iconPickerGrid" style="max-height: 200px; ">
                                    <!-- Icons injected via JS -->
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top p-4" style="background: rgba(0,0,0,0.02); border-color: var(--color-border) !important;">
                <button type="button" class="btn btn-light fw-bold px-4 py-2 rounded-pill shadow-sm" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-primary fw-bold px-5 py-2 rounded-pill shadow-sm d-flex align-items-center gap-2" id="btnSave"><i class="fas fa-save"></i> <span>Vytvoriť kategóriu</span></button>
            </div>
        </div>
    </div>
</div>
