<?php

/**
 * View: Admin/modules
 * Tenant Feature Modules Switchboard
 *
 * Architectural Role:
 * Feature management toggle desk enabling or disabling optional platform modules (e-shop, courses, chat, loyalty program, multi-branch).
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminModulesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $active_modules        Dictionary of active feature module flags
 * @var string         $subdomain             Tenant subdomain string
 * @var string         $company_name          Tenant business display name
 * @var string         $current_csrf_token    CSRF protection token
 */
declare(strict_types=1);

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * @var array $active_modules
 * @var string $subdomain
 * @var string $company_name
 * @var string $csrf_token
 * @var string|null $success
 * @var string|null $error
 */

$appDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
$protocol = defined('APP_PROTOCOL') ? APP_PROTOCOL : 'https://';
$catalogUrl = $subdomain ? "{$protocol}{$appDomain}/podnik/" . urlencode($subdomain) : "{$protocol}{$appDomain}/katalog";
$bookingUrl = $subdomain ? "{$protocol}{$appDomain}/book/" . urlencode($subdomain) : "{$protocol}{$appDomain}/booking";
$websiteUrl = $subdomain ? "{$protocol}" . urlencode($subdomain) . ".{$appDomain}" : '';

$isBooking = !empty($active_modules['booking']);
$isCatalog = !empty($active_modules['catalog_listing']);
$isWebsite = !empty($active_modules['website']);
$isPos = !empty($active_modules['pos']);
$isMarketing = !empty($active_modules['marketing']);
$isEcommerce = !empty($active_modules['ecommerce']);
$isCourses = !empty($active_modules['courses']);
?>

<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mt-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <span
                    class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1 small fw-semibold">
                    <i class="fas fa-cubes me-1"></i> Modulárny systém
                </span>
            </div>
            <h1 class="h3 fw-bold text-dark mb-1 mt-1">Aplikácie a Produkty</h1>
            <p class="text-muted small mb-0">Nastavte si, ktoré produkty a funkcie chcete pre svoj podnik využívať.
                Všetky 3 hlavné produkty fungujú nezávisle od seba.</p>
        </div>
    </div>

    <?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-3 mb-4" role="alert">
        <div class="d-flex align-items-center">
            <i class="fas fa-check-circle fs-5 text-success me-3"></i>
            <div>
                <strong>Hotovo!</strong> <?= htmlspecialchars($success) ?>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zatvoriť"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-3 mb-4" role="alert">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle fs-5 text-danger me-3"></i>
            <div>
                <strong>Chyba:</strong> <?= htmlspecialchars($error) ?>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zatvoriť"></button>
    </div>
    <?php endif; ?>

    <!-- Info Box: Decoupled Architecture -->
    <div class="card border-0 shadow-sm rounded-4 mb-4"
        style="background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%); border-left: 4px solid #0d6efd !important;">
        <div class="card-body p-4">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                    style="width: 44px; height: 44px;">
                    <i class="fas fa-lightbulb fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-1">Flexibilita bez zbytočností</h6>
                    <p class="text-muted small mb-0">
                        Nemusíte mať spustenú celú webstránku, ak potrebujete len rezervačný systém pre klientov, a
                        naopak.
                        Každý produkt má vlastnú URL adresu a môžete ich používať samostatne alebo všetky spoločne.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="/admin/modules" id="modulesForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

        <!-- ══ SECTION 1: 3 CORE PRODUCTS ══ -->
        <div class="mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fas fa-layer-group text-primary me-2"></i>3 Hlavné Produkty
                    </h5>
                    <p class="text-muted small mb-0">Základné piliere systému — samostatné alebo prepojené.</p>
                </div>
            </div>

            <div class="row g-4">
                <!-- 1. ONLINE REZERVÁCIE (booking) -->
                <div class="col-lg-4 col-md-6">
                    <div
                        class="card h-100 border-0 shadow-sm rounded-4 transition-all <?= $isBooking ? 'border border-2 border-primary' : 'border border-light-subtle' ?>">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 <?= $isBooking ? 'bg-primary text-white' : 'bg-light text-secondary' ?> d-flex align-items-center justify-content-center"
                                        style="width: 52px; height: 52px;">
                                        <i class="fas fa-calendar-check fs-4"></i>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($isBooking): ?>
                                        <span
                                            class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1 small">
                                            <i class="fas fa-check-circle me-1"></i> Aktívne
                                        </span>
                                        <?php else: ?>
                                        <span
                                            class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small">
                                            <i class="fas fa-pause-circle me-1"></i> Vypnuté
                                        </span>
                                        <?php endif; ?>

                                        <div class="form-check form-switch ms-1 mb-0">
                                            <input type="hidden" name="modules[booking]" value="0">
                                            <input class="form-check-input" type="checkbox" name="modules[booking]"
                                                value="1" id="mod_booking" <?= $isBooking ? 'checked' : '' ?>
                                                style="width: 44px; height: 22px; cursor: pointer;">
                                        </div>
                                    </div>
                                </div>

                                <h5 class="fw-bold text-dark mb-2">Online Rezervácie</h5>
                                <p class="text-muted small mb-3">
                                    Samostatný rezervačný motor. Správa termínov, kalendár, SMS/email notifikácie a
                                    pripomienky pre klientov.
                                </p>
                            </div>

                            <div class="pt-3 border-top border-light-subtle">
                                <div class="small fw-semibold text-secondary mb-1">Dostupné rozhrania:</div>
                                <div class="d-flex flex-column gap-1 small">
                                    <div class="text-truncate">
                                        <i class="fas fa-link text-primary me-1"></i>
                                        <a href="<?= htmlspecialchars($bookingUrl) ?>" target="_blank"
                                            class="text-decoration-none text-dark fw-medium">
                                            /book/<?= htmlspecialchars($subdomain ?: 'vas-podnik') ?>
                                        </a>
                                    </div>
                                    <div>
                                        <i class="fas fa-code text-info me-1"></i>
                                        <span class="text-muted">Vložiteľný iframe widget na externý web</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. PROFIL V KATALÓGU (catalog_listing) -->
                <div class="col-lg-4 col-md-6">
                    <div
                        class="card h-100 border-0 shadow-sm rounded-4 transition-all <?= $isCatalog ? 'border border-2 border-primary' : 'border border-light-subtle' ?>">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 <?= $isCatalog ? 'bg-primary text-white' : 'bg-light text-secondary' ?> d-flex align-items-center justify-content-center"
                                        style="width: 52px; height: 52px;">
                                        <i class="fas fa-store fs-4"></i>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($isCatalog): ?>
                                        <span
                                            class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1 small">
                                            <i class="fas fa-check-circle me-1"></i> Aktívne
                                        </span>
                                        <?php else: ?>
                                        <span
                                            class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small">
                                            <i class="fas fa-pause-circle me-1"></i> Vypnuté
                                        </span>
                                        <?php endif; ?>

                                        <div class="form-check form-switch ms-1 mb-0">
                                            <input type="hidden" name="modules[catalog_listing]" value="0">
                                            <input class="form-check-input" type="checkbox"
                                                name="modules[catalog_listing]" value="1" id="mod_catalog"
                                                <?= $isCatalog ? 'checked' : '' ?>
                                                style="width: 44px; height: 22px; cursor: pointer;">
                                        </div>
                                    </div>
                                </div>

                                <h5 class="fw-bold text-dark mb-2">Profil v Katalógu</h5>
                                <p class="text-muted small mb-3">
                                    Bezplatná verejná vizitka a trhoviskový profil na Lavdin Marketplace. Získajte
                                    nových klientov z lokálneho vyhľadávania a recenzií.
                                </p>
                            </div>

                            <div class="pt-3 border-top border-light-subtle">
                                <div class="small fw-semibold text-secondary mb-1">Dostupné rozhrania:</div>
                                <div class="d-flex flex-column gap-1 small">
                                    <div class="text-truncate">
                                        <i class="fas fa-link text-primary me-1"></i>
                                        <a href="<?= htmlspecialchars($catalogUrl) ?>" target="_blank"
                                            class="text-decoration-none text-dark fw-medium">
                                            /podnik/<?= htmlspecialchars($subdomain ?: 'vas-podnik') ?>
                                        </a>
                                    </div>
                                    <div>
                                        <i class="fas fa-search text-success me-1"></i>
                                        <span class="text-muted">Indexácia a filtrovanie v katalógu</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. WEBOVÁ STRÁNKA (website) -->
                <div class="col-lg-4 col-md-6">
                    <div
                        class="card h-100 border-0 shadow-sm rounded-4 transition-all <?= $isWebsite ? 'border border-2 border-primary' : 'border border-light-subtle' ?>">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 <?= $isWebsite ? 'bg-primary text-white' : 'bg-light text-secondary' ?> d-flex align-items-center justify-content-center"
                                        style="width: 52px; height: 52px;">
                                        <i class="fas fa-globe fs-4"></i>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (!empty($has_subdomain_perm)): ?>
                                        <?php if ($isWebsite): ?>
                                        <span
                                            class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1 small">
                                            <i class="fas fa-check-circle me-1"></i> Aktívne
                                        </span>
                                        <?php else: ?>
                                        <span
                                            class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small">
                                            <i class="fas fa-pause-circle me-1"></i> Vypnuté
                                        </span>
                                        <?php endif; ?>

                                        <div class="form-check form-switch ms-1 mb-0">
                                            <input type="hidden" name="modules[website]" value="0">
                                            <input class="form-check-input" type="checkbox" name="modules[website]"
                                                value="1" id="mod_website" <?= $isWebsite ? 'checked' : '' ?>
                                                style="width: 44px; height: 22px; cursor: pointer;">
                                        </div>
                                        <?php else: ?>
                                        <a href="/admin/billing"
                                            class="badge bg-warning bg-opacity-10 text-warning text-decoration-none border border-warning border-opacity-25 rounded-pill px-2 py-1 small"
                                            title="Pre vlastnú subdoménu je potrebný aspoň balík Starter">
                                            <i class="fas fa-lock me-1"></i> Vyžaduje Starter
                                        </a>
                                        <input type="hidden" name="modules[website]" value="0">
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <h5 class="fw-bold text-dark mb-2">Webová Stránka</h5>
                                <p class="text-muted small mb-3">
                                    Plnohodnotná samostatná webová prezentácia podniku s vlastnou subdoménou, úpravou
                                    hero sekcie, galérie a vlastného brandingu.
                                </p>
                            </div>

                            <div class="pt-3 border-top border-light-subtle">
                                <div class="small fw-semibold text-secondary mb-1">Dostupné rozhrania:</div>
                                <div class="d-flex flex-column gap-1 small">
                                    <div class="text-truncate">
                                        <i class="fas fa-link text-primary me-1"></i>
                                        <?php if ($websiteUrl): ?>
                                        <a href="<?= htmlspecialchars($websiteUrl) ?>" target="_blank"
                                            class="text-decoration-none text-dark fw-medium">
                                            <?= htmlspecialchars($subdomain) ?>.<?= htmlspecialchars($appDomain) ?>
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted">Podľa zvolenej subdomény</span>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <i class="fas fa-palette text-warning me-1"></i>
                                        <span class="text-muted">Dizajn, témy a vlastné bloky</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ SECTION 2: ADD-ONS & MODULES ══ -->
        <div class="mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fas fa-puzzle-piece text-primary me-2"></i>Doplnkové Moduly
                    </h5>
                    <p class="text-muted small mb-0">Rozšírenia pre pokladňu, predaj a marketing.</p>
                </div>
            </div>

            <div class="row g-4">
                <!-- POS System -->
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm rounded-4 card opacity-75">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 <?= $isPos ? 'bg-primary text-white' : 'bg-light text-secondary' ?> d-flex align-items-center justify-content-center"
                                        style="width: 44px; height: 44px;">
                                        <i class="fas fa-cash-register fs-5"></i>
                                    </div>
                                    <div class="form-check form-switch ms-1 mb-0">
                                        <input type="hidden" name="modules[pos]" value="0">
                                        <input disabled class="form-check-input" type="checkbox" name="modules[pos]" value="1"
                                            id="mod_pos" <?= $isPos ? 'checked' : '' ?>
                                            style="width: 40px; height: 20px; cursor: pointer;">
                                    </div>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">POS Pokladňa</h6>
                                <p class="text-muted small mb-0">Priamy predaj služieb a tovaru na kamennej prevádzke.
                                </p>
                            </div>
                            <div class="mt-3 pt-2 border-top small text-muted">
                                <span class="badge bg-warning text-dark small">Pripravujeme</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Marketing Automation -->
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm rounded-4 card opacity-75">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 bg-light text-secondary d-flex align-items-center justify-content-center"
                                        style="width: 44px; height: 44px;">
                                        <i class="fas fa-bullhorn fs-5"></i>
                                    </div>
                                    <div class="form-check form-switch ms-1 mb-0">
                                        <input type="hidden" name="modules[marketing]" value="0">
                                        <input disabled class="form-check-input" type="checkbox"
                                            name="modules[marketing]" value="1" id="mod_marketing"
                                            <?= $isMarketing ? 'checked' : '' ?>
                                            style="width: 40px; height: 20px; cursor: pointer;">
                                    </div>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Marketing</h6>
                                <p class="text-muted small mb-0">E-mailové kampane, win-back automatizácie a vernostný
                                    program.</p>
                            </div>
                            <div class="mt-3 pt-2 border-top small text-muted">
                                <span class="badge bg-warning text-dark small">Pripravujeme</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- E-Commerce (WIP) -->
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm rounded-4 opacity-75">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 bg-light text-secondary d-flex align-items-center justify-content-center"
                                        style="width: 44px; height: 44px;">
                                        <i class="fas fa-shopping-cart fs-5"></i>
                                    </div>
                                    <div class="form-check form-switch ms-1 mb-0">
                                        <input disabled class="form-check-input" type="checkbox"
                                            name="modules[ecommerce]" value="1" id="mod_ecommerce"
                                            <?= $isEcommerce ? 'checked' : '' ?>
                                            style="width: 40px; height: 20px; cursor: pointer;">
                                    </div>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">E-Commerce</h6>
                                <p class="text-muted small mb-0">Predaj tovaru, darčekových poukážok a balíčkov
                                    online.
                                </p>
                            </div>
                            <div class="mt-3 pt-2 border-top small text-muted">
                                <span class="badge bg-light text-muted border">Čoskoro</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Courses (WIP) -->
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm rounded-4 opacity-75">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 bg-light text-secondary d-flex align-items-center justify-content-center"
                                        style="width: 44px; height: 44px;">
                                        <i class="fas fa-graduation-cap fs-5"></i>
                                    </div>
                                    <div class="form-check form-switch ms-1 mb-0">
                                        <input disabled class="form-check-input" type="checkbox"
                                            name="modules[courses]" value="1" id="mod_courses"
                                            <?= $isCourses ? 'checked' : '' ?>
                                            style="width: 40px; height: 20px; cursor: pointer;">
                                    </div>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Kurzy & Vzdelávanie</h6>
                                <p class="text-muted small mb-0">Vedomostná databáza a vzdelávacie videokurzy.</p>
                            </div>
                            <div class="mt-3 pt-2 border-top small text-muted">
                                <span class="badge bg-light text-muted border">Čoskoro</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Bar -->
        <div
            class="card border-0 shadow-sm rounded-4 card p-3 d-flex flex-row justify-content-between align-items-center">
            <span class="small text-muted">Zmeny sa prejavia okamžite v menu aj na verejných adresách
                podniku.</span>
            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold rounded-3 shadow-sm">
                <i class="fas fa-save me-2"></i> Uložiť nastavenia produktov
            </button>
        </div>
    </form>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const coreIds = ['mod_booking', 'mod_catalog', 'mod_website'];
        const toggles = coreIds.map(id => document.getElementById(id)).filter(Boolean);
        const form = document.querySelector('form');
        toggles.forEach(toggle => {
            toggle.addEventListener('change', function(e) {
                const anyChecked = coreIds.some(id => {
                    const el = document.getElementById(id);
                    return el && el.checked;
                });
                if (!anyChecked) {
                    alert('Aspoň jeden z produktov (Rezervácie, Katalóg alebo Web) musí zostať aktívny.');
                    this.checked = true;
                }
            });
        });
        if (form) {
            form.addEventListener('submit', function(e) {
                const anyChecked = coreIds.some(id => {
                    const el = document.getElementById(id);
                    return el && el.checked;
                });
                if (!anyChecked) {
                    e.preventDefault();
                    alert('Aspoň jeden z produktov (Rezervácie, Katalóg alebo Web) musí zostať aktívny.');
                }
            });
        }
    });
    </script>
</div>