<?php


/**
 * View: Layout/tenant/components/custom_sections
 * Tenant Storefront Custom Content Blocks
 *
 * Architectural Role:
 * Dynamic custom HTML and rich-text content sections configured by tenant admins in settings.
 *
 * Layout Mode:
 * Tenant component partial.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Tenant\TenantIndexController::index().
 *
 * Layout & Partial Dependencies:
 * - Theme Master: app/Views/Layout/tenant/theme_master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $custom_sections       List of published custom content blocks
 * @var array          $company_custom_sections Context variable
 */

if (empty($company_custom_sections) && empty($is_admin_on_own_page)) {
    return;
}
?>

<?php if (!empty($company_custom_sections)): ?>
<?php foreach ($company_custom_sections as $section):
    if (!$section['is_active']) {
        continue;
    }
    ?>
<div class="pm-card reveal-up mb-4 p-4 p-lg-5 position-relative" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden;">
    <?php if (!empty($is_admin_on_own_page)): ?>
    <div class="position-absolute" style="top: 15px; right: 15px; z-index: 10;">
        <button class="btn btn-sm btn-light text-danger js-live-delete-custom-section shadow-sm" data-cs-id="<?= $section['id'] ?>" title="Vymazať sekciu" style="padding: 0.35rem 0.65rem; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px;">
            <i class="fas fa-trash-alt"></i>
        </button>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($section['title'])): ?>
    <div class="d-flex align-items-center mb-4 pb-3" style="border-bottom: 1px solid #e5e7eb;">
        <div class="rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #eff6ff; color: #0d6efd; flex-shrink: 0; border-radius: 12px;">
            <i class="fas fa-info-circle text-primary" style="font-size: 1.25rem; color: #0d6efd !important;"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; font-size: 1.35rem; color: #111827; letter-spacing: -0.02em;" <?= !empty($is_admin_on_own_page) ? 'contenteditable="true" data-editable-cs-field="title" data-cs-id="'.$section['id'].'"' : '' ?>><?= e($section['title']) ?></h4>
        </div>
    </div>
    <?php else: ?>
    <div class="d-flex align-items-center mb-4">
        <div class="rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #eff6ff; color: #0d6efd; flex-shrink: 0; border-radius: 12px;">
            <i class="fas fa-info-circle text-primary" style="font-size: 1.25rem; color: #0d6efd !important;"></i>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="pm-content px-1" style="font-family: 'Inter', sans-serif; line-height: 1.7; font-size: 0.95rem; white-space: pre-wrap; color: #4b5563;" <?= !empty($is_admin_on_own_page) ? 'contenteditable="true" data-editable-cs-field="content" data-cs-id="'.$section['id'].'"' : '' ?>>
        <?= e($section['content']) ?>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- Admin Controls for Custom Sections -->
<?php if (!empty($is_admin_on_own_page)): ?>
    <?php if (empty($company_custom_sections)): ?>
        <div role="button" tabindex="0" class="pm-card reveal-up mb-4 text-center p-5 position-relative admin-placeholder-card text-decoration-none js-live-add-custom-section" style="background: #ffffff; border: 2px dashed #cbd5e1; border-radius: 16px; cursor: pointer;">
            <div class="d-flex justify-content-center align-items-center rounded-circle mx-auto mb-3" style="width: 60px; height: 60px; background: #eff6ff; color: #0d6efd;">
                <i class="fas fa-plus fa-2x"></i>
            </div>
            <h5 class="fw-bold mb-2" style="font-family: 'Outfit', sans-serif; color: #111827;">Pridať vlastnú sekciu</h5>
            <p class="text-muted small mb-0" style="color: #64748b;">Zatiaľ nemáte vytvorené žiadne vlastné sekcie. Kliknite sem pre ich pridanie (napr. cenník, inštrukcie k prevádzke).</p>
        </div>
    <?php else: ?>
        <div class="text-center mt-3 mb-5 reveal-up">
            <button type="button" class="btn-lnd-outline btn px-4 py-2 js-live-add-custom-section" style="border-radius: 8px !important; font-weight: 600;">
                <i class="fas fa-plus me-2"></i> Pridať ďalšiu sekciu
            </button>
        </div>
    <?php endif; ?>
<?php endif; ?>
