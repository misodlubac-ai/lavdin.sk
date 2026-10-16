import subprocess
import json

php_code = """<?php
if (!defined('IN_LAVDIN')) define('IN_LAVDIN', true);
if (!defined('APP_DOMAIN')) define('APP_DOMAIN', 'lavdin.sk');
if (!defined('PANEL_URL')) define('PANEL_URL', 'https://lavdin.sk');
require_once '/home/juzer/Documents/lavdin.sk/app/Core/Helpers/escape.php';
require_once '/home/juzer/Documents/lavdin.sk/app/Core/Plans.php';
if (!function_exists('env')) { function env($k, $d=null){return $d;} }

ob_start();
$armor = '';
$is_landing_page = true;
$page_title = "Test";
include '/home/juzer/Documents/lavdin.sk/app/Views/Public/Marketing/campaign2.php';
echo ob_get_clean();
"""

with open('/tmp/render_c2.php', 'w') as f:
    f.write(php_code)

rendered = subprocess.check_output(['php', '/tmp/render_c2.php']).decode('utf-8')

html = f"""<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campaign 2 Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {{ margin: 0; padding: 0; font-family: system-ui, sans-serif; }}
    </style>
</head>
<body>
{rendered}
<script>
window.addEventListener("DOMContentLoaded", () => {{
  const elements = {{
    hero: document.querySelector(".custom-light-hero"),
    h1: document.querySelector(".custom-light-hero h1"),
    lead: document.querySelector(".custom-light-hero .lead"),
    mascotWrapper: document.querySelector(".campaign-mascot-wrapper"),
    mascotImg: document.querySelector(".campaign-mascot-img"),
    mobileBtns: document.querySelector(".campaign-hero-btns-mobile"),
    benefitsList: document.querySelector(".campaign-benefits-list")
  }};
  const results = {{}};
  for (const [k, el] of Object.entries(elements)) {{
    if (el) {{
      const rect = el.getBoundingClientRect();
      results[k] = {{
        top: Math.round(rect.top),
        bottom: Math.round(rect.bottom),
        left: Math.round(rect.left),
        right: Math.round(rect.right),
        width: Math.round(rect.width),
        height: Math.round(rect.height),
        visible: window.getComputedStyle(el).display !== 'none'
      }};
    }} else {{
      results[k] = null;
    }}
  }}
  const pre = document.createElement("pre");
  pre.id = "layout-metrics";
  pre.textContent = JSON.stringify(results, null, 2);
  document.body.appendChild(pre);
}});
</script>
</body>
</html>
"""

with open('/tmp/test_measure_c2.html', 'w') as f:
    f.write(html)

print(f"Rendered HTML length: {len(rendered)}")
