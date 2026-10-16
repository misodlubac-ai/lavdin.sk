<?php

/**
 * View: Auth/login
 * User & Merchant Login Portal
 *
 * Architectural Role:
 * Primary authentication interface supporting email/password credentials, Google OAuth, remember-me sessions, and 2FA trigger.
 *
 * Layout Mode:
 * Layout/master.php (with $is_login_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Auth\AuthController::login() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/global/forgot_password_modal.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|null    $error                 Authentication error message
 * @var string|null    $redirect              Post-login destination URL redirect
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="auth-page-wrapper">
    <div class="auth-container-premium reveal-up position-relative">
        <a class="auth-close-modern" <?php
        if (empty($is_android_app)):
            if (function_exists('get_company_url')): $homeUrl = get_company_url();
            endif; ?> href="<?= !empty($homeUrl) ? $homeUrl : null; ?>"
            title="Zavrieť a vrátiť sa na domovskú stránku">
            <i class="fas fa-times"></i>
        </a>
        <!-- Visual Side -->
        <div class="auth-visual-side">
            <div class="visual-content">
                <div class="mb-5">
                    <div class="auth-icon-wrapper"
                        style="background: rgba(255,255,255,0.1) !important; border-color: rgba(255,255,255,0.1) !important;">
                        <i class="fas fa-lock fa-lg" style="color: #fff !important;"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-3" style="color: #fff;">Vitajte <span class="fw-normal"
                            style="color: rgba(255,255,255,0.7);">späť</span>
                    </h2>
                    <p class="fs-5" style="color: rgba(255,255,255,0.7);">Prihláste sa do svojho účtu a pokračujte v
                        práci so systémom
                        Lavdin.</p>
                </div>
                <div class="mt-auto">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="/assets/images/brand/lavdin.png" alt="Lavdin" class="auth-logo-adaptive"
                            style="height: 32px; width: auto; filter: brightness(0) invert(1);">
                        <span class="small" style="color: rgba(255,255,255,0.6);">Spravujte svoje rezervácie
                            efektívne</span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <!-- Form Side -->
        <div class="auth-form-side">
            <div id="login-content-wrapper" class="w-100">
                <?php if (!empty($is_android_app)): ?>
                <div class="text-center mb-5 mt-3">
                    <img src="/assets/images/brand/lavdin.png" alt="Lavdin" style="height: 40px;" class="mb-3">
                    <h4 class="fw-bold" style="color: var(--color-text-main);">Vitajte v aplikácii</h4>
                    <p class="small" style="color: var(--color-text-muted);">Prihláste sa pre pokračovanie</p>
                </div>
                <?php else: ?>
                <div class="text-center mb-4 d-lg-none">
                    <!-- Subtle logo on mobile -->
                    <img src="/assets/images/brand/lavdin.png" alt="Lavdin" style="height: 28px; opacity: 0.8;"
                        class="mb-2 auth-logo-adaptive">
                </div>
                <?php endif; ?>
                <form method="POST" id="heroLoginForm">
                    <div class="alert alert-danger bg-danger bg-opacity-10 text-danger mb-4 small client-login-error auth-alert-hidden"
                        style="display: none; "></div>
                    <?php csrf_field(); ?>

                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2"
                            style="font-size: 0.85rem; color: var(--color-text-main); letter-spacing: 0.5px;">E-mail
                            alebo meno</label>
                        <input type="text" name="username" class="form-control px-3 py-3 auth-input-elegant"
                            style=" border: 1px solid var(--color-border); background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); font-size: 0.95rem; box-shadow: none; transition: all 0.2s;"
                            placeholder="vas@email.sem" required autofocus>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-2">
                            <label class="form-label fw-bold mb-0"
                                style="font-size: 0.85rem; color: var(--color-text-main); letter-spacing: 0.5px;">Heslo</label>
                            <a href="/recovery" class="small fw-bold text-decoration-none auth-forgot-link"
                                style="color: var(--pm-blue, #3b82f6); transition: opacity 0.2s;">Zabudli ste?</a>
                        </div>
                        <div class="position-relative">
                            <input type="password" name="password" class="form-control px-3 py-3 auth-input-elegant"
                                style=" border: 1px solid var(--color-border); background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); font-size: 0.95rem; box-shadow: none; transition: all 0.2s; padding-right: 45px;"
                                placeholder="Zadajte vaše heslo" required>
                            <button type="button"
                                class="btn position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent text-muted toggle-password-btn"
                                aria-label="Zobraziť heslo" title="Zobraziť heslo"
                                style="padding: 0.75rem 1rem; z-index: 10;">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center mb-4 pb-2">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember"
                            style="width: 1.1rem; height: 1.1rem; border-color: var(--color-border); cursor: pointer; ">
                        <label class="form-check-label small ms-2 fw-500" for="remember"
                            style="color: var(--color-text-muted); cursor: pointer;">Zapamätať si ma</label>
                    </div>

                    <button type="submit" class="btn btn-lavdin-primary w-100 py-3 fw-bold auth-submit-btn"
                        style="color: #ffffff;  font-size: 1rem; letter-spacing: 0.3px;">
                        Prihlásiť sa <i class="fas fa-sign-in-alt ms-2 opacity-75"></i>
                    </button>

                    <div class="position-relative text-center my-4">
                        <hr style="border-color: var(--color-border); opacity: 0.6; margin: 0;">
                        <span class="position-absolute top-50 start-50 translate-middle px-3 small fw-500"
                            style="background: var(--color-bg-card, #fff); color: var(--color-text-muted);">alebo</span>
                    </div>

                    <a href="/google" data-no-ajax
                        class="btn w-100 py-3 fw-bold d-flex align-items-center justify-content-center gap-2 auth-google-btn-elegant"
                        style=" border: 1px solid var(--color-border); background: var(--color-bg-card, #fff); color: var(--color-text-main); font-size: 0.95rem; transition: background 0.2s;">
                        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google"
                            width="20" height="20">
                        Prihlásiť sa cez Google
                    </a>
                </form>
                <div class="text-center pt-4 mt-4" style="border-top: 1px solid var(--color-border);">
                    <p class="small mb-0" style="color: var(--color-text-muted);">Ešte nemáte účet? <a href="/register"
                            class="fw-bold text-decoration-none ms-1"
                            style="color: var(--pm-blue, #3b82f6);">Zaregistrujte sa</a></p>
                </div>
            </div>
        </div>
    </div>
</div>