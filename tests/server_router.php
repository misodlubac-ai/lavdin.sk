<?php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Serve static assets
$filePath = __DIR__ . '/..' . $uri;
if (file_exists($filePath) && !is_dir($filePath)) {
    $ext = pathinfo($filePath, PATHINFO_EXTENSION);
    $mimes = [
        'webp' => 'image/webp',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'svg'  => 'image/svg+xml',
    ];
    if (isset($mimes[$ext])) {
        header("Content-Type: {$mimes[$ext]}");
    }
    readfile($filePath);
    exit;
}

// Routes
if (!defined('IN_LAVDIN')) {
    define('IN_LAVDIN', true);
}
if (!defined('APP_DOMAIN')) {
    define('APP_DOMAIN', 'lavdin.sk');
}
if (!defined('APP_PROTOCOL')) {
    define('APP_PROTOCOL', 'https://');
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
if (!function_exists('get_option')) {
    function get_option(string $option_name, mixed $default = false)
    {
        return $default;
    }
}

$campaignMap = [
    '/kampan-1' => 'campaign1.php',
    '/kampan-2' => 'campaign2.php',
    '/kampan-3' => 'campaign3.php',
    '/kampan-4' => 'campaign4.php',
];

if (isset($campaignMap[$uri])) {
    $armor = '';
    $is_landing_page = true;
    $role = '';
    $is_logged_in = false;
    $cart_count = 0;
    $page_title = "Campaign Test";

    $navbar = '<header id="header" class="header lv-header lv-header--public lv-header--overlay" style="height:64px;position:fixed;top:0;left:0;right:0;z-index:1050;background:rgba(255,255,255,0.85);backdrop-filter:blur(10px);border-bottom:1px solid rgba(0,0,0,0.08);display:flex;align-items:center;padding:0 1.5rem;font-weight:bold;color:#0f172a;"><span style="font-size:1.25rem;font-weight:800;color:#0d6efd;">Lavdin</span></header>';

    ob_start();
    include __DIR__ . '/../app/Views/Public/Marketing/' . $campaignMap[$uri];
    $body = ob_get_clean();

    echo <<<HTML
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$page_title}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/components/header.css">
    <style>
        body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
    </style>
</head>
<body class="is-landing-page light-theme">
{$navbar}
{$body}
</body>
</html>
HTML;
    exit;
}

http_response_code(404);
echo "Not found";
