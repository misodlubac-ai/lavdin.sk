

<?php

/**
 * View: Admin/dashboard/tutorial
 * Admin Dashboard Interactive Guided Tour Card
 *
 * Architectural Role:
 * Interactive walkthrough card introducing first-time salon managers to core features and system capabilities.
 *
 * Layout Mode:
 * Partial sub-template included within Admin/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Admin/index.php
 * - Modals: app/Views/Modals/Admin_dashboard_tutorial_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $tutorial_completed    Whether guided tutorial has been completed
 */
 include dirname(__DIR__, 3) . '/Modals/Admin_dashboard_tutorial_modals.php'; ?>
