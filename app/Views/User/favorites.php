<?php

/**
 * View: User/favorites
 * Customer Favorite Salons & Bookmarks
 *
 * Architectural Role:
 * Customer bookmarked salons, clinics, and favorite service providers directory with one-click rebooking.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('User/favorites').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserFavoritesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/User_favorites_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $favorites             List of bookmarked companies and salons
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div id="favToast"></div>

<div class="container-fluid py-4 pb-5 fav-container">
    <div class="fav-hero mb-4 dash-fade-in" style="background: linear-gradient(135deg, rgba(244,63,94,0.1), rgba(37,99,235,0.05)); border: 1px solid rgba(244,63,94,0.1);  padding: 32px 24px;">
        <h1 class="fav-hero-title" style="font-weight: 800; font-size: 1.8rem; color: #0f172a; margin-bottom: 8px;" <?= $extra_style ?>><i class="fas fa-heart text-danger me-2"></i> Obľúbené salóny</h1>
        <p class="fav-hero-desc" style="color: var(--dash-text-muted); font-size: 0.95rem; max-width: 600px;">Váš osobný výber tých najlepších miest. Rezervujte si termín u svojich obľúbených
            odborníkov pár kliknutiami.</p>
    </div>

    <?php

use App\Models\Media;
        use App\Models\Company;

        if (empty($favorites)): ?>
        <div class="fav-empty">
            <span class="fav-empty-icon"><i class="fas fa-heart-broken"></i></span>
            <h3>Zatiaľ tu máte prázdno</h3>
            <p>
                Zatiaľ ste si neuložili žiadne prevádzky. Prehliadnite si náš katalóg a nájdite si to svoje obľúbené miesto.
            </p>
            <a href="/katalog" class="fav-btn fav-btn-book" style="max-width: 240px; margin: 0 auto;">Nájsť obľúbený
                salón</a>
        </div>
    <?php else: ?>
        <div class="fav-grid">
            <?php foreach ($favorites as $fav): ?>
                <?php
                        $img = Media::getCompanyUrl(!empty($fav['banner_image']) ? $fav['banner_image'] : ($fav['about_image_primary'] ?? ''), '/assets/images/placeholders/service.jpg');
                $preview = $GLOBALS["app"]->get(Company::class)->getPreviewLink(null, $fav['subdomain']);
                ?>
                <div class="fav-card" id="fav-card-<?= $fav['id']; ?>">
                    <div class="fav-img-wrapper">
                        <img src="<?= htmlspecialchars($img); ?>" class="fav-img" alt="<?= htmlspecialchars($fav['name']); ?>">
                        <div class="fav-overlay"></div>
                    </div>
                    <div class="fav-body">
                        <div class="fav-title"><?= htmlspecialchars($fav['name']); ?></div>
                        <div class="fav-loc">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($fav['city'] ?? 'Slovensko'); ?>
                        </div>

                        <div class="fav-actions mt-3 d-flex flex-column gap-2">
                            <a href="<?= $preview; ?>" class="fav-btn fav-btn-book w-100 btn btn-primary fw-bold" >
                                <i class="fas fa-calendar-check me-2"></i> Rezervovať
                            </a>
                            <button type="button" class="fav-btn fav-btn-remove btn-remove-fav w-100 btn btn-light text-danger fw-bold" data-id="<?= $fav['id']; ?>"
                                title="Odstrániť z obľúbených" style=" font-size: 0.8rem;">
                                <i class="fas fa-trash-alt me-1"></i> Odstrániť
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>