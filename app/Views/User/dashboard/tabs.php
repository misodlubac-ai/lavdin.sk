<?php



/**
 * View: User/dashboard/tabs
 * User Dashboard Navigation Tabs Strip
 *
 * Architectural Role:
 * Horizontal pill tab navigation bar controlling tab switching across user dashboard sections.
 *
 * Layout Mode:
 * Partial sub-template included in User/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/User/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $active_tab            Currently active dashboard tab identifier
 * @var string         $view                  Context variable
 */
