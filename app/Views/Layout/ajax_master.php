<?php



/**
 * View: Layout/ajax_master
 * AJAX Fragment & Modal Layout Shell
 *
 * Architectural Role:
 * Lightweight container used when rendering page views inside asynchronous AJAX requests or dynamic SPA containers without full html/head envelope.
 *
 * Layout Mode:
 * Lightweight AJAX fragment shell.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage() when $is_ajax is true.
 *
 * Layout & Partial Dependencies:
 * - Inner Template: $_main_content_template
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $_main_content_template Relative template path to inner page view
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Core\Classes\JsLoader;

$baseDir = __DIR__;
$viewsDir = dirname(__DIR__); // app/Views

include "$baseDir/header/ajax_response.php";

if (isset($_main_content_template)) {
    $inner_template = dirname(__DIR__) . '/' . $_main_content_template . '.php';
    if (file_exists($inner_template)) {
        include $inner_template;
    } else {
        echo "Template not found: " . htmlspecialchars($inner_template);
    }
} ?>

<div id="lavdin-late-scripts" style="display:none;">
    <?= JsLoader::renderLateScripts(); ?>
</div>

<?= '</main>'; ?>

<?php include "$viewsDir/Modals/global_modals.php"; ?>
<?php include "$baseDir/navbar/toolbox_navbar.php"; ?>
<?php include "$baseDir/navbar/mobile_bottom_nav.php"; ?>

<template id="ajax-sidebar-sync" data-role="<?= htmlspecialchars($role ?? 'user'); ?>">
    <?php if (!empty($is_logged_in)): ?>
    <?php include "$baseDir/sidebars/sidebar_navigation.php"; ?>
    <?php endif; ?>
</template>

<template id="ajax-footer-sync">
    <?php include "$baseDir/core/footer.php"; ?>
</template>