<?php

declare(strict_types=1);

namespace App\Core\Classes;

use function sprintf;

/**
 * AJAX Fragment Renderer
 *
 * Replaces all ad-hoc HTML string fragments with a centralized, strongly-typed renderer.
 *
 * Key Feature: "Body Classes as Data" Pattern
 *
 * To avoid DOM manipulation issues in the Live Editor and Sidebar Context:
 * Instead of dynamically injecting inline <style> tags for every AJAX update,
 * we inject "Data Attributes" into the HTML fragments (e.g., "data-body-classes").
 *
 * The frontend script (lavdin_ajax.js) reads these attributes after hydration and
 * updates the classes/styles using JavaScript's classList/style properties.
 *
 * @package Lavdin
 * @subpackage Core
 * @authorLavdin Team
 */
class AjaxRenderer
{
    /**
     * Renders the standard AJAX sync payload that the frontend (lavdin_ajax.js) expects.
     * This avoids ad-hoc inline HTML strings across the application.
     *
     * @param array $bodyClasses
     * @param array $headerClasses
     * @param array $mainClasses
     * @param array $mainStyles
     * @return string HTML payload for AJAX fragments
     */
    public static function renderSyncPayload(
        array $bodyClasses = [],
        array $headerClasses = [],
        array $mainClasses = [],
        array $mainStyles = []
    ): string {
        $bodyClassesStr = implode(' ', array_unique($bodyClasses));
        $headerClassesStr = implode(' ', array_unique($headerClasses));
        $mainClassesStr = implode(' ', array_unique($mainClasses));
        $mainStylesStr = implode(' ', array_unique($mainStyles));

        return sprintf(
            "<div id=\"ajax-body-classes\" style=\"display:none\" data-classes=\"%s\"></div>\n
            <div id=\"ajax-header-classes\" style=\"display:none\" data-classes=\"%s\"></div>\n
            <div id=\"ajax-main-sync\" style=\"display:none\" data-classes=\"%s\" data-styles=\"%s\"></div>\n",
            htmlspecialchars($bodyClassesStr, ENT_QUOTES),
            htmlspecialchars($headerClassesStr, ENT_QUOTES),
            htmlspecialchars($mainClassesStr, ENT_QUOTES),
            htmlspecialchars($mainStylesStr, ENT_QUOTES)
        );
    }
}
