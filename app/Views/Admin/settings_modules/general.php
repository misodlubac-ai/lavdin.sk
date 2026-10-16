<?php

/**
 * View: Admin/settings_modules/general
 * Admin Settings General Business Profile
 *
 * Architectural Role:
 * General salon settings module for editing salon business name, legal registration ID (IČO/DIČ), contact email, and telephone.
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
 * @var array          $company               Tenant business core details
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'general' ? 'show active' : ''; ?>" id="v-pills-general" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-sliders-h"></i></div>
        <h4>Všeobecné informácie</h4>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-12">
            <div class="dash-input-group">
                <label>Názov Firmy / Salónu</label>
                <input type="text" name="company_name" class="input-modern"
                    value="<?= htmlspecialchars($profile['company_name'] ?? ''); ?>" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Kategória (Zobrazuje sa v katalógu)</label>
                <select name="category" id="compCategoryGen" class="form-select input-modern">
                    <option value="">-- Vyberte --</option>
                    <?php foreach (get_all_categories() as $c): ?>
                    <option value="<?= htmlspecialchars($c); ?>"
                        <?= ($profile['category'] ?? '') === $c ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($c); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Podkategória (Zobrazuje sa v katalógu)</label>
                <select name="subcategory" id="compSubcategoryGen" class="form-select input-modern">
                    <option value="">-- Vyberte hlavnú kategóriu --</option>
                    <?php
                    if (!empty($profile['category'])):
                        foreach (get_subcategories_for($profile['category']) as $sub):
                            ?>
                    <option value="<?= htmlspecialchars($sub); ?>"
                        <?= ($profile['subcategory'] ?? '') === $sub ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($sub); ?>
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
                <label>Subdoména (Vaša adresa)</label>
                <div class="input-group">
                    <input type="text" name="subdomain" class="input-modern"
                        <?= ($is_superadmin || (($plan ?? 'free') !== 'free' && empty($profile['subdomain_changed']))) ? '' : 'style="color: rgba(255, 54, 54, 0.54); background: rgba(192, 192, 192, 0.34);"'; ?>
                        value="<?= htmlspecialchars($profile['subdomain'] ?? ''); ?>"
                        <?= ($is_superadmin || (($plan ?? 'free') !== 'free' && empty($profile['subdomain_changed']))) ? 'required' : 'disabled'; ?>>
                    <span class="input-group-text">.lavdin.sk</span>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>IČO (Nepovinné)</label>
                <input type="text" name="ico" class="input-modern"
                    value="<?= htmlspecialchars($profile['ico'] ?? ''); ?>">
            </div>
        </div>
    </div>

    <h5 class="fw-bold fs-6 mb-3">Sídlo a adresa</h5>
    <div class="row g-3 mb-4">
        <div class="col-md-12">
            <div class="dash-input-group">
                <label>Ulica a číslo</label>
                <input type="text" name="address" class="input-modern"
                    value="<?= htmlspecialchars($profile['address'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-8">
            <div class="dash-input-group">
                <label>Mesto</label>
                <input type="text" name="city" class="input-modern"
                    value="<?= htmlspecialchars($profile['city'] ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-4">
            <div class="dash-input-group">
                <label>PSČ</label>
                <input type="text" name="zip" class="input-modern"
                    value="<?= htmlspecialchars($profile['zip'] ?? ''); ?>">
            </div>
        </div>
    </div>

    <h5 class="fw-bold fs-6 mb-3">Vyhľadávanie (Katalóg)</h5>
    <div class="row g-3 mb-4">
        <div class="col-md-12">
            <div class="dash-input-group">
                <label>Kľúčové slová (oddeľte čiarkou)</label>
                <input type="text" name="search_keywords" class="input-modern"
                    value="<?= htmlspecialchars($profile['search_keywords'] ?? ''); ?>"
                    placeholder="Napr.: vlasy, strihanie, farbenie, balayage">
                <div class="form-text mt-1 text-muted"><i class="fas fa-info-circle me-1"></i> Zadajte synonymá a
                    výrazy, pod ktorými by vás mali zákazníci nájsť v katalógu, aj keď nie sú priamo v názve.</div>
            </div>
        </div>
    </div>

    <h5 class="fw-bold fs-6 mb-3">Lokalizácia (Menu a Čas)</h5>
    <div class="row g-4">
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Základná Mena</label>
                <select name="currency" class="form-select">
                    <option value="EUR" <?= $opt_currency === 'EUR' ? 'selected' : ''; ?>>
                        EUR (€)</option>
                    <option value="CZK" <?= $opt_currency === 'CZK' ? 'selected' : ''; ?>>
                        CZK (Kč)</option>
                    <option value="USD" <?= $opt_currency === 'USD' ? 'selected' : ''; ?>>
                        USD ($)</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Časové Pásmo</label>
                <select name="timezone" class="form-select">
                    <option value="Europe/Bratislava" <?= $opt_timezone === 'Europe/Bratislava' ? 'selected' : ''; ?>>
                        Europe/Bratislava (GMT+1)</option>
                    <option value="Europe/Prague" <?= $opt_timezone === 'Europe/Prague' ? 'selected' : ''; ?>>
                        Europe/Prague (GMT+1)</option>
                    <option value="Europe/London" <?= $opt_timezone === 'Europe/London' ? 'selected' : ''; ?>>
                        Europe/London (GMT)</option>
                </select>
            </div>
        </div>
    </div>

    <?php if (!isset($has_custom_branding) || !$has_custom_branding): ?>
    <div class="card-modern shadow-sm mt-5 border-0 bg-primary bg-opacity-10 p-0"
        style=" overflow: hidden;">
        <div class="row g-0 align-items-center">
            <div class="col-md-8 p-4 p-md-5">
                <div class="d-inline-block bg-primary text-white small fw-bold px-3 py-1 rounded-pill mb-3">
                    <i class="fas fa-gem me-1"></i> PRÉMIOVÉ FUNKCIE
                </div>
                <h3 class="fw-bold text-dark mb-3">Vylepšite svoj profil</h3>
                <p class="text-muted mb-4" style="font-size: 1.05rem;">
                    Premeňte svoju rezervačnú stránku na profesionálny web so <strong>vlastným dizajnom</strong>,
                    portfóliom prác a rezervačným widgetom priamo na vašu stránku. Vyššie balíky odomykajú skutočný
                    potenciál.
                </p>
                <a href="?view=subscription" class="btn btn-primary px-4 py-2 fw-bold rounded-3 shadow-sm">
                    Zistiť viac <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
            <div class="col-md-4 d-none d-md-flex justify-content-center">
                <i class="fas fa-paint-brush text-primary opacity-25"
                    style="font-size: 8rem; transform: rotate(-10deg);"></i>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php
    \JsLoader::addVar('compAllSubcategoriesGen', array_reduce(get_all_categories(), function ($carry, $cat) {
        $carry[$cat] = get_subcategories_for($cat);
        return $carry;
    }, []));
?>
</div>