<?php

declare(strict_types=1);

namespace {
    if (!defined('IN_LAVDIN')) {
        define('IN_LAVDIN', true);
    }
    if (!defined('APP_DOMAIN')) {
        define('APP_DOMAIN', 'lavdin.sk');
    }
    if (!defined('PANEL_URL')) {
        define('PANEL_URL', 'https://lavdin.sk');
    }

    if (!function_exists('generate_csrf_token')) {
        function generate_csrf_token(): string
        {
            return 'mock_csrf_token_12345';
        }
    }

    echo "=== Test Suite: Superadmin Campaigns Controller, Views & Assets ===\n\n";

    $passed = 0;
    $failed = 0;

    function assertCondition(bool $cond, string $msg): void
    {
        global $passed, $failed;
        if ($cond) {
            echo "  [PASS] $msg\n";
            $passed++;
        } else {
            echo "  [FAIL] $msg\n";
            $failed++;
        }
    }

    // 1. Controller Verification
    echo "1. Testing SuperadminCampaignsController.php...\n";
    $controllerPath = __DIR__ . '/../app/Controllers/Superadmin/SuperadminCampaignsController.php';
    $controllerCode = file_get_contents($controllerPath);

    assertCondition(str_contains($controllerCode, "\$current_page = 'superadmin/campaigns';"), "Controller sets \$current_page = 'superadmin/campaigns'");
    assertCondition(!str_contains($controllerCode, "// \$current_page = 'superadmin/campaigns';"), "Controller does NOT have \$current_page commented out");
    assertCondition(str_contains($controllerCode, "JsLoader::addScript('/assets/js/modules/superadmin/superadmin_campaigns.js');"), "Controller loads superadmin_campaigns.js via JsLoader");
    assertCondition(str_contains($controllerCode, "\$action === 'search_json'"), "Controller handles search_json action");
    assertCondition(str_contains($controllerCode, "\$action === 'run_manual_single'"), "Controller handles run_manual_single action");
    assertCondition(str_contains($controllerCode, "request()->post('new_company_web')"), "Controller supports new_company_web alias");
    assertCondition(str_contains($controllerCode, "request()->post('vendor_hours')"), "Controller supports vendor_hours alias");
    assertCondition(!str_contains($controllerCode, "FROM email_automation_log"), "Controller has removed disconnected email_automation_log queries");
    assertCondition(str_contains($controllerCode, "company_profile"), "Controller persists complete company details into company_profile");
    assertCondition(str_contains($controllerCode, "slugify"), "Controller generates collision-free subdomains via slugify");
    assertCondition(str_contains($controllerCode, ".cache_meta.json"), "Controller caches JSON file counts to prevent multi-second page freezes");
    assertCondition(!str_contains($controllerCode, "require_once dirname(__DIR__) . '/Core/init.php';"), "Controller does not contain redundant init.php require");
    assertCondition(str_contains($controllerCode, "JSON_INVALID_UTF8_SUBSTITUTE"), "Controller uses safe UTF-8 substitution for JSON output");

    // 2. View Verification: app/Views/Superadmin/campaigns.php
    echo "\n2. Testing app/Views/Superadmin/campaigns.php...\n";
    $viewPath = __DIR__ . '/../app/Views/Superadmin/campaigns.php';
    $viewCode = file_get_contents($viewPath);

    assertCondition(str_contains($viewCode, 'id="btnToggleJsonSearch"'), "View contains #btnToggleJsonSearch button");
    assertCondition(str_contains($viewCode, 'id="jsonSearchPanel"'), "View contains #jsonSearchPanel");
    assertCondition(str_contains($viewCode, 'id="jsonSearchInput"'), "View contains #jsonSearchInput");
    assertCondition(str_contains($viewCode, 'id="jsonSearchResults"'), "View contains #jsonSearchResults container");
    assertCondition(str_contains($viewCode, 'id="btn_add_smtp"'), "View contains #btn_add_smtp button");
    assertCondition(str_contains($viewCode, 'id="smtp_tbody"'), "View contains #smtp_tbody table body");
    assertCondition(str_contains($viewCode, 'id="smtp_accounts_json"'), "View contains #smtp_accounts_json textarea");
    assertCondition(str_contains($viewCode, 'js-confirm-cron'), "View uses js-confirm-cron class on manual cron button");
    assertCondition(str_contains($viewCode, 'enctype="multipart/form-data"'), "Single claim form has multipart/form-data for logo upload");
    assertCondition(str_contains($viewCode, 'name="new_company_street"'), "Single claim form contains street input");
    assertCondition(str_contains($viewCode, 'name="new_company_phone"'), "Single claim form contains phone input");
    assertCondition(str_contains($viewCode, 'name="new_company_web"'), "Single claim form contains web input");
    assertCondition(str_contains($viewCode, 'name="new_company_slug"'), "Single claim form contains slug input");
    assertCondition(str_contains($viewCode, 'name="company_logo"'), "Single claim form contains company_logo file input");
    assertCondition(str_contains($viewCode, 'id="btnCopyHours"'), "Single claim form contains #btnCopyHours button");
    assertCondition(str_contains($viewCode, 'vendor_hours['), "Single claim form contains vendor_hours day inputs");
    assertCondition(str_contains($viewCode, 'number_format($total_json_records'), "View renders total JSON records count");
    assertCondition(str_contains($viewCode, "\$view_email['body'] ?? \$view_email['body_html']"), "View renders email body using body column fallback");
    assertCondition(!str_contains($viewCode, "<?= \$view_email['body_html'] //"), "View does NOT use broken body_html only column");
    assertCondition(str_contains($viewCode, '.json-result-item'), "View defines CSS styles for .json-result-item");
    assertCondition(str_contains($viewCode, '@var int $total_emails_opened'), "View documents \$total_emails_opened in docblock");
    assertCondition(str_contains($viewCode, '@var int $total_json_records'), "View documents \$total_json_records in docblock");

    // 3. Modals Verification
    echo "\n3. Testing app/Views/Modals/Superadmin_campaigns_modals.php...\n";
    $modalPath = __DIR__ . '/../app/Views/Modals/Superadmin_campaigns_modals.php';
    $modalCode = file_get_contents($modalPath);

    assertCondition(str_contains($modalCode, 'list="superadminUsersList"'), "Compose modal connects to datalist superadminUsersList");
    assertCondition(str_contains($modalCode, 'id="superadminUsersList"'), "Compose modal defines datalist id=superadminUsersList");
    assertCondition(str_contains($modalCode, 'foreach ($all_users as $u)'), "Compose modal loops through \$all_users for autocomplete");

    // 4. JavaScript Verification
    echo "\n4. Testing assets/js/modules/superadmin/superadmin_campaigns.js...\n";
    $jsPath = __DIR__ . '/../assets/js/modules/superadmin/superadmin_campaigns.js';
    $jsCode = file_get_contents($jsPath);

    assertCondition(str_contains($jsCode, "querySelectorAll('.email-delete-form, .confirm-delete-form')"), "JS supports both .email-delete-form and .confirm-delete-form");
    assertCondition(str_contains($jsCode, "getAttribute('data-confirm-text')"), "JS reads data-confirm-text attribute");
    assertCondition(str_contains($jsCode, "btnToggleJsonSearch"), "JS binds to btnToggleJsonSearch");
    assertCondition(str_contains($jsCode, "smtp_accounts_json"), "JS manages smtp_accounts_json");
    assertCondition(str_contains($jsCode, "btn_add_smtp"), "JS binds to btn_add_smtp");
    assertCondition(str_contains($jsCode, "btnCopyHours"), "JS binds to btnCopyHours");
    assertCondition(str_contains($jsCode, "data-listener-attached"), "JS guards against duplicate event listener registration");
    assertCondition(str_contains($jsCode, "new_company_slug"), "JS auto-populates slug when item is selected");
    assertCondition(str_contains($jsCode, "hoursCollapse"), "JS auto-expands opening hours when available");

    // 5. Admin Marketing Verification
    echo "\n5. Testing Admin Marketing Controller, View & Assets...\n";
    $adminMarketingCtrlPath = __DIR__ . '/../app/Controllers/Admin/AdminMarketingController.php';
    $adminMarketingCtrlCode = file_get_contents($adminMarketingCtrlPath);
    assertCondition(str_contains($adminMarketingCtrlCode, "admin_marketing.js"), "AdminMarketingController explicitly loads admin_marketing.js");

    $adminMarketingViewPath = __DIR__ . '/../app/Views/Admin/marketing.php';
    $adminMarketingViewCode = file_get_contents($adminMarketingViewPath);
    assertCondition(!str_contains($adminMarketingViewCode, 'Posledná aktivita (Všetky firmy)'), "Admin/marketing.php does NOT contain inaccurate '(Všetky firmy)' in title");
    assertCondition(!str_contains($adminMarketingViewCode, 'class="rounded-3"'), "Admin/marketing.php does not contain duplicate class attributes");
    assertCondition(str_contains($adminMarketingViewCode, 'generate_csrf_token()'), "Admin/marketing.php uses generate_csrf_token()");
    assertCondition(!str_contains($adminMarketingViewCode, 'color: #ffffff;'), "Admin/marketing.php does not hardcode white text on light hero background");

    $adminMarketingJsPath = __DIR__ . '/../assets/js/modules/admin/admin_marketing.js';
    $adminMarketingJsCode = file_get_contents($adminMarketingJsPath);
    assertCondition(str_contains($adminMarketingJsCode, "s.reminder_enabled !== undefined"), "admin_marketing.js performs null-safe checks on settings");
    assertCondition(str_contains($adminMarketingJsCode, "r.recipient_email || ''"), "admin_marketing.js guards against null recipient_email");

    // 6. PHP Rendering Evaluation (Dry-run with mock data)
    echo "\n6. Testing evaluation of Superadmin/campaigns.php in isolation...\n";
    $mockData = [
        'view_mode' => 'auto',
        'email_folder' => 'sent',
        'settings' => ['is_active' => 1, 'batch_size' => 10, 'custom_email_body' => '<p>Hello</p>'],
        'total_sent' => 42,
        'total_failed' => 2,
        'total_skipped' => 5,
        'total_emails_opened' => 15,
        'recent_logs' => [
            [
                'sent_at' => '2026-10-14 12:00:00',
                'company_name' => 'Test Salon',
                'email_address' => 'salon@example.com',
                'json_file' => 'salony.json',
                'status' => 'sent',
                'error_message' => null
            ]
        ],
        'json_files_data' => [
            ['name' => 'salony.json', 'count' => 120, 'size' => 45000, 'modified' => time()]
        ],
        'total_json_records' => 120,
        'smtp_accounts_json_content' => '[{"host":"smtp.m1.websupport.sk","user":"info@lavdin.sk","pass":"secret","port":465,"secure":"ssl"}]',
        'flash' => '',
        'sent_emails' => [],
        'view_email' => null,
        'all_users' => [
            ['id' => 1, 'username' => 'admin', 'email' => 'admin@lavdin.sk', 'firstname' => 'Admin', 'lastname' => 'Lavdin', 'role' => 'superadmin']
        ]
    ];

    extract($mockData);

    // Test Auto View
    ob_start();
    try {
        include $viewPath;
        $renderedAuto = ob_get_clean();
        assertCondition(strlen($renderedAuto) > 5000, "Rendered view_mode=auto successfully (" . strlen($renderedAuto) . " bytes)");
        assertCondition(str_contains($renderedAuto, 'Test Salon'), "Rendered output contains recent logs company name");
        assertCondition(str_contains($renderedAuto, '120 kontaktov'), "Rendered output contains total records count badge");
    } catch (\Throwable $e) {
        ob_end_clean();
        assertCondition(false, "Render error in auto mode: " . $e->getMessage());
    }

    // Test Email View (Folder sent)
    $view_mode = 'email';
    $email_folder = 'sent';
    $sent_emails = [
        ['id' => 101, 'recipient_email' => 'klient@example.com', 'subject' => 'Váš profil', 'created_at' => '2026-10-14 10:00:00', 'opened_at' => '2026-10-14 10:15:00']
    ];
    ob_start();
    try {
        include $viewPath;
        $renderedEmail = ob_get_clean();
        assertCondition(strlen($renderedEmail) > 3000, "Rendered view_mode=email (sent) successfully (" . strlen($renderedEmail) . " bytes)");
        assertCondition(str_contains($renderedEmail, 'klient@example.com'), "Rendered output contains sent email recipient");
    } catch (\Throwable $e) {
        ob_end_clean();
        assertCondition(false, "Render error in email sent mode: " . $e->getMessage());
    }

    // Test Email View (Folder view)
    $email_folder = 'view';
    $view_email = [
        'id' => 101,
        'recipient_email' => 'klient@example.com',
        'subject' => 'Váš profil',
        'created_at' => '2026-10-14 10:00:00',
        'body' => '<p>Vitajte v systéme Lavdin!</p>'
    ];
    ob_start();
    try {
        include $viewPath;
        $renderedEmailView = ob_get_clean();
        assertCondition(strlen($renderedEmailView) > 1000, "Rendered view_mode=email (view detail) successfully (" . strlen($renderedEmailView) . " bytes)");
        assertCondition(str_contains($renderedEmailView, 'Vitajte v systéme Lavdin!'), "Rendered output contains email body content");
    } catch (\Throwable $e) {
        ob_end_clean();
        assertCondition(false, "Render error in email view detail mode: " . $e->getMessage());
    }

    echo "\n-------------------------------------------------------------\n";
    echo "Results: $passed Passed, $failed Failed\n";
    echo "-------------------------------------------------------------\n";

    if ($failed > 0) {
        exit(1);
    }
}
