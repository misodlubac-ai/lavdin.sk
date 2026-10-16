<?php

/**
 * View: Employee/profile
 * Employee Profile & Qualifications
 *
 * Architectural Role:
 * Staff personal settings interface for bio, specialties, contact info, working hours, and password management.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('Employee/profile').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Employee\EmployeeProfileController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Employee_profile_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $employee              Employee profile entity details
 * @var array          $services              Qualified services employee is permitted to perform
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid py-4">
    <div class="mb-5 dash-fade-in">
        <h1
            style="font-size: 2.25rem; font-weight: 800; font-family: 'Outfit', sans-serif; color: #0f172a; margin-bottom: 8px; letter-spacing: -1px;">
            Môj Profil</h1>
        <p class="text-muted" style="font-size: 1.1rem;">Spravujte svoje osobné údaje a zabezpečenie účtu.</p>
    </div>

    <div class="row g-4 d-flex align-items-stretch dash-fade-in delay-100">
        <!-- Enhanced Profile Card -->
        <div class="col-lg-4">
            <div class="card card-standard card-interactive shadow-sm h-100 p-0 overflow-hidden position-relative"
                style="background: var(--color-bg-card, #fff);">
                <!-- Gradient header -->
                <div
                    style="height: 100px; background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #0d1f5c 100%); position: relative; overflow: hidden;">
                    <div
                        style="position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),linear-gradient(90deg,rgba(255,255,255,0.025) 1px, transparent 1px);background-size:32px 32px;">
                    </div>
                    <!-- Role badge -->
                    <div
                        style="position:absolute;top:12px;right:14px;display:inline-flex;align-items:center;gap:5px;background:rgba(8,145,178,0.18);border:1px solid rgba(8,145,178,0.3);padding:3px 12px;font-size:0.65rem;font-weight:800;letter-spacing:0.8px;text-transform:uppercase;color:rgba(96,165,250,0.9);">
                        <i class="fas fa-id-badge" style="font-size:0.6rem;"></i> Člen Tímu
                    </div>
                </div>
                <!-- Avatar overlapping header -->
                <div class="text-center" style="margin-top: -45px; position: relative; z-index: 2;">
                    <div id="empAvatarWrap"
                        style="width:90px;height:90px;background:linear-gradient(135deg,#0891b2,#0369a1);display:inline-flex;align-items:center;justify-content:center;font-size:2rem;font-weight:900;color:#fff;border:4px solid #fff;box-shadow:0 8px 24px rgba(0,0,0,0.2); cursor: pointer; position: relative; overflow: hidden;">
                        <?php if ($avatar_path): ?>
                            <img id="empAvatarImg" src="<?= $avatar_path; ?>" alt="Avatar"
                                style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <span id="empAvatarInitials"><?= htmlspecialchars($initials); ?></span>
                            <img id="empAvatarImg" src="" alt="Avatar"
                                style="width: 100%; height: 100%; object-fit: cover; display: none;">
                        <?php endif; ?>
                        <div class="avatar-upload-overlay">
                            <i class="fas fa-camera"></i>
                        </div>
                    </div>
                </div>
                <input type="file" id="empAvatarFileInput" accept="image/*" style="display:none;">

                <!-- Info -->
                <div class="card-body px-4 pt-3 pb-4 text-center">
                    <h4 class="fw-bold mb-1" id="empDisplayName" style="color:var(--color-text-main, #0f172a);">
                        <?= htmlspecialchars($f . ' ' . $l); ?>
                    </h4>
                    <p class="text-primary fw-bold small mb-1"><?= htmlspecialchars($pos); ?></p>
                    <?php if ($company_name): ?>
                        <p class="text-muted small mb-0" style="font-size:0.78rem;">
                            <i class="fas fa-building me-1"></i><?= htmlspecialchars($company_name); ?>
                        </p>
                    <?php endif; ?>

                    <!-- Mini stats -->
                    <div class="d-flex justify-content-center gap-0 border-top mt-3 pt-3">
                        <div class="text-center px-3">
                            <div style="font-size:1.3rem;font-weight:900;color:#2563eb;line-height:1;">
                                <?= $emp_today; ?>
                            </div>
                            <div
                                style="font-size:0.6rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-top:3px;">
                                Dnes</div>
                        </div>
                        <div class="border-start"></div>
                        <div class="text-center px-3">
                            <div style="font-size:1.3rem;font-weight:900;color:#2563eb;line-height:1;">
                                <?= $emp_upcoming; ?>
                            </div>
                            <div
                                style="font-size:0.6rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-top:3px;">
                                Naplánované</div>
                        </div>
                        <div class="border-start"></div>
                        <div class="text-center px-3">
                            <div style="font-size:1.3rem;font-weight:900;color:#2563eb;line-height:1;">
                                <?= $emp_total; ?>
                            </div>
                            <div
                                style="font-size:0.6rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-top:3px;">
                                Celkovo</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Details and Security -->
        <div class="col-lg-8">
            <!-- Personal Info (AJAX) -->
            <div class="card card-standard card-interactive shadow-sm mb-4 p-0" style="background: var(--color-bg-card, #fff);">
                <div class="card-header border-bottom-0 pt-4 px-4 pb-0" style="background: transparent;">
                    <h5 class="m-0 fw-bold text-primary"><i class="fas fa-user-edit me-2"></i> Osobné údaje</h5>
                </div>
                <div class="card-body p-4">
                    <div id="empProfileAlert" style="display:none"></div>
                    <form id="empProfileForm" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6 mb-2">
                                <label
                                    class="form-label fw-bold small text-muted text-uppercase tracking-wider">Meno</label>
                                <input type="text" name="firstname" id="emp_firstname"
                                    class="form-control form-control-lg"
                                    style="background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); border: 1px solid var(--color-border, #e2e8f0);"
                                    value="<?= htmlspecialchars($f); ?>" required>
                                <div class="invalid-feedback" id="err_emp_firstname"></div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label
                                    class="form-label fw-bold small text-muted text-uppercase tracking-wider">Priezvisko</label>
                                <input type="text" name="lastname" id="emp_lastname"
                                    class="form-control form-control-lg"
                                    style="background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); border: 1px solid var(--color-border, #e2e8f0);"
                                    value="<?= htmlspecialchars($l); ?>" required>
                                <div class="invalid-feedback" id="err_emp_lastname"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label
                                    class="form-label fw-bold small text-muted text-uppercase tracking-wider">Email</label>
                                <input type="email" name="email" id="emp_email" class="form-control form-control-lg"
                                    style="background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); border: 1px solid var(--color-border, #e2e8f0);"
                                    value="<?= htmlspecialchars($e); ?>" required>
                                <div class="invalid-feedback" id="err_emp_email"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label
                                    class="form-label fw-bold small text-muted text-uppercase tracking-wider">Telefón</label>
                                <input type="text" name="phone" id="emp_phone" class="form-control form-control-lg"
                                    style="background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); border: 1px solid var(--color-border, #e2e8f0);"
                                    value="<?= htmlspecialchars($p); ?>">
                                <div class="invalid-feedback" id="err_emp_phone"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-2">
                            <button type="submit" id="empProfileSaveBtn"
                                class="btn btn-primary-custom px-5 py-2 fw-bold shadow-sm">
                                <span class="btn-text">Uložiť zmeny</span>
                                <span class="btn-spinner d-none"><span
                                        class="spinner-border spinner-border-sm me-1"></span>Ukladám...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Password Update (AJAX) -->
            <div class="card card-standard card-interactive shadow-sm p-0" style="background: var(--color-bg-card, #fff);">
                <div class="card-header border-bottom-0 pt-4 px-4 pb-0" style="background: transparent;">
                    <h5 class="m-0 fw-bold text-danger"><i class="fas fa-shield-alt me-2"></i> Zabezpečenie</h5>
                </div>
                <div class="card-body p-4">
                    <div id="empPasswordAlert" style="display:none"></div>
                    <form id="empPasswordForm" novalidate>
                        <div class="row g-3">
                            <div class="col-12 mb-2">
                                <label class="form-label fw-bold small text-muted text-uppercase tracking-wider">Súčasné
                                    heslo</label>
                                <input type="password" name="current_password" id="emp_pw_current"
                                    class="form-control form-control-lg"
                                    style="background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); border: 1px solid var(--color-border, #e2e8f0);"
                                    required>
                                <div class="invalid-feedback" id="err_emp_current_password"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold small text-muted text-uppercase tracking-wider">Nové
                                    heslo</label>
                                <input type="password" name="new_password" id="emp_pw_new"
                                    class="form-control form-control-lg"
                                    style="background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); border: 1px solid var(--color-border, #e2e8f0);"
                                    required>
                                <div class="invalid-feedback" id="err_emp_new_password"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label
                                    class="form-label fw-bold small text-muted text-uppercase tracking-wider">Potvrdiť
                                    nové heslo</label>
                                <input type="password" name="confirm_password" id="emp_pw_confirm"
                                    class="form-control form-control-lg"
                                    style="background: var(--color-bg-subtle, #f8f9fa); color: var(--color-text-main); border: 1px solid var(--color-border, #e2e8f0);"
                                    required>
                                <div class="invalid-feedback" id="err_emp_confirm_password"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-2">
                            <button type="submit" id="empPasswordSaveBtn"
                                class="btn btn-outline-danger px-4 py-2 fw-bold">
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

            <!-- Google Calendar Integration -->
            <div class="card card-standard card-interactive shadow-sm p-0 mt-4" style="background: var(--color-bg-card, #fff);">
                <div class="card-header border-bottom-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center"
                    style="background: transparent;">
                    <h5 class="m-0 fw-bold text-success"><i class="fab fa-google me-2"></i> Google Kalendár</h5>
                </div>
                <div class="card-body p-4">
                    <?php
                    $db = \Database::getInstance();
                        $userId = $_SESSION['user_id'];
                        $employeeId = $db->fetchValue("SELECT id FROM employees WHERE user_id = ?", [$userId]);
                        $gcal = false;
                        if ($employeeId) {
                            $gcal = $db->fetchRow("SELECT * FROM employee_gcal_integrations WHERE employee_id = ?", [$employeeId]);
                        }
                        ?>
                    <?php if ($gcal): ?>
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="fas fa-check"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Prepojené s Google Kalendárom</h6>
                                <p class="text-muted small mb-0">Vaše rezervácie sa automaticky synchronizujú.</p>
                            </div>
                            <div class="ms-auto">
                                <form action="/integrations/google-calendar/disconnect" method="POST" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token(); ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm fw-bold">Odpojiť</button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-light text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="fab fa-google"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Neprepojené</h6>
                                <p class="text-muted small mb-0">Prepojte svoj účet pre synchronizáciu rezervácií do Vášho Google Kalendára.</p>
                            </div>
                            <div class="ms-auto">
                                <a href="/integrations/google-calendar/connect" target="_top" class="btn btn-primary-custom btn-sm fw-bold">Prepojiť Google Kalendár</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Active Devices (AJAX) -->
            <div class="card card-standard card-interactive shadow-sm p-0 mt-4" style="background: var(--color-bg-card, #fff);">
                <div class="card-header border-bottom-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center"
                    style="background: transparent;">
                    <h5 class="m-0 fw-bold text-info"><i class="fas fa-desktop me-2"></i> Prihlásené zariadenia</h5>
                    <button type="button" id="revokeAllSessionsBtn" class="btn btn-outline-danger btn-sm fw-bold d-none"
                        >
                        <span class="btn-text">Odhlásiť ostatné</span>
                        <span class="btn-spinner d-none"><span
                                class="spinner-border spinner-border-sm me-1"></span>...</span>
                    </button>
                </div>
                <div class="card-body p-4">
                    <div id="sessionsAlert" style="display:none"></div>
                    <div id="sessionsList" class="d-flex flex-column gap-3">
                        <div class="text-center py-3"><span
                                class="spinner-border spinner-border-sm text-primary"></span> Načítavam...</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>