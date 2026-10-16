<?php

if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}
if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}
if (!defined('PANEL_URL')) {
    define('PANEL_URL', 'https://lavdin.sk');
}
require_once __DIR__ . '/../app/Core/Helpers/escape.php';
require_once __DIR__ . '/../app/Core/Plans.php';
if (!function_exists('env')) {
    function env($k, $d = null)
    {
        return $d;
    }
}

ob_start();
$is_landing_page = true;
$page_title = "Test";
include __DIR__ . "/../app/Views/Public/Marketing/campaign2.php";
$content = ob_get_clean();

$fullHtml = <<<HTML
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campaign 2 Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { margin: 0; padding: 0; font-family: system-ui, sans-serif; }
    </style>
</head>
<body>
{$content}
</body>
</html>
HTML;

file_put_contents('/tmp/campaign2_rendered.html', $fullHtml);
echo "Wrote /tmp/campaign2_rendered.html (" . strlen($fullHtml) . " bytes)\n";
