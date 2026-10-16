<?php

/**
 * View: Admin/settings_modules/page_hero
 * Admin Settings Storefront Hero Banner Editor
 *
 * Architectural Role:
 * Storefront homepage hero header editor configuring cover image, headline text, subheading, and booking CTA button styling.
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
 * @var array          $hero_data             Hero banner image, title, and styling configuration
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= ($active_view ?? '') === 'page-hero' ? 'show active' : ''; ?>" id="v-pills-page-hero"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-desktop"></i></div>
        <h4>Uvítacia sekcia & Hero</h4>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-9">
            <div class="dash-input-group">
                <label>Hlavný Uvítací Nadpis (Hero Title)</label>
                <input type="text" name="hero_title" class="input-modern"
                    value="<?= htmlspecialchars($profile['hero_title'] ?? ''); ?>">
            </div>
        </div>
        <?php if (($has_custom_branding ?? false)): ?>
        <div class="col-md-3">
            <div class="dash-input-group">
                <label>Farba nadpisu</label>
                <input type="color" name="hero_title_color" class="input-modern input-modern-color w-100"
                    value="<?= htmlspecialchars($profile['hero_title_color'] ?? '#ffffff'); ?>">
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if (($has_custom_branding ?? false)): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Primárna farba značky</label>
                <input type="color" name="primary_color" class="input-modern input-modern-color w-100"
                    value="<?= htmlspecialchars($profile['primary_color'] ?? '#2563eb'); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Sekundárna farba značky</label>
                <input type="color" name="secondary_color" class="input-modern input-modern-color w-100"
                    value="<?= htmlspecialchars($profile['secondary_color'] ?? '#1e40af'); ?>">
            </div>
        </div>
    </div>
    <?php endif; ?>
    <div class="dash-input-group mb-3">
        <label>Uvítací podnadpis / popis (Hero Description)</label>
        <textarea name="hero_description" class="input-modern"
            rows="2"><?= htmlspecialchars($profile['hero_description'] ?? ''); ?></textarea>
    </div>
    <?php if (($has_custom_branding ?? false)): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-12">
            <div class="dash-input-group">
                <label>Nálepka nad nadpisom (Badge)</label>
                <input type="text" name="hero_badge" class="input-modern" placeholder="Napr. Sme najlepší"
                    value="<?= htmlspecialchars($profile['hero_badge'] ?? ''); ?>">
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>