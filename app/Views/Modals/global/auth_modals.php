<?php

/**
 * View: Modals/global/auth_modals
 * Global Quick Authentication Modals
 *
 * Architectural Role:
 * Quick sign-in and sign-up modal dialogs allowing guests to authenticate without navigating away from active booking wizard.
 *
 * Layout Mode:
 * Global modal partial.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>

<div id="loginModal" class="custom-modal">
    <div class="modal-content auth-card p-4 p-md-5">
        <button type="button" class="close-btn" id="loginModalCloseBtn" data-modal-close="loginModal"><i
                class="fas fa-times"></i></button>
        <div class="text-center mb-4">
            <div >
                <i class="fas fa-user-circle fa-2x"></i>
            </div>
            <h3 class="fw-bold mb-2">Vitajte späť</h3>
            <p class="small mb-0">Prihláste sa do svojho účtu</p>
        </div>
        <div class="tab-content" id="pills-tabContent">
            <div class="tab-pane fade show active" id="pills-login" role="tabpanel">
                <form id="heroLoginForm" method="POST">
                    <?php if (function_exists('generate_csrf_token')): ?>
                        <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()); ?>">
                    <?php endif; ?>
                    <div class="mb-3 field text-start">
                        <label >Email</label>
                        <input type="text" name="username" class="form-control" placeholder="vas@email.com"
                            required>
                    </div>
                    <div class="mb-4 field text-start">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="mb-0">Heslo</label>
                            <a href="/recovery" class="small">Zabudli ste?</a>
                        </div>
                        <input type="password" name="password" class="form-control" placeholder="••••••••"
                            required>
                    </div>
                    <div class="client-login-error alert mb-3 p-2 small rounded-2 text-center">
                    </div>
                    <button type="submit" class="mb-3">
                        <i class="fas fa-sign-in-alt me-2"></i> Prihlásiť sa
                    </button>
                    <div class="text-center">
                        <p class="small mb-0">Nemáte účet? <a href="/register/"
                                class="ms-1">Vytvoriť profil</a></p>
                    </div>
                    <a href="/google" data-no-ajax class="mb-4">
                        Prihlásiť sa cez Google
                        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google"
                            width="18" height="18" class="me-2">
                    </a>
                </form>
            </div>

            <div class="tab-pane fade" id="pills-register" role="tabpanel">
                <div class="text-center py-2">
                    <div class="warning mb-3">
                        <i class="fas fa-building fa-2x"></i>
                    </div>
                    <h4 class="fw-bold mb-2">Firemný Portál</h4>
                    <p class="small mb-4">Spravujte svoju firmu alebo sa zaregistrujte do nášho systému.
                    </p>

                    <div class="d-flex flex-column gap-3">
                        <a href="/login" >
                            <i class="fas fa-user-shield me-2"></i> Prihlásiť sa (Admin)
                        </a>
                        <a href="/register/" >
                            <i class="fas fa-plus-circle me-2"></i> Zaregistrovať firmu
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Authentication Required Info Modal -->
<div id="authInfoModal" class="custom-modal">
    <div class="modal-content auth-card p-4 p-md-5 text-center">
        <button type="button" class="close-btn" id="authInfoModalCloseBtn" data-modal-close="authInfoModal"><i
                class="fas fa-times"></i></button>

        <div >
            <i class="fas fa-lock fa-2x"></i>
        </div>

        <h3 class="fw-bold mb-3">Vitajte v systéme!</h3>
        <p class="mb-4">
            Na tejto stránke sa vytvárajú a spravujú Rezervácie!<br>
            Pre prístup do vášho ovládacieho panela sa musíte najskôr prihlásiť,
            pokiaľ však len vytvárate rezerváciu nemusíte sa registrovať.
        </p>

        <div class="d-flex flex-column gap-3">
            <button type="button" id="authInfoLoginBtn" >
                <i class="fas fa-sign-in-alt me-2"></i> Prihlásiť sa teraz
            </button>
            <button type="button" id="authInfoCloseBtn"  data-modal-close="authInfoModal">
                Rozumiem
            </button>
        </div>
    </div>
</div>