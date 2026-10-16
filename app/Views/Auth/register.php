<?php



/**
 * View: Auth/register
 * User & Merchant Registration Wizard
 *
 * Architectural Role:
 * Multi-step registration wizard allowing users to sign up as clients, salon professionals, or enterprise businesses.
 *
 * Layout Mode:
 * Layout/master.php (with $is_register_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Auth\AuthController::register() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $initialRole           Preselected user account role
 * @var string         $prefillFname          Pre-filled first name
 * @var string         $prefillLname          Pre-filled last name
 * @var string         $prefillEmail          Pre-filled email address
 * @var string         $prefillPhone          Pre-filled phone number
 * @var string         $planParam             Preselected subscription plan tier
 * @var string         $current_csrf_token    CSRF protection token
 * @var string         $catalogChecked        Context variable
 * @var string         $bookingChecked        Context variable
 * @var string         $prefillCity           Context variable
 * @var string         $prefillStreet         Context variable
 * @var string         $websiteChecked        Context variable
 * @var string         $prefillZip            Context variable
 * @var string         $prefillSubdomain      Context variable
 * @var string         $prefillCompanyName    Context variable
 */
?>
<div class="auth-page-wrapper">
    <div class="auth-container-premium reveal-up position-relative shadow-2xl">
        <a href="<?= 'https://www.' . APP_DOMAIN; ?>" class="auth-close-modern"
            title="Zavrieť a vrátiť sa na domovskú stránku">
            <i class="fas fa-times"></i>
        </a>
        <!-- Visual Side -->
        <div class="auth-visual-side position-relative">
            <div class="position-absolute top-0 start-0 w-100 h-100"></div>
            <div class="visual-content position-relative">
                <div class="mb-5">
                    <div class="d-flex align-items-center justify-content-center mb-4 rounded-4 shadow"
                        style="width: 50px; height: 50px; background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3);">
                        <i class="fas fa-calendar-check fa-lg text-white"></i>
                    </div>

                    <h2 class="display-5 fw-bold mb-4 text-white" style="line-height: 1.2;">
                        Zjednodušte si <br><span class="" style="color: #93c5fd;">rezervácie.</span>
                    </h2>
                    <p class="fs-6 text-white opacity-75 mb-5" style="line-height: 1.6;">
                        Získajte profesionálny rezervačný systém, ktorý pracuje za vás 24/7. Šetrite čas a sústreďte sa
                        na to, čo robíte najlepšie.
                    </p>
                </div>

                <ul class="list-unstyled features-list mb-5 text-white">
                    <li class="d-flex align-items-center gap-3 mb-4">
                        <span class="d-flex align-items-center justify-content-center rounded-circle shadow-sm">
                            <i class="fas fa-check text-white small"></i>
                        </span>
                        <span class="opacity-100 fs-6">Vlastná rezervačná stránka na pár klikov</span>
                    </li>
                    <li class="d-flex align-items-center gap-3 mb-4">
                        <span class="d-flex align-items-center justify-content-center rounded-circle shadow-sm">
                            <i class="fas fa-check text-white small"></i>
                        </span>
                        <span class="opacity-100 fs-6">Automatické SMS a Email pripomienky</span>
                    </li>
                    <li class="d-flex align-items-center gap-3 mb-4">
                        <span class="d-flex align-items-center justify-content-center rounded-circle shadow-sm">
                            <i class="fas fa-check text-white small"></i>
                        </span>
                        <span class="opacity-100 fs-6">Prehľadná správa tímu a harmonogramu</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Form Side (Wizard) -->
        <div class="auth-form-side">
            <div id="registration-content">
                <div class="mb-4 text-center">
                    <h2 class="mb-2">Vytvoriť účet</h2>
                    <p class="text-muted">Pridajte sa k Lavdin a spravujte svoje rezervácie.</p>
                </div>

                <!-- Role Selection Splash -->
                <div id="role-selection-splash" class="text-center pb-4" style="<?= $initialRole ? 'display: none;' : '' ?>">
                    <div class="row g-4 justify-content-center mb-4">
                        <div class="col-12 col-md-6">
                            <button type="button"
                                class="btn role-btn p-4 d-flex flex-column align-items-center text-center w-100 h-100 hover-elevate shadow-sm"
                                data-role="client" >
                                <span class="icon-wrapper mb-4 d-flex align-items-center justify-content-center"
                                    style="width: 80px; height: 80px; background: #eff6ff; ">
                                    <i class="fas fa-user text-primary fa-2x"></i>
                                </span>
                                <strong class="fs-5 d-block mb-2 text-dark">Chcem si rezervovať služby</strong>
                                <span class="small text-muted d-block mb-3">(Zákazník)</span>
                                <span class="small text-muted d-block flex-grow-1 px-2">Vytvorte si účet pre jednoduché
                                    a rýchle online rezervácie u obľúbených profesionálov.</span>
                                <span class="mt-4 text-primary fw-bold">Zvoliť <i
                                        class="fas fa-arrow-right ms-1"></i></span>
                            </button>
                        </div>

                        <div class="col-12 col-md-6">
                            <button type="button"
                                class="btn role-btn p-4 d-flex flex-column align-items-center text-center w-100 h-100 hover-elevate shadow-sm"
                                data-role="company" >
                                <span class="icon-wrapper mb-4 d-flex align-items-center justify-content-center"
                                    style="width: 80px; height: 80px; background: #eff6ff; ">
                                    <i class="fas fa-briefcase text-primary fa-2x"></i>
                                </span>
                                <strong class="fs-5 d-block mb-2 text-dark">Chcem ponúkať služby</strong>
                                <span class="small text-muted d-block mb-3">(Firma / Podnikateľ)</span>
                                <span class="small text-muted d-block flex-grow-1 px-2">Rozbehnite online rezervačný
                                    systém a efektívne riaďte svoj čas a tím.</span>
                                <span class="mt-4 text-primary fw-bold">Zvoliť <i
                                        class="fas fa-arrow-right ms-1"></i></span>
                            </button>
                        </div>
                    </div>
                    <p class="text-center mt-4 small text-muted">Už máte u nás účet? <a href="/login"
                             class="text-primary fw-bold text-decoration-none">Prihláste sa tu</a></p>
                </div>

                <!-- Segmented Control Container -->
                <div class="mb-4 flex-column" id="top-segmented-control" style="gap: 15px; <?= $initialRole ? 'display: flex;' : 'display: none;' ?>">
                    <div class="d-flex w-100 justify-content-start">
                        <button type="button" id="btn-back-to-roles" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i> Späť na výber
                        </button>
                    </div>

                    <div class="segmented-control w-100" style="margin: 0;">
                        <input type="radio" name="account_type" id="type-customer" value="client" <?= $initialRole === 'client' ? 'checked' : '' ?>>
                        <label for="type-customer"><i class="fas fa-user me-2"></i> Zákazník</label>

                        <input type="radio" name="account_type" id="type-company" value="company" <?= $initialRole === 'company' ? 'checked' : '' ?>>
                        <label for="type-company"><i class="fas fa-building me-2"></i> Firma</label>
                    </div>
                </div>

                <!-- Customer View -->
                <div class="view-content <?= $initialRole === 'client' ? 'active' : '' ?>" id="view-customer">
                    <div class="form-section p-4 mb-4 border-0 shadow-sm rounded-4 ">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase" for="cust-fname">Meno</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i
                                            class="fas fa-user text-muted"></i></span>
                                    <input type="text" id="cust-fname" name="firstname" autocomplete="given-name" class="form-control border-start-0 bg-light"
                                        placeholder="Jozef" value="<?= htmlspecialchars($prefillFname); ?>" required>
                                </div>
                                <div class="form-text small text-muted mt-1"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase" for="cust-lname">Priezvisko</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i
                                            class="fas fa-user text-muted"></i></span>
                                    <input type="text" id="cust-lname" name="lastname" autocomplete="family-name" class="form-control border-start-0 bg-light" placeholder="Novák"
                                        value="<?= htmlspecialchars($prefillLname); ?>" required>
                                </div>
                                <div class="form-text small text-muted mt-1"></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small text-muted text-uppercase" for="cust-email">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i
                                            class="fas fa-envelope text-muted"></i></span>
                                    <input type="email" id="cust-email" name="email" autocomplete="email" class="form-control border-start-0 bg-light"
                                        placeholder="vas@email.sk" value="<?= htmlspecialchars($prefillEmail); ?>" required>
                                </div>
                                <div class="form-text small text-muted mt-2"><i class="fas fa-info-circle me-1"></i>Na
                                    tento email vám budeme posielať potvrdenia o rezerváciách.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small text-muted text-uppercase" for="cust-phone">Telefón</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i
                                            class="fas fa-phone text-muted"></i></span>
                                    <input type="tel" id="cust-phone" name="phone" autocomplete="tel" class="form-control border-start-0 bg-light"
                                        placeholder="09XX XXX XXX" value="<?= htmlspecialchars($prefillPhone); ?>" required>
                                </div>
                                <div class="form-text small text-muted mt-2"><i class="fas fa-info-circle me-1"></i>Pre
                                    prípad rýchleho kontaktu zo strany prevádzky.</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section p-4 mb-4 border-0 shadow-sm rounded-4 ">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase" for="cust-pass">Heslo</label>
                                <div class="position-relative">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0"><i
                                                class="fas fa-lock text-muted"></i></span>
                                        <input type="password" id="cust-pass" name="password" autocomplete="new-password"
                                            class="form-control border-start-0 bg-light" placeholder="Min. 8 znakov"
                                            required style="padding-right: 45px;">
                                    </div>
                                    <button type="button"
                                        class="btn position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent text-muted toggle-password-btn"
                                        style="padding: 0.75rem 1rem; z-index: 10;" aria-label="Zobraziť heslo">
                                        <i class="far fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength-meter mt-3"
                                    style="height: 6px; background-color: #e2e8f0; border-radius: 4px; overflow: hidden; display: none;">
                                    <div class="password-strength-bar h-100"
                                        style="width: 0%; transition: all 0.3s ease;"></div>
                                </div>
                                <div class="password-strength-text small fw-bold mt-2" style="display: none;"></div>
                                <div class="form-text small text-muted mt-1"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase" for="cust-pass-confirm">Zopakujte
                                    heslo</label>
                                <div class="position-relative">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0"><i
                                                class="fas fa-lock text-muted"></i></span>
                                        <input type="password" id="cust-pass-confirm" name="password_confirm" autocomplete="new-password"
                                            class="form-control border-start-0 bg-light" placeholder="Heslo znovu"
                                            required style="padding-right: 45px;">
                                    </div>
                                    <button type="button"
                                        class="btn position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent text-muted toggle-password-btn"
                                        style="padding: 0.75rem 1rem; z-index: 10;" aria-label="Zobraziť heslo">
                                        <i class="far fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text small text-muted mt-1"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-check mt-4 p-3 bg-light rounded-3 border">
                        <input class="form-check-input ms-2 mt-1" type="checkbox" id="cust-terms" required>
                        <label class="form-check-label ms-2 small text-dark fw-medium" for="cust-terms">
                            Súhlasím s <a href="/legal/platform" target="_blank"
                                class="text-primary text-decoration-none">Podmienkami používania platformy</a>.
                        </label>
                        <p class="small text-muted mt-2 mb-0 ms-4 ps-1">Informácie o spracúvaní osobných údajov nájdete
                            v <a href="/privacy" target="_blank" class="text-secondary">Zásadách ochrany osobných
                                údajov</a>.</p>
                    </div>

                    <button type="button"
                        class="btn btn-primary w-100 py-3 mt-4 fw-bold shadow btn-finish-reg text-white"
                        data-type="client" style=" font-size: 1.1rem;">
                        Vytvoriť účet <i class="fas fa-arrow-right ms-2"></i>
                    </button>

                    <div class="position-relative text-center my-4">
                        <hr class="text-muted opacity-25">
                        <span
                            class="position-absolute top-50 start-50 translate-middle px-3 small text-muted  rounded-pill">alebo
                            pokračujte cez</span>
                    </div>

                    <a href="/google" data-no-ajax
                        class="btn btn-light border w-100 py-3 fw-bold d-flex align-items-center justify-content-center gap-3 shadow-sm hover-elevate"
                        >
                        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google"
                            width="24" height="24">
                        <span>Zaregistrovať sa cez Google</span>
                    </a>

                    <p class="text-center mt-4 small text-muted">Už máte účet? <a href="/login"
                            class="text-primary fw-bold text-decoration-none">Prihláste sa</a></p>
                </div>

                <!-- Company View (Single Scrollable Form) -->
                <div class="view-content <?= $initialRole === 'company' ? 'active' : '' ?>" id="view-company">

                    <div class="company-stepper-container mb-5">
                        <div class="company-stepper d-flex justify-content-between position-relative">
                            <div id="company-progress" class="position-absolute bg-primary"
                                style="top: 22px; left: 0; height: 3px; transform: translateY(-50%); z-index: 1;  transition: width 0.4s ease; width: 0%;">
                            </div>
                            <div class="step-wrapper">
                                <div class="step-indicator active" id="ci-1">1</div>
                                <div class="step-label">Profil</div>
                            </div>
                            <div class="step-wrapper">
                                <div class="step-indicator" id="ci-2">2</div>
                                <div class="step-label">Účet</div>
                            </div>
                            <div class="step-wrapper">
                                <div class="step-indicator" id="ci-3">3</div>
                                <div class="step-label">Plán</div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 1: Industry & Basic Info -->
                    <div class="company-step active" id="cstep-1">
                        <div class="form-section p-4 mb-4 border-0 shadow-sm rounded-4 ">
                            <div class="form-section-title text-primary fw-bold mb-3 fs-5"><i
                                    class="fas fa-store me-2"></i> Firemný profil</div>
                            <div class="row g-4">
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-muted text-uppercase mb-2">Aktivácia produktov</label>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-4">
                                            <label class="product-intent-card h-100 p-3 border rounded-3 d-flex flex-column justify-content-between position-relative cursor-pointer" for="intent_catalog">
                                                <span class="d-flex align-items-start justify-content-between mb-2">
                                                    <span class="intent-icon text-primary me-2">
                                                        <i class="fas fa-store"></i>
                                                    </span>
                                                    <span class="form-check m-0">
                                                        <input class="form-check-input product-intent-checkbox" type="checkbox" id="intent_catalog" name="active_modules[catalog_listing]" value="1" <?= $catalogChecked ? 'checked' : '' ?>>
                                                    </span>
                                                </span>
                                                <span class="d-block">
                                                    <span class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                                        <span class="fw-bold text-dark small">Profil v Katalógu</span>
                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill py-1 px-2" style="font-size: 0.65rem;">Zadarmo</span>
                                                    </span>
                                                    <span class="d-block text-muted mb-0" style="font-size: 0.78rem;">Lokálna prezentácia a viditeľnosť na trhovisku Lavdin.</span>
                                                </span>
                                            </label>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="product-intent-card h-100 p-3 border rounded-3 d-flex flex-column justify-content-between position-relative cursor-pointer" for="intent_booking">
                                                <span class="d-flex align-items-start justify-content-between mb-2">
                                                    <span class="intent-icon text-primary me-2">
                                                        <i class="fas fa-calendar-check"></i>
                                                    </span>
                                                    <span class="form-check m-0">
                                                        <input class="form-check-input product-intent-checkbox" type="checkbox" id="intent_booking" name="active_modules[booking]" value="1" <?= $bookingChecked ? 'checked' : '' ?>>
                                                    </span>
                                                </span>
                                                <span class="d-block">
                                                    <span class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                                        <span class="fw-bold text-dark small">Online Rezervácie</span>
                                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill py-1 px-2" style="font-size: 0.65rem;">Rezervačný systém</span>
                                                    </span>
                                                    <span class="d-block text-muted mb-0" style="font-size: 0.78rem;">Online termíny 24/7 pre zákazníkov, kalendár a pripomienky.</span>
                                                </span>
                                            </label>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="product-intent-card h-100 p-3 border rounded-3 d-flex flex-column justify-content-between position-relative cursor-pointer" for="intent_website">
                                                <span class="d-flex align-items-start justify-content-between mb-2">
                                                    <span class="intent-icon text-primary me-2">
                                                        <i class="fas fa-globe"></i>
                                                    </span>
                                                    <span class="form-check m-0">
                                                        <input class="form-check-input product-intent-checkbox" type="checkbox" id="intent_website" name="active_modules[website]" value="1" <?= $websiteChecked ? 'checked' : '' ?>>
                                                    </span>
                                                </span>
                                                <span class="d-block">
                                                    <span class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                                        <span class="fw-bold text-dark small">Webová Stránka</span>
                                                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill py-1 px-2" style="font-size: 0.65rem;">Vlastná subdoména</span>
                                                    </span>
                                                    <span class="d-block text-muted mb-0" style="font-size: 0.78rem;">Samostatná webová stránka na subdoméne .<?= APP_DOMAIN; ?>.</span>
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="form-text small text-muted mt-2">
                                        <i class="fas fa-info-circle me-1"></i>Vyberte produkty, ktoré chcete využívať (aspoň 1 produkt musí zostať aktívny).
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Názov
                                        firmy</label>
                                    <input type="text" id="company_name" class="form-control rounded-3 bg-light"
                                        placeholder="Napr. Moja Firma" value="<?= htmlspecialchars($prefillCompanyName); ?>" required>
                                    <div class="form-text small text-muted mt-2"><i
                                            class="fas fa-info-circle me-1"></i>Tento názov uvidia vaši zákazníci pri
                                         rezervácii.</div>
                                </div>
                                <div class="col-12" id="subdomain_group">
                                    <label class="form-label fw-bold small text-muted text-uppercase" id="subdomain_label">Subdoména
                                        (odkaz) <span class="<?= $websiteChecked ? 'text-danger subdomain-required-indicator' : 'text-muted fw-normal small ms-1' ?>" id="subdomain_required_star"><?= $websiteChecked ? '*' : '(Voliteľné)' ?></span></label>
                                    <div class="input-group has-validation">
                                        <span class="input-group-text bg-light border-end-0"><i
                                                class="fas fa-link text-muted"></i></span>
                                        <input type="text" id="company_domain" <?= $websiteChecked ? 'required' : '' ?>
                                            class="form-control bg-light border-start-0" placeholder="moja-firma"
                                            value="<?= htmlspecialchars($prefillSubdomain); ?>">
                                        <span
                                            class="input-group-text text-muted border-0 fw-bold bg-light">.<?= APP_DOMAIN; ?></span>
                                    </div>
                                    <div class="form-text small text-muted mt-2" id="subdomain_help"><i
                                            class="fas fa-info-circle me-1"></i><?= $websiteChecked ? 'Odkaz pre vašu vlastnú webstránku a rezervácie.' : 'Ak nevyplníte, odkaz sa vygeneruje automaticky z názvu firmy pre profil a rezervácie.' ?></div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Krátky
                                        popis</label>
                                    <textarea id="company-desc" class="form-control rounded-3 bg-light" rows="3"
                                        placeholder="Popíšte svoje služby v jednej vete..."></textarea>
                                </div>
                            </div>
                        </div>

                        <div
                            class="form-section mt-5 mb-4 p-3 p-md-4 border rounded-4  shadow-sm category-selection-area">
                            <div class="form-section-title text-primary fw-bold mb-3 fs-5"><i
                                    class="fas fa-layer-group me-2"></i> Oblasť podnikania</div>
                            <p class="small text-muted mb-4">Vyberte si kategóriu a podkategóriu. Pomôže nám to lepšie
                                prispôsobiť váš účet na mieru.</p>

                            <!-- STEP 1: Main Category Selection -->
                            <div class="row g-2 mb-4" id="categoryGrid">
                                <!-- Categories injected by JS -->
                            </div>

                            <!-- STEP 2: Subcategory Selection (Hidden by default) -->
                            <div id="subcategorySection"
                                class="mt-4 p-4 border border-primary bg-primary bg-opacity-10 rounded-3 d-none">
                                <h6 class="fw-semibold mb-3 text-dark" id="subcatTitle">Vyberte konkrétne zameranie:
                                </h6>

                                <div id="subcategoryGrid" class="d-flex flex-wrap gap-2 mb-3">
                                    <!-- Subcategories injected here -->
                                </div>

                                <!-- "Other" Autocomplete Input -->
                                <div id="otherInputSection" class="mt-3 d-none">
                                    <label class="form-label fw-bold small text-muted text-uppercase mb-2">Vaše vlastné
                                        zameranie</label>
                                    <div class="position-relative" style="z-index: 1050;">
                                        <div class="position-absolute top-50 start-0 translate-middle-y ms-3">
                                            <i class="fas fa-search text-muted"></i>
                                        </div>
                                        <input type="text" id="otherInput" class="form-control rounded-3 border-2"
                                            style="padding-left: 2.75rem !important;"
                                            placeholder="Začnite písať (napr. Záhradník...)">

                                        <!-- Dropdown for autocomplete -->
                                        <div id="autocompleteDropdown"
                                            class="position-absolute w-100 mt-1 border rounded-3 shadow-lg d-none overflow-auto"
                                            style="max-height: 200px; z-index: 1060; background-color: #ffffff;">
                                            <!-- Autocomplete items -->
                                        </div>
                                    </div>
                                    <div class="form-text small text-muted mt-2 position-relative" style="z-index: 1;">
                                        <i class="fas fa-info-circle me-1"></i>Ak ste nenašli svoju kategóriu,
                                        jednoducho ju napíšte a my ju pridáme.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex mt-5">
                            <button type="button"
                                class="btn btn-primary-custom w-100 py-3 fw-bold c-next text-white shadow-lg"
                                data-next="2">Pokračovať k údajom <i class="fas fa-arrow-right ms-2"></i></button>
                        </div>
                    </div>

                    <!-- Step 2: Auth and Contact -->
                    <div class="company-step" id="cstep-2">
                        <div class="form-section p-4 mb-4 border-0 shadow-sm rounded-4 ">
                            <div class="form-section-title text-primary fw-bold mb-3 fs-5"><i
                                    class="fas fa-address-card me-2"></i> Vaše kontaktné údaje</div>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Meno</label>
                                    <input type="text" id="contact_firstname" class="form-control rounded-3 bg-light"
                                        value="<?= htmlspecialchars($prefillFname); ?>" required>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Priezvisko</label>
                                    <input type="text" id="contact_lastname" class="form-control rounded-3 bg-light"
                                        value="<?= htmlspecialchars($prefillLname); ?>" required>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Telefón pre
                                        rezervácie</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0"><i
                                                class="fas fa-phone text-muted"></i></span>
                                        <input type="tel" id="contact_phone"
                                             class="form-control bg-light border-start-0" placeholder="09XX XXX XXX"
                                            value="<?= htmlspecialchars($prefillPhone); ?>" required>
                                    </div>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Ulica a
                                        číslo</label>
                                    <input type="text" id="contact_street" class="form-control rounded-3 bg-light"
                                        placeholder="Hlavná 123" value="<?= htmlspecialchars($prefillStreet); ?>" required>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                                <div class="col-8">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Mesto</label>
                                    <input type="text" id="contact_city" class="form-control rounded-3 bg-light"
                                        placeholder="Bratislava" value="<?= htmlspecialchars($prefillCity); ?>" required>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                                <div class="col-4">
                                    <label class="form-label fw-bold small text-muted text-uppercase">PSČ</label>
                                    <input type="text" id="contact_zip" class="form-control rounded-3 bg-light"
                                        placeholder="81101" value="<?= htmlspecialchars($prefillZip); ?>" required>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                            </div>
                        </div>

                        <div class="form-section p-4 mb-4 border-0 shadow-sm rounded-4 ">
                            <div class="form-section-title text-primary fw-bold mb-3 fs-5"><i
                                    class="fas fa-lock me-2"></i> Prihlasovacie údaje</div>
                            <div class="row g-4">
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Administrátorský
                                        Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0"><i
                                                class="fas fa-envelope text-muted"></i></span>
                                        <input type="email" id="company_email"
                                            class="form-control bg-light border-start-0" placeholder="vas@email.sk"
                                            value="<?= htmlspecialchars($prefillEmail); ?>" required>
                                    </div>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Heslo</label>
                                    <div class="position-relative">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i
                                                    class="fas fa-lock text-muted"></i></span>
                                            <input type="password" id="company_password"
                                                class="form-control bg-light border-start-0" placeholder="Min. 8 znakov"
                                                autocomplete="new-password"
                                                required style="padding-right: 45px;">
                                        </div>
                                        <button type="button"
                                            class="btn position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent text-muted toggle-password-btn"
                                            aria-label="Zobraziť heslo" title="Zobraziť heslo"
                                            style="padding: 0.75rem 1rem; z-index: 10;"><i
                                                class="far fa-eye"></i></button>
                                    </div>
                                    <div class="password-strength-meter mt-3"
                                        style="height: 6px; background-color: #e2e8f0; border-radius: 4px; overflow: hidden; display: none;">
                                        <div class="password-strength-bar h-100"
                                            style="width: 0%; transition: all 0.3s ease;"></div>
                                    </div>
                                    <div class="password-strength-text small fw-bold mt-2" style="display: none;"></div>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase">Zopakujte
                                        heslo</label>
                                    <div class="position-relative">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0"><i
                                                    class="fas fa-lock text-muted"></i></span>
                                            <input type="password" id="company_password_confirm"
                                                class="form-control bg-light border-start-0" placeholder="Znovu heslo"
                                                autocomplete="new-password"
                                                required style="padding-right: 45px;">
                                        </div>
                                        <button type="button"
                                            class="btn position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent text-muted toggle-password-btn"
                                            aria-label="Zobraziť heslo" title="Zobraziť heslo"
                                            style="padding: 0.75rem 1rem; z-index: 10;"><i
                                                class="far fa-eye"></i></button>
                                    </div>
                                    <div class="form-text small text-muted mt-1"></div>
                                </div>
                            </div>
                        </div>

                        <div class="form-section mb-4">
                            <label class="form-label fw-bold small text-muted text-uppercase">Ako ste sa o nás
                                dozvedeli? (Voliteľné)</label>
                            <select id="marketing_source" class="form-select rounded-3">
                                <option value="">Zvoľte možnosť...</option>
                                <option value="google" <?= ($selectedSource ?? '') === 'google' ? 'selected' : '' ?>>Vyhľadávanie Google</option>
                                <option value="facebook" <?= ($selectedSource ?? '') === 'facebook' ? 'selected' : '' ?>>Facebook / Instagram</option>
                                <option value="recommendation" <?= ($selectedSource ?? '') === 'recommendation' ? 'selected' : '' ?>>Od známeho / kolegu</option>
                                <option value="tiktok" <?= ($selectedSource ?? '') === 'tiktok' ? 'selected' : '' ?>>TikTok</option>
                                <option value="other" <?= ($selectedSource ?? '') === 'other' ? 'selected' : '' ?>>Iné</option>
                            </select>
                        </div>

                        <div class="d-flex gap-3 mt-5">
                            <button type="button" class="btn btn-light flex-fill c-prev py-3 fw-bold rounded-3"
                                data-prev="1">Späť</button>
                            <button type="button"
                                class="btn btn-primary-custom flex-fill py-3 fw-bold c-next text-white rounded-3 shadow-lg"
                                data-next="3">Pokračovať k plánom <i class="fas fa-arrow-right ms-2"></i></button>
                        </div>
                    </div>

                    <!-- Step 3: Pricing -->
                    <div class="company-step" id="cstep-3">
                        <div class="form-section mb-4">
                            <div class="text-center mb-4">
                                <h4 class="fw-bold text-primary mb-2">Vyberte si plán pre váš biznis</h4>
                                <p class="text-muted small">Začnite s Lavdin <strong>zadarmo</strong>. Bez viazanosti,
                                    bez kreditnej karty.</p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <!-- FREE PLAN -->
                            <div class="col-md-6">
                                <div class="card border-0 h-100 shadow-sm pricing-card position-relative">
                                    <div class="card-body text-center d-flex flex-column p-3">
                                        <input class="form-check-input position-absolute top-0 end-0 m-3"
                                            type="radio" name="billing_plan" id="plan-free" value="free" <?= $planParam === 'free' ? 'checked' : '' ?>>
                                        <h5 class="card-title fw-bold mt-1 mb-1">Free</h5>
                                        <div class="fs-3 fw-bold text-dark mb-1">0 €<span
                                                class="fs-6 text-muted fw-normal">/mes.</span></div>
                                        <ul class="list-unstyled text-start small mb-auto mx-auto mt-3">
                                            <li class="mb-1"><i class="fas fa-check text-secondary me-2"></i> 50
                                                rezervácií mesačne</li>
                                            <li class="mb-1"><i class="fas fa-check text-secondary me-2"></i> 1
                                                zamestnanec</li>
                                            <li class="mb-1 text-muted opacity-50"><i class="fas fa-times me-2"></i>
                                                Bez vlastnej subdomény</li>
                                        </ul>
                                        <label class="stretched-link cursor-pointer" for="plan-free" aria-label="Vybrať balík Free"></label>
                                    </div>
                                </div>
                            </div>
                            <!-- STARTER PLAN -->
                            <div class="col-md-6">
                                <div class="card border-0 h-100 shadow-sm pricing-card border-info position-relative">
                                    <div class="card-body text-center d-flex flex-column p-3">
                                        <input class="form-check-input position-absolute top-0 end-0 m-3"
                                            type="radio" name="billing_plan" id="plan-starter" value="starter" <?= $planParam === 'starter' ? 'checked' : '' ?>>
                                        <h5 class="card-title fw-bold text-info mt-1 mb-1">Starter</h5>
                                        <div class="fs-3 fw-bold text-dark mb-1">2.99 €<span
                                                class="fs-6 text-muted fw-normal">/mes.</span></div>
                                        <ul class="list-unstyled text-start small mb-auto mx-auto mt-3">
                                            <li class="mb-1 fw-bold"><i class="fas fa-check text-info me-2"></i>
                                                Neobmedzené rezervácie</li>
                                            <li class="mb-1"><i class="fas fa-check text-info me-2"></i> Max. 3
                                                zamestnanci</li>
                                            <li class="mb-1"><i class="fas fa-check text-info me-2"></i> Vlastná
                                                rezervačná stránka</li>
                                        </ul>
                                        <label class="stretched-link cursor-pointer" for="plan-starter" aria-label="Vybrať balík Starter"></label>
                                    </div>
                                </div>
                            </div>
                            <!-- PRO PLAN -->
                            <div class="col-md-6">
                                <div class="card border-primary border-2 h-100 shadow pricing-card position-relative">
                                    <div class="card-body text-center d-flex flex-column p-3">
                                        <div
                                            class="position-absolute top-0 start-50 translate-middle badge bg-primary rounded-pill px-2 py-1 shadow-sm">
                                            Najobľúbenejší</div>
                                        <input class="form-check-input position-absolute top-0 end-0 m-3"
                                            type="radio" name="billing_plan" id="plan-pro" value="pro" <?= $planParam === 'pro' ? 'checked' : '' ?>>
                                        <h5 class="card-title fw-bold text-primary mt-2 mb-1">Pro</h5>
                                        <div class="fs-3 fw-bold text-primary mb-1">9.99 €<span
                                                class="fs-6 text-muted fw-normal">/mes.</span></div>
                                        <ul class="list-unstyled text-start small mb-auto mx-auto mt-3">
                                            <li class="mb-1 fw-bold"><i class="fas fa-check text-primary me-2"></i>
                                                Všetko zo Starter</li>
                                            <li class="mb-1"><i class="fas fa-check text-primary me-2"></i> Až 10
                                                zamestnancov</li>
                                            <li class="mb-1"><i class="fas fa-check text-primary me-2"></i>
                                                E-commerce</li>
                                        </ul>
                                        <label class="stretched-link cursor-pointer" for="plan-pro" aria-label="Vybrať balík Pro"></label>
                                    </div>
                                </div>
                            </div>
                            <!-- ULTIMATE PLAN -->
                            <div class="col-md-6">
                                <div class="card border-0 h-100 shadow pricing-card position-relative">
                                    <div class="card-body text-center d-flex flex-column p-3">
                                        <input class="form-check-input position-absolute top-0 end-0 m-3"
                                            type="radio" name="billing_plan" id="plan-ultimate" value="ultimate" <?= $planParam === 'ultimate' ? 'checked' : '' ?>>
                                        <h5 class="card-title fw-bold text-warning mt-1 mb-1">Ultimate <i
                                                class="fas fa-crown"></i></h5>
                                        <div class="fs-3 fw-bold text-warning mb-1">16.99 €<span
                                                class="fs-6 text-muted fw-normal">/mes.</span></div>
                                        <ul class="list-unstyled text-start small mb-auto mx-auto mt-3">
                                            <li class="mb-1 fw-bold"><i class="fas fa-check text-warning me-2"></i>
                                                Všetko z Pro</li>
                                            <li class="mb-1"><i class="fas fa-check text-warning me-2"></i>
                                                Neobmedzení zamestnanci</li>
                                        </ul>
                                        <label class="stretched-link cursor-pointer" for="plan-ultimate" aria-label="Vybrať balík Ultimate"></label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-section mt-4 mb-4" id="free-tier-verification-choice" style="<?= $planParam === 'free' ? 'display: block;' : 'display: none;' ?>">
                            <div class="form-section-title text-primary fw-bold mb-3 fs-5"><i
                                    class="fas fa-check-circle me-2"></i> Overenie účtu (Free plán)</div>
                            <div class="d-flex flex-column gap-3">
                                <div
                                    class="card border-primary bg-primary bg-opacity-10 h-100 shadow-sm cursor-pointer hover-elevate position-relative">
                                    <div class="card-body d-flex align-items-center">
                                        <input class="form-check-input me-3" type="radio" name="verify_method"
                                            id="vm_card" value="card" checked>
                                        <div>
                                            <h6 class="fw-bold mb-1 text-primary">Platobnou kartou (Odporúčané)</h6>
                                            <p class="small mb-0 text-muted">Okamžitá verifikácia, žiadne poplatky.
                                            </p>
                                        </div>
                                        <label class="stretched-link cursor-pointer" for="vm_card" aria-label="Overenie platobnou kartou"></label>
                                    </div>
                                </div>
                                <div class="card border border-2 h-100 shadow-sm cursor-pointer hover-elevate position-relative">
                                    <div class="card-body d-flex align-items-center">
                                        <input class="form-check-input me-3" type="radio" name="verify_method"
                                            id="vm_email" value="email">
                                        <div>
                                            <h6 class="fw-bold mb-1">E-mailom (s obmedzeniami)</h6>
                                        </div>
                                        <label class="stretched-link cursor-pointer" for="vm_email" aria-label="Overenie e-mailom"></label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            class="form-check mt-5 mb-4 bg-primary bg-opacity-10 p-3 p-md-4 rounded-3 border border-primary border-opacity-25">
                            <input class="form-check-input ms-1 me-3 fs-5 mt-1" type="checkbox" id="comp-terms"
                                required>
                            <label class="form-check-label text-dark" for="comp-terms">
                                Súhlasím s <a href="/legal/platform" target="_blank"
                                    class="fw-bold text-primary text-decoration-none">Podmienkami používania
                                    platformy</a>,
                                <a href="/legal/business" target="_blank"
                                    class="fw-bold text-primary text-decoration-none">Obchodnými podmienkami pre
                                    firmy</a> a
                                <a href="/legal/dpa" target="_blank"
                                    class="fw-bold text-primary text-decoration-none">DPA – Zmluvou o spracúvaní
                                    osobných údajov</a>.
                            </label>
                        </div>

                        <div class="d-flex gap-3 mt-4">
                            <button type="button" class="btn btn-light flex-fill c-prev py-3 fw-bold rounded-3"
                                data-prev="2">Späť</button>
                            <button type="button"
                                class="btn btn-primary-custom flex-fill py-3 fw-bold shadow-lg btn-finish-reg text-white rounded-3"
                                data-type="company" id="btnCompSubmit">
                                Dokončiť registráciu <i class="fas fa-rocket ms-2"></i>
                            </button>
                        </div>
                    </div>
                    <p class="text-center mt-4 small text-muted">Máte už firmu? <a href="/login"
                            class="text-primary fw-bold text-decoration-none">Prihláste sa</a></p>
                </div>
            </div>
        </div>
    </div>
</div>