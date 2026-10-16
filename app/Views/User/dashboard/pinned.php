<?php

/**
 * View: User/dashboard/pinned
 * User Dashboard Pinned Favorites Widget
 *
 * Architectural Role:
 * Pinned shortcut carousel of frequently visited salons and preferred service providers.
 *
 * Layout Mode:
 * Partial sub-template included in User/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/User/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $pinned_companies      List of pinned favorite salon profiles
 */
?>
<!-- ── PINNED COMPANIES ──────────────────────────────────────── -->
<div class="dash-card mb-4 reveal-up" style="transition-delay:0.08s; overflow:visible;">
    <div class="p-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div
                style="width:40px;height:40px;background:rgba(244,63,94,0.1);color:#f43f5e;display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-thumbtack"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0" style="color:var(--dash-text)">Pripnuté salóny</h4>
                <p class="mb-0 small" style="color:var(--dash-text-muted)">Vaše obľúbené miesta pre rýchle
                    rezervácie</p>
            </div>
        </div>
        <a href="/user/favorites" class="ql-btn ql-btn-light" style="font-size:0.8rem;">
            <i class="fas fa-th"></i> Zobraziť všetky
        </a>
    </div>
    <div class="p-4">
        <?php

use App\Models\Media;
        use App\Models\Company;

        if (empty($pinned_companies)): ?>
            <div class="text-center py-4">
                <div
                    style="width:56px;height:56px;background:rgba(244,63,94,0.07);color:#f43f5e;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:1.5rem;">
                    <i class="fas fa-heart-broken"></i>
                </div>
                <p class="text-muted small fw-semibold mb-3">Žiadne pripnuté miesta. Nájdite si to svoje v katalógu!
                </p>
                <a href="/katalog" class="btn btn-premium" style="font-size:0.83rem;"><i class="fas fa-compass me-1"></i>
                    Objavovať katalóg</a>
            </div>
        <?php else: ?>
            <div class="pinned-grid" id="pinnedGrid">
                <?php foreach ($pinned_companies as $i => $pin):
                    $img = Media::getUrl($pin['thumb'] ?? null);
                    $preview = $GLOBALS["app"]->get(Company::class)->getPreviewLink(null, $pin['subdomain']);
                    ?>
                    <div class="glass-card reveal-up" id="pin-<?= $pin['id']; ?>"
                        style="transition-delay: <?= $i * 0.05 + 0.1; ?>s" data-company-id="<?= $pin['id']; ?>">
                        <div class="pinned-img-wrap">
                            <?php if ($img): ?>
                                <img src="<?= htmlspecialchars($img); ?>" class="pinned-img" alt="">
                            <?php else: ?>
                                <div class="pinned-img-placeholder"><i class="fas fa-store"></i></div>
                            <?php endif; ?>
                            <button type="button" class="pin-toggle-btn" data-company-id="<?= $pin['id']; ?>" title="Odopnúť"
                                aria-label="Odopnúť">
                                <i class="fas fa-thumbtack"></i>
                            </button>
                        </div>
                        <div class="pinned-body">
                            <div class="pinned-name"><?= htmlspecialchars($pin['name']); ?></div>
                            <div class="pinned-city"><i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($pin['city'] ?? 'Slovensko'); ?></div>
                            <a href="<?= htmlspecialchars($preview); ?>" target="_blank" class="btn btn-premium w-100 mt-2">
                                Rezervovať
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>