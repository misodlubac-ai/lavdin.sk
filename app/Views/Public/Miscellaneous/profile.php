<?php

/**
 * View: Public/Miscellaneous/profile
 * Public Profile Fallback / Preview Page
 *
 * Architectural Role:
 * Fallback public salon profile card rendering overview information when accessed outside subdomain routing.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MiscellaneousController::profile() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Public_Miscellaneous_profile_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant company profile entity
 * @var string         $current_csrf_token    CSRF protection token
 */
 if (!empty($theme_color) && $theme_color !== '#000000'): ?>
    <style <?= $armor ?? ''; ?>>
        .profile-page-main {
            --pm-blue: <?= $theme_color ?? ''; ?> !important;
            --pm-primary: <?= $theme_color ?? ''; ?> !important;
            --color-primary: <?= $theme_color ?? ''; ?> !important;
            --c-primary: <?= $theme_color ?? ''; ?> !important;
            --booking-primary: <?= $theme_color ?? ''; ?> !important;
            --bs-primary: <?= $theme_color ?? ''; ?> !important;
        }
    </style>
<?php endif; ?>


<div class="profile-page-main" data-controller="public-profile" data-user-id="<?= $viewed_user_id ?? false; ?>">
    <?php if ($requires_auth ?? false): ?>
        <div class="container py-5" style="padding-top: 120px !important;">
            <div class="card shadow mx-auto rounded-1" style="max-width: 500px;">
                <div class="card-body p-5 text-center">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-inline-flex align-items-center justify-content-center mb-4"
                        style="width: 80px; height: 80px;">
                        <i class="fas fa-lock fa-3x"></i>
                    </div>
                    <h3 class="fw-bold mb-3">Vyžaduje sa prihlásenie</h3>
                    <p class="text-muted mb-4">Pre zobrazenie tohto profilu musíte byť prihlásený. Prihláste sa, prosím, a
                        skúste to znova.</p>
                    <a href="https://www.<?= APP_DOMAIN ?>/?login=1"
                        class="btn btn-primary px-4 py-2 rounded-pill fw-bold shadow-sm mb-2">
                        <i class="fas fa-sign-in-alt me-2"></i>Prihlásiť sa
                    </a>
                    <br>
                    <a href="javascript:history.back()"
                        class="btn btn-outline-secondary px-4 py-2 rounded-pill fw-bold shadow-sm">
                        <i class="fas fa-arrow-left me-2"></i>Späť
                    </a>
                </div>
            </div>
        </div>
    <?php elseif ($invalid_user ?? false): ?>
        <div class="container py-5" style="padding-top: 120px !important;">
            <div class="card shadow mx-auto rounded-1" style="max-width: 500px;">
                <div class="card-body p-5 text-center">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-4"
                        style="width: 80px; height: 80px;">
                        <i class="fas fa-user-slash fa-3x"></i>
                    </div>
                    <h3 class="fw-bold mb-3">Profil nenájdený</h3>
                    <p class="text-muted mb-4">Ospravedlňujeme sa, ale používateľský profil, ktorý sa snažíte zobraziť,
                        neexistuje alebo bol zadaný nesprávny odkaz.</p>
                    <a href="/" class="btn btn-primary px-4 py-2 rounded-pill fw-bold shadow-sm">
                        <i class="fas fa-home me-2"></i>Späť na domovskú stránku
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Hero -->
        <section class="profile-hero">
            <div class="container profile-hero-content text-center">
                <span class="lnd-badge mb-3"><i class="fas fa-user-circle"></i> Používateľský Profil</span>
                <h2 class="fw-bold mb-1" style="font-size:2rem;letter-spacing:-0.5px;">Globálna vizitka člena</h2>
                <p class="text-muted small mb-3">Prehľad aktivít a diskusných príspevkov v komunite Lavdin</p>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb justify-content-center p-0 mb-0">
                        <li class="breadcrumb-item"><a href="/" class="text-decoration-none text-muted"><i
                                    class="fas fa-home me-1"></i>Domov</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Profil</li>
                    </ol>
                </nav>
            </div>
        </section>

        <!-- Main Content -->
        <section class="pb-5">
            <div class="container">
                <!-- Profile Header Card (Skeleton) -->
                <div class="border profile-header-card mb-5" id="profileHeaderWrapper">
                    <div class="d-flex flex-column flex-md-row align-items-center align-items-md-end gap-4">
                        <div class="position-relative flex-shrink-0">
                            <div class="skeleton-card" style="width: 120px; height: 120px; "></div>
                        </div>
                        <div class="text-center text-md-start flex-grow-1">
                            <div class="skeleton-card mb-3 d-inline-block"
                                style="height:36px;width:250px;"></div>
                            <br>
                            <div class="skeleton-card mb-2 d-inline-block"
                                style="height:24px;width:180px;"></div>
                            <br>
                            <div class="skeleton-card d-inline-block" style="height:36px;width:140px;">
                            </div>
                        </div>
                        <div class="d-flex gap-3 mt-4 mt-md-0 flex-shrink-0 flex-wrap justify-content-center">
                            <div class="skeleton-card" style="height:90px;width:90px;"></div>
                            <div class="skeleton-card" style="height:90px;width:90px;"></div>
                            <div class="skeleton-card" style="height:90px;width:90px;"></div>
                            <div class="skeleton-card" style="height:90px;width:90px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Retention Features (Gift Cards & Packages) -->
                <?php if (!empty($is_own_profile) && (!empty($user_gift_cards) || !empty($user_packages))): ?>
                    <div class="row g-4 mb-5" id="profileRetentionWrapper">
                        <?php if (!empty($user_gift_cards)): ?>
                        <div class="col-lg-6">
                            <div class="card h-100 shadow-sm rounded-1 border-0">
                                <div class="card-header  border-bottom-0 pt-4 pb-0 d-flex align-items-center gap-3">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;font-size:1.2rem;">
                                        <i class="fas fa-gift"></i>
                                    </div>
                                    <h5 class="fw-bold mb-0">Moje Darčekové Poukážky</h5>
                                </div>
                                <div class="card-body p-4">
                                    <div class="d-flex flex-column gap-3">
                                        <?php foreach ($user_gift_cards as $gc): ?>
                                            <div class="border rounded-2 p-3 position-relative bg-light shadow-sm">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($gc['company_name']) ?></div>
                                                    <span class="badge bg-<?= $gc['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                        <?= $gc['status'] === 'active' ? 'Aktívna' : ucfirst($gc['status']) ?>
                                                    </span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-end mt-3">
                                                    <div>
                                                        <div class="text-muted small text-uppercase fw-bold" style="letter-spacing:0.5px;">Kód poukážky</div>
                                                        <div class="fw-bold text-primary" style="font-family: monospace; font-size: 1.1rem;"><?= htmlspecialchars($gc['code']) ?></div>
                                                    </div>
                                                    <div class="text-end">
                                                        <div class="text-muted small text-uppercase fw-bold" style="letter-spacing:0.5px;">Zostatok</div>
                                                        <div class="fw-bold fs-4 text-dark"><?= number_format((float)$gc['remaining_balance'], 2) ?> €</div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($user_packages)): ?>
                        <div class="col-lg-6">
                            <div class="card h-100 shadow-sm rounded-1 border-0">
                                <div class="card-header  border-bottom-0 pt-4 pb-0 d-flex align-items-center gap-3">
                                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;font-size:1.2rem;">
                                        <i class="fas fa-box-open"></i>
                                    </div>
                                    <h5 class="fw-bold mb-0">Moje Balíčky a Permanentky</h5>
                                </div>
                                <div class="card-body p-4">
                                    <div class="d-flex flex-column gap-3">
                                        <?php foreach ($user_packages as $pkg): ?>
                                            <div class="border rounded-2 p-3 position-relative bg-light shadow-sm">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($pkg['company_name']) ?></div>
                                                    <span class="badge bg-<?= $pkg['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                        <?= $pkg['status'] === 'active' ? 'Aktívny' : ucfirst($pkg['status']) ?>
                                                    </span>
                                                </div>
                                                <div class="mb-3 text-success fw-bold" style="font-size:1.1rem;"><?= htmlspecialchars($pkg['package_name']) ?></div>
                                                <div class="d-flex justify-content-between align-items-end mt-2">
                                                    <div class="text-muted small fw-bold">Cena: <?= number_format((float)$pkg['package_price'], 2) ?> €</div>
                                                    <div class="text-end">
                                                        <div class="text-muted small text-uppercase fw-bold" style="letter-spacing:0.5px;">Zostávajúce kredity</div>
                                                        <div class="fw-bold fs-4 text-dark"><?= isset($pkg['remaining_credits']) ? (int)$pkg['remaining_credits'] : 'N/A' ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Activity Grids -->
                <div class="row g-4 mb-5">
                    <!-- Recent Topics -->
                    <div class="col-lg-6">
                        <div class="card h-100 shadow-sm rounded-1">
                            <div class="card-header p-4 d-flex align-items-center gap-3">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center"
                                    style="width:48px;height:48px;font-size:1.2rem;">
                                    <i class="fas fa-pen-fancy"></i>
                                </div>
                                <h5 class="fw-bold mb-0">Posledné témy</h5>
                            </div>
                            <div class="card-body p-4 pt-2" id="profileTopicsWrapper">
                                <div class="skeleton-card mb-3" style="height:80px;width:100%;"></div>
                                <div class="skeleton-card mb-3" style="height:80px;width:100%;"></div>
                                <div class="skeleton-card" style="height:80px;width:100%;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Replies -->
                    <div class="col-lg-6">
                        <div class="card h-100 shadow-sm rounded-1">
                            <div class="card-header p-4 d-flex align-items-center gap-3">
                                <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center"
                                    style="width:48px;height:48px;font-size:1.2rem;">
                                    <i class="fas fa-reply"></i>
                                </div>
                                <h5 class="fw-bold mb-0">Posledné odpovede</h5>
                            </div>
                            <div class="card-body p-4 pt-2" id="profilePostsWrapper">
                                <div class="skeleton-card mb-3" style="height:80px;width:100%;"></div>
                                <div class="skeleton-card mb-3" style="height:80px;width:100%;"></div>
                                <div class="skeleton-card" style="height:80px;width:100%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php if (!($invalid_user ?? false) && !($requires_auth ?? false)): ?>
    

    <?php if ($suggest_redirect ?? false): ?>
        
        
    <?php endif; ?>

<?php endif; ?>

<?php include dirname(__DIR__, 2) . '/Modals/Public_Miscellaneous_profile_modals.php'; ?>
