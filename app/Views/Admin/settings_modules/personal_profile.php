<?php

/**
 * View: Admin/settings_modules/personal_profile
 * Admin Settings Personal Account Profile
 *
 * Architectural Role:
 * Manager personal account settings editor for updating administrator name, email, avatar image, and password.
 *
 * Layout Mode:
 * Partial settings module included in Admin/settings.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $user                  Administrator user account record
 * @var string         $current_csrf_token    CSRF protection token
 */
if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
}

/**
 * @var string $active_view
 * @var string $avatar_path
 * @var string $f_name
 * @var string $l_name
 * @var string $completeness_pct
 * @var array $completeness_fields
 * @var string $u_phone
 * @var string $u_email
 */
?>
<div class="tab-pane <?= $active_view === 'personal' ? 'show active' : ''; ?>" id="v-pills-personal" role="tabpanel">
    <div class="settings-section-head mb-4 d-flex align-items-center gap-3">
        <div class="icon-spec bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center"
            style="width: 48px; height: 48px; font-size: 1.25rem;">
            <i class="fas fa-user-shield"></i>
        </div>
        <div>
            <h4 class="mb-1 fw-bold" style="color: var(--color-text-main, #1e293b);">Osobný profil a Zabezpečenie</h4>
            <p class="text-muted small mb-0">Spravujte svoje osobné údaje, heslá a nastavenia prostredia.</p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-xl-4 col-lg-5">
            <!-- Avatar Card -->
            <div class="dash-card p-4 text-center mb-4">
                <div id="adminAvatarWrap" class="mx-auto mb-3"
                    style="width:120px; height:120px;  background:linear-gradient(135deg, var(--color-blue-500, #3b82f6), var(--color-blue-700, #1d4ed8)); display:flex; align-items:center; justify-content:center; font-size:2.8rem; font-weight:900; color:#fff; border:4px solid var(--color-bg-surface, #fff); box-shadow:0 8px 24px rgba(37,99,235,0.2); cursor: pointer; position: relative; overflow: hidden; transition: transform 0.3s ease;">
                    <?php if ($avatar_path): ?>
                    <img id="adminAvatarImg" src="<?= $avatar_path; ?>" alt="Avatar"
                        style="width:100%; height:100%; object-fit:cover;">
                    <?php else: ?>
                    <span
                        id="adminAvatarInitials"><?= htmlspecialchars(mb_strtoupper(mb_substr($f_name, 0, 1)) . mb_strtoupper(mb_substr($l_name, 0, 1))); ?></span>
                    <img id="adminAvatarImg" src="" alt="Avatar"
                        style="width:100%; height:100%; object-fit:cover; display:none;">
                    <?php endif; ?>
                    <div class="avatar-upload-overlay"
                        style="position:absolute; inset:0; background:rgba(0,0,0,0.5); backdrop-filter:blur(2px); display:flex; align-items:center; justify-content:center; opacity:0; transition:0.3s ease; color:#fff; font-size:1.4rem;">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                <input type="file" id="adminAvatarFileInput" name="user_avatar" accept="image/*" style="display:none;">
                <h5 class="fw-bold mb-1" style="color: var(--color-text-main, #1e293b);">
                    <?= htmlspecialchars($f_name . ' ' . $l_name); ?>
                </h5>
                <div class="mb-4">
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold"
                        style="letter-spacing: 0.5px;">Administrátor</span>
                </div>

                <div class="text-start border-top pt-4 mt-2">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="small fw-bold text-muted">Kompletnosť Profilu</span>
                        <span class="small fw-bold text-primary"><?= $completeness_pct; ?>%</span>
                    </div>
                    <div class="progress mb-4" style="height:8px;  background:var(--color-bg-light, #f1f5f9);">
                        <div class="progress-bar progress-bar-striped progress-bar-animated"
                            style="width:<?= $completeness_pct; ?>%; background:<?= $completeness_pct == 100 ? 'var(--color-green-500, #10b981)' : 'var(--color-blue-600, #2563eb)'; ?>; ">
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($completeness_fields as $label => $done): ?>
                        <div class="d-flex align-items-center gap-2 small">
                            <i
                                class="fas <?= $done ? 'fa-check-circle text-success' : 'fa-circle text-muted opacity-25'; ?>"></i>
                            <span class="<?= $done ? 'fw-bold' : 'text-muted'; ?>"
                                style="<?= $done ? 'color: var(--color-text-main, #1e293b);' : '' ?>"><?= $label; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Preferences Form -->
            <div class="dash-card p-4">
                <h6 class="fw-bold mb-4 d-flex align-items-center gap-3"
                    style="color: var(--color-text-main, #1e293b);">
                    <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-3 p-2 d-flex align-items-center justify-content-center"
                        style="width: 36px; height: 36px;">
                        <i class="fas fa-paint-brush"></i>
                    </div>
                    Predvoľby prostredia
                </h6>
                <div class="form-check form-switch d-flex align-items-center gap-3 mb-2">
                    <input class="form-check-input js-graphics-toggle" type="checkbox" id="graphicsToggle"
                        style="width: 3em; height: 1.5em; cursor: pointer; margin-top: 0;">
                    <label class="form-check-label fw-bold mb-0" for="graphicsToggle"
                        style="cursor: pointer; color: var(--color-text-main, #1e293b);">Vysoký výkon grafiky</label>
                </div>
                <p class="small text-muted mb-0" style="margin-left: 4em; line-height: 1.5;">Vypnite pre maximálnu
                    rýchlosť na slabších zariadeniach. Zapnite pre prémiový dizajn s animáciami a tieňmi.</p>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-xl-8 col-lg-7">
            <!-- Personal Info Form -->
            <div class="dash-card p-4 mb-4">
                <h6 class="fw-bold mb-4 d-flex align-items-center gap-3"
                    style="color: var(--color-text-main, #1e293b);">
                    <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-3 p-2 d-flex align-items-center justify-content-center"
                        style="width: 36px; height: 36px;">
                        <i class="fas fa-user-edit"></i>
                    </div>
                    Osobné údaje
                </h6>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="dash-input-group mb-0">
                            <label class="small fw-bold text-muted mb-2">Meno</label>
                            <input type="text" name="firstname" class="form-control input-modern py-2"
                                value="<?= htmlspecialchars($f_name); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group mb-0">
                            <label class="small fw-bold text-muted mb-2">Priezvisko</label>
                            <input type="text" name="lastname" class="form-control input-modern py-2"
                                value="<?= htmlspecialchars($l_name); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group mb-0">
                            <label class="small fw-bold text-muted mb-2">Email (prihlasovací)</label>
                            <input type="email" name="email" class="form-control input-modern py-2"
                                value="<?= htmlspecialchars($u_email); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group mb-0">
                            <label class="small fw-bold text-muted mb-2">Telefón</label>
                            <input type="text" name="phone" class="form-control input-modern py-2"
                                value="<?= htmlspecialchars($u_phone); ?>" placeholder="09xx xxx xxx">
                        </div>
                    </div>
                </div>
                <div class="text-end mt-4 pt-3 border-top">
                    <button type="submit"
                        class="btn btn-primary px-4 py-2 fw-bold rounded-3 shadow-sm d-inline-flex align-items-center gap-2">
                        <i class="fas fa-save"></i> Uložiť údaje
                    </button>
                </div>
            </div>

            <!-- Security Form -->
            <div class="dash-card p-4 mb-4">
                <h6 class="fw-bold mb-4 d-flex align-items-center gap-3"
                    style="color: var(--color-text-main, #1e293b);">
                    <div class="icon-box bg-danger bg-opacity-10 text-danger rounded-3 p-2 d-flex align-items-center justify-content-center"
                        style="width: 36px; height: 36px;">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    Zabezpečenie
                </h6>
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="dash-input-group mb-0">
                            <label class="small fw-bold text-muted mb-2">Nové heslo</label>
                            <div class="position-relative">
                                <input type="password" name="new_password" class="form-control input-modern py-2"
                                    placeholder="Zadajte nové heslo" style="padding-right: 45px;">
                                <button type="button"
                                    class="btn position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent text-muted toggle-password-btn"
                                    style="padding: 0.5rem 0.75rem; z-index: 10;">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group mb-0">
                            <label class="small fw-bold text-muted mb-2">Potvrdiť nové heslo</label>
                            <div class="position-relative">
                                <input type="password" name="confirm_password" class="form-control input-modern py-2"
                                    placeholder="Zopakujte nové heslo" style="padding-right: 45px;">
                                <button type="button"
                                    class="btn position-absolute top-50 end-0 translate-middle-y border-0 bg-transparent text-muted toggle-password-btn"
                                    style="padding: 0.5rem 0.75rem; z-index: 10;">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 mt-4 text-end">
                        <button type="submit" name="update_password"
                            class="btn btn-outline-danger px-4 py-2 fw-bold rounded-3 d-inline-flex align-items-center gap-2">
                            <i class="fas fa-key"></i> Zmeniť heslo
                        </button>
                    </div>
                </div>

                <div class="p-3 bg-opacity-50 border rounded-3">
                    <div class="form-check form-switch d-flex align-items-center gap-3 mb-0">
                        <input class="form-check-input flex-shrink-0" type="checkbox" id="loginConfirmationToggle"
                            style="width: 3em; height: 1.5em; cursor: pointer; margin-top: 0;"
                            <?= !empty($user_data['login_confirmation_enabled']) ? 'checked' : ''; ?>>
                        <div>
                            <label class="form-check-label fw-bold d-block" for="loginConfirmationToggle"
                                style="cursor: pointer; color: var(--color-text-main, #1e293b);">Vyžadovať potvrdenie
                                prihlásenia</label>
                            <small class="text-muted" style="line-height: 1.4; display: block; margin-top: 2px;">Pri
                                prihlásení z nového zariadenia vám bude zaslaný potvrdzovací odkaz na e-mail.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Google Calendar Integration -->
            <div class="dash-card p-4 mb-4 border-success border-opacity-25"
                style="<?= isset($gcal) && $gcal ? 'border-width: 2px;' : '' ?>">
                <h6 class="fw-bold mb-4 d-flex align-items-center gap-3 text-success">
                    <div class="icon-box bg-success bg-opacity-10 text-success rounded-3 p-2 d-flex align-items-center justify-content-center"
                        style="width: 36px; height: 36px;">
                        <i class="fab fa-google"></i>
                    </div>
                    Google Kalendár
                </h6>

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
                <div
                    class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 p-3 bg-success bg-opacity-10 rounded-3">
                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm"
                        style="width: 48px; height: 48px;">
                        <i class="fas fa-check fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1 text-success">Prepojené s Google Kalendárom</h6>
                        <p class="text-muted small mb-0">Vaše rezervácie sa automaticky synchronizujú s vaším
                            kalendárom.</p>
                    </div>
                    <div class="ms-sm-auto mt-3 mt-sm-0">
                        <form action="/integrations/google-calendar/disconnect" method="POST" class="m-0">
                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token(); ?>">
                            <button type="submit"
                                class="btn btn-danger btn-sm fw-bold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2">
                                <i class="fas fa-unlink"></i> Odpojiť
                            </button>
                        </form>
                    </div>
                </div>
                <?php else: ?>
                <div
                    class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 p-3 bg-opacity-50 rounded-3 border">
                    <div class="card text-secondary rounded-circle d-flex align-items-center justify-content-center border flex-shrink-0"
                        style="width: 48px; height: 48px;">
                        <i class="fab fa-google fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="color: var(--color-text-main, #1e293b);">Neprepojené</h6>
                        <p class="text-muted small mb-0">Prepojte svoj účet pre automatickú synchronizáciu rezervácií.
                        </p>
                    </div>
                    <div class="ms-sm-auto mt-3 mt-sm-0">
                        <a href="/integrations/google-calendar/connect" target="_top"
                            class="btn btn-primary btn-sm fw-bold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2">
                            <i class="fab fa-google"></i> Prepojiť účet
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Active Sessions Panel -->
            <div class="dash-card p-4" id="sessionsPanel" data-controller="active-sessions">
                <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                    <h6 class="fw-bold mb-0 d-flex align-items-center gap-3"
                        style="color: var(--color-text-main, #1e293b);">
                        <div class="icon-box bg-info bg-opacity-10 text-info rounded-3 p-2 d-flex align-items-center justify-content-center"
                            style="width: 36px; height: 36px;">
                            <i class="fas fa-desktop"></i>
                        </div>
                        Aktívne prihlásenia
                    </h6>
                    <span id="sessionCountBadge"
                        class="badge bg-info bg-opacity-10 text-info px-3 py-2 rounded-pill fw-bold"
                        style="font-size: 0.8rem;">
                        <i class="fas fa-spinner fa-spin"></i>
                    </span>
                </div>

                <div id="sessionsListLoader" class="text-center py-5">
                    <div class="spinner-border text-primary mb-3" role="status"></div>
                    <p class="text-muted fw-bold mb-0">Načítavam relácie...</p>
                </div>

                <div id="sessionsList" style="display:none;" class="d-flex flex-column gap-3"></div>

                <div id="sessionsActions" class="mt-4 pt-3 border-top" style="display:none;">
                    <button type="button" id="revokeAllSessionsBtn"
                        class="btn btn-outline-danger fw-bold rounded-3 w-100 py-2 d-flex justify-content-center align-items-center gap-2"
                        style="display:none;">
                        <i class="fas fa-sign-out-alt"></i> Odhlásiť všetky ostatné zariadenia
                    </button>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card-modern p-4">
                <div class="d-flex align-items-start gap-3">
                    <div class="flex-shrink-0"
                        style="width: 40px; height: 40px;  background: #fef2f2; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-trash-alt text-danger"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="fw-bold mb-1 text-danger">Zmazať účet firmy</h6>
                        <p class="text-muted small mb-0">Natrvalo zmazať vašu firmu, všetky rezervácie, zamestnancov a
                            zákazníkov. Táto akcia je nevratná.</p>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm fw-bold flex-shrink-0 px-3"
                        data-bs-toggle="modal" data-bs-target="#deleteCompanyModal" style=" white-space: nowrap;">
                        <i class="fas fa-trash-alt me-1"></i> Zmazať
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="deleteCompanyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Zmazať
                    účet
                    firmy</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pb-1">
                <p class="mb-3">Týmto krokom okamžite zrušíte všetky služby, rezervácie a prístupy. Súhlasíte so
                    začatím
                    procesu trvalého zmazania? (Účet bude natrvalo vymazaný o 30 dní.)</p>
                <div class="dash-input-group mb-0">
                    <label>Pre potvrdenie napíšte slovo: ZMAZAT</label>
                    <input type="text" name="confirm_delete_word" class="form-control" autocomplete="off"
                        placeholder="ZMAZAT">
                </div>
            </div>
            <div class="modal-footer border-0 pt-2">
                <button type="button" class="btn btn-light rounded-1px" data-bs-dismiss="modal">Zrušiť</button>
                <button type="submit" name="request_company_deletion" value="1"
                    class="btn btn-danger fw-bold rounded-1px">Zmazať firmu</button>
            </div>
        </div>
    </div>
</div>