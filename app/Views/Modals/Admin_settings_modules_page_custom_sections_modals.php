<?php

/**
 * View: Modals/Admin_settings_modules_page_custom_sections_modals
 * Admin Custom Homepage Sections Modals
 *
 * Architectural Role:
 * Modal dialogues for building custom landing page blocks, rich-text blurbs, and feature callouts.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/settings_modules/page_custom_sections.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings_modules/page_custom_sections.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Edit Modal -->
<?php if (!empty($custom_sections)): ?>
    <?php foreach ($custom_sections as $section): ?>
                        <div class="modal fade" id="editCustomSectionModal_<?= $section['id'] ?>" tabindex="-1"
                            aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Úprava sekcie</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Nadpis sekcie</label>
                                            <input type="text" class="input-modern" name="cs_title_<?= $section['id'] ?>"
                                                id="cs_title_<?= $section['id'] ?>" value="<?= e($section['title']) ?>"
                                                placeholder="napr. Naše ocenenia">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Text obsahu</label>
                                            <textarea class="input-modern" name="cs_content_<?= $section['id'] ?>"
                                                id="cs_content_<?= $section['id'] ?>" rows="5"
                                                placeholder="Zadajte text sekcie..."><?= e($section['content']) ?></textarea>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-6">
                                                <label class="form-label fw-bold">Poradie (Zoradenie)</label>
                                                <input type="number" class="input-modern"
                                                    name="cs_sort_order_<?= $section['id'] ?>"
                                                    id="cs_sort_order_<?= $section['id'] ?>"
                                                    value="<?= (int) $section['sort_order'] ?>">
                                            </div>
                                            <div class="col-6 d-flex align-items-end">
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox"
                                                        id="cs_is_active_<?= $section['id'] ?>" <?= $section['is_active'] ? 'checked' : '' ?>>
                                                    <label class="form-check-label fw-bold"
                                                        for="cs_is_active_<?= $section['id'] ?>">Aktívna sekcia</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zrušiť</button>
                                        <button type="button" class="btn btn-modern js-update-custom-section"
                                            data-id="<?= $section['id'] ?>">Uložiť zmeny</button>
                                    </div>
                                </div>
                            </div>
                        </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Add Modal -->
<div class="modal fade" id="addCustomSectionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nová vlastná sekcia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nadpis sekcie</label>
                    <input type="text" class="input-modern" id="new_cs_title" placeholder="napr. Naše ocenenia">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Text obsahu</label>
                    <textarea class="input-modern" id="new_cs_content" rows="5"
                        placeholder="Zadajte text sekcie..."></textarea>
                </div>
                <div class="row mb-3">
                    <div class="col-6">
                        <label class="form-label fw-bold">Poradie (Zoradenie)</label>
                        <input type="number" class="input-modern" id="new_cs_sort_order" value="0">
                    </div>
                    <div class="col-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="new_cs_is_active" checked>
                            <label class="form-check-label fw-bold" for="new_cs_is_active">Aktívna sekcia</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-modern js-add-custom-section">Pridať sekciu</button>
            </div>
        </div>
    </div>
</div>
