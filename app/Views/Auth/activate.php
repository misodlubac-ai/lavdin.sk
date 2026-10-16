<?php

/**
 * View: Auth/activate
 * Account Email Activation Feedback
 *
 * Architectural Role:
 * Account email activation verification screen displaying confirmation status, token expiration alerts, or resend links.
 *
 * Layout Mode:
 * Layout/master.php (with $is_register_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Auth\AuthController::activate() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $action                Activation outcome status code
 * @var bool           $success               Whether activation was successful
 * @var bool           $rejected              Whether token was rejected or expired
 * @var bool           $error                 Whether an error occurred
 * @var array|null     $user                  User account entity record
 * @var string|null    $token                 Activation token parameter
 */
?>
<div class="auth-page-wrapper">
    <div class="auth-container-premium reveal-up">
        <!-- Visual Side -->
        <div class="auth-visual-side">
            <div class="visual-content">
                <div class="mb-5">
                    <?php
                    /**
                     * @var string $action
                     * @var bool $success
                     * @var bool $rejected
                     * @var bool $error
                     * @var array|null $user
                     * @var string|null $token
                    */
                    if ($action === 'reject'): ?>
                    <div class="auth-icon-wrapper">
                        <i class="fas fa-trash-alt fa-lg"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-3">
                        Zrušenie <span class="opacity-75">profilu</span>
                    </h2>
                    <p class="fs-5 opacity-75">
                        Rozhodli ste sa nezverejniť vašu prevádzku na portáli lavdin.sk.
                    </p>
                    <?php else: ?>
                    <div class="auth-icon-wrapper">
                        <i class="fas fa-key fa-lg"></i>
                    </div>
                    <h2 style="color: #ffffff" class="display-5 fw-bold mb-3">
                        Aktivácia účtu
                    </h2>
                    <p class="fs-5 opacity-75">
                        Zvoľte si bezpečné heslo na prístup k vášmu novému účtu v systéme.
                    </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Form Side -->
        <div class="auth-form-side">
            <div class="verify-content-wrapper text-center">
                <img src="/assets/images/brand/lavdin.png" alt="Lavdin" height="40" class="mb-4 logo-img">

                <?php if ($rejected): ?>
                <!-- REJECTED SUCCESS SCREEN -->
                <div class="mb-4 text-center">
                    <div class="mb-4 text-secondary" style="font-size: 4rem;">
                        <i class="fas fa-trash"></i>
                    </div>
                    <h2 class="fw-bold mb-2">Profil bol zmazaný</h2>
                    <p class="text-muted">Vaša prevádzka a účet boli natrvalo odstránené z nášho systému.</p>
                </div>
                <?php elseif ($success): ?>
                <!-- SUCCESS SCREEN -->
                <div class="mb-4 text-center">
                    <div class="mb-4 text-success" style="font-size: 4rem;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h2 class="fw-bold mb-2">Účet bol aktivovaný!</h2>
                    <p class="text-muted">Vaše heslo bolo úspešne nastavené. Môžete sa prihlásiť a začať používať
                        systém.</p>
                </div>
                <a href="https://www.lavdin.sk/login/" class="btn btn-primary-custom w-100 py-3 fw-bold mt-3"
                    data-no-ajax data-no-transition>
                    Prihlásiť sa do účtu <i class="fas fa-sign-in-alt ms-2"></i>
                </a>
                <?php elseif ($error && !$user): ?>
                <!-- FATAL ERROR SCREEN (Invalid token) -->
                <div class="mb-4 text-center">
                    <div class="mb-4 text-danger" style="font-size: 4rem;">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h2 class="fw-bold mb-2">Chyba aktivácie</h2>
                    <p class="text-danger small bg-danger bg-opacity-10 py-2 rounded-2 mb-3">
                        <?= htmlspecialchars($error); ?>
                    </p>
                    <p class="text-muted small">Tento odkaz je buď nesprávny, alebo už vypršal. Pre nový odkaz
                        kontaktujte administrátora.</p>
                </div>
                <?php elseif ($action === 'reject'): ?>
                <!-- REJECT CONFIRMATION SCREEN -->
                <div class="mb-4 text-center">
                    <h2 class="fw-bold mb-2">Naozaj chcete zrušiť profil?</h2>
                    <p class="text-muted">
                        Kliknutím na tlačidlo nižšie natrvalo vymažete predpripravený profil prevádzky z nášho systému.
                    </p>
                </div>
                <?php if ($error): ?>
                <div class="alert alert-danger small py-3 rounded-3 text-start">
                    <?= htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>
                <form method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="reject_confirm" value="1">
                    <button type="submit" class="btn btn-danger w-100 py-3 fw-bold"
                        >
                        Áno, natrvalo vymazať profil <i class="fas fa-trash-alt ms-2"></i>
                    </button>
                    <a href="activate?token=<?= htmlspecialchars($token); ?>"
                        class="btn btn-outline-secondary w-100 py-3 fw-bold mt-2"
                        >
                        Späť na aktiváciu
                    </a>
                </form>
                <?php else: ?>
                <!-- ACTIVATION FORM SCREEN -->
                <div class="mb-4 text-center">
                    <h2 class="fw-bold mb-2">
                        <?= $action === 'edit' ? 'Aktivácia a úprava údajov' : 'Aktivácia vášho účtu'; ?>
                    </h2>
                    <p class="text-muted">
                        Vitajte,
                        <strong><?= htmlspecialchars(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? '')); ?></strong>!<br>
                        Zadajte nové heslo pre váš účet <strong><?= htmlspecialchars($user['email'] ?? ''); ?></strong>.
                    </p>
                    <?php if ($action === 'edit'): ?>
                    <p class="text-primary small fw-bold mt-2"><i class="fas fa-info-circle me-1"></i> Po aktivácii
                        budete môcť upraviť všetky údaje profilu.</p>
                    <?php endif; ?>
                </div>

                <?php if ($error): ?>
                <div class="alert alert-danger small py-3 rounded-3 text-start">
                    <?= htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <?php csrf_field(); ?>
                    <div class="mb-3 text-start">
                        <label class="form-label small fw-bold text-muted">Nové heslo</label>
                        <input type="password" name="password" class="input-premium w-100" required minlength="8"
                            placeholder="Min. 8 znakov">
                    </div>
                    <div class="mb-4 text-start">
                        <label class="form-label small fw-bold text-muted">Potvrdenie hesla</label>
                        <input type="password" name="password_confirm" class="input-premium w-100" required
                            minlength="8" placeholder="Zadajte heslo znova">
                    </div>
                    <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold">
                        Nastaviť heslo a aktivovať <i class="fas fa-arrow-right ms-2"></i>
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