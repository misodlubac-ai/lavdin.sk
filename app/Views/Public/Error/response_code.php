<?php

/**
 * View: Public/Error/response_code
 * Public HTTP Response Status Error Card
 *
 * Architectural Role:
 * Public error view rendering friendly HTTP response errors (404 Not Found, 403 Forbidden, 500 Internal Error) with return home CTA.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Exceptions\ExceptionHandler via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var int            $code                  HTTP status response code
 * @var string         $message               Error status message
 */
use App\Core\Classes\AssetBuilder;

$statusCode = (int) ($response_code ?? http_response_code() ?: 404);

// Local flags (do not depend on global constants, which may be missing or
// already defined with a different status earlier in the request).
$is401 = $statusCode === 401;
$is403 = $statusCode === 403;
$is404 = !$is401 && !$is403;

// Backward compatibility for code that still reads the constants.
if (!defined('IS_401')) {
    define('IS_401', $is401);
}
if (!defined('IS_403')) {
    define('IS_403', $is403);
}
if (!defined('IS_404')) {
    define('IS_404', $is404);
}

$appDomain = defined('APP_DOMAIN') ? APP_DOMAIN : 'lavdin.sk';
$contactEmail = defined('CONTACT_EMAIL') ? CONTACT_EMAIL : ('info@' . $appDomain);
$mailto_insert ??= '<a href="mailto:' . htmlspecialchars($contactEmail) . '">' . htmlspecialchars($contactEmail) . '</a>';
$requested_subdomain ??= '';
$armor ??= '';

if (empty($content) || !is_array($content)) {
    if ($is401) {
        $content = [
            'title' => $page_title ?? 'Nepovolený prístup.',
            'desc' => 'Pre zobrazenie tohto obsahu je potrebné prihlásenie.',
            'extra_desc' => 'Ak si myslíte, že ide o chybu, kontaktujte nás na '
        ];
    } elseif ($is403) {
        $content = [
            'title' => $page_title ?? 'Prístup odmietnutý.',
            'desc' => 'K tomuto obsahu nemáte oprávnenie pristupovať.',
            'extra_desc' => ''
        ];
    } else {
        $content = [
            'title' => $page_title ?? 'Stránka sa nenašla.',
            'desc' => 'Požadovaná stránka alebo podnik sa nenašiel.',
            'extra_desc' => 'Skontrolujte prosím URL adresu, prípadne nás kontaktujte na '
        ];
    }
}

if (!empty($type) && $type === 'suspended'): ?>

<div class="d-flex align-items-center justify-content-center min-vh-100" style="background-color: #f8f9fa;">
    <div class="text-center p-5 shadow-sm border " style=" max-width: 500px; width: 100%;">
        <div class="mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-circle"
                style="width: 80px; height: 80px;">
                <i class="fas fa-exclamation-triangle fa-2x"></i>
            </div>
        </div>
        <h2 class="fw-bold text-dark mb-3">Akcia ukončená</h2>
        <p class="text-muted mb-4">
            <?php
        $reason = $company_data['suspension_reason'] ?? 'other';
    if ($reason === 'subscription'):
        ?>
            Táto stránka bola pozastavená z dôvodu <strong>neaktívneho alebo neuhradeného predplatného</strong>. Ak ste
            majiteľom, prosím skontrolujte si stav v administrácii.
            <?php elseif ($reason === 'violation') : ?>
            Táto stránka bola pozastavená z dôvodu <strong>porušenia pravidiel</strong> alebo obchodných podmienok
            platformy Lavdin.
            <?php else : ?>
            Táto stránka je momentálne nedostupná z dôvodu prebiehajúcej údržby alebo administratívneho rozhodnutia.
            <?php endif; ?>
        </p>
        <a href="https://<?= htmlspecialchars($appDomain); ?>"
            class="btn btn-primary px-4 py-2 rounded-pill fw-bold">Prejsť na
            <?= htmlspecialchars($appDomain); ?></a>
    </div>
</div>
<?php return; // use return instead of exit so layout can finish rendering
endif; ?>

<style <?= $armor ?? ''; ?>>
.error-page-wrapper {
font-family: 'Inter', sans-serif;
background-color: #f8fafc;
background-image: radial-gradient(circle at 10% 20%, rgba(37, 99, 235, 0.05) 0%, transparent 40%),
radial-gradient(circle at 90% 80%, rgba(96, 165, 250, 0.05) 0%, transparent 40%);
color: #1e293b;
display: flex;
justify-content: center;
align-items: center;
min-height: calc(100vh - 200px);
/* Adjust for header/footer */
margin: 0;
text-align: center;
padding: 40px 20px;
}

.error-page-wrapper .container {
max-width: 500px;
padding: 50px;
background: rgba(255, 255, 255, 0.95);
backdrop-filter: blur(20px);
-webkit-backdrop-filter: blur(20px);
border: 1px solid rgba(255, 255, 255, 0.8);
border-radius: 3px;
box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
}

.error-page-wrapper h1 {
color: #2563eb;
margin-top: 0;
}

.error-page-wrapper .error-code {
font-size: 96px;
font-weight: 800;
margin: 0 0 8px;
padding: 0;
line-height: 1.5;
background: linear-gradient(135deg, #2563eb, #60a5fa);
-webkit-background-clip: text;
-webkit-text-fill-color: transparent;
background-clip: text;
color: transparent;
}

.error-page-wrapper p {
color: #64748b;
margin-bottom: 20px;
}

.error-page-wrapper button {
background-color: #2563eb;
color: white;
border: none;
padding: 12px 24px;
border-radius: 3px;
cursor: pointer;
font-weight: bold;
transition: background-color 0.2s;
}

.error-page-wrapper button:hover {
background-color: #1d4ed8;
}

.error-page-wrapper .btns-404 {
display: flex;
flex-direction: column;
gap: 10px;
margin-top: 20px;
}
</style>

<div class="error-page-wrapper">
    <div class="container">
        <?php if ($is404) : ?>
        <p class="error-code">404</p>
        <?php elseif ($is403) : ?>
        <p class="error-code">403</p>
        <?php elseif ($is401) : ?>
        <p class="error-code">401</p>
        <?php else : ?>
        <p class="error-code"><?= $statusCode; ?></p>
        <?php endif; ?>

        <h1><?= htmlspecialchars((string) ($content['title'] ?? '')); ?>
        </h1>
        <p><?= htmlspecialchars((string) ($content['desc'] ?? '')); ?>
        </p>
        <p><?= htmlspecialchars((string) ($content['extra_desc'] ?? '')) . ($mailto_insert ?? ''); ?>
        </p>

        <?php if ($is404) : ?>
        <div class="btns-404">
            <button type="button" id="btn-reload">Vrátiť sa na hlavnú stránku</button>
            <button type="button" id="btn-sub-assign">Chcem si registrovať túto subdoménu</button>
        </div>
        <?php elseif ($is403) : ?>
        <p style="font-size: 0.8rem; margin-top: 20px;">Falšovanie listiny je trestný čin podľa paragrafu §221 Trestného
            zákona (podvod).</p>
        <p><a href="tel:+421948319233" style="color: #2563eb; text-decoration: none; font-weight: bold;">+421 948 319
                233</a></p>
        <?php elseif ($is401) : ?>
        <a href="/campaign/"
            style="display:inline-block;margin-top:12px;padding:12px 24px;background:#2563eb;color:#fff;text-decoration:none;font-weight:bold;">
            Vrátiť sa
        </a>
        <?php endif; ?>
    </div>
</div>

<script <?= $armor ?? ''; ?>>
<?php ob_start(); ?>
const btnReload = document.getElementById('btn-reload');
if (btnReload) {
btnReload.addEventListener('click', () => {
window.location.href = "https://www.<?= $appDomain; ?>/";
});
}
const btnSubAssign = document.getElementById('btn-sub-assign');
if (btnSubAssign) {
btnSubAssign.addEventListener('click', () => {
window.location.href =
"/register/?subdomain=<?= urlencode((string) ($requested_subdomain ?? '')); ?>";
});
}
<?= AssetBuilder::minifyJs(ob_get_clean()); ?>
</script>