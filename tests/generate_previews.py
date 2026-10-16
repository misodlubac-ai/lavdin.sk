import subprocess

php_template = """<?php
if (!defined('IN_LAVDIN')) define('IN_LAVDIN', true);
if (!defined('APP_DOMAIN')) define('APP_DOMAIN', 'lavdin.sk');
if (!defined('APP_PROTOCOL')) define('APP_PROTOCOL', 'https://');
if (!defined('PANEL_URL')) define('PANEL_URL', 'https://lavdin.sk');
require_once '/home/juzer/Documents/lavdin.sk/app/Core/Helpers/escape.php';
require_once '/home/juzer/Documents/lavdin.sk/app/Core/Plans.php';
if (!function_exists('env')) { function env($k, $d=null){return $d;} }

ob_start();
$armor = '';
$is_landing_page = true;
$page_title = "Campaign Test";
include '/home/juzer/Documents/lavdin.sk/app/Views/Public/Marketing/{campaign_file}';
echo ob_get_clean();
"""

for num in [1, 2, 3, 4]:
    script = php_template.replace('{campaign_file}', f'campaign{num}.php')
    with open('/tmp/render_temp.php', 'w') as f:
        f.write(script)
    body = subprocess.check_output(['php', '/tmp/render_temp.php']).decode('utf-8')
    
    html = f"""<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campaign {num} Preview</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {{ margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }}
    </style>
</head>
<body class="is-landing-page light-theme">
    <header id="header" class="header lv-header lv-header--public lv-header--overlay" style="height:64px;position:fixed;top:0;left:0;right:0;z-index:1050;background:rgba(255,255,255,0.85);backdrop-filter:blur(10px);border-bottom:1px solid rgba(0,0,0,0.08);display:flex;align-items:center;padding:0 1.5rem;font-weight:bold;color:#0f172a;">
        <span style="font-size:1.25rem;font-weight:800;color:#0d6efd;">Lavdin</span>
    </header>
    <main style="padding-top: 64px;">
        {body}
    </main>
</body>
</html>
"""
    with open(f'/home/juzer/Documents/lavdin.sk/campaign{num}_preview.html', 'w') as f:
        f.write(html)
    print(f"Generated campaign{num}_preview.html ({len(html)} bytes)")
