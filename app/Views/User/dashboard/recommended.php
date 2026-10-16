<?php

/**
 * View: User/dashboard/recommended
 * User Dashboard Recommended Services Widget
 *
 * Architectural Role:
 * Personalized recommendation carousel presenting service suggestions based on user visit frequency.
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
 * @var array          $recommendations       Suggested services and promotions
 */
?>
<!-- ── RECOMMENDED FOR YOU (DISCOVERY) ──────────────────── -->
<?php

use App\Models\Media;
use App\Models\Company;

if (!empty($recommended_companies)): ?>
    <div class="dash-card mb-4 reveal-up"
        style="transition-delay:0.12s; overflow:visible; background: linear-gradient(to right, rgba(37, 99, 235, 0.03), transparent);">
        <div class="p-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div
                    style="width:40px;height:40px;background:rgba(59,130,246,0.1);color:#3b82f6;display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-magic"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0" style="color:var(--dash-text)">Odporúčame pre vás</h4>
                    <p class="mb-0 small" style="color:var(--dash-text-muted)">Nové salóny, ktoré by sa vám
                        mohli páčiť</p>
                </div>
            </div>
            <a href="/katalog" class="ql-btn ql-btn-primary" style="font-size:0.8rem;">
                <i class="fas fa-search"></i> Preskúmať viac
            </a>
        </div>
        <div class="p-4">
            <div class="pinned-grid">
                <?php foreach ($recommended_companies as $i => $rec):
                    $img = Media::getUrl($rec['thumb'] ?? null);
                    $preview = $GLOBALS["app"]->get(Company::class)->getPreviewLink(null, $rec['subdomain']);
                    ?>
                    <div class="glass-card reveal-up" style="transition-delay: <?= $i * 0.05 + 0.15; ?>s">
                        <div class="pinned-img-wrap">
                            <?php if ($img): ?>
                                <img src="<?= htmlspecialchars($img); ?>" class="pinned-img" alt="">
                            <?php else: ?>
                                <div class="pinned-img-placeholder"><i class="fas fa-store"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="pinned-body">
                            <div class="pinned-name"><?= htmlspecialchars($rec['name']); ?></div>
                            <div class="pinned-city"><i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($rec['city'] ?? 'Slovensko'); ?></div>
                            <a href="<?= htmlspecialchars($preview); ?>" target="_blank"
                                class="btn btn-outline-custom w-100 mt-2">
                                Zobraziť ponuku
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>