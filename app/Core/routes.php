<?php

declare(strict_types=1);

/**
 * Declarative Application Routing Registry
 *
 * Defines the central HTTP routing table mapping incoming URLs and HTTP methods
 * (GET, POST, PUT, DELETE, ANY) to target controller action handlers:
 *
 * 1. URL Aliases & Compatibility Shims: 301/302 redirects for legacy bookmarks.
 * 2. Tenant Admin Dashboard Routes (`/admin/*`): Managed by `App\Controllers\Admin\*`.
 * 3. Superadmin Platform Panel Routes (`/superadmin/*`): Managed by `App\Controllers\Superadmin\*`.
 * 4. Customer Portal Routes (`/user/*`): User appointments, reviews, favorites.
 * 5. Staff Portal Routes (`/employee/*`): Shift calendars and customer bookings.
 * 6. Public Marketplace & Store Routes (`/`, `/katalog`, `/forum`, `/cart/*`).
 * 7. RESTful API Subsystem (`/api/*`): High-throughput JSON endpoints with middleware.
 *
 * Architectural Role: Declarative Route Definition & Controller Mapping
 * Upstream Callers:
 *   - `App\Core\Classes\AppDispatcher`: Builds `Router` and includes `routes.php` during dispatch.
 * Downstream Dependencies:
 *   - `App\Core\Routing\Router`: Route registration and middleware pipeline builder.
 *   - `App\Controllers\*`: All target HTTP controller implementations.
 *
 * @var \App\Core\Routing\Router $router The active Router instance injected by AppDispatcher
 */

use App\Controllers\Admin\AdminAnalyticsController;
use App\Controllers\Admin\AdminBookManualController;
use App\Controllers\Admin\AdminClientsController;
use App\Controllers\Admin\AdminFastSetupController;
use App\Controllers\Admin\AdminGiftCardsController;
use App\Controllers\Admin\AdminIndexController;
use App\Controllers\Admin\AdminKnowledgesController;
use App\Controllers\Admin\AdminLectionsController;
use App\Controllers\Admin\AdminLoyaltyController;
use App\Controllers\Admin\AdminMarketingController;
use App\Controllers\Admin\AdminModulesController;
use App\Controllers\Admin\AdminOfferingsController;
use App\Controllers\Admin\AdminPackagesController;
use App\Controllers\Admin\AdminPosController;
use App\Controllers\Admin\AdminProductsController;
use App\Controllers\Admin\AdminReservationsController;
use App\Controllers\Admin\AdminReviewsController;
use App\Controllers\Admin\AdminRolesController;
use App\Controllers\Admin\AdminSettingsController;
use App\Controllers\Admin\AdminSettingsPostHandlerController;
use App\Controllers\Api\ApiAppController;
use App\Controllers\Api\ApiAuthController;
use App\Controllers\Api\ApiCartController;
use App\Controllers\Api\ApiCategoryController;
use App\Controllers\Api\ApiCompanyController;
use App\Controllers\Api\ApiCrmController;
use App\Controllers\Api\ApiCustomerAccessController;
use App\Controllers\Api\ApiForumController;
use App\Controllers\Api\ApiGiftCardsController;
use App\Controllers\Api\ApiGoogleAdsController;
use App\Controllers\Api\ApiKnowledgeController;
use App\Controllers\Api\ApiMarketingController;
use App\Controllers\Api\ApiMessageController;
use App\Controllers\Api\ApiNotificationController;
use App\Controllers\Api\ApiPackagesController;
use App\Controllers\Api\ApiPosController;
use App\Controllers\Api\ApiProductController;
use App\Controllers\Api\ApiPushController;
use App\Controllers\Api\ApiPusherDiagnosticsController;
use App\Controllers\Api\ApiReportController;
use App\Controllers\Api\ApiReservationController;
use App\Controllers\Api\ApiReviewController;
use App\Controllers\Api\ApiRoleController;
use App\Controllers\Api\ApiSearchTrackingController;
use App\Controllers\Api\ApiSecurityController;
use App\Controllers\Api\ApiSuperadminController;
use App\Controllers\Api\ApiSupportController;
use App\Controllers\Api\ApiUserController;
use App\Controllers\Api\ApiVendorController;
use App\Controllers\Api\ApiWebhookController;
use App\Controllers\Auth\AuthController;
use App\Controllers\Employee\EmployeeCalendarController;
use App\Controllers\Employee\EmployeeClientsController;
use App\Controllers\Employee\EmployeeIndexController;
use App\Controllers\Employee\EmployeeProfileController;
use App\Controllers\Employee\EmployeeReservationsController;
use App\Controllers\Integrations\IntegrationsGoogleCalendarController;
use App\Controllers\Public\PublicCartController;
use App\Controllers\Public\PublicCartSuccessController;
use App\Controllers\Public\PublicECommerceController;
use App\Controllers\Public\PublicECommerceGiftCardStoreController;
use App\Controllers\Public\PublicECommerceKatalogController;
use App\Controllers\Public\PublicECommercePackageStoreController;
use App\Controllers\Public\PublicFeedbackController;
use App\Controllers\Public\PublicForumController;
use App\Controllers\Public\PublicGiftCardCheckoutController;
use App\Controllers\Public\PublicLegalController;
use App\Controllers\Public\PublicMarketingController;
use App\Controllers\Public\PublicMiscController;
use App\Controllers\Public\PublicProductsController;
use App\Controllers\Public\PublicSocialProofController;
use App\Controllers\Superadmin\SuperadminActivityLogsController;
use App\Controllers\Superadmin\SuperadminAnalyticsController;
use App\Controllers\Superadmin\SuperadminCampaignsController;
use App\Controllers\Superadmin\SuperadminCategoriesController;
use App\Controllers\Superadmin\SuperadminCompaniesController;
use App\Controllers\Superadmin\SuperadminCompanyEditController;
use App\Controllers\Superadmin\SuperadminDebugController;
use App\Controllers\Superadmin\SuperadminEmailTesterController;
use App\Controllers\Superadmin\SuperadminGoogleAdsController;
use App\Controllers\Superadmin\SuperadminImpersonateController;
use App\Controllers\Superadmin\SuperadminIndexController;
use App\Controllers\Superadmin\SuperadminProfileController;
use App\Controllers\Superadmin\SuperadminRolesController;
use App\Controllers\Superadmin\SuperadminSettingsController;
use App\Controllers\Superadmin\SuperadminSupportInboxController;
use App\Controllers\Superadmin\SuperadminTenantPreviewController;
use App\Controllers\Superadmin\SuperadminUsersController;
use App\Controllers\User\SwitchRoleController;
use App\Controllers\User\UserAddReviewController;
use App\Controllers\User\UserBookingController;
use App\Controllers\User\UserCancelReservationController;
use App\Controllers\User\UserCourseController;
use App\Controllers\User\UserFavoritesController;
use App\Controllers\User\UserIndexController;

$aliases = [
    '/admin/index' => '/admin',
    '/employee/index' => '/employee',
    '/user/index' => '/user',
    '/superadmin/index' => '/superadmin',
    '/sluzby' => '/katalog',
    '/produkty' => '/katalog',
    '/kurzy' => '/katalog',
    '/apk' => '/apk/',
    '/google' => '/auth/google',
    '/admin/services' => '/admin/settings?view=services',
];
foreach ($aliases as $shim => $target) {
    $router->any($shim, function () use ($target) {
        header("Location: $target");
        exit;
    });
}

// ==========================================================================
// 1. WEB VIEW ROUTES (GET / ANY for views and form handlers)
// ==========================================================================

// --- Admin Controllers ---
/**
 * Middleware: auth + role enforcement handled by controllers (BaseController::requireAuth/requireRole)
 */
$router->get('/admin', [AdminIndexController::class, 'index']);
$router->get('/admin/analytics', [AdminAnalyticsController::class, 'index']);
$router->any('/admin/book_manual', [AdminBookManualController::class, 'index']);
$router->get('/admin/clients', [AdminClientsController::class, 'index']);
$router->get('/admin/fast_setup', [AdminFastSetupController::class, 'index']);
$router->get('/admin/fast-setup', [AdminFastSetupController::class, 'index']);
$router->get('/admin/gift_cards', [AdminGiftCardsController::class, 'index']);
$router->get('/admin/knowledges', [AdminKnowledgesController::class, 'index']);
$router->get('/admin/lections', [AdminLectionsController::class, 'index']);
$router->get('/admin/loyalty-history', [AdminLoyaltyController::class, 'index']);
$router->get('/admin/marketing', [AdminMarketingController::class, 'index']);
$router->any('/admin/modules', [AdminModulesController::class, 'index']);
$router->get('/admin/offerings', [AdminOfferingsController::class, 'index']);
$router->get('/admin/onboarding', [AdminFastSetupController::class, 'index']);
$router->get('/admin/packages', [AdminPackagesController::class, 'index']);
$router->get('/admin/pos', [AdminPosController::class, 'index']);
$router->get('/admin/products', [AdminProductsController::class, 'index']);
$router->get('/admin/reservations', [AdminReservationsController::class, 'index']);
$router->any('/admin/reviews', [AdminReviewsController::class, 'index']);
$router->get('/admin/roles', [AdminRolesController::class, 'index']);
$router->any('/admin/settings', [AdminSettingsController::class, 'index']);
$router->post('/admin/settings_post_handler', [AdminSettingsPostHandlerController::class, 'index']);

// --- Employee Controllers ---
$router->get('/employee', [EmployeeIndexController::class, 'index']);
$router->get('/employee/calendar', [EmployeeCalendarController::class, 'index']);
$router->get('/employee/clients', [EmployeeClientsController::class, 'index']);
$router->get('/employee/profile', [EmployeeProfileController::class, 'index']);
$router->get('/employee/reservations', [EmployeeReservationsController::class, 'index']);

// --- Integrations ---
$router->get('/integrations/google-calendar/callback', [IntegrationsGoogleCalendarController::class, 'callback']);
$router->get('/integrations/google-calendar/connect', [IntegrationsGoogleCalendarController::class, 'connect']);
$router->post('/integrations/google-calendar/disconnect', [IntegrationsGoogleCalendarController::class, 'disconnect']);

// --- User Portal Controllers ---
$router->any('/user', [UserIndexController::class, 'index']);
$router->post('/user/add_review', [UserAddReviewController::class, 'index']);
$router->get('/user/booking', [UserBookingController::class, 'index']);
$router->any('/user/cancel_reservation', [UserCancelReservationController::class, 'index']);
$router->any('/cancel-reservation', [UserCancelReservationController::class, 'index']);
$router->get('/user/course', [UserCourseController::class, 'index']);
$router->any('/user/favorites', [UserFavoritesController::class, 'index']);
$router->get('/user/order', [UserIndexController::class, 'orderDetail']);
$router->post('/switch-role', [SwitchRoleController::class, 'index']);

// --- Superadmin Controllers ---
$router->get('/superadmin', [SuperadminIndexController::class, 'index']);
$router->any('/superadmin/activity_logs', [SuperadminActivityLogsController::class, 'index']);
$router->get('/superadmin/analytics', [SuperadminAnalyticsController::class, 'index']);
$router->any('/superadmin/campaigns', [SuperadminCampaignsController::class, 'index']);
$router->get('/superadmin/categories', [SuperadminCategoriesController::class, 'index']);
$router->any('/superadmin/company_edit', [SuperadminCompanyEditController::class, 'index']);
$router->get('/superadmin/companies', [SuperadminCompaniesController::class, 'index']);
$router->any('/superadmin/debug', [SuperadminDebugController::class, 'index']);
$router->any('/superadmin/email_tester', [SuperadminEmailTesterController::class, 'index']);
$router->get('/superadmin/google_ads', [SuperadminGoogleAdsController::class, 'index']);
$router->post('/superadmin/impersonate', [SuperadminImpersonateController::class, 'index']);
$router->get('/superadmin/profile', [SuperadminProfileController::class, 'index']);
$router->any('/superadmin/roles', [SuperadminRolesController::class, 'index']);
$router->any('/superadmin/settings', [SuperadminSettingsController::class, 'index']);
$router->get('/superadmin/support_inbox', [SuperadminSupportInboxController::class, 'index']);
$router->post('/superadmin/tenant_preview', [SuperadminTenantPreviewController::class, 'index']);
$router->get('/superadmin/users', [SuperadminUsersController::class, 'index']);

// --- Public Web Views ---

// Auth
$router->any('/activate', [AuthController::class, 'activateView']);
$router->get('/auth/google', [AuthController::class, 'googleView']);
$router->any('/google-verification', function (): void {
    require_once dirname(__DIR__) . '/Views/Public/Marketing/google_verification.php';
});
$router->any('/google_setup', [AuthController::class, 'googleSetupView']);
$router->any('/join', [AuthController::class, 'joinView']);
$router->get('/login', [AuthController::class, 'loginView']);
$router->get('/login_challenge', [AuthController::class, 'loginChallengeView']);
$router->get('/logout', [AuthController::class, 'logoutView']);
$router->get('/recovery', [AuthController::class, 'recoveryView']);
$router->get('/register', [AuthController::class, 'registerView']);
$router->get('/reset-password', [AuthController::class, 'resetPasswordView']);
$router->any('/verify', [AuthController::class, 'verifyView']);

// E-Commerce & Services
$router->any('/booking', [PublicECommerceController::class, 'bookingView']);
$router->any('/book', [PublicECommerceController::class, 'bookingView']);
$router->any('/rezervacia', [PublicECommerceController::class, 'bookingView']);
$router->any('/book/{slug}', [PublicECommerceController::class, 'bookingView']);
$router->any('/rezervacia/{slug}', [PublicECommerceController::class, 'bookingView']);
$router->get('/widget/booking', [PublicECommerceController::class, 'bookingWidgetView']);
$router->get('/widgets/booking', [PublicECommerceController::class, 'bookingWidgetView']);
$router->get('/cart', [PublicCartController::class, 'index']);
$router->get('/cart/success', [PublicCartSuccessController::class, 'index']);
$router->get('/checkout/gift-card/success', [PublicGiftCardCheckoutController::class, 'success']);
$router->get('/confirmation', [PublicECommerceController::class, 'confirmationView']);
$router->get('/eshop', [PublicProductsController::class, 'index']);
$router->get('/gift-cards', [PublicECommerceGiftCardStoreController::class, 'index']);
$router->get('/katalog', [PublicECommerceKatalogController::class, 'index']);
$router->get('/katalog/{city}', [PublicECommerceKatalogController::class, 'index']);
$router->get('/katalog/{city}/{category}', [PublicECommerceKatalogController::class, 'index']);
$router->get('/podnik', [PublicECommerceKatalogController::class, 'index']);
$router->get('/podnik/{slug}', [PublicECommerceKatalogController::class, 'companyProfileView']);
$router->get('/packages', [PublicECommercePackageStoreController::class, 'index']);
$router->get('/purchase_success', [PublicECommerceController::class, 'purchaseSuccessView']);
$router->get('/service_detail', [PublicECommerceController::class, 'serviceDetailView']);
$router->get('/sluzba/{id}', [PublicECommerceController::class, 'serviceDetailView']);
$router->any('/verify_payment', [PublicECommerceController::class, 'verifyPaymentView']);

// Forum
$router->any('/category', [PublicForumController::class, 'categoryView']);
$router->any('/create_topic', [PublicForumController::class, 'createTopicView']);
$router->any('/forum', [PublicForumController::class, 'forumView']);
$router->any('/topic', [PublicForumController::class, 'topicView']);

// Legal
$router->get('/billing', [PublicLegalController::class, 'billingView']);
$router->get('/cookies', [PublicLegalController::class, 'cookiesView']);
$router->get('/legal', [PublicLegalController::class, 'indexView']);
$router->get('/legal/business', [PublicLegalController::class, 'businessView']);
$router->get('/legal/community', [PublicLegalController::class, 'communityView']);
$router->get('/legal/dpa', [PublicLegalController::class, 'dpaView']);
$router->get('/legal/platform', [PublicLegalController::class, 'platformView']);
$router->get('/legal/reservations', [PublicLegalController::class, 'reservationsView']);
$router->get('/privacy', [PublicLegalController::class, 'privacyView']);
$router->get('/terms', [PublicLegalController::class, 'termsView']);
$router->get('/nahlasit-obsah', [PublicLegalController::class, 'reportContentView']);
$router->post('/nahlasit-obsah', [PublicLegalController::class, 'submitReportContent']);

// Marketing & Misc
$router->get('/apk/', [PublicMarketingController::class, 'appWelcomeView']);
$router->get('/chat', [PublicMiscController::class, 'chatView']);
$router->get('/kampan-1', [PublicMarketingController::class, 'campaign1View']);
$router->get('/kampan-2', [PublicMarketingController::class, 'campaign2View']);
$router->get('/kampan-3', [PublicMarketingController::class, 'campaign3View']);
$router->get('/kampan-4', [PublicMarketingController::class, 'campaign4View']);
$router->get('/web-na-mieru', [PublicMarketingController::class, 'CustomWebsiteOrderView']);
$router->get('/landing', [PublicMarketingController::class, 'landingView']);
$router->any('/newsletter_unsubscribe', [PublicMarketingController::class, 'newsletterUnsubscribeView']);
$router->get('/pre-firmy', [PublicMarketingController::class, 'b2bLandingView']);
$router->get('/profile', [PublicMiscController::class, 'profileView']);
$router->any('/redeem', [PublicMarketingController::class, 'redeemView']);
$router->get('/response_code', [PublicMiscController::class, 'responseCodeView']);
$router->get('/robots.txt', [PublicMiscController::class, 'robotsView']);
$router->get('/search', [PublicMiscController::class, 'searchView']);
$router->get('/sitemap', [PublicMiscController::class, 'sitemapView']);
$router->get('/sitemap.xml', [PublicMiscController::class, 'sitemapView']);
$router->any('/unsubscribe', [PublicMarketingController::class, 'unsubscribeView']);

// ==========================================================================
// 2. API ENDPOINTS
// ==========================================================================

// --- App, Marketing & Analytics API ---
$router->post('/api/analytics', [ApiAppController::class, 'analytics']);
$router->post('/api/app/analytics', [ApiAppController::class, 'analytics']);
$router->post('/api/app/complete-tutorial', [ApiAppController::class, 'completeTutorial']);
$router->get('/api/app/get-manual', [ApiAppController::class, 'getManualPage']);
$router->post('/api/app/join-waitlist', [ApiAppController::class, 'joinWaitlist']);
$router->post('/api/app/manage-notices', [ApiAppController::class, 'manageNotices']);
$router->post('/api/app/mark-event-seen', [ApiAppController::class, 'markEventSeen']);
$router->get('/api/app/reverse-geocode', [ApiAppController::class, 'reverseGeocode']);
$router->any('/api/app/set-locale', [ApiAppController::class, 'setLocale']);
$router->post('/api/app/update-popup', [ApiAppController::class, 'updatePopupStatus']);
$router->get('/api/diagnostics/pusher', [ApiPusherDiagnosticsController::class, 'index']);
$router->post('/api/feedback/exit', [PublicFeedbackController::class, 'handleExitFeedback']);
$router->post('/api/marketing/lead', [PublicFeedbackController::class, 'handleLeadCapture']);
$router->post('/api/marketing/run-campaign', [ApiMarketingController::class, 'runCampaign']);
$router->get('/api/marketing/settings', [ApiMarketingController::class, 'settings']);
$router->get('/api/marketing/social-proof', [PublicSocialProofController::class, 'getRecentBookings']);
$router->get('/api/marketing/stats', [ApiMarketingController::class, 'stats']);
$router->post('/api/marketing/subscribe', [ApiMarketingController::class, 'subscribe']);
$router->post('/api/marketing/track-email', [ApiMarketingController::class, 'trackEmail']);
$router->post('/api/marketing/update-campaign', [ApiMarketingController::class, 'updateCampaign']);
$router->post('/api/marketing/update-global-settings', [ApiMarketingController::class, 'updateGlobalSettings']);
$router->post('/api/marketing/update-settings', [ApiMarketingController::class, 'updateSettings']);
$router->post('/api/search/track-click', [ApiSearchTrackingController::class, 'trackClick']);

// --- Auth API ---
$router->group(attributes: ['prefix' => '/api/auth'], callback: function ($router): void {
    $router->any('/check-email', [ApiAuthController::class, 'checkEmail']);
    $router->post('/forgot-password', [ApiAuthController::class, 'forgotPassword']);
    $router->post('/login', [ApiAuthController::class, 'login']);
    $router->post('/register', [ApiAuthController::class, 'register']);
    $router->post('/reset-password', [ApiAuthController::class, 'resetPassword']);
    $router->post('/revoke-session', [ApiAuthController::class, 'revokeSession']);
    $router->any('/sessions', [ApiAuthController::class, 'getSessions']);
    $router->post('/verify-login-code', [ApiAuthController::class, 'verifyLoginCode']);
    $router->post('/verify-pgp-login', [ApiAuthController::class, 'verifyPgpLogin']);
});

// --- Categories & Products API ---
$router->post('/api/categories/create', [ApiCategoryController::class, 'create']);
$router->post('/api/categories/delete', [ApiCategoryController::class, 'delete']);
$router->post('/api/categories/update', [ApiCategoryController::class, 'update']);
$router->post('/api/products/create', [ApiProductController::class, 'create']);
$router->post('/api/products/delete', [ApiProductController::class, 'delete']);
$router->get('/api/products/list', [ApiProductController::class, 'list']);
$router->post('/api/products/update', [ApiProductController::class, 'update']);

// --- Company API ---
$router->group(attributes: ['prefix' => '/api/company'], callback: function ($router): void {
    $router->get('/addons', [ApiCompanyController::class, 'addons']);
    $router->get('/check-domain', [ApiCompanyController::class, 'checkDomain']);
    $router->get('/check-subdomain', [ApiCompanyController::class, 'checkSubdomain']);
    $router->post('/custom-sections', [ApiCompanyController::class, 'customSections']);
    $router->post('/downgrade', [ApiCompanyController::class, 'downgrade']);
    $router->get('/employees', [ApiCompanyController::class, 'employees']);
    $router->get('/list', [ApiCompanyController::class, 'list']);
    $router->get('/profile', [ApiCompanyController::class, 'profile']);
    $router->get('/reviews', [ApiCompanyController::class, 'reviews']);
    $router->get('/search', [ApiCompanyController::class, 'search']);
    $router->get('/services', [ApiCompanyController::class, 'services']);
    $router->get('/showcase', [ApiCompanyController::class, 'showcase']);
    $router->post('/toggle-live', [ApiCompanyController::class, 'toggleLive']);
    $router->post('/update-domain', [ApiCompanyController::class, 'updateDomain']);
    $router->post('/upgrade', [ApiCompanyController::class, 'upgrade']);
    $router->post('/verify', [ApiCompanyController::class, 'verify']);
});

// --- E-Commerce API (Cart, Packages, Gift Cards) ---
$router->post('/api/cart/add', [ApiCartController::class, 'add']);
$router->post('/api/cart/checkout', [ApiCartController::class, 'checkout']);
$router->post('/api/gift-cards/cancel', [ApiGiftCardsController::class, 'cancel']);
$router->post('/api/gift-cards/generate', [ApiGiftCardsController::class, 'generate']);
$router->post('/api/gift-cards/purchase', [PublicGiftCardCheckoutController::class, 'process']);
$router->post('/api/gift-cards/validate', [ApiGiftCardsController::class, 'validate']);
$router->post('/api/packages/create', [ApiPackagesController::class, 'create']);
$router->post('/api/packages/delete', [ApiPackagesController::class, 'delete']);
$router->post('/api/packages/purchase', [ApiPackagesController::class, 'purchase']);
$router->post('/api/vendor/validate-coupon', [ApiVendorController::class, 'validateCoupon']);

// --- Forum API ---
$router->post('/api/forum/post', [ApiForumController::class, 'addPost']);
$router->get('/api/forum/search', [ApiForumController::class, 'search']);
$router->post('/api/forum/topic', [ApiForumController::class, 'createTopic']);

// --- Knowledge API ---
$router->post('/api/knowledges/create', [ApiKnowledgeController::class, 'create']);
$router->post('/api/knowledges/create-lection', [ApiKnowledgeController::class, 'createLection']);
$router->post('/api/knowledges/delete', [ApiKnowledgeController::class, 'delete']);
$router->post('/api/knowledges/delete-lection', [ApiKnowledgeController::class, 'deleteLection']);
$router->get('/api/knowledges/list', [ApiKnowledgeController::class, 'list']);
$router->post('/api/knowledges/update', [ApiKnowledgeController::class, 'update']);

// --- Messaging, Support & Notifications API ---
$router->get('/api/messages/fetch', [ApiMessageController::class, 'fetch']);
$router->post('/api/messages/mark-read', [ApiMessageController::class, 'markAsRead']);
$router->post('/api/messages/send', [ApiMessageController::class, 'send']);
$router->get('/api/messages/summary', [ApiMessageController::class, 'summary']);
$router->post('/api/notifications/delete', [ApiNotificationController::class, 'delete']);
$router->get('/api/notifications/fetch', [ApiNotificationController::class, 'fetchAll']);
$router->post('/api/notifications/read', [ApiNotificationController::class, 'markAsRead']);
$router->post('/api/push/subscribe', [ApiPushController::class, 'subscribe']);
$router->post('/api/push/unsubscribe', [ApiPushController::class, 'unsubscribe']);
$router->get('/api/support/fetch', [ApiSupportController::class, 'fetch']);
$router->post('/api/support/reply', [ApiSupportController::class, 'reply']);
$router->post('/api/support/send', [ApiSupportController::class, 'send']);

// --- POS API ---
$router->post('/api/pos/checkout', [ApiPosController::class, 'checkout']);
$router->get('/api/pos/inventory', [ApiPosController::class, 'getInventory']);

// --- Reservation API ---
$router->post('/api/cancel_reservation', [ApiReservationController::class, 'cancel']);
$router->post('/api/company_create_reservation', [ApiReservationController::class, 'companyCreate']);
$router->post('/api/company_update_reservation', [ApiReservationController::class, 'companyUpdate']);
$router->post('/api/delete_reservation', [ApiReservationController::class, 'delete']);
$router->post('/api/update_reservation_status', [ApiReservationController::class, 'updateStatus']);

$router->group(attributes: ['prefix' => '/api/reservation'], callback: function ($router): void {
    $router->any('/available-slots', [ApiReservationController::class, 'availableSlots']);
    $router->any('/calendar-availability', [ApiReservationController::class, 'calendarAvailability']);
    $router->post('/create', [ApiReservationController::class, 'createOrder']);
    $router->post('/join-waitlist', [ApiReservationController::class, 'joinWaitlist']);
    $router->post('/reserve-event', [ApiReservationController::class, 'reserveEvent']);
});

$router->group(attributes: ['prefix' => '/api/reservation', 'middleware' => ['auth']], callback: function ($router): void {
    $router->get('/by-date', [ApiReservationController::class, 'byDate']);
    $router->post('/delete-waitlist', [ApiReservationController::class, 'deleteWaitlist']);
    $router->get('/download-ics', [ApiReservationController::class, 'downloadIcs']);
    $router->get('/my', [ApiReservationController::class, 'myReservations']);
    $router->post('/notify-waitlist', [ApiReservationController::class, 'notifyWaitlist']);
    $router->post('/reschedule', [ApiReservationController::class, 'reschedule']);
    $router->get('/total', [ApiReservationController::class, 'total']);
    $router->post('/update-note', [ApiReservationController::class, 'updateNote']);
});

// --- Reviews & Reports API ---
$router->post('/api/report', [ApiReportController::class, 'createReport']);
$router->get('/api/reviews/get', [ApiReviewController::class, 'get']);
$router->post('/api/reviews/submit', [ApiReviewController::class, 'submit']);

// --- Security, Roles & Superadmin API ---
$router->post('/api/roles/create', [ApiRoleController::class, 'create']);
$router->post('/api/roles/delete', [ApiRoleController::class, 'delete']);
$router->get('/api/roles/list', [ApiRoleController::class, 'list']);
$router->post('/api/roles/update', [ApiRoleController::class, 'update']);
$router->get('/api/security/alerts', [ApiSecurityController::class, 'alerts']);
$router->post('/api/security/csp-report', [ApiSecurityController::class, 'cspReport']);
$router->post('/api/security/device-approve', [ApiSecurityController::class, 'deviceApprove']);
$router->post('/api/security/device-status', [ApiSecurityController::class, 'deviceStatus']);
$router->post('/api/security/dismiss-alerts', [ApiSecurityController::class, 'dismissAlerts']);
$router->get('/api/security/pending-challenges', [ApiSecurityController::class, 'pendingChallenges']);

$router->get('/api/superadmin/google_ads/campaign_ads', [ApiGoogleAdsController::class, 'getCampaignAds']);
$router->get('/api/superadmin/google_ads/chart_data', [ApiGoogleAdsController::class, 'getChartData']);
$router->post('/api/superadmin/google_ads/create', [ApiGoogleAdsController::class, 'createCampaign']);
$router->post('/api/superadmin/google_ads/create_ad', [ApiGoogleAdsController::class, 'createAd']);
$router->get('/api/superadmin/google_ads/metrics', [ApiGoogleAdsController::class, 'getMetrics']);
$router->post('/api/superadmin/google_ads/sync_metrics', [ApiGoogleAdsController::class, 'syncMetrics']);
$router->post('/api/superadmin/google_ads/update_status', [ApiGoogleAdsController::class, 'updateStatus']);
$router->post('/api/superadmin/companies-action', [ApiSuperadminController::class, 'manageCompanies']);
$router->post('/api/superadmin/simulate-tier', [ApiSuperadminController::class, 'simulateTier']);
$router->post('/api/superadmin/users-action', [ApiSuperadminController::class, 'manageUsers']);

// --- Users & CRM API ---
$router->post('/api/crm/add-contact', [ApiCrmController::class, 'addContact']);
$router->get('/api/crm/find-friends', [ApiCrmController::class, 'findFriends']);
$router->get('/api/crm/get-user', [ApiCrmController::class, 'getUser']);
$router->get('/api/crm/is-contact', [ApiCrmController::class, 'isContact']);
$router->get('/api/crm/is-favorite', [ApiCrmController::class, 'isFavorite']);
$router->post('/api/crm/toggle-contact', [ApiCrmController::class, 'toggleContact']);
$router->post('/api/crm/toggle-favorite', [ApiCrmController::class, 'toggleFavorite']);
$router->post('/api/crm/update-client-note', [ApiCrmController::class, 'updateClientNote']);
$router->post('/api/customer/enroll-knowledge', [ApiCustomerAccessController::class, 'enrollKnowledge']);
$router->post('/api/customer/mark-lection-complete', [ApiCustomerAccessController::class, 'markLectionComplete']);
$router->post('/api/customer/order-product', [ApiCustomerAccessController::class, 'orderProduct']);
$router->post('/api/update_user_account', [ApiUserController::class, 'updateAccount']);
$router->post('/api/user/accept-community-rules', [ApiUserController::class, 'acceptCommunityRules']);
$router->get('/api/user/profile', [ApiUserController::class, 'getProfile']);
$router->post('/api/user/report-content', [ApiUserController::class, 'reportContent']);
$router->post('/api/user/update-account', [ApiUserController::class, 'updateAccount']);
$router->post('/api/user/update-profile', [ApiUserController::class, 'updateProfile']);
$router->post('/api/user/upload-avatar', [ApiUserController::class, 'uploadAvatar']);
$router->post('/api/user/upload-profile-image', [ApiUserController::class, 'uploadProfileImage']);
$router->get('/api/user/users-data', [ApiUserController::class, 'getUsersData']);

// --- Webhooks & Enterprise API ---
$router->post('/api/enterprise/reservation', [ApiWebhookController::class, 'enterpriseApiCreateReservation']);
$router->any('/api/webhooks/google-calendar', [ApiWebhookController::class, 'handleWebhookPush']);
