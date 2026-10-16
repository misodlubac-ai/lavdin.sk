<?php

/**
 * View: Admin/settings_modules/embed
 * Admin Settings Embeddable Widget Code Generator
 *
 * Architectural Role:
 * Website integration desk generating customizable iframe embed snippets and button badges for external client websites.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $subdomain             Tenant subdomain string
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
} ?>
<div class="tab-pane <?= $active_view === 'embed' ? 'show active' : ''; ?>" id="v-pills-embed" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-code"></i></div>
        <h4>Vloženie na vlastný web (Embed)</h4>
    </div>

    <p class="text-muted small fw-bold mb-4" style="line-height: 1.6;">Využite rezervačný kalendár
        priamo na vašej vlastnej webovej stránke. Skopírujte tento kód a vložte ho do HTML kódu
        vášho webu. Zákazníkom sa zobrazí prehľadný kalendár a po výbere termínu budú presmerovaní
        na kompletný rezervačný proces.</p>

    <h5 class="fw-bold fs-6 mb-3">Kód Kalendára (Widget)</h5>
    <div class="dash-input-group position-relative mb-4">
        <?php
        // UPDATE 2 [WIDGET-001]: reuse the registered booking route; Security::setHeaders expects embed=true for iframe allowance.
        $embed_url = 'https://' . htmlspecialchars($profile['subdomain'] ?? 'subdomena') . '.' . APP_DOMAIN . '/booking?embed=true';
$embed_code = '<iframe src="' . $embed_url . '" width="100%" height="550" frameborder="0" style=" box-shadow:0 4px 12px rgba(0,0,0,0.1); border:1px solid #e2e8f0;"></iframe>';
?>
        <textarea class="input-modern" id="embedCodeInput" rows="4" readonly
            style="font-family: monospace; cursor: text;
            resize: none;  padding-right: 140px; padding-top: 15px;"><?= htmlspecialchars($embed_code); ?></textarea>
        <button type="button" class="btn btn-sm btn-white border position-absolute top-0 end-0 m-2 shadow-sm"
            id="copyEmbedBtn" style="z-index: 10; ">
            <i class="fas fa-copy text-primary"></i> <span class="fw-bold btn-text">Kopírovať kód</span>
        </button>
        <small class="text-muted fw-bold d-block mt-2"><i class="fas fa-info-circle text-primary"></i> Vložte kód tam,
            kde chcete aby sa systém zobrazil.</small>
    </div>
</div>