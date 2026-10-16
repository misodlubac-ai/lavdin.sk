<?php

/**
 * View: Auth/google_setup
 * Google OAuth Profile Completion
 *
 * Architectural Role:
 * Post-social login onboarding step allowing new OAuth users to complete their profile and choose account role.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Auth\AuthController::googleCallback() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $email                 Verified Google account email
 * @var string         $name                  Google account display name
 * @var string         $google_id             OAuth provider user identifier
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="auth-page-wrapper"
    style="min-height: 100vh; padding: 100px 20px;; display: flex; align-items: center; justify-content: center;">
    <div class="auth-container-premium reveal-up"
        style="max-width: 600px; width: 100%; background: #fff;  box-shadow: 0 25px 50px -12px rgba(0,0,0,0.1); padding: 50px; display: block;">
        <div class="text-center mb-5">
            <h2 class="fw-bold mb-2">Vitajte, <?= htmlspecialchars($google_user['firstname'] ?? null); ?>!</h2>
            <p class="text-muted">Pre dokončenie registrácie si zvoľte typ účtu.</p>
        </div>

        <?php if (!empty($error)): ?>
        <div class="alert alert-danger mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Role Selection Splash -->
        <div id="role-selection" class="flex-column gap-3" style="display: flex;">
            <div role="button" tabindex="0" id="show-customer-setup-btn"
                class="btn border role-btn p-3 d-flex align-items-center text-start w-100">
                <div class="icon-wrapper me-3"
                    style="width: 50px; height: 50px; background: rgba(37, 99, 235, 0.1);  display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="fas fa-user-circle fa-xl text-primary"></i>
                </div>
                <div>
                    <span class="fw-bold fs-5 d-block mb-1">Chcem si rezervovať služby (Zákazník)</span>
                    <span class="small text-muted d-block" style="white-space: normal;">Vytvorte si účet pre jednoduché
                        a rýchle online rezervácie termínov u vašich obľúbených profesionálov.</span>
                </div>
            </div>

            <a href="/register/?role=company&google=1"
                class="btn border role-btn p-3 d-flex align-items-center text-start w-100 mt-2 text-decoration-none">
                <div class="icon-wrapper me-3"
                    style="width: 50px; height: 50px; background: rgba(37, 99, 235, 0.1);  display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="fas fa-briefcase fa-xl text-primary"></i>
                </div>
                <div>
                    <span class="fw-bold fs-5 d-block mb-1">Chcem ponúkať služby (Firma / Podnikateľ)</span>
                    <span class="small text-muted d-block" style="white-space: normal;">Rozbehnite svoj online
                        rezervačný systém, začnite prijímať rezervácie a efektívne riadiť svoj čas a tím.</span>
                </div>
            </a>
        </div>
        <!-- Customer Setup Form (Hidden initially) -->
        <form method="POST" id="customer-setup" style="display: none;">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="complete_customer">

            <div class="mb-4 text-center">
                <h4 class="fw-bold">Nastavenie hesla</h4>
                <p class="small text-muted">Nastavte si heslo pre svoj zákaznícky účet. Budete sa ním môcť prihlásiť, ak
                    nebudete chcieť použiť Google.</p>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold small text-uppercase text-muted">Zvoľte si heslo</label>
                <input type="password" name="password" class="form-control input-premium rounded-1"
                    placeholder="Minimálne 8 znakov" required>
                <div class="password-strength-meter mt-2"
                    style="height: 4px; background-color: #e2e8f0;  overflow: hidden; display: none;">
                    <div class="password-strength-bar h-100" style="width: 0%; transition: all 0.3s ease;"></div>
                </div>
                <div class="password-strength-text small fw-bold mt-1" style="display: none;"></div>
            </div>

            <!-- UPDATE 1: Google customer registration must not bypass the Platform Terms acceptance used by password registration. -->
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="platform_terms" id="google-platform-terms"
                    value="1" required>
                <label class="form-check-label small text-muted" for="google-platform-terms">Súhlasím s <a
                        href="/legal/platform" target="_blank">Podmienkami používania platformy Lavdin</a>.</label>
            </div>
            <p class="small text-muted mb-4">Informácie o spracúvaní osobných údajov nájdete v <a href="/privacy"
                    target="_blank">Zásadách ochrany osobných údajov</a>.</p>


            <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold" >
                Dokončiť registráciu
            </button>
            <button type="button" id="back-to-roles-btn"
                class="btn btn-link w-100 mt-2 text-muted text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i> Späť na výber roly
            </button>
        </form>
    </div>
</div>