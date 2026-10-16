

<?php

/**
 * View: Admin/dashboard/subdomain_onboarding
 * Admin Dashboard Custom Domain Setup Card
 *
 * Architectural Role:
 * Subdomain and custom domain setup widget guiding admins through domain validation and SSL provisioning.
 *
 * Layout Mode:
 * Partial sub-template included within Admin/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Admin/index.php
 * - Modals: app/Views/Modals/Admin_dashboard_subdomain_onboarding_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $subdomain             Tenant subdomain string
 */
 include dirname(__DIR__, 3) . '/Modals/Admin_dashboard_subdomain_onboarding_modals.php'; ?>
