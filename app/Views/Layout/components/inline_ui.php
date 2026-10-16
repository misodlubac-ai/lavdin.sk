<?php

/**
 * View: Layout/components/inline_ui
 * Inline Front-End Admin Editor Toolbar
 *
 * Architectural Role:
 * Inline editing toolbar providing quick edit shortcuts when a salon admin views their own public page while logged in.
 *
 * Layout Mode:
 * Layout component partial included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_admin_on_own_page  Whether user is viewing their own business storefront
 */
 if (isset($is_admin_on_own_page) && $is_admin_on_own_page): ?>
<!-- Advanced Inline Customization UI -->

<?php $is_superadmin = isset($role) && $role === 'superadmin'; ?>
<div class="admin-live-editor shadow-lg d-flex flex-row align-items-center gap-2 gap-md-4">
    <div class="admin-live-brand d-none d-md-flex align-items-center gap-2">
        <i class="fas fa-magic"></i> Live Editor
    </div>
    <div class="toolbox-actions d-flex flex-row justify-content-between justify-content-md-start gap-2 w-100 w-md-auto">
        <a href="/admin/index" class="toolbox-btn" id="backToAdminBtn" title="Návrat do Administrácie"
            style="text-decoration:none;">
            <i class="fas fa-arrow-left"></i> <span class="d-none d-md-inline">Späť</span>
        </a>
        <button type="button" class="toolbox-btn" id="bannerUploadBtn" title="Zmeniť Hero pozadie">
            <i class="fas fa-image"></i> <span>Zmeniť Pozadie</span>
        </button>
        <div style="position: relative;">
            <button type="button" class="toolbox-btn" id="settingsBtn" title="Rýchle nastavenia">
                <i class="fas fa-cog"></i> <span>Nastavenia</span>
            </button>
            <div class="quick-settings-menu" id="quickSettingsMenu">
                <div class="quick-settings-header">Rýchle Nastavenia</div>
                <?php foreach (get_settings_categories() as $cat):
                    $url = $cat['url'] . (isset($company_id) && $is_superadmin ? '&company_id=' . (int) $company_id : '');
                    ?>
                <a href="<?= e($url); ?>" class="quick-settings-item">
                    <i class="<?= e($cat['icon']); ?>"></i>
                    <span><?= e($cat['title']); ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="inline-save-bar" id="inlineEditBar"
    data-company-id="<?= e((string) ($company['id'] ?? $company_id ?? 0)); ?>">
    <div class="d-flex flex-column flex-md-row align-items-center justify-content-between w-100 gap-3">
        <div class="d-flex align-items-center text-center text-md-start flex-column flex-md-row gap-2 gap-md-3">
            <div class="bg-primary bg-opacity-10 p-2 rounded-circle d-none d-md-flex">
                <i class="fas fa-save text-primary fs-5"></i>
            </div>
            <div>
                <h6 class="mb-0 fw-bold">Neuložené textové zmeny</h6>
                <p class="text-muted mb-0 small" style="opacity: 0.8;">Chcete aplikovať zmeny?</p>
            </div>
        </div>
        <div class="d-flex flex-row gap-2 justify-content-center w-100 w-md-auto">
            <button type="button" class="btn btn-light btn-sm px-3 flex-grow-1 flex-md-grow-0"
                id="cancelInlineChangesBtn">Zahodiť</button>
            <button type="button" class="btn btn-primary btn-sm px-4 fw-bold flex-grow-1 flex-md-grow-0"
                id="saveInlineChangesBtn">
                Uložiť a Publikovať
            </button>
        </div>
    </div>
</div>

<!-- Hidden file input for all image uploads -->
<input type="file" id="adminImageFileInput" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;">


<?php endif; ?>