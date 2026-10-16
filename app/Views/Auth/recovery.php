<?php



/**
 * View: Auth/recovery
 * Password Recovery & Reset Form
 *
 * Architectural Role:
 * Password recovery request form and password reset submission form with cryptographic token validation.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Auth\AuthController::recovery() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $mode                  Operation mode: request or reset
 * @var string|null    $token                 Reset token string
 * @var string|null    $error                 Recovery processing error
 * @var string         $current_csrf_token    CSRF protection token
 */

?>
<div class="auth-page-wrapper">
    <div class="auth-container-premium reveal-up">
        <!-- Visual Side -->
        <div class="auth-visual-side">
            <div class="visual-content">
                <div class="mb-5">
                    <div class="auth-icon-wrapper">
                        <i class="fas <?php
                                                if ($mode === 'settings') {
                                                    echo 'fa-user-shield';
                                                } elseif ($mode === 'reset') {
                                                    echo 'fa-key';
                                                } else {
                                                    echo 'fa-life-ring fa-lg';
                                                } ?>"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-3">
                        <?php
                        if ($mode === 'settings') {
                            echo 'Zmeňte si <span class="opacity-75">heslo</span>';
                        } elseif ($mode === 'reset') {
                            echo 'Zabezpečte <span class="opacity-75">svoj účet</span>';
                        } else {
                            echo 'Pomoc s <span class="opacity-75">prístupom</span>';
                        }
?>
                    </h2>
                    <p class="fs-5 opacity-75">
                        <?php
if ($mode === 'settings') {
    echo 'Pravidelná zmena hesla zvyšuje bezpečnosť vášho účtu.';
} elseif ($mode === 'reset') {
    echo 'Zvoľte si nové silné heslo, ktoré si budete pamätať.';
} else {
    echo 'Nebojte sa, každému sa to stane. Stačí zadať email a pošleme vám návod.';
}
?>
                    </p>
                </div>
                <div class="mt-auto">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="d-flex shadow-lg">
                            <img src="https://i.pravatar.cc/40?u=4" class="rounded-circle border border-2 border-white"
                                width="35" alt="User">
                            <img src="https://i.pravatar.cc/40?u=5"
                                class="rounded-circle border border-2 border-white ms-n2" width="35" alt="User">
                            <img src="https://i.pravatar.cc/40?u=6"
                                class="rounded-circle border border-2 border-white ms-n2" width="35" alt="User">
                        </div>
                        <span class="small opacity-75">Vaša bezpečnosť je našou prioritou</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Side -->
        <div class="auth-form-side">
            <div class="recovery-content-wrapper">
                <div class="mb-5 text-center">
                    <img src="/assets/images/brand/lavdin.png" alt="Lavdin" height="40" class="mb-4 logo-img">
                    <h2 class="fw-bold mb-1">
                        <?php
if ($mode === 'settings') {
    echo 'Zmena hesla';
} elseif ($mode === 'reset') {
    echo 'Nové heslo';
} else {
    echo 'Zabudnuté heslo?';
}
?>
                    </h2>
                    <p class="text-muted small">
                        <?php
if ($mode === 'settings') {
    echo 'Zadajte svoje súčasné a nové heslo.';
} elseif ($mode === 'reset') {
    echo 'Zadajte a potvrďte svoje nové prístupové heslo.';
} else {
    echo 'Zadajte svoj e-mail a pošleme vám odkaz na obnovu.';
}
?>
                    </p>
                </div>

                <div id="message" class="alert d-none small py-3 mb-4 rounded-3"></div>

                <?php if ($mode === 'request'): ?>
                <!-- Request Link Form -->
                <form id="forgotPasswordForm">
                    <?php csrf_field(); ?>
                    <div class="mb-4">
                        <label class="form-label">E-mail</label>
                        <input type="email" name="email" class="input-premium" placeholder="vas@email.com" required
                            autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold">
                        Odoslať odkaz na obnovu <i class="fas fa-paper-plane ms-2"></i>
                    </button>
                </form>
                <?php elseif ($mode === 'settings'): ?>
                <!-- Logged-in Password Change Form -->
                <form id="settingsPasswordForm">
                    <?php csrf_field(); ?>
                    <div class="mb-4">
                        <label class="form-label">Súčasné heslo</label>
                        <input type="password" name="current_password" class="input-premium" placeholder="••••••••"
                            required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Nové heslo</label>
                        <input type="password" name="new_password" class="input-premium" placeholder="••••••••"
                            required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Potvrdiť nové heslo</label>
                        <input type="password" name="confirm_password" class="input-premium" placeholder="••••••••"
                            required>
                    </div>
                    <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold">
                        Zmeniť heslo <i class="fas fa-shield-alt ms-2"></i>
                    </button>
                </form>
                <?php else: ?>
                <!-- Reset Password Form -->
                <form id="newPasswordForm">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                    <div class="mb-4">
                        <label class="form-label">Nové heslo</label>
                        <input type="password" name="newPassword" class="input-premium" placeholder="••••••••" required
                            autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Potvrdiť nové heslo</label>
                        <input type="password" name="confirm_password" class="input-premium" placeholder="••••••••"
                            required>
                    </div>
                    <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold">
                        Uložiť nové heslo <i class="fas fa-save ms-2"></i>
                    </button>
                </form>
                <?php endif; ?>

                <div class="text-center pt-5 mt-4 border-top border-white border-opacity-5">
                    <p class="small text-muted">Spomenuli ste si? <a href="login"
                            class="fw-bold text-primary text-decoration-none">Späť na prihlásenie</a></p>
                </div>
            </div>
        </div>
    </div>
</div>