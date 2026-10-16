<?php

/**
 * View: Admin/settings_modules/showcase
 * Admin Settings Salon Showcase & Certifications
 *
 * Architectural Role:
 * Certifications, awards, and industry credentials manager for displaying verified trust badges on public salon profile.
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
 * @var array          $showcase_badges       Industry awards, certifications, and badges
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Models\Media;
use App\Models\Company;

if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'showcase' ? 'show active' : ''; ?>" id="v-pills-showcase" role="tabpanel">
    <div class="settings-module-header">
        <div class="settings-module-icon"><i class="fas fa-images"></i></div>
        <div>
            <h3 class="settings-module-title">Showcase služieb</h3>
            <p class="settings-module-desc">Galéria najlepších výsledkov zobrazená na vašom webe.</p>
        </div>
        <div class="ms-auto">
            <button type="button" class="btn btn-modern btn-sm collapsed" data-bs-toggle="collapse"
                data-bs-target="#collapseAddSC" id="btnAddShowcaseToggle">
                <i class="fas fa-plus me-2"></i><span>Pridať ukážku</span>
            </button>
        </div>
    </div>
    <div class="collapse mb-4" id="collapseAddSC">
        <div class="card-modern">
            <div>
                <div class="mb-3">
                    <label class="small fw-bold">Prepojiť so službou (Voliteľné)</label>
                    <select name="sc_service_id" id="sc_service_id" class="form-select">
                        <option value="">-- Vyberte službu na prepojenie --</option>
                        <?php
                        $all_company_services = $GLOBALS["app"]->get(Company::class)->getServices($company_id);
foreach ($all_company_services as $s): ?>
                            <option value="<?= $s['id']; ?>" data-name="<?= htmlspecialchars($s['name']); ?>"
                                data-desc="<?= htmlspecialchars($s['description'] ?? ''); ?>">
                                <?= htmlspecialchars($s['name']); ?>
                                (<?= number_format($s['price'], 2, ',', ' '); ?> €)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">Titulok</label>
                    <input type="text" name="sc_title" class="input-modern">
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">Podtitul</label>
                    <input type="text" name="sc_subtitle" class="input-modern">
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">Obrázok (Nahrať nový)</label>
                    <input type="file" name="sc_image_file" class="input-modern" accept="image/*">
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">ALEBO URL obrázka (z Galérie)</label>
                    <input type="text" name="sc_image_url" class="input-modern"
                        placeholder="napr. storage/uploads/companies/...">
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">Popis</label>
                    <textarea name="sc_description" class="input-modern" rows="2"></textarea>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="small fw-bold">Poradie</label>
                        <input type="number" name="sc_sort_order" class="input-modern" value="0">
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="sc_is_top" value="1" id="sc_is_top">
                            <label class="form-check-label fw-bold small" for="sc_is_top">Zobraziť na vrchu</label>
                        </div>
                    </div>
                </div>
                <button type="submit" name="add_showcase" value="1" class="btn btn-modern btn-sm collapsed">Pridať
                    do showcase</button>
            </div>
        </div>
    </div>
    <div class="sc-grid">
        <?php if (empty($showcase_items)): ?>
            <div class="col-12 text-center py-5 text-muted opacity-50">
                <p>Zatiaľ žiadne ukážky v showcase.</p>
            </div>
        <?php else: ?>
            <?php foreach ($showcase_items as $si): ?>
                <div class="sc-item-card">
                    <?php if ($si['is_top']): ?>
                        <div class="sc-badge-top">Top</div><?php endif; ?>
                    <img src="<?= Media::getUrl($si['image_url']) ?>" class="sc-img" alt="<?= htmlspecialchars($si['title']) ?>">
                    <div class="sc-body">
                        <div class="fw-bold mb-1"><?= htmlspecialchars($si['title']) ?></div>
                        <div class="text-end">
                            <button type="submit" name="delete_showcase" value="<?= $si['id'] ?>"
                                class="btn btn-sm btn-outline-danger" data-confirm="Zmazať?" aria-label="Zmazať ukážku" title="Zmazať"><i
                                    class="fas fa-trash"></i></button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>