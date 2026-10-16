<?php



/**
 * View: User/index
 * Customer Dashboard Portal
 *
 * Architectural Role:
 * Primary customer account dashboard unifying appointment reservations, loyalty points, past orders, and saved salons.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('User/index').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Sub-templates: app/Views/User/dashboard/hero.php
 * - Sub-templates: app/Views/User/dashboard/tabs.php
 * - Sub-templates: app/Views/User/dashboard/overview_tab.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $stats                 Summary booking and loyalty statistics
 * @var array          $upcoming              Upcoming confirmed client reservations
 * @var string         $current_csrf_token    CSRF protection token
 * @var string         $view                  Context variable
 * @var bool           $is_ajax_partial       Context variable
 */

if (!$is_ajax_partial): ?>
    <div class="container-fluid py-4 pb-5">
        <div class="page-container-standard">
            <?php if ($view === 'overview'): ?>
                <?php
                require __DIR__ . '/dashboard/hero.php';
                require __DIR__ . '/dashboard/stats.php';
                require __DIR__ . '/dashboard/quick_links.php';
                require __DIR__ . '/dashboard/pinned.php';
                require __DIR__ . '/dashboard/recommended.php';
                ?>
            <?php endif; ?>

            <?php require __DIR__ . '/dashboard/tabs.php'; ?>

            <div id="dashboardViewContainer">
            <?php endif; ?>

            <?php
            ob_start();
if ($view === 'settings'): ?>
                <div class="reveal-up"> <?php require_once __DIR__ . '/profile.php'; ?> </div>
            <?php elseif ($view === 'reservations'): ?>
                <?php require __DIR__ . '/dashboard/reservations_tab.php'; ?>
            <?php elseif ($view === 'products'): ?>
                <?php require __DIR__ . '/dashboard/products_tab.php'; ?>
            <?php elseif ($view === 'knowledges'): ?>
                <?php require __DIR__ . '/dashboard/knowledges_tab.php'; ?>
            <?php elseif ($view === 'loyalty'): ?>
                <?php require __DIR__ . '/dashboard/loyalty_tab.php'; ?>
            <?php elseif ($view === 'gamification'): ?>
                <?php require __DIR__ . '/dashboard/gamification_tab.php'; ?>
            <?php else: ?>
                <?php require __DIR__ . '/dashboard/overview_tab.php'; ?>
            <?php endif; ?>
            <?php
$view_content = ob_get_clean();
if ($is_ajax_partial) {
    echo $view_content;
    exit;
}
echo $view_content;
?>

            <?php if (!$is_ajax_partial): ?>
            </div> <!-- /#dashboardViewContainer -->
        </div> <!-- /.page-container-standard -->
    </div> <!-- /.container-fluid -->
<?php endif; ?>