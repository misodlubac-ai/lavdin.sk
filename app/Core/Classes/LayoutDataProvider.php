<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\JsLoader;
use App\Core\Classes\RequestContext;
use App\Core\Classes\SessionContext;
use App\Models\Media;
use Throwable;

use function in_array;
use function sprintf;

/**
 * Injects session flags, entity attributes, body classes, and global asset dependencies
 * into the layout view payload.
 */
class LayoutDataProvider
{
    /**
     * Injects global data required by the main layout templates.
     *
     * @param array &$data View data array
     */
    public static function injectGlobals(array &$data): void
    {
        $data['theme'] = null;

        self::injectSessionData($data);
        self::injectGlobalFlags($data);
        self::injectUserAvatar($data);
        self::injectCompanyData($data);

        self::injectMainLayoutVariables($data);
        self::injectBodyClasses($data);
        self::injectHeadVariables($data);
        self::injectAjaxVariables($data);
        self::injectFooterVisibility($data);
        self::injectLayoutScripts($data);
    }

    /**
     * Injects authenticated user session metadata and role flags into the view data array.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectSessionData(array &$data): void
    {
        $sessionContext = $GLOBALS['app']->get(SessionContext::class);
        $data['is_logged_in'] ??= $sessionContext->isLoggedIn;
        $data['role'] ??= $sessionContext->role;
        $data['user_id'] ??= $sessionContext->userId;
        $data['user_role'] ??= $sessionContext->role ?? '';
        $data['is_superadmin'] ??= $sessionContext->isSuperadmin;
        $data['is_superadmin_real'] ??= !empty($data['is_superadmin']) || !empty($_SESSION['original_superadmin_id']) || !empty($_SESSION['impersonator_id']);
        $data['is_c_admin'] ??= $sessionContext->isCAdmin;
        $data['is_client'] ??= $sessionContext->isClient;
        $data['is_employee'] ??= $sessionContext->isEmployee;
        $data['is_admin'] ??= $sessionContext->isAdmin;
        $data['is_impersonating'] ??= $sessionContext->isImpersonating;
        $data['is_unimpersonated_superadmin'] ??= $sessionContext->isUnimpersonatedSuperadmin;
    }

    /**
     * Propagates request routing and device context flags into view data and $GLOBALS.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectGlobalFlags(array &$data): void
    {
        $globalsToInject = [
            'is_ajax', 'is_landing_page', 'is_root_index', 'is_katalog_page',
            'is_tenant_page', 'is_forum_page', 'is_booking_page', 'is_chat_page',
            'is_profile_page', 'is_register_page', 'is_login_page',
            'is_superadmin_page', 'is_admin_page', 'is_gdpr_page', 'is_service_detail_page',
            'is_google_campaign', 'is_b2blanding_page'
        ];

        foreach ($globalsToInject as $key) {
            $data[$key] ??= $GLOBALS[$key] ?? false;
            $GLOBALS[$key] = $data[$key];
        }

        $requestContext = $GLOBALS['app']->get(RequestContext::class);
        $data['is_android_app'] ??= $requestContext->isAndroidApp();
        $GLOBALS['is_android_app'] = $data['is_android_app'];
    }

    /**
     * Resolves and assigns the authenticated user profile avatar URL.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectUserAvatar(array &$data): void
    {
        $data['header_user_avatar'] = '';

        if (empty($_SESSION['user_id'])) {
            return;
        }

        try {
            $raw_avatar = \Database::getInstance()->fetchValue(
                'SELECT user_profile FROM users WHERE id = ?',
                [$_SESSION['user_id']]
            );
            if ($raw_avatar) {
                $data['header_user_avatar'] = Media::getUrl($raw_avatar);
            }
        } catch (Throwable $e) {
            // Ignore failure
        }
    }

    /**
     * Injects company billing tier, plan level, and subscription status into view data.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectCompanyData(array &$data): void
    {
        $data['company_plan'] = 'free';
        $data['company_subscription_status'] = '';

        if (empty($_SESSION['company_id'])) {
            return;
        }

        try {
            $cRow = \Database::getInstance()->fetchRow(
                "SELECT billing_plan, subscription_status FROM companies WHERE id = ?",
                [$_SESSION['company_id']]
            );
            if ($cRow) {
                if (!empty($cRow['billing_plan'])) {
                    $data['company_plan'] = strtolower($cRow['billing_plan']);
                }
                if (!empty($cRow['subscription_status'])) {
                    $data['company_subscription_status'] = strtolower($cRow['subscription_status']);
                }
            }
        } catch (Throwable $e) {
            // Ignore failure
        }

        // Override with simulated tier for superadmin/impersonator testing
        $simulatedTier = function_exists('lavdin_active_simulated_tier') ? lavdin_active_simulated_tier() : null;
        if ($simulatedTier !== null && $simulatedTier !== '') {
            $data['company_plan'] = strtolower($simulatedTier);
        }
    }

    /**
     * Computes main container CSS classes, inline styles, and sidebar layout flags.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectMainLayoutVariables(array &$data): void
    {
        $data['user_role'] = $data['role'] ?? $data['user_role'] ?? null;
        $data['is_logged'] = !empty($data['is_logged_in']) && isset($data['user_role']);
        $data['has_sidebar'] ??= $data['is_logged'];
        $data['is_index'] = !empty($data['is_root_index']);
        $data['main_styles'] ??= [];

        $data['is_main_content'] =
            !empty($data['has_dashboard_layout']) ||
            !empty($data['is_katalog_page']) ||
            !empty($data['is_tenant_page']) ||
            !empty($data['is_booking_page']) ||
            !empty($data['is_forum_page']) ||
            !empty($data['is_landing_page']) && empty($data['is_index']) ||
            !empty($data['is_logged']);

        $data['is_base_content'] = empty($data['is_main_content']);

        $main_classes = (array) ($data['main_classes'] ?? []);

        $main_classes[] = !empty($data['is_android_app']) ?
        'main-content-app' : 'main-content';

        $main_classes[] = !empty($data['is_logged']) ? 'logged-in-main' : 'logged-out-main';

        $has_sidebar_layout = !empty($data['has_sidebar']) && empty($data['is_tenant_page']) && empty($data['is_forum_page']) && empty($data['is_katalog_page']);

        if ($has_sidebar_layout) {
            $main_classes[] = 'main-with-sidebar';
        }

        if (!empty($data['is_chat_page'])) {
            $main_classes[] = 'chat-page-main';
            $main_classes[] = 'chat-page-main-fixed';
        }

        $data['main_classes'] = array_unique($main_classes);
        $data['class_attr'] = implode(' ', $data['main_classes']);
        $data['style_attr'] = !empty($data['main_styles']) ? sprintf(' style="%s"', implode(' ', $data['main_styles'])) : '';
    }

    /**
     * Calculates and merges unified body CSS classes based on active page route flags.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectBodyClasses(array &$data): void
    {
        $classes = (array) ($data['unified_body_classes'] ?? $data['body_classes'] ?? []);
        $classes[] = 'js-enabled';

        if (!empty($data['is_logged']) && empty($data['is_tenant_page']) && empty($data['is_forum_page'])) {
            $classes[] = 'admin-dashboard-body';
        }

        $flagToClassMap = [
            'is_landing_page' => 'is-landing-page',
            'is_katalog_page' => 'is-katalog-page',
            'is_tenant_page' => 'tenant-page',
            'is_forum_page' => 'forum-page',
            'is_chat_page' => 'chat-page',
            'is_profile_page' => 'profile-page',
            'is_booking_page' => 'is-booking-page',
            'is_register_page' => 'is-register-page',
            'is_login_page' => 'is-login-page',
            'is_superadmin_page' => 'is-superadmin-page',
            'is_admin_page' => 'is-admin-page',
            'is_gdpr_page' => 'is-gdpr-page',
            'is_service_detail_page' => 'is-service-detail-page',
            'is_google_campaign' => 'is-google-campaign',
            'is_b2blanding_page' => 'is-b2blanding-page'
        ];

        foreach ($flagToClassMap as $flag => $className) {
            if (empty($data[$flag])) {
                continue;
            }

            if ($flag === 'is_landing_page' && !empty($data['is_tenant_page'])) {
                continue;
            }
            if ($flag === 'is_katalog_page' && !empty($data['is_landing_page'])) {
                continue;
            }

            $classes[] = $className;
        }

        // Treat katalog and b2b landing pages structurally with light-theme for header and body CSS
        if (!empty($data['is_katalog_page']) || !empty($data['is_b2blanding_page'])) {
            $classes[] = 'light-theme';
        }
        if (!empty($data['is_google_campaign'])) {
            $classes[] = 'is-google-campaign';
        }

        $is_themed_page = !empty($data['is_tenant_page']) || !empty($data['is_landing_page']) ||
                          !empty($data['is_service_detail_page']) || !empty($data['is_profile_page']) ||
                          !empty($data['is_booking_page']);

        $data['is_tour_active'] = ($_COOKIE['lavdin_tour_active'] ?? '') === 'true';

        if (!$data['is_tour_active'] && (!empty($data['is_logged']) || empty($data['is_landing_page']))) {
            $classes[] = 'system-booting';
        }

        $data['unified_body_classes'] = array_unique($classes);
    }

    /**
     * Injects document head variables including company subscription tier plan.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectHeadVariables(array &$data): void
    {
        $data['current_plan'] = $data['company_plan'] ?? $data['company']['billing_plan'] ?? 'free';
    }

    /**
     * Adds dynamic AJAX header styling and layout classes for partial renders.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectAjaxVariables(array &$data): void
    {
        if (empty($data['is_ajax'])) {
            return;
        }

        $data['ajax_header_classes'] = (array) ($data['ajax_header_classes'] ?? []);
        array_push($data['ajax_header_classes'], 'header', 'fixed-top', 'header-glass');

        $is_dashboard_header = empty($data['is_landing_page']) && empty($data['is_forum_page']) && empty($data['is_katalog_page']);
        if (!empty($data['is_katalog_page']) && !empty($data['is_logged'])) {
            $is_dashboard_header = true;
        }

        if ($is_dashboard_header) {
            $data['ajax_header_classes'][] = 'header-dashboard';
        }
        $data['ajax_header_classes'] = array_unique($data['ajax_header_classes']);
    }

    /**
     * Evaluates footer display conditions depending on iframe context and dashboard view.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectFooterVisibility(array &$data): void
    {
        $in_iframe = !empty($_SESSION['in_iframe_context']) || !empty($_GET['in_iframe']) || !empty($_GET['embed']);

        $data['hide_for_dashboard'] = !empty($data['has_sidebar']) && empty($data['is_tenant_page']);
        $data['display_footer'] = !$data['hide_for_dashboard'] && !$in_iframe;
    }

    /**
     * Registers layout JavaScript dependencies such as Pusher, modal helpers, and admin sidebars.
     *
     * @param array &$data View data array
     * @return void
     */
    private static function injectLayoutScripts(array &$data): void
    {
        JsLoader::addScript('https://js.pusher.com/8.2.0/pusher.min.js');
        JsLoader::addScript('https://js.pusher.com/beams/2.1.0/push-notifications-cdn.js');
        JsLoader::addScript('/assets/js/modules/pages/page_modals_global_report_modal.js');

        if (!empty($data['is_logged_in'])) {
            JsLoader::addScript('/assets/js/modules/pages/page_modals_global_community_rules_modal_v2.js');
        }

        if (in_array($data['role'] ?? '', ['company_admin', 'admin', 'superadmin', 'employee'], true)) {
            JsLoader::addScript('/assets/js/modules/pages/page_layout_sidebars_admin.js');
        }

        if (!empty($data['is_superadmin_real']) || !empty($data['is_superadmin'])) {
            JsLoader::addScript('/assets/js/modules/pages/page_layout_navbar_superadmin_modals.js');
        }

        $tutorial_pages = ['index', 'fast-setup', 'reservations', 'settings', 'reviews', 'book-manual'];
        if (in_array($data['current_page'] ?? '', $tutorial_pages) && in_array($data['role'] ?? '', ['company_admin', 'admin'], true)) {
            JsLoader::addScript('tutorial_trigger.js');
        }

        if (empty($data['is_logged_in']) && (!empty($data['is_landing_page']) || !empty($data['is_katalog_page']))) {
            JsLoader::addScript('/assets/js/modules/pages/page_modals_public_lead_magnet_modals.js');
        }
    }
}
