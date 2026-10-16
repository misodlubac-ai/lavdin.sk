<?php

/**
 * View: Admin/settings_modules/page_servicedetail
 * Admin Settings Service Treatment Page Layout
 *
 * Architectural Role:
 * Display settings editor for public service detail landing pages (contraindications toggle, staff reviews visibility, booking layout).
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
 * @var array          $servicedetail_config  Service page layout settings
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'page-servicedetail' ? 'show active' : ''; ?>" id="v-pills-page-servicedetail"
    role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-magic"></i></div>
        <div>
            <h4>Detail Služby</h4>
            <p class="section-desc mb-0">Nastavenia a texty pre verejnú stránku konkrétnej
                služby. <a href="settings?view=services" class="ms-2 fw-bold text-primary"
                    style="text-decoration:none">Spravovať služby →</a></p>
        </div>
    </div>

    <!-- Context Info Alert -->
    <div class="alert alert-info d-flex align-items-center mb-4" role="alert" style="background:#f0fdf4; border-color:#bbf7d0; color:#166534; ">
        <i class="fas fa-info-circle fs-4 me-3"></i>
        <div>
            <h6 class="fw-bold mb-1">Ako táto stránka funguje?</h6>
            <p class="mb-0 small">Tieto nastavenia ovplyvňujú vzhľad verejnej vizitky, ktorú zákazník vidí, keď klikne na konkrétnu službu. Zmeny sa aplikujú globálne pre všetky zobrazené služby.</p>
        </div>
    </div>

    <p class="settings-subsection-title">Výzva k akcii (CTA)</p>
    <div class="row g-4 mb-4 pb-4 border-bottom border-light">
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Nadpis výzvy k akcii</label>
                <input type="text" name="sd_hero_title" class="input-modern"
                    value="<?= htmlspecialchars($opt_sd_hero_title); ?>"
                    placeholder="Pripravení? Zarezervujte si termín.">
                <!-- UPDATE 2 [DETAIL-001]: helper text now describes the actual current placement instead of promising a footer CTA. -->
                <div class="form-text small mt-2"><i class="fas fa-lightbulb text-warning me-1"></i>Tento text sa zobrazí v úvodnej časti detailu služby ako hlavná výzva na rezerváciu.</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dash-input-group">
                <label>Podnadpis / Popis akcie</label>
                <input type="text" name="sd_hero_subtitle" class="input-modern"
                    value="<?= htmlspecialchars($opt_sd_hero_subtitle); ?>"
                    placeholder="Jednoduchá rezervácia online...">
                <div class="form-text small mt-2">Doplňujúci text zobrazený hneď pod hlavným nadpisom výzvy k akcii.</div>
            </div>
        </div>
    </div>

    <p class="settings-subsection-title">Zobrazenie Prvkov</p>
    <div class="switch-row">
        <div class="switch-row-icon"><i class="fas fa-layer-group"></i></div>
        <div class="switch-row-body">
            <div class="switch-row-title">Podobné služby</div>
            <div class="switch-row-desc">Zobrazí ďalšie služby v rovnakej kategórii na konci
                stránky.</div>
        </div>
        <div class="form-check form-switch ms-auto m-0">
            <input class="form-check-input" type="checkbox" name="sd_show_related" value="1"
                <?= $opt_sd_show_related === '1' ? 'checked' : ''; ?>>
        </div>
    </div>

    <div class="switch-row">
        <div class="switch-row-icon"><i class="fas fa-star"></i></div>
        <div class="switch-row-body">
            <div class="switch-row-title">Hodnotenia salónu</div>
            <div class="switch-row-desc">Zobrazí najnovšie recenzie zákazníkov na stránke
                služby.</div>
        </div>
        <div class="form-check form-switch ms-auto m-0">
            <input class="form-check-input" type="checkbox" name="sd_show_reviews" value="1"
                <?= $opt_sd_show_reviews === '1' ? 'checked' : ''; ?>>
        </div>
    </div>

    <div class="switch-row">
        <div class="switch-row-icon"><i class="fas fa-plus-circle"></i></div>
        <div class="switch-row-body">
            <div class="switch-row-title">Doplnkové služby (Addony)</div>
            <div class="switch-row-desc">Zobrazí ponuku doplnkov k službám.</div>
        </div>
        <div class="form-check form-switch ms-auto m-0">
            <input class="form-check-input" type="checkbox" name="sd_show_addons" value="1" <?= $opt_sd_show_addons === '1' ? 'checked' : ''; ?>>
        </div>
    </div>

    <div class="switch-row">
        <div class="switch-row-icon"><i class="fas fa-images"></i></div>
        <div class="switch-row-body">
            <div class="switch-row-title">Ukážky prác (Showcase)</div>
            <div class="switch-row-desc">Zobrazí galériu ukážok a výsledkov na stránke služby.
                <a href="settings?view=showcase" class="ms-1 fw-bold text-primary"
                    style="text-decoration:none">Spravovať fotky →</a>
            </div>
        </div>
        <div class="form-check form-switch ms-auto m-0">
            <input class="form-check-input" type="checkbox" name="sd_show_showcase" value="1"
                <?= $opt_sd_show_showcase === '1' ? 'checked' : ''; ?>>
        </div>
    </div>
</div>