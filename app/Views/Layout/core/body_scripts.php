<?php



/**
 * View: Layout/core/body_scripts
 * Global Analytics & Initialization Scripts
 *
 * Architectural Role:
 * Body script partial injecting analytics tracking listeners, Google Tag Manager scripts, and global JS event bus listeners.
 *
 * Layout Mode:
 * Core layout partial included at the top of <body> in Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $nonce                 Content Security Policy nonce attribute
 */
$nonce = defined(constant_name: 'APP_NONCE') ? APP_NONCE : '';
$armor = defined(constant_name: 'APP_ARMOR') ? APP_ARMOR : '';
$gtm_id = get_option(option_name: 'google_tag_manager_id', default: 'GTM-PWBWHX43');

if (!$gtm_id) : ?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe
        src="https://www.googletagmanager.com/ns.html?id=<?= htmlspecialchars($gtm_id, ENT_QUOTES, 'UTF-8') ?>"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
<?php endif;

$attributes = [
    'data-nonce' => $nonce,
    'data-force-dark' => !empty($force_dark) ? 'true' : 'false',
    'data-force-light' => !empty($force_light) ? 'true' : 'false',
    'data-logged-in' => !empty($is_logged_in) ? 'true' : 'false',
    'data-user-role' => $role ?? '',
    'data-vapid-key' => env(key: 'VAPID_PUBLIC_KEY', default: ''),
    'data-pusher-beams-instance-id' => env('PUSHER_BEAMS_INSTANCE_ID', ''),
];

if (!empty($is_logged_in) && defined(constant_name: 'PUSHER_APP_KEY') && PUSHER_APP_KEY &&
defined('APP_SECRET') && !empty($_SESSION['user_id'])) {
    $attributes['data-pusher-key'] = PUSHER_APP_KEY;
    $attributes['data-pusher-cluster'] = defined('PUSHER_APP_CLUSTER') ? PUSHER_APP_CLUSTER : '';
    $attributes['data-user-id'] = $_SESSION['user_id'];
    if (!empty($_SESSION['company_id'])) {
        $attributes['data-company-id'] = $_SESSION['company_id'];
    }
    $attributes['data-pusher-channel'] = 'chat-' . hash('sha256', (string)$_SESSION['user_id'] . APP_SECRET);
    $safe_role = $role ?? '';
    if (in_array($safe_role, ['company_admin', 'employee', 'admin'])) {
        $company_id = $_SESSION['company_id'] ?? 0;
        if ($company_id) {
            $attributes['data-pusher-notifications-channel'] = 'notifications-company-' . hash('sha256', (string)$company_id . APP_SECRET);
        }
    } else {
        $attributes['data-pusher-notifications-channel'] = 'notifications-user-' . hash('sha256', (string)$_SESSION['user_id'] . APP_SECRET);
    }
}

$attrString = '';
foreach ($attributes as $key => $value) {
    $attrString .= sprintf(' %s="%s"', $key, htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'));
}
?>
<div id="lavdinGlobalConfig" class="d-none" <?= $attrString ?>></div>