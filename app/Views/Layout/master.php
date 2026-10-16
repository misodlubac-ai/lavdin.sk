<?php



/**
 * View: Layout/master
 * Master Presentation Layout Shell
 *
 * Architectural Role:
 * Master HTML5 application layout container orchestrating <head> metadata, responsive navbars, sidebars,
 * CSS stylesheets via CssLoader, main content template inclusion, global modals, and JsLoader late scripts.
 *
 * Layout Mode:
 * Primary Master HTML5 layout shell.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Core: app/Views/Layout/core/head.php
 * - Core: app/Views/Layout/core/body_scripts.php
 * - Core: app/Views/Layout/core/lavdin_loader.php
 * - Core: app/Views/Layout/core/footer.php
 * - Navbar: app/Views/Layout/navbar/navbar.php
 * - Sidebars: app/Views/Layout/sidebars/sidebar_navigation.php
 * - Modals: app/Views/Modals/global_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $_main_content_template Relative template path to inner page view
 * @var string         $bodyClasses           Space-separated body CSS classes
 * @var string         $classAttr             Main content container CSS classes
 * @var string         $styleAttr             Main content container inline style attribute
 * @var bool           $display_footer        Whether global footer should be rendered
 * @var bool           $has_sidebar           Whether sidebar navigation is active
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Core\Classes\JsLoader;

// Layout Variables setup
$bodyClasses = implode(separator: ' ', array: array_unique(array: $unified_body_classes ?? []));
$classAttr = $class_attr ?? '';
$styleAttr = $style_attr ?? '';
$uri = $_SERVER['REQUEST_URI'] ?? '';

$baseDir = __DIR__;
$viewsDir = dirname(path: __DIR__);  // app/Views

$isAdminArea = str_contains(
    haystack: $uri,
    needle: '/admin'
) ||
    str_contains(
        haystack: $uri,
        needle: '/superadmin'
    ) ||
        str_contains(
            haystack: $uri,
            needle: '/employee'
        );

require "$baseDir/core/head.php"; ?>
<!-- Rendered Head -->

<body class="<?= $bodyClasses ?>"><?php

require "$baseDir/core/body_scripts.php";
if (empty($is_tour_active)) {
    include "$baseDir/core/lavdin_loader.php";
}

if (!empty($has_sidebar) || !empty($is_tenant_page) || !empty($is_forum_page) || !empty($is_android_app)) {
    require "$baseDir/sidebars/sidebar_navigation.php";
}

require "$baseDir/navbar/navbar.php";

if (!empty($is_tenant_page)) {
    require __DIR__ . '/tenant/tenant_navbar.php';
} ?>

    <main class="<?= $classAttr ?>" <?= $styleAttr ?>><?php

    if (isset($_main_content_template)) {
        $inner_template = dirname(path: __DIR__) . '/' . $_main_content_template . '.php';
        if (file_exists(filename: $inner_template)) {
            require $inner_template;
        } else {
            echo "Template not found: " . htmlspecialchars(string: $inner_template);
        }
    } ?>

    </main><?php

if (!empty($display_footer)) {
    require "$baseDir/core/footer.php";
}

if (!empty($is_tenant_page) || !empty($is_service_detail_page)) {
    require "$baseDir/tenant/components_shared.php";
}

require "$viewsDir/Modals/global_modals.php";
require "$baseDir/navbar/toolbox_navbar.php";

if (!empty($is_admin_on_own_page)) {
    require "$baseDir/components/inline_ui.php";
}

require "$baseDir/components/superadmin_impersonation.php";

if (!empty($is_logged_in) && ($isAdminArea || empty($is_tenant_page))) {
    require "$baseDir/components/tutorial_script.php";
} ?>

    <div id="lavdin-late-scripts" style="display:none;">
        <?= JsLoader::renderLateScripts(); ?>
    </div>

</body>

</html>