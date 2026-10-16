<?php



/**
 * View: Modals/global_modals
 * Central Global Modals Master Include
 *
 * Architectural Role:
 * Master modal orchestrator included at the base of Layout/master.php loading essential global dialogs for all user sessions.
 *
 * Layout Mode:
 * Modal orchestrator included in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Modals: app/Views/Modals/global/cookie_consent.php
 * - Modals: app/Views/Modals/global/global_cropper.php
 * - Modals: app/Views/Modals/global/auth_modals.php
 * - Modals: app/Views/Modals/global/wip_modal.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_logged_in          Authentication state flag
 * @var string         $current_csrf_token    CSRF protection token
 * @var bool           $is_tenant_page        ;
 * @var bool           $is_landing_page       ;
 * @var bool           $is_booking_page       ;
 * @var string         $extra_footer          ;
 * @var array          $manual_pages          ;
 * @var string         $current_page          ;
 */

$role ??= null; ?>
<div id="lavdin-fragments">
    <div id="nav-backdrop" class="nav-mask"></div>

    <?php

    /**
     * Global fragments required for both standard and AJAX requests.
     * Includes modals, core scripts, and search engines.
     */

    $modalsToLoad = [
        [
            'name' => 'Work In Proggress',
            'path' => __DIR__ . '/global/wip_modal.php',
            'condition' => true,
        ],
        [
            'name' => 'Search engine',
            'path' => __DIR__ . '/global/search_engine.php',
            'condition' => true,
        ],
        [
            'name' => 'Manual',
            'path' => __DIR__ . '/global/manual.php',
            'condition' => !empty($role) && ($role === 'company_admin' || $role === 'superadmin'),
        ],
        [
            'name' => 'Manual Modal',
            'path' => __DIR__ . '/global/manual_modal.php',
            'condition' => !empty($role) && ($role === 'company_admin' || $role === 'superadmin'),
        ],
        [
            'name' => 'Booking restore',
            'path' => __DIR__ . '/global/booking_restore.php',
            'condition' => $is_booking_page ?? false,
        ],
        [
            'name' => 'Summary drawer',
            'path' => __DIR__ . '/global/summary_drawer.php',
            'condition' => $is_booking_page ?? false,
        ],
        [
            'name' => 'Bulk delete',
            'path' => __DIR__ . '/global/bulk_delete.php',
            'condition' => $is_users_manager_page ?? false,
        ],
        [
            'name' => 'User drawer',
            'path' => __DIR__ . '/global/User_drawer.php',
            'condition' => $is_users_manager_page ?? false,
        ],
        [
            'name' => 'Auth modals',
            'path' => __DIR__ . '/global/auth_modals.php',
            'condition' => !$is_logged_in,
        ],
        [
            'name' => 'Cookie consent',
            'path' => __DIR__ . '/global/cookie_consent.php',
            'condition' => true,
        ],
        [
            'name' => 'Global cropper',
            'path' => __DIR__ . '/global/global_cropper.php',
            'condition' => !empty($is_logged_in),
        ],
        [
            'name' => 'Admin dashboard modals',
            'path' => __DIR__ . '/global/Admin_dashboard_modals.php',
            'condition' => in_array($role, ['company_admin', 'superadmin', 'employee']),
        ],
        [
            'name' => 'Admin reservation modals',
            'path' => __DIR__ . '/global/Admin_reservation_modals.php',
            'condition' => in_array($current_page ?? '', ['reservations']) && in_array($role, ['company_admin', 'superadmin', 'employee']),
        ],
        [
            'name' => 'User dashboard modals',
            'path' => __DIR__ . '/global/User_dashboard_modals.php',
            'condition' => $role === 'user',
        ],
        [
            'name' => 'Security alerts',
            'path' => __DIR__ . '/global/security_alerts_modal.php',
            'condition' => !empty($is_logged_in),
        ],
        [
            'name' => 'Review modal',
            'path' => __DIR__ . '/global/review_modal.php',
            'condition' => (!empty($is_tenant_page) || ($current_page ?? '') === 'katalog_profile'),
        ],
        [
            'name' => 'Company event',
            'path' => __DIR__ . '/global/company_event.php',
            'condition' => $is_tenant_page ?? false,
        ],
        [
            'name' => 'Theme fragments',
            'path' => dirname(__DIR__, 2) . '/Controllers/Layout/Tenant/theme_fragments.php',
            'condition' => $is_tenant_page ?? false,
        ],
        [
            'name' => 'Upgrade tier modal',
            'path' => __DIR__ . '/global/upgrade_modal.php',
            'condition' => in_array($role, ['company_admin', 'superadmin', 'employee']),
        ],
        [
            'name' => 'Community rules',
            'path' => __DIR__ . '/global/community_rules_modal.php',
            'condition' => !empty($is_logged_in),
        ],
        [
            'name' => 'Report Content',
            'path' => __DIR__ . '/global/report_modal.php',
            'condition' => true,
        ]
    ];

foreach ($modalsToLoad as $modal) {
    if ($modal['condition']) {
        if (is_readable($modal['path'])) {
            require_once $modal['path'];
        } elseif (defined('APP_DEBUG') && APP_DEBUG) {
            error_log("global_modals.php: {$modal['name']} missing at {$modal['path']}");
        }
    }
}

if ($is_superadmin_users_page ?? false): ?>
    <!-- Toast -->
    <div class="um-toast" id="umToast">
        <i class="fas fa-check-circle"></i>
        <span id="toastText"></span>
    </div>
    <?php endif;

echo $extra_footer ?? '';

// Global Tutorial / Help Trigger
$tutorial_pages = ['index', 'fast-setup', 'reservations', 'settings', 'reviews', 'book-manual'];

if (in_array($current_page ?? '', $tutorial_pages) && !empty($role) && in_array($role, ['company_admin'])): ?>
    <!-- Tutorial / Help Trigger (Floating Bottom Right) -->
    <div class="help-trigger-wrapper d-none d-lg-block"
        style="position: fixed; bottom: 30px; right: 30px; z-index: 1080;">
        <button type="button" class="btn tutorial-trigger shadow-lg" id="startLavdinTutorialBtn"
            style="width: 48px; height: 48px; padding: 0; display: flex; align-items: center; justify-content: center; background: #2563eb !important; color: white !important; border: none !important;  transition: transform 0.2s; cursor: pointer;">
            <i class="fas fa-question" style="font-size: 1.5rem;"></i>
        </button>
    </div>
<?php elseif (in_array($current_page ?? '', $tutorial_pages) && !empty($role) && $role === 'user'): ?>
    <!-- User Tutorial / Help Trigger (Floating Bottom Right) -->
    <div class="help-trigger-wrapper d-none d-lg-block"
        style="position: fixed; bottom: 30px; right: 30px; z-index: 1080;">
        <button type="button" class="btn tutorial-trigger shadow-lg btnStartTourManual"
            style="width: 48px; height: 48px; border-radius: 50%; padding: 0; display: flex; align-items: center; justify-content: center; background: #2563eb !important; color: white !important; border: none !important;  transition: transform 0.2s; cursor: pointer;">
            <i class="fas fa-question" style="font-size: 1.5rem;"></i>
        </button>
    </div>
<?php endif; ?>
</div>