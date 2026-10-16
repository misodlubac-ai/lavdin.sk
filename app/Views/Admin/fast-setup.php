<?php



/**
 * View: Admin/fast-setup
 * Salon Fast Launch Onboarding Wizard
 *
 * Architectural Role:
 * Initial setup wizard allowing new salon owners to configure opening hours, initial services, staff, and business profile in under 5 minutes.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminFastSetupController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_superadmin         Whether user has superadmin rights
 * @var array          $categories            Marketplace service categories
 * @var array          $services              Default service templates
 * @var string         $current_csrf_token    CSRF protection token
 * @var array          $days                  Context variable
 * @var array          $employees             Context variable
 * @var string         $has_manage_employees  Context variable
 * @var string         $opt_auto_confirm      Context variable
 * @var string         $opt_currency          Context variable
 * @var string         $opt_timezone          Context variable
 * @var string         $opt_max_advance       Context variable
 * @var string         $opt_time_step         Context variable
 * @var string         $has_manage_settings   Context variable
 * @var string         $csrf_token            Context variable
 * @var bool           $has_website           Context variable
 * @var bool           $only_catalog          Context variable
 * @var bool           $has_booking           Context variable
 */
?>

<div class="container-fluid page-container-standard dash-fade-in">
    <div class="fs-wizard-wrapper">
        <!-- HERO -->
        <div class="fs-hero">
            <div class="fs-hero-inner">
                <div class="fs-hero-badge">
                    <i class="fas fa-bolt"></i> RÝCHLE NASTAVENIE
                </div>
                <h1 class="fs-hero-title">Pripravte svoju prevádzku<br><span style="color: #93c5fd;">za pár minút</span>
                </h1>
                <p class="fs-hero-subtitle">Prejdite si 6 jednoduchých krokov a vaša stránka bude pripravená prijímať
                    zákazníkov. Všetko môžete kedykoľvek upraviť v plných nastaveniach.</p>
            </div>

            <!-- PROGRESS BAR -->
            <div class="fs-progress-wrapper">
                <div class="fs-progress-track" id="fsProgressTrack">
                    <div class="fs-progress-step active" data-step="1" id="fsProg1">
                        <div class="fs-step-dot">1</div>
                        <span class="fs-step-label">Profil</span>
                    </div>
                    <div class="fs-step-connector" id="fsConn1"></div>
                    <div class="fs-progress-step" data-step="2" id="fsProg2">
                        <div class="fs-step-dot">2</div>
                        <span class="fs-step-label">Obsah</span>
                    </div>
                    <div class="fs-step-connector" id="fsConn2"></div>
                    <div class="fs-progress-step" data-step="3" id="fsProg3">
                        <div class="fs-step-dot">3</div>
                        <span class="fs-step-label">Hodiny</span>
                    </div>
                    <div class="fs-step-connector" id="fsConn3"></div>
                    <div class="fs-progress-step" data-step="4" id="fsProg4">
                        <div class="fs-step-dot">4</div>
                        <span class="fs-step-label">Služby</span>
                    </div>
                    <div class="fs-step-connector" id="fsConn4"></div>
                    <div class="fs-progress-step" data-step="5" id="fsProg5">
                        <div class="fs-step-dot">5</div>
                        <span class="fs-step-label">Tím</span>
                    </div>
                    <div class="fs-step-connector" id="fsConn5"></div>
                    <div class="fs-progress-step" data-step="6" id="fsProg6">
                        <div class="fs-step-dot">6</div>
                        <span class="fs-step-label">Nastavenia & Vzhľad</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- CONTENT -->
        <div class="fs-content-area">

            <!-- ══ STEP 1: Company Profile ══ -->
            <div class="fs-step-card active" id="fsStep1">
                <div class="fs-step-header">
                    <div class="fs-step-icon"><i class="fas fa-store"></i></div>
                    <div>
                        <div class="fs-step-title">Firemný profil</div>
                        <div class="fs-step-desc">Základné informácie o vašom podnikaní.</div>
                    </div>
                </div>

                    <div class="row">
                        <div class="<?= $has_website ? 'col-md-7 pe-md-4' : 'col-12' ?> js-fs-form-col" id="fsForm1Col">
                            <form id="fsForm1" class="fs-form">
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
                                <input type="hidden" name="update_settings" value="1">
                                <input type="hidden" name="fs_mode" value="1">

                                <div class="row g-3">
                                <!-- Product Intent Selection -->
                                <div class="col-12">
                                    <div class="p-3 rounded-3 border"
                                        style="background: #f8fafc; border-color: #e2e8f0 !important;">
                                        <label
                                            class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                                            <i class="fas fa-bullseye text-primary"></i> Čo chcete s Lavdin predovšetkým
                                            využívať?
                                        </label>
                                        <p class="text-muted small mb-2">Vyberte si produkty podľa vášho zámeru. Každý
                                            funguje samostatne a nastavenia môžete kedykoľvek upraviť.</p>
                                        <div class="row g-2">
                                            <div class="col-sm-4">
                                                <div
                                                    class="p-2 border rounded-2 card h-100 d-flex align-items-start gap-2">
                                                    <input type="hidden" name="active_modules[booking]" value="0">
                                                    <input class="form-check-input mt-1 ms-1" type="checkbox"
                                                        name="active_modules[booking]" id="fs_intent_booking" value="1"
                                                        <?= !empty($company_modules['booking']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label small" for="fs_intent_booking"
                                                        style="cursor: pointer;">
                                                        <strong class="d-block text-dark">Online Rezervácie</strong>
                                                        <span class="text-muted" style="font-size: 0.75rem;">Kalendár a
                                                            termíny</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div
                                                    class="p-2 border rounded-2 card h-100 d-flex align-items-start gap-2">
                                                    <input type="hidden" name="active_modules[catalog_listing]"
                                                        value="0">
                                                    <input class="form-check-input mt-1 ms-1" type="checkbox"
                                                        name="active_modules[catalog_listing]" id="fs_intent_catalog"
                                                        value="1"
                                                        <?= !empty($company_modules['catalog_listing']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label small" for="fs_intent_catalog"
                                                        style="cursor: pointer;">
                                                        <strong class="d-block text-dark">Profil v katalógu</strong>
                                                        <span class="text-muted" style="font-size: 0.75rem;">Verejná
                                                            vizitka a SEO</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div
                                                    class="p-2 border rounded-2 card h-100 d-flex align-items-start gap-2">
                                                    <input type="hidden" name="active_modules[website]" value="0">
                                                    <input class="form-check-input mt-1 ms-1" type="checkbox"
                                                        name="active_modules[website]" id="fs_intent_website" value="1"
                                                        <?= !empty($company_modules['website']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label small" for="fs_intent_website"
                                                        style="cursor: pointer;">
                                                        <strong class="d-block text-dark">Vlastná webstránka</strong>
                                                        <span class="text-muted" style="font-size: 0.75rem;">Subdoména
                                                            na webe</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-7">
                                    <div class="form-group">
                                        <label class="form-label">Názov firmy / Salónu</label>
                                        <input type="text" name="company_name" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['company_name'] ?? ''); ?>"
                                            placeholder="Napr. Salón Elite" required>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label class="form-label"
                                            id="fsSubdomainLabel"><?= $has_website ? 'Subdoména' : 'URL identifikátor (Slug)' ?></label>
                                        <?php
                                        $can_change_sub = $is_superadmin || (($comp_plan ?? '') !== 'free' && empty($profile['subdomain_changed']));
?>
                                        <div class="fs-subdomain-group">
                                            <input type="text" name="subdomain" id="fsSubdomainInput"
                                                value="<?= htmlspecialchars($profile['subdomain'] ?? ''); ?>"
                                                placeholder="mojastranka" <?= $can_change_sub ? '' : 'disabled'; ?>
                                                <?= $has_website ? 'required' : '' ?>>
                                            <span class="fs-subdomain-suffix" id="fsSubdomainSuffix"
                                                style="<?= $has_website ? '' : 'display: none;' ?>">.lavdin.sk</span>
                                        </div>
                                        <div class="small text-muted mt-1" id="fsSubdomainHelp">
                                            <?= $has_website
                                                ? 'Adresa vašej webstránky'
                                                : 'Identifikátor pre váš profil v katalógu a rezervačnú stránku' ?>
                                        </div>
                                        <?php if (!empty($profile['subdomain_changed'])): ?>
                                        <div class="small text-muted mt-1">Subdoménu ste už raz zmenili. Kontaktujte
                                            podporu pre zmenu.</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="form-label">Krátky popis</label>
                                        <textarea name="hero_description" class="input-modern w-100" rows="2"
                                            placeholder="Popíšte svoje služby v jednej vete..."><?= htmlspecialchars($profile['hero_description'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <!-- Category & Subcategory -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label fw-bold"><i class="fas fa-tags me-1 text-primary"></i>
                                            Kategória</label>
                                        <select name="category" id="fsCategory" class="input-modern w-100">
                                            <option value="">-- Vyberte kategóriu --</option>
                                            <?php foreach (get_all_categories() as $c): ?>
                                            <option value="<?= $c; ?>"
                                                <?= ($profile['category'] ?? '') === $c ? 'selected' : ''; ?>><?= $c; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label fw-bold"><i class="fas fa-tag me-1 text-primary"></i>
                                            Podkategória</label>
                                        <select name="subcategory" id="fsSubcategory" class="input-modern w-100">
                                            <option value="">-- Vyberte hlavnú kategóriu --</option>
                                            <?php
                                                if (!empty($profile['category'])):
                                                    foreach (get_subcategories_for($profile['category']) as $sub):
                                                        ?>
                                            <option value="<?= $sub; ?>"
                                                <?= ($profile['subcategory'] ?? '') === $sub ? 'selected' : ''; ?>>
                                                <?= $sub; ?>
                                            </option>
                                            <?php
                                                    endforeach;
                                                endif;
?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Logo Upload -->
                                <div class="col-12">
                                    <div class="form-group">
                                        <label
                                            class="form-label fw-bold d-flex align-items-center justify-content-between">
                                            <span><i class="fas fa-image me-1 text-primary"></i> Logo firmy /
                                                vizitky</span>
                                            <small class="text-muted">Odporúčaný štvorcový formát (PNG, JPG)</small>
                                        </label>
                                        <div class="d-flex align-items-center gap-3 p-3 rounded-2 border"
                                            style="background: #f8fafc;">
                                            <div class="fs-logo-preview-wrapper"
                                                style="width: 56px; height: 56px; border-radius: 10px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 1px dashed #94a3b8; flex-shrink: 0;">
                                                <?php if (!empty($profile['about_logo'])): ?>
                                                <img id="fsLogoPreview"
                                                    src="<?= htmlspecialchars($profile['about_logo']); ?>" alt="Logo"
                                                    style="width: 100%; height: 100%; object-fit: cover;">
                                                <i class="fas fa-store text-muted fs-4" id="fsLogoPlaceholder"
                                                    style="display: none;"></i>
                                                <?php else: ?>
                                                <img id="fsLogoPreview" src="" alt="Logo"
                                                    style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                                <i class="fas fa-store text-muted fs-4" id="fsLogoPlaceholder"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-grow-1">
                                                <input type="file" name="about_logo" id="fsAboutLogo"
                                                    class="form-control form-control-sm" accept="image/*">
                                                <?php if (!empty($profile['about_logo'])): ?>
                                                <input type="hidden" name="existing_about_logo"
                                                    value="<?= htmlspecialchars($profile['about_logo']); ?>">
                                                <?php endif; ?>
                                                <small class="text-muted d-block mt-1">Zobrazí sa na vašej vizitke v
                                                    katalógu, na webe aj pri online rezerváciách.</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="form-label">Ulica a číslo</label>
                                        <input type="text" name="address" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['address'] ?? ''); ?>"
                                            placeholder="Hlavná 123">
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="form-label">Mesto</label>
                                        <input type="text" name="city" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['city'] ?? ''); ?>"
                                            placeholder="Bratislava">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">PSČ</label>
                                        <input type="text" name="zip" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['zip'] ?? ''); ?>" placeholder="81101">
                                    </div>
                                </div>

                                <?php if ($has_manage_settings): ?>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Základná Mena</label>
                                        <select name="currency" class="input-modern w-100">
                                            <option value="EUR" <?= $opt_currency === 'EUR' ? 'selected' : ''; ?>>EUR
                                                (€)</option>
                                            <option value="CZK" <?= $opt_currency === 'CZK' ? 'selected' : ''; ?>>CZK
                                                (Kč)</option>
                                            <option value="USD" <?= $opt_currency === 'USD' ? 'selected' : ''; ?>>USD
                                                ($)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Časové Pásmo</label>
                                        <select name="timezone" class="input-modern w-100">
                                            <option value="Europe/Bratislava"
                                                <?= $opt_timezone === 'Europe/Bratislava' ? 'selected' : ''; ?>>
                                                Bratislava
                                                (GMT+1)</option>
                                            <option value="Europe/Prague"
                                                <?= $opt_timezone === 'Europe/Prague' ? 'selected' : ''; ?>>Praha
                                                (GMT+1)</option>
                                            <option value="Europe/London"
                                                <?= $opt_timezone === 'Europe/London' ? 'selected' : ''; ?>>Londýn
                                                (GMT)</option>
                                        </select>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Kontaktný telefón</label>
                                        <input type="tel" name="contact_phone" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['contact_phone'] ?? ''); ?>"
                                            placeholder="09XX XXX XXX">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Kontaktný email</label>
                                        <input type="email" name="contact_email" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['contact_email'] ?? ''); ?>"
                                            placeholder="info@salon.sk">
                                    </div>
                                </div>

                                <div class="col-12 mt-2">
                                    <hr style="opacity: 0.1; border-color: #0f172a;">
                                    <label class="form-label mb-3 mt-1"><i class="fas fa-link me-1"></i> Sociálne
                                        siete</label>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label"><i class="fab fa-instagram text-danger"></i> Instagram
                                            URL</label>
                                        <input type="url" name="social_instagram" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['social_instagram'] ?? ''); ?>"
                                            placeholder="https://instagram.com/...">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label"><i class="fab fa-facebook text-primary"></i> Facebook
                                            URL</label>
                                        <input type="url" name="social_facebook" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['social_facebook'] ?? ''); ?>"
                                            placeholder="https://facebook.com/...">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label"><i class="fab fa-tiktok"></i> TikTok URL</label>
                                        <input type="url" name="social_tiktok" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['social_tiktok'] ?? ''); ?>"
                                            placeholder="https://tiktok.com/@...">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label"><i class="fas fa-globe"></i> Web URL</label>
                                        <input type="url" name="social_web" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['social_web'] ?? ''); ?>"
                                            placeholder="https://mojweb.sk">
                                    </div>
                                </div>
                                <div class="col-md-12 mt-3">
                                    <div class="form-group">
                                        <label class="form-label">Kľúčové slová (Vyhľadávanie v katalógu)</label>
                                        <input type="text" name="search_keywords" class="input-modern w-100"
                                            value="<?= htmlspecialchars($profile['search_keywords'] ?? ''); ?>"
                                            placeholder="Napr.: vlasy, strihanie, balayage, účesy">
                                    </div>
                                </div>
                            </div>
                            </form>
                        </div> <!-- End col-md-7 for form -->

            <!-- Live Preview Panel -->
            <div class="<?= $has_website ? 'col-md-5 d-none d-md-block' : 'd-none' ?> js-fs-website-preview"
                id="fsWebsitePreviewContainer" style="<?= $has_website ? '' : 'display: none !important;' ?>">
                <div class="fs-live-preview">
                    <div class="fs-live-preview-header">
                        <div class="fs-live-preview-dots">
                            <div class="fs-live-preview-dot"></div>
                            <div class="fs-live-preview-dot"></div>
                            <div class="fs-live-preview-dot"></div>
                        </div>
                        <div class="fs-live-preview-url" id="fsPreviewUrl">
                            <?= htmlspecialchars($profile['subdomain'] ?? 'mojastranka'); ?>.lavdin.sk
                        </div>
                    </div>
                    <div class="fs-live-preview-body">
                        <div class="fs-live-preview-title" id="fsPreviewTitle">
                            <?= htmlspecialchars($profile['company_name'] ?? ''); ?>
                        </div>
                        <div class="fs-live-preview-meta">
                            <span id="fsPreviewCategory"><i class="fas fa-tag"></i>
                                <?= htmlspecialchars($profile['category'] ?? 'Služba'); ?></span>
                            <span id="fsPreviewCity"><i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($profile['city'] ?? 'Mesto'); ?></span>
                        </div>
                        <div class="fs-live-preview-subtitle" id="fsPreviewDesc">
                            <?= htmlspecialchars($profile['hero_description'] ?? ''); ?>
                        </div>
                        <div class="fs-live-preview-button">Rezervovať termín</div>
                    </div>
                </div>
            </div>
        </div> <!-- End row containing form and preview -->

        <div class="fs-action-bar mt-4">
            <a href="/admin/" class="fs-btn fs-btn-secondary"><i class="fas fa-arrow-left"></i>
                Dashboard</a>
            <div class="d-flex gap-2">
                <button class="fs-btn fs-btn-skip fs-skip-btn" data-step="1">Preskočiť</button>
                <button class="fs-btn fs-btn-modern fs-next-btn" data-step="1">Pokračovať <i
                        class="fas fa-arrow-right"></i></button>
            </div>
        </div>
    </div>

    <!-- ══ STEP 2: Content ══ -->
    <div class="fs-step-card js-fs-step-website js-fs-website-field" id="fsStep2" data-step-type="website"
        style="<?= $has_website ? '' : 'display: none !important;' ?>">
        <div class="fs-step-header">
            <div class="fs-step-icon"><i class="fas fa-align-left"></i></div>
            <div>
                <div class="fs-step-title">Obsah vašej stránky</div>
                <div class="fs-step-desc">Pridajte texty, ktoré predstavia vašu prácu a víziu.</div>
            </div>
        </div>

        <form id="fsForm2" class="fs-form">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
            <input type="hidden" name="update_settings" value="1">
            <input type="hidden" name="fs_mode" value="1">

            <div class="row g-3">
                <div class="col-12">
                    <div class="form-group">
                        <label class="form-label">O Nás (Základný krátky text)</label>
                        <textarea name="about_text" class="input-modern w-100" rows="3"
                            placeholder="Predstavte svoj podnik v skratke..."><?= htmlspecialchars($profile['about_text'] ?? ''); ?></textarea>
                    </div>
                </div>

                <?php if (!($has_custom_branding ?? false)): ?>
                <div class="col-md-12 mt-4">
                    <hr style="opacity: 0.1; border-color: #0f172a;">
                    <h6 class="fw-bold fs-6 mb-3">Rozšírený obsah na webe</h6>
                </div>
                <div class="col-12">
                    <div class="alert alert-warning p-3 d-flex align-items-center mb-0">
                        <i class="fas fa-lock fs-3 me-3 opacity-50"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Prémiová Funkcia</h6>
                            <p class="mb-0 small">Rozšírené bloky obsahu (ďalšie texty, podtitul, štítok atď.) sú
                                dostupné len pre vyššie plány.</p>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="col-md-12 mt-4">
                    <hr style="opacity: 0.1; border-color: #0f172a;">
                    <h6 class="fw-bold fs-6 mb-3">Rozšírený obsah na webe</h6>
                </div>

                <div class="col-12">
                    <div class="form-group">
                        <label class="form-label">Hlavný nadpis v sekcii O Nás (Napr. Kto sme a prečo my)</label>
                        <input type="text" name="about_title_2" class="input-modern w-100"
                            value="<?= htmlspecialchars($profile['about_title_2'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <label class="form-label">Text (Časť 1 - Úvod)</label>
                        <textarea name="about_text_2" class="input-modern w-100"
                            rows="3"><?= htmlspecialchars($profile['about_text_2'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <label class="form-label">Text (Časť 2 - Prístup)</label>
                        <textarea name="about_text_3" class="input-modern w-100"
                            rows="3"><?= htmlspecialchars($profile['about_text_3'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="col-md-6 mt-4">
                    <div class="form-group">
                        <label class="form-label">Základný Titulok (O Nás)</label>
                        <input type="text" name="about_title" class="input-modern w-100"
                            value="<?= htmlspecialchars($profile['about_title'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6 mt-4">
                    <div class="form-group">
                        <label class="form-label">Podtitul sekcie O Nás (About Subtitle)</label>
                        <input type="text" name="about_subtitle" class="input-modern w-100"
                            value="<?= htmlspecialchars($profile['about_subtitle'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="form-group">
                        <label class="form-label">Malý štítok / Label (About Label)</label>
                        <input type="text" name="about_label" class="input-modern w-100"
                            value="<?= htmlspecialchars($profile['about_label'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <label class="form-label">Text (Časť 3 - Filozofia)</label>
                        <textarea name="about_text_4" class="input-modern w-100"
                            rows="3"><?= htmlspecialchars($profile['about_text_4'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="col-12 mt-2">
                    <div class="form-group">
                        <label class="form-label">Zvýraznený citát / Motto (Highlight)</label>
                        <input type="text" name="about_highlight" class="input-modern w-100"
                            value="<?= htmlspecialchars($profile['about_highlight'] ?? ''); ?>">
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </form>

        <div class="fs-action-bar">
            <button class="fs-btn fs-btn-secondary fs-prev-btn" data-step="2"><i class="fas fa-arrow-left"></i>
                Späť</button>
            <div class="d-flex gap-2">
                <button class="fs-btn fs-btn-skip fs-skip-btn" data-step="2">Preskočiť</button>
                <button class="fs-btn fs-btn-modern fs-next-btn" data-step="2">Pokračovať <i
                        class="fas fa-arrow-right"></i></button>
            </div>
        </div>
    </div>

    <!-- ══ STEP 3: Opening Hours ══ -->
    <div class="fs-step-card" id="fsStep3">
        <div class="fs-step-header">
            <div class="fs-step-icon"><i class="fas fa-clock"></i></div>
            <div>
                <div class="fs-step-title">Otváracie hodiny</div>
                <div class="fs-step-desc">Nastavte kedy ste otvorení. Môžete použiť šablónu.</div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <button class="fs-quick-template" data-template="standard"><i class="fas fa-briefcase"></i> Pon-Pia
                9:00-17:00</button>
            <button class="fs-quick-template" data-template="extended"><i class="fas fa-sun"></i> Pon-Sob
                8:00-20:00</button>
            <button class="fs-quick-template" data-template="allweek"><i class="fas fa-globe"></i> Celý týždeň
                10:00-22:00</button>
        </div>

        <form id="fsForm3" class="fs-form">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
            <input type="hidden" name="update_hours" value="1">
            <input type="hidden" name="fs_mode" value="1">
            <input type="hidden" name="finish_fast_setup" id="fsStep3Finish" value="<?= $only_catalog ? '1' : '0'; ?>">

            <div id="fsHoursContainer">
                <?php foreach ($days as $day_num => $day_name):
                    $h = $hours_data[$day_num] ?? null;
                    $is_open = $h ? !$h['is_closed'] : ($day_num <= 5);
                    $open_time = $h ? date('H:i', strtotime($h['open_time'])) : '09:00';
                    $close_time = $h ? date('H:i', strtotime($h['close_time'])) : '17:00';
                    ?>
                <div class="fs-hour-row">
                    <div class="fs-hour-day"><?= $day_name; ?></div>
                    <div class="form-check form-switch">
                        <input class="form-check-input fs-hour-toggle" type="checkbox"
                            name="hours[<?= $day_num; ?>][open]" <?= $is_open ? 'checked' : ''; ?>>
                    </div>
                    <div class="fs-hour-times">
                        <input type="time" name="hours[<?= $day_num; ?>][start]" value="<?= $open_time; ?>">
                        <span class="fs-time-separator">—</span>
                        <input type="time" name="hours[<?= $day_num; ?>][end]" value="<?= $close_time; ?>">
                        <?php if ($day_num == 1): ?>
                        <button type="button" class="btn btn-sm btn-light ms-3 fs-copy-hours-btn"
                            title="Kopírovať na ostatné dni"
                            style="border: 1px solid #e2e8f0; font-size: 0.8rem; padding: 4px 8px; ">
                            <i class="fas fa-copy text-muted"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </form>

        <div class="fs-action-bar">
            <button class="fs-btn fs-btn-secondary fs-prev-btn" data-step="3"><i class="fas fa-arrow-left"></i>
                Späť</button>
            <div class="d-flex gap-2">
                <button class="fs-btn fs-btn-skip fs-skip-btn js-fs-skip-step3" data-step="3"
                    style="<?= $only_catalog ? 'display: none !important;' : ''; ?>">Preskočiť</button>
                <button class="fs-btn fs-btn-modern fs-next-btn js-fs-next-step3" data-step="3"
                    style="<?= $only_catalog ? 'display: none !important;' : ''; ?>">Pokračovať
                    <i class="fas fa-arrow-right"></i></button>
                <button class="fs-btn fs-btn-finish fs-finish-btn js-fs-finish-step3" data-step="3"
                    style="<?= $only_catalog ? '' : 'display: none !important;' ?>"><i class="fas fa-rocket me-2"></i>
                    Dokončiť nastavenie</button>
            </div>
        </div>
    </div>

    <!-- ══ STEP 4: Services ══ -->
    <div class="fs-step-card" id="fsStep4">
        <div class="fs-step-header">
            <div class="fs-step-icon"><i class="fas fa-concierge-bell"></i></div>
            <div>
                <div class="fs-step-title">Služby a cenník</div>
                <div class="fs-step-desc">Pridajte kategórie a služby, ktoré ponúkate.</div>
            </div>
        </div>

        <?php if ($has_manage_settings): ?>
        <!-- Categories -->
        <div class="mb-4">
            <label class="form-label">Kategórie služieb</label>
            <div class="fs-add-inline mb-3">
                <input type="text" id="fsNewCatName" placeholder="Napr. Strihanie vlasov">
                <button class="fs-add-btn" id="fsAddCatBtn"><i class="fas fa-plus me-1"></i> Pridať</button>
            </div>
            <div id="fsCategoryList" class="d-flex flex-wrap gap-2">
                <?php foreach ($categories as $c): ?>
                <span class="fs-cat-chip" data-id="<?= $c['id']; ?>"><?= htmlspecialchars($c['name']); ?>
                    <i class="fas fa-times remove-cat" data-id="<?= $c['id']; ?>"></i></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Add Service -->
        <div class="mb-4">
            <label class="form-label">Pridať službu</label>
            <div class="row g-2 mb-3">
                <div class="<?= $has_manage_settings ? 'col-md-4' : 'col-md-7' ?>">
                    <input type="text" id="fsSvcName" class="input-modern w-100" placeholder="Názov služby">
                </div>
                <?php if ($has_manage_settings): ?>
                <div class="col-md-3">
                    <select id="fsSvcCat" class="input-modern w-100">
                        <option value="">— Kategória —</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id']; ?>">
                            <?= htmlspecialchars($c['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-md-2 js-fs-booking-field"
                    style="<?= $has_booking ? '' : 'display: none !important;' ?>">
                    <input type="number" id="fsSvcDuration" class="input-modern w-100" placeholder="Min" value="30">
                </div>
                <div class="col-md-2"><input type="number" id="fsSvcPrice" class="input-modern w-100" placeholder="€"
                        step="0.01"></div>
                <div class="col-md-1 d-flex"><button class="fs-add-btn w-100" id="fsAddSvcBtn"><i
                            class="fas fa-plus"></i></button></div>
            </div>
        </div>

        <!-- Service List -->
        <div id="fsServiceList">
            <?php foreach ($services as $s): ?>
            <div class="fs-service-item" data-id="<?= $s['id']; ?>">
                <div class="fs-service-icon"><i class="fas fa-cut"></i></div>
                <div class="fs-service-info">
                    <div class="fs-service-name">
                        <?= htmlspecialchars($s['name']); ?>
                    </div>
                    <div class="fs-service-meta">
                        <?= htmlspecialchars($s['category_name'] ?: 'Nezaradené'); ?>
                        •
                        <?= $s['duration']; ?>
                        min •
                        <?= number_format($s['price'], 2, ',', ' '); ?>
                        €
                    </div>
                </div>
                <div class="fs-service-actions">
                    <button class="btn btn-sm btn-outline-danger fs-delete-svc" data-id="<?= $s['id']; ?>"><i
                            class="fas fa-trash"></i></button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="fs-action-bar">
            <button class="fs-btn fs-btn-secondary fs-prev-btn" data-step="4"><i class="fas fa-arrow-left"></i>
                Späť</button>
            <div class="d-flex gap-2">
                <button class="fs-btn fs-btn-skip fs-skip-btn" data-step="4">Preskočiť</button>
                <button class="fs-btn fs-btn-modern fs-next-btn" data-step="4">Pokračovať <i
                        class="fas fa-arrow-right"></i></button>
            </div>
        </div>
    </div>

    <!-- ══ STEP 5: Team ══ -->
    <div class="fs-step-card js-fs-step-team js-fs-booking-field" id="fsStep5" data-step-type="booking"
        style="<?= $has_booking ? '' : 'display: none !important;' ?>">
        <div class="fs-step-header">
            <div class="fs-step-icon"><i class="fas fa-users"></i></div>
            <div>
                <div class="fs-step-title">Váš tím</div>
                <div class="fs-step-desc">Pridajte členov tímu, alebo pokračujte v solo móde.</div>
            </div>
        </div>

        <div class="form-check form-switch mb-4 p-3 rounded"
            style="border: 1px solid #e2e8f0; padding-left: 3rem !important;">
            <input class="form-check-input" type="checkbox" id="fsSoloSwitch"
                <?= (!$has_manage_employees || count($employees) <= 1) ? 'checked' : ''; ?>
                <?= !$has_manage_employees ? 'disabled' : ''; ?>>
            <label class="form-check-label fw-bold ms-2" for="fsSoloSwitch">Pracujem sám (Solo mód)</label>
            <div class="small text-muted mt-1">
                <?php if (!$has_manage_employees): ?>
                Solo mód je aktívny pre váš aktuálny plán. Pre správu tímu prejdite na vyšší plán.
                <?php else: ?>
                Ak zapnete, budete priradený ku všetkým službám automaticky.
                <?php endif; ?>
            </div>
        </div>


        <?php if ($has_manage_employees): ?>
        <div id="fsTeamPanel" style="<?= count($employees) <= 1 ? 'display:none;' : ''; ?>">
            <?php /** @var int $max_employees */
                    if ($max_employees !== -1 && count($employees) >= $max_employees): ?>
            <div class="mb-4 p-3 rounded alert alert-warning d-flex align-items-center"
                style=" border: 1px solid #e2e8f0;">
                <i class="fas fa-lock fs-3 me-3 opacity-50"></i>
                <div>
                    <h6 class="fw-bold mb-1">Dosiahli ste limit tímu</h6>
                    <p class="mb-0 small">Váš aktuálny plán umožňuje maximálne
                        <?= $max_employees ?> členov tímu. Pre viac
                        členov prejdite na vyšší plán.</p>
                </div>
            </div>
            <?php else: ?>
            <div class="mb-4 p-3 rounded" style="border: 1px solid #e2e8f0;">
                <div class="row g-2">
                    <div class="col-md-4"><input type="text" id="fsEmpFname" class="input-modern w-100"
                            placeholder="Meno"></div>
                    <div class="col-md-4"><input type="text" id="fsEmpLname" class="input-modern w-100"
                            placeholder="Priezvisko"></div>
                    <div class="col-md-4"><input type="email" id="fsEmpEmail" class="input-modern w-100"
                            placeholder="Email"></div>
                </div>
                <button class="fs-add-btn w-100 mt-3" id="fsAddEmpBtn"><i class="fas fa-plus me-2"></i>Pridať
                    člena tímu
                    <?= $max_employees !== -1 ? '(' . count($employees) . '/' . $max_employees . ')' : '' ?></button>
            </div>
            <?php endif; ?>

            <div id="fsEmployeeList">
                <?php foreach ($employees as $e): ?>
                <div class="fs-emp-card" data-id="<?= $e['id']; ?>">
                    <div class="fs-emp-avatar">
                        <?= strtoupper(substr($e['firstname'], 0, 1)); ?>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-bold">
                            <?= htmlspecialchars($e['firstname'] . ' ' . $e['lastname']); ?>
                        </div>
                        <div class="small text-muted">
                            <?= htmlspecialchars($e['email'] ?? 'Bez emailu'); ?>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-outline-danger fs-delete-emp" data-id="<?= $e['id']; ?>"><i
                            class="fas fa-trash"></i></button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="mb-4 p-3 rounded alert alert-warning d-flex align-items-center" style=" border: 1px solid #e2e8f0;">
            <i class="fas fa-lock fs-3 me-3 opacity-50"></i>
            <div>
                <h6 class="fw-bold mb-1">Prémiová Funkcia</h6>
                <p class="mb-0 small">Správa tímu a zamestnancov je dostupná len pre vyššie plány. Vaše podnikanie je
                    automaticky nastavené na Solo mód.</p>
            </div>
        </div>
        <?php endif; ?>


        <div class="fs-action-bar">
            <button class="fs-btn fs-btn-secondary fs-prev-btn" data-step="5"><i class="fas fa-arrow-left"></i>
                Späť</button>
            <div class="d-flex gap-2">
                <button class="fs-btn fs-btn-skip fs-skip-btn" data-step="5">Preskočiť</button>
                <button class="fs-btn fs-btn-modern fs-next-btn" data-step="5">Pokračovať <i
                        class="fas fa-arrow-right"></i></button>
            </div>
        </div>
    </div>

    <!-- ══ STEP 6: Web Appearance & Settings ══ -->
    <div class="fs-step-card js-fs-step-settings" id="fsStep6" data-step-type="settings"
        style="<?= ($has_website || $has_booking) ? '' : 'display: none !important;' ?>">
        <div class="fs-step-header">
            <div class="fs-step-icon"><i class="fas fa-palette"></i></div>
            <div>
                <div class="fs-step-title">Nastavenia & Vzhľad</div>
                <div class="fs-step-desc">Upravte pravidlá rezervácií, tému a základný vzhľad.</div>
            </div>
        </div>

        <form id="fsForm6" class="fs-form">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
            <input type="hidden" name="update_settings" value="1">
            <input type="hidden" name="fs_mode" value="1">
            <input type="hidden" name="finish_fast_setup" value="1">
            <?php if ($has_manage_settings): ?>
            <input type="hidden" name="fs_checkboxes_sent" value="1">
            <?php endif; ?>

            <!-- Website Design & Themes -->
            <div class="js-fs-website-field" style="<?= $has_website ? '' : 'display: none !important;' ?>">
                <label class="form-label mb-3">Vyberte tému webu</label>
                <?php if (!($has_custom_branding ?? false)): ?>
                <div class="alert alert-warning mb-4 p-3 d-flex align-items-center">
                    <i class="fas fa-lock fs-3 me-3 opacity-50"></i>
                    <div>
                        <h6 class="fw-bold mb-1">Prémiová Funkcia</h6>
                        <p class="mb-0 small">Výber témy a farieb je dostupný len pre vyššie plány. Vaša stránka bude
                            používať základnú tému.</p>
                    </div>
                </div>
                <input type="hidden" name="theme_layout" id="fsThemeInput" value="theme_basic.php">
                <?php else: ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="fs-theme-card position-relative <?= (($profile['theme_layout'] ?? 'theme_compact.php') === 'theme_compact.php') ? 'selected' : ''; ?>"
                            data-theme="theme_compact.php">
                            <div class="fs-theme-preview"
                                style="background: linear-gradient(135deg, #f8fafc, #e2e8f0);"></div>
                            <div class="fs-theme-name">Kompaktná (Svetlá)</div>
                            <div class="fs-theme-desc">Čistý, moderný dizajn pre profesionálov</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="fs-theme-card position-relative <?= (($profile['theme_layout'] ?? '') === 'theme_elegant.php') ? 'selected' : ''; ?>"
                            data-theme="theme_elegant.php">
                            <div class="fs-theme-preview"
                                style="background: linear-gradient(135deg, #0f172a, #1e293b);"></div>
                            <div class="fs-theme-name">Elegantná (Tmavá)</div>
                            <div class="fs-theme-desc">Luxusný, prémiový nočný dizajn</div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="theme_layout" id="fsThemeInput"
                    value="<?= htmlspecialchars($profile['theme_layout'] ?? 'theme_compact.php'); ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-9">
                        <div class="form-group">
                            <label class="form-label">Hlavný nadpis na stránke (Hero Title)</label>
                            <input type="text" name="hero_title" class="input-modern w-100"
                                value="<?= htmlspecialchars($profile['hero_title'] ?? ''); ?>"
                                placeholder="Napr. Zarezervujte si termín online">
                        </div>
                    </div>
                    <?php if (($has_custom_branding ?? false)): ?>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="form-label">Farba nadpisu</label>
                            <input type="color" name="hero_title_color" class="input-modern w-100"
                                value="<?= htmlspecialchars($profile['hero_title_color'] ?? '#ffffff'); ?>">
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="form-label">Nálepka nad nadpisom (Badge)</label>
                            <input type="text" name="hero_badge" class="input-modern w-100"
                                value="<?= htmlspecialchars($profile['hero_badge'] ?? ''); ?>"
                                placeholder="Napr. Sme najlepší">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Primárna farba značky</label>
                            <input type="color" name="primary_color" class="input-modern w-100"
                                value="<?= htmlspecialchars($profile['primary_color'] ?? '#2563eb'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Sekundárna farba značky</label>
                            <input type="color" name="secondary_color" class="input-modern w-100"
                                value="<?= htmlspecialchars($profile['secondary_color'] ?? '#1e40af'); ?>">
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($has_manage_settings): ?>
                <div class="row g-3">
                    <div class="col-md-12 mt-4">
                        <hr style="opacity: 0.1; border-color: #0f172a;">
                        <h6 class="fw-bold fs-6 mb-3">Viditeľnosť sekcií na webe</h6>
                    </div>

                    <div class="col-md-6">
                        <div class="form-check form-switch mb-3 p-3 rounded"
                            style="border: 1px solid #e2e8f0; padding-left: 3rem !important;">
                            <input class="form-check-input" type="checkbox" name="sd_show_related"
                                id="fs_sd_show_related" value="1"
                                <?= (string)($profile['sd_show_related'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold ms-2" for="fs_sd_show_related">Súvisiace
                                podkategórie</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mb-3 p-3 rounded"
                            style="border: 1px solid #e2e8f0; padding-left: 3rem !important;">
                            <input class="form-check-input" type="checkbox" name="sd_show_reviews"
                                id="fs_sd_show_reviews" value="1"
                                <?= (string)($profile['sd_show_reviews'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold ms-2" for="fs_sd_show_reviews">Zákaznícke
                                recenzie</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mb-3 p-3 rounded"
                            style="border: 1px solid #e2e8f0; padding-left: 3rem !important;">
                            <input class="form-check-input" type="checkbox" name="sd_show_addons" id="fs_sd_show_addons"
                                value="1" <?= (string)($profile['sd_show_addons'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold ms-2" for="fs_sd_show_addons">Doplnkové
                                služby</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mb-3 p-3 rounded"
                            style="border: 1px solid #e2e8f0; padding-left: 3rem !important;">
                            <input class="form-check-input" type="checkbox" name="sd_show_showcase"
                                id="fs_sd_show_showcase" value="1"
                                <?= (string)($profile['sd_show_showcase'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold ms-2" for="fs_sd_show_showcase">Showcase
                                galéria</label>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Booking Reservation Rules -->
            <?php if ($has_manage_settings): ?>
            <div class="js-fs-booking-field" style="<?= $has_booking ? '' : 'display: none !important;' ?>">
                <h5 class="fw-bold fs-6 mb-3 mt-4">Pravidlá rezervácií a nastavenia</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Ako dlho dopredu sa dá objednať?</label>
                            <select name="max_advance" class="input-modern w-100">
                                <option value="30" <?= $opt_max_advance == 30 ? 'selected' : ''; ?>>30
                                    dní vopred</option>
                                <option value="60" <?= $opt_max_advance == 60 ? 'selected' : ''; ?>>60
                                    dní vopred</option>
                                <option value="90" <?= $opt_max_advance == 90 ? 'selected' : ''; ?>>90
                                    dní vopred</option>
                                <option value="365" <?= $opt_max_advance == 365 ? 'selected' : ''; ?>>1
                                    rok vopred</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Zobrazovať voľné časy každých:</label>
                            <select name="time_step" class="input-modern w-100">
                                <option value="15" <?= $opt_time_step == 15 ? 'selected' : ''; ?>>15
                                    minút</option>
                                <option value="30" <?= $opt_time_step == 30 ? 'selected' : ''; ?>>30
                                    minút</option>
                                <option value="60" <?= $opt_time_step == 60 ? 'selected' : ''; ?>>60
                                    minút</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-check form-switch d-flex align-items-center gap-2 m-0 p-3 rounded"
                            style="background: rgba(0,0,0,0.02); border: 1px solid rgba(0,0,0,0.05);">
                            <input class="form-check-input mt-0" style="width: 2.5em; height: 1.25em; cursor: pointer;"
                                type="checkbox" role="switch" id="autoConfirm" name="auto_confirm"
                                <?= $opt_auto_confirm ? 'checked' : ''; ?>>
                            <label class="form-check-label ms-2" for="autoConfirm" style="cursor: pointer;">
                                <strong class="d-block mb-1">Zapnúť automatické schvaľovanie rezervácií</strong>
                                <span class="d-block small text-muted fw-normal">Ak to zapnete, zákazník po rezervácii
                                    okamžite
                                    získa termín bez toho, aby ste to museli manuálne odkliknúť.</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </form>

        <div class="fs-action-bar">
            <button class="fs-btn fs-btn-secondary fs-prev-btn" data-step="6"><i class="fas fa-arrow-left"></i>
                Späť</button>
            <button class="fs-btn fs-btn-finish fs-finish-btn" data-step="6"><i class="fas fa-rocket me-2"></i> Dokončiť
                nastavenie</button>
        </div>
    </div>

    <!-- ══ COMPLETION SCREEN ══ -->
    <?php
    $subdomain_slug = htmlspecialchars($profile['subdomain'] ?? 'mojastranka');
if ($only_catalog) {
    $comp_title = "Váš profil v katalógu je online! 🎉";
    $comp_desc = "Výborne! Váš firemný profil v katalógu Lavdin je pripravený pre zákazníkov.";
    $comp_url_text = "lavdin.sk/podnik/{$subdomain_slug}";
    $comp_link_href = "/podnik/{$subdomain_slug}";
    $comp_link_text = "Zobraziť profil v katalógu";
} elseif (!$has_website && $has_booking) {
    $comp_title = "Váš rezervačný systém je online! 🎉";
    $comp_desc = "Výborne! Vaša online rezervačná stránka je pripravená na prijímanie termínov.";
    $comp_url_text = "lavdin.sk/book/{$subdomain_slug}";
    $comp_link_href = "/book/{$subdomain_slug}";
    $comp_link_text = "Zobraziť rezervačnú stránku";
} else {
    $comp_title = "Vaša stránka je online! 🎉";
    $comp_desc = "Výborne! Vaša nová webstránka je pripravená reprezentovať vaše podnikanie.";
    $comp_url_text = "{$subdomain_slug}.lavdin.sk";
    $comp_link_href = "https://{$subdomain_slug}.lavdin.sk";
    $comp_link_text = "Zobraziť stránku";
}
?>
    <div class="fs-step-card" id="fsComplete" style="display:none; overflow: hidden; position: relative;">
        <canvas id="fsConfettiCanvas"></canvas>
        <div class="fs-completion text-center p-4">
            <div class="fs-completion-icon"
                style="background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);">
                <i class="fas fa-check"></i>
            </div>
            <div class="fs-completion-title mb-3" style="font-size: 2rem;">
                <?= $comp_title; ?></div>
            <div class="fs-completion-desc mb-4 mx-auto" style="max-width: 500px;">
                <?= $comp_desc; ?></div>

            <div class="fs-celebration-url">
                <i class="fas fa-link text-primary opacity-50"></i>
                <span id="fsCelebrationUrlText"><?= $comp_url_text; ?></span>
                <button type="button" class="fs-celebration-url-copy" id="fsCopyUrlBtn"><i class="far fa-copy"></i>
                    Kopírovať</button>
            </div>

            <div class="row justify-content-center mb-5">
                <div class="col-md-6">
                    <div class="fs-qr-container">
                        <p class="small text-muted fw-bold mb-3 text-uppercase">Váš QR kód na naskenovanie</p>
                        <div id="fsQrCodePlaceholder" class="d-flex justify-content-center"></div>
                    </div>
                </div>
            </div>

            <div class="fs-completion-links d-flex justify-content-center gap-3 flex-wrap">
                <a href="/admin/" class="fs-btn fs-btn-modern px-4 py-3 rounded-3"><i class="fas fa-chart-pie me-2"></i>
                    Prejsť na Dashboard</a>
                <a href="<?= htmlspecialchars($comp_link_href); ?>" class="fs-btn fs-btn-secondary px-4 py-3 rounded-3"
                    target="_blank"><i class="fas fa-external-link-alt me-2"></i>
                    <?= $comp_link_text; ?></a>
            </div>
        </div>
    </div>

</div>
</div>


</div>