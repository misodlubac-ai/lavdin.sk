<?php

/**
 * View: Admin/settings_modules/page_services
 * Admin Settings Public Services Menu Display
 *
 * Architectural Role:
 * Public services menu display configuration editor toggling list vs card layouts, pricing visibility, and category grouping.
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
 * @var array          $services_page_config  Public services catalog display parameters
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
}
?>
<div class="tab-pane <?= ($active_view ?? false) === 'page-services' ? 'show active' : ''; ?>"
    id="v-pills-page-services" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-list-ul"></i></div>
        <h4>Služby, Recenzie a Kontext</h4>
    </div>

    <h5 class="fw-bold fs-6 mb-3">Služby a Kategória</h5>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Kategória firmy (Zaradenie)</label>
                <select name="category" id="compCategory" class="form-select">
                    <option value="">-- Vyberte --</option>
                    <?php foreach (get_all_categories() as $c): ?>
                        <option value="<?= $c; ?>" <?= ($profile['category'] ?? '') === $c ? 'selected' : ''; ?>><?= $c; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Podkategória firmy</label>
                <select name="subcategory" id="compSubcategory" class="form-select">
                    <option value="">-- Vyberte hlavnú kategóriu --</option>
                    <?php
                    if (!empty($profile['category'])):
                        foreach (get_subcategories_for($profile['category']) as $sub):
                            ?>

                            <option value="<?= $sub; ?>" <?= ($profile['subcategory'] ?? '') === $sub ? 'selected' : ''; ?>>
                                <?= $sub; ?>
                            </option>
                    <?php
                        endforeach;
                    endif;
?>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Nadpis pre blok Služby</label>
                <input type="text" name="services_title" class="input-modern"
                    value="<?= htmlspecialchars($profile['services_title'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-12">
            <div class="dash-input-group">
                <label>Štítok / Label pre Služby</label>
                <input type="text" name="services_label" class="input-modern"
                    value="<?= htmlspecialchars($profile['services_label'] ?? ''); ?>">
            </div>
        </div>
    </div>

    <h5 class="fw-bold fs-6 mb-3">Recenzie a Kontakt</h5>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Nadpis pre blok Recenzie</label>
                <input type="text" name="reviews_title" class="input-modern"
                    value="<?= htmlspecialchars($profile['reviews_title'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Štítok / Label pre Recenzie</label>
                <input type="text" name="reviews_label" class="input-modern"
                    value="<?= htmlspecialchars($profile['reviews_label'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Hlavný nadpis (Kontakt sekcia)</label>
                <input type="text" name="contact_title" class="input-modern"
                    value="<?= htmlspecialchars($profile['contact_title'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Podnadpis pre Kontakt</label>
                <input type="text" name="contact_subtitle" class="input-modern"
                    value="<?= htmlspecialchars($profile['contact_subtitle'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-12">
            <div class="dash-input-group">
                <label>Lokácia detailu (Location Subtitle)</label>
                <input type="text" name="location_subtitle" class="input-modern"
                    value="<?= htmlspecialchars($profile['location_subtitle'] ?? ''); ?>">
            </div>
        </div>
    </div>

    <hr class="mb-4">

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Verejný Telefón</label>
                <input type="text" name="contact_phone" class="input-modern"
                    value="<?= htmlspecialchars($profile['contact_phone'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Verejný E-mail</label>
                <input type="email" name="contact_email" class="input-modern"
                    value="<?= htmlspecialchars($profile['contact_email'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-12">
            <div class="dash-input-group">
                <label>Adresa prevádzky</label>
                <input type="text" name="contact_address" class="input-modern"
                    value="<?= htmlspecialchars($profile['contact_address'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-12">
            <div class="dash-input-group">
                <label>Otváracie hodiny (Textová poznámka)</label>
                <textarea name="contact_hours" class="input-modern"
                    rows="2"><?= htmlspecialchars($profile['contact_hours'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>

    <h5 class="fw-bold fs-6 mb-3">Sociálne siete</h5>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="dash-input-group"><label><i class="fab fa-instagram"></i>
                    Instagram</label><input type="text" name="social_instagram" class="input-modern"
                    value="<?= htmlspecialchars($profile['social_instagram'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group"><label><i class="fab fa-facebook"></i>
                    Facebook</label><input type="text" name="social_facebook" class="input-modern"
                    value="<?= htmlspecialchars($profile['social_facebook'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group"><label><i class="fab fa-tiktok"></i>
                    TikTok</label><input type="text" name="social_tiktok" class="input-modern"
                    value="<?= htmlspecialchars($profile['social_tiktok'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group"><label><i class="fas fa-globe"></i> Vlastný
                    Web</label><input type="text" name="social_web" class="input-modern"
                    value="<?= htmlspecialchars($profile['social_web'] ?? ''); ?>"></div>
        </div>
    </div>

    <?php \JsLoader::addVar('compAllSubcategories', array_reduce(get_all_categories(), function ($carry, $cat) {
        $carry[$cat] = get_subcategories_for($cat);
        return $carry;
    }, [])); ?>
</div>