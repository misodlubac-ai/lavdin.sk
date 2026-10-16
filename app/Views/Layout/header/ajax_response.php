<?php





/**
 * View: Layout/header/ajax_response
 * AJAX Response Helper Container
 *
 * Architectural Role:
 * Helper partial structuring JSON/HTML fragment envelopes returned during modal or fragment loads.
 *
 * Layout Mode:
 * Partial layout fragment.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View via AJAX fragment rendering.
 *
 * Layout & Partial Dependencies:
 * - Layout/ajax_master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $content               HTML fragment content payload
 * @var bool           $is_ajax               Context variable
 * @var string         $class_attr            Context variable
 * @var string         $style_attr            Context variable
 */
if ($is_ajax) {
    $ajax_header_classes ??= [];

    require_once dirname(__DIR__, 3) . '/Core/Classes/AjaxRenderer.php';
    echo AjaxRenderer::renderSyncPayload(
        $unified_body_classes ?? [],
        $ajax_header_classes ?? [],
        $main_classes ?? [],
        $main_styles ?? []
    );

    echo '<title>' . htmlspecialchars($page_title ?? get_option('seo_title_prefix', 'Lavdin - Rezervačný Systém'), ENT_QUOTES, 'UTF-8') . '</title>';

    try {
        if (!class_exists('CssLoader')) {
            require_once dirname(__DIR__, 3) . '/Core/Classes/CssLoader.php';
        }
        // Use loadCore = false because lavdin_ajax.js will not remove old styles anymore!
        $cssLoader = new CssLoader(defined('APP_VERSION') ? APP_VERSION : null, false);
        $cssLoader->route(get_defined_vars());
        echo $cssLoader->renderPreloads();
        echo $cssLoader->renderStyles();
    } catch (Throwable $e) {
        error_log("[CssLoader AJAX Error] " . $e->getMessage());
    }

    echo \App\Core\Classes\JsLoader::renderBundlesOnly();

    echo '<div id="ajax-navbar-sync" style="display:none">';
    ob_start();
    require_once dirname(__DIR__) . '/navbar/navbar.php';
    echo ob_get_clean();
    echo '</div>';

    if (!empty($extra_head)) {
        echo $extra_head;
    }

    echo "<main class=\"$class_attr\"$style_attr>";
    return true; // Stop rendering header shell for AJAX requests
}
return false;
