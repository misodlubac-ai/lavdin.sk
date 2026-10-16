<?php

/**
 * View: Auth/join
 * Employee Team Invitation Acceptance
 *
 * Architectural Role:
 * Employee invitation acceptance portal where invited salon staff verify credentials and join a tenant team.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Auth\AuthController::join() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $token                 Employee team invite verification token
 * @var array          $company               Tenant business entity data
 * @var string         $email                 Pre-filled employee email address
 * @var string         $current_csrf_token    CSRF protection token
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
                        <i class="fas fa-users text-primary fa-lg"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-3">Pridajte sa <span class="opacity-75">k tímu</span>
                    </h2>
                    <p class="fs-5 opacity-75">Staňte sa súčasťou profesionálneho tímu v
                        <strong><?= htmlspecialchars($company['name'] ?? false); ?></strong>.
                    </p>
                </div>

                <div class="mt-auto">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="/assets/images/brand/lavdin.png" alt="Lavdin"
                            style="height: 32px; width: auto; filter: brightness(0) invert(1);">
                        <span class="small opacity-75">Spravujte svoje rezervácie efektívne</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Side -->
        <div class="auth-form-side">
            <div id="join-content-wrapper">
                <?php if ($success ?? false): ?>
                <div class="text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-check-circle fa-4x text-success"></i>
                    </div>
                    <h2 class="fw-bold mb-3">Registrácia úspešná!</h2>
                    <p class="text-muted mb-5">Váš účet zamestnanca bol vytvorený. Teraz sa môžete prihlásiť do systému.
                    </p>
                    <a href="/login" class="btn btn-primary-custom w-100 py-3 fw-bold">
                        Prihlásiť sa <i class="fas fa-sign-in-alt ms-2"></i>
                    </a>
                </div>
                <?php else: ?>
                <div class="mb-4 text-center">
                    <h2 class="fw-bold mb-1">Vytvoriť profil</h2>
                    <p class="text-muted small">Vyplňte svoje údaje pre prístup k systému.</p>
                </div>

                <?php if ($error ?? false): ?>
                <div class="alert alert-danger bg-danger bg-opacity-10 text-danger mb-4 small">
                    <?= htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>

                <form method="POST" id="joinForm">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="profile_image" id="profile_image_path">

                    <div class="text-center mb-4">
                        <div class="position-relative d-inline-block" id="avatarUploadWrap" style="cursor: pointer;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center overflow-hidden border"
                                style="width: 80px; height: 80px;">
                                <i class="fas fa-camera fa-2x text-muted" id="cameraIcon"></i>
                                <img id="avatarPreview" src="" alt="Náhľad profilovej fotografie"
                                    style="width: 100%; height: 100%; object-fit: cover; display: none;">
                            </div>
                            <div class="position-absolute bottom-0 end-0 bg-primary rounded-circle d-flex align-items-center justify-content-center shadow"
                                style="width: 28px; height: 28px; border: 2px solid white;">
                                <i class="fas fa-plus fa-xs"></i>
                            </div>
                        </div>
                        <input type="file" id="avatarFile" style="display: none;" accept="image/*">
                        <div class="small text-muted mt-2">Pridať profilovú fotku</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Meno</label>
                            <input type="text" name="firstname" class="input-premium" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Priezvisko</label>
                            <input type="text" name="lastname" class="input-premium" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="input-premium" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Telefón</label>
                            <input type="text" name="phone" class="input-premium" placeholder="+421 9xx xxx xxx">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Heslo</label>
                            <input type="password" name="password" class="input-premium" required minlength="6"
                                placeholder="••••••••">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Potvrdiť heslo</label>
                            <input type="password" name="confirm_password" class="input-premium" required
                                placeholder="••••••••">
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold">
                                Dokončiť registráciu <i class="fas fa-user-check ms-2"></i>
                            </button>
                        </div>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>