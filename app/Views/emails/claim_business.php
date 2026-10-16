<?php

/**
 * View: emails/claim_business
 * Business Listing Claim Invitation
 *
 * Architectural Role:
 * Transactional notification inviting business owners to claim and verify their pre-listed salon profile.
 *
 * Layout Mode:
 * HTML Email table layout.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminCompaniesController via \App\Core\Mail.
 *
 * Layout & Partial Dependencies:
 * - Master Template: app/Views/emails/default.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $companyName           Name of the business being claimed
 * @var string         $claimUrl              Secure one-time verification claim link
 */
use App\Models\Media;

/**
 * @var string $companyName
 * @var string $companyType
 * @var string $imageUrl
 * @var string $detailsHtml
 * @var string $tagsHtml
 * @var string $rightColumnHtml
 * @var string $font
 * @var string $logoUrl
 * @var string|int $year
 * @var string|null $customText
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
    <title>Vaša prevádzka na <?= ucfirst(APP_DOMAIN) ?></title>
    <!--[if mso]>
    <style type='text/css'>
        body, table, td { font-family: Arial, sans-serif !important; }
    </style>
    <![endif]-->
    <style type='text/css'>
        body,
        table,
        td {
            word-break: break-word;
        }

        img {
            max-width: 100%;
            height: auto;
        }

        @media screen and (max-width: 600px) {
            .mobile-full {
                display: block !important;
                width: 100% !important;
            }

            .mobile-hide {
                display: none !important;
            }

            .content-pad {
                padding: 24px !important;
            }

            .hero-title {
                font-size: 24px !important;
            }

            .benefits-table td {
                display: block !important;
                width: 100% !important;
                border-bottom: 1px solid #f1f5f9;
            }

            .benefits-table td.divider {
                display: none !important;
            }
        }
    </style>
</head>

<body
    style='margin: 0; padding: 0; background-color: #ffffff !important; -webkit-font-smoothing: antialiased; width: 100%;'>
    <div style='display: none; max-height: 0; overflow: hidden; font-size: 1px; line-height: 1px; color: #ffffff;'>
        Vaša firma vo vyhľadávači služieb lavdin.sk
        <?= htmlspecialchars($companyName) ?> jedným kliknutím. Stačí 1
        klik, nastavenie hesla a ste live.
    </div>

    <table role='presentation' width='100%' border='0' cellspacing='0' cellpadding='0'
        style='background-color: #ffffff !important;'>
        <tr>
            <td align='center' style='padding: 20px 16px 40px;'>
                <table role='presentation' border='0' cellspacing='0' cellpadding='0' style='max-width: 640px; width: 100%; background-color: #ffffff; border-radius: 0.5rem; overflow: hidden; box-shadow: 0 12px 48px rgba(0,0,0,0.06); table-layout: fixed; border: 1px solid #e2e8f0;'>
                    <!-- NEW ELEGANT LIGHT HERO -->
                    <tr>
                        <td bgcolor=' #1e3a5f'
                    style='background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 40%, #1d4ed8 100%); padding: 48px 40px; text-align: center;'>

                    <!-- Small badge -->
                    <div
                        style='display: inline-block; padding: 6px 16px; border-radius: 0.5rem; background-color: rgba(255, 255, 255, 0.15); color: #ffffff; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; font-family: <?= $font ?>; margin-bottom: 24px; border: 1px solid rgba(255, 255, 255, 0.2);'>
                        Profil v katalógu je zadarmo
                    </div>

                    <img src='<?= Media::getUrl("/assets/images/brand/lavdin.png?v=2") ?>' alt='Lavdin'
                        style='max-height: 28px; width: auto; margin-bottom: 32px; display: block; margin-left: auto; margin-right: auto;'>

                    <h1 class="hero-title"
                        style='margin: 0 0 16px 0; font-family: <?= $font ?>; font-size: 26px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px; line-height: 1.3;'>
                        Vaša firma vo vyhľadávači služieb <span style='color: #60a5fa;'>lavdin.sk</span> jedným
                        kliknutím.
                    </h1>

                    <p
                        style='margin: 0; font-family: <?= $font ?>; font-size: 15px; color: #94a3b8; line-height: 1.6; max-width: 480px; margin-left: auto; margin-right: auto;'>
                        Nemusíte nič zdĺhavo vypisovať ani nastavovať.
                        Stačí potvrdiť zaradenie a vaša prevádzka
                        sa môže začať zobrazovať ľuďom,
                        ktorí hľadajú služby vo vašom okolí.
                    </p>

            </td>
        </tr>

        <!-- BENEFITS ROW -->
        <tr>
            <td style='background-color: #ffffff; padding: 24px 20px; border-bottom: 1px solid #f4f4f5;'>
                <table role='presentation' width='100%' border='0' cellspacing='0' cellpadding='0'
                    class="benefits-table">
                    <tr>
                        <!-- Benefit 1 -->
                        <td align='center' width='33%'
                            style='padding: 12px 8px; vertical-align: top; font-family: <?= $font ?>;'>
                            <div
                                style='width: 32px; height: 32px; border-radius: 50%; background-color: #eff6ff; color: #3b82f6; line-height: 32px; text-align: center; margin-bottom: 12px; font-size: 14px;'>
                                &#9733;
                            </div>
                            <div style='color: #0f172a; font-size: 13px; font-weight: 700; margin-bottom: 4px;'>
                                Viac zákazníkov</div>
                            <div style='color: #64748b; font-size: 11px;'>z vášho okolia</div>
                        </td>

                        <!-- Divider -->
                        <td class="divider" width='1' style='background-color: #f1f5f9;'></td>

                        <!-- Benefit 2 -->
                        <td align='center' width='33%'
                            style='padding: 12px 8px; vertical-align: top; font-family: <?= $font ?>;'>
                            <div
                                style='width: 32px; height: 32px; border-radius: 50%; background-color: #f0fdfa; color: #0d9488; line-height: 32px; text-align: center; margin-bottom: 12px; font-size: 14px;'>
                                &#9201;
                            </div>
                            <div style='color: #0f172a; font-size: 13px; font-weight: 700; margin-bottom: 4px;'>
                                Aktivácia za</div>
                            <div style='color: #64748b; font-size: 11px;'>menej než 1 minútu</div>
                        </td>

                        <!-- Divider -->
                        <td class="divider" width='1' style='background-color: #f1f5f9;'></td>

                        <!-- Benefit 3 -->
                        <td align='center' width='33%'
                            style='padding: 12px 8px; vertical-align: top; font-family: <?= $font ?>;'>
                            <div
                                style='width: 32px; height: 32px; border-radius: 50%; background-color: #fcfdf5; color: #84cc16; line-height: 32px; text-align: center; margin-bottom: 12px; font-size: 14px;'>
                                &#10003;
                            </div>
                            <div style='color: #0f172a; font-size: 13px; font-weight: 700; margin-bottom: 4px;'>
                                Zadarmo</div>
                            <div style='color: #64748b; font-size: 11px;'>
                                0 €, bez skrytých poplatkov
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

    <!-- Spacer -->
    <tr>
        <td style="padding-top: 32px; background-color: #ffffff;"></td>
    </tr><?php
    if (!empty($customText)): ?>
        <!-- Custom Text / Note -->
        <tr>
            <td class="content-pad" style='padding: 0 40px 32px; font-family: <?= $font ?>; background-color: #ffffff;'>
                <div
                    style='background-color: #fffbeb; padding: 20px 24px; color: #92400e; font-size: 14px; line-height: 1.6; text-align: left; border-left: 4px solid #3b82f6;'>
                    <?= nl2br(htmlspecialchars($customText)) ?>
                </div>
            </td>
        </tr>
    <?php endif; ?>

    <!-- Main Content Card (The Profile Box) -->
    <tr>
        <td class="content-pad" style='padding: 0 40px 48px; background-color: #ffffff;' align='center'>
            <table width='100%' border='0' cellspacing='0' cellpadding='0'
                style='max-width: 480px; background-color: #ffffff; border-radius: 0.5rem; border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(0,0,0,0.02); overflow: hidden;'>
                <tr>
                    <td style='padding: 32px 24px 24px; text-align: center;'>
                        <img src='<?= $imageUrl ?>'
                            style='display: block; width: auto; max-width: 80px; max-height: 80px; margin: 0 auto 20px auto; border-radius: 0.5rem; border: 1px solid #f1f5f9;'
                            alt='Profil' />

                        <div
                            style='display: inline-block; margin-bottom: 8px; color: #2563eb; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; font-family: <?= $font ?>;'>
                            Ukážkový profil
                        </div>

                        <h2
                            style='margin: 0 0 4px 0; font-size: 20px; font-weight: 800; color: #09090b; letter-spacing: -0.3px; font-family: <?= $font ?>;'>
                            <?= $companyName ?>
                        </h2>
                        <div
                            style='color: #71717a; font-size: 13px; font-weight: 500; margin-bottom: 24px; font-family: <?= $font ?>;'>
                            <?= $companyType ?>
                        </div>
                        <!-- Details from Mail.php -->
                        <table border='0' cellspacing='0' cellpadding='0' align='center'
                            style='margin: 0 auto 20px auto; width: 100%;'>
                            <tr>
                                <td align='center'>
                                    <?= $detailsHtml ?>
                                </td>
                            </tr>
                        </table>

                        <div style='text-align: center;'>
                            <?= $tagsHtml ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style='background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 32px 24px;'>
                        <!-- Buttons from Mail.php -->
                        <?= $rightColumnHtml ?>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <!-- Footer -->
    <tr>
        <td
            style='padding: 32px 40px; background-color: #f8fafc; border-top: 1px solid #f1f5f9; text-align: center; font-family: <?= $font ?>;'>
            <div style='color: #94a3b8; font-size: 12px; line-height: 1.6; margin-bottom: 24px;'>
                Ak si myslíte, že tento e-mail nie je určený pre vás, jednoducho ho ignorujte.<br>
                Tento bezpečný odkaz je vygenerovaný výhradne pre
                <strong><?= htmlspecialchars($companyName) ?></strong>.
            </div>

            <div>
                <div
                    style='color: #334155; font-weight: 700; font-size: 14px; letter-spacing: 1px; margin-bottom: 6px;'>
                    <?= strtoupper(APP_DOMAIN) ?>
                </div>
                <div style='color: #94a3b8; font-size: 11px;'>
                    © <?= date('Y') ?> <?= ucfirst(APP_DOMAIN) ?> — Všetky práva vyhradené.
                </div>
            </div>
        </td>
    </tr>
    </table>
    </td>
    </tr>
    </table>
</body>

</html>