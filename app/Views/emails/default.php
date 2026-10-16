<?php


/**
 * View: emails/default
 * Base Transactional Email Wrapper
 *
 * Architectural Role:
 * Master transactional email layout providing responsive, client-compatible container,
 * header branding, primary message body, button call-to-action, and legal footer.
 *
 * Layout Mode:
 * HTML Email table layout compatible with major desktop and mobile email clients.
 *
 * Upstream Rendering Controller:
 * \App\Core\Mail::sendTemplate().
 *
 * Layout & Partial Dependencies:
 * - Mailer Engine: App\Core\Mail
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $subject               Email subject line
 * @var string         $title                 Email title / headline
 * @var string         $logoUrl               Absolute URL to tenant or platform logo
 * @var string         $font                  Primary email typography font family
 * @var string         $content               Rendered HTML message content
 * @var string         $buttonHtml            Call-to-action button HTML snippet
 * @var string|int     $year                  Current copyright year
 */
?>
<!DOCTYPE html>
<html lang='sk' xmlns='http://www.w3.org/1999/xhtml'>
<head>
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <meta http-equiv='X-UA-Compatible' content='IE=edge'>
    <title><?= htmlspecialchars($subject) ?></title>
    <!--[if mso]>
    <style type='text/css'>
        body, table, td { font-family: Arial, sans-serif !important; }
    </style>
    <![endif]-->
</head>
<body style='margin: 0; padding: 0; background-color: #f0f4f8; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale;'>
    <div style='display: none; max-height: 0; overflow: hidden; font-size: 1px; line-height: 1px; color: #f0f4f8;'><?= htmlspecialchars($title) ?></div>
    
    <table role='presentation' width='100%' border='0' cellspacing='0' cellpadding='0' style='background-color: #f0f4f8;'>
        <tr>
            <td align='center' style='padding: 40px 16px;'>
                <table role='presentation' width='600' border='0' cellspacing='0' cellpadding='0' style='max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 3px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.06), 0 1px 4px rgba(0,0,0,0.04);'>
                    
                    <!-- Gradient Header -->
                    <tr>
                        <td bgcolor='#1e3a5f' style='background-color: #1e3a5f; background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 40%, #1d4ed8 100%); padding: 32px 40px 28px; text-align: center;'>
                            <img src='<?= $logoUrl ?>' alt='Lavdin' width='110' style='height: auto; max-height: 32px; margin-bottom: 0;'>
                        </td>
                    </tr>
                    
                    <!-- Accent Line -->
                    <tr>
                        <td style='height: 4px; background: linear-gradient(90deg, #2563eb 0%, #2563eb 50%, #2563eb 100%); font-size: 0; line-height: 0;'>&nbsp;</td>
                    </tr>
                    
                    <!-- Body -->
                    <tr>
                        <td style='padding: 44px 40px 20px; font-family: <?= $font ?>;'>
                            <h1 style='margin: 0 0 24px; color: #0f172a; font-size: 24px; font-weight: 800; line-height: 1.3; letter-spacing: -0.3px;'><?= $title ?></h1>
                            <div style='color: #475569; font-size: 15px; line-height: 1.7;'>
                                <?= $content ?>
                            </div>
                            <?= $buttonHtml ?>
                        </td>
                    </tr>
                    
                    <!-- Divider -->
                    <tr>
                        <td style='padding: 0 40px;'>
                            <div style='height: 1px; background: linear-gradient(90deg, transparent, #e2e8f0 20%, #e2e8f0 80%, transparent); margin: 12px 0;'></div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style='padding: 20px 40px 32px; text-align: center; font-family: <?= $font ?>;'>
                            <div style='color: #0f172a; font-weight: 800; font-size: 14px; letter-spacing: 1.5px; margin-bottom: 8px;'><?= strtoupper(APP_DOMAIN) ?></div>
                            <div style='color: #94a3b8; font-size: 12px; line-height: 1.6;'>
                                © <?= $year ?> <?= ucfirst(APP_DOMAIN) ?> — Všetky práva vyhradené.
                            </div>
                            <div style='color: #cbd5e1; font-size: 11px; margin-top: 12px;'>
                                Tento e-mail bol odoslaný automaticky. Prosím, neodpovedajte naň.
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>"