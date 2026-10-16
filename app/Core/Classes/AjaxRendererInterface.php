<?php

namespace App\Core\Classes;

/**
 * AJAX Fragment Synchronization Contract
 *
 * Defines the method contract for emitting standard DOM class and style sync
 * payloads consumed by the frontend client navigation library (lavdin_ajax.js).
 *
 * Architectural Role: AJAX layout contract.
 * Upstream Callers:
 *   - LayoutDataProvider, View.
 * Implementations:
 *   - AjaxRenderer.
 */
interface AjaxRendererInterface
{
    /**
     * Renders the standard AJAX sync payload that the frontend (lavdin_ajax.js) expects.
     * This avoids ad-hoc inline HTML strings across the application.
     * @param array $bodyClasses
     * @param array $headerClasses
     * @param array $mainClasses
     * @param array $mainStyles
     * @return string HTML payload for AJAX fragments
     */
    public static function renderSyncPayload(array $bodyClasses = [], array $headerClasses = [], array $mainClasses = [], array $mainStyles = []): string;
}
