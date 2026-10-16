<?php

/**
 * View: Superadmin/company-edit
 * Superadmin Tenant Account Editor & Override
 *
 * Architectural Role:
 * Deep configuration editor for a single tenant company allowing plan overrides, module toggles, domain mapping, and suspension.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminCompaniesController::edit() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Company profile and settings entity
 * @var array          $plans                 Available platform subscription tiers
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="container-fluid pt-4 mt-lg-3 mt-2 pb-5 dash-fade-in">
    <div class="mb-4">
        <a href="/superadmin/companies" class="text-decoration-none small fw-bold text-primary">
            <i class="fas fa-chevron-left me-1"></i> Späť na zoznam firiem
        </a>
    </div>
    <h1 class="fw-bold mb-4" style="font-family:'Outfit',sans-serif;">Úprava profilu firmy</h1>
    <?php
use App\Models\Media;

    if ($success_msg): ?>
        <div class="alert alert-success border-0 shadow-sm" ><i
                class="fas fa-check-circle me-2"></i><?= $success_msg; ?></div><?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-danger border-0 shadow-sm" ><i
                class="fas fa-exclamation-circle me-2"></i><?= $error_msg; ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="update_profile">
        <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- Basic Info -->
                <div class="card border-0 shadow-sm mb-4" >
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3"><i class="fas fa-store-alt me-2" style="color:#ea580c;"></i>Základné
                            informácie</h5>
                        <div class="row g-3">
                            <div class="col-md-6"><label
                                    class="form-label fw-bold small text-muted text-uppercase">Názov</label><input
                                    type="text" name="name" class="form-control border-0 rounded-1"
                                    value="<?= htmlspecialchars($company['name']); ?>" required></div>
                            <div class="col-md-6"><label
                                    class="form-label fw-bold small text-muted text-uppercase">Kategória</label>
                                <select name="category" class="form-select border-0 rounded-1">
                                    <option value="">-- Vyberte --</option>
                                    <?php foreach (get_all_categories() as $c): ?>
                                        <option value="<?= $c; ?>" <?= ($company['category'] ?? '') === $c ? 'selected' : ''; ?>><?= $c; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12"><label
                                    class="form-label fw-bold small text-muted text-uppercase">Popis</label><textarea
                                    name="description" class="form-control border-0 rounded-1"
                                    rows="3"><?= htmlspecialchars($company['description'] ?? ''); ?></textarea></div>
                        </div>
                    </div>
                </div>

                <!-- Contact -->
                <div class="card border-0 shadow-sm mb-4" >
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3"><i class="fas fa-address-card me-2"
                                style="color:#ea580c;"></i>Kontaktné údaje</h5>
                        <div class="row g-3">
                            <div class="col-md-6"><label
                                    class="form-label fw-bold small text-muted text-uppercase">Telefón</label><input
                                    type="tel" name="phone" class="form-control border-0 rounded-1"
                                    value="<?= htmlspecialchars($company['phone'] ?? ''); ?>"></div>
                            <div class="col-md-6"><label
                                    class="form-label fw-bold small text-muted text-uppercase">Email</label><input
                                    type="email" name="v_email" class="form-control border-0 rounded-1"
                                    value="<?= htmlspecialchars($company['email'] ?? ''); ?>"></div>
                            <div class="col-md-6"><label
                                    class="form-label fw-bold small text-muted text-uppercase">Mesto</label><input
                                    type="text" name="city" class="form-control border-0 rounded-1"
                                    value="<?= htmlspecialchars($company['city'] ?? ''); ?>"></div>
                            <div class="col-md-6"><label
                                    class="form-label fw-bold small text-muted text-uppercase">Adresa</label><input
                                    type="text" name="address" class="form-control border-0 rounded-1"
                                    value="<?= htmlspecialchars($company['address'] ?? ''); ?>"></div>
                            <div class="col-12"><label
                                    class="form-label fw-bold small text-muted text-uppercase">Webstránka</label><input
                                    type="url" name="website" class="form-control border-0 rounded-1"
                                    value="<?= htmlspecialchars($company['website'] ?? ''); ?>" placeholder="https://">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Social -->
                <div class="card border-0 shadow-sm mb-4" >
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3"><i class="fas fa-share-alt me-2" style="color:#ea580c;"></i>Sociálne
                            siete</h5>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label fw-bold small text-muted text-uppercase"><i
                                        class="fab fa-facebook me-1"></i>Facebook</label><input type="url"
                                    name="social_facebook" class="form-control border-0 rounded-1"
                                    value="<?= htmlspecialchars($company['social_facebook'] ?? ''); ?>"></div>
                            <div class="col-md-6"><label class="form-label fw-bold small text-muted text-uppercase"><i
                                        class="fab fa-instagram me-1"></i>Instagram</label><input type="url"
                                    name="social_instagram" class="form-control border-0 rounded-1"
                                    value="<?= htmlspecialchars($company['social_instagram'] ?? ''); ?>"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Logo -->
                <div class="card border-0 shadow-sm mb-4" >
                    <div class="card-body p-4 text-center">
                        <h5 class="fw-bold mb-3"><i class="fas fa-image me-2" style="color:#ea580c;"></i>Logo</h5>
                        <?php if (!empty($company['logo'])): ?>
                            <img src="<?= Media::getUrl($company['logo']); ?>" class="mb-3"
                                style="max-width:150px;max-height:150px;object-fit:cover;" alt="Logo">
                        <?php else: ?>
                            <div class="mb-3 mx-auto d-flex align-items-center justify-content-center"
                                style="width:120px;height:120px;background:rgba(234,88,12,0.1);"><i
                                    class="fas fa-store-alt fa-3x" style="color:#ea580c;opacity:0.4;"></i></div>
                        <?php endif; ?>
                        <input type="file" name="logo" class="form-control border-0 rounded-1"
                            accept="image/*">
                        <small class="text-muted d-block mt-2">JPG, PNG alebo WebP, max 3MB</small>
                    </div>
                </div>

                <!-- Public Link -->
                <div class="card border-0 shadow-sm mb-4" >
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3"><i class="fas fa-link me-2" style="color:#ea580c;"></i>Verejný odkaz
                        </h5>
                        <div class=" p-3 rounded-1 mb-2"><code
                                class="small">/company/<?= htmlspecialchars($company['slug']); ?></code></div>
                        <a href="/sluzba/<?= urlencode($company['slug']); ?>" target="_blank"
                            class="btn btn-sm btn-outline-primary w-100 fw-bold" ><i
                                class="fas fa-external-link-alt me-1"></i>Zobraziť profil</a>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-lg fw-bold w-100 mt-2 mb-4"
            style="background:linear-gradient(135deg,#ea580c,#c2410c);color:#fff;border:none;"><i
                class="fas fa-save me-2"></i>Uložiť zmeny (Superadmin)</button>
    </form>
</div>