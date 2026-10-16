<?php

/**
 * View: Admin/settings_modules/categories
 * Admin Settings Service Categories Taxonomy
 *
 * Architectural Role:
 * Custom salon service category taxonomy editor for ordering, renaming, and color-coding service menu sections.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $categories            Tenant custom service categories
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'categories' ? 'show active' : ''; ?>" id="v-pills-categories"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-tags"></i></div>
        <div>
            <h4>Kategórie služieb</h4>
            <p class="section-desc mb-0">Zoskupte svoje služby do logických celkov.</p>
        </div>
    </div>
    <div class="card-modern mb-4">
        <div class="d-flex flex-column flex-sm-row gap-2">
            <input type="text" name="cat_name" class="input-modern flex-grow-1" placeholder="Názov kategórie">
            <button type="submit" name="add_category" value="1" class="btn btn-modern btn-sm text-nowrap">Pridať</button>
        </div>
    </div>
    <div class="list-group shadow-sm">
        <?php foreach ($categories as $c): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center">
                <span class="fw-bold">
                    <?= htmlspecialchars($c['name']) ?>
                </span>
                <button type="submit" name="delete_category" value="<?= $c['id'] ?>"
                    class="btn btn-sm btn-outline-danger js-confirm-delete"
                    data-confirm="Naozaj chcete odstrániť túto kategóriu?">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
</div>