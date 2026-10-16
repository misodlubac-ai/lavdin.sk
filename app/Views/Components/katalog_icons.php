<?php

/**
 * View: Components/katalog_icons
 * Marketplace Category Icons Carousel
 *
 * Architectural Role:
 * Interactive visual category icon strip for public directory search
 * allowing one-click filtering by service category (hair, nails, massage, barber, etc.).
 *
 * Layout Mode:
 * Partial component included in marketplace and discovery pages.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\CatalogController via View::render().
 *
 * Layout & Partial Dependencies:
 * - Parent Template: app/Views/Public/ECommerce/katalog.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $categories            List of marketplace categories with icon and slug data
 */
?>
<!-- Row 3: Category Icons -->
<div style="margin: 0 auto; position: relative;">
    <button type="button"
        class="d-none d-md-flex btn bg-body shadow-sm rounded-circle align-items-center justify-content-center border position-absolute"
        style="width: 36px; height: 36px; z-index: 2; top: 35px; left: -45px; transform: translateY(-50%);" id="catScrollLeftBtn">
        <i class="fas fa-chevron-left text-muted" style="font-size: 0.9rem;"></i>
    </button>
    <button type="button"
        class="d-none d-md-flex btn bg-body shadow-sm rounded-circle align-items-center justify-content-center border position-absolute"
        style="width: 36px; height: 36px; z-index: 2; top: 35px; right: -45px; transform: translateY(-50%);" id="catScrollRightBtn">
        <i class="fas fa-chevron-right text-muted" style="font-size: 0.9rem;"></i>
    </button>

    <div class="d-flex justify-content-start gap-3 mt-2 overflow-auto pb-2 px-2 flex-nowrap katalog-scroll-visible"
        id="categoryScrollContainer" style="scroll-behavior: smooth;">
        <label class="text-center text-decoration-none flex-shrink-0 cursor-pointer" style="min-width: 70px;">
            <input type="radio" name="cat_radio" value="all" class="d-none auto-submit-input"
                <?= (($cat ?? '') === 'any' || empty($cat)) ? 'checked' : '' ?>>
            <?php if (($cat ?? '') === 'any' || empty($cat)): ?>
            <span class="bg-primary bg-opacity-10 rounded-2 d-flex align-items-center justify-content-center mb-2 mx-auto"
                style="width: 48px; height: 48px;">
                <i class="fas fa-th-large fs-4 text-primary"></i>
            </span>
            <span class="fs-xs fw-bold text-primary">Všetko</span>
            <?php else: ?>
            <span class="bg-body border rounded-2 shadow-sm d-flex align-items-center justify-content-center mb-2 mx-auto"
                style="width: 48px; height: 48px;">
                <i class="fas fa-th-large fs-4 text-muted"></i>
            </span>
            <span class="fs-xs fw-medium text-muted" style="font-size: 0.85rem;">Všetko</span>
            <?php endif; ?>
        </label>
        <?php
                $cat_icons = [
                    'Auto a doprava' => 'fa-car',
                    'Dom, stavba, remeslá a záhrada' => 'fa-home',
                    'Lekári a zdravotná starostlivosť' => 'fa-user-md',
                    'Osobná starostlivosť, zdravie a pohyb' => 'fa-spa',
                    'Podujatia, gastro a voľný čas' => 'fa-glass-cheers',
                    'Právo, financie a odborné služby' => 'fa-briefcase',
                    'Technológie, médiá a tvorivé služby' => 'fa-laptop-code',
                    'Úrady a verejné inštitúcie' => 'fa-university',
                    'Vzdelávanie a rozvoj' => 'fa-graduation-cap',
                    'Zvieratá' => 'fa-paw'
                ];
                foreach (($all_categories ?? []) as $ac):
                    $icon = $cat_icons[$ac['category']] ?? 'fa-cube';
                    $isActive = (($cat ?? false) === $ac['category']);
                    ?>
        <label class="text-center text-decoration-none flex-shrink-0 cursor-pointer" style="min-width: 70px;">
            <input type="radio" name="cat_radio" value="<?= htmlspecialchars($ac['category']); ?>"
                class="d-none auto-submit-input" <?= $isActive ? 'checked' : '' ?>>
            <?php if ($isActive): ?>
            <span class="bg-primary bg-opacity-10 rounded-2 d-flex align-items-center justify-content-center mb-2 mx-auto"
                style="width: 48px; height: 48px;">
                <i class="fas <?= $icon ?> fs-4 text-primary"></i>
            </span>
            <span class="fs-xs fw-bold text-primary"><?= htmlspecialchars($ac['category']); ?></span>
            <?php else: ?>
            <span class="bg-body border rounded-2 shadow-sm d-flex align-items-center justify-content-center mb-2 mx-auto"
                style="width: 48px; height: 48px;">
                <i class="fas <?= $icon ?> fs-4 text-muted"></i>
            </span>
            <span class="fs-xs fw-medium text-muted"
                style="font-size: 0.85rem;"><?= htmlspecialchars($ac['category']); ?></span>
            <?php endif; ?>
        </label>
        <?php endforeach; ?>
    </div>
</div>