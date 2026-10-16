<?php

/**
 * View: Superadmin/profile
 * Superadmin Personal Profile & Credentials
 *
 * Architectural Role:
 * Superadmin profile management interface for updating credentials, session security, and multi-factor authentication.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminProfileController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $user                  Superadmin user account record
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid page-container-standard dash-fade-in">
    <div class="mb-4 mt-3">
        <h1 class="h3 fw-bolder mb-1"><i class="fas fa-user-circle text-primary me-2"></i>Môj Profil</h1>
        <p class="text-muted mb-0 opacity-75">Spravujte svoje osobné údaje a zabezpečenie účtu.</p>
    </div>

    <div class="row g-4 d-flex align-items-stretch dash-fade-in delay-100">
        <!-- Profile Card -->
        <div class="col-lg-4">
            <div class="card sa-glass-card border-0 h-100 p-0 overflow-hidden position-relative" >
                <div class="bg-primary bg-opacity-10" style="height: 100px; position: relative; overflow: hidden; border-bottom: 1px solid rgba(13, 110, 253, 0.1);">
                    <div style="position:absolute;inset:0;background-image:linear-gradient(rgba(13, 110, 253, 0.1) 1px, transparent 1px),linear-gradient(90deg,rgba(13, 110, 253, 0.1) 1px, transparent 1px);background-size:20px 20px;">
                    </div>
                    <div class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 shadow-sm" style="position:absolute;top:12px;right:14px;display:inline-flex;align-items:center;gap:5px;padding:5px 12px;font-size:0.7rem;font-weight:800;letter-spacing:0.5px;text-transform:uppercase;">
                        <i class="fas fa-user-shield"></i> Superadmin
                    </div>
                </div>
                <!-- Avatar overlapping header -->
                <div class="text-center" style="margin-top: -45px; position: relative; z-index: 2;">
                    <div id="empAvatarWrap" class="shadow-sm border border-2 border-white rounded-circle"
                        style="width:90px;height:90px;background:var(--bs-primary);display:inline-flex;align-items:center;justify-content:center;font-size:2rem;font-weight:900;color:#fff; cursor: pointer; position: relative; overflow: hidden;">
                        <?php if ($avatar_path ?? false): ?>
                            <img id="empAvatarImg" src="<?= $avatar_path; ?>" alt="Avatar"
                                style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <span id="empAvatarInitials"><?= htmlspecialchars($initials ?? false); ?></span>
                            <img id="empAvatarImg" src="" alt="Avatar"
                                style="width: 100%; height: 100%; object-fit: cover; display: none;">
                        <?php endif; ?>
                        <div class="avatar-upload-overlay"
                            style="position:absolute;inset:0;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;color:#fff;opacity:0;transition:0.2s;">
                            <i class="fas fa-camera"></i>
                        </div>
                    </div>
                </div>
                <input type="file" id="empAvatarFileInput" accept="image/*" style="display:none;">

                <!-- Info -->
                <div class="card-body px-4 pt-3 pb-4 text-center">
                    <h4 class="fw-bold mb-1 text-dark" id="empDisplayName">
                        <?= htmlspecialchars($f_name ?? false . ' ' . ($l_name ?? false)); ?>
                    </h4>
                    <p class="text-primary fw-bold small mb-1"><?= htmlspecialchars($pos ?? false); ?></p>
                </div>
            </div>
        </div>

        <!-- Details and Security -->
        <div class="col-lg-8">
            <!-- Personal Info (AJAX) -->
            <div class="card sa-glass-card border-0 mb-4 p-0" >
                <div class="card-header bg-transparent border-bottom p-4">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-user-edit text-primary me-2"></i> Osobné údaje</h5>
                </div>
                <div class="card-body p-4">
                    <div id="empProfileAlert" style="display:none"></div>
                    <form id="empProfileForm" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6 mb-2">
                                <label class="form-label text-muted small fw-semibold">Meno</label>
                                <input type="text" name="firstname" id="emp_firstname" class="form-control" value="<?= htmlspecialchars($f_name ?? false); ?>" required>
                                <div class="invalid-feedback" id="err_emp_firstname"></div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label text-muted small fw-semibold">Priezvisko</label>
                                <input type="text" name="lastname" id="emp_lastname" class="form-control" value="<?= htmlspecialchars($l_name ?? false); ?>" required>
                                <div class="invalid-feedback" id="err_emp_lastname"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Email</label>
                                <input type="email" name="email" id="emp_email" class="form-control" value="<?= htmlspecialchars($u_email ?? false); ?>" required>
                                <div class="invalid-feedback" id="err_emp_email"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Telefón</label>
                                <input type="text" name="phone" id="emp_phone" class="form-control" value="<?= htmlspecialchars($u_phone ?? false); ?>">
                                <div class="invalid-feedback" id="err_emp_phone"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-2">
                            <button type="submit" id="empProfileSaveBtn"
                                class="btn btn-primary px-5 py-2 fw-bold shadow-sm rounded-3">
                                <span class="btn-text">Uložiť zmeny</span>
                                <span class="btn-spinner d-none"><span
                                        class="spinner-border spinner-border-sm me-1"></span>Ukladám...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Password Update (AJAX) -->
            <div class="card sa-glass-card border-0 p-0" >
                <div class="card-header bg-transparent border-bottom p-4">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-shield-alt text-danger me-2"></i> Zabezpečenie</h5>
                </div>
                <div class="card-body p-4">
                    <div id="empPasswordAlert" style="display:none"></div>
                    <form id="empPasswordForm" novalidate>
                        <div class="row g-3">
                            <div class="col-12 mb-2">
                                <label class="form-label text-muted small fw-semibold">Súčasné heslo</label>
                                <input type="password" name="current_password" id="emp_pw_current" class="form-control" required>
                                <div class="invalid-feedback" id="err_emp_current_password"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Nové heslo</label>
                                <input type="password" name="new_password" id="emp_pw_new" class="form-control" required>
                                <div class="invalid-feedback" id="err_emp_new_password"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Potvrdiť nové heslo</label>
                                <input type="password" name="confirm_password" id="emp_pw_confirm" class="form-control" required>
                                <div class="invalid-feedback" id="err_emp_confirm_password"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-2">
                            <button type="submit" id="empPasswordSaveBtn"
                                class="btn btn-outline-danger px-4 py-2 fw-bold rounded-3">
                                <span class="btn-text">Zmeniť heslo</span>
                                <span class="btn-spinner d-none"><span
                                        class="spinner-border spinner-border-sm me-1"></span>Mením...</span>
                            </button>
                        </div>
                    </form>

                    <div class="mt-4 pt-4 border-top">
                        <div class="form-check form-switch d-flex align-items-center gap-2">
                            <input class="form-check-input" type="checkbox" id="loginConfirmationToggle"
                                style="width: 2.5em; height: 1.25em; cursor: pointer;"
                                <?= !empty($user_row['login_confirmation_enabled']) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold" for="loginConfirmationToggle"
                                style="cursor: pointer;">Vyžadovať potvrdenie prihlásenia</label>
                        </div>
                        <p class="small text-muted mt-1 mb-0" style="margin-left: 3em;">Pri prihlásení z nového
                            zariadenia vám bude zaslaný potvrdzovací odkaz.</p>
                    </div>
                </div>
            </div>

            <!-- Active Devices (AJAX) -->
            <div class="card sa-glass-card border-0 p-0 mt-4"  id="sessionsPanel" data-controller="active-sessions">
                <div class="card-header bg-transparent border-bottom p-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-desktop text-info me-2"></i> Prihlásené zariadenia</h5>
                    <span id="sessionCountBadge" class="badge rounded-pill"
                        style="background:#e0e7ff; color:#2563eb; font-weight:700; font-size:0.75rem; padding:5px 12px;">
                        <i class="fas fa-spinner fa-spin"></i>
                    </span>
                </div>
                <div class="card-body p-4">
                    <div id="sessionsAlert" style="display:none"></div>

                    <div id="sessionsListLoader" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <p class="text-muted small mt-2 mb-0">Načítavam relácie...</p>
                    </div>

                    <div id="sessionsList" style="display:none;" class="d-flex flex-column gap-3"></div>

                    <div id="sessionsActions" class="border-top pt-3 mt-3" style="display:none;">
                        <button type="button" id="revokeAllSessionsBtn" class="btn btn-outline-danger btn-sm fw-bold rounded-1 w-100">
                            <i class="fas fa-sign-out-alt me-1"></i> Odhlásiť všetky ostatné zariadenia
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>