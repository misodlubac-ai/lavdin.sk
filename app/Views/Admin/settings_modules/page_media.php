<?php

/**
 * View: Admin/settings_modules/page_media
 * Admin Settings Salon Brand Media & Logos
 *
 * Architectural Role:
 * Salon brand identity media manager handling salon square logo, horizontal header logo, favicon, and social share cards.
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
 * @var array          $media_assets          Brand image assets and CDN paths
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
}

?>
<div class="tab-pane <?= $active_view === 'page-media' ? 'show active' : ''; ?>" id="v-pills-page-media"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-images"></i></div>
        <h4>Dizajn, Rozloženie a Obrázky</h4>
    </div>

    <div class="dash-input-group mb-4">
        <label>Téma rozloženia (Layout Type)</label>
        <select name="theme_layout" class="input-modern mt-2" <?= (isset($locked_views) && in_array('page-media', $locked_views)) ? 'disabled' : '' ?>>
            <option value="theme_compact.php" <?= ($profile['theme_layout'] ?? 'theme_compact.php') === 'theme_compact.php' ? 'selected' : ''; ?>>Rozdelené na karty (Tabbed layout)</option>
            <option value="theme_unified.php" <?= ($profile['theme_layout'] ?? '') === 'theme_unified.php' ? 'selected' : ''; ?>>Zlúčené - jedna stránka (Jednoduché posúvanie)</option>
        </select>
        <small class="text-muted d-block mt-2">Rozdelené na karty zobrazuje Prehľad, Služby a O nás oddelene. Zlúčená téma zobrazí všetko plynule pod sebou.</small>
    </div>

    <h5 class="fw-bold fs-6 mb-3 border-top pt-4">Obrázky a Vizuály</h5>
    <?php
    $img_settings = [
    'banner_image' => ['Odkaz na Banner (Banner Image)', 'Veľký horný obrázok vašej stránky.', 'fas fa-image'],
    'about_logo' => ['Základné Logo (About Logo)', 'Logo zobrazené v obsahu stránky.', 'fas fa-bullseye'],
    'about_image_primary' => ['Hlavný obrázok - O Nás', 'Prvý obrázok v sekcii o nás.', 'fas fa-camera'],
    'about_image_secondary' => ['Sekundárny obrázok - O Nás', 'Druhý obrázok v sekcii o nás.', 'fas fa-camera-retro'],
    'auth_visual_bg' => ['Autentizačné pozadie (Auth background)', 'Zobrazí sa na login a registračnej stránke.', 'fas fa-id-card']
    ];
foreach ($img_settings as $key => $data):
    $current_img = $profile[$key] ?? '';
    ?>
    <div class="dash-input-group mb-4 pb-3 border-bottom border-light">
        <label><i class="<?= $data[2]; ?> me-1"></i> <?= $data[0]; ?></label>
        <div class="d-flex align-items-center gap-3 mt-2">
            <div class="rounded d-flex align-items-center justify-content-center border"
                style="width: 80px; height: 80px; overflow: hidden; flex-shrink:0; position:relative; ">
                <?php if (!empty($current_img)): ?>
                <img src="<?= htmlspecialchars(App\Models\Media::getCompanyUrl($current_img, '/')); ?>"
                    class="w-100 h-100 js-media-preview" style="object-fit:cover;" alt="Preview">
                <i class="fas fa-image text-muted opacity-50 fs-3 js-media-icon" style="display:none;"></i>
                <?php else: ?>
                <img src="" class="w-100 h-100 js-media-preview" style="object-fit:cover; display:none;" alt="Preview">
                <i class="fas fa-image text-muted opacity-50 fs-3 js-media-icon"></i>
                <?php endif; ?>
            </div>
            <div class="flex-grow-1">
                <input type="hidden" name="existing_<?= $key; ?>" value="<?= htmlspecialchars($current_img); ?>">
                <input type="file" name="<?= $key; ?>" class="input-modern" accept="image/*">
                <small class="text-muted fw-bold d-block mt-2"><?= $data[1]; ?></small>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>