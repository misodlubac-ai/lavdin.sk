<?php

/**
 * View: errors/503
 * 503 Service Unavailable Maintenance Fallback
 *
 * Architectural Role:
 * Maintenance mode and service unavailable fallback response page.
 * Emits HTTP 503 status code with Retry-After header and standalone responsive UI.
 *
 * Layout Mode:
 * Standalone HTML5 document with inline styles and strict Content-Security-Policy.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\SystemGuard or \App\Core\Exceptions\ExceptionHandler.
 *
 * Layout & Partial Dependencies:
 * - Styles: App\Core\Classes\CssLoader (Inter, Outfit, FontAwesome)
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $site_title            Site brand name from options store
 * @var string         $contact_email         Support contact email address
 * @var string         $contact_phone         Support telephone number
 * @var string         $site_logo             Site logo image path
 */
if (!defined('IN_LAVDIN')) {
    exit;
}

// Dynamically fetch contact information & site details
$site_title = e(get_option('site_title', 'Lavdin'));
$contact_email = e(get_option('contact_email', 'info@' . APP_DOMAIN));
$contact_phone = e(get_option('contact_phone', ''));
$site_logo = e(get_option('site_logo', '/favicon.png'));

// Set standard 503 Service Unavailable HTTP header
if (!headers_sent()) {
    http_response_code(503);
    header('Retry-After: 3600'); // Suggest retrying in an hour
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; script-src 'none';");
}
?>
<!DOCTYPE html>
<html lang="sk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>503 - Prebieha údržba systému | <?= $site_title; ?></title>
    <meta name="description"
        content="Na našich systémoch momentálne prebieha plánovaná údržba. Pracujeme na vylepšení služieb pre vás. Vrátime sa čoskoro.">
    <link rel="icon" type="image/png" href="<?= $site_logo; ?>">
    <link rel="shortcut icon" href="<?= $site_logo; ?>">

    <?php
    require_once dirname(__DIR__, 2) . '/Core/Classes/CssLoader.php';
$cssLoader = new CssLoader(defined('APP_VERSION') ? APP_VERSION : '1.0.0', false);
$cssLoader->addVendorStyle('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&amp;family=Outfit:wght@300;400;500;600;700;800&amp;display=swap');
$cssLoader->addVendorStyle('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');
echo $cssLoader->renderPreloads();
echo $cssLoader->renderStyles();
?>

    <style <?= $armor ?? ''; ?>>
        :root {
            --bg-color: #0b0f19;
            --card-bg: rgba(17, 24, 39, 0.7);
            --card-border: rgba(255, 255, 255, 0.08);
            --text-primary: #f3f4f6;
            --text-secondary: #9ca3af;
            --accent-primary: #3b82f6;
            --accent-secondary: #6366f1;
            --glow-color: rgba(59, 130, 246, 0.15);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            background-image:
                radial-gradient(circle at 15% 20%, rgba(99, 102, 241, 0.1) 0%, transparent 40%),
                radial-gradient(circle at 85% 80%, rgba(59, 130, 246, 0.12) 0%, transparent 45%);
            color: var(--text-primary);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            overflow-x: hidden;
            padding: 20px;
        }

        /* Subtle floating background elements */
        .ambient-light {
            position: absolute;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, var(--glow-color) 0%, transparent 70%);
            border-radius: 50%;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1;
            pointer-events: none;
            filter: blur(50px);
        }

        .maintenance-container {
            position: relative;
            z-index: 2;
            max-width: 580px;
            width: 100%;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--card-border);
            border-radius: 3px;
            padding: 48px 40px;
            text-align: center;
            box-shadow:
                0 25px 50px -12px rgba(0, 0, 0, 0.5),
                inset 0 1px 1px rgba(255, 255, 255, 0.05);
            animation: containerFadeIn 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes containerFadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        header {
            margin-bottom: 32px;
        }

        .logo-area {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .logo-image {
            height: 36px;
            width: auto;
            object-fit: contain;
            filter: brightness(0) invert(1);
        }

        .logo-text {
            font-family: 'Outfit', sans-serif;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, #fff 30%, #a5b4fc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Animated Icon Container */
        .icon-animation-container {
            position: relative;
            width: 110px;
            height: 110px;
            margin: 0 auto 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .glow-ring {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 3px;
            border: 2px dashed rgba(99, 102, 241, 0.2);
            animation: spinRing 25s linear infinite;
        }

        @keyframes spinRing {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        .icon-wrapper {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(99, 102, 241, 0.1));
            border: 1px solid rgba(99, 102, 241, 0.25);
            border-radius: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.15);
            animation: pulseIcon 3s ease-in-out infinite;
        }

        @keyframes pulseIcon {

            0%,
            100% {
                transform: scale(1);
                box-shadow: 0 10px 20px rgba(59, 130, 246, 0.15);
            }

            50% {
                transform: scale(1.05);
                box-shadow: 0 15px 30px rgba(99, 102, 241, 0.3);
            }
        }

        .maintenance-icon {
            font-size: 36px;
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: gentleWiggle 4s ease-in-out infinite;
        }

        @keyframes gentleWiggle {

            0%,
            100% {
                transform: rotate(0deg);
            }

            25% {
                transform: rotate(8deg);
            }

            75% {
                transform: rotate(-8deg);
            }
        }

        /* Content Styles */
        h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 32px;
            font-weight: 700;
            line-height: 1.25;
            color: #ffffff;
            margin-bottom: 16px;
            letter-spacing: -0.5px;
        }

        .description {
            font-size: 16px;
            line-height: 1.6;
            color: var(--text-secondary);
            margin-bottom: 36px;
        }

        /* Divider line */
        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--card-border), transparent);
            margin-bottom: 32px;
        }

        /* Contact Details Section */
        .info-grid {
            display: flex;
            flex-direction: column;
            gap: 16px;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        @media (min-width: 480px) {
            .info-grid {
                flex-direction: row;
                gap: 24px;
            }
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            padding: 10px 18px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 3px;
            transition: all 0.2s ease;
        }

        .info-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(99, 102, 241, 0.3);
            transform: translateY(-2px);
        }

        .info-item i {
            color: var(--accent-primary);
            font-size: 16px;
        }

        footer {
            margin-top: 40px;
            font-size: 13px;
            color: rgba(156, 163, 175, 0.5);
        }

        /* Admin bypass hint for Superadmin */
        .admin-login-hint {
            display: inline-block;
            margin-top: 24px;
            font-size: 12px;
            color: rgba(99, 102, 241, 0.6);
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 3px;
            border: 1px dashed rgba(99, 102, 241, 0.2);
            transition: all 0.2s ease;
        }

        .admin-login-hint:hover {
            color: var(--accent-secondary);
            border-color: var(--accent-secondary);
            background: rgba(99, 102, 241, 0.05);
        }
    </style>
</head>

<body id="lavdin-maintenance-page">
    <div class="ambient-light"></div>

    <main class="maintenance-container" id="maintenance-card">
        <header>
            <div class="logo-area">
                <?php if ($site_logo && $site_logo !== '/favicon.png'): ?>
                    <img class="logo-image" id="site-logo-img" src="<?= $site_logo; ?>" alt="<?= $site_title; ?> Logo">
                <?php endif; ?>
            </div>
        </header>

        <div class="icon-animation-container">
            <div class="glow-ring"></div>
            <div class="icon-wrapper">
                <i class="fas fa-screwdriver-wrench maintenance-icon" id="maintenance-action-icon"></i>
            </div>
        </div>

        <h1 id="maintenance-heading">Momentálne vylepšujeme naše systémy</h1>

        <p class="description" id="maintenance-desc">
            Na systéme prebieha plánovaná údržba, aby sme vám priniesli ešte rýchlejší a stabilnejší zážitok. Všetky
            vaše dáta sú v bezpečí. Vrátime sa o chvíľu!
        </p>

        <div class="divider"></div>

        <div class="info-grid" id="contact-info-grid">
            <a href="mailto:<?= $contact_email; ?>" class="info-item" id="contact-email-link">
                <i class="fas fa-envelope"></i>
                <span><?= $contact_email; ?></span>
            </a>
            <?php if (!empty($contact_phone)): ?>
                <a href="tel:<?= str_replace(' ', '', $contact_phone); ?>" class="info-item" id="contact-phone-link">
                    <i class="fas fa-phone"></i>
                    <span><?= e($contact_phone); ?></span>
                </a>
            <?php endif; ?>
        </div>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="/login" class="admin-login-hint" id="admin-bypass-login">
                <i class="fas fa-shield-halved me-1"></i> Administrátorský prístup
            </a>
        <?php endif; ?>

        <footer id="maintenance-footer">
            &copy; <?= date('Y'); ?> <?= $site_title; ?>. Všetky práva vyhradené.
        </footer>
    </main>
</body>

</html>
