<?php



/**
 * View: Widgets/booking
 * Embeddable Client Booking Widget
 *
 * Architectural Role:
 * Embeddable standalone booking widget for third-party websites and iframes.
 * Provides service selection, staff assignment, date/time scheduling, and appointment confirmation.
 *
 * Layout Mode:
 * Standalone HTML5 document with scoped widget styles, responsive container, and isolated CSP.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\BookingController or direct route /widget/booking via View::render().
 *
 * Layout & Partial Dependencies:
 * - Styles: App\Core\Classes\CssLoader (Bootstrap 5, FontAwesome, state_booking)
 * - Database: Database::getInstance() for company resolution from subdomain or company_id
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $current_subdomain     Tenant subdomain context
 * @var int|null       $preselected_company   Explicit tenant company ID
 * @var string|null    $page_title            Widget page title
 * @var string         $widgetPreloads        Preloaded CSS link tags
 * @var string         $widgetStyles          Rendered stylesheet HTML tags
 */

if (!isset($preselected_company)) {
    require_once dirname(__DIR__, 2) . '/Core/init.php';
    $page_title = 'Kalendár - Výber termínu';
    $preselected_company_raw = $_GET['company'] ?? $_GET['company_id'] ?? null;
    $preselected_company = null;
    if ($preselected_company_raw) {
        if (is_numeric($preselected_company_raw)) {
            $preselected_company = (int) $preselected_company_raw;
        } else {
            $preselected_company = (int) Database::getInstance()->fetchValue('SELECT id FROM companies WHERE subdomain = ?', [$preselected_company_raw]);
        }
    }
    if (!$preselected_company && ($is_subdomain ?? false) && !empty($current_subdomain ?? '')) {
        $preselected_company = (int) Database::getInstance()->fetchValue("SELECT id FROM companies WHERE subdomain = ?", [$current_subdomain]);
    }

    if (!$preselected_company) {
        die("Company not found.");
    }
}

?>
<!DOCTYPE html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    <!-- Use APP_URL if available, else relative paths. Since it can be on a subdomain, absolute paths are better but / works if domain is mapped. -->
    <?php
    if (empty($widgetStyles)) {
        require_once dirname(__DIR__, 2) . '/Core/Classes/CssLoader.php';
        $cssLoader = new \App\Core\Classes\CssLoader(defined('APP_VERSION') ? APP_VERSION : '1.0.0', false);
        $cssLoader->addVendorStyle('https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css');
        $cssLoader->addBookingStyles('state_booking');
        $cssLoader->addVendorStyle('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');
        $widgetPreloads = $cssLoader->renderPreloads();
        $widgetStyles = $cssLoader->renderStyles();
    }
echo $widgetPreloads ?? '';
echo $widgetStyles ?? '';
?>
    <style <?= defined('APP_ARMOR') ? APP_ARMOR : ''; ?>>
    body {
        background-color: transparent;
        padding: 0;
        margin: 0;
        font-family: 'Inter', sans-serif;
    }

    .widget-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 10px;
    }

    /* Custom scrollbar for iframe */
    ::-webkit-scrollbar {
        width: 6px;
    }

    ::-webkit-scrollbar-track {
        background: transparent;
    }

    ::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 3px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    .cal-day {
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .cal-day:not(.disabled):hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        z-index: 2;
    }
    </style>
</head>

<body>
    <div class="widget-container">
        <h5 class="text-center fw-bold mb-3 mt-2" style="font-family:'Outfit',sans-serif; color: #1e293b;">Vyberte si
            dátum</h5>
        <div id="smartCalendar"></div>
        <div class="text-center mt-3">
            <small class="text-muted">Poháňané systémom <a href="https://<?= APP_DOMAIN ?>" target="_blank"
                    class="text-decoration-none fw-bold" style="color: #2563eb;">Lavdin</a></small>
        </div>
    </div>
    <?php
if (empty($widgetScripts)) {
    global $is_booking_page;
    $is_booking_page = true;
    $GLOBALS['is_booking_page'] = true;
    if (!empty($preselected_company) && empty($GLOBALS['LAVDIN_WIDGET_CONFIG'])) {
        \App\Core\Classes\JsLoader::addVar('LAVDIN_WIDGET_CONFIG', ['companyId' => (int) $preselected_company]);
    }
    $widgetScripts = \App\Core\Classes\JsLoader::render('main');
}
echo $widgetScripts;
?>

</body>

</html>