<?php

/**
 * View: Auth/verify
 * Email Verification Notice
 *
 * Architectural Role:
 * Informational page instructing newly registered users to check their email inbox to confirm their account.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Auth\AuthController::verifyNotice() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $email                 Registered email address awaiting confirmation
 */
?>
<div class="auth-page-wrapper">
    <div class="auth-container-premium reveal-up">
        <!-- Visual Side -->
        <div class="auth-visual-side">
            <div class="visual-content">
                <div class="mb-5">
                    <div
                        style="width: 45px; height: 45px; background: white;  display: flex; align-items: center; justify-content: center; margin-bottom: 20px;">
                        <i class="fas fa-envelope-open-text text-primary fa-lg"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-3">
                        Overenie <span class="opacity-75">účtu</span>
                    </h2>
                    <p class="fs-5 opacity-75">
                        Pomáhame udržiavať komunitu bezpečnú overovaním e-mailových adries našich používateľov.
                    </p>
                </div>
                <div class="mt-auto">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="small opacity-75">Bezpečné a spoľahlivé pripojenie</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Side -->
        <div class="auth-form-side">
            <div class="verify-content-wrapper text-center">
                <img src="/assets/images/brand/lavdin.png" alt="Lavdin" height="40" class="mb-4 logo-img">

                <?php
                /**
                 * @var array|null $verification_result
                 * @var bool $already_verified
                 * @var bool $resend_success
                 * @var bool $resend_error
                 * @var string $email_param
                 * @var bool $registered
                 */
                if (!(empty($verification_result)) && $verification_result !== null): ?>
                <?php if ($verification_result['success']): ?>
                <!-- SUCCESS SCREEN -->
                <div class="mb-4 text-center">
                    <div class="mb-4 text-success" style="font-size: 4rem;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h2 class="fw-bold mb-2">E-mail bol overený!</h2>
                    <p class="text-muted">Váš účet je teraz plne aktívny. Môžete sa prihlásiť a začať používať systém.
                    </p>
                </div>
                <a href="<?= htmlspecialchars($verification_result['redirect'] ?? 'login.php'); ?>"
                    class="btn btn-primary-custom w-100 py-3 fw-bold mt-3" data-no-ajax data-no-transition>
                    Prihlásiť sa do účtu <i class="fas fa-sign-in-alt ms-2"></i>
                </a>
                <?php else: ?>
                <!-- FAILURE SCREEN -->
                <div class="mb-4 text-center">
                    <div class="mb-4 text-danger" style="font-size: 4rem;">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h2 class="fw-bold mb-2">Chyba overenia</h2>
                    <p class="text-danger small bg-danger bg-opacity-10 py-2 rounded-2 mb-3">
                        <?= htmlspecialchars($verification_result['error']); ?>
                    </p>
                    <p class="text-muted small">Platnosť overovacieho odkazu pravdepodobne vypršala alebo bol odkaz
                        nesprávny.</p>
                </div>

                <div class="border-top border-white border-opacity-5 pt-4 mt-4">
                    <h5 class="fw-bold small text-muted text-uppercase mb-3">Zaslať nový odkaz</h5>
                    <?php if ($resend_success): ?>
                    <div class="alert alert-success small py-3 rounded-3"><?= $resend_success; ?></div>
                    <?php elseif ($resend_error): ?>
                    <div class="alert alert-danger small py-3 rounded-3"><?= $resend_error; ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <?php csrf_field(); ?>
                        <div class="mb-3 text-start">
                            <label class="form-label small fw-bold text-muted">Váš registračný e-mail</label>
                            <input type="email" name="resend_email" class="input-premium w-100"
                                placeholder="vas@email.com" value="<?= htmlspecialchars($email_param); ?>" required>
                        </div>
                        <button type="submit" class="btn btn-outline-primary w-100 py-3 fw-bold">
                            Odoslať nový overovací odkaz <i class="fas fa-paper-plane ms-2"></i>
                        </button>
                    </form>
                </div>
                <?php endif; ?>

                <?php elseif ($already_verified): ?>
                <!-- ALREADY VERIFIED SCREEN -->
                <div class="mb-4 text-center">
                    <div class="mb-4 text-success animate-bounce" style="font-size: 4rem;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h2 class="fw-bold mb-2">E-mail je už overený!</h2>
                    <p class="text-muted">
                        E-mailová adresa <strong><?= htmlspecialchars($email_param); ?></strong> už
                        bola úspešne overená. Môžete sa bez problémov prihlásiť.
                    </p>
                </div>
                <a href="login" class="btn btn-primary-custom w-100 py-3 fw-bold mt-3" data-no-ajax data-no-transition>
                    Prihlásiť sa do účtu <i class="fas fa-sign-in-alt ms-2"></i>
                </a>

                <?php elseif ($registered || !empty($email_param)): ?>
                <!-- REGISTERED / EMAIL NOTIFICATION SCREEN -->
                <div class="mb-4 text-center">
                    <div class="mb-4 text-primary animate-bounce" style="font-size: 4rem;">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <h2 class="fw-bold mb-2">Skontrolujte si schránku</h2>
                    <p class="text-muted">
                        Overovací e-mail bol úspešne odoslaný na adresu:<br>
                        <strong><?= htmlspecialchars($email_param); ?></strong>
                    </p>
                    <p class="small text-muted mt-3">Kliknite na odkaz v e-maile a dokončite aktiváciu vášho účtu.</p>
                </div>

                <div class="border-top border-white border-opacity-5 pt-4 mt-4 text-start">
                    <h5 class="fw-bold small text-muted text-uppercase mb-3 text-center">Nedorazil vám e-mail?</h5>
                    <?php if ($resend_success): ?>
                    <div class="alert alert-success small py-3 rounded-3 text-center">
                        <?= $resend_success; ?>
                    </div>
                    <?php elseif ($resend_error): ?>
                    <div class="alert alert-danger small py-3 rounded-3 text-center">
                        <?= $resend_error; ?>
                    </div>
                    <?php endif; ?>
                    <form method="POST">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="resend_email" value="<?= htmlspecialchars($email_param); ?>">
                        <button type="submit" class="btn btn-outline-primary w-100 py-3 fw-bold">
                            Odoslať znova <i class="fas fa-redo-alt ms-2"></i>
                        </button>
                    </form>
                </div>
                <?php else: ?>
                <!-- GENERAL LANDING SCREEN -->
                <div class="mb-4 text-center">
                    <div class="mb-4 text-muted" style="font-size: 4rem;">
                        <i class="fas fa-envelope-open-text"></i>
                    </div>
                    <h2 class="fw-bold mb-2">Overenie e-mailu</h2>
                    <p class="text-muted">Zadajte svoj registračný e-mail a my vám pošleme odkaz pre aktiváciu účtu.</p>
                </div>

                <?php if ($resend_success): ?>
                <div class="alert alert-success small py-3 rounded-3"><?= $resend_success; ?></div>
                <?php elseif ($resend_error): ?>
                <div class="alert alert-danger small py-3 rounded-3"><?= $resend_error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <?php csrf_field(); ?>
                    <div class="mb-4 text-start">
                        <label class="form-label small fw-bold text-muted">Registračný e-mail</label>
                        <input type="email" name="resend_email" class="input-premium w-100" placeholder="vas@email.com"
                            required>
                    </div>
                    <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold">
                        Odoslať overovací odkaz <i class="fas fa-paper-plane ms-2"></i>
                    </button>
                </form>
                <?php endif; ?>

                <div class="text-center pt-5 mt-4 border-top border-white border-opacity-5">
                    <p class="small text-muted">Späť na <a href="login"
                            class="fw-bold text-primary text-decoration-none">Prihlásenie</a></p>
                </div>
            </div>
        </div>
    </div>
</div>