<?php

/**
 * View: Admin/settings_modules/page_about
 * Admin Settings Storefront About Section Editor
 *
 * Architectural Role:
 * Storefront 'About Us' editor configuring salon brand story, mission, founder portrait, and salon philosophy.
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
 * @var array          $about_data            Storefront about section copy and images
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'page-about' ? 'show active' : ''; ?>" id="v-pills-page-about"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-align-left"></i></div>
        <h4>O Nás & Informácie</h4>
    </div>

    <?php if (!($has_custom_branding ?? false)): ?>
        <div class="alert alert-warning p-3 d-flex align-items-center mb-4" >
            <i class="fas fa-lock fs-3 me-3 opacity-50"></i>
            <div>
                <h6 class="fw-bold mb-1">Prémiová Funkcia</h6>
                <p class="mb-0 small">Rozšírené bloky obsahu (podtitul, štítok atď.) sú dostupné len pre vyššie plány.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="dash-input-group mb-3">
            <label>Hlavný Titulok (O Nás)</label>
            <input type="text" name="about_title" class="input-modern"
                value="<?= htmlspecialchars($profile['about_title'] ?? ''); ?>">
        </div>
        <div class="dash-input-group mb-3">
            <label>Podtitul sekcie O Nás (About Subtitle)</label>
            <input type="text" name="about_subtitle" class="input-modern"
                value="<?= htmlspecialchars($profile['about_subtitle'] ?? ''); ?>">
        </div>
        <div class="dash-input-group mb-3">
            <label>Malý štítok / Label o nás (About Label)</label>
            <input type="text" name="about_label" class="input-modern"
                value="<?= htmlspecialchars($profile['about_label'] ?? ''); ?>">
        </div>
    <?php endif; ?>

    <div class="dash-input-group mb-3">
        <label>Základný text O Nás (Odstavec 1)</label>
        <textarea name="about_text" class="input-modern"
            rows="2"><?= htmlspecialchars($profile['about_text'] ?? ''); ?></textarea>
    </div>
    <div class="dash-input-group mb-3">
        <label>Doplňujúci text O Nás (Odstavec 2)</label>
        <textarea name="about_text_2" class="input-modern"
            rows="2"><?= htmlspecialchars($profile['about_text_2'] ?? ''); ?></textarea>
    </div>
    <div class="dash-input-group mb-3">
        <label>Podnadpis sekcie o nás (About Subtitle 2)</label>
        <input type="text" name="about_title_2" placeholder="Podnadpis sekcie o nás" class="input-modern"
            value="<?= htmlspecialchars($profile['about_title_2'] ?? ''); ?>">
    </div>
    <div class="dash-input-group mb-3">
        <label>Doplňujúci text O Nás (Odstavec 3)</label>
        <textarea name="about_text_3" class="input-modern"
            rows="2"><?= htmlspecialchars($profile['about_text_3'] ?? ''); ?></textarea>
    </div>
    <?php if ($has_custom_branding ?? false): ?>
        <div class="dash-input-group mb-3">
            <label>Doplňujúci text O Nás (Odstavec 4)</label>
            <textarea name="about_text_4" class="input-modern"
                rows="2"><?= htmlspecialchars($profile['about_text_4'] ?? ''); ?></textarea>
        </div>
        <div class="dash-input-group mb-3">
            <label>Zvýraznený citát / Highlight (About Highlight)</label>
            <textarea name="about_highlight" class="input-modern"
                rows="1"><?= htmlspecialchars($profile['about_highlight'] ?? ''); ?></textarea>
        </div>
    <?php endif; ?>
</div>