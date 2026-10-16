<?php



/**
 * View: Admin/settings_modules/profile
 * Admin Settings Salon Marketplace Profile
 *
 * Architectural Role:
 * Salon marketplace profile editor configuring directory description, social media profiles, amenities (WiFi, parking, card payments), and languages.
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
 * @var array          $company               Tenant salon marketplace profile entity
 * @var string         $current_csrf_token    CSRF protection token
 * @var string         $active_view           Context variable
 * @var string         $avatar_path           Context variable
 * @var string         $f_name                Context variable
 * @var string         $l_name                Context variable
 * @var string         $u_email               Context variable
 * @var string         $u_phone               Context variable
 * @var string         $completeness_pct      Context variable
 * @var array          $completeness_fields   Context variable
 */

if (!defined('SETTINGS_MODULE_LOADED')) {
    exit;
}
?>
<div class="tab-pane <?= $active_view === 'personal' ? 'show active' : ''; ?>" id="v-pills-personal" role="tabpanel">
    <div class="settings-section-head">
        <div class="icon-spec"><i class="fas fa-user-shield"></i></div>
        <h4>Osobný profil & Zabezpečenie</h4>
    </div>

    <div class="row g-4">
        <!-- Left: Avatar & Completeness -->
        <div class="col-lg-4">
            <div class="p-4 rounded border shadow-sm text-center rounded-1px">
                <div id="adminAvatarWrap" class="mx-auto mb-3"
                    style="width:120px; height:120px;  background:linear-gradient(135deg,#2563eb,#2563eb); display:flex; align-items:center; justify-content:center; font-size:2.8rem; font-weight:900; color:#fff; border:4px solid #fff; box-shadow:0 8px 24px rgba(37,99,235,0.15); cursor: pointer; position: relative; overflow: hidden;">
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
                        style="position:absolute; inset:0; background:rgba(0,0,0,0.4); backdrop-filter:blur(2px); display:flex; align-items:center; justify-content:center; opacity:0; transition:0.3s ease; color:#fff; font-size:1.4rem;">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                <input type="file" id="adminAvatarFileInput" name="user_avatar" accept="image/*" style="display:none;">
                <h5 class="fw-bold mb-1">
                    <?= htmlspecialchars("$f_name $l_name"); ?>
                </h5>
                <p class="text-muted small fw-bold text-uppercase mb-4">Administrátor</p>

                <div class="text-start border-top pt-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="small fw-bold text-muted">Kompletnosť Profilu</span>
                        <span class="small fw-bold text-primary"><?= $completeness_pct; ?>%</span>
                    </div>
                    <div class="progress mb-4" style="height:6px;  background:#f1f5f9;">
                        <div class="progress-bar"
                            style="width:<?= $completeness_pct; ?>%; background:<?= $completeness_pct == 100 ? '#3b82f6' : '#2563eb'; ?>;">
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($completeness_fields as $label => $done): ?>
                        <div class="d-flex align-items-center gap-2 small">
                            <i
                                class="fas <?= $done ? 'fa-check-circle text-success' : 'fa-circle text-muted opacity-25'; ?>"></i>
                            <span class="<?= $done ? 'text-dark fw-bold' : 'text-muted'; ?>"><?= $label; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Stats Block -->
                    <div id="personalStatsWrapper" style="display:none;" class="mt-4 pt-4 border-top"
                        data-user-id="<?= $_SESSION['user_id'] ?? 0; ?>">
                        <span class="small fw-bold text-muted mb-2 d-block">Moja Aktivita</span>
                        <div class="d-flex justify-content-between text-center mt-2">
                            <div>
                                <div class="fw-bold fs-4 text-primary" id="stat_topics">0</div>
                                <div class="text-muted fw-bold text-uppercase" style="font-size:0.65rem">Témy</div>
                            </div>
                            <div>
                                <div class="fw-bold fs-4 text-success" id="stat_posts">0</div>
                                <div class="text-muted fw-bold text-uppercase" style="font-size:0.65rem">Príspevky</div>
                            </div>
                            <div>
                                <div class="fw-bold fs-4 text-warning" id="stat_reviews">0</div>
                                <div class="text-muted fw-bold text-uppercase" style="font-size:0.65rem">Recenzie</div>
                            </div>
                            <div>
                                <div class="fw-bold fs-4 text-danger" id="stat_reservations">0</div>
                                <div class="text-muted fw-bold text-uppercase" style="font-size:0.65rem">Rezerv.</div>
                            </div>
                        </div>
                        <div class="text-center mt-4">
                            <a href="/profile" target="_blank"
                                class="btn btn-sm btn-outline-secondary rounded-pill w-100 fw-bold">
                                <i class="fas fa-external-link-alt me-1"></i> Zobraziť verejnú vizitku
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Right: Forms -->
        <div class="col-lg-8">
            <!-- Personal Info Form -->
            <div class="p-4 rounded border shadow-sm mb-4 rounded-1px">
                <h6 class="fw-bold mb-4 d-flex align-items-center gap-2">
                    <i class="fas fa-user-edit text-primary"></i> Osobné údaje
                </h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="dash-input-group">
                            <label>Meno</label>
                            <input type="text" name="firstname" class="input-modern"
                                value="<?= htmlspecialchars($f_name); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group">
                            <label>Priezvisko</label>
                            <input type="text" name="lastname" class="input-modern"
                                value="<?= htmlspecialchars($l_name); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group">
                            <label>Email (prihlasovací)</label>
                            <input type="email" name="email" class="input-modern"
                                value="<?= htmlspecialchars($u_email); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dash-input-group">
                            <label>Telefón</label>
                            <input type="text" name="phone" class="input-modern"
                                value="<?= htmlspecialchars($u_phone); ?>" placeholder="09xx xxx xxx">
                        </div>
                    </div>
                </div>
                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-modern px-4 fw-bold rounded-1px">Uložiť
                        údaje</button>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Security & Sessions -->
        <div class="col-lg-6">
            <!-- Security Form -->
            <div class="p-4 rounded border shadow-sm rounded-1px">
                <h6 class="fw-bold mb-4 d-flex align-items-center gap-2">
                    <i class="fas fa-shield-alt text-danger"></i> Zabezpečenie
                </h6>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label>Nové heslo</label>
                        <input type="password" name="new_password" class="input-modern">
                    </div>
                    <div class="col-md-12">
                        <label>Potvrdiť nové heslo</label>
                        <input type="password" name="confirm_password" class="input-modern">
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" name="update_password"
                            class="btn btn-danger px-4 fw-bold rounded-1px">Zmeniť heslo</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>