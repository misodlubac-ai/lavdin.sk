<?php

/**
 * View: Admin/offerings
 * Promotional Offers & Special Deals
 *
 * Architectural Role:
 * Seasonal discount offers and promotional pricing builder allowing salons to advertise temporary flash deals.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminOfferingsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $offerings             Active and upcoming promotional deals
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('IN_LAVDIN')) {
    exit;
} ?>
<?php
define('SETTINGS_MODULE_LOADED', true);
$active_tab = $_GET['tab'] ?? ($active_tab ?? 'services');
?>

<div class="container-fluid py-4 pb-0">
    <div class="d-flex mb-4 gap-2">
        <a href="?tab=services" class="btn <?= $active_tab === 'services' ? 'btn-primary' : 'btn-outline-secondary ' ?>">
            <i class="fas fa-bell-concierge me-2"></i>Moje Služby
        </a>
        <?php if ($has_products ?? false): ?>
        <a href="?tab=products" class="btn <?= $active_tab === 'products' ? 'btn-primary' : 'btn-outline-secondary ' ?>">
            <i class="fas fa-box-open me-2"></i>Moje Produkty
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="offerings-content-wrapper tab-content">
    <?php if ($active_tab === 'services'): ?>
        <?php
        // We override active_view for the services partial so it displays correctly
        $active_view = 'services';
        ?>
        <div class="container-fluid">
            <form id="mainSettingsForm" action="/admin/offerings" method="POST" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token(); ?>">
                <input type="hidden" name="update_settings" value="1">
                <?php include __DIR__ . '/settings_modules/services.php'; ?>
            </form>
        </div>
    <?php elseif ($active_tab === 'products' && ($has_products ?? false)): ?>
        <?php include __DIR__ . '/products.php'; ?>
    <?php endif; ?>
</div>

<style>
/* Reset .tab-pane styling from services.php when used standalone */
#v-pills-services.tab-pane {
    display: block !important;
    opacity: 1 !important;
}
.settings-module-header {
    border-bottom: 1px solid var(--border-color);
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}
</style>

