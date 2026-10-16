<?php

/**
 * View: Layout/tenant/theme_master
 * Tenant White-Label Theme Master Layout
 *
 * Architectural Role:
 * Dynamic theme layout shell for tenant websites supporting customizable color schemes, typography, and section order.
 *
 * Layout Mode:
 * Tenant theme layout shell.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Tenant\TenantIndexController::index().
 *
 * Layout & Partial Dependencies:
 * - Sub-components: app/Views/Layout/tenant/components/hero.php
 * - Sub-components: app/Views/Layout/tenant/components/services.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant company profile and theme configuration
 * @var array|null     $theme                 Active theme settings and styling palette
 */
if (!defined('IN_LAVDIN')) {
    exit;
}

// active_theme is injected by Routing.php. We default to unified if not set.
$active_theme ??= 'unified';
$company_id_val = (int) ($company_id ?? ($company['id'] ?? 0));
$has_booking = function_exists('company_has_module') ? company_has_module($company_id_val, 'booking') : true;
require_once __DIR__ . '/components/hero.php';
?>

<section class="tenant-page-section" style="background: var(--pm-bg, #f8fafc); padding: 48px 0 96px;">
    <div class="container">

        <!-- Flash messages -->
        <?php if (isset($_SESSION['flash_success']) || isset($_SESSION['flash_error'])): ?>
        <div class="row mb-4">
            <div class="col">
                <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="alert py-3 alert-dismissible fade show" role="alert"
                    style="background: #ecfdf5; border: 1px solid #a7f3d0 !important; color: #065f46; border-radius: 12px;">
                    <i class="fas fa-check-circle me-2 text-success"></i>
                    <?= $_SESSION['flash_success'];
                    unset($_SESSION['flash_success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="alert py-3 alert-dismissible fade show" role="alert"
                    style="background: #fef2f2; border: 1px solid #fecaca !important; color: #991b1b; border-radius: 12px;">
                    <i class="fas fa-exclamation-circle me-2 text-danger"></i>
                    <?= $_SESSION['flash_error'];
                    unset($_SESSION['flash_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="pm-stats reveal-up mb-5" style="margin-top:-30px;position:relative;z-index:10;">
            <div class="pm-stat">
                <div class="pm-stat-val">
                    <?php
                    /**
                     * @var int $reservation_count
                     * @var int $employee_count
                     * @var int $satisfaction_pct
                     * @var array $company
                     */
                    echo ($reservation_count ?? 0) > 999
                    ? number_format(($reservation_count ?? 0) / 1000, 1) . 'k'
                    : number_format($reservation_count ?? 0); ?>+
                </div>
                <div class="pm-stat-lbl">Rezervácií</div>
            </div>
            <div class="pm-stat">
                <div class="pm-stat-val"><?= $employee_count ?? 0; ?>
                </div>
                <div class="pm-stat-lbl">Odborníkov</div>
            </div>
            <div class="pm-stat">
                <div class="pm-stat-val">
                    <?= ($satisfaction_pct ?? 0) > 0 ? ($satisfaction_pct ?? 0) . '%' : 'N/A'; ?>
                </div>
                <div class="pm-stat-lbl">Spokojnosť</div>
            </div>
            <div class="pm-stat">
                <div class="pm-stat-val" style="font-size:1.3rem;"><i class="fas fa-star" style="color: #f59e0b;"></i>
                    <?= ($total_reviews ?? 0) > 0 ? number_format(floatval($company['hero_rating'] ?? 0), 1) : 'Nový'; ?>
                </div>
                <div class="pm-stat-lbl">Hodnotenie</div>
            </div>
        </div>
        <div class="row gx-lg-5 flex-lg-row-reverse">

            <!-- PERSISTENT SIDEBAR (col-lg-4) -->
            <?php require_once __DIR__ . '/components/sidebar.php'; ?>

            <!-- MAIN CONTENT AREA (col-lg-8) -->
            <div class="col-lg-8">
                <?php if ($active_theme === 'compact'): ?>
                <!-- TABS NAVIGATION -->
                <div class="mb-4 w-100 overflow-hidden">
                    <ul class="nav nav-pills tenant-profile-tabs" id="profileTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-overview" data-bs-toggle="tab"
                                data-bs-target="#content-overview" type="button" role="tab">Prehľad</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-services" data-bs-toggle="tab"
                                data-bs-target="#content-services" type="button" role="tab">Služby</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-reviews" data-bs-toggle="tab"
                                data-bs-target="#content-reviews" type="button" role="tab">Recenzie</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-about" data-bs-toggle="tab" data-bs-target="#content-about"
                                type="button" role="tab">O nás</button>
                        </li>
                    </ul>
                </div>

                <style>
                .tenant-profile-tabs {
                    gap: 6px;
                    display: flex;
                    flex-wrap: nowrap;
                    overflow-x: auto;
                    -ms-overflow-style: none;
                    scrollbar-width: none;
                    padding: 6px;
                    background: #ffffff;
                    border: 1px solid #e5e7eb;
                    border-radius: 12px;
                    width: fit-content;
                    max-width: 100%;
                    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
                }

                .tenant-profile-tabs::-webkit-scrollbar {
                    display: none;
                }

                .tenant-profile-tabs .nav-item {
                    flex: 0 0 auto;
                }

                .tenant-profile-tabs .nav-link {
                    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
                    border: none;
                    border-radius: 8px;
                    padding: 9px 22px;
                    font-weight: 600;
                    font-size: 0.95rem;
                    background: transparent;
                    color: #4b5563 !important;
                    white-space: nowrap;
                    display: block;
                }

                .tenant-profile-tabs .nav-link:hover:not(.active) {
                    color: #0d6efd !important;
                   ;
                }

                .tenant-profile-tabs .nav-link.active {
                    background: #0d6efd !important;
                    color: #ffffff !important;
                    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
                    font-weight: 600;
                }

                /* Component spacing since removing d-flex flex-column gap-5 */
                .tab-pane > *:not(:last-child),
                .unified-layout-wrapper > *:not(:last-child) {
                    margin-bottom: 2.5rem !important;
                }
                </style>

                <div class="tab-content" id="profileTabsContent">

                    <!-- PREHĽAD -->
                    <div class="tab-pane fade show active" id="content-overview" role="tabpanel">
                        <?php require_once __DIR__ . '/components/about_story.php'; ?>
                        <?php require_once __DIR__ . '/components/products.php'; ?>
                        <?php require_once __DIR__ . '/components/custom_sections.php'; ?>
                        <?php require_once __DIR__ . '/components/gallery.php'; ?>

                        <?php if (empty($company['products']) && empty($company_custom_sections) && empty($gallery_images) && empty($company['about_text']) && !($is_admin_on_own_page ?? false)): ?>
                        <div class="pm-card text-center p-5 reveal-up"
                            style="border: 1px dashed #cbd5e1; background: #ffffff; border-radius: 16px;">
                            <i class="fas fa-info-circle fa-2x mb-3 text-primary"></i>
                            <h5 class="fw-bold" style="color: #111827;">Prehľad sa pripravuje</h5>
                            <p class="mb-0 text-muted">Tento profil zatiaľ neobsahuje podrobnejší prehľad.</p>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- SLUŽBY -->
                    <div class="tab-pane fade" id="content-services" role="tabpanel">
                        <?php require_once __DIR__ . '/components/services.php'; ?>
                        <?php require_once __DIR__ . '/components/knowledges.php'; ?>
                    </div>

                    <!-- RECENZIE -->
                    <div class="tab-pane fade" id="content-reviews" role="tabpanel">
                        <?php require_once __DIR__ . '/components/reviews.php'; ?>
                    </div>

                    <!-- O NÁS -->
                    <div class="tab-pane fade" id="content-about" role="tabpanel">
                        <?php
                        if (!empty($employees_list)) {
                            require_once __DIR__ . '/components/team.php';
                        } else {
                            echo '<div class="text-center p-5  rounded-4 border border-light-subtle"><i class="fas fa-users fa-3x mb-3 text-muted opacity-50"></i><p class="text-muted mb-0">Náš tím sa pripravuje.</p></div>';
                        }
?>
                    </div>

                </div>

                <?php else: ?>
                <!-- UNIFIED SINGLE PAGE LAYOUT -->
                <div class="unified-layout-wrapper">
                    <?php require_once __DIR__ . '/components/about_story.php'; ?>
                    <?php require_once __DIR__ . '/components/services.php'; ?>
                    <?php require_once __DIR__ . '/components/knowledges.php'; ?>
                    <?php require_once __DIR__ . '/components/products.php'; ?>
                    <?php require_once __DIR__ . '/components/custom_sections.php'; ?>
                    <?php
                    if (!empty($employees_list)) {
                        require_once __DIR__ . '/components/team.php';
                    }
                    ?>
                    <?php require_once __DIR__ . '/components/gallery.php'; ?>
                    <?php require_once __DIR__ . '/components/reviews.php'; ?>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</section>