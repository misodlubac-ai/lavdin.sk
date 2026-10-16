<?php

/**
 * View: User/profile
 * Customer Profile & Account Settings
 *
 * Architectural Role:
 * Client personal settings manager for updating name, contact info, email notification preferences, and password.
 *
 * Layout Mode:
 * Layout/master.php via View::renderPage('User/profile').
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::profile() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/global/change_password_modal.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $user                  Authenticated client user entity data
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid py-4 pb-5">
    <div class="page-container-standard">
        <div class="mb-5 dash-fade-in">
            <h1
                style="font-size: 2.25rem; font-weight: 800; font-family: 'Outfit', sans-serif; color: #0f172a; margin-bottom: 8px; letter-spacing: -1px;">
                Nastavenia účtu
            </h1>
            <p class="text-muted" style="font-size: 1.1rem;">Všetko o vás na jednom mieste.</p>
        </div>
        <?php
        /**
         * @var string $completeness_pct
         * @var array $completeness_fields
         * @var string $member_since
         * @var string $f User first name
         * @var string $l User last name
         * @var string $e User email
         * @var string $p User phone
         */
        ?>
        <!-- SECTION: AJAX PROFILE SETTINGS -->
        <div id="settings-section">
            <div class="row g-4">
                <!-- LEFT: Profile Card & Completeness -->
                <div class="col-lg-4 reveal-up" style="transition-delay:0.05s">
                    <div class="dash-card p-4 h-100">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="icon-box"
                                style="width:40px;height:40px;background:rgba(37,99,235,0.1);color:#2563eb;display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <h5 class="fw-bold mb-0" style="color:var(--dash-text)">Kompletnosť</h5>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="dash-label mb-0" id="completenessLabel"><?= $completeness_pct; ?>%
                                    dokončené</span>
                            </div>
                            <div class="dash-progress-track">
                                <div class="dash-progress-fill" id="completenessBar"
                                    style="width: <?= $completeness_pct; ?>%; background: <?= $completeness_pct == 100 ? 'var(--dash-success)' : 'var(--dash-primary-grad)'; ?>; transition: width 0.6s ease;">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-3 mt-4" id="completenessChecklist">
                            <?php foreach ($completeness_fields as $label => $done): ?>
                            <div class="d-flex align-items-center gap-3" data-field="<?= strtolower($label); ?>">
                                <div
                                    style="width:24px;height:24px;background:<?= $done ? 'rgba(59,130,246,0.1)' : 'rgba(148,163,184,0.1)'; ?>;display:flex;align-items:center;justify-content:center;font-size:0.7rem;">
                                    <i class="fas <?= $done ? 'fa-check text-success' : 'fa-times text-muted'; ?>"></i>
                                </div>
                                <span
                                    style="font-size:0.88rem; font-weight:600; color: <?= $done ? 'var(--dash-text)' : 'var(--dash-text-muted)'; ?>"><?= $label; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mt-auto pt-4 border-top">
                            <div class="dash-label">Člen od</div>
                            <div class="fw-bold" style="color:var(--dash-text)"><?= $member_since; ?></div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Personal Info & Security -->
                <div class="col-lg-8">
                    <!-- Personal Info (AJAX) -->
                    <div class="dash-card p-4 mb-4 reveal-up" style="transition-delay:0.1s">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="icon-box"
                                style="width:40px;height:40px;background:rgba(37,99,235,0.1);color:#2563eb;display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-user-edit"></i>
                            </div>
                            <h5 class="fw-bold mb-0" style="color:var(--dash-text)">Osobné údaje</h5>
                        </div>

                        <div id="profileAlert" style="display:none"></div>

                        <form id="profileForm" novalidate>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="dash-input-group">
                                        <label class="dash-label">Meno</label>
                                        <input type="text" name="firstname" id="pf_firstname" class="dash-input"
                                            value="<?= htmlspecialchars($f); ?>" required>
                                        <div class="invalid-feedback" id="err_firstname"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="dash-input-group">
                                        <label class="dash-label">Priezvisko</label>
                                        <input type="text" name="lastname" id="pf_lastname" class="dash-input"
                                            value="<?= htmlspecialchars($l); ?>" required>
                                        <div class="invalid-feedback" id="err_lastname"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="dash-input-group">
                                        <label class="dash-label">Email</label>
                                        <input type="email" name="email" id="pf_email" class="dash-input"
                                            value="<?= htmlspecialchars($e); ?>" required>
                                        <div class="invalid-feedback" id="err_email"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="dash-input-group">
                                        <label class="dash-label">Telefón</label>
                                        <input type="text" name="phone" id="pf_phone" class="dash-input"
                                            value="<?= htmlspecialchars($p); ?>" placeholder="napr. 09xx xxx xxx">
                                        <div class="invalid-feedback" id="err_phone"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mt-2">
                                <button type="submit" id="profileSaveBtn"
                                    class="btn btn-primary-custom px-4 fw-bold shadow-sm">
                                    <span class="btn-text">Uložiť zmeny</span>
                                    <span class="btn-spinner d-none"><span
                                            class="spinner-border spinner-border-sm me-1"></span>Ukladám...</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Security (AJAX) -->
                    <div class="dash-card p-4 mb-4 reveal-up" style="transition-delay:0.15s">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="icon-box"
                                style="width:40px;height:40px;background:rgba(239,68,68,0.1);color:#ef4444;display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <h5 class="fw-bold mb-0" style="color:var(--dash-text)">Zabezpečenie</h5>
                        </div>

                        <div id="passwordAlert" style="display:none"></div>

                        <form id="passwordForm" novalidate>
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <div class="dash-input-group">
                                        <label class="dash-label">Súčasné heslo</label>
                                        <input type="password" name="current_password" id="pw_current"
                                            class="dash-input" placeholder="••••••••" required>
                                        <div class="invalid-feedback" id="err_current_password"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="dash-input-group">
                                        <label class="dash-label">Nové heslo</label>
                                        <input type="password" name="new_password" id="pw_new" class="dash-input"
                                            placeholder="min. 6 znakov" required>
                                        <div id="pwdStrengthWrap" style="display:none; margin-top:10px;">
                                            <div class="dash-progress-track" style="height:4px;">
                                                <div id="pwdStrengthBar" class="dash-progress-fill"
                                                    style="width:0%; transition: width 0.3s, background 0.3s;"></div>
                                            </div>
                                            <div id="pwdStrengthLabel"
                                                style="font-size:0.7rem; font-weight:700; margin-top:4px;"></div>
                                        </div>
                                        <div class="invalid-feedback" id="err_new_password"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="dash-input-group">
                                        <label class="dash-label">Potvrdiť heslo</label>
                                        <input type="password" name="confirm_password" id="pw_confirm"
                                            class="dash-input" placeholder="zopakujte nové heslo" required>
                                        <div class="invalid-feedback" id="err_confirm_password"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mt-2">
                                <button type="submit" id="passwordSaveBtn" class="btn btn-outline-danger fw-bold px-4"
                                    >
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
                                    style="cursor: pointer; color:var(--dash-text)">Vyžadovať potvrdenie prihlásenia
                                    (2FA)</label>
                            </div>
                            <p class="small mt-1 mb-0" style="margin-left: 3.5em; color:var(--dash-text-muted)">Pri
                                prihlásení z nového zariadenia vám bude zaslaný potvrdzovací odkaz na email.</p>
                        </div>
                    </div>

                    <!-- Google Calendar Integration -->
                    <div class="dash-card p-4 mb-4 reveal-up" style="transition-delay:0.17s">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-box"
                                    style="width:40px;height:40px;background:rgba(16,185,129,0.1);color:#10b981;display:flex;align-items:center;justify-content:center;">
                                    <i class="fab fa-google"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0" style="color:var(--dash-text)">Google Kalendár</h5>
                                    <p class="mb-0 small" style="color:var(--dash-text-muted)">Synchronizujte svoje
                                        rezervácie do vášho osobného kalendára.</p>
                                </div>
                            </div>
                        </div>

                        <?php
                                    $gcalService = new \App\Services\Calendar\GoogleCalendarService();
        $gcalIntegration = $gcalService->getIntegration((int)$_SESSION['user_id'], 'user');
        ?>

                        <?php if ($gcalIntegration): ?>
                        <div class="alert alert-success d-flex align-items-center gap-3" >
                            <i class="fas fa-check-circle fa-2x"></i>
                            <div>
                                <h6 class="mb-0 fw-bold">Prepojené s Google Kalendárom</h6>
                                <p class="mb-0 small">Vaše budúce rezervácie sa budú automaticky synchronizovať.</p>
                            </div>
                        </div>
                        <form action="/integrations/google-calendar/disconnect" method="POST" class="d-inline">
                            <button type="submit" class="btn btn-outline-danger btn-sm fw-bold"
                                >
                                Odpojiť Google Kalendár
                            </button>
                        </form>
                        <?php else: ?>
                        <div class="p-3 mb-3"
                            style="background:#f8fafc;  border: 1px dashed #cbd5e1;">
                            <p class="small text-muted mb-3">Prepojením vášho účtu získate automatické pridávanie vašich
                                rezervácií do vášho Google Kalendára. Nikdy tak nezmeškáte svoj termín.</p>
                            <a href="/integrations/google-calendar/connect" target="_top"
                                class="btn btn-primary-custom btn-sm fw-bold px-4" >
                                <i class="fab fa-google me-2"></i> Prepojiť Google Kalendár
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Active Devices (AJAX) -->
                    <div class="dash-card p-4 mb-4 reveal-up" style="transition-delay:0.18s">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-box"
                                    style="width:40px;height:40px;background:rgba(59,130,246,0.1);color:#3b82f6;display:flex;align-items:center;justify-content:center;">
                                    <i class="fas fa-desktop"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0" style="color:var(--dash-text)">Prihlásené zariadenia</h5>
                                    <p class="mb-0 small" style="color:var(--dash-text-muted)">Spravujte zariadenia, na
                                        ktorých ste prihlásený</p>
                                </div>
                            </div>
                            <button type="button" id="revokeAllSessionsBtn"
                                class="btn btn-outline-danger btn-sm fw-bold d-none" >
                                <span class="btn-text">Odhlásiť ostatné</span>
                                <span class="btn-spinner d-none"><span
                                        class="spinner-border spinner-border-sm me-1"></span>...</span>
                            </button>
                        </div>

                        <div id="sessionsAlert" style="display:none"></div>

                        <div id="sessionsList" class="d-flex flex-column gap-3">
                            <div class="text-center py-3"><span
                                    class="spinner-border spinner-border-sm text-primary"></span> Načítavam...</div>
                        </div>
                    </div>

                    <!-- Danger Zone: Account Deletion -->
                    <div class="dash-card p-4 reveal-up"
                        style="border: 1px solid rgba(239,68,68,0.2); transition-delay:0.2s">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="icon-box"
                                style="width:40px;height:40px;background:rgba(239,68,68,0.1);color:#ef4444;display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0" style="color:var(--dash-text)">Nebezpečná zóna</h5>
                                <p class="mb-0 small" style="color:var(--dash-text-muted)">Tieto akcie sú nezvratné</p>
                            </div>
                        </div>
                        <div id="deleteAlert" style="display:none"></div>
                        <div id="deleteAccountSection">
                            <p class="small" style="color:var(--dash-text-muted)">Deaktivácia účtu odstráni prístup k
                                všetkým vašim rezerváciám a údajom. Túto akciu nie je možné vrátiť.</p>
                            <button type="button" id="showDeleteConfirm" class="btn btn-outline-danger btn-sm fw-bold"
                                >
                                <i class="fas fa-trash-alt me-1"></i>Deaktivovať účet
                            </button>
                        </div>
                        <div id="deleteConfirmSection" style="display:none;">
                            <div class="dash-input-group mb-3">
                                <label class="dash-label">Potvrďte zadaním vášho hesla</label>
                                <input type="password" id="deletePassword" class="dash-input" placeholder="Vaše heslo">
                                <div class="invalid-feedback" id="err_delete_password"></div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" id="cancelDelete" class="btn btn-light btn-sm fw-bold"
                                    >Zrušiť</button>
                                <button type="button" id="confirmDeleteBtn" class="btn btn-danger btn-sm fw-bold"
                                    >
                                    <span class="btn-text"><i class="fas fa-trash-alt me-1"></i>Potvrdiť
                                        deaktiváciu</span>
                                    <span class="btn-spinner d-none"><span
                                            class="spinner-border spinner-border-sm me-1"></span>Spracovávam...</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>