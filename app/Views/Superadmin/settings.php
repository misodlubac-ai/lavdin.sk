<?php



/**
 * View: Superadmin/settings
 * Superadmin Global Platform Configuration
 *
 * Architectural Role:
 * Global platform parameters editor for payment gateways, default locale, SMTP credentials, and security toggles.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminSettingsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $settings              Global configuration dictionary
 * @var string         $current_csrf_token    CSRF protection token
 * @var string         $active_tab            Context variable
 * @var string         $message               Context variable
 * @var array          $messages              Context variable
 * @var array          $errors                Context variable
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h1 class="h3 fw-bolder mb-1"><i class="fas fa-satellite-dish text-primary me-2"></i>Nastavenia systému</h1>
            <p class="text-muted mb-0 opacity-75">Konfigurácia globálnych parametrov a správania platformy.</p>
        </div>
    </div>

    <?= $message ?? '' ?>

    <?php if (!empty($messages)): ?>
        <?php foreach ($messages as $msg): ?>
            <div class="alert alert-info mt-2 border-0 shadow-sm"><i class="fas fa-info-circle me-2"></i> <?= htmlspecialchars($msg) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger mt-2 border-0 shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-4" id="settingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'global' ? 'active fw-bold' : 'text-muted' ?>" href="?tab=global">
                <i class="fas fa-globe me-2"></i> Globálne
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'seo' ? 'active fw-bold' : 'text-muted' ?>" href="?tab=seo">
                <i class="fas fa-search me-2"></i> SEO & Právne
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'system' ? 'active fw-bold' : 'text-muted' ?>" href="?tab=system">
                <i class="fas fa-cogs me-2"></i> Systém & Bezpečnosť
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'smtp' ? 'active fw-bold' : 'text-muted' ?>" href="?tab=smtp">
                <i class="fas fa-envelope me-2"></i> SMTP & Stripe
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'tools' ? 'active fw-bold' : 'text-muted' ?>" href="?tab=tools">
                <i class="fas fa-wrench me-2"></i> Nástroje
            </a>
        </li>
    </ul>

    <div class="card glass-card border-0 mb-5">
        <div class="card-body p-4">
            <form method="POST" action="?tab=<?= htmlspecialchars($active_tab) ?>">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                <?php if ($active_tab === 'global'): ?>
                    <h5 class="fw-bold mb-4">Základné informácie</h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">Názov stránky</label>
                            <input type="text" name="site_title" class="form-control" value="<?= htmlspecialchars(get_option('site_title', '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">URL Loga</label>
                            <input type="text" name="site_logo" class="form-control" value="<?= htmlspecialchars(get_option('site_logo', '')) ?>" placeholder="/assets/images/brand/lavdin.png">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Kontaktný Email</label>
                            <input type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars(get_option('contact_email', '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Kontaktný Telefón</label>
                            <input type="text" name="contact_phone" class="form-control" value="<?= htmlspecialchars(get_option('contact_phone', '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Lokácia / Adresa</label>
                            <input type="text" name="contact_location" class="form-control" value="<?= htmlspecialchars(get_option('contact_location', '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">Počet položiek v katalógu na stranu</label>
                            <input type="number" name="katalog_items_per_page" class="form-control" value="<?= htmlspecialchars(get_option('katalog_items_per_page', '12')) ?>">
                        </div>
                    </div>
                <?php elseif ($active_tab === 'seo'): ?>
                    <h5 class="fw-bold mb-4">SEO Parametre</h5>
                    <div class="row g-4 mb-5">
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">SEO Title Prefix</label>
                            <input type="text" name="seo_title_prefix" class="form-control" value="<?= htmlspecialchars(get_option('seo_title_prefix', '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">Podtitulok (Hero)</label>
                            <input type="text" name="hero_subtitle" class="form-control" value="<?= htmlspecialchars(get_option('hero_subtitle', '')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-semibold">Meta Popis</label>
                            <textarea name="seo_meta_description" class="form-control" rows="2"><?= htmlspecialchars(get_option('seo_meta_description', '')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-semibold">Popis v pätke (Footer)</label>
                            <textarea name="footer_description" class="form-control" rows="2"><?= htmlspecialchars(get_option('footer_description', '')) ?></textarea>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-4">Analytika & Sledovanie</h5>
                    <div class="row g-4 mb-5">
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Google Tag Manager ID</label>
                            <input type="text" name="google_tag_manager_id" class="form-control" value="<?= htmlspecialchars(get_option('google_tag_manager_id', '')) ?>" placeholder="GTM-XXXXXX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Google Analytics ID</label>
                            <input type="text" name="google_analytics_id" class="form-control" value="<?= htmlspecialchars(get_option('google_analytics_id', '')) ?>" placeholder="G-XXXXXXXXXX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Google Ads ID (Konverzie)</label>
                            <input type="text" name="google_ads_id" class="form-control" value="<?= htmlspecialchars(get_option('google_ads_id', 'AW-18373063593')) ?>" placeholder="AW-XXXXXXXXXX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Facebook Pixel ID</label>
                            <input type="text" name="fb_pixel_id" class="form-control" value="<?= htmlspecialchars(get_option('fb_pixel_id', '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Sociálne siete: Facebook</label>
                            <input type="text" name="social_facebook" class="form-control" value="<?= htmlspecialchars(get_option('social_facebook', '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Sociálne siete: Instagram</label>
                            <input type="text" name="social_instagram" class="form-control" value="<?= htmlspecialchars(get_option('social_instagram', '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Sociálne siete: LinkedIn</label>
                            <input type="text" name="social_linkedin" class="form-control" value="<?= htmlspecialchars(get_option('social_linkedin', '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Sociálne siete: TikTok</label>
                            <input type="text" name="social_tiktok" class="form-control" value="<?= htmlspecialchars(get_option('social_tiktok', '')) ?>">
                        </div>
                    </div>

                    <h5 class="fw-bold mb-4">Právne URL Adresy</h5>
                    <div class="row g-4">
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Obchodné podmienky (TOS)</label>
                            <input type="text" name="legal_tos_url" class="form-control" value="<?= htmlspecialchars(get_option('legal_tos_url', '/terms')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Ochrana súkromia (Privacy)</label>
                            <input type="text" name="legal_privacy_url" class="form-control" value="<?= htmlspecialchars(get_option('legal_privacy_url', '/privacy')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Cookies</label>
                            <input type="text" name="legal_cookies_url" class="form-control" value="<?= htmlspecialchars(get_option('legal_cookies_url', '/cookies')) ?>">
                        </div>
                    </div>

                <?php elseif ($active_tab === 'system'): ?>
                    <h5 class="fw-bold mb-4">Systémové nastavenia</h5>
                    <div class="row g-4 mb-5">
                        <div class="col-12">
                            <div class="form-check form-switch fs-5 mb-2">
                                <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenance_mode" <?= get_option('maintenance_mode', '0') == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fs-6 fw-bold" for="maintenance_mode">Režim údržby</label>
                                <div class="text-muted small" style="font-size: 0.8rem;">Zamedzí prístup užívateľom na stránku a zobrazí stránku údržby.</div>
                            </div>
                            <div class="form-check form-switch fs-5 mb-2">
                                <input class="form-check-input" type="checkbox" name="sys_enable_cache" id="sys_enable_cache" <?= get_option('sys_enable_cache', '0') == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fs-6 fw-bold" for="sys_enable_cache">Zapnúť vyrovnávaciu pamäť (Cache)</label>
                                <div class="text-muted small" style="font-size: 0.8rem;">Zrýchli načítavanie stránky pre návštevníkov.</div>
                            </div>
                            <div class="form-check form-switch fs-5 mb-2">
                                <input class="form-check-input" type="checkbox" name="sys_debug_mode" id="sys_debug_mode" <?= get_option('sys_debug_mode', '0') == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fs-6 text-danger fw-bold" for="sys_debug_mode">Debug Režim</label>
                                <div class="text-muted small" style="font-size: 0.8rem;">Zobrazí chybové hlásenia. Zapínajte len pri vývoji alebo hľadaní chýb.</div>
                            </div>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-4">Bezpečnosť</h5>
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="form-check form-switch fs-5 mb-2">
                                <input class="form-check-input" type="checkbox" name="sec_force_2fa" id="sec_force_2fa" <?= get_option('sec_force_2fa', '0') == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fs-6 fw-bold" for="sec_force_2fa">Vynútiť 2FA pre administrátorov</label>
                            </div>
                            <div class="form-check form-switch fs-5 mb-2">
                                <input class="form-check-input" type="checkbox" name="sec_strong_passwords" id="sec_strong_passwords" <?= get_option('sec_strong_passwords', '0') == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fs-6 fw-bold" for="sec_strong_passwords">Vynútiť silné heslá</label>
                            </div>
                        </div>
                    </div>

                <?php elseif ($active_tab === 'smtp'): ?>
                    <h5 class="fw-bold mb-4">SMTP Nastavenia odosielania</h5>
                    <div class="row g-4 mb-5">
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">SMTP Host</label>
                            <input type="text" name="smtp_host" class="form-control" value="<?= htmlspecialchars(get_option('smtp_host', '')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small fw-semibold">SMTP Port</label>
                            <input type="number" name="smtp_port" class="form-control" value="<?= htmlspecialchars(get_option('smtp_port', '587')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small fw-semibold">Zabezpečenie</label>
                            <select name="smtp_secure" class="form-select">
                                <option value="tls" <?= get_option('smtp_secure', 'tls') === 'tls' ? 'selected' : '' ?>>TLS</option>
                                <option value="ssl" <?= get_option('smtp_secure', '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                <option value="" <?= get_option('smtp_secure', '') === '' ? 'selected' : '' ?>>Žiadne</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">SMTP Užívateľ</label>
                            <input type="text" name="smtp_user" class="form-control" value="<?= htmlspecialchars(get_option('smtp_user', '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">SMTP Heslo</label>
                            <input type="password" name="smtp_pass" class="form-control" value="<?= get_option('smtp_pass', '') ? 'ze_sa_nehanbis' : '' ?>" placeholder="Zadajte nové heslo pre zmenu">
                        </div>
                    </div>

                    <h5 class="fw-bold mb-4">Stripe Platby</h5>
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">Stripe Secret Key</label>
                            <input type="password" name="stripe_secret_key" class="form-control" value="<?= get_option('stripe_secret_key', '') ? 'ze_sa_nehanbis' : '' ?>" placeholder="sk_test_...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small fw-semibold">Stripe Webhook Secret</label>
                            <input type="password" name="stripe_webhook_secret" class="form-control" value="<?= get_option('stripe_webhook_secret', '') ? 'ze_sa_nehanbis' : '' ?>" placeholder="whsec_...">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label text-muted small fw-semibold">Default Price ID (Fallback)</label>
                            <input type="text" name="stripe_price_id" class="form-control" value="<?= htmlspecialchars(get_option('stripe_price_id', '')) ?>" placeholder="price_...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Starter Price ID</label>
                            <input type="text" name="stripe_price_id_starter" class="form-control" value="<?= htmlspecialchars(get_option('stripe_price_id_starter', '')) ?>" placeholder="price_...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Pro Price ID</label>
                            <input type="text" name="stripe_price_id_pro" class="form-control" value="<?= htmlspecialchars(get_option('stripe_price_id_pro', '')) ?>" placeholder="price_...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-semibold">Ultimate Price ID</label>
                            <input type="text" name="stripe_price_id_ultimate" class="form-control" value="<?= htmlspecialchars(get_option('stripe_price_id_ultimate', '')) ?>" placeholder="price_...">
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-12">
                            <div class="form-check form-switch fs-5 mb-2">
                                <input class="form-check-input" type="checkbox" name="stripe_debug" id="stripe_debug" <?= get_option('stripe_debug', '0') == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fs-6 fw-bold" for="stripe_debug">Stripe Debug Logovanie</label>
                                <div class="text-muted small" style="font-size: 0.8rem;">Ukladá Stripe požiadavky do logu pre riešenie problémov.</div>
                            </div>
                            <div class="form-check form-switch fs-5 mb-2">
                                <input class="form-check-input" type="checkbox" name="stripe_mock_payment" id="stripe_mock_payment" <?= get_option('stripe_mock_payment', '0') == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fs-6 fw-bold text-warning" for="stripe_mock_payment">Mock Platby (Testovací Režim)</label>
                                <div class="text-muted small" style="font-size: 0.8rem;">Simuluje platobnú bránu bez skutočného Stripe napojenia.</div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($active_tab === 'tools'): ?>
                    <h5 class="fw-bold mb-4">Nástroje administrátora</h5>
                    <p class="text-muted mb-4">V tejto sekcii môžete spúšťať manuálne akcie a diagnostiku systému.</p>

                    <div class="row g-4">
                        <!-- We will let these be handled by forms inside the actions, or just placeholder text if we don't implement full SuperAdminDebug logic here -->
                        <div class="col-md-6">
                            <div class="card border-0">
                                <div class="card-body">
                                    <h6 class="fw-bold"><i class="fas fa-database text-primary me-2"></i> SQL Príkazový Riadok</h6>
                                    <p class="small text-muted">Umožňuje spustiť priame SQL dotazy do databázy. Používajte s mimoriadnou opatrnosťou.</p>
                                    <button type="submit" name="action" value="run_sql" class="btn btn-outline-primary btn-sm disabled" title="Funkcia čoskoro dostupná">Otvoriť SQL Konzolu</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0">
                                <div class="card-body">
                                    <h6 class="fw-bold"><i class="fas fa-trash-alt text-danger me-2"></i> Premazať Stripe Log</h6>
                                    <p class="small text-muted">Vymaže obsah súboru stripe_debug.log.</p>
                                    <a href="?tab=tools&clear_stripe_log=1" class="btn btn-outline-danger btn-sm js-confirm-action" data-confirm-msg="Naozaj vymazať Stripe logy?">Vymazať Stripe Log</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 mt-4">
                            <h6 class="fw-bold mb-3">Váš PGP Verejný Kľúč</h6>
                            <textarea name="pgp_public_key" class="form-control font-monospace" rows="4" placeholder="Vložte váš PGP Public Key začínajúci na -----BEGIN PGP PUBLIC KEY BLOCK-----"><?= htmlspecialchars($pgpKey ?? '') ?></textarea>
                            <div class="text-muted small mt-1">Tento kľúč môže byť použitý na šifrovanie citlivých upozornení zasielaných na váš email.</div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="mt-5 text-end">
                    <button type="submit" class="btn btn-primary px-5 py-2 shadow-sm fw-bold">
                        <i class="fas fa-save me-2"></i> Uložiť nastavenia
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

