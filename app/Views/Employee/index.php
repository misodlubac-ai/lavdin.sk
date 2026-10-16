<?php

/**
 * View: Employee/index
 * Employee Staff Portal Dashboard
 *
 * Architectural Role:
 * Primary staff portal dashboard showing daily schedule, upcoming bookings, performance stats, and notice board.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('Employee/index').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Employee\EmployeeIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Sub-templates: app/Views/Employee/dashboard/hero.php
 * - Sub-templates: app/Views/Employee/dashboard/stats.php
 * - Sub-templates: app/Views/Employee/dashboard/timeline.php
 * - Sub-templates: app/Views/Employee/dashboard/notices.php
 * - Sub-templates: app/Views/Employee/dashboard/team_connect.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $stats                 Performance statistics summary
 * @var array          $upcoming              Today's upcoming appointments
 * @var int            $company_id            Associated tenant business ID
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid py-4">
    <?php
    file_exists(__DIR__ . '/dashboard/hero.php') ?
        require __DIR__ . '/dashboard/hero.php' : 0;

    file_exists(__DIR__ . '/dashboard/stats.php') ?
        require __DIR__ . '/dashboard/stats.php' : 0;

    file_exists(__DIR__ . '/dashboard/notices.php') ?
        require __DIR__ . '/dashboard/notices.php' : 0;

    file_exists(__DIR__ . '/dashboard/team_connect.php') ?
        require __DIR__ . '/dashboard/team_connect.php' : 0;

    file_exists(__DIR__ . '/dashboard/timeline.php') ?
        require __DIR__ . '/dashboard/timeline.php' : 0;
    ?>
</div>