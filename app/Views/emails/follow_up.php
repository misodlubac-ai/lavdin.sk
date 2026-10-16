<?php


/**
 * View: emails/follow_up
 * Post-Service Follow-Up & Review Invitation
 *
 * Architectural Role:
 * Post-service satisfaction follow-up thanking clients and inviting them to leave a verified review.
 *
 * Layout Mode:
 * HTML Email table layout.
 *
 * Upstream Rendering Controller:
 * \App\Cron\cron_follow_up via \App\Core\Mail::sendTemplate().
 *
 * Layout & Partial Dependencies:
 * - Master Template: app/Views/emails/default.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $companyName           Tenant business name
 * @var string         $customerName          Client full name
 * @var string         $serviceName           Completed service title
 * @var string         $reviewUrl             Direct link to submit service review
 * @var string         $logoUrl               Context variable
 * @var string         $font                  Context variable
 * @var string         $couponHtml            Context variable
 * @var string         $bookAgainUrl          Context variable
 * @var string|int     $year                  Context variable
 * @var string         $unsubscribeHtml       Context variable
 */
?>
<!DOCTYPE html>
<html lang='sk' xmlns='http://www.w3.org/1999/xhtml'>
<head>
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Ako sa Vám páčilo? - <?= $companyName ?></title>
    <!--[if mso]><style type='text/css'>body, table, td { font-family: Arial, sans-serif !important; }</style><![endif]-->
</head>
<body style='margin: 0; padding: 0; background-color: #f0f4f8; -webkit-font-smoothing: antialiased;'>
    <div style='display: none; max-height: 0; overflow: hidden; font-size: 1px; line-height: 1px; color: #f0f4f8;'>Ako sa Vám páčila návšteva u <?= $companyName ?>? Ohodnoťte nás!</div>
    
    <table role='presentation' width='100%' border='0' cellspacing='0' cellpadding='0' style='background-color: #f0f4f8;'>
        <tr>
            <td align='center' style='padding: 40px 16px;'>
                <table role='presentation' width='600' border='0' cellspacing='0' cellpadding='0' style='max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 3px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.06);'>
                    
                    <!-- Header -->
                    <tr>
                        <td bgcolor='#1e3a5f' style='background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 40%, #1d4ed8 100%); padding: 32px 40px 28px; text-align: center;'>
                            <img src='<?= $logoUrl ?>' alt='Lavdin' width='110' style='height: auto; max-height: 32px; filter: brightness(10);'>
                        </td>
                    </tr>
                    
                    <!-- Purple accent (feedback = engagement) -->
                    <tr>
                        <td style='height: 4px; background: linear-gradient(90deg, #3b82f6 0%, #2563eb 50%, #3b82f6 100%); font-size: 0; line-height: 0;'>&nbsp;</td>
                    </tr>
                    
                    <!-- Icon + Title -->
                    <tr>
                        <td style='padding: 44px 40px 0; text-align: center; font-family: <?= $font ?>;'>
                            <div style='width: 64px; height: 64px; margin: 0 auto 24px; background: linear-gradient(135deg, #ede9fe 0%, #ddd6fe 100%); border-radius: 3px; line-height: 64px; font-size: 28px;'>
                                &#11088;
                            </div>
                            <h1 style='margin: 0 0 12px; color: #0f172a; font-size: 24px; font-weight: 800; letter-spacing: -0.3px;'>Ako sa Vám páčilo?</h1>
                            <p style='margin: 0 0 8px; color: #64748b; font-size: 15px; line-height: 1.6;'>
                                Dobrý deň, <strong><?= $customerName ?></strong>!
                            </p>
                            <p style='margin: 0 0 32px; color: #64748b; font-size: 15px; line-height: 1.6;'>
                                Ďakujeme za Vašu návštevu u <strong><?= $companyName ?></strong> — služba <strong><?= $serviceName ?></strong>. Budeme radi, ak nám poviete, ako sa Vám páčilo.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Star Rating Visual -->
                    <tr>
                        <td style='padding: 0 40px 8px; text-align: center; font-family: <?= $font ?>;'>
                            <a href='<?= $reviewUrl ?>' target='_blank' style='text-decoration: none; font-size: 36px; letter-spacing: 4px;'>&#9733;&#9733;&#9733;&#9733;&#9733;</a>
                        </td>
                    </tr>
                    
                    <!-- Review CTA Button -->
                    <tr>
                        <td style='padding: 16px 40px 24px;' align='center'>
                            <table border='0' cellspacing='0' cellpadding='0'>
                                <tr>
                                    <td align='center' style='border-radius: 0.5rem; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);' bgcolor='#3b82f6'>
                                        <a href='<?= $reviewUrl ?>' target='_blank' style='display: inline-block; padding: 16px 40px; font-family: <?= $font ?>; font-size: 15px; font-weight: 700; color: #ffffff; text-decoration: none; border-radius: 0.5rem; letter-spacing: 0.3px;'>
                                            &#9733; Napísať hodnotenie &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <?= $couponHtml ?>
                    
                    <!-- Book Again CTA -->
                    <tr>
                        <td style='padding: 0 40px 36px;' align='center'>
                            <table border='0' cellspacing='0' cellpadding='0'>
                                <tr>
                                    <td align='center' style='border-radius: 0.5rem; border: 2px solid #2563eb;' bgcolor='#ffffff'>
                                        <a href='<?= $bookAgainUrl ?>' target='_blank' style='display: inline-block; padding: 12px 32px; font-family: <?= $font ?>; font-size: 13px; font-weight: 700; color: #2563eb; text-decoration: none; border-radius: 0.5rem;'>
                                            &#128197; Rezervovať znova
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Divider -->
                    <tr>
                        <td style='padding: 0 40px;'>
                            <div style='height: 1px; background: linear-gradient(90deg, transparent, #e2e8f0 20%, #e2e8f0 80%, transparent);'></div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style='padding: 20px 40px 12px; text-align: center; font-family: <?= $font ?>;'>
                            <div style='color: #0f172a; font-weight: 800; font-size: 14px; letter-spacing: 1.5px; margin-bottom: 8px;'><?= strtoupper(APP_DOMAIN) ?></div>
                            <div style='color: #94a3b8; font-size: 12px; line-height: 1.6;'>
                                © <?= $year ?> <?= ucfirst(APP_DOMAIN) ?> — Všetky práva vyhradené.
                            </div>
                        </td>
                    </tr>
                    <?= $unsubscribeHtml ?>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>"