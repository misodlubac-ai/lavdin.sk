<?php

/**
 * View: Admin/dashboard/alerts
 * Admin Dashboard Operational Alerts Widget
 *
 * Architectural Role:
 * Operational alert banner widget warning about expiring subscriptions, pending unconfirmed bookings, or sync issues.
 *
 * Layout Mode:
 * Partial sub-template included within Admin/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/Admin/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $alerts                Active operational warning alerts
 */
 if (!(empty($subscription_status) || $subscription_status !== 'suspended') || ($is_superadmin ?? false)): ?>
<div class="alert alert-danger shadow-premium d-flex align-items-center gap-4 animate__animated animate__pulse rounded-sm"
    style="border-left: 5px solid #dc2626 !important; background: var(--color-bg-card);">
    <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-sm d-flex align-items-center justify-content-center"
        style="width: 60px; height: 60px; flex-shrink:0;">
        <i class="fas fa-user-lock fa-2x"></i>
    </div>
    <div>
        <h5 class="fw-bold text-danger mb-1">Váš účet bol pozastavený administrátorom</h5>
        <p class="mb-0 text-muted small">Prístup k vášmu účtu a verejnej stránke bol obmedzený z dôvodu porušenia
            pravidiel používania platformy alebo iných administratívnych dôvodov. Pre viac informácií nás prosím
            kontaktujte.</p>
    </div>
</div>
<?php endif; ?>

<?php if (($has_booking ?? true) && isset($onboarding['employees']) && $onboarding['employees'] === false): ?>
<div class="alert alert-warning shadow-sm d-flex align-items-center gap-4 animate__animated animate__fadeIn rounded-sm mb-4"
    style="border-left: 5px solid #f59e0b !important; background: var(--color-bg-card);">
    <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-sm d-flex align-items-center justify-content-center"
        style="width: 60px; height: 60px; flex-shrink:0;">
        <i class="fas fa-calendar-times fa-2x"></i>
    </div>
    <?php if (!($is_premium_tier ?? true)): ?>
    <div class="flex-grow-1">
        <h5 class="fw-bold text-warning mb-1">Rezervačný systém nedostupný</h5>
        <p class="mb-0 text-muted small">Váš aktuálny <strong>balíček zadarmo</strong> nepodporuje rezervačný systém,
            takže online rezervácie sú na vašej stránke nedostupné (zobrazuje sa iba kontaktný formulár). Pre aktiváciu
            rezervačného systému je potrebné prejsť na prémiový balíček.</p>
    </div>
    <div class="ms-auto flex-shrink-0">
        <a href="settings?view=subscription#v-pills-subscription" class="btn btn-warning fw-bold px-4 py-2 text-dark"
            >
            Zobraziť balíčky <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    <?php else: ?>
    <div class="flex-grow-1">
        <h5 class="fw-bold text-warning mb-1">Rezervačný systém vypnutý</h5>
        <p class="mb-0 text-muted small">Momentálne nemáte <strong>žiadnych zamestnancov priradených k službám</strong>,
            takže online rezervácie sú na vašej stránke nedostupné (zobrazuje sa iba kontaktný formulár). Pre plné
            spustenie rezervačného systému si musíte pridať zamestnanca a v jeho profile zaškrtnúť "Poskytované služby".
        </p>
    </div>
    <div class="ms-auto flex-shrink-0">
        <a href="settings?view=team" class="btn btn-warning fw-bold px-4 py-2 text-dark" >
            Nastaviť zamestnancov <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($trial_info['is_trial'] ?? false): ?>
<div class="trial-notice-premium dash-fade-in p-4 mb-4" style="
            background: var(--color-bg-card, rgba(255, 255, 255, 0.7));
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid var(--color-border, rgba(37, 99, 235, 0.1));
            border-left: 5px solid #2563eb !important;
            
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;">
    <div class="row align-items-center position-relative" style="z-index: 2;">
        <div class="col-md-8">
            <div class="d-flex align-items-center mb-2">
                <div class="bg-primary p-2 rounded me-3 shadow-glow"
                    style="width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #2563eb, #2563eb);">
                    <i class="fas fa-bolt fa-lg"></i>
                </div>
                <h5 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Plná skúšobná verzia
                    <span class="badge bg-primary ms-2 px-3 py-1"
                        style="font-size: 0.65rem; letter-spacing: 1px; ">PRO</span>
                </h5>
            </div>
            <p class="mb-0 text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                Využívate všetky prémiové funkcie bez obmedzení. Vaša jazda zadarmo končí o <strong
                    class="text-primary"><?= $trial_info['days_left'] ?? null; ?>
                    dní</strong>. Môžete si vybrať, ktoré
                moduly (napr. Zamestnanci, Produkty) chcete vyskúšať.
            </p>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0 d-flex justify-content-md-end gap-2">
            <a href="settings?view=modules#v-pills-modules"
                class="btn btn-outline-primary fw-bold px-3 py-2 shadow-sm ">
                Vybrať moduly
                <i class="fas fa-toggle-on ms-1 small"></i>
            </a>
            <a href="settings?view=subscription#v-pills-subscription"
                class="btn btn-primary fw-bold px-4 py-2 shadow-premium">
                Odomknúť
                <i class="fas fa-crown ms-2 small"></i>
            </a>
        </div>
    </div>
    <!-- Animated background decoration -->
    <div class="trial-glow-orb"></div>
</div>
<?php endif; ?>